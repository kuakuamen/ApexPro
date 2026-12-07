<?php

namespace Tests\Feature;

use App\Models\BodyMeasurement;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Página do aluno: tema claro e aba Evolução. */
class StudentProfileEvolutionTest extends TestCase
{
    use RefreshDatabase;

    private User $p;
    private User $s;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->s = User::factory()->create(['role' => 'aluno', 'name' => 'Lucas Teste', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $this->s->id, 'type' => 'personal']);
    }

    private function measure(int $daysAgo, float $weight, float $fat, float $waist): void
    {
        BodyMeasurement::forceCreate(['student_id' => $this->s->id, 'professional_id' => $this->p->id,
            'date' => now()->subDays($daysAgo)->toDateString(), 'weight' => $weight, 'height' => 1.78, 'body_fat' => $fat, 'waist' => $waist]);
    }

    public function test_aba_evolucao_mostra_numeros_e_comparativo(): void
    {
        $this->measure(60, 84.6, 22.4, 92);
        $this->measure(5, 82.1, 19.8, 88.5);

        $this->actingAs($this->p)->get(route('personal.students.show', $this->s))
            ->assertOk()
            ->assertSee('stu-lt', false)
            ->assertSee('Evolução de Lucas')
            ->assertSee('82,1')
            ->assertSee('−2,5')
            ->assertSee('Comparativo de medidas')
            ->assertSee('Mapa de medidas')
            ->assertSee(route('personal.evolution.export-pdf', $this->s), false);
    }

    public function test_aba_evolucao_sem_avaliacoes_convida_a_registrar(): void
    {
        $this->actingAs($this->p)->get(route('personal.students.show', $this->s))
            ->assertOk()
            ->assertSee('Ainda sem avaliações')
            ->assertSee(route('personal.measurements.create', $this->s), false)
            ->assertDontSee('Comparativo de medidas');
    }
    public function test_escolher_as_datas_comparadas(): void
    {
        $this->measure(90, 86.0, 24.0, 95);
        $this->measure(60, 84.6, 22.4, 92);
        $this->measure(5, 82.1, 19.8, 88.5);
        $ids = BodyMeasurement::orderBy('date')->pluck('id');

        // padrão: anterior → última (84,6 → 82,1)
        $this->actingAs($this->p)->get(route('personal.students.show', $this->s) . '?aba=evolucao')
            ->assertOk()->assertSee('Comparar avaliações')->assertSee('−2,5')->assertSee('Anterior → última');

        // primeira → última (86,0 → 82,1) e o PDF segue as mesmas datas
        $this->actingAs($this->p)->get(route('personal.students.show', $this->s) . "?aba=evolucao&de={$ids[0]}&ate={$ids[2]}")
            ->assertOk()->assertSee('−3,9')
            ->assertSee(route('personal.evolution.export-pdf', [$this->s, 'from' => $ids[0], 'to' => $ids[2]]));
    }

    public function test_aba_plano_troca_com_motivo_e_guarda_historico(): void
    {
        $dois = \App\Models\FinancialPlan::create(['personal_id' => $this->p->id, 'name' => 'Personal 2x', 'price' => 380, 'periodicity' => 'monthly', 'active' => true]);
        $tres = \App\Models\FinancialPlan::create(['personal_id' => $this->p->id, 'name' => 'Personal 3x', 'price' => 500, 'periodicity' => 'monthly', 'active' => true]);
        \App\Support\StudentBilling::assign($this->p->id, $this->s->id, $dois, ['paid_now' => true]);

        $this->actingAs($this->p)->get(route('personal.students.show', $this->s) . '?aba=plano')
            ->assertOk()->assertSee('Mudar plano')->assertSee('Motivo')->assertSee('Personal 2x');

        $this->actingAs($this->p)->put(route('personal.students.plan.update', $this->s), [
            'plan_id' => $tres->id, 'plan_price' => '450,00', 'plan_reason' => 'Passou para 3x por semana',
        ])->assertRedirect(route('personal.students.show', ['student' => $this->s, 'aba' => 'plano']));

        $sp = \App\Support\StudentBilling::current($this->p->id, $this->s->id);
        $this->assertSame($tres->id, $sp->financial_plan_id);
        $this->assertEquals(450, $sp->amount());
        $this->assertDatabaseHas('student_plan_changes', ['student_id' => $this->s->id, 'action' => 'trocou',
            'from_plan' => 'Personal 2x', 'to_plan' => 'Personal 3x', 'reason' => 'Passou para 3x por semana']);

        $this->actingAs($this->p)->get(route('personal.students.show', $this->s) . '?aba=plano')
            ->assertSee('Troca de plano')->assertSee('Passou para 3x por semana');

        // encerrar, com motivo
        $this->actingAs($this->p)->put(route('personal.students.plan.update', $this->s), ['plan_id' => '', 'plan_reason' => 'Parou de treinar'])->assertRedirect();
        $this->assertNull(\App\Support\StudentBilling::current($this->p->id, $this->s->id));
        $this->assertDatabaseHas('student_plan_changes', ['action' => 'encerrou', 'reason' => 'Parou de treinar']);
    }

    public function test_aba_plano_nao_aceita_plano_de_outro_personal(): void
    {
        $outro = User::factory()->create(['role' => 'personal']);
        $plano = \App\Models\FinancialPlan::create(['personal_id' => $outro->id, 'name' => 'Alheio', 'price' => 100, 'periodicity' => 'monthly', 'active' => true]);

        $this->actingAs($this->p)->from(route('personal.students.show', $this->s) . '?aba=plano')
            ->put(route('personal.students.plan.update', $this->s), ['plan_id' => $plano->id])
            ->assertSessionHasErrors('plan_id');
        $this->assertDatabaseCount('student_plan_changes', 0);
    }
}
