<?php

namespace Tests\Feature;

use App\Http\Controllers\WebhookController;
use App\Models\ProfessionalSubscription;
use App\Models\SubscriptionTransaction;
use App\Models\User;
use App\Services\MercadoPagoService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Renovação pelo Mercado Pago que chega minutos antes do vencimento precisa somar o próximo ciclo. */
class MercadoPagoRenewalTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function approve(string $planId, string $nextBilling): ProfessionalSubscription
    {
        Carbon::setTestNow('2026-12-08 00:25:18');
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true]);
        $sub = ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => $planId, 'plan_name' => 'Plano', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => '2026-11-08 00:27:37', 'expires_at' => $nextBilling, 'next_billing_at' => $nextBilling]);
        $tx = SubscriptionTransaction::create(['subscription_id' => $sub->id, 'user_id' => $p->id, 'plan_id' => $planId,
            'amount' => 97, 'payment_method' => 'credit_card', 'status' => 'pending', 'mp_payment_id' => '123', 'mp_external_reference' => 'pay-123']);

        $m = new \ReflectionMethod(WebhookController::class, 'handleApproved');
        $m->setAccessible(true);
        $m->invoke(app(WebhookController::class), $tx, $this->createMock(MercadoPagoService::class));

        return $sub->fresh();
    }

    public function test_pagamento_minutos_antes_do_vencimento_soma_o_proximo_mes(): void
    {
        $sub = $this->approve('plan_mensal', '2026-12-08 00:27:37');

        $this->assertSame('active', $sub->status);
        $this->assertSame('2027-01-07 00:27:37', $sub->expires_at->format('Y-m-d H:i:s'));
        $this->assertTrue($sub->user->fresh()->is_active);
    }

    public function test_pagamento_adiantado_mantem_a_data_combinada(): void
    {
        // Pagou com 20 dias de antecedência: a data do próximo vencimento já é a correta.
        $sub = $this->approve('plan_mensal', '2026-12-28 00:00:00');
        $this->assertSame('2026-12-28 00:00:00', $sub->expires_at->format('Y-m-d H:i:s'));
    }

    public function test_plano_anual_soma_um_ano(): void
    {
        $sub = $this->approve('plan_anual', '2026-12-08 00:27:37');
        $this->assertSame('2027-12-08 00:27:37', $sub->expires_at->format('Y-m-d H:i:s'));
    }
}
