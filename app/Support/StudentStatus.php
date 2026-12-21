<?php

namespace App\Support;

use App\Models\StudentPlan;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Situação de cada aluno na lista do personal:
 * - ativo:     pagamento em dia (ou sem plano no financeiro);
 * - bloqueado: venceu e não pagou (bloqueado a partir do dia seguinte ao vencimento) ou acesso suspenso;
 * - inativo:   a partir do StudentPlan::INACTIVE_FROM_DAY-º dia sem pagamento, ou desativado pelo personal,
 *              ou com o plano de duração definida já terminado.
 *
 * Calculado pela data de vencimento, então a lista fica certa mesmo antes da rotina da meia-noite rodar.
 */
class StudentStatus
{
    public const ACTIVE = 'ativo';
    public const BLOCKED = 'bloqueado';
    public const INACTIVE = 'inativo';

    /**
     * @param  Collection<int, User>  $students
     * @return Collection<int, array{status:string, label:string, detail:string, due_date:?Carbon, has_plan:bool}>  por student_id
     */
    public static function forStudents(User $personal, Collection $students): Collection
    {
        $plans = StudentPlan::where('personal_id', $personal->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->groupBy('student_id');

        return $students->mapWithKeys(fn (User $s) => [$s->id => self::resolve($s, $plans->get($s->id, collect()))]);
    }

    /** Situação de todos os alunos do personal: a mesma conta de Meus alunos, tela inicial, Financeiro e Planos. */
    public static function forPersonal(User $personal): Collection
    {
        return self::forStudents($personal, $personal->students()->get());
    }

    public static function resolve(User $student, Collection $plans): array
    {
        $today = Carbon::today();

        if (! $student->is_active) {
            return self::make(self::INACTIVE, 'Inativo', 'Desativado por você', null, $plans->isNotEmpty());
        }

        if ($plans->isEmpty()) {
            return self::make(self::ACTIVE, 'Ativo', 'Sem plano no financeiro', null, false);
        }

        // O pior plano do aluno decide (normalmente ele só tem um).
        $worst = null;
        $worstRank = -1;
        foreach ($plans as $plan) {
            $due = $plan->due_date;
            $daysLate = $due && $due->lt($today) ? (int) $due->diffInDays($today) : 0;

            if ($plan->isFinished($today)) {
                $res = self::make(self::INACTIVE, 'Inativo', 'Plano terminou em ' . $due->format('d/m'), $due, true);
                $rank = 2;
            } elseif ($daysLate >= StudentPlan::INACTIVE_FROM_DAY) {
                $res = self::make(self::INACTIVE, 'Inativo', 'Sem pagamento desde ' . $due->format('d/m'), $due, true);
                $rank = 2;
            } elseif ($daysLate > 0 || in_array($plan->status, ['suspended', 'overdue'], true)) {
                $detail = $daysLate > 0
                    ? 'Venceu ' . $due->format('d/m') . ' · inativo em ' . (StudentPlan::INACTIVE_FROM_DAY - $daysLate) . ' dia(s)'
                    : 'Acesso suspenso por você';
                $res = self::make(self::BLOCKED, 'Bloqueado', $detail, $due, true);
                $rank = 1;
            } else {
                $res = self::make(self::ACTIVE, 'Ativo', $due ? ($plan->inLastCycle() ? 'Plano termina ' : 'Vence ') . $due->format('d/m') : 'Pagamento em dia', $due, true);
                $rank = 0;
            }

            if ($rank > $worstRank) {
                [$worst, $worstRank] = [$res, $rank];
            }
        }

        return $worst;
    }

    private static function make(string $status, string $label, string $detail, ?Carbon $due, bool $hasPlan): array
    {
        return ['status' => $status, 'label' => $label, 'detail' => $detail, 'due_date' => $due, 'has_plan' => $hasPlan];
    }
}
