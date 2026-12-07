<?php

namespace App\Support;

use App\Models\DietPlan;
use App\Models\ProfessionalStudent;
use App\Models\ScoreEvent;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Ranking mensal dos alunos de cada personal.
 * Pontos: treino finalizado +10 (1 por dia); dieta do dia: segui tudo +5, em parte +2, não segui 0 (1 por dia).
 * Zera todo mês. Não usa IA.
 */
class Ranking
{
    public const WORKOUT_POINTS = 10;
    public const DIET_POINTS = ['tudo' => 5, 'parte' => 2, 'nao' => 0];
    public const DIET_LABELS = ['tudo' => 'Segui tudo', 'parte' => 'Segui em parte', 'nao' => 'Não segui'];

    /**
     * Aluno finalizou o treino: +10, uma vez por dia, e só se marcou pelo menos um exercício dessa sessão hoje.
     * @return array{awarded: bool, points: int}
     */
    public static function workoutFinished(User $student, WorkoutPlan $plan, \App\Models\WorkoutDay $day, ?Carbon $now = null): array
    {
        $date = ($now ?? now())->toDateString();
        $did = WorkoutLog::where('student_id', $student->id)->whereDate('date', $date)
            ->whereIn('exercise_id', $day->exercises()->pluck('id'))->whereNotNull('completed_at')->exists();
        if (! $did) {
            return ['awarded' => false, 'points' => 0];
        }
        if (ScoreEvent::where('student_id', $student->id)->where('type', 'treino')->whereDate('date', $date)->exists()) {
            return ['awarded' => false, 'points' => 0];
        }
        try {
            ScoreEvent::create(['student_id' => $student->id, 'type' => 'treino', 'date' => $date,
                'points' => self::WORKOUT_POINTS, 'detail' => mb_substr($day->name, 0, 120)]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            return ['awarded' => false, 'points' => 0]; // dois cliques ao mesmo tempo
        }

        return ['awarded' => true, 'points' => self::WORKOUT_POINTS];
    }

    /** Resposta do "Como foi sua dieta hoje?" (pode trocar no mesmo dia). */
    public static function dietCheckin(User $student, string $answer, ?Carbon $now = null): ScoreEvent
    {
        $date = ($now ?? now())->toDateString();
        $ev = ScoreEvent::where('student_id', $student->id)->where('type', 'dieta')->whereDate('date', $date)->first()
            ?? new ScoreEvent(['student_id' => $student->id, 'type' => 'dieta', 'date' => $date]);
        $ev->fill(['points' => self::DIET_POINTS[$answer], 'detail' => $answer])->save();

        return $ev;
    }

    public static function dietAnswerToday(User $student, ?Carbon $now = null): ?string
    {
        return ScoreEvent::where('student_id', $student->id)->where('type', 'dieta')
            ->whereDate('date', ($now ?? now())->toDateString())->value('detail');
    }

    /** O aluno tem dieta ativa? (o cartão da dieta só aparece para quem tem) */
    public static function hasDiet(User $student): bool
    {
        return DietPlan::where('student_id', $student->id)->where('is_active', true)->exists();
    }

    /**
     * Ranking do mês dos alunos ativos de um personal.
     * @return Collection<int, array{student: User, points: int, treinos: int, dietas: int, position: int}>
     */
    public static function forPersonal(User $personal, ?Carbon $now = null): Collection
    {
        $now = $now ?? now();
        $students = ProfessionalStudent::with('student')->where('professional_id', $personal->id)->get()
            ->pluck('student')->filter(fn ($s) => $s && $s->role === 'aluno' && $s->is_active)->keyBy('id');
        if ($students->isEmpty()) {
            return collect();
        }

        $sums = ScoreEvent::whereIn('student_id', $students->keys())
            ->whereDate('date', '>=', $now->copy()->startOfMonth()->toDateString())
            ->whereDate('date', '<=', $now->copy()->endOfMonth()->toDateString())
            ->selectRaw("student_id, SUM(points) as pts, SUM(CASE WHEN type = 'treino' THEN 1 ELSE 0 END) as treinos, SUM(CASE WHEN type = 'dieta' AND points > 0 THEN 1 ELSE 0 END) as dietas")
            ->groupBy('student_id')->get()->keyBy('student_id');

        $rows = $students->map(fn (User $s) => [
            'student' => $s,
            'points' => (int) ($sums[$s->id]->pts ?? 0),
            'treinos' => (int) ($sums[$s->id]->treinos ?? 0),
            'dietas' => (int) ($sums[$s->id]->dietas ?? 0),
        ])->sortBy([['points', 'desc'], ['treinos', 'desc'], [fn ($r) => $r['student']->name, 'asc']])->values();

        // Empate em pontos = mesma posição
        $pos = 0;
        $last = null;

        return $rows->map(function ($r, $i) use (&$pos, &$last) {
            if ($r['points'] !== $last) {
                $pos = $i + 1;
                $last = $r['points'];
            }

            return $r + ['position' => $pos];
        });
    }

    /** Ranking visto pelo aluno: o do personal dele (o primeiro vínculo do tipo personal). */
    public static function forStudent(User $student, ?Carbon $now = null): array
    {
        $link = ProfessionalStudent::where('student_id', $student->id)->orderByRaw("CASE WHEN type = 'personal' THEN 0 ELSE 1 END")->first();
        $personal = $link ? User::find($link->professional_id) : null;
        $rows = $personal ? self::forPersonal($personal, $now) : collect();
        $me = $rows->firstWhere(fn ($r) => $r['student']->id === $student->id);

        return ['personal' => $personal, 'rows' => $rows, 'me' => $me];
    }

    /** "Ana P." */
    public static function shortName(User $u): string
    {
        $parts = preg_split('/\s+/', trim($u->name)) ?: [''];

        return count($parts) > 1 ? $parts[0] . ' ' . mb_strtoupper(mb_substr(end($parts), 0, 1)) . '.' : $parts[0];
    }
}
