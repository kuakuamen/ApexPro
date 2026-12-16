<?php

namespace App\Services\ApexPay;

use App\Models\Anticipation;
use App\Models\AppCharge;
use App\Models\GatewayAccount;
use App\Models\Payment;
use App\Models\StudentPlan;
use App\Models\User;
use App\Models\Withdrawal;
use App\Support\StudentBilling;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Apex Pay no Asaas. Cada personal tem uma subconta; a cobrança nasce nela e a parte do Apex sai por split,
 * então o dinheiro do personal nunca passa pela conta do Apex. O cartão é digitado na página do Asaas.
 */
class AsaasGateway implements PaymentGateway
{
    private const CYCLES = ['monthly' => 'MONTHLY', 'quarterly' => 'QUARTERLY', 'semiannual' => 'SEMIANNUALLY', 'annual' => 'YEARLY'];

    private const CHECKOUT_MINUTES = 60;

    private const EVENTS = [
        'PAYMENT_CONFIRMED', 'PAYMENT_RECEIVED', 'PAYMENT_OVERDUE', 'PAYMENT_CREDIT_CARD_CAPTURE_REFUSED',
        'PAYMENT_REFUNDED', 'PAYMENT_CHARGEBACK_REQUESTED', 'PAYMENT_ANTICIPATED',
        'CHECKOUT_PAID', 'CHECKOUT_CANCELED', 'CHECKOUT_EXPIRED',
        'SUBSCRIPTION_DELETED', 'SUBSCRIPTION_INACTIVATED',
        'RECEIVABLE_ANTICIPATION_PENDING', 'RECEIVABLE_ANTICIPATION_SCHEDULED', 'RECEIVABLE_ANTICIPATION_CREDITED', 'RECEIVABLE_ANTICIPATION_DEBITED',
        'RECEIVABLE_ANTICIPATION_DENIED', 'RECEIVABLE_ANTICIPATION_CANCELLED', 'RECEIVABLE_ANTICIPATION_OVERDUE',
        'TRANSFER_PENDING', 'TRANSFER_IN_BANK_PROCESSING', 'TRANSFER_BLOCKED', 'TRANSFER_DONE', 'TRANSFER_FAILED', 'TRANSFER_CANCELLED',
        'ACCOUNT_STATUS_GENERAL_APPROVAL_APPROVED', 'ACCOUNT_STATUS_GENERAL_APPROVAL_PENDING',
        'ACCOUNT_STATUS_GENERAL_APPROVAL_AWAITING_APPROVAL', 'ACCOUNT_STATUS_GENERAL_APPROVAL_REJECTED',
    ];

    public function isTest(): bool
    {
        return ! AsaasClient::isProduction();
    }

    public function canCharge(): bool
    {
        // Sem a carteira do Apex não há split: melhor não cobrar do que cobrar sem a parte do Apex.
        return ! empty(config('apexpay.asaas.api_key')) && ! empty(config('apexpay.asaas.wallet_id'));
    }

    // ── Conta do personal ──────────────────────────────────────────────────────

    public function openAccount(User $personal, array $data): GatewayAccount
    {
        $account = GatewayAccount::firstOrNew(['personal_id' => $personal->id]);
        if ($account->account_id) {
            return $account;
        }
        $base = rtrim((string) config('apexpay.asaas.webhook_base'), '/');
        $public = self::webhookReady($base);
        $account->fill(['uuid' => $account->uuid ?? (string) Str::uuid(), 'provider' => 'asaas', 'webhook_token' => Str::random(48)]);

        $r = (new AsaasClient(config('apexpay.asaas.api_key')))->post('/accounts', array_filter([
            'name' => $data['name'],
            'email' => $data['email'],
            'cpfCnpj' => $data['cpf_cnpj'],
            'birthDate' => $data['birth_date'] ?? null,
            'companyType' => $data['company_type'] ?? null,
            'mobilePhone' => $data['phone'],
            'incomeValue' => (float) $data['income'],
            'postalCode' => $data['postal_code'],
            'address' => $data['address'],
            'addressNumber' => $data['address_number'],
            'province' => $data['province'],
        ], fn ($v) => $v !== null && $v !== '') + (! $public ? [] : ['webhooks' => [self::webhook($account, $base, $data['email'])]])); // sem https (teste no computador) não há webhook: use php artisan apexpay:sync

        $account->fill([
            'account_id' => $r['id'] ?? null,
            'wallet_id' => $r['walletId'] ?? null,
            // A chave só vem nesta resposta
            'api_key' => $r['apiKey'] ?? $r['accessToken']['apiKey'] ?? null,
            'status' => 'pending',
        ])->save();

        if (! $account->api_key) {
            Log::critical('Apex Pay: subconta criada sem chave na resposta', ['account' => $account->id]);
        }

        return $account;
    }

    /**
     * O personal recebe na própria conta do Apex no Asaas, sem abrir subconta e sem divisão.
     * Só para o dono dessa conta (comando apexpay:conta-principal). Rodar de novo atualiza a chave e o aviso.
     */
    public function useMainAccount(User $personal): GatewayAccount
    {
        if (! $this->canCharge()) {
            throw new GatewayException('Falta configurar a chave e a carteira do Asaas.');
        }
        $account = GatewayAccount::firstOrNew(['personal_id' => $personal->id]);
        if ($account->account_id && ! $account->isMain()) {
            throw new GatewayException('Este personal já tem uma conta própria.');
        }
        $base = rtrim((string) config('apexpay.asaas.webhook_base'), '/');
        $public = self::webhookReady($base);
        $account->fill(['uuid' => $account->uuid ?? (string) Str::uuid(), 'provider' => 'asaas', 'webhook_token' => $account->webhook_token ?? Str::random(48),
            'account_id' => 'principal', 'wallet_id' => config('apexpay.asaas.wallet_id'), 'api_key' => config('apexpay.asaas.api_key'), 'status' => $account->status ?? 'pending']);

        $api = new AsaasClient($account->api_key);
        $general = $api->get('/myAccount/status')['general'] ?? null;
        if ($public) {
            self::putWebhook($api, self::webhook($account, $base, $personal->email));
        }
        $account->save();
        $this->applyAccountStatus($account, $general);

        return $account->refresh();
    }

