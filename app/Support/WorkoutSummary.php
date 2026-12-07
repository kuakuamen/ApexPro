<?php

namespace App\Support;

use App\Models\User;
use App\Models\WorkoutCheckin;
use App\Models\WorkoutDay;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Treinos finalizados pelos alunos: registro ao tocar "Finalizar treino", quadro "Treinos de hoje"
 * no painel do personal e resumo das 20h no WhatsApp dele. Sem IA.
 */
class WorkoutSummary
{
    public const SEND_FROM_HOUR = 20;

    /** Registra (ou atualiza) o treino finalizado. Null se o aluno não marcou nenhum exercício da sessão hoje. */
    public static function record(User $student, WorkoutPlan $plan, WorkoutDay $day, ?int $durationSec = null, ?Carbon $now = null): ?WorkoutCheckin
    {
        $date = ($now ?? now())->toDateString();
        $ids = $day->exercises()->pluck('id');
        $done = WorkoutLog::where('student_id', $student->id)->whereDate('date', $date)
            ->whereIn('exercise_id', $ids)->whereNotNull('completed_at')->count();
        if ($done === 0) {
            return null;
        }

        $c = WorkoutCheckin::where('student_id', $student->id)->where('workout_day_id', $day->id)->whereDate('date', $date)->first()
            ?? new WorkoutCheckin(['student_id' => $student->id, 'workout_day_id' => $day->id, 'date' => $date]);
        $c->fill([
            'personal_id' => $plan->personal_id,
            'workout_plan_id' => $plan->id,
            'day_name' => mb_substr((string) $day->name, 0, 120),
            'exercises_done' => $done,
            'exercises_total' => $ids->count(),
            'duration_sec' => $durationSec && $durationSec > 0 && $durationSec < 6 * 3600 ? $durationSec : $c->duration_sec,
        ])->save();

        return $c;
    }

    /** Treinos finalizados hoje pelos alunos do personal (mais recentes primeiro). */
    public static function today(User $personal, ?Carbon $now = null): Collection
    {
        return WorkoutCheckin::with('student')->where('personal_id', $personal->id)
            ->whereDate('date', ($now ?? now())->toDateString())
            ->orderByDesc('updated_at')->get()->filter(fn ($c) => $c->student)->values();
    }

    /** Personais que devem receber o resumo agora (20h+, ligado, celular, assinatura ativa, não recebeu hoje, alguém treinou). */
    public static function due(?Carbon $now = null): Collection
    {
        $now = $now ?? now();
        if ($now->hour < self::SEND_FROM_HOUR) {
            return collect();
        }

        return User::with('professionalSubscription')
            ->where('role', 'personal')->where('is_active', true)->where('workout_summary', true)
            ->where(fn ($q) => $q->whereNull('workout_summary_sent_on')->orWhereDate('workout_summary_sent_on', '<', $now->toDateString()))
            ->get()
            ->filter(fn (User $p) => BrazilPhone::whatsapp($p->phone) !== null && $p->hasActiveSubscription())
            ->map(fn (User $p) => ['personal' => $p, 'checkins' => self::today($p, $now)])
            ->filter(fn ($r) => $r['checkins']->isNotEmpty())
            ->values();
    }

    /** Mensagem do resumo das 20h. Quem precisa de atenção (achou pesado ou deixou recado) vem primeiro. */
    public static function message(User $personal, Collection $checkins): string
    {
        $first = explode(' ', trim($personal->name))[0];
        $students = $checkins->pluck('student_id')->unique()->count();
        $lines = ["🌙 Boa noite, {$first}! Hoje " . ($students === 1 ? '1 aluno treinou' : "{$students} alunos treinaram") . ':', ''];

        $sorted = $checkins->sortBy(fn ($c) => [$c->needsAttention() ? 0 : 1, $c->student->name])->values();
        foreach ($sorted->take(25) as $c) {
            $bits = ["{$c->exercises_done} de {$c->exercises_total} exercícios"];
            if ($c->minutes()) {
                $bits[] = $c->minutes() . ' min';
            }
            if ($c->rating) {
                $bits[] = 'achou ' . mb_strtolower(WorkoutCheckin::RATINGS[$c->rating][1]) . ' ' . WorkoutCheckin::RATINGS[$c->rating][0];
            }
            $lines[] = ($c->needsAttention() ? '⚠️ ' : '• ') . "*{$c->student->name}*: {$c->day_name}";
            $lines[] = '  ' . implode(' · ', $bits);
            if (trim((string) $c->note) !== '') {
                $lines[] = '  Recado: "' . trim($c->note) . '"';
            }
        }
        if ($sorted->count() > 25) {
            $lines[] = '• e mais ' . ($sorted->count() - 25) . ' no painel do ApexPro';
        }
        $lines[] = '';
        $lines[] = 'Bom descanso! Amanhã tem mais 💪';

        return implode("\n", $lines);
    }
}
