<?php

namespace App\Support;

use App\Models\FinancialPlan;
use App\Models\Payment;
use App\Models\StudentPlan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Plano do aluno: vincular, trocar e encerrar.
 * Usado pelo cadastro/edição do aluno, pela antiga tela de vínculos e pelo assistente do WhatsApp.
 */
class StudentBilling
{
    /** Próximo vencimento a partir de uma data, conforme a periodicidade. */
    public static function nextDue(Carbon|string $from, string $periodicity, ?int $customDays = null): Carbon
    {
        $d = Carbon::parse($from)->startOfDay();

        return match ($periodicity) {
            'quarterly'  => $d->addMonthsNoOverflow(3),
            'semiannual' => $d->addMonthsNoOverflow(6),
            'annual'     => $d->addYearNoOverflow(),
            'custom'     => $d->addDays($customDays ?: 30),
            default      => $d->addMonthNoOverflow(),
        };
    }

    /** Plano em andamento do aluno com este personal (em dia, atrasado ou bloqueado). */
    public static function current(int $personalId, int $studentId): ?StudentPlan
    {
        return StudentPlan::with('financialPlan')
            ->where('personal_id', $personalId)
            ->where('student_id', $studentId)
            ->latest('id')
            ->first();
    }

    /**
     * Vincula o aluno ao plano.
     * - 1ª cobrança vence no início (start_date): paga agora ou fica pendente;
     * - a próxima fica agendada para due_date (padrão: início + periodicidade).
     *
     * $o: start_date, due_date?, price?, paid_now (bool), payment_method?, discount_type? (none|fixed|percent), discount_value?
     */
    public static function assign(int $personalId, int $studentId, FinancialPlan $plan, array $o): StudentPlan
    {
        return DB::transaction(function () use ($personalId, $studentId, $plan, $o) {
            $start = Carbon::parse($o['start_date'] ?? Carbon::today())->startOfDay();
            $periodicity = $o['periodicity'] ?? $plan->periodicity;
            $customDays = $o['custom_days'] ?? $plan->custom_days;
            $due = isset($o['due_date']) && $o['due_date'] ? Carbon::parse($o['due_date']) : self::nextDue($start, $periodicity, $customDays);
            $price = isset($o['price']) && $o['price'] !== '' && $o['price'] !== null ? round((float) $o['price'], 2) : null;
            if ($price !== null && $price === round((float) $plan->price, 2)) {
                $price = null; // igual ao do plano: segue o plano se ele mudar
            }

            $sp = StudentPlan::create([
                'student_id'        => $studentId,
                'personal_id'       => $personalId,
                'financial_plan_id' => $plan->id,
                'price'             => $price,
                'start_date'        => $start->toDateString(),
                'due_date'          => $due->toDateString(),
                'periodicity'       => $periodicity,
                'custom_days'       => $customDays,
                'status'            => 'active',
            ]);
            $sp->setRelation('financialPlan', $plan);
            $amount = $sp->amount();

            $paidNow = (bool) ($o['paid_now'] ?? false);
            $entry = $amount;
            $dType = $o['discount_type'] ?? 'none';
            $dVal = (float) ($o['discount_value'] ?? 0);
            if ($paidNow && $dVal > 0) {
                $entry = $dType === 'percent' ? max(0, round($amount * (1 - min($dVal, 100) / 100), 2))
                    : ($dType === 'fixed' ? max(0, $amount - $dVal) : $amount);
            }

            Payment::create([
                'student_plan_id' => $sp->id,
                'student_id'      => $studentId,
                'personal_id'     => $personalId,
                'amount'          => $entry,
                'original_amount' => $amount,
                'due_date'        => $start->toDateString(),
                'paid_at'         => $paidNow ? Carbon::today() : null,
                'status'          => $paidNow ? 'paid' : 'pending',
                'payment_method'  => $paidNow ? ($o['payment_method'] ?? null) : null,
            ]);

            Payment::create([
                'student_plan_id' => $sp->id,
                'student_id'      => $studentId,
                'personal_id'     => $personalId,
                'amount'          => $amount,
                'original_amount' => $amount,
                'due_date'        => $due->toDateString(),
                'status'          => 'pending',
            ]);

            return $sp;
        });
    }

    /**
     * Troca plano, valor e/ou próximo vencimento. Cobranças em aberto que ainda não venceram
     * passam a ter o valor novo; as já pagas ou vencidas ficam como estão.
     */
    public static function change(StudentPlan $sp, FinancialPlan $plan, $price, ?string $nextDue = null): StudentPlan
    {
        return DB::transaction(function () use ($sp, $plan, $price, $nextDue) {
            $price = $price !== '' && $price !== null ? round((float) $price, 2) : null;
            if ($price !== null && $price === round((float) $plan->price, 2)) {
                $price = null;
            }
            $planChanged = $sp->financial_plan_id !== $plan->id;
            $oldDue = $sp->due_date?->toDateString();

            $sp->fill([
                'financial_plan_id' => $plan->id,
                'price'             => $price,
                'periodicity'       => $planChanged ? $plan->periodicity : $sp->periodicity,
                'custom_days'       => $planChanged ? $plan->custom_days : $sp->custom_days,
            ]);
            if ($nextDue && $nextDue !== $oldDue) {
                $sp->due_date = $nextDue;
                if ($sp->status !== 'active' && Carbon::parse($nextDue)->gte(Carbon::today())) {
                    $sp->status = 'active';
                }
            }
            $sp->save();
            $sp->setRelation('financialPlan', $plan);

            $open = Payment::where('student_plan_id', $sp->id)
                ->where('status', 'pending')
                ->whereDate('due_date', '>=', Carbon::today());
            (clone $open)->update(['amount' => $sp->amount(), 'original_amount' => $sp->amount()]);
            if ($nextDue && $oldDue && $nextDue !== $oldDue) {
                Payment::where('student_plan_id', $sp->id)->where('status', 'pending')
                    ->whereDate('due_date', $oldDue)->update(['due_date' => $nextDue]);
            }

            return $sp;
        });
    }

    /**
     * Encerra o plano (aluno parou). Cobranças futuras em aberto são apagadas;
     * o que já foi pago e o que ficou devendo continuam no histórico, sem plano.
     */
    public static function end(StudentPlan $sp): void
    {
        DB::transaction(function () use ($sp) {
            Payment::where('student_plan_id', $sp->id)->where('status', 'pending')
                ->whereDate('due_date', '>=', Carbon::today())->delete();
            Payment::where('student_plan_id', $sp->id)->update(['student_plan_id' => null]);
            $sp->delete();
        });
    }
}
