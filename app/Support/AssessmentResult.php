<?php

namespace App\Support;

use App\Models\Assessment;
use App\Models\BodyMeasurement;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * "Resultado da avaliação" para entregar ao aluno (PDF).
 * Junta numa coisa só: composição corporal (com explicação simples), medidas, dobras,
 * fotos da avaliação, a análise postural da IA mais próxima da data e o comparativo com a avaliação anterior.
 */
class AssessmentResult
{
    /** Quantos dias antes/depois da avaliação física uma análise postural da IA ainda é considerada "a mesma avaliação". */
    private const AI_WINDOW_DAYS = 45;

    public static function build(BodyMeasurement $m, ?int $personalId = null): array
    {
        $student = $m->student ?? User::find($m->student_id);
        $all = EvolutionReport::measurements($student);
        $idx = $all->search(fn ($x) => $x->id === $m->id);
        $prev = ($idx !== false && $idx > 0) ? $all[$idx - 1] : null;
        $number = $idx === false ? null : $idx + 1;

        $female = self::isFemale($student);

        return [
            'student' => $student,
            'measurement' => $m,
            'previous' => $prev,
            'number' => $number,
            'total' => $all->count(),
            'age' => $student?->birth_date ? $student->birth_date->age : null,
            'female' => $female,
            'composition' => self::composition($m, $prev, $female),
            'groups' => self::groups($m, $prev),
            'photos' => self::photos($m),
            'posture' => self::posture($m, $personalId),
        ];
    }

    private static function isFemale(?User $u): bool
    {
        $g = mb_strtolower((string) ($u?->gender ?? ''));

        return str_starts_with($g, 'f');
    }

    private static function num($v): ?float
    {
        return ($v === null || $v === '') ? null : (float) $v;
    }

    /** Peso, altura, IMC, % de gordura, massa gorda e massa magra — com classificação em linguagem simples. */
    private static function composition(BodyMeasurement $m, ?BodyMeasurement $prev, bool $female): array
    {
        $calc = function (?BodyMeasurement $x) {
            if (! $x) {
                return null;
            }
            $w = self::num($x->weight);
            $bf = self::num($x->body_fat);
            $proto = $x->selected_protocol;
            $fatMass = $proto ? self::num($x->{$proto . '_fat_mass'}) : null;
            $leanMass = $proto ? self::num($x->{$proto . '_lean_mass'}) : null;
            if ($fatMass === null && $w !== null && $bf !== null) {
                $fatMass = round($w * $bf / 100, 1);
            }
            if ($leanMass === null && $w !== null && $fatMass !== null) {
                $leanMass = round($w - $fatMass, 1);
            }
            $h = self::num($x->height);
            $hm = $h ? ($h > 3 ? $h / 100 : $h) : null;
            $waist = self::num($x->waist);
            $hips = self::num($x->hips);

            return [
                'weight' => $w,
                'height' => $hm,
                'imc' => EvolutionReport::value($x, 'imc'),
                'body_fat' => $bf,
                'fat_mass' => $fatMass,
                'lean_mass' => $leanMass,
                'muscle_mass' => self::num($x->muscle_mass),
                'rcq' => ($waist && $hips) ? round($waist / $hips, 2) : null,
                'protocol' => $proto,
            ];
        };

        $now = $calc($m);
        $before = $calc($prev);
        $delta = function (string $k) use ($now, $before) {
            if (! $before || $now[$k] === null || $before[$k] === null) {
                return null;
            }

            return round($now[$k] - $before[$k], 2);
        };

        return [
            'now' => $now,
            'before' => $before,
            'delta' => array_combine(array_keys($now), array_map(fn ($k) => is_numeric($now[$k] ?? null) ? $delta($k) : null, array_keys($now))),
            'imc_class' => self::imcClass($now['imc']),
            'fat_class' => self::fatClass($now['body_fat'], $female),
            'rcq_class' => $now['rcq'] === null ? null : self::rcqClass($now['rcq'], $female),
            'protocol_label' => [
                'guedes' => 'Protocolo de Guedes (3 dobras)',
                'pollock3' => 'Protocolo de Pollock (3 dobras)',
                'pollock7' => 'Protocolo de Pollock (7 dobras)',
            ][$now['protocol']] ?? null,
        ];
    }

    /** [rótulo, tom (good|ok|warn|bad), explicação] */
    public static function imcClass(?float $imc): ?array
    {
        if ($imc === null) {
            return null;
        }

        return match (true) {
            $imc < 18.5 => ['Abaixo do peso', 'warn'],
            $imc < 25 => ['Peso adequado', 'good'],
            $imc < 30 => ['Sobrepeso', 'warn'],
            $imc < 35 => ['Obesidade grau I', 'bad'],
            $imc < 40 => ['Obesidade grau II', 'bad'],
            default => ['Obesidade grau III', 'bad'],
        };
    }

    /** Faixas gerais de % de gordura (referência ACE), diferentes para homens e mulheres. */
    public static function fatClass(?float $bf, bool $female): ?array
    {
        if ($bf === null) {
            return null;
        }
        $t = $female ? [14, 21, 25, 32] : [6, 14, 18, 25];

        return match (true) {
            $bf < $t[0] => ['Abaixo do essencial', 'warn'],
            $bf < $t[1] => ['Atlético', 'good'],
            $bf < $t[2] => ['Bom (em forma)', 'good'],
            $bf < $t[3] => ['Média', 'ok'],
            default => ['Acima do recomendado', 'bad'],
        };
    }