    /** Nada é gravado se a conta não servir: chave inválida, de outro personal ou sem permissão para dividir com o Apex. */
    public function linkAccount(User $personal, string $apiKey): GatewayAccount
    {
        if (! $this->canCharge()) {
            throw new GatewayException('O recebimento pelo app ainda não está configurado.');
        }
        $account = GatewayAccount::firstOrNew(['personal_id' => $personal->id]);
        if ($account->account_id && ! $account->isLinked()) {
            throw new GatewayException('Você já tem uma conta de recebimento no Apex.');
        }
        $base = rtrim((string) config('apexpay.asaas.webhook_base'), '/');
        $public = self::webhookReady($base);
        $api = new AsaasClient($apiKey);

        try {
            $wallet = $api->get('/wallets/')['data'][0]['id'] ?? null;
            $general = $api->get('/myAccount/status')['general'] ?? null;
        } catch (GatewayException $e) {
            throw match ($e->getCode()) {
                401 => new GatewayException('O Asaas não reconheceu essa chave. Confira se copiou inteira e se ela está ativa.'),
                403 => new GatewayException('Essa chave não tem permissão. Crie outra no Asaas com todas as permissões e sem limitar os IPs.'),
                default => $e,
            };
        }
        if (! $wallet) {
            throw new GatewayException('O Asaas não informou a carteira dessa conta. Tente de novo em alguns minutos.');
        }
        if ($wallet === config('apexpay.asaas.wallet_id')) {
            throw new GatewayException('Essa chave é da conta do Apex. Use a chave da sua conta.');
        }
        if (GatewayAccount::where('wallet_id', $wallet)->where('personal_id', '!=', $personal->id)->exists()) {
            throw new GatewayException('Essa conta do Asaas já está ligada a outro personal.');
        }
        // As assinaturas dos alunos vivem na conta antiga: trocar de conta deixaria cartões cobrando sem controle
        if ($account->wallet_id && $account->wallet_id !== $wallet) {
            throw new GatewayException('Essa chave é de outra conta do Asaas. Para trocar de conta, fale com o suporte do Apex.');
        }

        $this->checkSplit($api);
        $account->fill(['uuid' => $account->uuid ?? (string) Str::uuid(), 'provider' => 'asaas', 'webhook_token' => $account->webhook_token ?? Str::random(48),
            'account_id' => GatewayAccount::LINKED, 'wallet_id' => $wallet, 'api_key' => $apiKey, 'status' => $account->status ?? 'pending']);
        if ($public) {
            self::putWebhook($api, self::webhook($account, $base, $personal->email));
        }
        $account->save();
        $this->applyAccountStatus($account, $general);

        return $account->refresh();
    }

    /**
     * Abre e cancela na hora uma página de pagamento com divisão, que ninguém vê nem paga.
     * O Asaas recusa já aqui quando a conta não pode dividir com o Apex, e não no dia em que o aluno for pagar.
     */
    private function checkSplit(AsaasClient $api): void
    {
        $back = route('student.financial');
        $value = max(10, (float) config('apexpay.min_charge'));
        try {
            $r = $api->post('/checkouts', [
                'billingTypes' => ['CREDIT_CARD'], 'chargeTypes' => ['DETACHED'], 'minutesToExpire' => 10,
                'items' => [['name' => 'Teste da conta', 'description' => 'Teste automático do Apex, sem cobrança', 'quantity' => 1, 'value' => $value]],
                'callback' => ['successUrl' => $back, 'cancelUrl' => $back, 'expiredUrl' => $back],
                'splits' => [['walletId' => config('apexpay.asaas.wallet_id'), 'fixedValue' => 0.5]],
            ]);
        } catch (GatewayException $e) {
            if ($e->getCode() === 403) {
                throw new GatewayException('Essa chave não tem permissão para criar cobranças. Crie outra no Asaas com todas as permissões.');
            }
            if ($e->getCode() === 400 && preg_match('/habilitar split/iu', $e->getMessage())) {
                throw new GatewayException('Falta habilitar a divisão de pagamento na sua conta. No Asaas, entre em Integrações > Segurança, clique em "Habilitar Split" e confirme com o código. Depois volte aqui e tente de novo.');
            }
            throw $e;
        }
        try {
            if (! empty($r['id'])) {
                $api->post('/checkouts/' . rawurlencode($r['id']) . '/cancel', []);
            }
        } catch (GatewayException) {
            // Sem problema: a página vence sozinha em 10 minutos
        }
    }

    /** Só mexe no aviso do Apex Pay: os outros avisos da conta ficam como estão. */
    private static function putWebhook(AsaasClient $api, array $hook): void
    {
        $old = collect($api->get('/webhooks', ['limit' => 100])['data'] ?? [])->firstWhere('url', $hook['url']);
        $old ? $api->put('/webhooks/' . rawurlencode($old['id']), $hook) : $api->post('/webhooks', $hook);
    }

    private static function webhookReady(string $base): bool
    {
        $public = str_starts_with($base, 'https://');
        if (! $public && AsaasClient::isProduction()) {
            Log::critical('Apex Pay: APEX_PAY_WEBHOOK_BASE precisa ser https em produção');
            throw new GatewayException('O recebimento pelo app ainda não está configurado.');
        }

        return $public;
    }

    private static function webhook(GatewayAccount $account, string $base, string $email): array
    {
        return [
            'name' => 'Apex Pay',
            'url' => $base . route('webhook.apexpay', $account->uuid, false),
            'email' => config('apexpay.asaas.alert_email') ?: $email,
            'enabled' => true,
            'interrupted' => false,
            'apiVersion' => 3,
            'authToken' => $account->webhook_token,
            'sendType' => 'SEQUENTIALLY',
            'events' => self::EVENTS,
        ];
    }

