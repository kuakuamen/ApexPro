<?php

namespace Tests\Feature;

use App\Models\SubscriptionTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Dashboard do admin: faturamento da empresa e gráfico de crescimento. */
class AdminDashboardGrowthTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email, ?string $createdAt = null): User
    {
        $u = User::factory()->create(['role' => $role, 'email' => $email, 'is_active' => true]);
        if ($createdAt) {
            $u->forceFill(['created_at' => $createdAt])->save();
        }

        return $u;
    }

    private function paid(User $u, float $amount, string $when, string $status = 'approved', ?string $refunded = null): void
    {
        SubscriptionTransaction::create([
            'user_id' => $u->id, 'plan_id' => 'plan_mensal', 'amount' => $amount, 'payment_method' => 'pix',
            'status' => $status, 'paid_at' => $when, 'refunded_at' => $refunded, 'mp_external_reference' => uniqid('t'),
        ]);
    }

    public function test_mostra_faturamento_e_grafico_com_duas_linhas(): void
    {
        Carbon::setTestNow('2026-12-17 12:00:00');
        config(['admin_panel.revenue_since' => '2026-10-01']);
        $admin = $this->user('admin', 'admin@apex.test');
        $a = $this->user('personal', 'a@apex.test', '2026-10-05');
        $b = $this->user('personal', 'b@apex.test', '2026-12-02');
        $this->paid($a, 97, '2026-11-10');
        $this->paid($a, 97, '2026-12-10');
        $this->paid($b, 87.30, '2026-12-03');
        $this->paid($b, 50, '2026-12-04', 'cancelled');
        $this->paid($a, 40, '2026-12-05', 'approved', '2026-12-06');

        $res = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Faturamento do mês')->assertSee('R$ 184,30')
            ->assertSee('Faturamento total')->assertSee('R$ 281,30')
            ->assertSee('Crescimento do Apex')->assertSee('adGrowth');

        $g = $res->viewData('growth');
        $this->assertSame(['out/26', 'nov/26', 'dez/26'], $g['labels']);
        $this->assertEquals([0, 97, 184.3], $g['revenue']);
        $this->assertSame([1, 1, 2], $g['personals']);
        $this->assertSame(90, $g['month_change']);
        $this->assertSame(1, $g['new_personals']);
    }

    public function test_pagamentos_antes_do_corte_ficam_fora_mas_continuam_no_banco(): void
    {
        Carbon::setTestNow('2026-12-20 12:00:00');
        $admin = $this->user('admin', 'admin@apex.test');
        $a = $this->user('personal', 'a@apex.test', '2026-05-05');
        $this->paid($a, 2.5, '2026-11-10');
        $this->paid($a, 2.5, '2026-12-10');

        $g = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Assinaturas pagas desde 17/12/2026')->viewData('growth');
        $this->assertEquals(0, $g['total_revenue']);
        $this->assertEquals(0, $g['month_revenue']);
        $this->assertDatabaseCount('subscription_transactions', 2);

        $this->paid($a, 97, '2026-12-18');
        $g = $this->actingAs($admin)->get(route('admin.dashboard'))->viewData('growth');
        $this->assertEquals(97, $g['month_revenue']);
    }

    public function test_personal_nao_abre_o_dashboard_do_admin(): void
    {
        $p = $this->user('personal', 'p@apex.test');
        $this->actingAs($p)->get(route('admin.dashboard'))->assertForbidden();
    }
}
