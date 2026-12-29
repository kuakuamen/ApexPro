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

    /** Nome fixo: sorteado, às vezes saía um "Carl..." e a busca por "carl" achava gente a mais. */
    private function user(string $role, string $email, ?string $createdAt = null): User
    {
        $u = User::factory()->create(['name' => 'Pessoa Teste', 'role' => $role, 'email' => $email, 'is_active' => true]);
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
        $this->sub($a, '2026-10-05', '2026-11-20', 'suspended');
        $this->sub($b, '2026-12-02', '2027-01-02', 'active');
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
        $this->assertSame([1, 0, 1], $g['active']);   // a venceu em 20/11; b ativo agora
        $this->assertSame([0, 1, 1], $g['inactive']);
        $this->assertSame(['active' => 1, 'inactive' => 1, 'total' => 2], $g['now']);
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

    private function sub(User $u, string $start, string $end, string $status): void
    {
        \App\Models\ProfessionalSubscription::create([
            'user_id' => $u->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0, 'price' => 97,
            'status' => $status, 'starts_at' => $start, 'expires_at' => $end,
        ]);
    }

    public function test_retrato_diario_vale_mais_que_a_reconstrucao(): void
    {
        Carbon::setTestNow('2026-11-15 23:50:00');
        $admin = $this->user('admin', 'admin@apex.test');
        $a = $this->user('personal', 'a@apex.test', '2026-10-05');
        $this->sub($a, '2026-10-05', '2027-01-05', 'active');
        $this->user('personal', 'b@apex.test', '2026-10-06');
        $this->artisan('admin:snapshot-personals')->assertSuccessful();
        $this->assertDatabaseHas('personal_snapshots', ['date' => '2026-11-15', 'active' => 1, 'inactive' => 1, 'total' => 2]);

        \Illuminate\Support\Facades\DB::table('personal_snapshots')->where('date', '2026-11-15')->update(['active' => 7, 'inactive' => 3]);
        Carbon::setTestNow('2026-12-17 12:00:00');
        $g = $this->actingAs($admin)->get(route('admin.dashboard'))->viewData('growth');
        $this->assertSame([1, 7, 1], $g['active']);    // out reconstruído, nov do retrato, dez de agora
        $this->assertSame([1, 3, 1], $g['inactive']);
    }

    public function test_aba_planos_mostra_so_mensal_e_anual(): void
    {
        $admin = $this->user('admin', 'admin@apex.test');
        foreach ([['plan_starter', 'Starter', false], ['plan_mensal', 'Mensal', true], ['plan_anual', 'Anual', true]] as [$id, $name, $on]) {
            \App\Models\PlanConfig::updateOrCreate(['plan_id' => $id], ['name' => $name, 'price' => 10, 'max_students' => 0, 'features' => ['x'], 'is_active' => $on]);
        }
        $this->actingAs($admin)->get(route('admin.plans.index'))->assertOk()
            ->assertSee('Mensal')->assertSee('Anual')->assertDontSee('Starter');
        $this->actingAs($admin)->patch(route('admin.plans.toggle', 'plan_starter'))->assertNotFound();
        $this->assertDatabaseHas('plan_configs', ['plan_id' => 'plan_starter', 'is_active' => false]);
    }

    public function test_olho_esconde_valores_do_faturamento(): void
    {
        $admin = $this->user('admin', 'admin@apex.test');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('id="adEye"', false)->assertSee('ad-m-mask', false)->assertSee('apx-admin-hide-money')
            ->assertSee('Mostrar inativos');
    }

    public function test_usuarios_em_dois_grupos_com_busca(): void
    {
        $admin = $this->user('admin', 'admin@apex.test');
        $this->user('personal', 'carla@apex.test');
        $this->user('aluno', 'bruno@apex.test');
        $this->user('aluno', 'carlos.aluno@apex.test');

        $res = $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()
            ->assertSee('apx-admin-users-open')->assertSee('Administradores do Apex')->assertDontSee('carla@apex.test');
        $this->assertSame(1, $res->viewData('team')->total()); // só admins; personais ficam no menu Personais
        $this->assertSame(2, $res->viewData('students')->total());

        $res = $this->actingAs($admin)->get(route('admin.users.index', ['search' => 'carl']))->assertOk()
            ->assertSee('carlos.aluno@apex.test')->assertDontSee('bruno@apex.test');
        $this->assertSame(0, $res->viewData('team')->total());
        $this->assertSame(1, $res->viewData('students')->total());
    }

    public function test_personais_filtra_por_situacao_e_data(): void
    {
        Carbon::setTestNow('2026-12-17 12:00:00');
        $admin = $this->user('admin', 'admin@apex.test');
        $ana = $this->user('personal', 'ana@apex.test', '2026-12-05');
        $this->sub($ana, '2026-12-05', '2027-01-05', 'active');
        $bia = $this->user('personal', 'bia@apex.test', '2026-05-10');
        $this->sub($bia, '2026-05-10', '2026-06-10', 'suspended');
        $cid = $this->user('personal', 'cid@apex.test', '2026-11-20');
        $this->sub($cid, '2026-11-20', '2026-12-28', 'active');

        $r = $this->actingAs($admin)->get(route('admin.personals.index'))->assertOk()->assertSee('Padrão')->assertSee('3 personais encontrados');
        $this->assertSame(['todos' => 3, 'ativos' => 2, 'inativos' => 1], $r->viewData('filters')['counts']);

        $this->actingAs($admin)->get(route('admin.personals.index', ['situacao' => 'inativos']))
            ->assertSee('bia@apex.test')->assertDontSee('ana@apex.test')->assertSee('1 personal encontrado');
        $this->actingAs($admin)->get(route('admin.personals.index', ['situacao' => 'ativos']))
            ->assertSee('ana@apex.test')->assertSee('cid@apex.test')->assertDontSee('bia@apex.test');
        $ana->update(['name' => 'Ana Souza']); $bia->update(['name' => 'beatriz Lima']); $cid->update(['name' => 'Cid Moreira']);
        $emails = fn ($r) => $r->viewData('personals')->getCollection()->pluck('email')->all();
        $this->assertSame(['ana@apex.test', 'bia@apex.test', 'cid@apex.test'], $emails($this->actingAs($admin)->get(route('admin.personals.index', ['ordem' => 'nome']))->assertSee('Organizar por')));
        $this->assertSame(['cid@apex.test', 'bia@apex.test', 'ana@apex.test'], $emails($this->actingAs($admin)->get(route('admin.personals.index', ['ordem' => 'nome_desc']))));
        $this->assertSame(['cid@apex.test', 'ana@apex.test', 'bia@apex.test'], $emails($this->actingAs($admin)->get(route('admin.personals.index', ['ordem' => 'vencimento']))));
        $this->assertSame('bia@apex.test', $emails($this->actingAs($admin)->get(route('admin.personals.index', ['ordem' => 'inativos'])))[0]);
        $this->assertSame(['ana@apex.test', 'cid@apex.test', 'bia@apex.test'], $emails($this->actingAs($admin)->get(route('admin.personals.index', ['ordem' => 'ativos']))));
        $this->actingAs($admin)->get(route('admin.personals.index', ['sort_by' => 'x;drop', 'ordem' => 'lixo']))->assertOk();
    }

    public function test_personal_nao_abre_o_dashboard_do_admin(): void
    {
        $p = $this->user('personal', 'p@apex.test');
        $this->actingAs($p)->get(route('admin.dashboard'))->assertForbidden();
    }
}
