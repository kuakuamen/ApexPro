<?php

namespace Tests\Feature;

use App\Models\FinancialPlan;
use App\Models\Payment;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\StudentPlan;
use App\Models\User;
use App\Support\StudentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Lista de alunos: Ativos (em dia) / Bloqueados (venceu) / Inativos (a partir do 5º dia sem pagamento).
 * Ex.: vence dia 15 → dia 15 ativo, dia 16 bloqueado (sem acesso), dia 20 inativo.
 */
class StudentStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function personal(): User
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create([
            'user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addYear(),
        ]);

        return $p;
    }

    private function studentWithPlan(User $p, string $name, string $due): array
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => $name, 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);
        $plan = FinancialPlan::firstOrCreate(['personal_id' => $p->id, 'name' => 'Mensal'], ['price' => 200, 'periodicity' => 'monthly', 'active' => true]);
        $sp = StudentPlan::create([
            'student_id' => $s->id, 'personal_id' => $p->id, 'financial_plan_id' => $plan->id,
            'start_date' => '2026-11-15', 'due_date' => $due, 'periodicity' => 'monthly', 'status' => 'active',
        ]);
        $payment = Payment::create([
            'student_plan_id' => $sp->id, 'student_id' => $s->id, 'personal_id' => $p->id,
            'amount' => 200, 'due_date' => $due, 'status' => 'pending',
        ]);

        return [$s, $sp, $payment];
    }

    private function statusOn(string $day, User $p, User $s): string
    {
        Carbon::setTestNow(Carbon::parse($day . ' 09:00'));

        return StudentStatus::forStudents($p, collect([$s->fresh()]))[$s->id]['status'];
    }

    public function test_due_on_15_is_active_then_blocked_then_inactive(): void
    {
        Carbon::setTestNow('2026-12-10 09:00');
        $p = $this->personal();
        [$s] = $this->studentWithPlan($p, 'João', '2026-12-15');

        $this->assertSame('ativo', $this->statusOn('2026-12-15', $p, $s));
        $this->assertSame('bloqueado', $this->statusOn('2026-12-16', $p, $s));
        $this->assertSame('bloqueado', $this->statusOn('2026-12-19', $p, $s));
        $this->assertSame('inativo', $this->statusOn('2026-12-20', $p, $s));
    }

    public function test_nightly_rule_blocks_access_the_day_after_due_and_payment_releases(): void
    {
        Carbon::setTestNow('2026-12-15 09:00');
        $p = $this->personal();
        [$s, $sp, $payment] = $this->studentWithPlan($p, 'Maria', '2026-12-15');

        StudentPlan::applyOverdueRules();
        $this->assertSame('active', $sp->fresh()->status, 'no dia do vencimento ainda não bloqueia');

        Carbon::setTestNow('2026-12-16 00:00');
        $this->artisan('financial:suspend-overdue')->assertSuccessful();
        $this->assertSame('suspended', $sp->fresh()->status);
        $this->assertSame('overdue', $payment->fresh()->status);

        // aluno bloqueado não entra
        $this->actingAs($s)->get(route('workouts.index'))->assertRedirect(route('student.locked')); // entra no app, treino travado

        // personal dá baixa → volta a ativo
        $this->actingAs($p)->patch(route('personal.financial.payments.mark-paid', $payment), ['payment_method' => 'pix'])->assertRedirect();
        $this->assertSame('active', $sp->fresh()->status);
        $this->assertSame('ativo', $this->statusOn('2026-12-16', $p, $s));
    }

    public function test_students_page_shows_three_tabs_with_counts(): void
    {
        Carbon::setTestNow('2026-12-20 09:00');
        $p = $this->personal();
        $this->studentWithPlan($p, 'Em Dia', '2026-12-28');
        $this->studentWithPlan($p, 'Venceu Ontem', '2026-12-19');
        $this->studentWithPlan($p, 'Sumiu', '2026-12-10');
        $semPlano = User::factory()->create(['role' => 'aluno', 'name' => 'Sem Plano', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $semPlano->id, 'type' => 'personal']);

        $res = $this->actingAs($p)->get(route('personal.students.index'))->assertOk();
        $statuses = $res->viewData('statuses');
        $this->assertSame(['ativo' => 2, 'bloqueado' => 1, 'inativo' => 1], $res->viewData('counts'));
        $res->assertSee('Venceu 19/12 · inativo em 4 dia(s)')->assertSee('Sem pagamento desde 10/12')->assertSee('Sem plano no financeiro');
        $this->assertSame('ativo', $statuses[$semPlano->id]['status']);

        $this->actingAs($p)->get(route('personal.dashboard'))->assertOk()->assertSee('1 bloqueados · 1 inativos');
    }

    public function test_inactive_on_5th_day_and_payment_brings_back_to_active(): void
    {
        Carbon::setTestNow('2026-12-10 09:00');
        $p = $this->personal();
        [$s, $sp, $payment] = $this->studentWithPlan($p, 'Volta', '2026-12-10');

        $this->assertSame('bloqueado', $this->statusOn('2026-12-14', $p, $s));

        Carbon::setTestNow('2026-12-15 00:00');
        $this->artisan('financial:suspend-overdue')->assertSuccessful();
        $this->assertSame('inativo', $this->statusOn('2026-12-15', $p, $s));

        $fin = $this->actingAs($p)->get(route('personal.financial.dashboard'))->assertOk();
        $this->assertSame(0, $fin->viewData('alunosBloqueados'));
        $this->assertSame(1, $fin->viewData('alunosInativos'));
        $fin->assertSee('1 inativo por falta de pagamento');

        // aluno inativo não entra no app
        $this->actingAs($s)->get(route('workouts.index'))->assertRedirect(route('student.locked')); // entra no app, treino travado

        // personal lança o pagamento → volta para ativos
        $this->actingAs($p)->patch(route('personal.financial.payments.mark-paid', $payment->fresh()), ['payment_method' => 'pix'])->assertRedirect();
        $this->assertSame('active', $sp->fresh()->status);
        $this->assertSame('ativo', $this->statusOn('2026-12-15', $p, $s));
        $this->assertTrue($s->fresh()->is_active);
    }

    public function test_student_who_stopped_in_may_and_returns_in_august_is_active_with_one_payment(): void
    {
        Carbon::setTestNow('2026-05-01 09:00');
        $p = $this->personal();
        [$s, $sp, $payment] = $this->studentWithPlan($p, 'Sumido', '2026-05-10');

        // parou de pagar: meses depois continua inativo
        Carbon::setTestNow('2026-08-15 00:00');
        $this->artisan('financial:suspend-overdue')->assertSuccessful();
        $this->assertSame('inativo', $this->statusOn('2026-08-15', $p, $s));

        // voltou em agosto: o personal lança só o pagamento de agora
        $this->actingAs($p)->patch(route('personal.financial.payments.mark-paid', $payment->fresh()), ['payment_method' => 'pix'])
            ->assertRedirect()->assertSessionHas('success', fn ($m) => str_contains($m, '15/09/2026'));

        $this->assertSame('2026-09-15', $sp->fresh()->due_date->toDateString());
        $this->assertSame(1, Payment::where('student_plan_id', $sp->id)->where('status', 'pending')->whereDate('due_date', '2026-09-15')->count());

        // a rotina da noite seguinte não bloqueia de novo
        Carbon::setTestNow('2026-08-16 00:00');
        $this->artisan('financial:suspend-overdue')->assertSuccessful();
        $this->assertSame('active', $sp->fresh()->status);
        $this->assertSame('ativo', $this->statusOn('2026-08-16', $p, $s));
        $this->actingAs($s)->get(route('student.dashboard'))->assertOk();
    }

    public function test_paying_a_few_days_late_keeps_the_normal_due_day(): void
    {
        Carbon::setTestNow('2026-12-10 09:00');
        $p = $this->personal();
        [$s, $sp, $payment] = $this->studentWithPlan($p, 'Atrasou Pouco', '2026-12-10');

        Carbon::setTestNow('2026-12-14 10:00');
        $this->actingAs($p)->patch(route('personal.financial.payments.mark-paid', $payment), ['payment_method' => 'pix'])->assertRedirect();

        $this->assertSame('2027-01-10', $sp->fresh()->due_date->toDateString(), 'quem atrasou poucos dias continua vencendo no mesmo dia');
    }

    public function test_manually_deactivated_student_is_inactive(): void
    {
        Carbon::setTestNow('2026-12-10 09:00');
        $p = $this->personal();
        [$s] = $this->studentWithPlan($p, 'Pausado', '2026-12-28');
        $s->update(['is_active' => false]);

        $this->assertSame('inativo', $this->statusOn('2026-12-10', $p, $s));
    }
}