    // ── Cobranças ──────────────────────────────────────────────────────────────

    public function subscribe(StudentPlan $plan): AppCharge
    {
        $account = $this->readyAccount($plan->personal_id);
        $plan->loadMissing('financialPlan');
        if (! self::supports($plan)) {
            throw new GatewayException('Este plano não aceita cobrança automática no cartão.');
        }
        if (AppCharge::running()->where('student_plan_id', $plan->id)->exists()) {
            throw new GatewayException('Este plano já tem cobrança automática no cartão.');
        }

        $first = self::firstCharge($plan);

        return $this->checkout($account, $plan->amount(), 'card', [
            'student_id' => $plan->student_id, 'student_plan_id' => $plan->id,
        ], [
            'billingTypes' => ['CREDIT_CARD'],
            'chargeTypes' => ['RECURRENT'],
            'subscription' => ['cycle' => self::CYCLES[$plan->periodicity], 'nextDueDate' => $first->format('Y-m-d') . ' 00:00:00'],
        ], $plan->financialPlan->name);
    }

    public function payWithPix(Payment $payment): AppCharge
    {
        $account = $this->readyAccount($payment->personal_id);
        if ($payment->status === 'paid') {
            throw new GatewayException('Esta mensalidade já está paga.');
        }
        if ($payment->student_plan_id && AppCharge::running()->where('student_plan_id', $payment->student_plan_id)->exists()) {
            throw new GatewayException('Este plano já é cobrado no cartão. Pague pela fatura em aberto.');
        }

        return $this->checkout($account, (float) $payment->amount, 'pix', [
            'student_id' => $payment->student_id, 'student_plan_id' => $payment->student_plan_id, 'payment_id' => $payment->id,
        ], ['billingTypes' => ['PIX'], 'chargeTypes' => ['DETACHED']], $payment->studentPlan?->financialPlan?->name ?? 'Mensalidade');
    }

    /** Dia da primeira cobrança no cartão: o vencimento da mensalidade em aberto mais antiga, ou hoje se já passou. */
    public static function firstCharge(StudentPlan $plan): Carbon
    {
        $open = Payment::where('student_plan_id', $plan->id)->whereIn('status', ['pending', 'overdue'])->min('due_date');
        $date = collect([$plan->due_date, $open ? Carbon::parse($open) : null])->filter()->min();

        return $date && $date->gt(Carbon::today()) ? $date->copy()->startOfDay() : Carbon::today();
    }

    /** Planos por número de dias e com valor abaixo do mínimo ficam no pagamento direto ao personal. */
    public static function supports(StudentPlan $plan): bool
    {
        return isset(self::CYCLES[$plan->periodicity]) && $plan->financialPlan
            && $plan->financialPlan->periodicity === $plan->periodicity
            && $plan->amount() >= config('apexpay.min_charge');
    }

    public function cancel(AppCharge $charge): void
    {
        if ($charge->provider_subscription_id) {
            (new AsaasClient($charge->account->api_key))->delete('/subscriptions/' . rawurlencode($charge->provider_subscription_id));
        }
        $charge->update(['status' => 'cancelled', 'invoice_url' => null]);
    }

    public function accepts(int $personalId): bool
    {
        return $this->canCharge() && (bool) GatewayAccount::where('personal_id', $personalId)->first()?->canCharge();
    }

    private function readyAccount(int $personalId): GatewayAccount
    {
        if (! $this->accepts($personalId)) {
            throw new GatewayException('Seu personal ainda não recebe pelo app.');
        }

        return GatewayAccount::where('personal_id', $personalId)->first();
    }

    private function checkout(GatewayAccount $account, float $amount, string $method, array $owner, array $type, string $item): AppCharge
    {
        if ($amount < config('apexpay.min_charge')) {
            throw new GatewayException('O valor é menor que o mínimo aceito para pagar pelo app.');
        }

        // Clicou de novo: devolve o mesmo link em vez de abrir uma segunda cobrança.
        $open = AppCharge::where($owner)->where('method', $method)->where('status', 'checkout')
            ->where('amount', $amount)->where('checkout_expires_at', '>', now()->addMinutes(5))->latest('id')->first();
        if ($open) {
            return $open;
        }

        $back = route('student.financial');
        $share = $account->isMain() ? 0 : self::apexShare((int) round($amount * 100), $method, $this->fees($account));
        $r = (new AsaasClient($account->api_key))->post('/checkouts', $type + [
            'minutesToExpire' => self::CHECKOUT_MINUTES,
            'items' => [['name' => Str::limit($item, 27), 'description' => Str::limit($item, 140), 'quantity' => 1, 'value' => $amount]],
            'callback' => ['successUrl' => $back . '?pagamento=ok', 'cancelUrl' => $back, 'expiredUrl' => $back],
        ] + ($share > 0 ? ['splits' => [['walletId' => config('apexpay.asaas.wallet_id'), 'fixedValue' => $share / 100]]] : []));

        if (empty($r['id'])) {
            throw new GatewayException('O Asaas não devolveu o link de pagamento. Tente de novo.');
        }

        return AppCharge::create($owner + [
            'gateway_account_id' => $account->id,
            'method' => $method,
            'amount' => $amount,
            'checkout_id' => $r['id'],
            'checkout_url' => $r['link'] ?? config('services.asaas.checkout_base_url') . $r['id'],
            'checkout_expires_at' => now()->addMinutes(self::CHECKOUT_MINUTES),
        ]);
    }

