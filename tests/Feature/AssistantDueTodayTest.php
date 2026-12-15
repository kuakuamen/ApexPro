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

/** Consultas de cobrança do assessor: sem alunos inativos e sem quem já pagou. */
class AssistantDueTodayTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-token-0123456789abcdef0123456789abcdef';

    private User $personal;
    private FinancialPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.assistant.token' => self::TOKEN]);
        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(10, 30));

        $this->personal = User::factory()->create([
            'role' => 'personal', 'phone' => '(45) 99999-8888', 'is_active' => true, 'max_students' => 50,
        ]);
        ProfessionalSubscription::create([
            'user_id' => $this->personal->id, 'plan_id' => 'plan_starter', 'plan_name' => 'Starter', 'max_students' => 50,
            'price' => 3, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth(),
        ]);
        $this->plan = FinancialPlan::create([
            'personal_id' => $this->personal->id, 'name' => 'Consultoria Pro', 'price' => 199.90,
            'periodicity' => 'monthly', 'active' => true,
        ]);
    }

    private function student(string $name, string $due, bool $active = true, string $status = 'active'): StudentPlan
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => $name, 'is_active' => $active]);
        ProfessionalStudent::create(['professional_id' => $this->personal->id, 'student_id' => $s->id, 'type' => 'personal']);
        $sp = StudentPlan::create([
            'student_id' => $s->id, 'personal_id' => $this->personal->id, 'financial_plan_id' => $this->plan->id,
            'start_date' => '2026-04-15', 'due_date' => $due, 'periodicity' => 'monthly', 'status' => $status,
        ]);
        Payment::create([
            'student_plan_id' => $sp->id, 'student_id' => $s->id, 'personal_id' => $this->personal->id,
            'amount' => 199.90, 'due_date' => $due, 'status' => $due < '2026-12-15' ? 'overdue' : 'pending',
        ]);

        return $sp;
    }

    private function get2(string $path): array
    {
        return $this->withHeaders([
            'Authorization' => 'Bearer ' . self::TOKEN, 'X-Whatsapp-From' => '5545999998888', 'Accept' => 'application/json',
        ])->getJson('/api/assistant/' . $path)->assertOk()->json();
    }

    private function names(array $rows): array
    {
        return collect($rows)->pluck('student')->sort()->values()->all();
    }

    /** Cenário real de 15/12: 2 ativos vencendo hoje, 8 desativados com cobrança aberta hoje e o Bruno, que já pagou. */
    private function scenario(): array
    {
        $flavia = $this->student('Flavia', '2026-12-15');
        $this->student('Wagner', '2026-12-15');
        foreach (range(1, 8) as $n) {
            $this->student("Inativo {$n}", '2026-12-15', false);
        }
        $bruno = $this->student('Bruno', '2026-12-15');
        $pay = Payment::where('student_plan_id', $bruno->id)->first();
        $this->withHeaders(['Authorization' => 'Bearer ' . self::TOKEN, 'X-Whatsapp-From' => '5545999998888'])
            ->patchJson("/api/assistant/financial/payments/{$pay->id}/paid", ['payment_method' => 'pix'])->assertOk();

        return [$flavia, $bruno];
    }

    public function test_vence_hoje_so_ativos_que_nao_pagaram(): void
    {
        [$flavia] = $this->scenario();
        $this->student('Amanha', '2026-12-16');

        $r = $this->get2('financial/due-today');
        $this->assertSame('2026-12-15', $r['date']);
        $this->assertSame(2, $r['count']);
        $this->assertEqualsWithDelta(399.80, $r['total'], 0.001);
        $this->assertSame(['Flavia', 'Wagner'], $this->names($r['students']));
        $this->assertSame(
            Payment::where('student_plan_id', $flavia->id)->value('id'),
            collect($r['students'])->firstWhere('student', 'Flavia')['payment_id']
        );
        $this->assertSame(2, $this->get2('me')['due_today']);
    }

    public function test_pagamentos_por_data_sem_inativos_e_sem_pagos(): void
    {
        [, $bruno] = $this->scenario();

        $this->assertSame(['Flavia', 'Wagner'], $this->names($this->get2('financial/payments?due_date=2026-12-15')['payments']));
        $this->assertSame(['Flavia', 'Wagner'], $this->names($this->get2('financial/payments?status=pending&due_date=2026-12-15')['payments']));
        $this->assertCount(10, $this->get2('financial/payments?due_date=2026-12-15&include_inactive=1')['payments']);
        $this->assertSame(['Bruno'], $this->names($this->get2('financial/payments?status=paid')['payments']));
        // Com o aluno informado vem o histórico completo
        $this->assertCount(2, $this->get2("financial/payments?student_id={$bruno->student_id}")['payments']);
    }

    public function test_resumo_planos_e_contagens_sem_inativos(): void
    {
        $this->scenario();

        $s = $this->get2('financial/summary');
        $this->assertSame(['Flavia', 'Wagner'], $this->names($s['due_next_7_days']));
        $this->assertEqualsWithDelta(399.80, $s['pending'], 0.001);
        $this->assertSame(3, $s['active_students']);
        $this->assertSame(8, $s['inactive_students']);
        $this->assertSame(['Bruno', 'Flavia', 'Wagner'], $this->names($this->get2('financial/student-plans')['student_plans']));
        $this->assertCount(11, $this->get2('financial/student-plans?include_inactive=1')['student_plans']);
        $this->assertSame(2, $this->get2('me')['due_next_7_days']);
    }

    public function test_quinto_dia_sem_pagar_sai_e_bloqueado_continua(): void
    {
        $this->student('Bloqueado', '2026-12-11', true, 'suspended');
        $gone = $this->student('Parou', '2026-12-10', true, 'suspended');

        $this->assertSame(['Bloqueado'], $this->names($this->get2('financial/payments?status=overdue')['payments']));
        $this->assertSame(['Bloqueado'], $this->names($this->get2('financial/student-plans?status=overdue')['student_plans']));
        $this->assertSame(1, $this->get2('financial/summary')['defaulting_students']);
        // Se ele voltar e pagar, a cobrança é achada pelo aluno
        $this->assertCount(1, $this->get2("financial/payments?student_id={$gone->student_id}")['payments']);
    }
}
