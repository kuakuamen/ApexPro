<?php

namespace App\Support;

use App\Models\FinancialPlan;
use App\Models\Payment;
use App\Models\Sale;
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
     * - a próxima fica agendada para due_date (padrão: início + periodicidade);
     * - plano de uma vez só não tem próxima: due_date é o dia em que ele termina.
     *
     * $o: start_date, due_date?, price?, paid_now (bool), payment_method?, discount_type? (none|fixed|percent), discount_value?,
     *     replaced? (snapshot() do contrato que esta venda substitui)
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
                'duration_cycles'   => $plan->duration_cycles,
                'charges_left'      => $plan->duration_cycles ? $plan->duration_cycles - 1 : null, // a 1ª é a de hoje
                'status'            => 'active',
            ]);
            $sp->setRelation('financialPlan', $plan);
            $amount = $sp->amount();

            // Contrato novo = venda nova (histórico do aluno, aba Vendas).
            self::recordSale($sp, $plan, $start, $o['replaced'] ?? null);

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

            if ($sp->inLastCycle()) {
                return $sp;
            }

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
    public static function change(StudentPlan $sp, FinancialPlan $plan, $price, ?string $nextDue = null, ?string $reason = null): StudentPlan
    {
        return DB::transaction(function () use ($sp, $plan, $price, $nextDue, $reason) {
            $price = $price !== '' && $price !== null ? round((float) $price, 2) : null;
            if ($price !== null && $price === round((float) $plan->price, 2)) {
                $price = null;
            }
            $planChanged = $sp->financial_plan_id !== $plan->id;
            $previous = $planChanged ? self::snapshot($sp) : null;
            $oldDue = $sp->due_date?->toDateString();
            // O plano antigo já não tinha mais cobranças: o novo começa quando ele termina (ou hoje, se já terminou).
            $restart = $planChanged && $sp->inLastCycle();
            if ($restart) {
                $nextDue = Carbon::parse($nextDue ?: $oldDue)->max(Carbon::today())->toDateString();
            }

            $sp->fill([
                'financial_plan_id' => $plan->id,
                'price'             => $price,
                'periodicity'       => $planChanged ? $plan->periodicity : $sp->periodicity,
                'custom_days'       => $planChanged ? $plan->custom_days : $sp->custom_days,
                'duration_cycles'   => $planChanged ? $plan->duration_cycles : $sp->duration_cycles,
                'charges_left'      => $planChanged ? $plan->duration_cycles : $sp->charges_left,
            ]);
            if ($nextDue && $nextDue !== $oldDue) {
                $sp->due_date = $nextDue;
                if ($sp->status !== 'active' && Carbon::parse($nextDue)->gte(Carbon::today())) {
                    $sp->status = 'active';
                }
            }
            $sp->save();
            $sp->setRelation('financialPlan', $plan);

            // Trocou de plano: a venda do plano antigo é encerrada e entra a venda do plano novo.
            if ($planChanged) {
                self::closeSales($sp, $reason ?: 'Mudança de contrato');
                self::recordSale($sp, $plan, Carbon::today(), $previous);
            }

            $open = Payment::where('student_plan_id', $sp->id)
                ->where('status', 'pending')
                ->whereDate('due_date', '>=', Carbon::today());
            (clone $open)->update(['amount' => $sp->amount(), 'original_amount' => $sp->amount()]);
            if ($nextDue && $oldDue && $nextDue !== $oldDue) {
                Payment::where('student_plan_id', $sp->id)->where('status', 'pending')
                    ->whereDate('due_date', $oldDue)->update(['due_date' => $nextDue]);
            }
            if ($restart && ! Payment::where('student_plan_id', $sp->id)->whereIn('status', ['pending', 'overdue'])->whereDate('due_date', $nextDue)->exists()) {
                Payment::create([
                    'student_plan_id' => $sp->id, 'student_id' => $sp->student_id, 'personal_id' => $sp->personal_id,
                    'amount' => $sp->amount(), 'original_amount' => $sp->amount(), 'due_date' => $nextDue, 'status' => 'pending',
                ]);
            }

            return $sp;
        });
    }

    /**
     * Encerra o plano (aluno parou). Cobranças futuras em aberto são apagadas;
     * o que já foi pago e o que ficou devendo continuam no histórico, sem plano.
     */
    public static function end(StudentPlan $sp, ?string $reason = null, bool $clearOpen = false): void
    {
        DB::transaction(function () use ($sp, $reason, $clearOpen) {
            self::closeSales($sp, $reason ?: 'Contrato encerrado');
            if ($clearOpen) {
                // Contrato cancelado para começar outro (ex.: aluno inativo que voltou): a cobrança que ficou
                // parada some, para ele não aparecer devendo. O que já foi pago continua no caixa.
                Payment::where('student_plan_id', $sp->id)->whereIn('status', ['pending', 'overdue'])->delete();
            }
            Payment::where('student_plan_id', $sp->id)->where('status', 'pending')
                ->whereDate('due_date', '>=', Carbon::today())->delete();
            Payment::where('student_plan_id', $sp->id)->update(['student_plan_id' => null]);
            Sale::where('student_plan_id', $sp->id)->update(['student_plan_id' => null]);
            $sp->delete();
        });
    }

    /**
     * Excluir venda (lançada errado). Se for a venda do contrato em andamento, o contrato sai junto com as
     * cobranças em aberto; o que já foi recebido continua no caixa (só o estorno tira do caixa).
     * Se ela tinha substituído outro contrato, ele é reaberto. Devolve true quando reabriu.
     */
    public static function deleteSale(Sale $sale): bool
    {
        return DB::transaction(function () use ($sale) {
            $sp = $sale->isCurrent() ? StudentPlan::find($sale->student_plan_id) : null;
            $reopen = $sale->canReopenPrevious();
            $sale->delete();
            if ($sp && ! Sale::where('student_plan_id', $sp->id)->whereNull('ended_at')->exists()) {
                Payment::where('student_plan_id', $sp->id)->whereIn('status', ['pending', 'overdue'])->delete();
                Payment::where('student_plan_id', $sp->id)->update(['student_plan_id' => null]);
                Sale::where('student_plan_id', $sp->id)->update(['student_plan_id' => null]);
                $sp->delete();

                return $reopen ? self::restore($sale->replaced) : false;
            }

            return false;
        });
    }

    /** Foto do contrato antes de ser substituído: o plano, as vendas, os pagamentos e as cobranças em aberto. */
    public static function snapshot(StudentPlan $sp): array
    {
        return [
            'plan' => (array) DB::table('student_plans')->find($sp->id),
            'payments' => Payment::where('student_plan_id', $sp->id)->where('status', 'paid')->pluck('id')->all(),
            'open' => DB::table('payments')->where('student_plan_id', $sp->id)->whereIn('status', ['pending', 'overdue'])->get()->map(fn ($r) => (array) $r)->all(),
            'sales' => Sale::where('student_plan_id', $sp->id)->pluck('id')->all(),
            'current_sale' => Sale::where('student_plan_id', $sp->id)->whereNull('ended_at')->max('id'),
        ];
    }

    /** Reabre o contrato guardado em snapshot(). Não mexe em nada se ele já não puder voltar como era. */
    private static function restore(array $old): bool
    {
        $id = $old['plan']['id'];
        $open = array_column($old['open'], 'id');
        if (StudentPlan::whereKey($id)->exists()
            || ! FinancialPlan::whereKey($old['plan']['financial_plan_id'])->exists()
            || Payment::whereIn('id', $open)->where('status', 'paid')->exists() // a cobrança antiga foi paga depois da troca
            || self::current($old['plan']['personal_id'], $old['plan']['student_id'])) {
            return false;
        }

        DB::table('student_plans')->insert($old['plan']);
        Payment::whereIn('id', $old['payments'])->where('student_id', $old['plan']['student_id'])->update(['student_plan_id' => $id]);
        Payment::whereIn('id', $open)->delete();
        DB::table('payments')->insert($old['open']);
        Sale::whereIn('id', $old['sales'])->update(['student_plan_id' => $id]);
        Sale::whereKey($old['current_sale'])->update(['ended_at' => null, 'end_reason' => null]);

        return true;
    }

    /**
     * Depois que a cobrança do ciclo atual é paga, o plano avança: novo vencimento + próxima cobrança pendente.
     * Se o próximo vencimento já passou (aluno parado vários ciclos), o ciclo recomeça a partir de hoje e a
     * data é devolvida; senão devolve null. Na última cobrança de um plano com duração, só o vencimento anda (dia em que termina). Cobrança antiga (o plano já está num ciclo mais novo) não mexe no plano.
     */
    public static function advanceAfter(Payment $p): ?Carbon
    {
        $sp = $p->studentPlan;
        if (! $sp || ! $sp->financialPlan || $sp->inLastCycle() || ($sp->due_date && $p->due_date->lt($sp->due_date))) {
            return null;
        }

        $voltou = null;
        $nextDue = $sp->financialPlan->nextDueDate($p->due_date);
        if ($nextDue->lt(Carbon::today())) {
            $nextDue = $sp->financialPlan->nextDueDate(Carbon::today());
            $voltou = $nextDue;
        }

        $sp->update(['due_date' => $nextDue, 'status' => 'active',
            'charges_left' => $sp->charges_left === null ? null : $sp->charges_left - 1]);
        if ($sp->inLastCycle()) {
            return $voltou;
        }

        $exists = Payment::where('student_plan_id', $sp->id)
            ->whereDate('due_date', $nextDue)
            ->whereIn('status', ['pending', 'overdue'])
            ->exists();

        if (! $exists) {
            Payment::create([
                'student_plan_id' => $sp->id,
                'student_id'      => $sp->student_id,
                'personal_id'     => $sp->personal_id,
                'amount'          => $sp->amount(),
                'due_date'        => $nextDue,
                'status'          => 'pending',
            ]);
        }

        return $voltou;
    }

    /** Aluno que o personal tinha desativado (Bloquear Acesso) e voltou: libera o acesso. Devolve se mudou algo. */
    public static function reactivate(int $studentId): bool
    {
        return \App\Models\User::whereKey($studentId)->where('role', 'aluno')->where('is_active', false)->update(['is_active' => true]) > 0;
    }

    /**
     * Desfaz uma baixa: o pagamento volta a ficar em aberto e o plano volta o vencimento, se era a última mensalidade paga.
     * Devolve se o pagamento ficou vencido.
     */
    public static function reverse(Payment $p): bool
    {
        $late = $p->due_date->lt(Carbon::today());
        $p->update([
            'status'          => $late ? 'overdue' : 'pending',
            'paid_at'         => null,
            'payment_method'  => null,
            'amount'          => $p->original_amount ?? $p->amount,
            'original_amount' => null,
            'discount_type'   => null,
            'discount_value'  => null,
            'gateway_payment_id' => null,
            'gateway_fee'     => null,
            'apex_fee'        => null,
            'net_amount'      => null,
            'available_at'    => null,
        ]);

        $sp = $p->studentPlan;
        $newerPaid = $sp && Payment::where('student_plan_id', $sp->id)->where('id', '!=', $p->id)
            ->where('status', 'paid')->whereDate('due_date', '>', $p->due_date)->exists();
        if ($sp && ! $newerPaid) {
            Payment::where('student_plan_id', $sp->id)->where('id', '!=', $p->id)
                ->whereIn('status', ['pending', 'overdue'])
                ->whereDate('due_date', '>', $p->due_date)
                ->delete();
            $sp->update(['due_date' => $p->due_date, 'status' => $late ? 'overdue' : 'active',
                'charges_left' => $sp->charges_left !== null && $sp->due_date?->gt($p->due_date) ? $sp->charges_left + 1 : $sp->charges_left]);
        }

        return $late;
    }

    private static function recordSale(StudentPlan $sp, FinancialPlan $plan, Carbon $soldAt, ?array $previous = null): Sale
    {
        return Sale::create([
            'personal_id'       => $sp->personal_id,
            'student_id'        => $sp->student_id,
            'student_plan_id'   => $sp->id,
            'financial_plan_id' => $plan->id,
            'plan_name'         => $plan->name,
            'amount'            => $sp->amount(),
            'sold_at'           => $soldAt->toDateString(),
            'replaced'          => $previous,
        ]);
    }

    private static function closeSales(StudentPlan $sp, string $reason): void
    {
        Sale::where('student_plan_id', $sp->id)->whereNull('ended_at')
            ->update(['ended_at' => Carbon::today()->toDateString(), 'end_reason' => mb_substr($reason, 0, 160)]);
    }
}