    /**
     * Parte do Apex, em centavos: a taxa combinada com o personal menos o que o Asaas desconta.
     * No cartão a divisão vale para todos os meses da assinatura, então usa a taxa normal, sem a promoção:
     * senão, quando ela acabasse, o personal receberia menos que o combinado.
     */
    public static function apexShare(int $gross, string $method, array $fees): int
    {
        if ($method === 'card') {
            $cost = $fees['card_fixed'] * 100 + $gross * $fees['card_percent'] / 100;
        } else {
            $promo = $fees['pix_promo'] !== null && Carbon::parse($fees['pix_promo_until'])->startOfDay()->gt(Carbon::tomorrow());
            $cost = ($promo ? $fees['pix_promo'] : $fees['pix_fixed']) * 100 + $gross * $fees['pix_percent'] / 100;
            $cost = max($cost, $fees['pix_min'] * 100);
            $cost = $fees['pix_max'] !== null ? min($cost, $fees['pix_max'] * 100) : $cost;
        }

        return max(0, (int) round($gross * config("apexpay.{$method}_fee") / 100) - (int) ceil(round($cost, 4)));
    }

    // ── Avisos do Asaas ────────────────────────────────────────────────────────

    /** Processa um evento uma única vez. Se falhar no meio, nada fica gravado e o Asaas reenvia. */
    public function handleEvent(GatewayAccount $account, array $payload): void
    {
        $event = (string) ($payload['event'] ?? '');
        $id = (string) ($payload['id'] ?? '');
        if ($event === '' || $id === '') {
            return;
        }

        DB::transaction(function () use ($account, $payload, $event, $id) {
            // insertOrIgnore segura o mesmo evento chegando duas vezes ao mesmo tempo
            if (! DB::table('gateway_events')->insertOrIgnore([
                'gateway_account_id' => $account->id, 'event_id' => $id, 'event' => $event, 'created_at' => now(), 'updated_at' => now(),
            ])) {
                return;
            }

            if (str_starts_with($event, 'PAYMENT_')) {
                $p = (array) ($payload['payment'] ?? []);
                $charge = ! empty($p['checkoutSession']) && in_array($p['status'] ?? null, ['CONFIRMED', 'RECEIVED'], true)
                    ? $account->charges()->where('checkout_id', $p['checkoutSession'])->first() : null;
                $charge
                    ? $this->settleCheckout($account, $charge, [$p])
                    : $this->applyPayment($account, $p, $event === 'PAYMENT_CREDIT_CARD_CAPTURE_REFUSED');
            } elseif (str_starts_with($event, 'CHECKOUT_')) {
                $charge = $account->charges()->where('checkout_id', $payload['checkout']['id'] ?? '')->first();
                if ($charge && $event === 'CHECKOUT_PAID') {
                    $this->syncCheckout($account, $charge);
                } elseif ($charge?->status === 'checkout') {
                    $charge->update(['status' => 'expired']);
                }
            } elseif (str_starts_with($event, 'SUBSCRIPTION_')) {
                $account->charges()->running()->where('provider_subscription_id', $payload['subscription']['id'] ?? '')
                    ->update(['status' => 'cancelled', 'invoice_url' => null]);
            } elseif (str_starts_with($event, 'RECEIVABLE_ANTICIPATION_')) {
                $this->applyAnticipation($account, (array) ($payload['anticipation'] ?? []));
            } elseif (str_starts_with($event, 'TRANSFER_')) {
                $this->applyTransfer($account, (array) ($payload['transfer'] ?? []));
            } elseif (str_starts_with($event, 'ACCOUNT_STATUS_GENERAL_APPROVAL_')) {
                $this->applyAccountStatus($account, $payload['accountStatus']['general'] ?? null);
            }
        });
    }

    public function sync(GatewayAccount $account): void
    {
        if (! $account->api_key) {
            return;
        }
        $api = new AsaasClient($account->api_key);
        $this->applyAccountStatus($account, $api->get('/myAccount/status')['general'] ?? null);

        // Cancelada com a página aberta também entra: o aluno pode ter pago mesmo assim.
        foreach ($account->charges()->whereIn('status', ['checkout', 'cancelled'])->whereNull('provider_subscription_id')->where('created_at', '>=', now()->subDays(3))->get() as $charge) {
            DB::transaction(fn () => $this->syncCheckout($account, $charge));
        }
        foreach ($account->charges()->running()->get() as $charge) {
            $payments = $api->get('/payments', ['subscription' => $charge->provider_subscription_id, 'limit' => 5])['data'] ?? [];
            foreach (array_reverse($payments) as $p) {
                DB::transaction(fn () => $this->applyPayment($account, $p));
            }
        }
        $this->syncAnticipations($account, $api);
        $this->syncWithdrawals($account);
    }

    private function syncAnticipations(GatewayAccount $account, AsaasClient $api): void
    {
        if (! Payment::where('personal_id', $account->personal_id)->whereNotNull('gateway_payment_id')->exists()) {
            return;
        }
        // A lista traz também os pedidos feitos direto no site do Asaas
        foreach ($api->get('/anticipations', ['limit' => 50])['data'] ?? [] as $a) {
            DB::transaction(fn () => $this->applyAnticipation($account, $a));
        }
    }

    private function applyAccountStatus(GatewayAccount $account, ?string $general): void
    {
        $status = match ($general) {
            'APPROVED' => 'approved',
            'REJECTED' => 'rejected',
            'PENDING', 'AWAITING_APPROVAL' => 'pending',
            default => null,
        };
        if ($status) {
            $account->update(['status' => $status]);
        }
    }

    /** O aluno terminou (ou não) a página do Asaas: acha a assinatura e os pagamentos que saíram dela. */
    private function syncCheckout(GatewayAccount $account, AppCharge $charge): void
    {
        $payments = $this->checkoutPayments($account, $charge);
        if (! $payments) {
            if ($charge->status === 'checkout' && $charge->checkout_expires_at?->lt(now()->subHour())) {
                $charge->update(['status' => 'expired']);
            }

            return;
        }
        $this->settleCheckout($account, $charge, $payments);
    }

    /**
     * O filtro checkoutSession da API do Asaas não devolve nada (conferido no sandbox em 12/2026),
     * mas cada pagamento traz esse campo: busca os criados desde a abertura da página e compara aqui.
     */
    private function checkoutPayments(GatewayAccount $account, AppCharge $charge): array
    {
        $api = new AsaasClient($account->api_key);
        $found = [];
        $offset = 0;
        do {
            $r = $api->get('/payments', ['dateCreated[ge]' => $charge->created_at->copy()->subDay()->toDateString(), 'limit' => 100, 'offset' => $offset]);
            foreach ($r['data'] ?? [] as $p) {
                if (($p['checkoutSession'] ?? null) === $charge->checkout_id) {
                    $found[] = $p;
                }
            }
            $offset += 100;
        } while (! empty($r['hasMore']) && $offset < 2000);

        return $found;
    }

