<?php

namespace Tests\Feature;

use App\Models\FinancialPlan;
use App\Models\Payment;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Support\StudentBilling;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Telas novas de Pagamentos e Relatórios. */
class PaymentsAndReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $p;
    private User $ana;
    private User $bia;
    private FinancialPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-12-15 10:00:00');
        $this->p = User::factory()->create(['role' => 'personal', 'name' => 'Eduardo Luiz', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->ana = $this->student('Ana Souza', '(45) 99911-2233');
        $this->bia = $this->student('Bia Lima', null);
        $this->plan = FinancialPlan::create(['personal_id' => $this->p->id, 'name' => 'Personal 3x', 'price' => 500, 'periodicity' => 'monthly', 'active' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function student(string $name, ?string $phone): User
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => $name, 'phone' => $phone, 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $s->id, 'type' => 'personal']);

        return $s;
    }

    public function test_pagamentos_abre_em_vencidos_com_numeros_e_botao_de_cobrar(): void
    {
        // Ana: entrou em 12/11 sem pagar → 12/11 vencido (33 dias, fora da lista), 12/12 vencido (3 dias)
        StudentBilling::assign($this->p->id, $this->ana->id, $this->plan, ['start_date' => '2026-11-12', 'paid_now' => false]);
        // Bia pagou avulso este mês
        Payment::create(['student_id' => $this->bia->id, 'personal_id' => $this->p->id, 'amount' => 120, 'due_date' => '2026-12-10', 'paid_at' => '2026-12-10', 'status' => 'paid', 'payment_method' => 'pix', 'notes' => 'Avaliação física']);

        $r = $this->actingAs($this->p)->get(route('personal.financial.payments'))->assertOk();
        $r->assertSee('Vencidos')->assertSee('R$ 500,00')->assertDontSee('R$ 1.000,00')->assertSee('1 aluno devendo')
          ->assertSee('R$ 120,00')            // recebido no mês
          ->assertSee('wa.me/5545999112233', false)
          ->assertSee('Dar baixa');

        $this->actingAs($this->p)->get(route('personal.financial.payments', ['tab' => 'paid']))
            ->assertOk()->assertSee('Avulso · Avaliação física')->assertSee('Estornar');
        // nome antigo da aba continua valendo
        $this->actingAs($this->p)->get(route('personal.financial.payments', ['tab' => 'all_pending']))->assertOk()->assertSee('A vencer');
    }

    public function test_vencido_some_da_lista_no_5o_dia_mas_a_busca_acha(): void
    {
        $mk = fn (User $s, string $due, float $v, string $st) => Payment::create(['student_id' => $s->id, 'personal_id' => $this->p->id, 'amount' => $v, 'due_date' => $due, 'status' => $st]);
        $mk($this->ana, '2026-12-11', 111, 'overdue');        // 4 dias: ainda na lista
        $velha = $mk($this->bia, '2026-12-10', 222, 'pending'); // 5º dia: some (vai para Inativos)

        $r = $this->actingAs($this->p)->get(route('personal.financial.payments', ['tab' => 'overdue']))->assertOk();
        $this->assertSame([111.0], $r->viewData('payments')->map(fn ($p) => (float) $p->amount)->all());
        $this->assertSame(1, $r->viewData('countOverdue'));
        $this->assertEqualsWithDelta(111, $r->viewData('overdueSum'), 0.001);
        $this->assertSame(1, $this->get(route('personal.dashboard'))->assertOk()->viewData('overduePaymentsCount'));
        $this->assertSame(1, $this->get(route('personal.financial.dashboard'))->assertOk()->viewData('alunosAtraso'));

        // não foi apagada: a busca pelo nome acha, para dar baixa
        $this->assertDatabaseHas('payments', ['id' => $velha->id, 'status' => 'pending']);
        $r = $this->get(route('personal.financial.payments', ['tab' => 'overdue', 'search' => 'Bia']))->assertOk()->assertSee('Dar baixa');
        $this->assertSame([$velha->id], $r->viewData('payments')->pluck('id')->all());
    }

    public function test_registrar_avulso_pago_e_a_pagar(): void
    {
        $this->actingAs($this->p)->post(route('personal.financial.payments.store'), [
            'student_id' => $this->bia->id, 'notes' => 'Aula avulsa', 'amount' => '80,00', 'due_date' => '2026-12-15', 'paid' => '1', 'payment_method' => 'dinheiro',
        ])->assertRedirect(route('personal.financial.payments', ['tab' => 'paid']));
        $this->assertDatabaseHas('payments', ['student_id' => $this->bia->id, 'student_plan_id' => null, 'amount' => 80, 'status' => 'paid', 'payment_method' => 'dinheiro', 'notes' => 'Aula avulsa']);

        $this->actingAs($this->p)->post(route('personal.financial.payments.store'), [
            'student_id' => $this->bia->id, 'notes' => 'Elástico', 'amount' => '35', 'due_date' => '2026-12-20', 'paid' => '0',
        ])->assertRedirect();
        $this->assertDatabaseHas('payments', ['notes' => 'Elástico', 'status' => 'pending', 'paid_at' => null]);
    }

    public function test_avulso_nao_aceita_aluno_de_outro_personal(): void
    {
        $outro = User::factory()->create(['role' => 'aluno']);
        $this->actingAs($this->p)->post(route('personal.financial.payments.store'), [
            'student_id' => $outro->id, 'notes' => 'X', 'amount' => '10', 'due_date' => '2026-12-15', 'paid' => '1', 'payment_method' => 'pix',
        ])->assertSessionHasErrors('student_id');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_dar_baixa_com_desconto_em_virgula_e_nao_paga_duas_vezes(): void
    {
        $pay = Payment::create(['student_id' => $this->bia->id, 'personal_id' => $this->p->id, 'amount' => 100, 'due_date' => '2026-12-10', 'status' => 'overdue']);
        $this->actingAs($this->p)->patch(route('personal.financial.payments.mark-paid', $pay), ['payment_method' => 'pix', 'discount_type' => 'value', 'discount_value' => '12,50'])->assertRedirect();
        $pay->refresh();
        $this->assertSame('paid', $pay->status);
        $this->assertEquals(87.5, (float) $pay->amount);

        $this->actingAs($this->p)->patch(route('personal.financial.payments.mark-paid', $pay), ['payment_method' => 'pix', 'discount_type' => 'value', 'discount_value' => '10']);
        $this->assertEquals(87.5, (float) $pay->fresh()->amount);
    }

    public function test_relatorio_do_mes_sem_ranking_com_formas_planos_e_exportacoes(): void
    {
        StudentBilling::assign($this->p->id, $this->ana->id, $this->plan, ['start_date' => '2026-12-05', 'paid_now' => true, 'payment_method' => 'pix']);
        Payment::create(['student_id' => $this->bia->id, 'personal_id' => $this->p->id, 'amount' => 120, 'due_date' => '2026-12-10', 'paid_at' => '2026-12-10', 'status' => 'paid', 'payment_method' => 'dinheiro', 'notes' => 'Avaliação física']);
        Payment::create(['student_id' => $this->bia->id, 'personal_id' => $this->p->id, 'amount' => 200, 'due_date' => '2026-11-10', 'paid_at' => '2026-11-10', 'status' => 'paid', 'payment_method' => 'pix']);
        Payment::create(['student_id' => $this->bia->id, 'personal_id' => $this->p->id, 'amount' => 60, 'due_date' => '2026-12-12', 'status' => 'pending']);

        $r = $this->actingAs($this->p)->get(route('personal.financial.reports', ['month' => 12, 'year' => 2026]))->assertOk();
        $r->assertSee('Dezembro de 2026')->assertSee('R$ 620,00')         // 500 + 120
          ->assertSee('Personal 3x')->assertSee('Avulso')->assertSee('Dinheiro')
          ->assertSee('Ficou em aberto')->assertSee('R$ 60,00')
          ->assertDontSee('Ranking de alunos')->assertDontSee('Ranking por')->assertDontSee('Faturamento Futuro')->assertDontSee('previsão'); // "Ranking" sozinho agora existe no menu lateral (ranking dos alunos)

        // filtro por forma
        $this->actingAs($this->p)->get(route('personal.financial.reports', ['month' => 12, 'year' => 2026, 'method' => 'dinheiro']))
            ->assertOk()->assertSee('R$ 120,00')->assertDontSee('R$ 620,00');

        // ano inteiro
        $this->actingAs($this->p)->get(route('personal.financial.reports', ['month' => 0, 'year' => 2026]))->assertOk()->assertSee('Ano de 2026')->assertSee('R$ 820,00');

        $this->actingAs($this->p)->get(route('personal.financial.reports.export-pdf', ['month' => 12, 'year' => 2026]))->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->p)->get(route('personal.financial.reports.export-excel', ['month' => 12, 'year' => 2026]))->assertOk();
    }
}
