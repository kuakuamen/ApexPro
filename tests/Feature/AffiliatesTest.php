<?php

namespace Tests\Feature;

use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\AffiliateReferral;
use App\Models\ProfessionalSubscription;
use App\Models\SubscriptionTransaction;
use App\Models\User;
use App\Support\Affiliates;
use App\Support\ApexPlans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Programa de afiliados: cadastro, cupom (10% só na 1ª cobrança), comissão de 20% em toda mensalidade, estorno e isenção. */
class AffiliatesTest extends TestCase
{
    use RefreshDatabase;

    private array $checkouts = [];

    private array $puts = [];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-17 10:00');
        config([
            'services.asaas.api_key' => 'k',
            'services.asaas.webhook_token' => null,
            'services.asaas.trial_days' => 7,
            'affiliates.enabled_for_all' => false,
            'affiliates.beta_emails' => ['dono@apex.test'],
        ]);
        Http::preventStrayRequests();
        Http::fake(function ($r) {
            $path = parse_url($r->url(), PHP_URL_PATH);
            if (str_ends_with($path, '/customers')) {
                return Http::response(['data' => [[
                    'id' => 'cus_novo', 'address' => 'Rua A', 'addressNumber' => '10', 'postalCode' => '85800000',
                    'province' => 'Centro', 'city' => 'Cascavel', 'state' => 'PR',
                ]]]);
            }
            if (str_ends_with($path, '/checkouts') && $r->method() === 'POST') {
                $this->checkouts[] = $r->data();

                return Http::response(['id' => 'chk_' . count($this->checkouts)]);
            }
            if (preg_match('#/subscriptions/([^/]+)$#', $path, $m)) {
                if ($r->method() === 'PUT') {
                    $this->puts[] = ['id' => $m[1]] + $r->data();
                }

                return Http::response(['id' => $m[1], 'nextDueDate' => '2027-01-17']);
            }
            if (str_ends_with($path, '/subscriptions')) {
                return Http::response(['data' => [['id' => 'sub_1', 'customer' => 'cus_novo', 'dateCreated' => '2026-12-17', 'nextDueDate' => '2026-12-24']]]);
            }

            return Http::response(['data' => []]);
        });
    }

    private function personal(string $email, array $attrs = []): User
    {
        $u = User::factory()->create($attrs + ['role' => 'personal', 'email' => $email, 'is_active' => true, 'cpf' => $this->cpf()]);
        ProfessionalSubscription::create(['user_id' => $u->id, 'plan_id' => ApexPlans::MONTHLY, 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'expires_at' => now()->addDays(20)]);

        return $u;
    }

    private function affiliate(string $email = 'dono@apex.test', string $code = 'EDU10', array $attrs = []): Affiliate
    {
        $u = User::where('email', $email)->first() ?? $this->personal($email);

        return Affiliate::create($attrs + ['user_id' => $u->id, 'type' => 'afiliado', 'code' => $code,
            'commission_percent' => 20, 'discount_percent' => 10, 'status' => 'ativo', 'terms_accepted_at' => now()]);
    }

    private function cpf(): string
    {
        $n = array_map(fn () => random_int(0, 9), range(1, 9));
        for ($t = 9; $t < 11; $t++) {
            $s = 0;
            for ($i = 0; $i < $t; $i++) {
                $s += $n[$i] * (($t + 1) - $i);
            }
            $n[$t] = ((10 * $s) % 11) % 10;
        }

        return implode('', $n);
    }

    private function signup(array $extra = [], string $plan = ApexPlans::MONTHLY)
    {
        return $this->post(route('plans.process', $plan), $extra + [
            'name' => 'Novo Personal', 'email' => 'novo@apex.test', 'cpf' => $this->cpf(), 'birth_date' => '1990-01-01',
            'gender' => 'M', 'phone' => '45999990000', 'address_cep' => '85800-000', 'address_state' => 'PR',
            'address_city' => 'Cascavel', 'address_street' => 'Rua A', 'address_neighborhood' => 'Centro',
            'address_number' => '10', 'profession' => 'Personal', 'cref' => '123-G/PR',
            'password' => 'Senha-forte-123', 'password_confirmation' => 'Senha-forte-123',
            'payment_method' => 'pix', 'accepted_terms' => '1',
        ]);
    }

    private function webhook(string $event, array $payment)
    {
        return $this->postJson('/webhooks/asaas', ['event' => $event, 'payment' => $payment])->assertOk();
    }

    private function referred(Affiliate $a, string $email = 'cliente@apex.test'): User
    {
        $u = $this->personal($email);
        $u->professionalSubscription->update(['asaas_customer_id' => 'cus_' . $u->id, 'asaas_subscription_id' => 'sub_' . $u->id]);
        AffiliateReferral::create(['affiliate_id' => $a->id, 'referred_user_id' => $u->id, 'source' => 'cupom', 'code' => $a->code,
            'discount_percent' => 10, 'full_price' => 97, 'first_charge_value' => 87.30, 'full_price_restored_at' => now()]);

        return $u;
    }

    private function pay(User $u, string $id, float $value = 97, string $date = '2026-12-17'): array
    {
        return ['id' => $id, 'customer' => 'cus_' . $u->id, 'subscription' => 'sub_' . $u->id, 'value' => $value,
            'billingType' => 'CREDIT_CARD', 'confirmedDate' => $date, 'dueDate' => $date];
    }

    public function test_personal_do_piloto_entra_no_programa_com_codigo_unico(): void
    {
        $u = $this->personal('dono@apex.test');
        $this->actingAs($u)->get(route('affiliates.index'))->assertOk()->assertSee('Quero ser afiliado')
            ->assertSee('Ao clicar você concorda com os')->assertSee(route('affiliates.terms'), false)->assertSee('name="accept_terms"', false);

        // Termos completos dá para ler antes de aceitar
        $this->actingAs($u)->get(route('affiliates.terms'))->assertOk()
            ->assertSee('Termos do Programa de Afiliados')->assertSee('Versão 1.1')->assertSee('17/12/2026')->assertSee('retenha algum imposto no repasse')
            ->assertSee('Entrar no programa é grátis')->assertSee('30 dias')->assertSee('Parceiro');

        $this->actingAs($u)->post(route('affiliates.store'), ['code' => 'edu 10', 'accept_terms' => '1'])->assertRedirect(route('affiliates.index'));
        $a = $u->fresh()->affiliate;
        $this->assertSame(['EDU10', 'afiliado', 'ativo', '20.00', '10.00'], [$a->code, $a->type, $a->status, $a->commission_percent, $a->discount_percent]);
        $this->assertSame(['1.1', '2026-12-17 10:00'], [$a->terms_version, $a->terms_accepted_at->format('Y-m-d H:i')]);

        $this->actingAs($u->fresh())->get(route('affiliates.index'))->assertOk()
            ->assertSee('EDU10')->assertSee(route('plans.index', ['ref' => 'EDU10']), false)->assertSee('Ranking dos afiliados')
            ->assertSee('Termos e taxas')->assertSee('Você aceitou a versão 1.1 em 17/12/2026 às 10:00');
        $this->actingAs($u->fresh())->get(route('affiliates.terms'))->assertOk()->assertSee('Você aceitou a versão 1.1');

        // Código já usado por outro afiliado é recusado
        config(['affiliates.beta_emails' => ['dono@apex.test', 'outro@apex.test']]);
        $outro = $this->personal('outro@apex.test');
        $this->actingAs($outro)->post(route('affiliates.store'), ['code' => 'EDU10', 'accept_terms' => '1'])->assertSessionHasErrors('code');
        $this->actingAs($outro)->post(route('affiliates.store'), ['code' => 'OUTRO10'])->assertSessionHasErrors('accept_terms');
        $this->assertSame(1, Affiliate::count());
    }

    public function test_aba_e_cupom_so_no_piloto_ate_liberar_para_todos(): void
    {
        $fora = $this->personal('fora@apex.test');
        $this->actingAs($fora)->get(route('affiliates.index'))->assertNotFound();
        $this->assertFalse(Affiliates::enabledFor($fora));
        $this->assertTrue(Affiliates::enabledFor(User::factory()->create(['role' => 'admin'])));
        $this->assertTrue(Affiliates::enabledFor($this->personal('DONO@apex.test')));

        // Cupom de quem está fora do piloto não vale
        $this->affiliate('fora@apex.test', 'FORA10');
        $this->assertNull(Affiliates::findByCode('FORA10'));

        config(['affiliates.enabled_for_all' => true]);
        $this->actingAs($fora)->get(route('affiliates.index'))->assertOk();
        $this->assertNotNull(Affiliates::findByCode('fora10'));
    }

    public function test_cupom_da_10_por_cento_so_na_primeira_cobranca_pix(): void
    {
        $a = $this->affiliate();
        $this->signup(['coupon' => 'edu10'])->assertRedirect();

        $user = User::where('email', 'novo@apex.test')->first();
        $ref = AffiliateReferral::where('referred_user_id', $user->id)->first();
        $this->assertSame([$a->id, 'cupom', '87.30'], [$ref->affiliate_id, $ref->source, $ref->first_charge_value]);
        $this->assertEquals(87.30, $this->checkouts[0]['items'][0]['value']);
        $this->assertEquals(87.30, SubscriptionTransaction::where('user_id', $user->id)->value('amount'));

        // Pix pago: comissão de 20% sobre o valor efetivamente pago
        $user->professionalSubscription->update(['asaas_customer_id' => 'cus_pix']);
        $this->webhook('PAYMENT_RECEIVED', ['id' => 'pay_pix_1', 'customer' => 'cus_pix', 'value' => 87.30, 'billingType' => 'PIX', 'confirmedDate' => '2026-12-17']);
        $this->assertEquals(17.46, AffiliateCommission::where('asaas_payment_id', 'pay_pix_1')->value('amount'));

        // Próxima mensalidade (renovação no Pix, depois que o mês acabou): preço cheio, sem desconto
        $user->professionalSubscription->update(['status' => 'overdue', 'expires_at' => now()->subDay()]);
        $this->actingAs($user->fresh())->post(route('subscription.renew.process', ApexPlans::MONTHLY), ['payment_method' => 'pix'])->assertRedirect();
        $this->assertCount(2, $this->checkouts);
        $this->assertEquals(97.0, $this->checkouts[1]['items'][0]['value']);

        // E o cupom não vale mais para quem já pagou
        [, $erro] = Affiliates::checkCoupon('EDU10', $user->fresh());
        $this->assertStringContainsString('primeira vez', $erro);
    }

    public function test_cupom_no_cartao_volta_ao_preco_cheio_depois_da_primeira_cobranca(): void
    {
        $this->affiliate();
        $this->signup(['coupon' => 'EDU10', 'payment_method' => 'credit_card'], ApexPlans::YEARLY)->assertRedirect();

        $checkout = $this->checkouts[0];
        $this->assertEquals(873.00, $checkout['items'][0]['value']); // 970 - 10%
        $this->assertSame('YEARLY', $checkout['subscription']['cycle']);

        $tx = SubscriptionTransaction::latest('id')->first();
        $tx->update(['asaas_checkout_id' => 'chk_1']);
        $this->postJson('/webhooks/asaas', ['event' => 'CHECKOUT_PAID', 'checkout' => ['id' => 'chk_1', 'customer' => 'cus_novo']])->assertOk();

        // As próximas cobranças da assinatura saem cheias; a 1ª (já gerada) mantém o desconto
        $this->assertEquals([['id' => 'sub_1', 'value' => 970, 'updatePendingPayments' => false]], $this->puts);
        $this->assertNotNull(AffiliateReferral::first()->full_price_restored_at);

        // Mais avisos não mudam de novo
        $this->webhook('PAYMENT_CONFIRMED', ['id' => 'pay_c1', 'subscription' => 'sub_1', 'customer' => 'cus_novo', 'value' => 873, 'billingType' => 'CREDIT_CARD', 'confirmedDate' => '2026-12-24']);
        $this->assertCount(1, $this->puts);
        $this->assertEquals(174.60, AffiliateCommission::value('amount'));
    }

    public function test_cupom_invalido_ou_proprio_nao_passa(): void
    {
        $a = $this->affiliate();
        $this->signup(['coupon' => 'NAOEXISTE'])->assertSessionHasErrors('coupon');
        [, $erro] = Affiliates::checkCoupon('EDU10', null, 'outro@apex.test', $a->user->cpf);
        $this->assertSame('Você não pode usar o seu próprio cupom.', $erro);
        $this->assertSame(0, User::where('email', 'novo@apex.test')->count());

        // Logado, renovando com o próprio cupom
        $this->actingAs($a->user)->post(route('subscription.renew.process', ApexPlans::MONTHLY), ['payment_method' => 'pix', 'coupon' => 'EDU10'])
            ->assertSessionHasErrors('coupon');
        $this->assertSame([], $this->checkouts);
        $this->assertSame(0, AffiliateReferral::count());
    }

    public function test_link_de_indicacao_liga_a_venda_pelo_cookie(): void
    {
        $a = $this->affiliate();
        $this->get('/planos?ref=edu10')->assertOk()->assertCookie(Affiliates::COOKIE, 'EDU10');
        $this->get('/?ref=EDU10')->assertRedirect(route('plans.index'));

        $this->withCookie(Affiliates::COOKIE, 'EDU10')->get(route('plans.checkout', ApexPlans::MONTHLY))
            ->assertOk()->assertSee('name="coupon"', false)->assertSee('EDU10');

        // Sem digitar cupom: o link liga a venda ao afiliado e dá o desconto da 1ª cobrança
        $this->withCookie(Affiliates::COOKIE, 'EDU10');
        $this->signup()->assertRedirect();
        $ref = AffiliateReferral::first();
        $this->assertSame([$a->id, 'link'], [$ref->affiliate_id, $ref->source]);
        $this->assertEquals(87.30, $this->checkouts[0]['items'][0]['value']);
    }

    public function test_checkout_sem_link_no_piloto_nao_mostra_cupom(): void
    {
        $this->get(route('plans.checkout', ApexPlans::MONTHLY))->assertOk()->assertDontSee('name="coupon"', false);
        config(['affiliates.enabled_for_all' => true]);
        $this->get(route('plans.checkout', ApexPlans::MONTHLY))->assertOk()->assertSee('name="coupon"', false);
    }

    public function test_comissao_de_20_por_cento_em_todas_as_mensalidades_uma_vez_por_pagamento(): void
    {
        $a = $this->affiliate();
        $c = $this->referred($a);

        $this->webhook('PAYMENT_CONFIRMED', $this->pay($c, 'pay_1', 87.30));
        $this->webhook('PAYMENT_RECEIVED', $this->pay($c, 'pay_1', 87.30)); // mesmo pagamento, outro aviso
        $this->webhook('PAYMENT_CONFIRMED', $this->pay($c, 'pay_1', 87.30)); // reenvio
        $this->webhook('PAYMENT_CONFIRMED', $this->pay($c, 'pay_2', 97, '2027-01-17'));
        $this->webhook('PAYMENT_CONFIRMED', $this->pay($c, 'pay_3', 97, '2027-02-17'));

        $this->assertSame(3, AffiliateCommission::count());
        $this->assertEquals([17.46, 19.40, 19.40], AffiliateCommission::orderBy('id')->pluck('amount')->map(fn ($v) => (float) $v)->all());
        $c1 = AffiliateCommission::where('asaas_payment_id', 'pay_1')->first();
        $this->assertSame(['a_liberar', '2027-01-16'], [$c1->status, $c1->release_at->toDateString()]);
        $this->assertEquals(56.26, Affiliates::totals($a)['ganho']);

        // Cliente sem indicação não gera comissão
        $sem = $this->personal('sem@apex.test');
        $sem->professionalSubscription->update(['asaas_customer_id' => 'cus_sem', 'asaas_subscription_id' => 'sub_sem']);
        $this->webhook('PAYMENT_CONFIRMED', ['id' => 'pay_x', 'customer' => 'cus_sem', 'subscription' => 'sub_sem', 'value' => 97, 'billingType' => 'PIX']);
        $this->assertSame(3, AffiliateCommission::count());

        // Afiliado pausado não acumula novas comissões
        $a->update(['status' => 'pausado']);
        $this->webhook('PAYMENT_CONFIRMED', $this->pay($c, 'pay_4', 97, '2027-03-17'));
        $this->assertSame(3, AffiliateCommission::count());
    }

    public function test_estorno_e_cobranca_apagada_cancelam_a_comissao(): void
    {
        $a = $this->affiliate();
        $c = $this->referred($a);
        $this->webhook('PAYMENT_CONFIRMED', $this->pay($c, 'pay_1'));
        $this->webhook('PAYMENT_CONFIRMED', $this->pay($c, 'pay_2'));
        $this->webhook('PAYMENT_CONFIRMED', $this->pay($c, 'pay_3'));

        $this->webhook('PAYMENT_REFUNDED', $this->pay($c, 'pay_1'));
        $this->webhook('PAYMENT_DELETED', $this->pay($c, 'pay_2'));
        $this->assertSame(['cancelado', 'PAYMENT_REFUNDED'], [AffiliateCommission::where('asaas_payment_id', 'pay_1')->value('status'), AffiliateCommission::where('asaas_payment_id', 'pay_1')->value('cancel_reason')]);
        $this->assertSame('cancelado', AffiliateCommission::where('asaas_payment_id', 'pay_2')->value('status'));

        // Já repassada: continua no histórico como paga, com o aviso para o admin
        AffiliateCommission::where('asaas_payment_id', 'pay_3')->update(['status' => 'pago', 'paid_at' => now()]);
        $this->webhook('PAYMENT_CHARGEBACK', $this->pay($c, 'pay_3'));
        $p3 = AffiliateCommission::where('asaas_payment_id', 'pay_3')->first();
        $this->assertSame('pago', $p3->status);
        $this->assertStringContainsString('depois do repasse', $p3->cancel_reason);

        $this->assertEquals(19.40, Affiliates::totals($a)['ganho']);
    }

    public function test_comissao_fica_disponivel_depois_de_30_dias(): void
    {
        $a = $this->affiliate();
        $c = $this->referred($a);
        $this->webhook('PAYMENT_CONFIRMED', $this->pay($c, 'pay_1'));

        Carbon::setTestNow('2027-01-15 10:00');
        $this->artisan('affiliates:release')->assertSuccessful();
        $this->assertSame('a_liberar', AffiliateCommission::value('status'));

        Carbon::setTestNow('2027-01-16 10:00');
        $this->artisan('affiliates:release')->assertSuccessful();
        $this->assertSame('disponivel', AffiliateCommission::value('status'));
        $this->assertEquals(19.40, Affiliates::totals($a)['disponivel']);
    }

    public function test_parceiro_isento_usa_o_apex_sem_mensalidade(): void
    {
        $u = $this->personal('parceiro@apex.test', ['is_active' => false]);
        $u->professionalSubscription->update(['status' => 'suspended', 'expires_at' => now()->subDays(40)]);
        $a = $this->affiliate('parceiro@apex.test', 'PARC10');

        $this->actingAs($u)->get(route('personal.students.index'))->assertRedirect();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->patch(route('admin.affiliates.update', $a), [
            'type' => 'parceiro', 'commission_percent' => 20, 'discount_percent' => 10, 'status' => 'ativo', 'exempt_from_subscription' => '1',
        ])->assertRedirect();
        $this->assertTrue($a->fresh()->grantsExemption());
        $this->assertTrue((bool) $u->fresh()->is_active);

        $this->actingAs($u->fresh())->get(route('personal.students.index'))->assertOk();

        // Pausado, a isenção deixa de valer
        $a->update(['status' => 'pausado']);
        $this->actingAs($u->fresh())->get(route('personal.students.index'))->assertRedirect();
    }

    public function test_admin_troca_o_cupom_do_afiliado(): void
    {
        config(['affiliates.enabled_for_all' => true]);
        $a = $this->affiliate('jardel@apex.test', 'JARDEL10');
        $outro = $this->affiliate('outro@apex.test', 'OUTRO10');
        $admin = User::factory()->create(['role' => 'admin']);
        $base = ['type' => 'afiliado', 'commission_percent' => 20, 'discount_percent' => 10, 'status' => 'ativo'];

        $this->actingAs($admin)->patch(route('admin.affiliates.update', $a), $base + ['code' => 'gorilla 10'])->assertRedirect();
        $this->assertSame('GORILLA10', $a->fresh()->code);
        $this->assertSame($a->id, \App\Support\Affiliates::findByCode('gorilla10')?->id);
        $this->assertNull(\App\Support\Affiliates::findByCode('JARDEL10'));

        $this->actingAs($admin)->patch(route('admin.affiliates.update', $a), $base + ['code' => 'OUTRO10'])->assertSessionHasErrors('code');
        $this->assertSame('GORILLA10', $a->fresh()->code);
        $this->assertSame('OUTRO10', $outro->fresh()->code);
    }

    public function test_afiliado_troca_o_proprio_cupom(): void
    {
        config(['affiliates.enabled_for_all' => true]);
        $a = $this->affiliate('jardel@apex.test', 'JARDEL10');
        $this->affiliate('outro@apex.test', 'OUTRO10');
        $c = $this->referred($a);
        $u = $a->user;

        $this->actingAs($u)->get(route('affiliates.index'))->assertOk()->assertSee('Trocar cupom');

        $this->actingAs($u)->patch(route('affiliates.code.update'), ['code' => 'outro10'])->assertSessionHasErrors('code', null, 'code');
        $this->assertSame('JARDEL10', $a->fresh()->code);

        $this->actingAs($u)->patch(route('affiliates.code.update'), ['code' => 'Gorilla10'])->assertRedirect(route('affiliates.index'));
        $this->assertSame('GORILLA10', $a->fresh()->code);
        $this->assertNull(\App\Support\Affiliates::findByCode('JARDEL10'));
        $this->assertSame($a->id, AffiliateReferral::where('referred_user_id', $c->id)->value('affiliate_id'));
    }

    public function test_admin_lista_filtra_e_marca_como_pago_so_o_disponivel(): void
    {
        $a = $this->affiliate();
        $c = $this->referred($a);
        $this->webhook('PAYMENT_CONFIRMED', $this->pay($c, 'pay_1'));
        $this->webhook('PAYMENT_CONFIRMED', $this->pay($c, 'pay_2'));
        AffiliateCommission::where('asaas_payment_id', 'pay_1')->update(['status' => 'disponivel']);
        $ids = AffiliateCommission::pluck('id')->all();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.affiliates.index'))->assertOk()->assertSee('EDU10');
        $this->actingAs($admin)->get(route('admin.affiliates.commissions', ['status' => 'disponivel']))->assertOk()->assertSee('pay_1')->assertDontSee('pay_2');

        $this->actingAs($admin)->patch(route('admin.affiliates.commissions.pay'), ['ids' => $ids])->assertRedirect();
        $this->assertSame(['pago', 'a_liberar'], AffiliateCommission::orderBy('id')->pluck('status')->all());
        $this->assertSame($admin->id, AffiliateCommission::where('asaas_payment_id', 'pay_1')->value('paid_by'));

        // Personal não entra no painel do admin
        $this->actingAs($a->user)->get(route('admin.affiliates.index'))->assertForbidden();
    }

    public function test_repasse_gera_recibo_com_pdf_link_e_whatsapp(): void
    {
        config(['affiliates.enabled_for_all' => true]);
        $a = $this->affiliate();
        $a->user->update(['name' => 'Eduardo Luiz', 'phone' => '(45) 99999-1234', 'cpf' => '12345678909']);
        $c = $this->referred($a);
        $c->update(['name' => 'Cliente Indicado']);
        $this->webhook('PAYMENT_CONFIRMED', $this->pay($c, 'pay_1'));
        $this->webhook('PAYMENT_CONFIRMED', $this->pay($c, 'pay_2', 97, '2027-01-17'));
        $this->webhook('PAYMENT_CONFIRMED', $this->pay($c, 'pay_3', 97, '2027-02-17'));
        AffiliateCommission::whereIn('asaas_payment_id', ['pay_1', 'pay_2'])->update(['status' => 'disponivel']);

        $outro = $this->affiliate('outro@apex.test', 'OUTRO10');
        $c2 = $this->referred($outro, 'c2@apex.test');
        $this->webhook('PAYMENT_CONFIRMED', $this->pay($c2, 'pay_9'));
        AffiliateCommission::where('asaas_payment_id', 'pay_9')->update(['status' => 'disponivel']);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->patch(route('admin.affiliates.commissions.pay'), [
            'ids' => AffiliateCommission::pluck('id')->all(), 'reference' => 'E1234PIX',
        ])->assertRedirect(route('admin.affiliates.commissions'));

        // Um repasse por afiliado, só com o que estava disponível
        $this->assertSame(2, \App\Models\AffiliatePayout::count());
        $p = \App\Models\AffiliatePayout::where('affiliate_id', $a->id)->first();
        $this->assertEquals(38.80, (float) $p->total);
        $this->assertSame(2, $p->commissions()->count());
        $this->assertSame('a_liberar', AffiliateCommission::where('asaas_payment_id', 'pay_3')->value('status'));
        $this->assertMatchesRegularExpression('/^\d{4}-\d{4}$/', $p->number);
        $this->assertNotSame($p->number, \App\Models\AffiliatePayout::where('affiliate_id', $outro->id)->value('number'));

        // Admin vê o repasse com os botões
        $wa = $p->whatsappUrl();
        $this->assertStringStartsWith('https://wa.me/5545999991234?text=', $wa);
        $this->assertStringContainsString(rawurlencode('R$ 38,80'), $wa);
        $this->assertStringContainsString(rawurlencode($p->publicUrl()), $wa);
        $this->actingAs($admin)->get(route('admin.affiliates.commissions'))->assertOk()
            ->assertSee('Repasses e recibos')->assertSee('Nº ' . $p->number)->assertSee('Enviar no WhatsApp')->assertSee('Baixar recibo');

        // Página pública pelo token: sem login, com CPF mascarado
        auth()->logout();
        $this->get($p->publicUrl())->assertOk()->assertSee('Eduardo Luiz')->assertSee('R$ 38,80')->assertSee('E1234PIX')
            ->assertSee('Cliente Indicado')->assertSee('***.456.789-**')->assertDontSee('12345678909')->assertHeader('X-Robots-Tag');
        $this->get(route('affiliates.receipt.public.pdf', $p->token))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('affiliates.receipt.public', str_repeat('x', 48)))->assertNotFound();
        $this->get(route('affiliates.receipt.public', 'curto'))->assertNotFound();

        // PDF logado: admin e o dono sim; outro afiliado não
        $this->actingAs($admin)->get(route('admin.affiliates.payouts.pdf', $p))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($a->user->fresh())->get(route('affiliates.receipt', $p))->assertOk();
        $this->actingAs($outro->user->fresh())->get(route('affiliates.receipt', $p))->assertForbidden();

        // Painel do afiliado mostra os recibos dele
        $this->actingAs($a->user->fresh())->get(route('affiliates.index'))->assertOk()->assertSee('Seus recibos')->assertSee('Recibo nº ' . $p->number);
    }

    public function test_ranking_mostra_so_o_primeiro_nome_e_a_posicao_de_cada_um(): void
    {
        config(['affiliates.enabled_for_all' => true]);
        $um = $this->affiliate('um@apex.test', 'UM10');
        $um->user->update(['name' => 'ANA paula souza']);
        $dois = $this->affiliate('dois@apex.test', 'DOIS10');
        $dois->user->update(['name' => 'Bruno Lima']);
        $tres = $this->affiliate('tres@apex.test', 'TRES10');

        $c1 = $this->referred($um, 'c1@apex.test');
        $c2 = $this->referred($dois, 'c2@apex.test');
        $this->webhook('PAYMENT_CONFIRMED', $this->pay($c1, 'p1'));
        $this->webhook('PAYMENT_CONFIRMED', $this->pay($c2, 'p2'));
        $this->webhook('PAYMENT_CONFIRMED', $this->pay($c2, 'p3'));

        $r = Affiliates::ranking($um);
        $this->assertSame(['Bruno', 'Ana'], array_column($r['top'], 'name'));
        $this->assertSame(2, $r['me']['position']);
        $this->assertNull(Affiliates::ranking($tres)['me']);

        $this->actingAs($um->user)->get(route('affiliates.index'))->assertOk()
            ->assertSee('Bruno')->assertDontSee('Bruno Lima')->assertSee('Sua posição: 2º de 2');
    }

    public function test_card_de_novidade_dos_afiliados_so_para_quem_ve_a_aba(): void
    {
        $dono = $this->personal('dono@apex.test');
        $fora = $this->personal('fora@apex.test');
        $this->actingAs($dono)->get(route('personal.dashboard'))->assertOk()->assertSee('afiliados-2026-12')->assertSee('Quero ser afiliado');
        $this->actingAs($fora)->get(route('personal.dashboard'))->assertOk()->assertDontSee('afiliados-2026-12');
        config(['affiliates.enabled_for_all' => true]);
        $this->actingAs($fora->fresh())->get(route('personal.dashboard'))->assertOk()->assertSee('afiliados-2026-12');
    }

    public function test_aba_afiliados_no_menu_so_no_piloto(): void
    {
        $dono = $this->personal('dono@apex.test');
        $fora = $this->personal('fora@apex.test');
        $this->actingAs($dono)->get(route('personal.students.index'))->assertOk()->assertSee(route('affiliates.index'), false);
        $this->actingAs($fora)->get(route('personal.students.index'))->assertOk()->assertDontSee(route('affiliates.index'), false);
    }
}