    /** Liga a cobrança à assinatura criada na página do Asaas e dá baixa no que foi pago. */
    private function settleCheckout(GatewayAccount $account, AppCharge $charge, array $payments): void
    {
        $subscription = collect($payments)->pluck('subscription')->filter()->first();
        if ($charge->method === 'card' && $subscription && ! $charge->provider_subscription_id) {
            $stopped = $charge->status === 'cancelled';
            $charge->update(['provider_subscription_id' => $subscription, 'status' => 'active']);

            // O plano acabou enquanto o aluno pagava, ou ele assinou duas vezes: não deixa o cartão sendo cobrado à toa.
            $duplicated = $charge->student_plan_id && AppCharge::running()
                ->where('student_plan_id', $charge->student_plan_id)->where('id', '!=', $charge->id)->exists();
            if ($stopped || ! $charge->student_plan_id || $duplicated) {
                Log::error('Apex Pay: assinatura sem plano ou repetida foi cancelada. Conferir se é preciso devolver dinheiro.', ['charge' => $charge->id]);
                $this->cancel($charge);
            }
        }
        foreach ($payments as $p) {
            $this->applyPayment($account, $p, false, $charge);
        }
    }

    private function applyPayment(GatewayAccount $account, array $p, bool $refused = false, ?AppCharge $charge = null): void
    {
        $id = $p['id'] ?? null;
        if (! $id) {
            return;
        }
        $local = Payment::where('gateway_payment_id', $id)->where('personal_id', $account->personal_id)->lockForUpdate()->first();
        $charge ??= ! empty($p['subscription'])
            ? $account->charges()->where('provider_subscription_id', $p['subscription'])->first()
            : null;
        if (! $local && ! $charge) {
            return; // ainda sem ligação: o CHECKOUT_PAID (ou a conciliação) traz este pagamento depois
        }

        $status = $p['status'] ?? null;
        if ($refused || $status === 'OVERDUE') {
            if ($charge && in_array($charge->status, AppCharge::RUNNING, true)) {
                $charge->update(['status' => 'past_due', 'invoice_url' => $p['invoiceUrl'] ?? null]);
            }

            return;
        }
        if (in_array($status, ['REFUNDED', 'REFUND_REQUESTED', 'CHARGEBACK_REQUESTED', 'CHARGEBACK_DISPUTE'], true)) {
            if ($local?->status === 'paid') {
                StudentBilling::reverse($local);
                Log::warning('Apex Pay: pagamento devolvido ou contestado', ['payment' => $local->id, 'status' => $status]);
            }

            return;
        }
        if (! in_array($status, ['CONFIRMED', 'RECEIVED'], true)) {
            return;
        }

        if ($local?->status === 'paid') {
            // A data de liberação pode mudar. Se foi antecipado, o valor e a data já são os da antecipação.
            if (! Anticipation::where('gateway_payment_id', $id)->whereNotNull('credited_at')->exists()) {
                $local->update($this->money($p));
            }

            return;
        }
        if (! $charge) {
            return;
        }
        $this->markPaid($account, $charge, $p);
    }

    /** A mesma baixa que o personal dá na mão, com os valores do gateway. */
    private function markPaid(GatewayAccount $account, AppCharge $charge, array $p): void
    {
        $due = Carbon::parse($p['dueDate'] ?? today())->startOfDay();
        $card = $charge->method === 'card';
        $plan = $charge->studentPlan()->lockForUpdate()->first();

        $row = $charge->payment()->lockForUpdate()->first();
        if ($card && $plan) {
            $open = fn () => Payment::where('student_plan_id', $plan->id)->whereIn('status', ['pending', 'overdue'])->lockForUpdate();
            $row = $open()->whereDate('due_date', $due)->first()
                ?? $open()->whereDate('due_date', '<', $due)->orderBy('due_date')->first();
        }
        if (! $row || $row->status === 'paid') {
            // Dinheiro que entrou sem mensalidade em aberto (ex.: o personal já tinha dado baixa): registra à parte.
            $row = new Payment(['student_plan_id' => $plan?->id, 'student_id' => $charge->student_id, 'personal_id' => $account->personal_id, 'due_date' => $due]);
        }
        if (! $row->student_id) {
            Log::error('Apex Pay: pagamento de aluno que não existe mais', ['charge' => $charge->id]);

            return;
        }

        $row->fill([
            'original_amount' => $row->amount ?? $p['value'],
            'amount' => $p['value'],
            'status' => 'paid',
            'paid_at' => Carbon::parse($p['confirmedDate'] ?? $p['clientPaymentDate'] ?? $p['paymentDate'] ?? today())->toDateString(),
            'payment_method' => $card ? 'cartao' : 'pix',
            'gateway_payment_id' => $p['id'],
        ] + $this->money($p));
        if ($card && $plan?->due_date && $due->gt($plan->due_date)) {
            $row->due_date = $due; // assinou em atraso: o ciclo passa a seguir a data do cartão
        }
        $row->save();

        $charge->update($card ? [
            'status' => $charge->status === 'cancelled' ? 'cancelled' : 'active',
            'invoice_url' => null,
            'card_brand' => $p['creditCard']['creditCardBrand'] ?? $charge->card_brand,
            'card_last4' => isset($p['creditCard']['creditCardNumber']) ? substr((string) $p['creditCard']['creditCardNumber'], -4) : $charge->card_last4,
        ] : ['status' => 'paid']);

        StudentBilling::advanceAfter($row->fresh());
    }