    /** Relação cintura/quadril: acima do limite indica mais gordura na região da barriga. */
    public static function rcqClass(float $rcq, bool $female): array
    {
        $limit = $female ? 0.85 : 0.90;

        return $rcq <= $limit ? ['Dentro do recomendado', 'good'] : ['Acima do recomendado', 'warn'];
    }

    /** Medidas e dobras (só o que foi medido), com a diferença para a avaliação anterior. */
    private static function groups(BodyMeasurement $m, ?BodyMeasurement $prev): array
    {
        $out = [];
        foreach (EvolutionReport::GROUPS as $key => $g) {
            if ($key === 'corpo') {
                continue;
            }
            $rows = [];
            foreach ($g['items'] as [$field, $label, $unit]) {
                $v = EvolutionReport::value($m, $field);
                if ($v === null) {
                    continue;
                }
                $p = $prev ? EvolutionReport::value($prev, $field) : null;
                $rows[] = ['label' => $label, 'unit' => $unit, 'value' => $v, 'prev' => $p, 'delta' => $p === null ? null : round($v - $p, 1)];
            }
            if ($rows) {
                $out[] = ['key' => $key, 'title' => $g['title'], 'rows' => $rows];
            }
        }

        return $out;
    }

    /** Fotos da avaliação, reduzidas e embutidas no PDF. */
    private static function photos(BodyMeasurement $m): array
    {
        $list = [
            ['photo_front', 'Frente'],
            ['photo_side_right', 'Lado direito'],
            ['photo_side', 'Lado'],
            ['photo_side_left', 'Lado esquerdo'],
            ['photo_back', 'Costas'],
        ];
        $seen = [];
        $out = [];
        foreach ($list as [$field, $label]) {
            $path = $m->{$field};
            if (! $path || isset($seen[$path])) {
                continue;
            }
            $seen[$path] = true;
            if ($uri = self::photoUri($path)) {
                $out[] = ['label' => $label, 'src' => $uri];
            }
        }

        return $out;
    }

    public static function photoUri(?string $path, int $maxW = 360): ?string
    {
        if (! $path) {
            return null;
        }
        try {
            $disk = Storage::disk('private');
            if (! $disk->exists($path)) {
                return null;
            }
            $raw = $disk->get($path);
        } catch (\Throwable) {
            return null;
        }
        if (! function_exists('imagecreatefromstring')) {
            return 'data:image/jpeg;base64,' . base64_encode($raw);
        }
        $img = @imagecreatefromstring($raw);
        if (! $img) {
            return null;
        }
        // recorta no formato retrato 3:4 (centralizado) para as fotos ficarem do mesmo tamanho lado a lado
        $w = imagesx($img);
        $h = imagesy($img);
        $cw = $w; $ch = (int) round($w * 4 / 3);
        if ($ch > $h) { $ch = $h; $cw = (int) round($h * 3 / 4); }
        $sx = (int) floor(($w - $cw) / 2);
        $sy = (int) floor(($h - $ch) / 2);
        $nw = min($maxW, $cw);
        $nh = (int) max(1, round($nw * 4 / 3));
        $out = imagecreatetruecolor($nw, $nh);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $img, 0, 0, $sx, $sy, $nw, $nh, $cw, $ch);
        ob_start();
        imagejpeg($out, null, 78);
        $jpg = (string) ob_get_clean();
        imagedestroy($img);
        imagedestroy($out);

        return $jpg === '' ? null : 'data:image/jpeg;base64,' . base64_encode($jpg);
    }

    /** Análise postural da IA feita perto da data desta avaliação (com fotos). */
    private static function posture(BodyMeasurement $m, ?int $personalId): ?array
    {
        $date = $m->date ?? $m->created_at;
        if (! $date) {
            return null;
        }
        $q = Assessment::where('student_id', $m->student_id)
            ->whereBetween('created_at', [$date->copy()->subDays(self::AI_WINDOW_DAYS)->startOfDay(), $date->copy()->addDays(self::AI_WINDOW_DAYS)->endOfDay()]);
        if ($personalId) {
            $q->where('personal_id', $personalId);
        }
        $a = $q->get()
            ->filter(fn ($a) => PostureReport::hasRegions($a->ai_analysis_data ?? []))
            ->sortBy(fn ($a) => abs($a->created_at->diffInSeconds($date)))
            ->first();
        if (! $a) {
            return null;
        }

        $data = $a->ai_analysis_data ?? [];
        $cards = PostureReport::cards($data);
        $focus = $data['suggested_focus'] ?? [];

        return [
            'assessment' => $a,
            'date' => $a->created_at,
            'found' => array_values(array_filter($cards, fn ($c) => $c['present'])),
            'ok' => array_values(array_filter($cards, fn ($c) => ! $c['present'])),
            'strengthen' => PostureReport::list($focus['strengthen'] ?? []),
            'stretch' => PostureReport::list($focus['stretch'] ?? []),
        ];
    }
}
