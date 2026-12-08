<?php

namespace Tests\Feature;

use App\Models\ProfessionalSubscription;
use App\Models\SubscriptionTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tela "Plano e pagamentos": resumo do plano e histórico com nomes legíveis. */
class SubscriptionHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function personal(string $expires): User
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'subscription_expires_at' => $expires]);
        $s = ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subDay(), 'expires_at' => $expires, 'last_payment_method' => 'credit_card']);
        $t = new SubscriptionTransaction();
        $t->forceFill(['subscription_id' => $s->id, 'user_id' => $p->id, 'plan_id' => 'plan_elite', 'amount' => 2.5, 'payment_method' => 'credit_card',
            'status' => 'approved', 'mp_external_reference' => 'x-1'])->save();

        return $p;
    }

    public function test_mostra_plano_e_nome_legivel_dos_planos_antigos(): void
    {
        $this->withoutVite();
        $p = $this->personal(now()->addDays(20)->toDateTimeString());

        $this->actingAs($p)->get(route('subscription.history'))->assertOk()
            ->assertSee('Plano e pagamentos')->assertSee('Mensal')->assertSee('Elite (plano antigo)')
            ->assertSee('Renovar ou trocar de plano')->assertDontSee('plan_elite');
    }

    public function test_conta_vitalicia_nao_mostra_renovacao(): void
    {
        $this->withoutVite();
        $p = $this->personal('2037-12-31 23:59:59');

        $this->actingAs($p)->get(route('subscription.history'))->assertOk()
            ->assertSee('Acesso vitalício')->assertSee('Sem vencimento')->assertDontSee('Renovar');
    }
}
