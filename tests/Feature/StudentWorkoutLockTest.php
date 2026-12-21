<?php

namespace Tests\Feature;

use App\Models\FinancialPlan;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\StudentPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Treino travado de quem não pagou: aviso antes, "Pagar agora" com Pix, regra do personal e exceção por aluno. */
class StudentWorkoutLockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-12-14 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function scenario(string $due, string $status = 'active', array $personal = []): array
    {
        $p = User::factory()->create(['role' => 'personal', 'name' => 'Eduardo Luiz', 'is_active' => true, 'max_students' => 0, 'pix_key' => 'pix@apex.test'] + $personal);
        ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $plan = FinancialPlan::create(['personal_id' => $p->id, 'name' => 'Consultoria', 'price' => 199.90, 'periodicity' => 'monthly', 'active' => true]);
        $s = User::factory()->create(['role' => 'aluno', 'name' => 'Ana Paula']);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);
        $sp = StudentPlan::create(['student_id' => $s->id, 'personal_id' => $p->id, 'financial_plan_id' => $plan->id,
            'start_date' => '2026-11-01', 'due_date' => $due, 'periodicity' => 'monthly', 'status' => $status]);

        return [$p, $s, $sp];
    }

    public function test_aviso_antes_de_vencer_com_pagar_agora_e_pix(): void
    {
        [, $s] = $this->scenario('2026-12-16');

        $this->actingAs($s)->get(route('student.dashboard'))->assertOk()
            ->assertSee('Sua mensalidade vence dia 16/12')
            ->assertSee('Pagar agora')
            ->assertSee('pix@apex.test')
            ->assertSee('Eduardo confirma')
            ->assertDontSee('Já paguei');
    }

    public function test_sem_aviso_longe_do_vencimento(): void
    {
        [, $s] = $this->scenario('2026-12-30');

        $this->actingAs($s)->get(route('student.dashboard'))->assertOk()->assertDontSee('Pagar agora');
    }

    public function test_bloqueado_entra_no_app_mas_treino_fica_travado(): void
    {
        [, $s] = $this->scenario('2026-12-10', 'suspended');

        $this->actingAs($s)->get(route('student.dashboard'))->assertOk()
            ->assertSee('Seu treino está esperando por você')
            ->assertSee('em breve seu treino será liberado por Eduardo');
        $this->actingAs($s)->get(route('workouts.index'))->assertRedirect(route('student.locked'));
        $this->actingAs($s)->get(route('student.locked'))->assertOk()->assertSee('Treino e dieta travados');
        $this->actingAs($s)->get(route('student.profile'))->assertOk();
    }

    public function test_dieta_trava_junto_com_o_treino_e_libera_com_a_baixa(): void
    {
        [$p, $s, $sp] = $this->scenario('2026-12-14'); // vence hoje: tudo liberado
        $diet = \App\Models\DietPlan::forceCreate(['student_id' => $s->id, 'nutritionist_id' => $p->id, 'name' => 'Dieta Verao', 'is_active' => true]);
        $this->actingAs($s)->get(route('diets.index'))->assertOk();
        $this->actingAs($s)->get(route('student.dashboard'))->assertOk()->assertSee('Dieta Verao');

        // dia seguinte bloqueia; no 5º dia (inativo) continua travado
        foreach (['2026-12-15', '2026-12-19'] as $dia) {
            Carbon::setTestNow($dia . ' 10:00:00');
            $this->actingAs($s)->get(route('diets.index'))->assertRedirect(route('student.locked'));
            $this->actingAs($s)->get(route('diets.show', $diet))->assertRedirect(route('student.locked'));
            $this->actingAs($s)->get(route('diets.pdf', $diet))->assertRedirect(route('student.locked'));
            $this->actingAs($s)->post(route('student.diet.checkin'), ['answer' => 'tudo'])->assertRedirect(route('student.locked'));
            $this->actingAs($s)->get(route('student.dashboard'))->assertOk()->assertDontSee('Dieta Verao')->assertDontSee('Como foi sua dieta hoje?');
        }
        $this->actingAs($p)->get(route('diets.show', $diet))->assertOk(); // o personal continua vendo

        $sp->update(['status' => 'active', 'due_date' => '2027-01-14']);
        $this->actingAs($s->fresh())->get(route('diets.index'))->assertOk();
    }

    public function test_regra_padrao_trava_no_dia_seguinte(): void
    {
        [, , $sp] = $this->scenario('2026-12-13');

        StudentPlan::applyOverdueRules();

        $this->assertSame('suspended', $sp->fresh()->status);
    }

    public function test_tolerancia_do_personal(): void
    {
        [, $s, $sp] = $this->scenario('2026-12-12', 'active', ['block_after_days' => 3]);

        StudentPlan::applyOverdueRules();
        $this->assertSame('active', $sp->fresh()->status); // 2 dias, tolerância de 3
        $this->actingAs($s)->get(route('student.dashboard'))->assertSee('Sua mensalidade venceu dia 12/12');

        Carbon::setTestNow('2026-12-16 10:00:00');
        StudentPlan::applyOverdueRules();
        $this->assertSame('suspended', $sp->fresh()->status); // 4 dias
    }

    public function test_nunca_travar_do_personal_e_do_aluno(): void
    {
        [, , $sp] = $this->scenario('2026-12-10', 'active', ['block_students' => false]);
        StudentPlan::applyOverdueRules();
        $this->assertSame('active', $sp->fresh()->status);

        [$p2, $s2, $sp2] = $this->scenario('2026-12-10');
        $this->actingAs($p2)->patch(route('personal.students.never-block', $s2))->assertRedirect();
        $this->assertTrue($sp2->fresh()->never_block);
        StudentPlan::applyOverdueRules();
        $this->assertNotSame('suspended', $sp2->fresh()->status);
    }

    public function test_personal_escolhe_a_regra_no_financeiro(): void
    {
        [$p, , $sp] = $this->scenario('2026-12-10', 'suspended');

        $this->actingAs($p)->post(route('personal.financial.block-settings'), ['block' => '3'])->assertRedirect();
        $this->assertSame(3, (int) $p->fresh()->block_after_days);

        $this->actingAs($p)->post(route('personal.financial.block-settings'), ['block' => 'never'])->assertRedirect();
        $this->assertFalse((bool) $p->fresh()->block_students);
        $this->assertSame('overdue', $sp->fresh()->status); // liberou quem estava travado
    }
}
