<?php

namespace Tests\Feature;

use App\Models\PlanConfig;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\SubscriptionTransaction;
use App\Models\User;
use App\Services\AiQuotaService;
use App\Services\AsaasService;
use App\Support\ApexPlans;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Plano único (mensal/anual), alunos ilimitados, limite de IA e botão do WhatsApp.
 */
class SinglePlanAndAiQuotaTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-token-0123456789abcdef0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config([
            'services.assistant.token' => self::TOKEN,
            'services.ai_quota.daily' => 20,
            'services.ai_quota.weekly' => 80,
            'services.asaas.webhook_token' => null,
        ]);
    }

    private function personal(array $attrs = [], string $planId = ApexPlans::MONTHLY): User
    {
        $p = User::factory()->create(array_merge([
            'role' => 'personal',
            'phone' => '(45) 99999-8888',
            'is_active' => true,
            'max_students' => ApexPlans::UNLIMITED,
        ], $attrs));

        ProfessionalSubscription::create([
            'user_id' => $p->id,
            'plan_id' => $planId,
            'plan_name' => 'Mensal',
            'max_students' => ApexPlans::UNLIMITED,
            'price' => 97,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addMonth(),
        ]);

        return $p;
    }

    private function useAi(User $u, int $times, ?Carbon $at = null): void
    {
        for ($i = 0; $i < $times; $i++) {
            DB::table('ai_usages')->insert([
                'user_id' => $u->id, 'kind' => 'treino', 'channel' => 'painel',
                // igual ao AiQuotaService::record(): horário no fuso do app
                'created_at' => ($at ?? now())->copy()->setTimezone(config('app.timezone'))->toDateTimeString(),
            ]);
        }
    }

    private function api(): self
    {
        return $this->withHeaders([
            'Authorization' => 'Bearer ' . self::TOKEN,
            'X-Whatsapp-From' => '5545999998888',
            'Accept' => 'application/json',
        ]);
    }

    // ---------- plano único ----------

    public function test_only_monthly_and_yearly_plans_are_active(): void
    {
        $active = PlanConfig::where('is_active', true)->orderBy('price')->get();

        $this->assertSame([ApexPlans::MONTHLY, ApexPlans::YEARLY], $active->pluck('plan_id')->all());
        $this->assertEquals(97.0, (float) $active[0]->price);
        $this->assertEquals(970.0, (float) $active[1]->price);
        $this->assertSame(0, (int) $active[0]->max_students);
    }

    public function test_sales_page_shows_both_prices_and_unlimited_students(): void
    {
        $this->get(route('plans.index'))
            ->assertOk()
            ->assertSee('97,00')
            ->assertSee('970,00')
            ->assertSee('/ano')
            ->assertSee('alunos ilimitados')
            ->assertDontSee('Starter');
    }

    public function test_checkout_shows_yearly_price_and_whatsapp_phone_hint(): void
    {
        $this->get(route('plans.checkout', ApexPlans::YEARLY) . '?method=credit_card')
            ->assertOk()
            ->assertSee('970,00/ano')
            ->assertSee('Alunos ilimitados')
            ->assertSee('Celular com WhatsApp')
            ->assertSee('assessor Apex te reconhece');
    }

    public function test_approved_payment_page_shows_whatsapp_button(): void
    {
        config(['services.assistant.whatsapp_number' => '5545988887777']);
        $p = $this->personal();
        SubscriptionTransaction::create([
            'subscription_id' => $p->professionalSubscription->id, 'user_id' => $p->id, 'plan_id' => ApexPlans::MONTHLY,
            'amount' => 97, 'payment_method' => 'pix', 'status' => 'approved', 'mp_external_reference' => 'ref-ok',
        ]);

        $this->mock(AsaasService::class);

        $this->actingAs($p)->get(route('subscription.payment-result', ['ref' => 'ref-ok']))
            ->assertRedirect(route('personal.dashboard'))
            ->assertSessionHas('apex_welcome', true);

        $this->actingAs($p)->withSession(['apex_welcome' => true])->get(route('personal.dashboard'))
            ->assertOk()
            ->assertSee('Seu assessor Apex já está esperando')
            ->assertSee('https://wa.me/5545988887777?text=oi', false);
    }

    public function test_yearly_plan_bills_yearly_and_monthly_bills_monthly(): void
    {
        $this->assertSame('YEARLY', ApexPlans::cycle(ApexPlans::YEARLY));
        $this->assertSame('MONTHLY', ApexPlans::cycle(ApexPlans::MONTHLY));
        $this->assertSame(365, ApexPlans::periodDays(ApexPlans::YEARLY));
        $this->assertSame(30, ApexPlans::periodDays(ApexPlans::MONTHLY));
        // planos antigos continuam mensais
        $this->assertSame(30, ApexPlans::periodDays('plan_starter'));
    }

    public function test_card_checkout_for_yearly_plan_sends_yearly_cycle_to_asaas(): void
    {
        $captured = null;
        $this->mock(AsaasService::class, function ($m) use (&$captured) {
            $m->shouldReceive('createOrFindCustomer')->andReturn(['id' => 'cus_test']);
            $m->shouldReceive('createCheckout')->andReturnUsing(function ($payload) use (&$captured) {
                $captured = $payload;
                return ['id' => 'chk_test'];
            });
            $m->shouldReceive('getCheckoutUrl')->andReturn('https://asaas.test/checkout/chk_test');
        });

        $this->post(route('plans.process', ApexPlans::YEARLY), [
            'name' => 'Carla Teste',
            'email' => 'carla@example.com',
            'cpf' => '529.982.247-25',
            'birth_date' => '1990-01-01',
            'gender' => 'F',
            'phone' => '(45) 99999-7777',
            'address_cep' => '85810-000',
            'address_state' => 'PR',
            'address_city' => 'Cascavel',
            'address_street' => 'Rua A',
            'address_neighborhood' => 'Centro',
            'address_number' => '100',
            'profession' => 'Personal',
            'cref' => '000000-G/PR',
            'password' => 'SenhaForte123!',
            'password_confirmation' => 'SenhaForte123!',
            'payment_method' => 'credit_card',
            'accepted_terms' => '1',
        ])->assertRedirect('https://asaas.test/checkout/chk_test');

        $this->assertSame('YEARLY', $captured['subscription']['cycle']);
        $this->assertEquals(970.0, $captured['items'][0]['value']);
        $this->assertStringContainsString('anual', $captured['items'][0]['description']);
        $this->assertSame(0, (int) User::where('email', 'carla@example.com')->value('max_students'));
    }

    public function test_pix_payment_of_yearly_plan_grants_one_year(): void
    {
        $p = $this->personal([], ApexPlans::YEARLY);
        $sub = $p->professionalSubscription;
        $sub->update(['status' => 'pending', 'asaas_customer_id' => 'cus_1', 'expires_at' => null]);
        SubscriptionTransaction::create([
            'subscription_id' => $sub->id, 'user_id' => $p->id, 'plan_id' => ApexPlans::YEARLY,
            'amount' => 970, 'payment_method' => 'pix', 'status' => 'pending', 'mp_external_reference' => 'ref-1',
        ]);

        $this->postJson('/webhooks/asaas', [
            'event' => 'PAYMENT_CONFIRMED',
            'payment' => ['id' => 'pay_1', 'customer' => 'cus_1', 'billingType' => 'PIX', 'value' => 970],
        ])->assertOk();

        $days = now()->diffInDays($sub->fresh()->expires_at);
        $this->assertGreaterThanOrEqual(364, $days);
        $this->assertLessThanOrEqual(366, $days);
    }

    public function test_pix_payment_of_monthly_plan_grants_thirty_days(): void
    {
        $p = $this->personal();
        $sub = $p->professionalSubscription;
        $sub->update(['status' => 'pending', 'asaas_customer_id' => 'cus_2', 'expires_at' => null]);
        SubscriptionTransaction::create([
            'subscription_id' => $sub->id, 'user_id' => $p->id, 'plan_id' => ApexPlans::MONTHLY,
            'amount' => 97, 'payment_method' => 'pix', 'status' => 'pending', 'mp_external_reference' => 'ref-2',
        ]);

        $this->postJson('/webhooks/asaas', [
            'event' => 'PAYMENT_CONFIRMED',
            'payment' => ['id' => 'pay_2', 'customer' => 'cus_2', 'billingType' => 'PIX', 'value' => 97],
        ])->assertOk();

        $days = now()->diffInDays($sub->fresh()->expires_at);
        $this->assertGreaterThanOrEqual(29, $days);
        $this->assertLessThanOrEqual(31, $days);
    }

    // ---------- alunos ilimitados ----------

    public function test_unlimited_plan_registers_students_beyond_old_limits(): void
    {
        $p = $this->personal();
        for ($i = 0; $i < 3; $i++) {
            $s = User::factory()->create(['role' => 'aluno']);
            ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);
        }

        $this->api()->postJson('/api/assistant/students', [
            'name' => 'Aluno Quatro',
            'email' => 'quatro@example.com',
            'cpf' => '529.982.247-25',
            'birth_date' => '1995-04-10',
            'gender' => 'masculino',
            'phone' => '(45) 98888-7777',
            'address_cep' => '85810000',
            'address_street' => 'Rua A',
            'address_number' => '100',
            'address_neighborhood' => 'Centro',
            'address_city' => 'Cascavel',
            'address_state' => 'PR',
        ])->assertStatus(201);

        $this->api()->getJson('/api/assistant/me')
            ->assertOk()
            ->assertJsonPath('personal.unlimited_students', true)
            ->assertJsonPath('ai.remaining', 20);
    }

    // ---------- limite de IA ----------

    public function test_ai_is_blocked_after_daily_limit_on_whatsapp(): void
    {
        $p = $this->personal();
        $s = User::factory()->create(['role' => 'aluno']);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);
        $this->useAi($p, 20);

        $this->api()->postJson("/api/assistant/students/{$s->id}/workouts/ai", ['days_per_week' => 3])
            ->assertStatus(429)
            ->assertJson(['ok' => false, 'error' => 'ai_limit'])
            ->assertJsonPath('ai.blocked_by', 'day');
    }

    public function test_ai_is_blocked_after_weekly_limit_even_with_daily_left(): void
    {
        $p = $this->personal();
        $s = User::factory()->create(['role' => 'aluno']);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);

        Carbon::setTestNow(Carbon::parse('2026-12-04 15:00', 'America/Sao_Paulo')); // sexta
        $this->useAi($p, 80, Carbon::parse('2026-12-01 10:00', 'America/Sao_Paulo')); // terça

        $status = app(AiQuotaService::class)->status($p);
        $this->assertSame(20, $status['remaining_today']);
        $this->assertSame(0, $status['remaining']);
        $this->assertSame('week', $status['blocked_by']);

        $this->api()->postJson("/api/assistant/students/{$s->id}/workouts/ai", ['days_per_week' => 3])
            ->assertStatus(429)->assertJsonPath('ai.blocked_by', 'week');

        // segunda-feira seguinte: renovou
        Carbon::setTestNow(Carbon::parse('2026-12-07 00:05', 'America/Sao_Paulo'));
        $this->assertSame(20, app(AiQuotaService::class)->status($p)['remaining']);
        Carbon::setTestNow();
    }

    public function test_daily_limit_renews_at_midnight_brasilia(): void
    {
        $p = $this->personal();
        Carbon::setTestNow(Carbon::parse('2026-12-04 23:50', 'America/Sao_Paulo'));
        $this->useAi($p, 20);
        $this->assertSame(0, app(AiQuotaService::class)->status($p)['remaining']);

        Carbon::setTestNow(Carbon::parse('2026-12-05 00:01', 'America/Sao_Paulo'));
        $this->assertSame(20, app(AiQuotaService::class)->status($p)['remaining']);
        Carbon::setTestNow();
    }

    public function test_uso_de_madrugada_conta_no_dia_certo(): void
    {
        $p = $this->personal();
        $quota = app(AiQuotaService::class);

        // ontem às 23:30 (Brasília) — não pode contar para hoje
        Carbon::setTestNow(Carbon::parse('2026-12-04 23:30', 'America/Sao_Paulo'));
        $quota->record($p, 'treino', 'painel');

        // hoje à 01:30 — conta para hoje (antes do conserto só contava a partir das 3h)
        Carbon::setTestNow(Carbon::parse('2026-12-05 01:30', 'America/Sao_Paulo'));
        $quota->record($p, 'treino', 'painel');

        Carbon::setTestNow(Carbon::parse('2026-12-05 02:00', 'America/Sao_Paulo'));
        $s = $quota->status($p);
        $this->assertSame(1, $s['used_today']);
        $this->assertSame(2, $s['used_this_week']);
        Carbon::setTestNow();
    }

    public function test_successful_ai_call_counts_and_failed_call_does_not(): void
    {
        Route::middleware(['web', 'auth', 'ai.quota:teste'])->post('/_teste/ia-ok', fn () => response()->json(['ok' => true]));
        Route::middleware(['web', 'auth', 'ai.quota:teste'])->post('/_teste/ia-erro', fn () => response()->json(['erro' => true], 422));

        $p = $this->personal();
        $this->actingAs($p)->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);

        $this->postJson('/_teste/ia-ok')->assertOk();
        $this->postJson('/_teste/ia-erro')->assertStatus(422);

        $this->assertSame(1, DB::table('ai_usages')->where('user_id', $p->id)->count());
        $this->assertSame('painel', DB::table('ai_usages')->where('user_id', $p->id)->value('channel'));
    }

    public function test_panel_diet_ai_returns_friendly_message_when_limit_is_over(): void
    {
        $p = $this->personal();
        $this->useAi($p, 20);

        $this->actingAs($p)
            ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->postJson(route('diets.generate-ai'), ['student_id' => 1])
            ->assertStatus(429)
            ->assertJsonFragment(['message' => app(AiQuotaService::class)->message(app(AiQuotaService::class)->status($p))]);
    }

    // ---------- botão do WhatsApp ----------

    public function test_dashboard_shows_whatsapp_button_and_ai_balance(): void
    {
        config(['services.assistant.whatsapp_number' => '5545988887777']);
        $p = $this->personal();
        \Illuminate\Support\Facades\DB::table('ai_usages')->insert([
            ['user_id' => $p->id, 'kind' => 'treino', 'channel' => 'painel', 'created_at' => now()],
            ['user_id' => $p->id, 'kind' => 'dieta', 'channel' => 'whatsapp', 'created_at' => now()],
        ]);

        $this->actingAs($p)->get(route('personal.dashboard'))
            ->assertOk()
            ->assertSee('https://wa.me/5545988887777?text=oi', false)
            ->assertSee('Chame seu assessor Apex no WhatsApp')
            ->assertSee('Meu assessor')
            ->assertSee(route('personal.assessor'), false)
            ->assertSee('IA hoje')
            ->assertSee('<strong>2</strong>/20', false)
            ->assertSee('<strong>2</strong>/80', false);
    }

    public function test_whatsapp_button_hidden_when_number_not_configured(): void
    {
        config(['services.assistant.whatsapp_number' => '']);
        $p = $this->personal();

        $this->actingAs($p)->get(route('personal.dashboard'))
            ->assertOk()
            ->assertDontSee('Chame seu assessor Apex no WhatsApp')
            ->assertDontSee('Meu assessor');
    }
    public function test_pagina_meu_assessor_mostra_o_que_ele_faz_e_o_botao(): void
    {
        config(['services.assistant.whatsapp_number' => '5545988887777']);
        $p = $this->personal();

        $this->actingAs($p)->get(route('personal.assessor'))
            ->assertOk()
            ->assertSee('Meu assessor')
            ->assertSee('O que ele faz')
            ->assertSee('Quem está devendo este mês?')
            ->assertSee('https://wa.me/5545988887777?text=oi', false)
            ->assertSee('Ele reconhece você pelo celular', false)
            ->assertSee('(45) 99999-8888');

        config(['services.assistant.whatsapp_number' => '']);
        $this->actingAs($p)->get(route('personal.assessor'))
            ->assertOk()
            ->assertSee('está sendo ativado')
            ->assertDontSee('Chame seu assessor Apex no WhatsApp');
    }
}
