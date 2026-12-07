<?php

namespace Tests\Feature;

use App\Models\FinancialPlan;
use App\Models\Payment;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\StudentPlan;
use App\Models\User;
use App\Support\MonthRevenue;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Card de faturamento do mês na tela inicial do personal. */
class MonthRevenueTest extends TestCase
{
    use RefreshDatabase;

    public function test_faturamento_do_mes_e_card_com_olhinho(): void
    {
        $this->withoutVite();
        Carbon::setTestNow('2026-12-15 10:00:00');
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $s = User::factory()->create(['role' => 'aluno', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);
        $fp = FinancialPlan::create(['personal_id' => $p->id, 'name' => 'Mensal', 'price' => 250, 'periodicity' => 'monthly', 'active' => true]);
        $sp = StudentPlan::create(['student_id' => $s->id, 'personal_id' => $p->id, 'financial_plan_id' => $fp->id,
            'start_date' => '2026-10-01', 'due_date' => '2026-12-20', 'periodicity' => 'monthly', 'status' => 'active']);
        $pay = fn ($amount, $status, $due, $paid = null) => Payment::create(['student_plan_id' => $sp->id, 'student_id' => $s->id,
            'personal_id' => $p->id, 'amount' => $amount, 'status' => $status, 'due_date' => $due, 'paid_at' => $paid]);

        $pay(300, 'paid', '2026-12-05', '2026-12-05');   // recebido no mês
        $pay(200, 'paid', '2026-12-10', '2026-12-10');   // recebido no mês
        $pay(250, 'pending', '2026-12-20');              // ainda vai entrar
        $pay(100, 'pending', '2026-12-08');              // atrasado no mês
        $pay(400, 'paid', '2026-11-10', '2026-11-10');   // mês passado até o dia 15
        $pay(999, 'paid', '2026-11-25', '2026-11-25');   // mês passado depois do dia 15 (não conta)

        $r = MonthRevenue::for($p);
        $this->assertSame('Dezembro', $r['month']);
        $this->assertEquals(500, $r['received']);
        $this->assertEquals(250, $r['to_receive']);
        $this->assertEquals(100, $r['late']);
        $this->assertEquals(400, $r['prev_so_far']);
        $this->assertSame(25, $r['diff']);
        $this->assertSame(59, $r['pct']);

        // Frase do dia: muda de um dia para o outro e não depende de IA
        $this->assertContains($r['message'][1], MonthRevenue::PHRASES);
        $this->assertNotSame(MonthRevenue::phraseOfDay($p, Carbon::parse('2026-12-15')), MonthRevenue::phraseOfDay($p, Carbon::parse('2026-12-16')));
        $this->assertSame(MonthRevenue::phraseOfDay($p, Carbon::parse('2026-12-15 08:00')), MonthRevenue::phraseOfDay($p, Carbon::parse('2026-12-15 22:00')));
        $this->actingAs($p)->get(route('personal.dashboard'))->assertOk()
            ->assertSee('Faturamento de Dezembro')->assertSee('R$ 500,00')
            ->assertSee('Mostrar ou esconder valores')->assertDontSee('Ainda vai entrar este mês')->assertDontSee('Atrasado neste mês')->assertSee('apx-hide-money', false);

        Carbon::setTestNow();
    }
}
