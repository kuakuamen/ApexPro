<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AsaasService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected string $checkoutBaseUrl;

    public function __construct()
    {
        $this->apiKey  = (string) config('services.asaas.api_key');
        $this->baseUrl = (string) config('services.asaas.base_url', 'https://sandbox.asaas.com/api/v3');
        $this->checkoutBaseUrl = (string) config('services.asaas.checkout_base_url', 'https://asaas.com/checkoutSession/show?id=');
    }

    // ── HTTP Client ────────────────────────────────────────────────────────────

    protected function http()
    {
        return Http::withHeaders([
            'access_token' => $this->apiKey,
            'Content-Type' => 'application/json',
        ])->baseUrl($this->baseUrl)->timeout(30);
    }

    // ── Clientes ───────────────────────────────────────────────────────────────

    /**
     * Busca cliente pelo CPF/CNPJ.
     */
    public function findCustomerByCpf(string $cpf): ?array
    {
        $clean    = preg_replace('/\D/', '', $cpf);
        $response = $this->http()->get('/customers', ['cpfCnpj' => $clean]);

        if ($response->successful()) {
            $data = $response->json();
            if (!empty($data['data'])) {
                return $data['data'][0];
            }
        }

        return null;
    }

    public function listCustomersByCpf(string $cpf): array
    {
        $clean    = preg_replace('/\D/', '', $cpf);
        $response = $this->http()->get('/customers', ['cpfCnpj' => $clean]);

        if (!$response->successful()) {
            return [];
        }

        return $response->json()['data'] ?? [];
    }

    /**
     * Cria um novo cliente no Asaas.
     */
    public function createCustomer(array $data): array
    {
        $cityId = $this->resolveCityId($data['city'] ?? null, $data['state'] ?? null);

        $response = $this->http()->post('/customers', [
            'name'        => $data['name'],
            'cpfCnpj'     => preg_replace('/\D/', '', $data['cpf']),
            'email'       => $data['email'],
            'mobilePhone' => preg_replace('/\D/', '', $data['phone'] ?? ''),
            'postalCode'  => preg_replace('/\D/', '', $data['postal_code'] ?? ''),
            'address'     => $data['address'] ?? null,
            'addressNumber' => $data['address_number'] ?? null,
            'province'    => $data['province'] ?? null,
            'city'        => $cityId,
            'state'       => $data['state'] ?? null,
        ]);

        if (!$response->successful()) {
            $err = $response->json()['errors'][0]['description'] ?? 'Erro desconhecido';
            Log::error('Asaas createCustomer failed', ['body' => $response->json()]);
            throw new \RuntimeException("Erro ao criar cliente no Asaas: {$err}");
        }

        return $response->json();
    }

    public function updateCustomer(string $customerId, array $data): array
    {
        $cityId = $this->resolveCityId($data['city'] ?? null, $data['state'] ?? null);

        $response = $this->http()->put("/customers/{$customerId}", [
            'name'        => $data['name'],
            'email'       => $data['email'],
            'mobilePhone' => preg_replace('/\D/', '', $data['phone'] ?? ''),
            'postalCode'  => preg_replace('/\D/', '', $data['postal_code'] ?? ''),
            'address'     => $data['address'] ?? null,
            'addressNumber' => $data['address_number'] ?? null,
            'province'    => $data['province'] ?? null,
            'city'        => $cityId,
            'state'       => $data['state'] ?? null,
        ]);

        if (!$response->successful()) {
            $err = $response->json()['errors'][0]['description'] ?? 'Erro desconhecido';
            Log::warning('Asaas updateCustomer failed', ['customer_id' => $customerId, 'body' => $response->json()]);
            throw new \RuntimeException("Erro ao atualizar cliente no Asaas: {$err}");
        }

        return $response->json();
    }

    /**
     * Busca ou cria cliente pelo CPF.
     */
    public function createOrFindCustomer(array $data): array
    {
        $customers = $this->listCustomersByCpf($data['cpf']);
        $existing = collect($customers)->first(function ($customer) {
            return is_array($customer) && $this->customerSupportsCheckout($customer);
        });

        if (!$existing && !empty($customers)) {
            $existing = $customers[0];
        }

        if ($existing) {
            if (!$this->customerSupportsCheckout($existing)) {
                try {
                    $existing = $this->updateCustomer($existing['id'], $data);
                } catch (\Throwable $e) {
                    Log::warning('Asaas createOrFindCustomer: failed to enrich existing customer', [
                        'customer_id' => $existing['id'] ?? null,
                        'error' => $e->getMessage(),
                    ]);
                    throw new \RuntimeException($e->getMessage(), 0, $e);
                }
            }

            if (!$this->customerSupportsCheckout($existing)) {
                throw new \RuntimeException('Cliente no Asaas ainda esta incompleto para checkout (cidade/CEP/endereco).');
            }

            return $existing;
        }

        $created = $this->createCustomer($data);
        if (!$this->customerSupportsCheckout($created)) {
            if (!empty($created['id'])) {
                $created = $this->updateCustomer($created['id'], $data);
            }
        }

        if (!$this->customerSupportsCheckout($created)) {
            throw new \RuntimeException('Nao foi possivel salvar cidade/CEP no cliente do Asaas.');
        }

        return $created;
    }

    public function customerSupportsCheckout(array $customer): bool
    {
        $postalCode = $this->normalizePostalCode($customer['postalCode'] ?? '');
        $state = strtoupper(trim((string) ($customer['state'] ?? '')));

        return $this->hasFilledValue($customer['address'] ?? null)
            && $this->hasFilledValue($customer['addressNumber'] ?? null)
            && strlen($postalCode) === 8
            && $this->hasFilledValue($customer['province'] ?? null)
            && $this->hasFilledValue($customer['city'] ?? null)
            && preg_match('/^[A-Z]{2}$/', $state) === 1;
    }

    protected function normalizePostalCode($postalCode): string
    {
        return preg_replace('/\D/', '', (string) $postalCode);
    }

    protected function hasFilledValue($value): bool
    {
        if (is_null($value)) {
            return false;
        }

        if (is_string($value)) {
            return trim($value) !== '';
        }

        return true;
    }

    protected function resolveCityId($city, $state): ?int
    {
        $cityName = trim((string) $city);
        if ($cityName === '') {
            return null;
        }

        if (ctype_digit($cityName)) {
            return (int) $cityName;
        }

        $stateCode = strtoupper(trim((string) $state));
        $response = $this->http()->get('/cities', [
            'name' => $cityName,
            'limit' => 100,
            'offset' => 0,
        ]);

        if (!$response->successful()) {
            Log::warning('Asaas resolveCityId failed', [
                'city' => $cityName,
                'state' => $stateCode,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);
            throw new \RuntimeException('Nao foi possivel validar a cidade no Asaas.');
        }

        $items = $response->json()['data'] ?? [];
        if (empty($items)) {
            throw new \RuntimeException("Cidade '{$cityName}' nao encontrada no Asaas.");
        }

        $normalizedInput = $this->normalizeCityName($cityName);

        $exactStateMatch = collect($items)->first(function ($item) use ($stateCode, $normalizedInput) {
            return is_array($item)
                && (!empty($item['id']))
                && strtoupper((string) ($item['state'] ?? '')) === $stateCode
                && $this->normalizeCityName((string) ($item['name'] ?? '')) === $normalizedInput;
        });

        if ($exactStateMatch && !empty($exactStateMatch['id'])) {
            return (int) $exactStateMatch['id'];
        }

        $stateMatch = collect($items)->first(function ($item) use ($stateCode) {
            return is_array($item)
                && (!empty($item['id']))
                && strtoupper((string) ($item['state'] ?? '')) === $stateCode;
        });

        if ($stateMatch && !empty($stateMatch['id'])) {
            return (int) $stateMatch['id'];
        }

        $first = $items[0] ?? null;
        return is_array($first) && !empty($first['id']) ? (int) $first['id'] : null;
    }

    protected function normalizeCityName(string $city): string
    {
        return mb_strtolower(trim(Str::ascii($city)));
    }

    // ── Assinaturas ────────────────────────────────────────────────────────────

    /**
     * Cria assinatura recorrente no Asaas.
     *
     * $data keys:
     *   customer_id        string  — ID do cliente no Asaas
     *   billing_type       string  — PIX | BOLETO | CREDIT_CARD
     *   value              float   — valor mensal
     *   next_due_date      string  — Y-m-d (primeira cobrança / trial end)
     *   description        string  — opcional
     *   external_reference string  — opcional
     *   credit_card_token  string  — obrigatório quando billing_type=CREDIT_CARD
     */
    public function createSubscription(array $data): array
    {
        $payload = [
            'customer'          => $data['customer_id'],
            'billingType'       => $data['billing_type'],
            'value'             => $data['value'],
            'nextDueDate'       => $data['next_due_date'],
            'cycle'             => $data['cycle'] ?? 'MONTHLY',
            'description'       => $data['description'] ?? 'Assinatura ApexPro AI',
            'externalReference' => $data['external_reference'] ?? null,
        ];

        if (!empty($data['credit_card_token'])) {
            $payload['creditCardToken'] = $data['credit_card_token'];
        }

        Log::info('Asaas createSubscription payload', $payload);

        $response = $this->http()->post('/subscriptions', $payload);

        if (!$response->successful()) {
            $err = $response->json()['errors'][0]['description'] ?? 'Erro desconhecido';
            Log::error('Asaas createSubscription failed', ['body' => $response->json(), 'payload' => $payload]);
            throw new \RuntimeException("Erro ao criar assinatura no Asaas: {$err}");
        }

        return $response->json();
    }

    /**
     * Cria um checkout hospedado no Asaas.
     */
    public function createCheckout(array $payload): array
    {
        $response = $this->http()->post('/checkouts', $payload);

        if (!$response->successful()) {
            $err = $response->json()['errors'][0]['description'] ?? 'Erro desconhecido';
            Log::error('Asaas createCheckout failed', ['body' => $response->json(), 'payload' => $payload]);
            throw new \RuntimeException("Erro ao criar checkout no Asaas: {$err}");
        }

        return $response->json();
    }

    public function getCheckoutUrl(string $checkoutId): string
    {
        return rtrim($this->checkoutBaseUrl, '=') . '=' . $checkoutId;
    }

    public function getCheckout(string $checkoutId): array
    {
        $response = $this->http()->get("/checkouts/{$checkoutId}");

        if (!$response->successful()) {
            throw new \RuntimeException("Checkout Asaas nao encontrado: {$checkoutId}");
        }

        return $response->json();
    }

    public function listSubscriptions(array $filters = []): array
    {
        $response = $this->http()->get('/subscriptions', $filters);

        if (!$response->successful()) {
            throw new \RuntimeException('Nao foi possivel consultar assinaturas no Asaas.');
        }

        return $response->json()['data'] ?? [];
    }

    public function findLatestSubscriptionByCustomer(string $customerId): ?array
    {
        $subscriptions = $this->listSubscriptions([
            'customer' => $customerId,
            'limit' => 20,
            'offset' => 0,
        ]);

        if (empty($subscriptions)) {
            return null;
        }

        usort($subscriptions, function (array $a, array $b) {
            return strcmp((string) ($b['dateCreated'] ?? ''), (string) ($a['dateCreated'] ?? ''));
        });

        return $subscriptions[0] ?? null;
    }

    public function findLatestPaymentByCheckoutId(string $checkoutId): ?array
    {
        $payments = $this->listPayments([
            'checkoutSession' => $checkoutId,
            'limit' => 20,
            'offset' => 0,
        ]);

        if (empty($payments)) {
            return null;
        }

        usort($payments, function (array $a, array $b) {
            return strcmp((string) ($b['dateCreated'] ?? ''), (string) ($a['dateCreated'] ?? ''));
        });

        return $payments[0] ?? null;
    }

    /**
     * Busca dados de uma assinatura.
     */
    public function getSubscription(string $id): array
    {
        $response = $this->http()->get("/subscriptions/{$id}");

        if (!$response->successful()) {
            throw new \RuntimeException("Assinatura Asaas não encontrada: {$id}");
        }

        return $response->json();
    }

    /**
     * Muda o valor das próximas cobranças da assinatura. updatePendingPayments=false deixa como está
     * a cobrança que já foi gerada (ex.: a 1ª, com o desconto do cupom de afiliado).
     */
    public function updateSubscriptionValue(string $id, float $value): bool
    {
        $response = $this->http()->put("/subscriptions/{$id}", [
            'value' => round($value, 2),
            'updatePendingPayments' => false,
        ]);
        if (!$response->successful()) {
            Log::warning('Asaas updateSubscriptionValue failed', ['id' => $id, 'status' => $response->status(), 'body' => $response->json()]);
        }

        return $response->successful();
    }

    /**
     * Cancela assinatura.
     */
    public function cancelSubscription(string $id): bool
    {
        $response = $this->http()->delete("/subscriptions/{$id}");
        Log::info('Asaas cancelSubscription', [
            'id'     => $id,
            'status' => $response->status(),
            'body'   => $response->body(),
        ]);
        return $response->successful();
    }

    /** Cancela e só devolve true se a assinatura não vai mais cobrar (cancelada agora, antes ou inexistente). */
    public function stopSubscription(string $id): bool
    {
        if ($this->cancelSubscription($id)) {
            return true;
        }
        $current = $this->http()->get("/subscriptions/{$id}");

        return $current->status() === 404 || $current->json('deleted') === true;
    }

    /** Assinatura criada por uma compra no cartão. O mesmo cliente pode ter outras, então vale só a deste checkout. */
    public function findSubscriptionByCheckout(string $customerId, string $checkoutId): ?array
    {
        return collect($this->listSubscriptions(['customer' => $customerId, 'limit' => 100]))->firstWhere('checkoutSession', $checkoutId);
    }

    /**
     * Para todas as cobranças no cartão da assinatura do Apex deste personal, inclusive a de uma compra
     * cujo número ainda não chegou aqui. false = o Asaas não confirmou, o cartão pode continuar sendo cobrado.
     */
    public function stopProfessional(\App\Models\ProfessionalSubscription $subscription): bool
    {
        try {
            $ids = collect([$subscription->asaas_subscription_id]);
            $checkouts = $subscription->transactions()->where('payment_method', 'credit_card')->whereNotNull('asaas_checkout_id')->pluck('asaas_checkout_id');
            if ($subscription->asaas_customer_id && $checkouts->isNotEmpty()) {
                $ids = $ids->concat(collect($this->listSubscriptions(['customer' => $subscription->asaas_customer_id, 'limit' => 100]))
                    ->whereIn('checkoutSession', $checkouts)->reject(fn ($s) => ! empty($s['deleted']))->pluck('id'));
            }

            return $ids->filter()->unique()->every(fn ($id) => $this->stopSubscription($id));
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /**
     * Lista cobranças de uma assinatura.
     */
    public function getSubscriptionPayments(string $subscriptionId): array
    {
        $response = $this->http()->get('/payments', [
            'subscription' => $subscriptionId,
            'limit'        => 5,
        ]);

        return $response->json()['data'] ?? [];
    }

    public function listPayments(array $filters = []): array
    {
        $response = $this->http()->get('/payments', $filters);

        if (!$response->successful()) {
            throw new \RuntimeException('Nao foi possivel consultar pagamentos no Asaas.');
        }

        return $response->json()['data'] ?? [];
    }

    public function getEarliestPendingDueDate(string $subscriptionId, string $timezone = 'America/Sao_Paulo'): ?Carbon
    {
        $payments = $this->listPayments([
            'subscription' => $subscriptionId,
            'status' => 'PENDING',
            'limit' => 100,
        ]);

        if (empty($payments)) {
            return null;
        }

        $dates = collect($payments)
            ->pluck('dueDate')
            ->filter()
            ->map(fn ($dueDate) => Carbon::parse($dueDate, $timezone))
            ->sort();

        return $dates->first();
    }

    // ── Pagamentos ─────────────────────────────────────────────────────────────

    /**
     * Busca dados de um pagamento.
     */
    public function getPayment(string $id): array
    {
        $response = $this->http()->get("/payments/{$id}");

        if (!$response->successful()) {
            throw new \RuntimeException("Pagamento Asaas não encontrado: {$id}");
        }

        return $response->json();
    }

    /**
     * Gera/recupera QR Code PIX de um pagamento.
     */
    public function getPixQrCode(string $paymentId): array
    {
        $response = $this->http()->get("/payments/{$paymentId}/pixQrCode");

        if (!$response->successful()) {
            Log::warning('Asaas getPixQrCode failed', ['payment_id' => $paymentId, 'body' => $response->json()]);
            throw new \RuntimeException('QR Code PIX não disponível ainda.');
        }

        return $response->json();
    }

    /**
     * Retorna link de boleto de um pagamento.
     */
    public function getBoletoUrl(string $paymentId): ?string
    {
        $payment = $this->getPayment($paymentId);
        return $payment['bankSlipUrl'] ?? null;
    }

    // ── Cartão de Crédito ──────────────────────────────────────────────────────

    /**
     * Tokeniza cartão de crédito para uso em assinaturas.
     *
     * $cardData: holder_name, number, expiry_month, expiry_year, ccv
     * $holderInfo: name, email, cpf, zip, address_number, phone
     */
    public function tokenizeCreditCard(string $customerId, array $cardData, array $holderInfo): string
    {
        $payload = [
            'customer'   => $customerId,
            'creditCard' => [
                'holderName'  => $cardData['holder_name'],
                'number'      => preg_replace('/\D/', '', $cardData['number']),
                'expiryMonth' => $cardData['expiry_month'],
                'expiryYear'  => $cardData['expiry_year'],
                'ccv'         => $cardData['ccv'],
            ],
            'creditCardHolderInfo' => [
                'name'          => $holderInfo['name'],
                'email'         => $holderInfo['email'],
                'cpfCnpj'       => preg_replace('/\D/', '', $holderInfo['cpf']),
                'postalCode'    => preg_replace('/\D/', '', $holderInfo['zip'] ?? ''),
                'addressNumber' => $holderInfo['address_number'] ?? '0',
                'phone'         => preg_replace('/\D/', '', $holderInfo['phone'] ?? ''),
            ],
        ];
        $response = $this->http()->post('/creditCard/tokenizeCreditCard', $payload);

        if (!$response->successful()) {
            $err = $response->json()['errors'][0]['description'] ?? 'Dados do cartão inválidos';
            Log::error('Asaas tokenize failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
                'json'   => $response->json(),
            ]);
            throw new \RuntimeException("Erro ao tokenizar cartão: {$err}");
        }

        return $response->json()['creditCardToken'];
    }

    // ── Webhook ────────────────────────────────────────────────────────────────

    /**
     * O Asaas desliga o aviso sozinho depois de várias falhas seguidas. Religa só o das assinaturas do Apex.
     * Devolve: ok, religado, desligado (alguém desligou no painel) ou ausente.
     */
    public function ensureWebhook(bool $force = false): string
    {
        $response = $this->http()->get('/webhooks', ['limit' => 100]);
        if (! $response->successful()) {
            throw new \RuntimeException('Nao foi possivel consultar os avisos no Asaas.');
        }
        $path = route('webhook.asaas', [], false);
        $hook = collect($response->json()['data'] ?? [])->first(fn ($h) => str_ends_with((string) ($h['url'] ?? ''), $path));
        if (! $hook) {
            return 'ausente';
        }
        if (! $force) {
            if (! empty($hook['enabled']) && empty($hook['interrupted'])) {
                return 'ok';
            }
            if (empty($hook['interrupted'])) {
                return 'desligado';
            }
        }
        $token = config('services.asaas.webhook_token');
        $saved = $this->http()->put('/webhooks/' . rawurlencode($hook['id']), ['enabled' => true, 'interrupted' => false] + ($token ? ['authToken' => $token] : []));
        if (! $saved->successful()) {
            throw new \RuntimeException('O Asaas nao religou o aviso: ' . ($saved->json('errors.0.description') ?? $saved->status()));
        }

        return 'religado';
    }

    /**
     * Valida token do webhook (se configurado).
     */
    public function validateWebhookToken(Request $request): bool
    {
        $token = config('services.asaas.webhook_token');

        // Se não configurado, aceita todos (proteja via IP no painel Asaas)
        if (!$token) {
            return true;
        }

        return $request->header('asaas-access-token') === $token;
    }
}
