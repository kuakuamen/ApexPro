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

/** Plano e pagamento no cadastro/edição/página do aluno (a aba Vínculos saiu). */
class StudentPlanFormTest extends TestCase
{
    use RefreshDatabase;

    private User $p;
    private FinancialPlan $tres;
    private FinancialPlan $dois;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-12-05 10:00:00');
        $this->p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->tres = FinancialPlan::create(['personal_id' => $this->p->id, 'name' => 'Personal 3x', 'price' => 500, 'periodicity' => 'monthly', 'active' => true]);
        $this->dois = FinancialPlan::create(['personal_id' => $this->p->id, 'name' => 'Personal 2x', 'price' => 380, 'periodicity' => 'monthly', 'active' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function studentData(array $extra = []): array
    {
        return array_merge([
            'name' => 'João Teste', 'email' => 'joao@teste.com', 'phone' => '(45) 99999-1111', 'cpf' => '529.982.247-25',
            'birth_date' => '1995-04-10', 'gender' => 'M', 'assessment_frequency' => 30, 'password' => 'segredo1',
            'address_cep' => '85800-000', 'address_state' => 'PR', 'address_city' => 'Cascavel', 'address_street' => 'Rua A',
            'address_neighborhood' => 'Centro', 'address_number' => '10',
        ], $extra);
    }

    private function existingStudent(): User
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => 'Maria Teste', 'cpf' => '11144477735', 'birth_date' => '1990-01-01', 'gender' => 'F',
            'assessment_frequency' => 30, 'address_cep' => '85800-000', 'address_state' => 'PR', 'address_city' => 'Cascavel',
            'address_street' => 'Rua B', 'address_neighborhood' => 'Centro', 'address_number' => '20']);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $s->id, 'type' => 'personal']);

        return $s;
    }

    private function editData(User $s, array $extra = []): array
    {
        return array_merge(collect($this->studentData())->except('password')->merge([
            'name' => $s->name, 'email' => $s->email, 'cpf' => $s->cpf,
        ])->all(), $extra);
    }

    public function test_cadastro_com_plano_valor_proprio_e_pago(): void
    {
        $this->actingAs($this->p)->get(route('personal.students.create'))->assertOk()
            ->assertSee('Plano e pagamento')->assertSee('Personal 3x', false);

        $this->actingAs($this->p)->post(route('personal.students.store'), $this->studentData([
            'plan_id' => $this->tres->id, 'plan_price' => '450,00', 'plan_start' => '2026-12-05', 'plan_paid' => '1', 'plan_method' => 'pix',
        ]))->assertRedirect()->assertSessionHas('success', fn ($m) => str_contains($m, 'paga'));

        $s = User::where('email', 'joao@teste.com')->firstOrFail();
        $sp = StudentPlan::where('student_id', $s->id)->firstOrFail();
        $this->assertSame('450.00', (string) $sp->price);
        $this->assertSame('2027-01-05', $sp->due_date->toDateString());
        $pays = Payment::where('student_plan_id', $sp->id)->orderBy('due_date')->get();
        $this->assertCount(2, $pays);
        $this->assertSame(['paid', 'pending'], $pays->pluck('status')->all());
        $this->assertSame('pix', $pays[0]->payment_method);
        $this->assertEquals([450, 450], $pays->pluck('amount')->map(fn ($v) => (float) $v)->all());
    }

    public function test_cadastro_sem_plano_e_plano_de_outro_personal_recusado(): void
    {
        $this->actingAs($this->p)->post(route('personal.students.store'), $this->studentData(['plan_id' => '']))->assertRedirect();
        $this->assertSame(0, StudentPlan::count());

        $outro = User::factory()->create(['role' => 'personal']);
        $alheio = FinancialPlan::create(['personal_id' => $outro->id, 'name' => 'X', 'price' => 1, 'periodicity' => 'monthly', 'active' => true]);
        $this->actingAs($this->p)->post(route('personal.students.store'), $this->studentData(['email' => 'b@b.com', 'cpf' => '111.444.777-35', 'plan_id' => $alheio->id]))
            ->assertSessionHasErrors('plan_id');
        $this->assertFalse(User::where('email', 'b@b.com')->exists());
    }

    public function test_editar_troca_valor_e_plano_e_mantem_quando_form_nao_tem_bloco(): void
    {
        $s = $this->existingStudent();
        $this->actingAs($this->p)->put(route('personal.students.update', $s), $this->editData($s, ['plan_id' => $this->tres->id, 'plan_paid' => '0']));
        $sp = StudentPlan::where('student_id', $s->id)->firstOrFail();
        $this->assertNull($sp->price);

        $this->actingAs($this->p)->get(route('personal.students.edit', [$s, 'aba' => 'plano']))->assertOk()
            ->assertSee('Plano atual:')->assertSee('Próximo vencimento');

        // troca para o 2x com valor próprio
        $this->actingAs($this->p)->put(route('personal.students.update', $s), $this->editData($s, ['plan_id' => $this->dois->id, 'plan_price' => '350']));
        $sp->refresh();
        $this->assertSame($this->dois->id, $sp->financial_plan_id);
        $this->assertSame('350.00', (string) $sp->price);
        $this->assertEquals(350, (float) Payment::where('student_plan_id', $sp->id)->whereDate('due_date', '2027-01-05')->value('amount'));

        // formulário sem o bloco de plano não mexe no plano
        $this->actingAs($this->p)->put(route('personal.students.update', $s), $this->editData($s));
        $this->assertTrue(StudentPlan::whereKey($sp->id)->exists());

        // dar baixa cria a próxima cobrança com o valor do aluno
        $first = Payment::where('student_plan_id', $sp->id)->orderBy('due_date')->first();
        $this->actingAs($this->p)->patch(route('personal.financial.payments.mark-paid', $first), ['payment_method' => 'pix'])->assertRedirect();
        $this->assertEquals(350, (float) Payment::where('student_plan_id', $sp->id)->where('status', 'pending')->orderByDesc('due_date')->value('amount'));
    }

    public function test_encerrar_plano_libera_aluno_e_mantem_divida(): void
    {
        $s = $this->existingStudent();
        $sp = \App\Support\StudentBilling::assign($this->p->id, $s->id, $this->tres, ['start_date' => '2026-10-01', 'paid_now' => false]);
        Carbon::setTestNow('2026-12-05 10:00:00');
        StudentPlan::applyOverdueRules();
        $this->assertSame('suspended', $sp->fresh()->status);
        $owed = Payment::where('student_id', $s->id)->where('status', 'overdue')->count();
        $this->assertGreaterThan(0, $owed);

        $this->actingAs($this->p)->put(route('personal.students.update', $s), $this->editData($s, ['plan_id' => '']))
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'Plano encerrado'));
        $this->assertFalse(StudentPlan::whereKey($sp->id)->exists());
        $this->assertSame($owed, Payment::where('student_id', $s->id)->where('status', 'overdue')->whereNull('student_plan_id')->count());
    }

    public function test_pagina_do_aluno_e_aba_vinculos_saiu(): void
    {
        $s = $this->existingStudent();
        $this->actingAs($this->p)->get(route('personal.students.show', $s))->assertOk()
            ->assertSee('Sem plano no financeiro')->assertSee('Escolher plano');

        \App\Support\StudentBilling::assign($this->p->id, $s->id, $this->tres, ['start_date' => '2026-12-05', 'paid_now' => true, 'payment_method' => 'pix', 'price' => 420]);
        $this->actingAs($this->p)->get(route('personal.students.show', $s))->assertOk()
            ->assertSee('Personal 3x')->assertSee('R$ 420,00', false)->assertSee('valor próprio')
            ->assertSee('Em dia')->assertSee('05/01/2027')->assertSee('Bloquear acesso');

        $this->actingAs($this->p)->get(route('personal.financial.plans'))->assertOk()->assertDontSee('Vínculos');
        $this->actingAs($this->p)->get(route('personal.financial.student-plans'))->assertRedirect(route('personal.students.index'));
    }
}