    /** Valores do gateway: taxa do Asaas, parte do Apex, líquido do personal e quando fica disponível. */
    private function money(array $p): array
    {
        $value = (float) $p['value'];
        $net = (float) ($p['netValue'] ?? $value);
        $apex = (float) collect($p['split'] ?? [])
            ->reject(fn ($s) => in_array($s['status'] ?? null, ['CANCELLED', 'REFUSED', 'REFUNDED'], true))
            ->sum(fn ($s) => $s['totalValue'] ?? $s['fixedValue'] ?? 0);
        $date = $p['creditDate'] ?? $p['estimatedCreditDate'] ?? null;

        return [
            'gateway_fee' => round($value - $net, 2),
            'apex_fee' => round($apex, 2),
            'net_amount' => round($net - $apex, 2),
            'available_at' => $date ? Carbon::parse($date)->toDateString()
                : Carbon::today()->addDays(($p['billingType'] ?? '') === 'CREDIT_CARD' ? (int) config('apexpay.card_days') : 0)->toDateString(),
        ];
    }

    // ── Carteira ───────────────────────────────────────────────────────────────

    public function balance(User $personal): int
    {
        $account = GatewayAccount::where('personal_id', $personal->id)->first();

        return $account?->api_key ? $this->available($account) : 0;
    }

    /** Em centavos. A conta principal tem dinheiro de outras origens: dela, só conta o que os alunos deste personal pagaram. */
    private function available(GatewayAccount $account): int
    {
        $balance = (int) round(100 * (float) ((new AsaasClient($account->api_key))->get('/finance/balance')['balance'] ?? 0));
        if (! $account->isMain()) {
            return $balance;
        }
        $earned = (float) Payment::where('personal_id', $account->personal_id)->where('status', 'paid')->whereNotNull('net_amount')
            ->whereDate('available_at', '<=', Carbon::today())->sum('net_amount');
        $taken = (float) Withdrawal::where('gateway_account_id', $account->id)->whereNotIn('status', ['FAILED', 'CANCELLED'])->sum('amount');

        return max(0, min($balance, (int) round(100 * ($earned - $taken))));
    }

    public function receivables(User $personal): Collection
    {
        $asked = Anticipation::where('personal_id', $personal->id)->orderBy('id')->pluck('status', 'gateway_payment_id');

        return Payment::with('student', 'studentPlan.financialPlan')
            ->where('personal_id', $personal->id)->where('status', 'paid')->whereNotNull('net_amount')
            ->whereDate('available_at', '>=', Carbon::today()->subDays(30))
            ->get()->toBase()
            ->map(fn (Payment $p) => new Receivable(
                (string) $p->gateway_payment_id,
                $p->student?->name ?? 'Aluno',
                $p->studentPlan?->financialPlan?->name ?? 'Mensalidade',
                $p->payment_method === 'pix' ? 'pix' : 'card',
                (int) round($p->amount * 100),
                (int) round(($p->amount - $p->net_amount) * 100),
                $p->paid_at,
                $p->available_at,
                $asked[$p->gateway_payment_id] ?? null,
            ));
    }

    // ── Saque ──────────────────────────────────────────────────────────────────

    public function withdrawalInfo(GatewayAccount $account): array
    {
        $api = new AsaasClient($account->api_key);
        $owner = $api->get('/myAccount/commercialInfo/');
        $doc = preg_replace('/[^A-Z0-9]/', '', strtoupper((string) ($owner['cpfCnpj'] ?? '')));
        if (! in_array(strlen($doc), [11, 14], true)) {
            throw new GatewayException('O Asaas não informou o titular da conta.');
        }
        $allowed = true;
        try {
            $api->get('/transfers', ['limit' => 1]);
        } catch (GatewayException $e) {
            if ($e->getCode() !== 403) {
                throw $e;
            }
            $allowed = false;
        }
        $fees = [];
        try {
            $fees = $api->get('/myAccount/fees')['transfer'] ?? [];
        } catch (GatewayException) {
            // Sem a taxa a tela só deixa de mostrar o valor
        }
        $pix = $fees['pix'] ?? [];

        return [
            'allowed' => $allowed,
            'name' => (string) (($owner['companyName'] ?? null) ?: ($owner['name'] ?? 'titular da conta')),
            'doc' => $doc,
            'doc_type' => strlen($doc) === 11 ? 'CPF' : 'CNPJ',
            'doc_masked' => '***' . substr($doc, -5, 3) . '-' . substr($doc, -2),
            'fee' => isset($pix['feeValue']) ? (float) ($pix['discountValue'] ?? $pix['feeValue']) : null,
            'free' => ($pix['consideredInMonthlyTransfersWithoutFee'] ?? false) ? (int) ($fees['monthlyTransfersWithoutFee'] ?? 0) : 0,
        ];
    }

    public function withdraw(GatewayAccount $account, int $cents, array $to, string $reference): Withdrawal
    {
        if (Withdrawal::where('reference', $reference)->exists()) {
            throw new GatewayException('Este saque já foi pedido. Veja a situação na lista abaixo.');
        }
        if (Withdrawal::where('gateway_account_id', $account->id)->where('status', 'UNKNOWN')->exists()) {
            throw new GatewayException('Ainda estamos conferindo seu último saque. Espere o resultado para pedir outro.');
        }
        $api = new AsaasClient($account->api_key);
        $info = $this->withdrawalInfo($account);
        if (! $info['allowed']) {
            throw new GatewayException('O saque pelo app ainda não está liberado.');
        }
        if ($cents > $this->available($account)) {
            throw new GatewayException('O valor é maior que o seu saldo disponível.');
        }

        // O destino é sempre do titular da conta, lido do Asaas: quem entrar no Apex de outra pessoa não desvia o dinheiro.
        $bank = $to['to'] === 'bank';
        $target = $bank ? ['bankAccount' => [
            'bank' => ['code' => $to['bank']],
            'ownerName' => $info['name'],
            'cpfCnpj' => $info['doc'],
            'agency' => $to['agency'],
            'account' => $to['account'],
            'accountDigit' => strtoupper($to['digit']),
            'bankAccountType' => $to['type'],
        ]] : ['pixAddressKey' => $info['doc'], 'pixAddressKeyType' => $info['doc_type']];

        // Grava antes de enviar: se a resposta se perder, sabemos que pode ter um saque lá
        $w = Withdrawal::create([
            'gateway_account_id' => $account->id, 'reference' => $reference, 'amount' => $cents / 100, 'status' => 'UNKNOWN',
            'destination' => $bank ? "Banco {$to['bank']}, conta final " . substr($to['account'], -3) . '-' . strtoupper($to['digit']) : "Pix {$info['doc_type']} {$info['doc_masked']}",
        ]);
        try {
            $r = $api->post('/transfers', $target + [
                'value' => $cents / 100, 'operationType' => 'PIX', 'description' => 'Saque Apex Pay', 'externalReference' => $reference,
            ]);
        } catch (GatewayException $e) {
            if ($e->getCode() >= 400 && $e->getCode() < 500 && $e->getCode() !== 408) {
                $w->delete(); // recusado na hora: nada saiu
                throw $e;
            }

            return $w;
        }
        $this->applyTransfer($account, ['externalReference' => $reference] + $r);

        return $w->refresh();
    }

