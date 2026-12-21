<?php

namespace App\Support;

use App\Models\StudentPlan;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Situação da mensalidade vista pelo aluno no app:
 * - locked: treino travado (plano bloqueado por falta de pagamento);
 * - today:  vence hoje;
 * - soon:   vence em até SOON_DAYS dias;
 * - late:   venceu, mas ainda está na tolerância do personal (ou "nunca travar").
 * Plano que terminou (duração definida) também trava, com ended = true: não há mensalidade para pagar.
 * O "locked" é calculado pela data (StudentPlan::locksTraining), então trava no dia do bloqueio.
 * O aluno nunca vê "já paguei": ele paga e o personal libera ao dar baixa.
 */
class StudentAccess
{
    public const SOON_DAYS = 3;

    /** @return array{state:string, plan:StudentPlan, personal:?User, due:Carbon, amount:float, days:int, ended:bool}|null */
    public static function for(User $student): ?array
    {
        if ($student->role !== 'aluno') {
            return null;
        }

        $personal = StudentContext::professional($student);
        $q = StudentPlan::where('student_id', $student->id)->whereIn('status', ['active', 'overdue', 'suspended']);
        if ($personal) {
            $q->where('personal_id', $personal->id);
        }
        $plan = $q->with('financialPlan', 'personal:id,block_students,block_after_days')->orderByRaw("status = 'suspended' desc")->latest('id')->first();
        if (! $plan || ! $plan->due_date) {
            return null;
        }

        $today = Carbon::today();
        $due = $plan->due_date->copy()->startOfDay();
        $days = (int) $today->diffInDays($due, false); // >0 faltam dias, <0 atrasado

        $state = match (true) {
            $plan->locksTraining($today) => 'locked',
            $plan->inLastCycle() => null, // não tem próxima cobrança
            $days === 0 => 'today',
            $days > 0 && $days <= self::SOON_DAYS => 'soon',
            $days < 0 => 'late', // venceu, ainda na tolerância do personal
            default => null,
        };
        if (! $state || ($state !== 'locked' && $plan->amount() <= 0)) {
            return null;
        }
        // Cartão automático em dia: não pede para pagar o que já vai ser cobrado sozinho.
        if ($state !== 'locked' && CardSubscriptions::covers($plan, $today)) {
            return null;
        }

        return [
            'state' => $state,
            'plan' => $plan,
            'personal' => $personal ?? $plan->personal,
            'due' => $due,
            'amount' => $plan->amount(),
            'days' => $days,
            'ended' => $plan->isFinished($today),
        ];
    }

    public static function locked(User $student): bool
    {
        return (self::for($student)['state'] ?? null) === 'locked';
    }
}
