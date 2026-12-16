<?php

namespace Tests\Feature;

use App\Models\ProfessionalSubscription;
use App\Models\SubscriptionTransaction;
use App\Models\User;
use App\Support\ApexPlans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Assinatura do Apex paga no Asaas: a conferência diária cobre o aviso que não chegou. */
class AsaasSubscriptionSyncTest extends TestCase
{
    use RefreshDatabase;

    private array $hook = ['id' => 'wh_1', 'url' => 'https://apex.test/webhooks/asaas', 'enabled' => true, 'interrupted' => false];

    private array $payments = [];

    private ?string $checkout = null;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.asaas.api_key' => 'k', 'services.asaas.webhook_token' => 'tok-teste']);
        Carbon::setTestNow('2026-12-16 12:00');
        Http::preventStrayRequests();
        Http::fake(function ($r) {
            $path = parse_url($r->url(), PHP_URL_PATH);
            if (str_contains($path, '/webhooks')) {
                if ($r->method() === 'PUT') {
                    $this->hook = array_merge($this->hook, $r->data());
                }

                return Http::response($r->method() === 'PUT' ? $this->hook : ['data' => [['id' => 'outro', 'url' => 'https://apex.test/webhooks/apex-pay/x', 'interrupted' => true], $this->hook]]);
            }
            if (str_contains($path, '/subscriptions')) {
                return Http::response(['data' => [['id' => 'sub_1', 'dateCreated' => '2026-12-16', 'nextDueDate' => '2026-12-23', 'customer' => 'cus_1', 'checkoutSession' => $this->checkout], ['id' => 'sub_academia', 'dateCreated' => '2026-12-20', 'nextDueDate' => '2026-12-20']]]);
            }

            return Http::response(['data' => collect($this->payments)->when($r->data()['status'] ?? null, fn ($c, $s) => $c->where('status', $s))->values()]);
        });
    }

    private function sub(array $attrs = []): ProfessionalSubscription
    {
        $u = User::factory()->create(['role' => 'personal', 'is_active' => false]);

        return ProfessionalSubscription::create($attrs + ['user_id' => $u->id, 'plan_id' => ApexPlans::MONTHLY, 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'suspended', 'asaas_subscription_id' => 'sub_1', 'asaas_customer_id' => 'cus_1', 'expires_at' => '2026-12-10']);
    }

    private function pay(string $id, string $due, string $status = 'RECEIVED'): array
    {
        return ['id' => $id, 'subscription' => 'sub_1', 'customer' => 'cus_1', 'value' => 97, 'billingType' => 'CREDIT_CARD', 'dueDate' => $due, 'confirmedDate' => $status === 'RECEIVED' ? $due : null, 'status' => $status];
    }

    public function test_pagamento_sem_aviso_libera_o_acesso_uma_vez_so_e_sem_mandar_nada(): void
    {
        Mail::fake();
        Notification::fake();
        $s = $this->sub();
        $this->payments = [$this->pay('p2', '2026-12-10'), $this->pay('p1', '2026-11-10'), $this->pay('p3', '2027-01-10', 'PENDING')];
        $this->artisan('subscription:sync-asaas')->assertSuccessful();
        $s->refresh();
        $this->assertSame(['active', '2027-01-10', true], [$s->status, $s->expires_at->toDateString(), (bool) $s->user->is_active]);
        $this->assertSame(2, SubscriptionTransaction::where('status', 'approved')->count());

        // Já registrado: não mexe mais, nem se o admin suspender depois
        $s->update(['status' => 'suspended']);
        $this->artisan('subscription:sync-asaas')->assertSuccessful();
        $this->assertSame('suspended', $s->fresh()->status);
        $this->assertSame(2, SubscriptionTransaction::count());
        Mail::assertNothingOutgoing();
        Notification::assertNothingSent();
    }

    public function test_pagamento_antigo_so_entra_no_historico(): void
    {
        $s = $this->sub(['expires_at' => '2026-07-26']);
        $this->payments = [$this->pay('p1', '2026-07-26'), $this->pay('p2', '2026-08-26'), $this->pay('p3', '2026-09-26', 'OVERDUE')];
        $this->artisan('subscription:sync-asaas')->assertSuccessful();
        $this->assertSame('suspended', $s->fresh()->status);
        $this->assertFalse((bool) $s->user->fresh()->is_active);
        $this->assertSame(2, SubscriptionTransaction::where('status', 'approved')->count());
    }

    public function test_compra_nova_no_cartao_com_teste_gratis_entra_mesmo_sem_aviso(): void
    {
        $s = $this->sub(['status' => 'pending', 'asaas_subscription_id' => null, 'trial_ends_at' => '2026-12-23', 'expires_at' => '2026-12-23']);
        SubscriptionTransaction::create(['subscription_id' => $s->id, 'user_id' => $s->user_id, 'plan_id' => $s->plan_id, 'amount' => 97, 'payment_method' => 'credit_card', 'status' => 'pending', 'asaas_checkout_id' => 'chk', 'mp_external_reference' => 'r1']);
        $this->artisan('subscription:sync-asaas')->assertSuccessful();
        $this->assertSame('pending', $s->fresh()->status); // não concluiu a compra
        $this->checkout = 'chk';
        $this->payments = [$this->pay('p1', '2026-12-23', 'PENDING')];
        $this->artisan('subscription:sync-asaas')->assertSuccessful();
        $s->refresh();
        $this->assertSame(['active', 'sub_1', '2026-12-23', true], [$s->status, $s->asaas_subscription_id, $s->expires_at->toDateString(), (bool) $s->user->is_active]);
    }

    public function test_religa_o_aviso_que_o_asaas_parou_mas_respeita_o_desligado_a_mao(): void
    {
        $this->hook['enabled'] = false;
        $this->artisan('subscription:sync-asaas')->assertSuccessful();
        $this->assertFalse($this->hook['enabled']);
        $this->hook['interrupted'] = true;
        $this->artisan('subscription:sync-asaas')->assertSuccessful();
        $this->assertSame([true, false, 'tok-teste'], [$this->hook['enabled'], $this->hook['interrupted'], $this->hook['authToken']]);
        Http::assertNotSent(fn ($r) => $r->method() === 'PUT' && ! str_ends_with($r->url(), '/webhooks/wh_1'));
    }

    public function test_apagar_personal_cancela_a_assinatura_no_asaas_antes(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        [$falha, $ok, $ja, $sem] = [$this->sub(['asaas_subscription_id' => 'sub_falha']), $this->sub(['asaas_subscription_id' => 'sub_ok']), $this->sub(['asaas_subscription_id' => 'sub_ja']), $this->sub(['asaas_subscription_id' => null])];
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::preventStrayRequests();
        Http::fake(fn ($r) => match (true) {
            $r->method() === 'DELETE' && str_ends_with($r->url(), 'sub_ok') => Http::response(['deleted' => true]),
            $r->method() === 'DELETE' => Http::response(['errors' => []], 400),
            default => Http::response(['deleted' => str_ends_with($r->url(), 'sub_ja')]),
        });
        $apagar = fn ($s) => $this->actingAs($admin)->delete(route('admin.personals.delete', $s->user_id))->assertRedirect();

        $apagar($falha)->assertSessionHas('error');
        $this->assertNotNull(User::find($falha->user_id));
        foreach ([$ok, $ja, $sem] as $s) {
            $apagar($s)->assertSessionHas('success');
            $this->assertNull(User::find($s->user_id));
        }
        Http::assertSentCount(5); // falha e já cancelada consultam depois; quem não tem assinatura não chama o Asaas
    }

    public function test_suspender_ou_cancelar_so_vale_com_a_cobranca_parada_no_asaas(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $ativa = ['status' => 'active', 'expires_at' => '2027-01-10'];
        [$suspende, $cancela, $semNumero] = [$this->sub($ativa), $this->sub($ativa + ['asaas_subscription_id' => 'sub_2']), $this->sub($ativa + ['asaas_subscription_id' => null, 'asaas_customer_id' => 'cus_3'])];
        User::whereIn('id', [$cancela->user_id, $semNumero->user_id, $suspende->user_id])->update(['is_active' => true]);
        SubscriptionTransaction::create(['subscription_id' => $semNumero->id, 'user_id' => $semNumero->user_id, 'plan_id' => $semNumero->plan_id, 'amount' => 97, 'payment_method' => 'credit_card', 'status' => 'approved', 'asaas_checkout_id' => 'chk3', 'mp_external_reference' => 'r3']);
        $online = false;
        $canceladas = [];
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::preventStrayRequests();
        Http::fake(function ($r) use (&$online, &$canceladas) {
            if ($r->method() === 'DELETE' && $online) {
                $canceladas[] = basename($r->url());
            }

            return match (true) {
                ! $online => Http::response(['errors' => []], 500),
                $r->method() === 'DELETE' => Http::response(['deleted' => true]),
                default => Http::response(['data' => [['id' => 'sub_3', 'checkoutSession' => 'chk3'], ['id' => 'sub_academia', 'checkoutSession' => 'outro']]]),
            };
        });
        $suspender = fn () => $this->actingAs($admin)->patch(route('admin.users.subscription.suspend', $suspende->user_id))->assertRedirect();
        $cancelar = fn ($s) => $this->actingAs(User::find($s->user_id))->post(route('subscription.cancel'))->assertRedirect();

        // Asaas fora do ar: nada muda e a tela avisa
        $suspender()->assertSessionHas('error');
        $this->get(route('admin.personals.index'))->assertOk()->assertSee('A assinatura não foi suspensa');
        $cancelar($cancela)->assertSessionHas('error');
        $cancelar($semNumero)->assertSessionHas('error');
        foreach ([$suspende, $cancela, $semNumero] as $s) {
            $this->assertSame(['active', $s->asaas_subscription_id], [$s->fresh()->status, $s->fresh()->asaas_subscription_id]);
        }

        $online = true;
        $suspender()->assertSessionHas('success');
        $cancelar($cancela)->assertSessionHas('info');
        $cancelar($semNumero)->assertSessionHas('info');
        $this->assertSame(['sub_1', 'sub_2', 'sub_3'], $canceladas); // a da academia continua
        $this->assertSame(['suspended', false], [$suspende->fresh()->status, (bool) $suspende->user->fresh()->is_active]);
        $this->assertSame('cancelled', $cancela->fresh()->status);
        $this->assertTrue($cancela->fresh()->canAccessPlatform()); // usa até o fim do que pagou
    }

    public function test_cobranca_nao_encurta_acesso_cortesia(): void
    {
        $s = $this->sub(['status' => 'active', 'expires_at' => '2027-02-16 23:59:59']);
        $this->payments = [$this->pay('p9', '2027-01-26', 'PENDING')];
        $this->postJson('/webhooks/asaas', ['event' => 'PAYMENT_CONFIRMED', 'payment' => $this->pay('p8', '2026-12-26')], ['asaas-access-token' => 'tok-teste'])->assertOk();
        $this->assertSame('2027-02-16', $s->fresh()->expires_at->toDateString());
        $this->postJson('/webhooks/asaas', ['event' => 'PAYMENT_OVERDUE', 'payment' => $this->pay('p9', '2027-01-26', 'OVERDUE')], ['asaas-access-token' => 'tok-teste'])->assertOk();
        $this->assertSame('active', $s->fresh()->status);
    }
}
