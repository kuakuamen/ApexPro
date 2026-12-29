<?php

namespace App\Http\Controllers\Assistant;

use App\Http\Controllers\Assistant\Concerns\AssistantHelpers;
use App\Http\Controllers\Controller;
use App\Models\WorkoutCheckin;
use App\Support\InactiveStudents;
use App\Support\Ranking;
use App\Support\WorkoutSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Quem treinou, quem está parado e ranking do mês: só consulta, com as mesmas contas do painel. */
class TrainingsController extends Controller
{
    use AssistantHelpers;

    private const MAX_DAYS = 92;
    private const MAX_ROWS = 100;

    /** Treinos finalizados no app. Sem datas: hoje. */
    public function index(Request $request)
    {
        $v = $request->validate([
            'date' => 'nullable|date_format:Y-m-d',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
            'student_id' => 'nullable|integer',
        ]);
        $from = Carbon::parse($v['date'] ?? $v['from'] ?? $v['to'] ?? now())->startOfDay();
        $to = Carbon::parse($v['date'] ?? $v['to'] ?? now())->startOfDay();
        if ($to->lt($from) || $from->diffInDays($to) >= self::MAX_DAYS) {
            return $this->fail('bad_period', 'Período inválido: a data final vem depois da inicial e o máximo é ' . self::MAX_DAYS . ' dias.');
        }

        $rows = WorkoutSummary::between($this->me(), $from, $to);
        if (! empty($v['student_id'])) {
            $s = $this->ownStudent($v['student_id']);
            $rows = $rows->where('student_id', $s->id)->values();
        }

        return $this->ok([
            'today' => now()->toDateString(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'workouts_count' => $rows->count(),
            'students_count' => $rows->pluck('student_id')->unique()->count(),
            'by_student' => $from->eq($to) ? null : $rows->groupBy('student_id')->map(fn ($g) => [
                'student_id' => $g[0]->student_id, 'student' => $g[0]->student->name, 'workouts' => $g->count(),
            ])->sortBy([['workouts', 'desc'], ['student', 'asc']])->values(),
            'truncated' => $rows->count() > self::MAX_ROWS,
            'workouts' => $rows->take(self::MAX_ROWS)->map(fn (WorkoutCheckin $c) => [
                'date' => $c->date->toDateString(),
                'student_id' => $c->student_id,
                'student' => $c->student->name,
                'workout' => $c->day_name,
                'exercises_done' => $c->exercises_done,
                'exercises_total' => $c->exercises_total,
                'minutes' => $c->minutes(),
                'rating' => WorkoutCheckin::RATINGS[$c->rating][1] ?? null,
                'note' => trim((string) $c->note) ?: null,
                'needs_attention' => $c->needsAttention(),
            ])->values(),
        ]);
    }

    /** Alunos ativos com treino que não treinam há 5 dias ou mais (quadro da Tela Inicial). */
    public function inactive()
    {
        $rows = InactiveStudents::for($this->me());

        return $this->ok([
            'min_days' => InactiveStudents::MIN_DAYS,
            'count' => $rows->count(),
            'students' => $rows->map(fn ($r) => [
                'student_id' => $r['student']->id,
                'student' => $r['student']->name,
                'days_without_training' => $r['days'],
                'last_training_date' => $r['last']?->toDateString(),
            ])->values(),
        ]);
    }

    /** Ranking do mês (padrão: o atual). */
    public function ranking(Request $request)
    {
        $v = $request->validate(['month' => 'nullable|date_format:Y-m']);
        $month = isset($v['month']) ? Carbon::createFromFormat('Y-m-d', $v['month'] . '-01') : now();
        [$with, $without] = Ranking::forPersonal($this->me(), $month)->partition(fn ($r) => $r['points'] > 0);

        return $this->ok([
            'month' => $month->format('Y-m'),
            'rules' => ['workout' => Ranking::WORKOUT_POINTS, 'diet' => Ranking::DIET_POINTS],
            'ranking' => $with->map(fn ($r) => [
                'position' => $r['position'], 'student_id' => $r['student']->id, 'student' => $r['student']->name,
                'points' => $r['points'], 'workouts' => $r['treinos'], 'diet_days' => $r['dietas'],
            ])->values(),
            'without_points' => $without->map(fn ($r) => $r['student']->name)->values(),
        ]);
    }
}
