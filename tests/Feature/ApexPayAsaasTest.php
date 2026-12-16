<?php

namespace Tests\Feature;

use App\Models\AppCharge;
use App\Models\FinancialPlan;
use App\Models\GatewayAccount;
use App\Models\Payment;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\StudentPlan;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\ApexPay\AsaasGateway;
use App\Support\BillingDigest;
use App\Support\StudentAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Apex Pay com o Asaas simulado: nenhuma chamada sai de verdade. */
class ApexPayAsaasTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'token-do-webhook-de-teste-com-mais-de-32-letras';

    private const FEES = ['card_fixed' => 0.49, 'card_percent' => 2.99, 'card_days' => 32, 'pix_fixed' => 1.99, 'pix_percent' => 0.0, 'pix_min' => 0.0,
        'pix_max' => null, 'pix_promo' => null, 'pix_promo_until' => null, 'anticipation_rate' => 1.25];

    private User $personal;

    private User $student;

    private StudentPlan $plan;

    private ?GatewayAccount $account = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
        Carbon::setTestNow('2026-12-15 10:00:00');
        config(['apexpay.enabled' => true, 'apexpay.driver' => 'asaas', 'apexpay.card_fee' => 3.99, 'apexpay.pix_fee' => 1.99,
            'apexpay.asaas.api_key' => 'chave-do-apex', 'apexpay.asaas.env' => 'sandbox', 'apexpay.asaas.wallet_id' => 'carteira-apex',
            'apexpay.asaas.webhook_base' => 'https://apex.test', 'apexpay.asaas.alert_email' => 'aviso@apex.test',
            'apexpay.asaas.card_cost_fixed' => 0.49, 'apexpay.asaas.card_cost_percent' => 2.99,
            'apexpay.asaas.pix_cost_fixed' => 1.99, 'apexpay.asaas.pix_cost_percent' => 0]);

        $this->personal = User::factory()->create(['role' => 'personal', 'name' => 'Eduardo Luiz', 'is_active' => true, 'max_students' => 0, 'block_students' => true, 'block_after_days' => 0]);
        ProfessionalSubscription::create(['user_id' => $this->personal->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->student = User::factory()->create(['role' => 'aluno', 'name' => 'Ana Paula', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->personal->id, 'student_id' => $this->student->id, 'type' => 'personal']);
        $fp = FinancialPlan::create(['personal_id' => $this->personal->id, 'name' => 'Consultoria', 'price' => 200, 'periodicity' => 'monthly', 'active' => true]);
        $this->plan = StudentPlan::create(['student_id' => $this->student->id, 'personal_id' => $this->personal->id, 'financial_plan_id' => $fp->id,
            'start_date' => '2026-11-20', 'due_date' => '2026-12-20', 'periodicity' => 'monthly', 'status' => 'active']);
        $this->open('2026-12-20');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function open(string $due, float $amount = 200): Payment
    {
        return Payment::create(['student_plan_id' => $this->plan->id, 'student_id' => $this->student->id, 'personal_id' => $this->personal->id,
            'amount' => $amount, 'due_date' => $due, 'status' => $due < '2026-12-15' ? 'overdue' : 'pending']);
    }

    private function account(string $status = 'approved'): GatewayAccount
    {
        $this->account = GatewayAccount::create(['uuid' => (string) Str::uuid(), 'personal_id' => $this->personal->id, 'account_id' => 'acc_1',
            'wallet_id' => 'w_1', 'api_key' => 'chave-do-personal', 'webhook_token' => self::TOKEN, 'status' => $status]);
        Cache::put(AsaasGateway::feesCacheKey($this->account), self::FEES); // taxas já consultadas

        return $this->account;
    }

    private function charge(array $extra = []): AppCharge
    {
        return AppCharge::create($extra + ['gateway_account_id' => ($this->account ?? $this->account())->id, 'student_id' => $this->student->id,
            'student_plan_id' => $this->plan->id, 'method' => 'card', 'amount' => 200, 'status' => 'active', 'provider_subscription_id' => 'sub_1',
            'checkout_id' => 'chk_1', 'card_brand' => 'VISA', 'card_last4' => '4242']);
    }

    private function asaasPayment(array $extra = []): array
    {
        return $extra + ['id' => 'pay_1', 'subscription' => 'sub_1', 'checkoutSession' => 'chk_1', 'dueDate' => '2026-12-20', 'value' => 200, 'netValue' => 193.53,
            'billingType' => 'CREDIT_CARD', 'status' => 'CONFIRMED', 'confirmedDate' => '2026-12-20', 'estimatedCreditDate' => '2027-01-21',
            'invoiceUrl' => 'https://sandbox.asaas.com/i/1', 'creditCard' => ['creditCardNumber' => '4242', 'creditCardBrand' => 'VISA'],
            'split' => [['walletId' => 'carteira-apex', 'fixedValue' => 1.51, 'status' => 'PENDING']]];
    }

    private int $seq = 0;

    private function hook(string $event, array $body, ?string $id = null, string $token = self::TOKEN)
    {
        return $this->postJson(route('webhook.apexpay', $this->account->uuid), ['id' => $id ?? 'evt_' . ++$this->seq, 'event' => $event] + $body, ['asaas-access-token' => $token]);
    }

    private function form(array $extra = []): array
    {
        return $extra + ['name' => 'Eduardo Luiz', 'email' => 'edu@example.com', 'cpf_cnpj' => '529.982.247-25', 'birth_date' => '1990-05-10', 'phone' => '(45) 99999-0000',
            'income' => '5.000,00', 'postal_code' => '85800-000', 'address' => 'Rua A', 'address_number' => '10', 'province' => 'Centro', 'consent' => '1'];
    }

    // ── Conta do personal ──

    public function test_personal_ativa_o_recebimento(): void
    {
        Http::fake(['*/v3/accounts' => Http::response(['id' => 'acc_9', 'walletId' => 'w_9', 'apiKey' => 'segredo-da-subconta'])]);
        $this->actingAs($this->personal)->get(route('personal.apexpay.receiving'))->assertOk()
            ->assertSee('R$ 192,02')->assertSee('R$ 196,02')->assertSee('até R$ 49,00 no cartão ou R$ 100,00 no Pix');
        $this->post(route('personal.apexpay.receiving.store'), $this->form())->assertRedirect(route('personal.apexpay.receiving'))->assertSessionHasNoErrors();

        $a = GatewayAccount::sole();
        $this->assertSame(['acc_9', 'w_9', 'segredo-da-subconta', 'pending'], [$a->account_id, $a->wallet_id, $a->api_key, $a->status]);
        $raw = DB::table('gateway_accounts')->first();
        $this->assertStringNotContainsString('segredo-da-subconta', $raw->api_key); // gravada criptografada
        $this->assertStringNotContainsString($a->webhook_token, $raw->webhook_token);
        $this->assertArrayNotHasKey('api_key', $a->toArray());

        Http::assertSent(fn ($r) => $r->url() === 'https://api-sandbox.asaas.com/v3/accounts' && $r->hasHeader('access_token', 'chave-do-apex')
            && $r['cpfCnpj'] === '52998224725' && $r['mobilePhone'] === '45999990000' && (float) $r['incomeValue'] === 5000.0 && $r['birthDate'] === '1990-05-10'
            && ! isset($r['companyType'])
            && $r['webhooks'][0]['url'] === 'https://apex.test/webhooks/apex-pay/' . $a->uuid && strlen($r['webhooks'][0]['authToken']) >= 32);
        $this->get(route('personal.apexpay.receiving'))->assertOk()->assertSee('Seu cadastro está em análise')->assertDontSee('Ativar recebimento');

        // Enviar de novo não abre outra conta
        $this->post(route('personal.apexpay.receiving.store'), $this->form());
        Http::assertSentCount(1);
    }

    public function test_cadastro_confere_os_dados_e_nao_perde_o_que_foi_digitado(): void
    {
        Http::fake(['*/v3/accounts' => Http::sequence()
            ->push(['errors' => [['description' => 'O email edu@example.com já está em uso.']]], 400)
            ->push(['errors' => [['description' => 'O CEP informado é inválido.']]], 400)]);
        $this->actingAs($this->personal)->from(route('personal.apexpay.receiving'));
        $this->post(route('personal.apexpay.receiving.store'), $this->form(['cpf_cnpj' => '111.111.111-11', 'birth_date' => '2015-01-01', 'phone' => '123', 'income' => 'abc', 'consent' => null]))
            ->assertSessionHasErrors(['cpf_cnpj', 'birth_date', 'phone', 'income', 'consent']);
        $this->post(route('personal.apexpay.receiving.store'), $this->form(['cpf_cnpj' => '12.345.678/0001-95', 'birth_date' => '']))->assertSessionHasErrors(['company_type']);
        Http::assertNothingSent();

        $this->post(route('personal.apexpay.receiving.store'), $this->form())->assertSessionHasErrors(['email']);
        $this->assertSame('5.000,00', session()->getOldInput('income'));
        $this->get(route('personal.apexpay.receiving'))->assertSee('Sua conta ainda não foi ativada.')->assertSee('Este e-mail já tem conta no Asaas');
        $this->post(route('personal.apexpay.receiving.store'), $this->form())->assertSessionHas('error', 'O CEP informado é inválido.');
        $this->get(route('personal.apexpay.receiving'))->assertSee('Sua conta ainda não foi ativada.')->assertSee('O CEP informado');
        $this->assertSame(0, GatewayAccount::count());
    }

    public function test_sem_chave_ou_sem_carteira_do_apex_ninguem_cobra(): void
    {
        $this->account();
        config(['apexpay.asaas.wallet_id' => null]);
        $this->actingAs($this->personal)->get(route('personal.apexpay.receiving'))->assertNotFound();
        $this->actingAs($this->student)->get(route('student.financial'))->assertOk()->assertDontSee('Assinar com cartão');
        $this->post(route('student.financial.subscribe', $this->plan->id))->assertSessionHas('error');
        $this->assertSame(0, AppCharge::count());
    }

    // ── Aluno ──

    public function test_aluno_assina_com_cartao_e_reaproveita_o_link(): void
    {
        $this->account();
        Http::fake(['*/v3/checkouts' => Http::response(['id' => 'chk_9', 'link' => 'https://sandbox.asaas.com/checkoutSession/show?id=chk_9'])]);
        $this->actingAs($this->student)->get(route('student.financial'))->assertOk()
            ->assertSee('Assinar com cartão')->assertSee('Primeira cobrança: 20/12/2026')->assertSee('Pagar R$ 200,00 no Pix', false);

        $this->post(route('student.financial.subscribe', $this->plan->id))->assertRedirect('https://sandbox.asaas.com/checkoutSession/show?id=chk_9');
        $this->post(route('student.financial.subscribe', $this->plan->id))->assertRedirect('https://sandbox.asaas.com/checkoutSession/show?id=chk_9');
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r->hasHeader('access_token', 'chave-do-personal') && $r['billingTypes'] === ['CREDIT_CARD'] && $r['chargeTypes'] === ['RECURRENT']
            && $r['subscription'] === ['cycle' => 'MONTHLY', 'nextDueDate' => '2026-12-20 00:00:00'] && (float) $r['items'][0]['value'] === 200.0
            && $r['splits'] === [['walletId' => 'carteira-apex', 'fixedValue' => 1.51]]);
    }

    public function test_parte_do_apex(): void
    {
        $share = fn ($v, $m, $f = []) => AsaasGateway::apexShare($v, $m, $f + self::FEES);
        $this->assertSame(151, $share(20000, 'card')); // 7,98 - (0,49 + 5,98)
        $this->assertSame(199, $share(20000, 'pix'));  // 3,98 - 1,99
        $this->assertSame(0, $share(4000, 'card'));    // mensalidade baixa: a taxa do Asaas come tudo
        $this->assertSame(0, $share(10000, 'pix'));
        // Pix com promoção até uma data, e Pix por porcentagem com mínimo e máximo
        $this->assertSame(299, $share(20000, 'pix', ['pix_promo' => 0.99, 'pix_promo_until' => '2027-03-01']));
        $this->assertSame(199, $share(20000, 'pix', ['pix_promo' => 0.99, 'pix_promo_until' => '2026-12-15']));
        $this->assertSame(298, $share(20000, 'pix', ['pix_fixed' => 0.0, 'pix_percent' => 0.5]));
        $this->assertSame(198, $share(20000, 'pix', ['pix_fixed' => 0.0, 'pix_percent' => 0.5, 'pix_min' => 2.0]));
    }

    public function test_usa_a_taxa_real_da_conta_e_ignora_a_promocao_na_assinatura(): void
    {
        $this->account();
        Cache::forget(AsaasGateway::feesCacheKey($this->account));
        Http::fake([
            '*/v3/myAccount/fees' => Http::response(['payment' => [
                'creditCard' => ['operationValue' => 0.49, 'oneInstallmentPercentage' => 2.89, 'discountOneInstallmentPercentage' => 1.99, 'discountExpiration' => '2027-03-01', 'daysToReceive' => 32],
                'pix' => ['fixedFeeValue' => 1.99, 'fixedFeeValueWithDiscount' => 0.99, 'discountExpiration' => '2027-03-01']],
                'anticipation' => ['creditCard' => ['detachedMonthlyFeeValue' => 1.25]]]),
            '*/v3/checkouts' => Http::response(['id' => 'chk_9', 'link' => 'https://sandbox.asaas.com/x']),
        ]);
        $this->actingAs($this->student)->post(route('student.financial.subscribe', $this->plan->id))->assertRedirect();
        $this->post(route('student.financial.pix', Payment::first()->id))->assertRedirect();
        Http::assertSent(fn ($r) => isset($r['splits']) && $r['billingTypes'] === ['CREDIT_CARD'] && $r['splits'][0]['fixedValue'] === 1.71); // 7,98 - (0,49 + 5,78)
        Http::assertSent(fn ($r) => isset($r['splits']) && $r['billingTypes'] === ['PIX'] && $r['splits'][0]['fixedValue'] === 2.99);
        Http::assertSentCount(3); // a taxa foi consultada uma vez só
    }

    public function test_no_piloto_so_o_personal_da_lista_e_os_alunos_dele_veem(): void
    {
        $this->account();
        $outro = User::factory()->create(['role' => $this->personal->role, 'email' => 'outro@x.test']);
        $fora = User::factory()->create(['role' => $this->student->role, 'email' => 'fora@x.test']);
        config(['apexpay.only_personals' => [strtolower($this->personal->email)]]);
        foreach ([[$this->personal, true], [$this->student, true], [$outro, false], [$fora, false]] as [$u, $ok]) {
            $this->assertSame($ok, \App\Support\CardSubscriptions::visibleTo($u), $u->email);
        }
        $this->actingAs($this->student)->get(route('student.financial'))->assertOk();
        $this->actingAs($fora)->get(route('student.financial'))->assertNotFound();

        config(['apexpay.only_personals' => []]);
        $this->assertTrue(\App\Support\CardSubscriptions::visibleTo($outro));
        config(['apexpay.enabled' => false]);
        $this->assertFalse(\App\Support\CardSubscriptions::visibleTo($this->personal));
    }

    // ── Antecipação ──

    private function paid(string $id = 'pay_1', string $status = 'paid'): Payment
    {
        return Payment::create(['student_plan_id' => $this->plan->id, 'student_id' => $this->student->id, 'personal_id' => $this->personal->id, 'amount' => 200,
            'due_date' => '2026-12-15', 'paid_at' => '2026-12-15', 'status' => $status, 'payment_method' => 'cartao', 'gateway_payment_id' => $id,
            'gateway_fee' => 6.47, 'apex_fee' => 1.51, 'net_amount' => 192.02, 'available_at' => '2027-01-16']);
    }

    public function test_antecipacao_do_pedido_ate_o_dinheiro_cair(): void
    {
        $this->account();
        $p = $this->paid();
        $outro = $this->paid('pay_2');
        config(['apexpay.asaas.env' => 'production']);
        Http::fake(['*/finance/balance' => Http::response(['balance' => 0]), '*/anticipations/limits' => Http::response(['creditCard' => ['total' => 500, 'available' => 300]]),
            '*/anticipations/simulate' => Http::response(['fee' => 2.58, 'netValue' => 190.95, 'isDocumentationRequired' => false]),
            '*/v3/anticipations' => Http::response(['id' => 'ant_1', 'payment' => 'pay_1', 'status' => 'PENDING', 'fee' => 2.58])]);
        $this->actingAs($this->personal)->get(route('personal.apexpay.anticipation', ['valor' => '200']))->assertOk()
            ->assertSee('R$ 300,00')->assertSee('1,25%')->assertSee('R$ 189,44')->assertSee('Pedir antecipação')->assertDontSee('estimativa');

        $ask = fn ($o = []) => $this->post(route('personal.apexpay.anticipate'), $o + ['ids' => ['pay_1'], 'fee' => 258, 'agree' => 1]);
        $sent = fn () => Http::recorded(fn ($r) => str_ends_with($r->url(), '/v3/anticipations') && $r->method() === 'POST')->count();
        $ask(['agree' => null])->assertSessionHasErrors('agree');
        $ask(['fee' => 100])->assertSessionHas('error');                  // taxa maior que a mostrada
        $ask(['ids' => ['pay_de_outro']])->assertSessionHas('error');
        $ask(['ids' => ['pay_1', 'pay_2'], 'fee' => 9999])->assertSessionHas('error'); // passa do limite da conta
        $this->assertSame(0, $sent());

        $ask()->assertSessionHas('success');
        $ask()->assertSessionHas('error'); // já pedida
        $this->assertSame(1, $sent());
        $this->assertEquals(192.02, $p->fresh()->net_amount); // em análise ainda não muda nada
        $this->get(route('personal.apexpay.anticipation'))->assertOk()->assertSee('Em análise');
        $this->get(route('personal.apexpay.index'))->assertOk()->assertSee('antecipação em análise');

        $a = ['anticipation' => ['id' => 'ant_1', 'payment' => 'pay_1', 'status' => 'CREDITED', 'fee' => 2.58]];
        $this->hook('RECEIVABLE_ANTICIPATION_CREDITED', $a)->assertOk();
        $this->hook('RECEIVABLE_ANTICIPATION_DEBITED', ['anticipation' => ['status' => 'DEBITED'] + $a['anticipation']])->assertOk();
        $this->hook('PAYMENT_RECEIVED', ['payment' => $this->asaasPayment(['status' => 'RECEIVED', 'creditDate' => '2027-01-16'])])->assertOk();
        $p->refresh();
        $this->assertEquals([189.44, 9.05], [$p->net_amount, $p->gateway_fee]); // taxa descontada uma vez só
        $this->assertSame('2026-12-15', $p->available_at->toDateString());
        $this->assertEquals(192.02, $outro->fresh()->net_amount);
    }

    public function test_antecipacao_negada_mostra_o_motivo_e_pode_pedir_de_novo(): void
    {
        $this->account();
        $p = $this->paid();
        $this->hook('RECEIVABLE_ANTICIPATION_DENIED', ['anticipation' => ['id' => 'ant_1', 'payment' => 'pay_1', 'status' => 'DENIED', 'fee' => 2.58, 'denialObservation' => 'Sem limite de crédito']])->assertOk();
        Http::fake(['*/finance/balance' => Http::response(['balance' => 0]), '*/anticipations/limits' => Http::response(['creditCard' => ['available' => 300]])]);
        $this->actingAs($this->personal)->get(route('personal.apexpay.anticipation', ['valor' => '192,02']))->assertOk()
            ->assertSee('Negado')->assertSee('Sem limite de crédito')->assertSee('Pedir antecipação')->assertSee('estimativa'); // sandbox não simula
        $this->assertEquals(192.02, $p->fresh()->net_amount);
    }

    public function test_antecipacao_sem_limite_sem_resposta_ou_com_documento(): void
    {
        $this->account();
        $this->paid();
        config(['apexpay.asaas.env' => 'production']);
        Http::fake(['*/finance/balance' => Http::response(['balance' => 0]),
            '*/anticipations/limits' => Http::sequence()->push(['creditCard' => ['available' => 0]])->push([], 500)->push(['creditCard' => ['available' => 300]]),
            '*/anticipations/simulate' => Http::response(['fee' => 2.58, 'isDocumentationRequired' => true])]);
        $this->actingAs($this->personal)->get(route('personal.apexpay.anticipation'))->assertOk()->assertSee('Você não tem limite para antecipar agora');
        $this->get(route('personal.apexpay.anticipation'))->assertOk()->assertSee('Não conseguimos consultar seu limite');
        $this->get(route('personal.apexpay.anticipation', ['valor' => '192,02']))->assertOk()->assertSee('é preciso nota fiscal ou contrato')->assertDontSee('Pedir antecipação');
    }

    public function test_primeira_cobranca_do_atrasado_e_hoje(): void
    {
        $this->assertSame('2026-12-20', AsaasGateway::firstCharge($this->plan)->toDateString());
        $this->open('2026-12-01');
        $this->assertSame('2026-12-15', AsaasGateway::firstCharge($this->plan)->toDateString());
    }

    public function test_aluno_nao_mexe_no_que_e_de_outro_nem_assina_duas_vezes(): void
    {
        $c = $this->charge();
        $pay = Payment::first();
        $outro = User::factory()->create(['role' => 'aluno']);
        $this->actingAs($outro)->post(route('student.financial.subscribe', $this->plan->id))->assertNotFound();
        $this->post(route('student.financial.pix', $pay->id))->assertNotFound();
        $this->post(route('student.financial.cancel', $c->id))->assertNotFound();

        $this->actingAs($this->student)->post(route('student.financial.subscribe', $this->plan->id))->assertSessionHas('error');
        $this->post(route('student.financial.pix', $pay->id))->assertSessionHas('error');
        $this->assertSame(1, AppCharge::count());
    }

    public function test_plano_por_dias_fica_so_no_pix(): void
    {
        $this->account();
        $this->plan->financialPlan->update(['periodicity' => 'custom', 'custom_days' => 15]);
        $this->plan->update(['periodicity' => 'custom', 'custom_days' => 15]);
        $this->actingAs($this->student)->get(route('student.financial'))->assertOk()->assertDontSee('Assinar com cartão')->assertSee('no Pix');
    }

    public function test_aluno_cancela_e_se_o_asaas_falhar_continua_ligado(): void
    {
        $c = $this->charge();
        $this->actingAs($this->student)->get(route('student.financial'))->assertOk()->assertSee('Pagamento automático ligado')->assertSee('Visa final 4242');
        Http::fakeSequence('*/v3/subscriptions/sub_1')->push([], 500)->push(['deleted' => true]);

        $this->post(route('student.financial.cancel', $c->id))->assertSessionHas('error');
        $this->assertSame('active', $c->fresh()->status);

        config(['apexpay.enabled' => false]); // telas desligadas não impedem de cancelar
        $this->post(route('student.financial.cancel', $c->id))->assertSessionHas('success');
        $this->assertSame(['cancelled', 'student'], [$c->fresh()->status, $c->fresh()->cancel_reason]);
        Http::assertSent(fn ($r) => $r->method() === 'DELETE');
    }

    // ── Avisos do Asaas ──

    public function test_aviso_sem_token_certo_e_recusado(): void
    {
        $this->charge();
        $this->hook('PAYMENT_CONFIRMED', ['payment' => $this->asaasPayment()], null, 'errado')->assertUnauthorized();
        $this->postJson(route('webhook.apexpay', $this->account->uuid), ['id' => 'x', 'event' => 'PAYMENT_CONFIRMED'])->assertUnauthorized();
        $this->postJson(route('webhook.apexpay', (string) Str::uuid()), [], ['asaas-access-token' => self::TOKEN])->assertUnauthorized();
        $this->assertSame(0, Payment::where('status', 'paid')->count());
    }

    public function test_cartao_aprovado_da_baixa_avanca_o_plano_uma_vez_e_aparece_na_carteira(): void
    {
        Carbon::setTestNow('2026-12-20 12:00:00');
        $this->charge();
        $this->hook('PAYMENT_CONFIRMED', ['payment' => $this->asaasPayment()], 'evt_a')->assertOk();
        $this->hook('PAYMENT_CONFIRMED', ['payment' => $this->asaasPayment()], 'evt_a')->assertOk(); // repetido
        $this->hook('PAYMENT_RECEIVED', ['payment' => $this->asaasPayment(['status' => 'RECEIVED', 'creditDate' => '2027-01-20'])])->assertOk();

        $p = Payment::where('status', 'paid')->sole();
        $this->assertSame(['2026-12-20', 'cartao', 'pay_1'], [$p->due_date->toDateString(), $p->payment_method, $p->gateway_payment_id]);
        $this->assertEquals([6.47, 1.51, 192.02], [$p->gateway_fee, $p->apex_fee, $p->net_amount]);
        $this->assertSame('2027-01-20', $p->available_at->toDateString());
        $this->assertSame('2027-01-20', $this->plan->fresh()->due_date->toDateString());
        $this->assertSame(2, Payment::count()); // a paga e a próxima

        Http::fake(['*/v3/finance/balance' => Http::response(['balance' => 55.5]), '*/anticipations/limits' => Http::response(['creditCard' => ['available' => 0]])]);
        $this->actingAs($this->personal)->get(route('personal.apexpay.index'))->assertOk()
            ->assertSee('R$ 55,50')->assertSee('R$ 192,02')->assertSee('Ana Paula')->assertDontSee('inventados');
        // Pagamento do app não é estornado na mão
        $this->patch(route('personal.financial.payments.reverse', $p->id));
        $this->assertSame('paid', $p->fresh()->status);
    }

    public function test_carteira_abre_mesmo_com_o_asaas_fora_do_ar(): void
    {
        $this->account();
        Http::fake(['*' => Http::response([], 503)]);
        $this->actingAs($this->personal)->get(route('personal.apexpay.index'))->assertOk()->assertSee('Não conseguimos ver seu saldo agora');
    }

    public function test_confirmacao_antes_do_checkout_nao_se_perde(): void
    {
        $c = $this->charge(['status' => 'checkout', 'provider_subscription_id' => null, 'card_last4' => null]);
        Http::fake(['*/v3/payments*' => Http::response(['data' => [$this->asaasPayment(['dueDate' => '2026-12-15', 'confirmedDate' => '2026-12-15'])]])]);

        $this->hook('PAYMENT_CONFIRMED', ['payment' => $this->asaasPayment(['checkoutSession' => null])])->assertOk();
        $this->assertSame(0, Payment::where('status', 'paid')->count()); // ainda não sabe de quem é
        $this->hook('CHECKOUT_PAID', ['checkout' => ['id' => 'chk_1']])->assertOk();

        $c->refresh();
        $this->assertSame(['active', 'sub_1', '4242'], [$c->status, $c->provider_subscription_id, $c->card_last4]);
        $this->assertSame(1, Payment::where('status', 'paid')->count());
    }

    public function test_pagamento_com_o_codigo_da_pagina_da_baixa_sem_esperar_o_checkout(): void
    {
        $c = $this->charge(['status' => 'checkout', 'provider_subscription_id' => null]);
        Http::fake(['*/v3/payments*' => Http::response(['data' => [$this->asaasPayment(['id' => 'pay_outro', 'checkoutSession' => 'outra']), $this->asaasPayment()]])]);
        $this->hook('PAYMENT_CONFIRMED', ['payment' => $this->asaasPayment()])->assertOk();
        $this->hook('CHECKOUT_PAID', ['checkout' => ['id' => 'chk_1']])->assertOk();

        $this->assertSame(['active', 'sub_1'], [$c->fresh()->status, $c->fresh()->provider_subscription_id]);
        $this->assertSame(['pay_1'], Payment::where('status', 'paid')->pluck('gateway_payment_id')->all());
    }

    public function test_atrasado_assina_hoje_e_o_vencimento_passa_a_seguir_o_cartao(): void
    {
        Payment::query()->delete();
        $this->plan->update(['due_date' => '2026-12-10', 'status' => 'suspended']);
        $this->open('2026-12-10');
        $this->charge();
        $this->hook('PAYMENT_CONFIRMED', ['payment' => $this->asaasPayment(['dueDate' => '2026-12-15', 'confirmedDate' => '2026-12-15'])])->assertOk();

        $sp = $this->plan->fresh();
        $this->assertSame(['active', '2027-01-15'], [$sp->status, $sp->due_date->toDateString()]);
        $this->assertFalse($sp->locksTraining());
        $this->assertSame(0, Payment::where('status', 'overdue')->count());
    }

    public function test_cartao_recusado_avisa_o_aluno_e_depois_volta_ao_normal(): void
    {
        $c = $this->charge();
        $this->hook('PAYMENT_CREDIT_CARD_CAPTURE_REFUSED', ['payment' => $this->asaasPayment(['status' => 'PENDING'])])->assertOk();
        $this->assertSame('past_due', $c->fresh()->status);
        $this->actingAs($this->student)->get(route('student.financial'))->assertOk()->assertSee('Seu cartão não passou')->assertSee('https://sandbox.asaas.com/i/1');

        $this->hook('PAYMENT_CONFIRMED', ['payment' => $this->asaasPayment()])->assertOk();
        $this->assertSame(['active', null], [$c->fresh()->status, $c->fresh()->invoice_url]);
    }

    public function test_estorno_no_asaas_desfaz_a_baixa(): void
    {
        $this->charge();
        $this->hook('PAYMENT_CONFIRMED', ['payment' => $this->asaasPayment()])->assertOk();
        $this->hook('PAYMENT_REFUNDED', ['payment' => $this->asaasPayment(['status' => 'REFUNDED'])])->assertOk();

        $this->assertSame(0, Payment::where('status', 'paid')->count());
        $this->assertSame('2026-12-20', $this->plan->fresh()->due_date->toDateString());
        $this->assertNull(Payment::first()->net_amount);
    }

    public function test_pix_de_uma_mensalidade(): void
    {
        $this->account();
        $row = Payment::first();
        Http::fake(['*/v3/checkouts' => Http::response(['id' => 'chk_p', 'link' => 'https://sandbox.asaas.com/p']),
            '*/v3/payments*' => Http::response(['data' => [$this->asaasPayment(['id' => 'pay_p', 'checkoutSession' => 'chk_p', 'subscription' => null, 'billingType' => 'PIX', 'status' => 'RECEIVED',
                'dueDate' => '2026-12-15', 'netValue' => 198.01, 'split' => [['fixedValue' => 1.99]], 'paymentDate' => '2026-12-15', 'confirmedDate' => null, 'estimatedCreditDate' => null])]])]);
        $this->actingAs($this->student)->post(route('student.financial.pix', $row->id))->assertRedirect('https://sandbox.asaas.com/p');
        $this->hook('CHECKOUT_PAID', ['checkout' => ['id' => 'chk_p']])->assertOk();

        $row->refresh();
        $this->assertSame(['paid', 'pix', '2026-12-20'], [$row->status, $row->payment_method, $row->due_date->toDateString()]);
        $this->assertEquals(196.02, $row->net_amount);
        $this->assertSame('2027-01-20', $this->plan->fresh()->due_date->toDateString());
        $this->assertSame('paid', AppCharge::sole()->status);
    }

    public function test_erro_no_meio_nao_grava_nada_e_o_asaas_pode_reenviar(): void
    {
        $this->charge(['status' => 'checkout', 'provider_subscription_id' => null]);
        Http::fakeSequence('*/v3/payments*')->push([], 500)->push(['data' => [$this->asaasPayment()]]);
        $this->hook('CHECKOUT_PAID', ['checkout' => ['id' => 'chk_1']], 'evt_x')->assertStatus(500);
        $this->assertSame(0, DB::table('gateway_events')->count());
        $this->hook('CHECKOUT_PAID', ['checkout' => ['id' => 'chk_1']], 'evt_x')->assertOk();
        $this->assertSame('active', AppCharge::sole()->status);
    }

    // ── Parar de cobrar ──

    public function test_mudar_o_plano_cancela_o_cartao_e_mudar_so_a_data_nao(): void
    {
        $c = $this->charge();
        Http::fake(['*/v3/subscriptions/sub_1' => Http::response(['deleted' => true]), '*/v3/finance/balance' => Http::response(['balance' => 0])]);
        $this->plan->update(['due_date' => '2026-12-22', 'never_block' => true]);
        $this->assertSame('active', $c->fresh()->status);

        $this->plan->update(['price' => 250]);
        $this->assertSame(['cancelled', 'plan_changed'], [$c->fresh()->status, $c->fresh()->cancel_reason]);
        $this->actingAs($this->student)->get(route('student.financial'))->assertOk()->assertSee('Seu plano mudou')->assertSee('R$ 250,00');
        $this->actingAs($this->personal)->get(route('personal.apexpay.index'))->assertOk()->assertSee('Cartão parado depois de mudança no plano');
    }

    public function test_se_o_asaas_nao_cancelar_o_plano_nao_muda_nem_o_aluno_e_apagado(): void
    {
        $c = $this->charge();
        Http::fake(['*' => Http::response([], 500)]);
        $this->actingAs($this->personal)->delete(route('personal.students.destroy', $this->student->id), ['confirm' => 'APAGAR'])->assertSessionHas('error');
        $this->assertNotNull($this->student->fresh());
        $this->assertSame('active', $c->fresh()->status);
    }

    public function test_apagar_desativar_ou_encerrar_para_de_cobrar(): void
    {
        Http::fake(['*/v3/subscriptions/*' => Http::response(['deleted' => true])]);
        $c = $this->charge();
        $this->actingAs($this->personal)->patch(route('personal.students.toggle-status', $this->student->id));
        $this->assertFalse($this->student->fresh()->is_active);
        $this->assertSame('cancelled', $c->fresh()->status);

        $c2 = $this->charge(['provider_subscription_id' => 'sub_2', 'checkout_id' => 'chk_2']);
        \App\Support\StudentBilling::end($this->plan);
        $this->assertSame('cancelled', $c2->fresh()->status);

        $c3 = $this->charge(['provider_subscription_id' => 'sub_3', 'checkout_id' => 'chk_3', 'student_plan_id' => null]);
        $this->student->delete();
        $this->assertSame('cancelled', $c3->fresh()->status);
        foreach (['sub_1', 'sub_2', 'sub_3'] as $id) {
            Http::assertSent(fn ($r) => $r->method() === 'DELETE' && str_ends_with($r->url(), $id));
        }
    }

    public function test_pagou_numa_pagina_de_plano_que_ja_mudou_cancela_a_assinatura(): void
    {
        $c = $this->charge(['status' => 'checkout', 'provider_subscription_id' => null]);
        Http::fake(['*/v3/payments*' => Http::response(['data' => [$this->asaasPayment()]]), '*/v3/subscriptions/*' => Http::response(['deleted' => true])]);
        $this->plan->update(['price' => 250]);
        $this->assertSame('cancelled', $c->fresh()->status);

        $this->hook('CHECKOUT_PAID', ['checkout' => ['id' => 'chk_1']])->assertOk();
        Http::assertSent(fn ($r) => $r->method() === 'DELETE' && str_ends_with($r->url(), 'sub_1'));
        $this->assertSame('cancelled', $c->fresh()->status);
        $this->assertSame(1, Payment::where('status', 'paid')->count()); // o que entrou fica registrado
    }

    // ── Já tenho conta no Asaas ──

    private function fakeLink(array $over = []): void
    {
        Http::fake($over + ['*/v3/wallets/' => Http::response(['data' => [['id' => 'w_minha']]]), '*/v3/myAccount/status' => Http::response(['general' => 'APPROVED']),
            '*/v3/checkouts/*/cancel' => Http::response(['status' => 'CANCELED']), '*/v3/checkouts' => Http::response(['id' => 'chk_teste']),
            '*/v3/webhooks*' => fn ($r) => Http::response($r->method() === 'GET' ? ['data' => []] : ['id' => 'wh_1']),
            '*/v3/myAccount/fees' => Http::response([]), '*/v3/finance/balance' => Http::response(['balance' => 0])]);
    }

    private function link(string $key = '$aact_hmlg_chave_do_personal', array $extra = ['consent' => 1])
    {
        return $this->actingAs($this->personal)->post(route('personal.apexpay.receiving.link'), ['api_key' => $key] + $extra);
    }

    public function test_liga_a_conta_que_o_personal_ja_tem(): void
    {
        $this->fakeLink();
        $this->actingAs($this->personal)->get(route('personal.apexpay.receiving', ['tenho-conta' => 1]))->assertOk()->assertSee('Ligue sua conta do Asaas')->assertDontSee('Data de nascimento');
        $this->link()->assertRedirect(route('personal.apexpay.receiving'))->assertSessionHasNoErrors();

        $a = GatewayAccount::sole();
        $this->assertTrue($a->isLinked() && $a->canCharge() && ! $a->isMain());
        $this->assertSame(['w_minha', '$aact_hmlg_chave_do_personal'], [$a->wallet_id, $a->api_key]);
        $this->assertStringNotContainsString('chave_do_personal', (string) DB::table('gateway_accounts')->value('api_key'));
        // Conferiu a divisão numa página cancelada em seguida e criou o aviso, sempre com a chave do personal
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/checkouts') && $r['splits'][0]['walletId'] === 'carteira-apex');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/checkouts/chk_teste/cancel'));
        Http::assertSent(fn ($r) => $r->method() === 'POST' && str_ends_with($r->url(), '/webhooks') && str_contains($r['url'], $a->uuid));
        Http::assertNotSent(fn ($r) => $r->header('access_token') !== ['$aact_hmlg_chave_do_personal']);
        $this->assertSame(0, AppCharge::count());

        $this->get(route('personal.apexpay.receiving'))->assertOk()->assertSee('Trocar a chave do Asaas')->assertDontSee('chave_do_personal');
        $this->link('$aact_hmlg_chave_nova')->assertSessionHasNoErrors();
        $this->assertSame('$aact_hmlg_chave_nova', GatewayAccount::sole()->api_key);
    }

    public function test_conta_que_nao_serve_nao_e_ligada(): void
    {
        $nope = fn ($resp, string $msg) => $resp->assertSessionHasErrors('api_key') && $this->assertStringContainsString($msg, session('errors')->first('api_key'));
        $nope($this->link('senha123'), 'não parece ser uma chave');
        $nope($this->link('$aact_prod_abc'), 'não parece ser uma chave'); // chave do outro ambiente
        $nope($this->link('$aact_hmlg_abc', []), 'Marque a autorização');
        Http::assertNothingSent();
        $this->assertNull(session()->getOldInput('api_key'));

        $this->fakeLink(['*/v3/wallets/' => Http::sequence()->push(['errors' => [['description' => 'x']]], 401)->push(['errors' => []], 403)->push(['data' => [['id' => 'carteira-apex']]])
            ->push(['data' => [['id' => 'w_de_outro']]])->push(['data' => [['id' => 'w_minha']]])]
            + ['*/v3/checkouts' => Http::response(['errors' => [['description' => 'A criação de Split de pagamento está desabilitada. Clique em "Habilitar Split".']]], 400)]);
        $outro = User::factory()->create(['role' => 'personal']);
        GatewayAccount::create(['uuid' => (string) Str::uuid(), 'personal_id' => $outro->id, 'account_id' => 'acc_2', 'wallet_id' => 'w_de_outro', 'api_key' => 'k', 'webhook_token' => 't', 'status' => 'approved']);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $nope($this->link(), 'não reconheceu essa chave');
        $nope($this->link(), 'não tem permissão');
        $nope($this->link(), 'conta do Apex');
        $nope($this->link(), 'outro personal');
        $nope($this->link(), 'Integrações > Segurança');
        $this->assertSame(1, GatewayAccount::count());
        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/webhooks'));
    }

    public function test_nao_troca_de_conta_nem_mexe_em_subconta_do_apex(): void
    {
        $a = $this->account();
        $this->fakeLink();
        $this->link()->assertSessionHasErrors('api_key');
        $a->update(['account_id' => GatewayAccount::LINKED]); // ligada, mas a carteira é w_1
        $this->link()->assertSessionHasErrors('api_key');
        $this->assertSame('chave-do-personal', $a->fresh()->api_key);
    }

    public function test_cpf_ja_usado_mostra_o_caminho(): void
    {
        Http::fake(['*/v3/accounts' => Http::response(['errors' => [['description' => 'O CPF 52998224725 já está em uso.']]], 400)]);
        $this->actingAs($this->personal)->from(route('personal.apexpay.receiving'))->post(route('personal.apexpay.receiving.store'), $this->form());
        $this->assertStringContainsString('Já tenho conta no Asaas', session('error'));
    }

    // ── Saque ──

    private function fakeWithdraw(array $over = []): void
    {
        Http::fake($over + ['*/v3/myAccount/commercialInfo/' => Http::response(['cpfCnpj' => '52998224725', 'name' => 'Eduardo Luiz']),
            '*/v3/myAccount/fees' => Http::response(['transfer' => ['monthlyTransfersWithoutFee' => 30, 'pix' => ['feeValue' => 2, 'consideredInMonthlyTransfersWithoutFee' => true]]]),
            '*/v3/finance/balance' => Http::response(['balance' => 500.0]),
            '*/v3/transfers*' => fn ($r) => Http::response($r->method() === 'GET' ? ['id' => 'tr_1', 'status' => 'PENDING', 'authorized' => false, 'data' => []]
                : ['id' => 'tr_1', 'status' => 'PENDING', 'authorized' => false])]);
    }

    private function destination(array $extra = [])
    {
        return $this->actingAs($this->personal)->post(route('personal.apexpay.withdrawals.destination'), $extra + ['to' => 'pix', 'password' => 'password']);
    }

    private function withdraw(array $extra = [])
    {
        $this->account->fresh()->payout ?? $this->account->update(['payout' => ['to' => 'pix']]);

        return $this->actingAs($this->personal)->post(route('personal.apexpay.withdrawals.store'),
            $extra + ['reference' => (string) Str::uuid(), 'amount' => '200,00']);
    }

    private function transfersSent()
    {
        return Http::recorded(fn ($r) => str_ends_with($r->url(), '/v3/transfers') && $r->method() === 'POST');
    }

    public function test_saque_vai_para_a_chave_do_titular_e_acompanha_ate_cair(): void
    {
        $this->account();
        $this->fakeWithdraw();
        $this->actingAs($this->personal)->get(route('personal.apexpay.withdrawals'))->assertOk()
            ->assertSee('R$ 500,00')->assertSee('***247-25')->assertDontSee('52998224725')->assertSee('Para onde vai o dinheiro');
        $this->destination()->assertSessionHas('success');
        // Daqui em diante é só clicar: o valor já vem preenchido e não pede senha
        $this->get(route('personal.apexpay.withdrawals'))->assertSee('value="500,00"', false)->assertSee('30 saques grátis')
            ->assertDontSee('Sua senha do Apex')->assertDontSee('Asaas');

        $ref = (string) Str::uuid();
        // Chave mandada pelo navegador é ignorada
        $this->withdraw(['reference' => $ref, 'pixAddressKey' => 'outra@pessoa.test', 'bank' => '001'])->assertSessionHas('success');
        $this->withdraw(['reference' => $ref])->assertSessionHas('error'); // o mesmo formulário de novo
        $this->assertCount(1, $this->transfersSent());
        $r = $this->transfersSent()->first()[0];
        $this->assertEquals([200, '52998224725', 'CPF', $ref], [$r['value'], $r['pixAddressKey'], $r['pixAddressKeyType'], $r['externalReference']]);
        $this->assertSame(['chave-do-personal'], $r->header('access_token'));

        $w = Withdrawal::sole();
        $this->assertSame(['Em andamento', false], [$w->label(), $w->authorized]);
        $t = ['id' => 'tr_1', 'status' => 'DONE', 'authorized' => true, 'transactionReceiptUrl' => 'https://asaas.test/r/1'];
        $this->hook('TRANSFER_DONE', ['transfer' => $t])->assertOk();
        $this->hook('TRANSFER_PENDING', ['transfer' => ['status' => 'PENDING'] + $t])->assertOk(); // atrasado
        $this->hook('TRANSFER_DONE', ['transfer' => ['id' => 'feita_no_site'] + $t])->assertOk();
        $this->assertSame('Enviado', $w->fresh()->label());
        $this->get(route('personal.apexpay.withdrawals'))->assertSee('Enviado')->assertSee('Comprovante');
    }

    public function test_saque_errado_nao_sai(): void
    {
        $this->account();
        $this->fakeWithdraw();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->actingAs($this->personal)->post(route('personal.apexpay.withdrawals.store'), ['reference' => (string) Str::uuid(), 'amount' => '200,00'])->assertSessionHas('error'); // sem destino salvo
        $this->destination(['password' => 'errada'])->assertSessionHasErrors('password');
        $this->assertNull(session()->getOldInput('password'));
        $this->destination(['to' => 'bank'])->assertSessionHasErrors(['bank', 'agency', 'account', 'digit', 'type']);
        $this->assertNull($this->account->fresh()->payout);
        $this->withdraw(['amount' => '0,50'])->assertSessionHasErrors('cents');
        $this->withdraw(['amount' => '-5'])->assertSessionHasErrors('cents');
        $this->withdraw(['amount' => '500,01'])->assertSessionHas('error', 'O valor é maior que o seu saldo disponível.');
        $this->assertCount(0, $this->transfersSent());
        $this->assertSame(0, Withdrawal::count());

        $this->destination(['to' => 'bank', 'bank' => '748', 'agency' => '0710', 'account' => '12.345', 'digit' => '6', 'type' => 'CONTA_CORRENTE'])->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('12345', (string) DB::table('gateway_accounts')->value('payout')); // criptografado
        $this->withdraw()->assertSessionHas('success');
        $b = $this->transfersSent()->first()[0]['bankAccount'];
        $this->assertSame(['52998224725', 'Eduardo Luiz', '12345'], [$b['cpfCnpj'], $b['ownerName'], $b['account']]);
        $this->assertSame('Banco 748, conta final 345-6', Withdrawal::sole()->destination);
    }

    public function test_sem_resposta_do_asaas_nao_saca_duas_vezes(): void
    {
        $this->account();
        $list = [];
        $this->fakeWithdraw(['*/v3/transfers*' => function ($r) use (&$list) {
            return $r->method() === 'GET' ? Http::response(['data' => $list]) : Http::response([], 504);
        }]);
        $this->withdraw()->assertSessionHas('warning');
        $this->withdraw()->assertSessionHas('error');
        $this->assertCount(1, $this->transfersSent());
        $w = Withdrawal::sole();
        $this->get(route('personal.apexpay.withdrawals'))->assertOk()->assertSee('Estamos conferindo seu último saque')->assertDontSee('Quanto você quer sacar');

        $list = [['id' => 'tr_9', 'status' => 'DONE', 'externalReference' => $w->reference]];
        $this->get(route('personal.apexpay.withdrawals'))->assertOk()->assertSee('Enviado')->assertSee('Quanto você quer sacar');

        $w->fresh()->update(['status' => 'UNKNOWN', 'gateway_id' => null]);
        $list = [];
        Carbon::setTestNow('2026-12-15 11:00:00');
        $this->get(route('personal.apexpay.withdrawals'))->assertOk()->assertSee('Nada saiu da sua conta');
    }

    public function test_chave_sem_permissao_de_saque_manda_para_o_asaas(): void
    {
        $this->account();
        $this->fakeWithdraw(['*/v3/transfers*' => Http::response(['errors' => [['code' => 'insufficient_permission', 'description' => 'sem permissão']]], 403)]);
        $this->actingAs($this->personal)->get(route('personal.apexpay.withdrawals'))->assertOk()
            ->assertSee('O saque ainda não está liberado')->assertDontSee('Quanto você quer sacar')->assertDontSee('Asaas');
        $this->withdraw()->assertSessionHas('error');
        $this->assertCount(0, $this->transfersSent());

        config(['apexpay.only_personals' => ['outro@apex.test']]);
        $this->get(route('personal.apexpay.withdrawals'))->assertNotFound();
        $this->withdraw()->assertNotFound();
    }

    public function test_na_conta_principal_so_saca_o_que_veio_dos_alunos(): void
    {
        $this->account()->update(['wallet_id' => 'carteira-apex', 'account_id' => 'principal']);
        $this->fakeWithdraw();
        $this->paid()->update(['net_amount' => 193.53, 'available_at' => '2026-12-14']);
        $this->paid('pay_2')->update(['net_amount' => 193.53, 'available_at' => '2027-01-10']); // ainda não caiu
        $this->actingAs($this->personal)->get(route('personal.apexpay.withdrawals'))->assertOk()->assertSee('R$ 193,53')->assertDontSee('R$ 500,00');
        $this->withdraw()->assertSessionHas('error', 'O valor é maior que o seu saldo disponível.');
        $this->withdraw(['amount' => '193,53'])->assertSessionHas('success');
        $this->get(route('personal.apexpay.withdrawals'))->assertSee('Você ainda não tem saldo para sacar');
        $this->withdraw(['amount' => '1,00'])->assertSessionHas('error');
        $this->assertCount(1, $this->transfersSent());
    }

    // ── Conta principal ──

    public function test_dono_recebe_na_conta_principal_sem_subconta_e_sem_divisao(): void
    {
        config(['apexpay.asaas.env' => 'production']);
        Http::fake(['*/v3/myAccount/status' => Http::response(['general' => 'APPROVED']),
            '*/v3/webhooks*' => fn ($r) => Http::response($r->method() === 'GET' ? ['data' => [['id' => 'outro', 'url' => 'https://outro.test/aviso']]] : ['id' => 'wh_1']),
            '*/v3/myAccount/fees' => Http::response([]), '*/v3/finance/balance' => Http::response(['balance' => 10]),
            '*/v3/checkouts' => Http::response(['id' => 'chk_9', 'link' => 'https://asaas.test/c/9'])]);

        $this->artisan('apexpay:conta-principal', ['personal' => $this->personal->id])->assertSuccessful();
        $a = GatewayAccount::sole();
        $this->assertTrue($a->isMain() && $a->canCharge());
        Http::assertSent(fn ($r) => $r->method() === 'POST' && str_ends_with($r->url(), '/webhooks') && str_contains($r['url'], $a->uuid) && $r['authToken'] === $a->webhook_token);
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/accounts') || str_contains($r->url(), '/webhooks/outro'));

        // Aviso de outro negócio da mesma conta não vira nada no Apex
        $this->account = $a;
        $this->hook('PAYMENT_RECEIVED', ['payment' => ['id' => 'pay_x', 'status' => 'RECEIVED', 'value' => 900]], null, $a->webhook_token)->assertOk();
        $this->assertSame(0, Payment::where('status', 'paid')->count());

        $this->actingAs($this->student)->post(route('student.financial.subscribe', $this->plan->id))->assertRedirect('https://asaas.test/c/9');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/checkouts') && ! isset($r['splits']));
        $this->actingAs($this->personal)->get(route('personal.apexpay.receiving'))->assertOk()->assertSee('Conta principal do Apex')->assertDontSee('Ativar recebimento');
        $this->get(route('personal.apexpay.index'))->assertOk()->assertSee('Já pode ser sacado.');
    }

    public function test_conta_principal_nao_troca_a_conta_propria_de_ninguem(): void
    {
        $this->account();
        $this->artisan('apexpay:conta-principal', ['personal' => $this->personal->id])->assertFailed();
        $this->assertSame('acc_1', GatewayAccount::sole()->account_id);
        Http::assertNothingSent();
    }

    // ── Aba Apex Pay ──

    public function test_aba_apex_pay_fica_acima_do_financeiro_e_so_para_quem_participa(): void
    {
        $this->actingAs($this->personal)->get(route('personal.financial.dashboard'))->assertOk()
            ->assertSeeInOrder(['<p class="apx-sec">Apex Pay</p>', 'Visão geral', 'Recorrências', 'Antecipações', 'Conta', '<p class="apx-sec">Financeiro</p>'], false);
        $this->get('/personal/financeiro/carteira')->assertRedirect('/personal/apex-pay');
        $this->get('/personal/financeiro/receber')->assertRedirect('/personal/apex-pay/conta');

        config(['apexpay.only_personals' => ['outro@apex.test']]);
        $this->get(route('personal.financial.dashboard'))->assertOk()->assertDontSee('Apex Pay');
        foreach (['index', 'recurring', 'anticipation', 'receiving'] as $tela) {
            $this->get(route('personal.apexpay.' . $tela))->assertNotFound();
        }
    }

    public function test_recorrencias_mostra_quem_assinou_e_quem_convidar(): void
    {
        $this->student->update(['phone' => '45999990000']);
        $tela = fn () => $this->actingAs($this->personal)->get(route('personal.apexpay.recurring'))->assertOk();

        $tela()->assertSee('Ative sua conta para começar')->assertSee('Ana Paula')->assertDontSee('>Convidar<', false);

        $this->account();
        $tela()->assertDontSee('Ative sua conta')->assertSee('>Convidar<', false)->assertSee('https://wa.me/5545999990000?text=Oi', false)
            ->assertSee(rawurlencode(route('student.financial')), false);

        $c = $this->charge();
        $tela()->assertSee('final 4242')->assertSee('próxima em 20/12/2026')->assertSee('Ativa')->assertDontSee('>Convidar<', false);
        $c->update(['status' => 'past_due']);
        $tela()->assertSee('Cartão recusado')->assertDontSee('próxima em');

        Http::fake(['*/v3/subscriptions/*' => Http::response(['deleted' => true])]);
        $this->plan->update(['price' => 250]);
        $tela()->assertSee('precisa assinar de novo')->assertSee('Canceladas nos últimos 90 dias')->assertSee('>Convidar<', false);

        // Outro personal não vê nada disso
        $outro = User::factory()->create(['role' => 'personal', 'name' => 'Outro', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $outro->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->actingAs($outro)->get(route('personal.apexpay.recurring'))->assertOk()->assertDontSee('Ana Paula');
    }

    public function test_plano_por_dias_fica_fora_do_convite(): void
    {
        $this->account();
        $this->plan->financialPlan->update(['price' => 2]);
        $this->actingAs($this->personal)->get(route('personal.apexpay.recurring'))->assertOk()->assertSee('1 aluno não aparece')->assertDontSee('>Convidar<', false);
    }

    // ── Treino, avisos e conciliação ──

    public function test_cartao_automatico_nao_trava_nem_cobra_de_novo_mas_so_por_5_dias(): void
    {
        $c = $this->charge();
        Carbon::setTestNow('2026-12-20 09:00:00');
        $this->assertCount(0, BillingDigest::items($this->personal));
        Carbon::setTestNow('2026-12-23 09:00:00');
        $this->assertNull(StudentAccess::for($this->student));
        StudentPlan::applyOverdueRules();
        $this->assertSame('active', $this->plan->fresh()->status);

        $c->update(['status' => 'past_due']);
        $this->assertTrue($this->plan->fresh()->locksTraining());
        $c->update(['status' => 'active']);
        Carbon::setTestNow('2026-12-26 09:00:00');
        $this->assertTrue($this->plan->fresh()->locksTraining());
    }

    public function test_baixa_na_mao_e_bloqueada_com_cartao_em_dia(): void
    {
        $this->charge();
        $this->actingAs($this->personal)->patch(route('personal.financial.payments.mark-paid', Payment::first()->id), ['payment_method' => 'pix'])->assertSessionHas('error');
        $this->assertSame('pending', Payment::first()->status);
    }

    public function test_conciliacao_aprova_a_conta_e_traz_pagamento_perdido(): void
    {
        $this->account('pending');
        $this->charge();
        Http::fake(['*/v3/myAccount/status*' => Http::response(['general' => 'APPROVED']), '*/v3/payments*' => Http::response(['data' => [$this->asaasPayment()]]),
            '*/v3/anticipations*' => Http::response(['data' => [['id' => 'ant_1', 'payment' => 'pay_1', 'status' => 'CREDITED', 'fee' => 2.0]]])]);
        $this->artisan('apexpay:sync')->assertSuccessful();
        $this->artisan('apexpay:sync')->assertSuccessful();
        $this->assertSame('approved', $this->account->fresh()->status);
        $this->assertSame(1, Payment::where('status', 'paid')->count());
        $this->assertEquals(190.02, Payment::where('status', 'paid')->sole()->net_amount);

        config(['apexpay.driver' => 'fake']);
        $this->artisan('apexpay:sync')->assertSuccessful();
    }
}
