<?php

namespace App\Support;

use App\Models\AppCharge;
use App\Models\StudentPlan;
use App\Models\User;
use App\Services\ApexPay\PaymentGateway;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Cobrança automática no cartão (Apex Pay) ligada à vida do aluno no Apex.
 * Vale sempre que o driver for o Asaas, mesmo com APEX_PAY_ENABLED desligado: esconder as telas
 * não pode deixar um cartão sendo cobrado sem controle.
 */
class CardSubscriptions
{
    public static function on(): bool
    {
        return config('apexpay.driver') === 'asaas';
    }

    /** As telas do Apex Pay aparecem para este usuário? No piloto, só para os personais da lista e os alunos deles. */
    public static function visibleTo(?User $user): bool
    {
        if (! config('apexpay.enabled') || ! $user) {
            return false;
        }
        $only = config('apexpay.only_personals');

        return ! $only
            || in_array(strtolower($user->email), $only, true)
            || StudentPlan::where('student_id', $user->id)
                ->whereHas('personal', fn ($q) => $q->whereIn(DB::raw('lower(email)'), $only))->exists();
    }

    /** Área do Apex Pay do personal. Dados inventados nunca aparecem para um personal de verdade. */
    public static function menuFor(?User $user): bool
    {
        return self::visibleTo($user) && ! (config('apexpay.driver') === 'fake' && app()->environment('production'));
    }

    /** Telas do Apex Pay: final do nome da rota => título. Usado no menu lateral e nas abas. */
    public static function sections(): array
    {
        return ['index' => 'Visão geral', 'recurring' => 'Recorrências', 'anticipation' => 'Antecipações']
            + (app(PaymentGateway::class)->canCharge() ? ['withdrawals' => 'Saques', 'receiving' => 'Conta'] : []);
    }

    /** O cartão deste plano está em dia e vai ser (ou está sendo) cobrado sozinho. */
    public static function covers(StudentPlan $sp, ?Carbon $today = null): bool
    {
        if (! self::on() || ! $sp->due_date) {
            return false;
        }
        $limit = ($today ?? Carbon::today())->copy()->subDays((int) config('apexpay.auto_charge_grace_days'));

        return $sp->due_date->gte($limit)
            && AppCharge::running()->where('student_plan_id', $sp->id)->where('status', 'active')->exists();
    }

    /** Parar de cobrar quando o plano acaba ou muda. Se o Asaas não confirmar, a ação é interrompida (GatewayException). */
    public static function stopPlan(StudentPlan $sp, string $reason): void
    {
        self::stop(fn ($q) => $q->where('student_plan_id', $sp->id), $reason);
    }

    /** $personalId limita ao vínculo com um personal (aluno que tem outro profissional). */
    public static function stopStudent(User $student, string $reason, ?int $personalId = null): void
    {
        self::stop(fn ($q) => $q->where('student_id', $student->id)
            ->when($personalId, fn ($w) => $w->whereHas('account', fn ($a) => $a->where('personal_id', $personalId))), $reason);
    }

    public static function stopPersonal(User $personal, string $reason): void
    {
        self::stop(fn ($q) => $q->whereHas('account', fn ($a) => $a->where('personal_id', $personal->id)), $reason);
    }

    /** Alunos cuja cobrança parou porque o personal mudou o plano e que ainda não assinaram de novo. */
    public static function needResubscribe(int $personalId): Collection
    {
        return AppCharge::with('student:id,name')
            ->whereHas('account', fn ($a) => $a->where('personal_id', $personalId))
            ->where('method', 'card')->whereNotNull('provider_subscription_id')->whereNotNull('student_plan_id')
            ->where('cancel_reason', 'plan_changed')->get()
            ->reject(fn (AppCharge $c) => AppCharge::running()->where('student_plan_id', $c->student_plan_id)->exists())
            ->unique('student_plan_id')->values();
    }

    private static function stop(\Closure $scope, string $reason): void
    {
        if (! self::on()) {
            return;
        }
        // Página de pagamento aberta: se o aluno pagar mesmo assim, a integração cancela a assinatura ao receber o aviso.
        $scope(AppCharge::query())->where('status', 'checkout')->update(['status' => 'cancelled', 'cancel_reason' => $reason]);

        foreach ($scope(AppCharge::running())->get() as $charge) {
            app(PaymentGateway::class)->cancel($charge);
            $charge->update(['cancel_reason' => $reason]);
            Log::info('Apex Pay: cobrança no cartão cancelada', ['charge' => $charge->id, 'reason' => $reason]);
        }
    }
}
