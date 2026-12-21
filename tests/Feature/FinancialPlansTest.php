<?php

namespace Tests\Feature;

use App\Models\FinancialPlan;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\StudentPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Aba Planos: cartões com alunos em dia/bloqueados, modelos prontos, valor com vírgula, ativar/desativar. */
class FinancialPlansTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function personal(): User
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);

        return $p;
    }

    private function link(User $p, FinancialPlan $plan, string $name, string $status): void
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => $name]);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);
        StudentPlan::create(['student_id' => $s->id, 'personal_id' => $p->id, 'financial_plan_id' => $plan->id,
            'start_date' => now()->toDateString(), 'due_date' => now()->addMonth()->toDateString(), 'periodicity' => 'monthly', 'status' => $status]);
    }

    public function test_lista_de_planos_em_cartoes(): void
    {
        $p = $this->personal();
        $pro = FinancialPlan::create(['personal_id' => $p->id, 'name' => 'Consultoria Pro', 'price' => 899.9, 'periodicity' => 'monthly', 'active' => true]);
        FinancialPlan::create(['personal_id' => $p->id, 'name' => 'Plano Velho', 'price' => 100, 'periodicity' => 'quarterly', 'active' => false]);
        $this->link($p, $pro, 'Ana Paula', 'active');
        $this->link($p, $pro, 'Beto Lima', 'suspended');

        $this->actingAs($p)->get(route('personal.financial.plans'))->assertOk()
            ->assertSee('Seus planos')
            ->assertSee('Consultoria Pro')->assertSee('R$ 899,90', false)->assertSee('por mês')
            ->assertSee('1 aluno ativo')->assertSee('1 bloqueado')
            ->assertSee('Desativados · 1', false)->assertSee('Plano Velho')->assertSee('Reativar');
    }

    public function test_planos_resumo_e_meus_alunos_contam_igual(): void
    {
        $p = $this->personal();
        $pro = FinancialPlan::create(['personal_id' => $p->id, 'name' => 'Consultoria Pro', 'price' => 199.9, 'periodicity' => 'monthly', 'active' => true]);
        $this->link($p, $pro, 'Ativa', 'active');
        $this->link($p, $pro, 'Desativada', 'suspended');   // suspensa e desativada pelo personal: inativa, não bloqueada
        User::where('name', 'Desativada')->update(['is_active' => false]);
        $this->link($p, $pro, 'Venceu', 'suspended');
        StudentPlan::where('student_id', User::where('name', 'Venceu')->value('id'))->update(['due_date' => today()->subDays(4)]);
        $this->link($p, $pro, 'Sumiu', 'suspended');
        StudentPlan::where('student_id', User::where('name', 'Sumiu')->value('id'))->update(['due_date' => today()->subDays(5)]);

        $alunos = $this->actingAs($p)->get(route('personal.students.index'))->assertOk()->viewData('counts');
        $this->assertSame(['ativo' => 1, 'bloqueado' => 1, 'inativo' => 2], $alunos);
        $card = $this->get(route('personal.financial.plans'))->assertOk()->assertSee('1 bloqueado · 2 inativos')->viewData('plans')->first();
        $this->assertSame(array_values($alunos), [$card->active_count, $card->blocked_count, $card->inactive_count]);
        $fin = $this->get(route('personal.financial.dashboard'))->assertOk();
        $this->assertSame(array_values($alunos), [$fin->viewData('alunosAtivos'), $fin->viewData('alunosBloqueados'), $fin->viewData('alunosInativos')]);
    }

    public function test_sem_planos_mostra_modelos_e_modelo_preenche_formulario(): void
    {
        $p = $this->personal();
        $this->actingAs($p)->get(route('personal.financial.plans'))->assertOk()
            ->assertSee('Crie seu primeiro plano')->assertSee('Personal 3x por semana');

        $this->actingAs($p)->get(route('personal.financial.plans.create', ['modelo' => 'p3x']))->assertOk()
            ->assertSee('3 aulas presenciais por semana.');
    }

    public function test_cria_com_valor_com_virgula_e_editar_nao_desativa(): void
    {
        $p = $this->personal();
        $this->actingAs($p)->post(route('personal.financial.plans.store'), [
            'name' => 'Personal 2x', 'price' => '1.299,90', 'periodicity' => 'monthly',
        ])->assertRedirect(route('personal.financial.plans'));
        $plan = FinancialPlan::where('personal_id', $p->id)->firstOrFail();
        $this->assertSame('1299.90', (string) $plan->price);
        $this->assertTrue($plan->active);

        $this->actingAs($p)->put(route('personal.financial.plans.update', $plan), [
            'name' => 'Personal 2x por semana', 'price' => '350.00', 'periodicity' => 'monthly',
        ])->assertRedirect();
        $plan->refresh();
        $this->assertSame('Personal 2x por semana', $plan->name);
        $this->assertSame('350.00', (string) $plan->price);
        $this->assertTrue($plan->active, 'editar não pode desativar o plano');
    }

    public function test_ativar_desativar_e_so_dono(): void
    {
        $p = $this->personal();
        $plan = FinancialPlan::create(['personal_id' => $p->id, 'name' => 'X', 'price' => 10, 'periodicity' => 'monthly', 'active' => true]);

        $this->actingAs($p)->patch(route('personal.financial.plans.toggle', $plan))->assertRedirect();
        $this->assertFalse($plan->fresh()->active);
        $this->actingAs($p)->patch(route('personal.financial.plans.toggle', $plan))->assertRedirect();
        $this->assertTrue($plan->fresh()->active);

        $outro = $this->personal();
        $this->actingAs($outro)->patch(route('personal.financial.plans.toggle', $plan))->assertForbidden();
    }
}
