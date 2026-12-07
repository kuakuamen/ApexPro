<?php

namespace Tests\Feature;

use App\Models\FinancialPlan;
use App\Models\Payment;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\StudentPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * - "Verificar inadimplência" do painel só mexe nos alunos do personal logado.
 * - Pagamento avulso (sem plano) pelo assistente do WhatsApp.
 */
class FinanceFixesTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-token-0123456789abcdef0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.assistant.token' => self::TOKEN]);
    }

    private function personal(string $phone = '(45) 99999-8888'): User
    {
        $p = User::factory()->create(['role' => 'personal', 'phone' => $phone, 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create([
            'user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth(),
        ]);

        return $p;
    }

    private function student(User $personal, string $name = 'João Miguel'): User
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => $name, 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $personal->id, 'student_id' => $s->id, 'type' => 'personal']);

        return $s;
    }

    private function lateStudentPlan(User $personal, User $student, int $daysLate): StudentPlan
    {
        $plan = FinancialPlan::create(['personal_id' => $personal->id, 'name' => 'Mensal', 'price' => 250, 'periodicity' => 'monthly', 'active' => true]);

        return StudentPlan::create([
            'student_id' => $student->id, 'personal_id' => $personal->id, 'financial_plan_id' => $plan->id,
            'start_date' => now()->subMonths(2)->toDateString(), 'due_date' => now()->subDays($daysLate)->toDateString(),
            'periodicity' => 'monthly', 'status' => 'active',
        ]);
    }

    private function api(): self
    {
        return $this->withHeaders([
            'Authorization' => 'Bearer ' . self::TOKEN,
            'X-Whatsapp-From' => '5545999998888',
            'Accept' => 'application/json',
        ]);
    }

    // ── Verificar inadimplência ────────────────────────────────────────────

    public function test_panel_suspend_check_only_touches_own_students(): void
    {
        $me = $this->personal();
        $other = $this->personal('(45) 98888-7777');

        $mine = $this->lateStudentPlan($me, $this->student($me, 'Meu aluno'), 10);
        $theirs = $this->lateStudentPlan($other, $this->student($other, 'Aluno do outro'), 10);
        $theirPayment = Payment::create([
            'student_plan_id' => $theirs->id, 'student_id' => $theirs->student_id, 'personal_id' => $other->id,
            'amount' => 250, 'due_date' => now()->subDays(10)->toDateString(), 'status' => 'pending',
        ]);

        $this->actingAs($me)->post(route('personal.financial.run-suspend-check'))->assertRedirect();

        $this->assertSame('suspended', $mine->fresh()->status);
        $this->assertSame('active', $theirs->fresh()->status, 'aluno de outro personal não pode ser suspenso');
        $this->assertSame('pending', $theirPayment->fresh()->status);
    }

    // ── Pagamento avulso ───────────────────────────────────────────────────

    public function test_standalone_payment_is_recorded_as_paid_today(): void
    {
        $p = $this->personal();
        $s = $this->student($p);

        $this->api()->postJson('/api/assistant/financial/payments/standalone', [
            'student_id' => $s->id, 'amount' => '150,00', 'payment_method' => 'pix', 'description' => 'Avaliação física',
        ])->assertCreated()
            ->assertJsonPath('payment.standalone', true)
            ->assertJsonPath('payment.status', 'paid')
            ->assertJsonPath('payment.amount', 150)
            ->assertJsonPath('payment.payment_method', 'pix')
            ->assertJsonPath('payment.description', 'Avaliação física')
            ->assertJsonPath('payment.paid_at', today()->format('Y-m-d'));

        $this->assertDatabaseHas('payments', ['student_id' => $s->id, 'personal_id' => $p->id, 'student_plan_id' => null, 'status' => 'paid']);
        $this->assertSame(0, StudentPlan::count(), 'avulso não cria plano');
    }

    public function test_standalone_payment_does_not_change_student_plan(): void
    {
        $p = $this->personal();
        $s = $this->student($p);
        $sp = $this->lateStudentPlan($p, $s, 2);
        $dueBefore = $sp->due_date->format('Y-m-d');

        $this->api()->postJson('/api/assistant/financial/payments/standalone', [
            'student_id' => $s->id, 'amount' => 80, 'payment_method' => 'dinheiro', 'description' => 'Aula extra',
        ])->assertCreated();

        $sp->refresh();
        $this->assertSame($dueBefore, $sp->due_date->format('Y-m-d'));
        $this->assertSame('active', $sp->status);
    }

    public function test_standalone_payment_for_another_personals_student_is_refused(): void
    {
        $this->personal();
        $other = $this->personal('(45) 98888-7777');
        $s = $this->student($other);

        $this->api()->postJson('/api/assistant/financial/payments/standalone', [
            'student_id' => $s->id, 'amount' => 150, 'payment_method' => 'pix', 'description' => 'Avaliação',
        ])->assertNotFound()->assertJsonPath('error', 'student_not_found');

        $this->assertSame(0, Payment::count());
    }

    public function test_standalone_payment_requires_method_when_paid(): void
    {
        $p = $this->personal();
        $s = $this->student($p);

        $this->api()->postJson('/api/assistant/financial/payments/standalone', [
            'student_id' => $s->id, 'amount' => 150, 'description' => 'Avaliação',
        ])->assertStatus(422);

        $this->assertSame(0, Payment::count());
    }

    public function test_pending_standalone_can_be_paid_and_reversed_later(): void
    {
        $p = $this->personal();
        $s = $this->student($p);

        $id = $this->api()->postJson('/api/assistant/financial/payments/standalone', [
            'student_id' => $s->id, 'amount' => 200, 'description' => 'Consultoria pontual',
            'paid' => false, 'due_date' => now()->addDays(5)->toDateString(),
        ])->assertCreated()->assertJsonPath('payment.status', 'pending')->json('payment.id');

        $this->api()->patchJson("/api/assistant/financial/payments/{$id}/paid", ['payment_method' => 'cartao'])
            ->assertOk()->assertJsonPath('payment.status', 'paid')->assertJsonPath('next_payment', null);

        $this->api()->patchJson("/api/assistant/financial/payments/{$id}/reverse")
            ->assertOk()->assertJsonPath('payment.status', 'pending');

        $this->assertSame(1, Payment::count(), 'avulso não gera próxima cobrança');
    }

    public function test_panel_lists_standalone_payment_as_avulso(): void
    {
        $p = $this->personal();
        $s = $this->student($p);
        Payment::create([
            'student_plan_id' => null, 'student_id' => $s->id, 'personal_id' => $p->id, 'amount' => 150,
            'due_date' => today(), 'paid_at' => today(), 'status' => 'paid', 'payment_method' => 'pix', 'notes' => 'Avaliação física',
        ]);

        $this->actingAs($p)->get(route('personal.financial.payments', ['tab' => 'paid']))
            ->assertOk()->assertSee('Avulso · Avaliação física');
    }
}
