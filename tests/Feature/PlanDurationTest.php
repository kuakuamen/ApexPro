<?php

namespace Tests\Feature;

use App\Models\FinancialPlan;
use App\Models\Payment;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\StudentPlan;
use App\Models\User;
use App\Services\ApexPay\AsaasGateway;
use App\Support\BillingDigest;
use App\Support\StudentBilling;
use App\Support\StudentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Duração do plano: renova sozinho, uma vez só (aula avulsa) ou prazo definido. Quando acaba, não gera dívida. */
class PlanDurationTest extends TestCase
{
    use RefreshDatabase;

    private User $p;

    private User $s;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-12-15 10:00:00');
        $this->p = User::factory()->create(['role' => 'personal', 'name' => 'Eduardo Luiz', 'is_active' => true, 'max_students' => 0, 'phone' => '45999990000']);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subYear(), 'expires_at' => now()->addYears(3)]);
        $this->s = User::factory()->create(['role' => 'aluno', 'name' => 'Ana Paula', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $this->s->id, 'type' => 'personal']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function plan(?int $cycles, array $o = []): FinancialPlan
    {
        return FinancialPlan::create($o + ['personal_id' => $this->p->id, 'name' => 'Plano ' . ($cycles ?? 'comum'), 'price' => 40,
            'periodicity' => 'monthly', 'active' => true, 'duration_cycles' => $cycles]);
    }

    private function assign(FinancialPlan $plan, bool $paid = true): StudentPlan
    {
        return StudentBilling::assign($this->p->id, $this->s->id, $plan, ['paid_now' => $paid, 'payment_method' => 'pix'])->fresh();
    }

    private function open(StudentPlan $sp)
    {
        return Payment::where('student_plan_id', $sp->id)->whereIn('status', ['pending', 'overdue'])->orderBy('due_date');
    }

    private function pay(Payment $p): void
    {
        $this->actingAs($this->p)->patch(route('personal.financial.payments.mark-paid', $p), ['payment_method' => 'pix'])->assertSessionHas('success');
    }

    private function situation(): array
    {
        return StudentStatus::forPersonal($this->p)[$this->s->id];
    }

    public function test_formulario_salva_a_duracao_e_editar_sem_o_campo_nao_muda(): void
    {
        $this->actingAs($this->p);
        $this->get(route('personal.financial.plans.create'))->assertOk()->assertSee('Duração do plano')->assertDontSee('Uma vez só')->assertSee('Prazo definido')->assertSee('Serviços');

        $base = ['name' => 'Aula avulsa', 'price' => '40,00', 'periodicity' => 'monthly'];
        $this->post(route('personal.financial.plans.store'), $base + ['duration_cycles' => '1'])->assertSessionHasNoErrors();
        $plan = FinancialPlan::latest('id')->first();
        $this->assertSame(1, (int) $plan->duration_cycles);
        $this->get(route('personal.financial.plans'))->assertOk()->assertSee('uma vez só, vale por 1 mês');

        $this->put(route('personal.financial.plans.update', $plan), $base)->assertSessionHasNoErrors();
        $this->assertSame(1, (int) $plan->fresh()->duration_cycles);
        $this->put(route('personal.financial.plans.update', $plan), $base + ['duration_cycles' => '3'])->assertSessionHasNoErrors();
        $this->assertSame('por mês, durante 3 meses', $plan->fresh()->periodText());
        $this->put(route('personal.financial.plans.update', $plan), $base + ['duration_cycles' => ''])->assertSessionHasNoErrors();
        $this->assertNull($plan->fresh()->duration_cycles);
        $this->put(route('personal.financial.plans.update', $plan), $base + ['duration_cycles' => '99'])->assertSessionHasErrors('duration_cycles');

        $this->post(route('personal.financial.plans.store'), $base)->assertSessionHasNoErrors();
        $this->assertNull(FinancialPlan::latest('id')->first()->duration_cycles);
    }

    public function test_plano_comum_continua_renovando(): void
    {
        $sp = $this->assign($this->plan(null));
        $this->assertSame(1, $this->open($sp)->count());
        Carbon::setTestNow('2027-01-15 10:00:00');
        $this->pay($this->open($sp)->first());
        $this->assertSame('2027-02-15', $this->open($sp)->first()->due_date->toDateString());
        $this->assertNull($sp->fresh()->charges_left);
        $this->assertNull($sp->fresh()->endsOn());
    }

    public function test_uma_vez_so_nao_gera_segunda_cobranca_nem_divida(): void
    {
        $sp = $this->assign($this->plan(1));
        $this->assertSame(1, Payment::count());
        $this->assertSame('2027-01-15', $sp->endsOn()->toDateString());
        $this->assertSame(['ativo', 'Plano termina 15/01'], [$this->situation()['status'], $this->situation()['detail']]);

        // No dia em que termina não vira "vence hoje" para ninguém
        Carbon::setTestNow('2027-01-15 10:00:00');
        $this->assertCount(0, BillingDigest::items($this->p));
        $this->actingAs($this->p)->get(route('personal.financial.dashboard'))->assertOk()->assertSee('Nenhum vencimento nos próximos 7 dias');
        $this->actingAs($this->s)->get(route('student.dashboard'))->assertOk()->assertDontSee('Pagar agora');

        // No dia seguinte: inativo, travado e sem dever nada
        Carbon::setTestNow('2027-01-16 10:00:00');
        $this->assertSame(['payments_overdue' => 0, 'blocked' => 0, 'charges_created' => 0], StudentPlan::applyOverdueRules());
        $this->actingAs($this->p)->post(route('personal.financial.generate'));
        $this->assertSame(1, Payment::count());
        $this->assertSame(['inativo', 'Plano terminou em 15/01'], [$this->situation()['status'], $this->situation()['detail']]);
        $this->assertTrue($sp->fresh()->locksTraining());
        $this->actingAs($this->s)->get(route('student.dashboard'))->assertOk()
            ->assertSee('terminou dia 15/01')->assertSee('Falar com Eduardo')->assertDontSee('Pagar agora')->assertDontSee('venceu dia');
        $this->get(route('student.financial'))->assertOk()->assertSee('Terminou em')->assertDontSee('Atrasado');
        $this->actingAs($this->p)->get(route('personal.students.show', $this->s))->assertOk()->assertSee('Terminou');
        $this->get(route('personal.students.edit', $this->s))->assertOk();
    }

    public function test_uma_vez_so_paga_depois_e_estorno(): void
    {
        $sp = $this->assign($this->plan(1), false);
        $first = $this->open($sp)->sole();
        $this->pay($first);
        $this->assertSame([0, '2027-01-15', 1], [$sp->fresh()->charges_left, $sp->fresh()->due_date->toDateString(), Payment::count()]);

        StudentBilling::reverse($first->fresh());
        $this->assertSame([1, '2026-12-15'], [$sp->fresh()->charges_left, $sp->fresh()->due_date->toDateString()]);
        $this->pay($first->fresh());
        $this->assertSame([0, '2027-01-15', 1], [$sp->fresh()->charges_left, $sp->fresh()->due_date->toDateString(), Payment::count()]);
    }

    public function test_prazo_definido_cobra_so_o_combinado(): void
    {
        $sp = $this->assign($this->plan(3));
        $this->assertSame('2027-03-15', $sp->endsOn()->toDateString());

        Carbon::setTestNow('2027-01-15 10:00:00');
        $this->assertCount(1, BillingDigest::items($this->p));
        $this->pay($this->open($sp)->sole());
        // A última vence e atrasa: vale a regra normal de bloqueio
        Carbon::setTestNow('2027-02-17 10:00:00');
        $this->assertSame('bloqueado', $this->situation()['status']);
        Carbon::setTestNow('2027-02-18 10:00:00');
        $this->pay($this->open($sp)->sole());

        $sp->refresh();
        $this->assertSame([0, '2027-03-15', 'active'], [$sp->charges_left, $sp->due_date->toDateString(), $sp->status]);
        $this->assertSame(3, Payment::where('status', 'paid')->count());
        $this->assertSame(0, $this->open($sp)->count());
        $this->assertSame('ativo', $this->situation()['status']);
        Carbon::setTestNow('2027-03-16 10:00:00');
        $this->assertSame('inativo', $this->situation()['status']);
    }

    public function test_editar_o_plano_nao_muda_quem_ja_esta_nele(): void
    {
        $plan = $this->plan(null);
        $sp = $this->assign($plan);
        $plan->update(['duration_cycles' => 1]);
        Carbon::setTestNow('2027-01-15 10:00:00');
        $this->pay($this->open($sp)->sole());
        $this->assertSame(1, $this->open($sp)->count());
    }

    public function test_trocar_de_plano_nos_dois_sentidos(): void
    {
        $sp = $this->assign($this->plan(1));
        $comum = $this->plan(null, ['price' => 200]);
        Carbon::setTestNow('2027-01-20 10:00:00');
        StudentBilling::change($sp, $comum, null, '2027-01-15'); // o formulário manda a data antiga
        $this->assertSame([null, '2027-01-20'], [$sp->fresh()->charges_left, $sp->fresh()->due_date->toDateString()]);
        $this->assertSame(200.0, (float) $this->open($sp)->sole()->amount);
        $this->assertSame('ativo', $this->situation()['status']);

        StudentBilling::change($sp->fresh('financialPlan'), $this->plan(1, ['name' => 'Avulsa 2']), null, '2027-01-20');
        $this->assertSame(1, $sp->fresh()->charges_left);
        $this->pay($this->open($sp)->sole());
        $this->assertSame(0, $this->open($sp)->count());
        $this->assertSame('2027-02-20', $sp->fresh()->endsOn()->toDateString());
    }

    public function test_cartao_automatico_so_em_plano_que_renova(): void
    {
        config(['apexpay.min_charge' => 5]);
        $this->assertFalse(AsaasGateway::supports($this->assign($this->plan(3))->load('financialPlan')));
        $this->assertFalse(AsaasGateway::supports($this->assign($this->plan(1))->load('financialPlan')));
        $this->assertTrue(AsaasGateway::supports($this->assign($this->plan(null))->load('financialPlan')));
    }
}
