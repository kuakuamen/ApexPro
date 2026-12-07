<?php

namespace Tests\Feature;

use App\Models\ProfessionalSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Assinatura saiu do rodapé do menu: fica no menu do perfil e no Meu perfil; bolinha vermelha quando precisa de atenção. */
class SidebarSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function personal(string $status, $expires): User
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create([
            'user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => $status, 'starts_at' => now()->subMonth(), 'expires_at' => $expires,
        ]);

        return $p;
    }

    public function test_no_red_dot_when_subscription_is_fine(): void
    {
        $p = $this->personal('active', now()->addMonths(6));

        $this->actingAs($p)->get(route('personal.profile'))
            ->assertOk()
            ->assertDontSee('class="apx-plan"', false)
            ->assertDontSee('class="apx-notif-dot"', false)
            ->assertSee('Minha assinatura')
            ->assertSee('class="apx-menu-sub"', false);
    }

    public function test_red_dot_when_expiring_soon(): void
    {
        $p = $this->personal('active', now()->addDays(3));

        $this->actingAs($p)->get(route('personal.profile'))
            ->assertOk()
            ->assertSee('class="apx-notif-dot"', false)
            ->assertSee('Assinatura vence em 3 dias');
    }
}
