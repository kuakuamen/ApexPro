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

/** Tela inicial: "Pagamentos atrasados" não conta quem já passou para Inativos (5+ dias sem pagar). */
class DashboardOverdueInactiveTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_aluno_inativo_sai_dos_pagamentos_atrasados(): void
    {
        $this->withoutVite();
        Carbon::setTestNow('2026-12-14 10:00:00');
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $plan = FinancialPlan::create(['personal_id' => $p->id, 'name' => 'Consultoria', 'price' => 199.90, 'periodicity' => 'monthly', 'active' => true]);
        $mk = function (string $name, string $due, float $amount) use ($p, $plan) {
            $s = User::factory()->create(['role' => 'aluno', 'name' => $name]);
            ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);
            $sp = StudentPlan::create(['student_id' => $s->id, 'personal_id' => $p->id, 'financial_plan_id' => $plan->id,
                'start_date' => '2026-11-01', 'due_date' => $due, 'periodicity' => 'monthly', 'status' => 'suspended']);
            Payment::forceCreate(['student_id' => $s->id, 'personal_id' => $p->id, 'student_plan_id' => $sp->id,
                'amount' => $amount, 'due_date' => $due, 'status' => 'overdue']);
        };
        $mk('Inativa Seis Dias', '2026-12-08', 199.90);   // 6 dias: inativa
        $mk('Bloqueado Dois Dias', '2026-12-12', 150.00); // 2 dias: ainda conta

        $res = $this->actingAs($p)->get(route('personal.dashboard'))->assertOk();
        $this->assertSame(1, $res->viewData('overduePaymentsCount'));
        $this->assertEqualsWithDelta(150.0, $res->viewData('overduePaymentsTotal'), 0.001);
    }
}
