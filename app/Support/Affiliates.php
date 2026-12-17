<?php

namespace App\Support;

use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\AffiliateReferral;
use App\Models\ProfessionalSubscription;
use App\Models\SubscriptionTransaction;
use App\Models\User;
use App\Services\AsaasService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Programa de afiliados: quem vê, cupom (desconto só na 1ª cobrança) e comissão sobre cada mensalidade paga.
 *
 * Desconto no Asaas: o checkout é criado com o valor já com desconto (Pix avulso ou assinatura no cartão).
 * No cartão, o valor do checkout vira o valor da assinatura, então assim que o Asaas avisa que o checkout
 * foi pago (CHECKOUT_PAID) o Apex muda o valor da assinatura para o preço cheio com updatePendingPayments=false:
 * a 1ª cobrança, já gerada, continua com desconto e as seguintes saem cheias. Se essa troca falhar, ela é
 * tentada de novo a cada pagamento confirmado, até dar certo.
 */
class Affiliates
{
    public const COOKIE = 'apex_ref';

    /** A aba Afiliados e o cupom valem para esta pessoa? No piloto: admin, e-mails da lista e quem tem papel de afiliado. */
    public static function enabledFor(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if (config('affiliates.enabled_for_all') || in_array($user->role, ['admin', 'affiliate'], true)) {
            return true;
        }

        return in_array(strtolower((string) $user->email), config('affiliates.beta_emails', []), true);
    }

    /** Afiliado ativo dono deste código, cujo cupom já está liberado (piloto). */
    public static function findByCode(?string $code): ?Affiliate
    {
        $code = Affiliate::normalizeCode($code);
        if ($code === '') {
            return null;
        }
        $affiliate = Affiliate::with('user')->where('code', $code)->where('status', 'ativo')->first();

        return $affiliate && self::enabledFor($affiliate->user) ? $affiliate : null;
    }

    /** Código guardado pelo link de indicação (?ref=CODIGO). */
    public static function refFromCookie(Request $request): ?string
    {
        $code = Affiliate::normalizeCode($request->cookie(self::COOKIE));

        return $code !== '' ? $code : null;
    }

    /**
     * Confere o cupom digitado no checkout. Devolve [afiliado, erro].
     * $user = quem está assinando (null no cadastro novo); $email/$cpf ajudam a barrar o próprio cupom no cadastro.
     */
    public static function checkCoupon(?string $code, ?User $user = null, ?string $email = null, ?string $cpf = null): array
    {
        if (Affiliate::normalizeCode($code) === '') {
            return [null, null];
        }
        $affiliate = self::findByCode($code);
        if (! $affiliate) {
            return [null, 'Cupom inválido ou inativo.'];
        }
        $owner = $affiliate->user;
        $cpf = preg_replace('/\D/', '', (string) $cpf);
        if (($user && $user->id === $owner->id)
            || ($email && strcasecmp($email, (string) $owner->email) === 0)
            || ($cpf !== '' && $cpf === preg_replace('/\D/', '', (string) $owner->cpf))) {
            return [null, 'Você não pode usar o seu próprio cupom.'];
        }
        if ($user && ! self::canGetFirstDiscount($user)) {
            return [null, 'O cupom vale só para quem está assinando o Apex pela primeira vez.'];
        }

        return [$affiliate, null];
    }

    /** O desconto é só na primeira cobrança: quem já pagou alguma mensalidade não tem mais. */
    public static function canGetFirstDiscount(User $user): bool
    {
        return ! SubscriptionTransaction::where('user_id', $user->id)
            ->where('status', 'approved')->where('amount', '>', 0)->exists();
    }

