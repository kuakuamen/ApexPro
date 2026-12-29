<?php

namespace App\Support;

use App\Models\Exercise;
use App\Models\WorkoutPlan;

/** Treino por extenso, para o personal conferir antes de gravar pelo assessor. */
class WorkoutText
{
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
