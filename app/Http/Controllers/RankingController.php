<?php

namespace App\Http\Controllers;

use App\Models\WorkoutDay;
use App\Models\WorkoutPlan;
use App\Support\Ranking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Ranking mensal: pontos do aluno (treino e dieta) e as telas do aluno e do personal. */
class RankingController extends Controller
{
    /** POST /aluno/treino/{workout}/dia/{day}/finalizar → +10 (1 por dia). */
    public function finishWorkout(Request $request, WorkoutPlan $workout, WorkoutDay $day)
    {
        $me = Auth::user();
        abort_if($workout->student_id !== $me->id, 403);
        abort_if($day->workout_plan_id !== $workout->id, 404);

        $r = Ranking::workoutFinished($me, $workout, $day);
        $checkin = \App\Support\WorkoutSummary::record($me, $workout, $day, (int) $request->input('duration', 0));
        $rank = Ranking::forStudent($me);

        return response()->json([
            'ok' => true,
            'awarded' => $r['awarded'],
            'points' => $r['points'],
            'month_points' => $rank['me']['points'] ?? 0,
            'position' => $rank['me']['position'] ?? null,
            'total' => $rank['rows']->count(),
            'checkin_id' => $checkin?->id,
        ]);
    }

    /** POST /aluno/treino/checkin/{checkin} {rating?, note?}: "Como foi o treino?" na tela de fim. */
    public function rateWorkout(Request $request, \App\Models\WorkoutCheckin $checkin)
    {
        abort_if($checkin->student_id !== Auth::id(), 403);
        $v = $request->validate([
            'rating' => 'nullable|in:' . implode(',', array_keys(\App\Models\WorkoutCheckin::RATINGS)),
            'note' => 'nullable|string|max:500',
        ]);
        $checkin->fill(array_filter([
            'rating' => $v['rating'] ?? null,
            'note' => isset($v['note']) ? (trim($v['note']) ?: null) : null,
        ], fn ($x) => $x !== null))->save();

        return response()->json(['ok' => true]);
    }

    /** POST /aluno/dieta/hoje {answer: tudo|parte|nao} */
    public function dietCheckin(Request $request)
    {
        $v = $request->validate(['answer' => 'required|in:tudo,parte,nao']);
        $ev = Ranking::dietCheckin(Auth::user(), $v['answer']);
        $msg = match ($v['answer']) {
            'tudo' => 'Boa! +' . $ev->points . ' pontos no ranking 🥗',
            'parte' => 'Anotado. +' . $ev->points . ' pontos. Amanhã dá pra fechar 100% 💪',
            default => 'Anotado. Amanhã é um novo dia 🙂',
        };

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'points' => $ev->points, 'message' => $msg])
            : back()->with('success', $msg);
    }

    /** GET /aluno/ranking */
    public function student()
    {
        $me = Auth::user();

        return view('student.ranking', Ranking::forStudent($me) + [
            'meUser' => $me,
            'month' => ucfirst(now()->locale('pt_BR')->translatedFormat('F')),
            'dietToday' => Ranking::dietAnswerToday($me),
            'hasDiet' => Ranking::hasDiet($me),
        ]);
    }

    /** GET /personal/ranking */
    public function personal()
    {
        return view('personal.ranking', [
            'rows' => Ranking::forPersonal(Auth::user()),
            'month' => ucfirst(now()->locale('pt_BR')->translatedFormat('F')),
        ]);
    }
}