    /**
     * Liga o novo assinante ao afiliado (cupom tem preferência sobre o link). Um cliente só tem um indicador:
     * se já foi ligado antes, mantém. Nunca liga a pessoa a ela mesma.
     */
    public static function attach(User $user, ?Affiliate $byCoupon, ?string $refCode, float $fullPrice): ?AffiliateReferral
    {
        $existing = AffiliateReferral::where('referred_user_id', $user->id)->first();
        if ($existing) {
            return $existing;
        }

        $source = 'cupom';
        $affiliate = $byCoupon;
        if (! $affiliate && $refCode) {
            $affiliate = self::findByCode($refCode);
            $source = 'link';
        }
        if (! $affiliate || $affiliate->user_id === $user->id) {
            return null;
        }

        $discount = (float) $affiliate->discount_percent;

        return AffiliateReferral::create([
            'affiliate_id' => $affiliate->id,
            'referred_user_id' => $user->id,
            'source' => $source,
            'code' => $affiliate->code,
            'discount_percent' => $discount,
            'full_price' => $fullPrice,
            'first_charge_value' => self::discounted($fullPrice, $discount),
        ]);
    }

    public static function discounted(float $price, float $percent): float
    {
        return round($price * (1 - $percent / 100), 2);
    }

    /** Valor da cobrança que vai para o checkout: com desconto se for a 1ª cobrança de um indicado. */
    public static function chargeValue(User $user, float $fullPrice): float
    {
        $referral = AffiliateReferral::where('referred_user_id', $user->id)->first();
        if (! $referral || (float) $referral->discount_percent <= 0 || ! self::canGetFirstDiscount($user)) {
            return $fullPrice;
        }
        $value = self::discounted($fullPrice, (float) $referral->discount_percent);
        $referral->update(['full_price' => $fullPrice, 'first_charge_value' => $value, 'full_price_restored_at' => null]);

        return $value;
    }

