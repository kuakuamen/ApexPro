<?php

namespace App\Support;

use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Evolução das cargas: o que o aluno anotou em cada série (kg e repetições) na tela de treino.
 * O histórico de um exercício junta todos os treinos do aluno pelo nome do exercício,
 * para não zerar quando o personal monta um treino novo.
 */
class LoadProgress
{
    /** "22,5", "22.5kg", "20 kg" → 22.5; texto sem número → null. */
    public static function kg($v): ?float
    {
        if (! preg_match('/\d+(?:[.,]\d+)?/', (string) $v, $m)) {
            return null;
        }
        $n = (float) str_replace(',', '.', $m[0]);

        return $n > 0 && $n < 1000 ? $n : null;
    }

    public static function reps($v): ?int
    {
        return preg_match('/\d+/', (string) $v, $m) ? (int) $m[0] : null;
    }

    public static function key(string $name): string
    {
        return Str::of(Str::ascii($name))->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->trim()->value();
    }

    /**
     * Uma linha por exercício do treino (na ordem dos dias), cada uma com os pontos por dia:
     * date, top (maior carga), reps (repetições nessa carga), volume (soma de kg x reps) e sets.
     */
    public static function forWorkout(WorkoutPlan $workout): Collection
    {
        $workout->loadMissing('days.exercises');
        $exercises = $workout->days->sortBy('order')->flatMap(fn ($d) => $d->exercises->map(fn ($e) => ['ex' => $e, 'day' => $d->name]));

        return self::forExercises((int) $workout->student_id, $exercises);
    }

    /** Todos os exercícios dos treinos do aluno (um por nome), agrupados pelo nome do treino onde aparece primeiro. */
    public static function forPlans(int $studentId, Collection $plans): Collection
    {
        $exercises = $plans->flatMap(fn (WorkoutPlan $w) => $w->days->sortBy('order')->flatMap(fn ($d) => $d->exercises->map(fn ($e) => ['ex' => $e, 'day' => $w->name])));

        return self::forExercises($studentId, $exercises);
    }

    /** @param Collection<int, array{ex: \App\Models\Exercise, day: string}> $exercises */
    public static function forExercises(int $studentId, Collection $exercises): Collection
    {
        if (! $studentId || $exercises->isEmpty()) {
            return collect();
        }

        $wanted = $exercises->map(fn ($r) => self::key($r['ex']->name))->unique()->flip();
        $logs = WorkoutLog::query()
            ->join('exercises', 'exercises.id', '=', 'workout_logs.exercise_id')
            ->where('workout_logs.student_id', $studentId)
            ->whereNotNull('workout_logs.sets_data')
            ->orderBy('workout_logs.date')
            ->get(['workout_logs.date', 'workout_logs.sets_data', 'exercises.name as ex_name']);

        $byKey = [];
        foreach ($logs as $log) {
            $k = self::key((string) $log->ex_name);
            if (! $wanted->has($k)) {
                continue;
            }
            $date = Carbon::parse($log->date)->toDateString();
            foreach ((array) $log->sets_data as $s) {
                $kg = self::kg($s['kg'] ?? null);
                if ($kg === null || (isset($s['done']) && ! $s['done'])) {
                    continue;
                }
                $byKey[$k][$date][] = ['kg' => $kg, 'reps' => self::reps($s['reps'] ?? null)];
            }
        }

        $seen = [];
        $rows = collect();
        foreach ($exercises as $r) {
            $k = self::key($r['ex']->name);
            if (isset($seen[$k])) {
                continue;
            }
            $seen[$k] = true;
            $points = collect($byKey[$k] ?? [])->map(function ($sets, $date) {
                $top = collect($sets)->sortByDesc(fn ($s) => [$s['kg'], $s['reps'] ?? 0])->first();

                return [
                    'date' => $date,
                    'top' => $top['kg'],
                    'reps' => $top['reps'],
                    'volume' => (int) round(collect($sets)->sum(fn ($s) => $s['kg'] * ($s['reps'] ?? 0))),
                    'sets' => count($sets),
                ];
            })->sortKeys()->values();

            $first = $points->first();
            $last = $points->last();
            // Último recorde: o dia em que a carga passou de tudo que veio antes
            $lastUp = null;
            $best = 0;
            foreach ($points as $i => $pt) {
                if ($i > 0 && $pt['top'] > $best) {
                    $lastUp = $pt['date'];
                }
                $best = max($best, $pt['top']);
            }
            $rows->push([
                'name' => $r['ex']->name,
                'day' => $r['day'],
                'planned' => $r['ex']->load,
                'points' => $points,
                'first' => $first,
                'last' => $last,
                'best' => $points->max('top'),
                'delta' => ($first && $last && $points->count() > 1) ? round($last['top'] - $first['top'], 1) : null,
                'pct' => ($first && $last && $points->count() > 1 && $first['top'] > 0) ? (int) round(($last['top'] - $first['top']) / $first['top'] * 100) : null,
                'last_up' => $lastUp,
            ]);
        }

        return $rows;
    }
}
