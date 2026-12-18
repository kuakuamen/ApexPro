<?php

namespace App\Support;

use App\Models\Exercise;

/**
 * Transforma o que o personal escreveu ("4 séries", "12/10/10/8", "30/35/40/40", "90") em linhas série a série,
 * para o aluno seguir no app.
 */
class SetPlan
{
    /** "12/10/8" -> ['12','10','8'] (uma faixa "8-10" continua sendo um valor só). */
    public static function parts(?string $v): array
    {
        return array_values(array_filter(array_map('trim', preg_split('#[/;|]#', (string) $v)), fn ($x) => $x !== ''));
    }

    /** Peso sem unidade ganha "kg": "35" -> "35 kg"; "elástico" fica como está. */
    public static function kg(?string $v): ?string
    {
        $v = trim((string) $v);
        if ($v === '' || $v === '0') {
            return null;
        }

        return preg_match('/^\d+([.,]\d+)?$/', $v) ? $v . ' kg' : $v;
    }

    /** Descanso em segundos ("90", "1min", "1:30", "2 min"). */
    public static function restSeconds(?string $v): ?int
    {
        $s = mb_strtolower(trim((string) $v));
        if ($s === '') {
            return null;
        }
        if (preg_match('/^(\d+):(\d{1,2})$/', $s, $m)) {
            return (int) $m[1] * 60 + (int) $m[2];
        }
        if (! preg_match('/\d+([.,]\d+)?/', $s, $m)) {
            return null;
        }
        $n = (float) str_replace(',', '.', $m[0]);

        return (int) round(str_contains($s, 'min') ? $n * 60 : $n);
    }

    /** "90" -> "90s", "120" -> "2 min", "1:30" -> "1min30". */
    public static function restLabel(?string $v): ?string
    {
        $sec = self::restSeconds($v);
        if ($sec === null || $sec <= 0) {
            return null;
        }
        if ($sec < 60) {
            return $sec . 's';
        }

        return $sec % 60 === 0 ? intdiv($sec, 60) . ' min' : intdiv($sec, 60) . 'min' . str_pad((string) ($sec % 60), 2, '0', STR_PAD_LEFT);
    }

    /** Linhas série a série: [['n' => 1, 'reps' => '12', 'load' => '30'], ...] */
    public static function rows(Exercise $ex): array
    {
        $reps = self::parts($ex->reps);
        $loads = self::parts($ex->load);
        $sets = (int) $ex->sets;
        if ($sets <= 0) {
            $sets = max(1, count($reps), count($loads));
        }
        $sets = min($sets, 12);
        $rows = [];
        for ($i = 0; $i < $sets; $i++) {
            $load = $loads[$i] ?? ($loads ? end($loads) : null);
            $rows[] = [
                'n' => $i + 1,
                'reps' => $reps[$i] ?? ($reps ? end($reps) : null),
                'load' => ($load === null || $load === '0') ? null : $load,
            ];
        }

        return $rows;
    }

    /** Resumo de uma linha: "4 séries · 12/10/10/8 reps · 30–40 kg". */
    public static function summary(Exercise $ex): array
    {
        $out = [];
        if ($ex->sets) {
            $out[] = $ex->sets . ' ' . ((int) $ex->sets === 1 ? 'série' : 'séries');
        }
        if ($ex->reps) {
            // "10 min", "máx" e afins ficam como estão
            $numeric = preg_match('/^[\d\/\-+ ]+$/', (string) $ex->reps);
            $out[] = $ex->reps . ($ex->isSeconds() ? ' seg' : ($numeric ? ' reps' : ''));
        }
        $loads = array_filter(self::parts($ex->load), fn ($l) => $l !== '0');
        if ($loads) {
            $nums = array_filter($loads, fn ($l) => preg_match('/^\d+([.,]\d+)?$/', $l));
            if (count($nums) === count($loads) && count(array_unique($loads)) > 1) {
                $vals = array_map(fn ($l) => (float) str_replace(',', '.', $l), $loads);
                $fmt = fn ($n) => rtrim(rtrim(number_format($n, 1, ',', ''), '0'), ',');
                $out[] = $fmt(min($vals)) . '–' . $fmt(max($vals)) . ' kg';
            } else {
                $out[] = self::kg($loads[0]) ?? $loads[0];
            }
        }

        return $out;
    }

    public static function isImage(?string $url): bool
    {
        return (bool) preg_match('/\.(gif|png|jpe?g|webp)(\?|$)/i', (string) $url);
    }

    /** Vídeo enviado pelo personal (MP4/WebM). */
    public static function isVideo(?string $url): bool
    {
        return (bool) preg_match('/\.(mp4|webm|mov)(\?|$)/i', (string) $url);
    }

    /** Vídeo 3D do catálogo da plataforma (public/media/exercicios/videos/...). */
    public static function isCatalogVideo(?string $url): bool
    {
        return self::isVideo($url) && str_contains((string) $url, '/media/exercicios/');
    }

    /** Capa (1º quadro em JPG) do vídeo do personal ou do vídeo 3D do catálogo, quando existe. */
    public static function posterUrl(?string $url): ?string
    {
        if (self::isCatalogVideo($url)) {
            $path = (string) parse_url((string) $url, PHP_URL_PATH);
            $jpg = preg_replace('~\.(mp4|webm|mov)$~i', '.jpg', $path);

            return is_file(public_path(ltrim(rawurldecode($jpg), '/')))
                ? preg_replace('~\.(mp4|webm|mov)(\?.*)?$~i', '.jpg', (string) $url)
                : null;
        }
        if (! self::isVideo($url) || ! preg_match('~/storage/(personal-videos/.+)\.(mp4|webm|mov)~i', (string) $url, $m)) {
            return null;
        }
        $jpg = $m[1] . '.jpg';

        return \Illuminate\Support\Facades\Storage::disk('public')->exists($jpg) ? \Illuminate\Support\Facades\Storage::disk('public')->url($jpg) : null;
    }
}