    /**
     * Assinatura no cartão criada com o valor de desconto: volta ao preço cheio no Asaas a partir da 2ª cobrança.
     * Pode ser chamada várias vezes; só age uma vez.
     */
    public static function restoreFullPrice(ProfessionalSubscription $subscription, AsaasService $asaas): void
    {
        if (empty($subscription->asaas_subscription_id)) {
            return;
        }
        $referral = AffiliateReferral::where('referred_user_id', $subscription->user_id)->first();
        if (! $referral || $referral->full_price_restored_at || ! $referral->first_charge_value
            || (float) $referral->first_charge_value >= (float) $referral->full_price) {
            return;
        }

        try {
            if ($asaas->updateSubscriptionValue($subscription->asaas_subscription_id, (float) $referral->full_price)) {
                $referral->update(['full_price_restored_at' => Carbon::now()]);
            }
        } catch (\Throwable $e) {
            Log::warning('Afiliados: não foi possível voltar a assinatura ao preço cheio', [
                'subscription_id' => $subscription->id, 'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Pagamento confirmado pelo Asaas: registra a comissão do afiliado (uma por pagamento, pelo id do Asaas).
     */
    public static function recordCommission(ProfessionalSubscription $subscription, array $payment): ?AffiliateCommission
    {
        $paymentId = $payment['id'] ?? null;
        $value = (float) ($payment['value'] ?? 0);
        if (! $paymentId || $value <= 0) {
            return null;
        }
        if ($existing = AffiliateCommission::where('asaas_payment_id', $paymentId)->first()) {
            return $existing;
        }

        $referral = AffiliateReferral::with('affiliate')->where('referred_user_id', $subscription->user_id)->first();
        $affiliate = $referral?->affiliate;
        if (! $affiliate || ! $affiliate->isActive()) {
            return null;
        }

        $confirmedAt = ! empty($payment['confirmedDate']) ? Carbon::parse($payment['confirmedDate']) : Carbon::now();
        $percent = (float) $affiliate->commission_percent;

        try {
            return AffiliateCommission::create([
                'affiliate_id' => $affiliate->id,
                'affiliate_referral_id' => $referral->id,
                'referred_user_id' => $subscription->user_id,
                'asaas_payment_id' => $paymentId,
                'payment_value' => $value,
                'commission_percent' => $percent,
                'amount' => round($value * $percent / 100, 2),
                'status' => 'a_liberar',
                'payment_confirmed_at' => $confirmedAt,
                'release_at' => $confirmedAt->copy()->addDays((int) config('affiliates.hold_days', 30)),
            ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            // Dois avisos do mesmo pagamento ao mesmo tempo: o outro já registrou
            return AffiliateCommission::where('asaas_payment_id', $paymentId)->first();
        }
    }

    /** Estorno, chargeback ou cobrança apagada: a comissão daquele pagamento deixa de valer. */
    public static function cancelCommission(?string $paymentId, string $reason): void
    {
        if (! $paymentId) {
            return;
        }
        $commission = AffiliateCommission::where('asaas_payment_id', $paymentId)->first();
        if (! $commission || $commission->status === 'cancelado') {
            return;
        }
        if ($commission->status === 'pago') {
            // Já repassado: não some do histórico, mas o admin vê o aviso para descontar no próximo repasse
            $commission->update(['cancel_reason' => $reason . ' (depois do repasse)']);
            Log::warning('Afiliados: estorno de pagamento cuja comissão já foi paga', ['commission_id' => $commission->id]);

            return;
        }
        $commission->update(['status' => 'cancelado', 'cancelled_at' => Carbon::now(), 'cancel_reason' => $reason]);
    }

    /** Comissões com 30 dias sem estorno passam a disponíveis. Devolve quantas. */
    public static function releaseDue(): int
    {
        return AffiliateCommission::where('status', 'a_liberar')
            ->where('release_at', '<=', Carbon::now())
            ->update(['status' => 'disponivel', 'released_at' => Carbon::now(), 'updated_at' => Carbon::now()]);
    }

    /** Totais do afiliado por situação. */
    public static function totals(Affiliate $affiliate): array
    {
        $sums = $affiliate->commissions()->selectRaw('status, sum(amount) as total')->groupBy('status')->pluck('total', 'status');
        $get = fn ($s) => round((float) ($sums[$s] ?? 0), 2);

        return [
            'a_liberar' => $get('a_liberar'),
            'disponivel' => $get('disponivel'),
            'pago' => $get('pago'),
            'ganho' => round($get('a_liberar') + $get('disponivel') + $get('pago'), 2),
        ];
    }

    /**
     * Ranking por faturamento de indicação (comissões que valem). Top N com só o primeiro nome,
     * e a posição de quem está olhando.
     */
    public static function ranking(?Affiliate $me = null, int $top = 10): array
    {
        $rows = AffiliateCommission::query()
            ->whereIn('status', ['a_liberar', 'disponivel', 'pago'])
            ->selectRaw('affiliate_id, sum(amount) as total')
            ->groupBy('affiliate_id')
            ->orderByDesc('total')->orderBy('affiliate_id')
            ->get();
        $names = Affiliate::with('user:id,name')->whereIn('id', $rows->pluck('affiliate_id'))->get()->keyBy('id');

        $list = $rows->values()->map(fn ($r, $i) => [
            'position' => $i + 1,
            'affiliate_id' => (int) $r->affiliate_id,
            'name' => self::firstName($names[$r->affiliate_id]?->user?->name),
            'total' => round((float) $r->total, 2),
        ]);

        $mine = $me ? $list->firstWhere('affiliate_id', $me->id) : null;

        return ['top' => $list->take($top)->all(), 'me' => $mine, 'count' => $list->count()];
    }

    public static function firstName(?string $name): string
    {
        $first = trim(strtok(trim((string) $name), ' ') ?: '');

        return $first !== '' ? mb_convert_case(mb_strtolower($first), MB_CASE_TITLE) : 'Afiliado';
    }

    public static function link(Affiliate $affiliate): string
    {
        return route('plans.index', ['ref' => $affiliate->code]);
    }
}
