<?php

namespace App\Support;

use App\Models\ProfessionalStudent;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Alunos ATIVOS que pararam de treinar.
 * Só conta aluno com situação "ativo" (StudentStatus) e com pelo menos um treino ativo.
 * Dias parados = desde o último exercício registrado; se o personal passou um treino novo depois disso, conta a partir dele.
 */
class InactiveStudents
{
    /** Dias em que o aviso vai no WhatsApp do personal (uma vez cada). */
    public const ALERT_DAYS = [5, 10];
    /** A partir de quantos dias o aluno aparece no painel. */
    public const MIN_DAYS = 5;

    /** @return Collection<int, array{student: User, link_id: int, days: int, last: ?Carbon}> do maior para o menor */
    public static function for(User $personal, ?Carbon $now = null): Collection
    {
        $today = ($now ?? now())->copy()->startOfDay();

        $links = ProfessionalStudent::with('student')->where('professional_id', $personal->id)->get()
            ->filter(fn ($l) => $l->student && $l->student->role === 'aluno');
        if ($links->isEmpty()) {
            return collect();
        }
        $students = $links->pluck('student');
        $status = StudentStatus::forStudents($personal, $students);

        $plans = WorkoutPlan::where('personal_id', $personal->id)->where('is_active', true)
            ->whereIn('student_id', $students->pluck('id'))
            ->selectRaw('student_id, MAX(created_at) as newest')->groupBy('student_id')->pluck('newest', 'student_id');
        $lastLogs = WorkoutLog::whereIn('student_id', $students->pluck('id'))
            ->selectRaw('student_id, MAX(date) as last')->groupBy('student_id')->pluck('last', 'student_id');

        return $links->map(function ($l) use ($status, $plans, $lastLogs, $today) {
            $s = $l->student;
            if (($status[$s->id]['status'] ?? null) !== StudentStatus::ACTIVE || ! isset($plans[$s->id])) {
                return null;
            }
            $last = isset($lastLogs[$s->id]) ? Carbon::parse($lastLogs[$s->id])->startOfDay() : null;
            $newPlan = Carbon::parse($plans[$s->id])->startOfDay();
            $ref = $last && $last->gte($newPlan) ? $last : $newPlan;
            $days = (int) $ref->diffInDays($today);

            return ['student' => $s, 'link_id' => $l->id, 'days' => $days, 'last' => $last];
        })->filter()->filter(fn ($r) => $r['days'] >= self::MIN_DAYS)
            ->sortByDesc('days')->values();
    }

    /** Só os que estão exatamente num dia de aviso (5 ou 10), para o lembrete da manhã. */
    public static function alertsToday(User $personal, ?Carbon $now = null): Collection
    {
        return self::for($personal, $now)->filter(fn ($r) => in_array($r['days'], self::ALERT_DAYS, true))->values();
    }

    /** Texto que o personal manda ao aluno sumido. */
    public static function studentText(User $student, int $days): string
    {
        $name = explode(' ', trim($student->name))[0];

        return $days >= 10
            ? "Oi, {$name}! Tudo bem por aí? Faz uns dias que você não aparece nos treinos e fiquei preocupado. Aconteceu alguma coisa? "
              . 'Se precisar, a gente ajusta o treino pra caber na sua rotina. Bora voltar? 💪'
            : "Oi, {$name}! Senti sua falta nos treinos esses dias. Tá tudo certo? Bora retomar essa semana? 💪";
    }
}
