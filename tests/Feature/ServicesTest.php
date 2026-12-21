<?php

namespace Tests\Feature;

use App\Models\FinancialPlan;
use App\Models\Payment;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\Service;
use App\Models\StudentPlan;
use App\Models\User;
use App\Support\StudentBilling;
use App\Support\StudentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Serviços avulsos: o personal cria (nome e valor) e lança para o aluno, com ou sem plano. Um pagamento só. */
class ServicesTest extends TestCase
{
    use RefreshDatabase;

    private User $p;

    private User $s;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->p = $this->personal();
        $this->s = User::factory()->create(['role' => 'aluno', 'name' => 'Ana Paula', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $this->s->id, 'type' => 'personal']);
        $this->actingAs($this->p);
    }

    private function personal(): User
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subYear(), 'expires_at' => now()->addYear()]);

        return $p;
    }

    private function service(?User $p = null): Service
    {
        return Service::create(['personal_id' => ($p ?? $this->p)->id, 'name' => 'Aula avulsa', 'price' => 40, 'active' => true]);
    }

    public function test_criar_editar_desativar_e_excluir(): void
    {
        $this->get(route('personal.financial.services'))->assertOk()->assertSee('Crie seu primeiro serviço');
        $this->post(route('personal.financial.services.store'), ['name' => 'Avaliação física', 'price' => '1.080,50'])->assertSessionHasNoErrors();
        $s = Service::sole();
        $this->assertSame(1080.5, (float) $s->price);
        $this->get(route('personal.financial.services'))->assertOk()->assertSee('Avaliação física')->assertSee('R$ 1.080,50');

        $this->put(route('personal.financial.services.update', $s), ['name' => 'Avaliação', 'price' => '90'])->assertSessionHasNoErrors();
        $this->patch(route('personal.financial.services.toggle', $s));
        $this->assertSame(['Avaliação', false], [$s->fresh()->name, $s->fresh()->active]);
        $this->post(route('personal.financial.services.store'), ['name' => '', 'price' => ''])->assertSessionHasErrors(['name', 'price']);
        $this->delete(route('personal.financial.services.destroy', $s));
        $this->assertSame(0, Service::count());
    }

    public function test_lancar_para_aluno_com_plano_nao_mexe_no_plano(): void
    {
        $plan = FinancialPlan::create(['personal_id' => $this->p->id, 'name' => 'Consultoria', 'price' => 200, 'periodicity' => 'monthly', 'active' => true]);
        $sp = StudentBilling::assign($this->p->id, $this->s->id, $plan, ['paid_now' => true, 'payment_method' => 'pix'])->fresh();
        $svc = $this->service();

        $this->post(route('personal.students.services.store', $this->s), ['service_id' => $svc->id, 'service_price' => '35,00',
            'service_date' => today()->toDateString(), 'service_paid' => '1', 'service_method' => 'pix'])->assertSessionHasNoErrors();
        $pay = Payment::where('service_id', $svc->id)->sole();
        $this->assertSame([null, 'paid', 35.0, 'Aula avulsa'], [$pay->student_plan_id, $pay->status, (float) $pay->amount, $pay->notes]);
        $this->assertEquals($sp->getAttributes(), StudentPlan::sole()->getAttributes());

        $svc->delete(); // o histórico fica
        $this->assertSame('Aula avulsa', $pay->fresh()->notes);
        $this->get(route('personal.financial.payments', ['tab' => 'paid']))->assertOk()->assertSee('Aula avulsa');
        $this->get(route('personal.financial.reports'))->assertOk()->assertSee('Aula avulsa');
    }

    public function test_cadastrar_aluno_so_com_servico(): void
    {
        $svc = $this->service();
        $this->get(route('personal.students.create'))->assertOk()->assertSee('Ou lance só um serviço avulso');
        $data = ['name' => 'João Avulso', 'email' => 'joao@x.test', 'cpf' => '52998224725', 'birth_date' => '1990-01-01', 'gender' => 'M',
            'assessment_frequency' => 90, 'password' => 'segredo1', 'address_cep' => '85800-000', 'address_state' => 'PR', 'address_city' => 'Cascavel',
            'address_street' => 'Rua A', 'address_neighborhood' => 'Centro', 'address_number' => '1',
            'plan_id' => '', 'service_id' => $svc->id, 'plan_price' => '40,00', 'plan_start' => today()->toDateString(), 'plan_method' => 'pix'];
        $this->post(route('personal.students.store'), $data + ['plan_paid' => ''])->assertSessionHasErrors('plan_paid');
        $this->post(route('personal.students.store'), $data + ['plan_paid' => '1'])->assertSessionHasNoErrors();

        $joao = User::where('email', 'joao@x.test')->sole();
        $this->assertSame(0, StudentPlan::count());
        $this->assertSame([$joao->id, 'paid', 40.0], [Payment::sole()->student_id, Payment::sole()->status, (float) Payment::sole()->amount]);
        $this->assertSame('ativo', StudentStatus::forPersonal($this->p)[$joao->id]['status']);
        $this->get(route('personal.students.show', ['student' => $joao, 'aba' => 'vendas']))->assertOk()->assertSee('Serviços avulsos');
        $this->actingAs($joao)->get(route('student.financial'))->assertOk()->assertSee('Aula avulsa');
    }

    public function test_excluir_so_o_que_nao_foi_recebido(): void
    {
        $svc = $this->service();
        $aberto = $svc->charge($this->s->id, 40, today()->toDateString(), false, null);
        $pago = $svc->charge($this->s->id, 40, today()->toDateString(), true, 'pix');
        $livre = Payment::create(['student_id' => $this->s->id, 'personal_id' => $this->p->id, 'amount' => 10, 'due_date' => today(), 'status' => 'pending', 'notes' => 'Elástico']);

        $this->delete(route('personal.students.services.destroy', [$this->s, $aberto]))->assertSessionHas('success');
        $this->delete(route('personal.students.services.destroy', [$this->s, $pago]))->assertSessionHas('error');
        $this->delete(route('personal.students.services.destroy', [$this->s, $livre]))->assertNotFound();
        $this->assertSame([$pago->id, $livre->id], Payment::orderBy('id')->pluck('id')->all());
    }

    public function test_atalho_em_pagamentos_e_servico_de_outro_personal(): void
    {
        $svc = $this->service();
        $this->get(route('personal.financial.payments'))->assertOk()->assertSee('Aula avulsa');
        $base = ['student_id' => $this->s->id, 'notes' => 'Aula avulsa', 'amount' => '40,00', 'due_date' => today()->toDateString(), 'paid' => '0'];
        $this->post(route('personal.financial.payments.store'), $base + ['service_id' => $svc->id])->assertSessionHasNoErrors();
        $this->assertSame($svc->id, (int) Payment::sole()->service_id);

        $alheio = $this->service($this->personal());
        $this->post(route('personal.financial.payments.store'), $base + ['service_id' => $alheio->id])->assertSessionHasErrors('service_id');
        $this->post(route('personal.students.services.store', $this->s), ['service_id' => $alheio->id, 'service_price' => '1', 'service_date' => '2026-12-21', 'service_paid' => '0'])->assertSessionHasErrors('service_id');
        $this->put(route('personal.financial.services.update', $alheio), ['name' => 'x', 'price' => '1'])->assertForbidden();
        $this->delete(route('personal.financial.services.destroy', $alheio))->assertForbidden();
    }

    public function test_relatorio_filtra_por_plano_e_por_servico(): void
    {
        $plan = FinancialPlan::create(['personal_id' => $this->p->id, 'name' => 'Consultoria', 'price' => 200, 'periodicity' => 'monthly', 'active' => true]);
        StudentBilling::assign($this->p->id, $this->s->id, $plan, ['paid_now' => true, 'payment_method' => 'pix']);
        $aula = $this->service();
        $aval = Service::create(['personal_id' => $this->p->id, 'name' => 'Avaliação', 'price' => 80, 'active' => true]);
        $hoje = today()->toDateString();
        $aula->charge($this->s->id, 40, $hoje, true, 'pix');
        $aval->charge($this->s->id, 80, $hoje, true, 'dinheiro');
        Payment::create(['student_id' => $this->s->id, 'personal_id' => $this->p->id, 'amount' => 10, 'due_date' => $hoje, 'paid_at' => $hoje, 'status' => 'paid', 'payment_method' => 'pix', 'notes' => 'Elástico']);

        $total = fn (array $f) => (float) $this->get(route('personal.financial.reports', $f))->assertOk()->viewData('totalRecebido');
        $this->assertSame(330.0, $total([]));
        $this->assertSame(200.0, $total(['plan_id' => 'planos']));
        $this->assertSame(200.0, $total(['plan_id' => $plan->id]));
        $this->assertSame(120.0, $total(['plan_id' => 'servicos']));
        $this->assertSame(40.0, $total(['plan_id' => 's' . $aula->id]));
        $this->assertSame(80.0, $total(['plan_id' => 'servicos', 'method' => 'dinheiro']));
        $this->assertSame(10.0, $total(['plan_id' => 'avulso']));
        $this->assertSame(330.0, $total(['plan_id' => 'xyz']));

        $labels = $this->get(route('personal.financial.reports'))->viewData('porPlano')->pluck('label')->all();
        $this->assertSame(['Consultoria', 'Avaliação', 'Aula avulsa', 'Outros avulsos'], $labels);
        $this->get(route('personal.financial.reports.export-pdf', ['plan_id' => 'servicos']))->assertOk();
        $this->get(route('personal.financial.reports.export-excel', ['plan_id' => 's' . $aula->id]))->assertOk();
    }
}