    public function syncWithdrawals(GatewayAccount $account): void
    {
        $api = new AsaasClient($account->api_key);
        foreach (Withdrawal::where('gateway_account_id', $account->id)->open()->oldest('id')->limit(10)->get() as $w) {
            if ($w->gateway_id) {
                $this->applyTransfer($account, $api->get('/transfers/' . rawurlencode($w->gateway_id)));

                continue;
            }
            $r = $api->get('/transfers', ['dateCreated[ge]' => $w->created_at->copy()->subDay()->toDateString(), 'limit' => 100]);
            $found = collect($r['data'] ?? [])->firstWhere('externalReference', $w->reference);
            if ($found) {
                $this->applyTransfer($account, $found);
            } elseif (isset($r['data']) && empty($r['hasMore']) && $w->created_at->lt(now()->subMinutes(30))) {
                $w->update(['status' => 'FAILED', 'fail_reason' => 'O pedido não chegou ao Asaas. Nada saiu da sua conta.']);
            }
        }
    }

    /** Transferências feitas direto no site do Asaas não têm linha aqui e são ignoradas. */
    private function applyTransfer(GatewayAccount $account, array $t): void
    {
        $id = (string) ($t['id'] ?? '');
        $ref = (string) ($t['externalReference'] ?? '');
        $w = $id === '' ? null : Withdrawal::where('gateway_account_id', $account->id)
            ->where(fn ($q) => $q->where('gateway_id', $id)->orWhere(fn ($n) => $n->whereNull('gateway_id')->where('reference', $ref)))->first();
        $status = (string) ($t['status'] ?? 'PENDING');
        // Os avisos podem chegar fora de ordem: um saque terminado não volta para "em andamento"
        if (! $w || (in_array($w->status, Withdrawal::FINAL, true) && ! in_array($status, Withdrawal::FINAL, true))) {
            return;
        }
        $authorized = (bool) ($t['authorized'] ?? true);
        if (! $authorized && $w->authorized && ! in_array($status, Withdrawal::FINAL, true)) {
            // O personal não confirma nada: quem cuida da conta no Asaas precisa liberar os saques da API para o IP do servidor
            Log::critical('Apex Pay: saque parado esperando confirmação no Asaas', ['withdrawal' => $w->id]);
        }
        $receipt = (string) ($t['transactionReceiptUrl'] ?? '');
        $w->update([
            'gateway_id' => $id,
            'status' => substr($status, 0, 20),
            'authorized' => $authorized,
            'fail_reason' => $t['failReason'] ?? null,
            'receipt_url' => str_starts_with($receipt, 'https://') ? $receipt : $w->receipt_url,
        ]);
    }

    // ── Taxas e antecipação ────────────────────────────────────────────────────

    /**
     * Taxas que o Asaas cobra desta conta, lidas dele e guardadas por 12 horas.
     * A promoção dos primeiros meses vem separada da taxa normal, com a data em que acaba.
     */
    private function fees(?GatewayAccount $account): array
    {
        $c = fn (string $k) => (float) config("apexpay.asaas.{$k}");
        $default = [
            'card_fixed' => $c('card_cost_fixed'), 'card_percent' => $c('card_cost_percent'), 'card_days' => (int) config('apexpay.card_days'),
            'pix_fixed' => $c('pix_cost_fixed'), 'pix_percent' => $c('pix_cost_percent'), 'pix_min' => 0.0, 'pix_max' => null,
            'pix_promo' => null, 'pix_promo_until' => null,
            'anticipation_rate' => (float) config('apexpay.anticipation_fee_month'),
        ];
        if (! $account?->api_key) {
            return $default;
        }
        $key = self::feesCacheKey($account);
        if ($cached = Cache::get($key)) {
            return $cached;
        }
        try {
            $r = (new AsaasClient($account->api_key))->get('/myAccount/fees');
        } catch (GatewayException) {
            return $default;
        }
        $card = $r['payment']['creditCard'] ?? [];
        $pix = $r['payment']['pix'] ?? [];
        $byPercent = (float) ($pix['percentageFee'] ?? 0) > 0;
        $fees = [
            'card_fixed' => (float) ($card['operationValue'] ?? $default['card_fixed']),
            'card_percent' => (float) ($card['oneInstallmentPercentage'] ?? $default['card_percent']),
            'card_days' => (int) ($card['daysToReceive'] ?? $default['card_days']),
            'pix_fixed' => $byPercent ? 0.0 : (float) ($pix['fixedFeeValue'] ?? $default['pix_fixed']),
            'pix_percent' => $byPercent ? (float) $pix['percentageFee'] : 0.0,
            'pix_min' => $byPercent ? (float) ($pix['minimumFeeValue'] ?? 0) : 0.0,
            'pix_max' => $byPercent && isset($pix['maximumFeeValue']) ? (float) $pix['maximumFeeValue'] : null,
            'pix_promo' => ! $byPercent && isset($pix['fixedFeeValueWithDiscount'], $pix['discountExpiration']) ? (float) $pix['fixedFeeValueWithDiscount'] : null,
            'pix_promo_until' => $pix['discountExpiration'] ?? null,
            'anticipation_rate' => (float) ($r['anticipation']['creditCard']['detachedMonthlyFeeValue'] ?? $default['anticipation_rate']),
        ];
        Cache::put($key, $fees, now()->addHours(12));

        return $fees;
    }

