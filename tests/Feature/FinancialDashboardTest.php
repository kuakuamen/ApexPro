<?php

namespace Tests\Feature;

use App\Models\FinancialPlan;
use App\Models\Payment;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\StudentPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Resumo do financeiro: sem "faturamento esperado"; recebido, a receber, atrasos, formas de pagamento e escolha de mês. */
class FinancialDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-12-15 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function scenario(): array
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $plan = FinancialPlan::create(['personal_id' => $p->id, 'name' => '3x por semana', 'price' => 250, 'periodicity' => 'monthly', 'active' => true]);
        $mk = function (string $name, string $status, string $due) use ($p, $plan) {
            $s = User::factory()->create(['role' => 'aluno', 'name' => $name]);
            ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);
            $sp = StudentPlan::create(['student_id' => $s->id, 'personal_id' => $p->id, 'financial_plan_id' => $plan->id,
                'start_date' => '2026-11-01', 'due_date' => $due, 'periodicity' => 'monthly', 'status' => $status]);

            return [$s, $sp];
        };
        [$ana, $spAna] = $mk('Ana Paula', 'active', '2026-12-18');
        [$beto, $spBeto] = $mk('Beto Lima', 'suspended', '2026-11-20');
        [$caio] = $mk('Caio Reis', 'active', '2027-01-10');

        $pay = fn ($s, $sp, $amount, $status, $due, $paid = null, $method = null, $notes = null) => Payment::forceCreate([
            'student_id' => $s->id, 'personal_id' => $p->id, 'student_plan_id' => $sp?->id, 'amount' => $amount,
            'due_date' => $due, 'paid_at' => $paid, 'status' => $status, 'payment_method' => $method, 'notes' => $notes]);

        $pay($ana, $spAna, 250, 'paid', '2026-12-05', '2026-12-05', 'pix');
        $pay($caio, null, 120, 'paid', '2026-12-10', '2026-12-10', 'cartao', 'Aula avulsa');
        $pay($ana, $spAna, 200, 'paid', '2026-11-05', '2026-11-05', 'pix');       // novembro, até o dia 15
        $pay($caio, null, 300, 'paid', '2026-11-25', '2026-11-25', 'dinheiro');    // novembro, depois do dia 15
        $pay($ana, $spAna, 250, 'pending', '2026-12-18');                          // ainda vai entrar
        $pay($beto, $spBeto, 250, 'overdue', '2026-11-20');                        // atrasado há 25 dias: fora da lista
        $pay($caio, null, 90, 'overdue', '2026-12-12', null, null, 'Aula extra');  // atrasado há 3 dias

        return [$p];
    }

    public function test_resumo_do_mes_atual(): void
    {
        [$p] = $this->scenario();

        $res = $this->actingAs($p)->get(route('personal.financial.dashboard'))->assertOk();
        $res->assertDontSee('Faturamento Esperado')
            ->assertSee('Seu caixa em dezembro')
            ->assertSee('R$ 370,00', false)            // recebido em dezembro
            ->assertSee('1 a 15 de novembro')          // compara com o mesmo período
            ->assertSee('+85%', false)                 // 370 vs 200
            ->assertSee('Ainda vai entrar')
            ->assertSee('1 cobrança vence até o fim do mês')
            ->assertSee('Em atraso')
            ->assertSee('1 aluno devendo')
            ->assertSee('3 dias de atraso')
            ->assertDontSee('25 dias de atraso')       // passou de 5 dias: some da lista
            ->assertSee('Ana Paula')
            ->assertSee('Aula avulsa')
            ->assertSee('Pix')->assertSee('Cartão')
            ->assertSee('1 inativo'); // 25 dias sem pagar: já inativo (5º dia)
    }

    public function test_escolher_mes_anterior(): void
    {
        [$p] = $this->scenario();

        $res = $this->actingAs($p)->get(route('personal.financial.dashboard', ['mes' => '2026-11']))->assertOk();
        $res->assertSee('Seu caixa em novembro')
            ->assertSee('R$ 500,00', false)
            ->assertSee('Voltar para o mês atual')
            ->assertSee('Dinheiro');

        // mês no futuro volta para o atual
        $this->actingAs($p)->get(route('personal.financial.dashboard', ['mes' => '2027-05']))
            ->assertOk()->assertSee('Seu caixa em dezembro')->assertDontSee('Voltar para o mês atual');
    }

    public function test_nao_mostra_dados_de_outro_personal(): void
    {
        [$p] = $this->scenario();
        $outro = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $outro->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);

        $this->actingAs($outro)->get(route('personal.financial.dashboard'))->assertOk()
            ->assertSee('R$ 0,00', false)->assertDontSee('Beto Lima')->assertSee('Ninguém nos últimos 5 dias');
    }

    public function test_rotina_cria_cobranca_que_faltava_e_tela_sem_botao_gerar(): void
    {
        [$p] = $this->scenario();
        $plan = FinancialPlan::where('personal_id', $p->id)->first();
        $s = User::factory()->create(['role' => 'aluno', 'name' => 'Dora Sem Cobranca']);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);
        $sp = StudentPlan::create(['student_id' => $s->id, 'personal_id' => $p->id, 'financial_plan_id' => $plan->id,
            'start_date' => '2026-11-12', 'due_date' => '2026-12-12', 'periodicity' => 'monthly', 'status' => 'active']);

        $this->artisan('financial:suspend-overdue')->assertSuccessful();
        $this->assertSame('suspended', $sp->fresh()->status);
        $this->assertSame(1, Payment::where('student_plan_id', $sp->id)->where('status', 'overdue')->where('amount', 250)->count());

        // rodar de novo não duplica
        $this->artisan('financial:suspend-overdue')->assertSuccessful();
        $this->assertSame(1, Payment::where('student_plan_id', $sp->id)->count());

        $this->actingAs($p)->get(route('personal.financial.dashboard'))->assertOk()
            ->assertDontSee('Gerar cobranças')->assertSee('Dora Sem Cobranca');
    }
}
