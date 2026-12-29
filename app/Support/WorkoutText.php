<?php

namespace App\Support;

use App\Models\Exercise;
use App\Models\WorkoutPlan;
use Illuminate\Support\Str;

/** Treino por extenso, para o personal conferir antes de gravar pelo assessor. */
class WorkoutText
{
    /** Só estes nomes, inteiros, são descanso: "Descanso ativo na bike" ou "Agachamento com descanso" são exercícios. */
    private const REST = ['descanso', 'dia de descanso', 'descanso total', 'dia off', 'day off', 'off', 'folga', 'repouso', 'dia de folga'];
    /** Exercícios parados, medidos em tempo. */
    private const HOLDS = ['prancha', 'prancha abdominal', 'prancha frontal', 'prancha lateral', 'prancha isometrica', 'isometria'];

    /**
     * Dois enganos comuns da IA ao ler uma ficha: dia de descanso virando dia de treino, e a regra geral de
     * repetições ("10 a 12 em tudo") virando segundos na prancha. Nada some calado: o que mudou volta em avisos.
     * @return array{0: array, 1: string[]}
     */
    public static function tidy(array $data): array
    {
        if (! is_array($data['days'] ?? null)) {
            return [$data, []];
        }
        $key = fn ($x) => is_string($x) ? Str::of($x)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->squish()->toString() : '';
        $list = fn ($d) => is_array($d) && is_array($d['exercises'] ?? null) ? $d['exercises'] : [];
        $isRest = fn ($x) => in_array($key($x), self::REST, true);
        $told = [];

        $days = $rest = [];
        $last = null;
        foreach ($data['days'] as $d) {
            $names = array_map(fn ($e) => is_array($e) ? ($e['name'] ?? null) : null, $list($d));
            $name = is_array($d) ? ($d['name'] ?? null) : null;
            $onlyRest = $names ? count(array_filter($names, $isRest)) === count($names) : $isRest($name);
            if ($onlyRest) {
                $rest[] = 'Dia de descanso ' . ($last ? "depois de {$last}." : 'antes do primeiro treino.');
                continue;
            }
            $days[] = $d;
            $last = is_string($name) ? $name : $last;
        }
        if ($rest && $days) {
            $data['days'] = $days;
            $data['notes'] = trim((is_string($data['notes'] ?? null) ? $data['notes'] : '') . "\n" . implode("\n", $rest));
            $told[] = 'O dia de descanso foi para as observações gerais, sem virar dia de treino.';
        }

        // Faixa ("10-12") usada em repetições por outros exercícios do mesmo treino. Tempo escrito como "10-12 seg" fica.
        $range = fn ($x) => is_string($x) && preg_match('/^(\d+)\s*(?:-|a|à|até)\s*(\d+)$/iu', $x, $m) ? "{$m[1]}-{$m[2]}" : null;
        $timed = fn ($e) => ($e['exercise_type'] ?? null) === 'seconds' || in_array($key($e['name'] ?? null), self::HOLDS, true);
        $common = collect($data['days'])->flatMap($list)->filter(fn ($e) => is_array($e) && ! $timed($e))
            ->map(fn ($e) => $range($e['reps'] ?? null))->filter()->countBy();
        foreach ($data['days'] as $i => $d) {
            foreach ($list($d) as $j => $e) {
                $r = is_array($e) && $timed($e) ? $range($e['reps'] ?? null) : null;
                if ($r && ($common[$r] ?? 0) >= 2) {
                    $data['days'][$i]['exercises'][$j]['reps'] = null;
                    $told[] = "{$e['name']}: tempo em branco, porque {$r} é a faixa de repetições dos outros exercícios. Se for tempo mesmo, escreva \"{$r} seg\".";
                }
            }
        }

        return [$data, $told];
    }

    /** @return array<int, array{name: string, exercises: string[]}> */
    public static function days(WorkoutPlan $plan): array
    {
        return $plan->days->sortBy('order')->values()->map(function ($day) {
            $list = $day->exercises->sortBy('order')->values();
            $sizes = $list->pluck('group_key')->filter()->countBy();

            return [
                'name' => $day->name,
                'exercises' => $list->map(fn (Exercise $e, int $i) => ($i + 1) . '. ' . self::line($e)
                    . ($i > 0 && $e->group_key && $sizes[$e->group_key] > 1 && $list[$i - 1]->group_key === $e->group_key ? ' [junto com o anterior]' : ''))->all(),
            ];
        })->all();
    }

    public static function line(Exercise $ex): string
    {
        $bits = SetPlan::summary($ex);
        if ($rest = SetPlan::restLabel($ex->rest_time)) {
            $bits[] = "descanso {$rest}";
        }
        if ($ex->observation) {
            $bits[] = "obs.: {$ex->observation}";
        }

        return $ex->name . ($bits ? ' (' . implode(', ', $bits) . ')' : '');
    }

    /** Resposta da prévia em um texto só (cartão "Confirmar" do painel). */
    public static function full(array $p): string
    {
        $out = [];
        foreach ($p['days'] as $d) {
            $out[] = "\n{$d['name']}\n" . implode("\n", $d['exercises']);
        }
        if ($p['notes']) {
            $out[] = "\nObservações gerais: {$p['notes']}";
        }
        if ($p['custom_exercises_without_video']) {
            $out[] = "\nSem vídeo: " . implode(', ', $p['custom_exercises_without_video']);
        }
        foreach ($p['warnings'] as $w) {
            $out[] = "\n{$w}";
        }

        return implode("\n", $out);
    }
}