    public static function feesCacheKey(GatewayAccount $account): string
    {
        return 'apexpay-fees-' . $account->uuid;
    }

    private function account(User $personal): ?GatewayAccount
    {
        return GatewayAccount::where('personal_id', $personal->id)->first();
    }

    public function terms(User $personal): array
    {
        return array_intersect_key($this->fees($this->account($personal)), ['anticipation_rate' => 1, 'card_days' => 1]);
    }

    /** O menor entre o limite do Apex (descontando o que já está antecipado) e o que o Asaas liberou na conta. */
    public function anticipationLimit(User $personal): ?int
    {
        $account = $this->account($personal);
        if (! $account?->canCharge()) {
            return null;
        }
        try {
            $available = (new AsaasClient($account->api_key))->get('/anticipations/limits')['creditCard']['available'] ?? null;
        } catch (GatewayException) {
            return null;
        }
        if ($available === null) {
            return null;
        }
        $used = (float) Anticipation::where('personal_id', $personal->id)->whereIn('status', [...Anticipation::OPEN, 'CREDITED'])->sum('amount');

        return max(0, (int) round(100 * min((float) $available, config('apexpay.anticipation_limit') - $used)));
    }

    public function simulateAnticipation(User $personal, int $cents): AnticipationQuote
    {
        $quote = AnticipationQuote::pick($this->receivables($personal), $cents);
        $account = $this->account($personal);
        if (! $account || $quote->items->isEmpty()) {
            return $quote;
        }

        return $this->withFees($account, $quote);
    }

    /** Em produção a taxa vem do Asaas, parcela por parcela. No sandbox essa consulta não existe: usa a taxa da conta. */
    private function withFees(GatewayAccount $account, AnticipationQuote $quote): AnticipationQuote
    {
        if ($this->isTest()) {
            $rate = $this->fees($account)['anticipation_rate'];

            return new AnticipationQuote($quote->requested, $quote->items->map(fn (Receivable $r) => $r->withAnticipationFee($r->anticipationFee($rate))));
        }

        $api = new AsaasClient($account->api_key);
        $docs = 0;
        $items = $quote->items->map(function (Receivable $r) use ($api, &$docs) {
            $s = $api->post('/anticipations/simulate', ['payment' => $r->id]);
            if (! empty($s['isDocumentationRequired'])) {
                $docs++;

                return null;
            }
            if (! isset($s['fee'])) {
                throw new GatewayException('O Asaas não informou a taxa da antecipação. Tente de novo em alguns minutos.');
            }

            return $r->withAnticipationFee((int) round($s['fee'] * 100));
        })->filter()->values();

        return new AnticipationQuote($quote->requested, $items, true, $docs);
    }

    public function requestAnticipation(User $personal, array $ids, int $maxFee): int
    {
        $account = $this->account($personal);
        $changed = new GatewayException('As condições mudaram desde a simulação. Simule de novo.');
        $items = $this->receivables($personal)->filter(fn (Receivable $r) => $r->canAnticipate() && in_array($r->id, $ids, true))->values();
        if (! $account?->canCharge() || $items->isEmpty() || $items->count() !== count(array_unique($ids))) {
            throw $changed;
        }
        $total = (int) $items->sum(fn (Receivable $r) => $r->net());
        if ($total > (int) $this->anticipationLimit($personal)) {
            throw $changed;
        }
        $quote = $this->withFees($account, new AnticipationQuote($total, $items));
        if ($quote->items->count() !== $items->count() || $quote->fee() > $maxFee) {
            throw $changed;
        }

        $api = new AsaasClient($account->api_key);
        $sent = 0;
        foreach ($quote->items as $r) {
            try {
                $a = $api->post('/anticipations', ['payment' => $r->id]);
            } catch (GatewayException $e) {
                if ($sent === 0) {
                    throw $e;
                }
                break; // os anteriores já foram aceitos: informa quantos foram
            }
            DB::transaction(fn () => $this->applyAnticipation($account, $a + ['payment' => $r->id, 'status' => 'PENDING']));
            $sent++;
        }

        return $sent;
    }

    /** Guarda a situação da antecipação e, quando o dinheiro cai, desconta a taxa e libera o valor na carteira (uma vez só). */
    private function applyAnticipation(GatewayAccount $account, array $a): void
    {
        $payment = Payment::where('gateway_payment_id', $a['payment'] ?? '')->where('personal_id', $account->personal_id)->lockForUpdate()->first();
        if (empty($a['id']) || ! $payment) {
            return;
        }
        $row = Anticipation::where('gateway_id', $a['id'])->lockForUpdate()->first()
            ?? new Anticipation(['gateway_id' => $a['id'], 'personal_id' => $account->personal_id, 'gateway_payment_id' => $payment->gateway_payment_id, 'amount' => $payment->net_amount]);
        $row->fill([
            'status' => $a['status'] ?? $row->status ?? 'PENDING',
            'fee' => $a['fee'] ?? $row->fee ?? 0,
            'denial' => $a['denialObservation'] ?? null,
        ]);
        if (! $row->credited_at && in_array($row->status, ['CREDITED', 'DEBITED', 'OVERDUE'], true)) {
            $row->credited_at = now();
            $payment->update([
                'gateway_fee' => round($payment->gateway_fee + $row->fee, 2),
                'net_amount' => round($payment->net_amount - $row->fee, 2),
                'available_at' => Carbon::today()->toDateString(),
            ]);
        }
        $row->save();
    }
}
