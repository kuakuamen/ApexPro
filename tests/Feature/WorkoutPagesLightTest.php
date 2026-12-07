<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Models\WorkoutDay;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Telas de treino do personal no tema claro (lista e treino por dentro). A visão do aluno continua a mesma. */
class WorkoutPagesLightTest extends TestCase
{
    use RefreshDatabase;

    private User $p;
    private User $ana;
    private User $bia;
    private WorkoutPlan $plan;
    private WorkoutDay $dayA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->ana = User::factory()->create(['role' => 'aluno', 'name' => 'Ana Souza', 'is_active' => true]);
        $this->bia = User::factory()->create(['role' => 'aluno', 'name' => 'Bia Lima', 'is_active' => true]);
        foreach ([$this->ana, $this->bia] as $s) {
            ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $s->id, 'type' => 'personal']);
        }

        $this->plan = WorkoutPlan::create(['student_id' => $this->ana->id, 'personal_id' => $this->p->id, 'name' => 'Hipertrofia ABC', 'goal' => 'Ganho de massa', 'is_active' => true]);
        $this->dayA = WorkoutDay::create(['workout_plan_id' => $this->plan->id, 'name' => 'Peito e tríceps', 'order' => 1]);
        $dayB = WorkoutDay::create(['workout_plan_id' => $this->plan->id, 'name' => 'Costas e bíceps', 'order' => 2]);
        $e1 = Exercise::create(['workout_day_id' => $this->dayA->id, 'name' => 'Supino reto', 'sets' => 4, 'reps' => '10', 'load' => '30kg', 'rest_time' => '60s', 'group_key' => 'g1', 'observation' => 'Descer devagar', 'order' => 1]);
        Exercise::create(['workout_day_id' => $this->dayA->id, 'name' => 'Crucifixo', 'sets' => 3, 'reps' => '12', 'group_key' => 'g1', 'order' => 2]);
        Exercise::create(['workout_day_id' => $dayB->id, 'name' => 'Remada curvada', 'sets' => 4, 'reps' => '10', 'order' => 1]);

        // Ana fez o dia A há 2 dias
        WorkoutLog::create(['student_id' => $this->ana->id, 'exercise_id' => $e1->id, 'date' => now()->subDays(2)->toDateString(), 'completed_at' => now()->subDays(2)]);
    }

    public function test_lista_do_personal_no_tema_claro(): void
    {
        $this->actingAs($this->p)->get(route('workouts.index'))->assertOk()
            ->assertSee('Treinos dos alunos')
            ->assertSee('Hipertrofia ABC')
            ->assertSee('Ana Souza')
            ->assertSee('há 2 dias')
            ->assertSee('Sem treino ativo:')
            ->assertSee(route('workouts.create', ['student_id' => $this->bia->id]), false)
            ->assertSee('Peito e tríceps');
    }

    public function test_busca_pelo_nome_do_aluno(): void
    {
        WorkoutPlan::create(['student_id' => $this->bia->id, 'personal_id' => $this->p->id, 'name' => 'Funcional', 'is_active' => false]);

        $this->actingAs($this->p)->get(route('workouts.index', ['q' => 'bia']))->assertOk()
            ->assertSee('Funcional')
            ->assertDontSee('Hipertrofia ABC');
    }

    public function test_treino_por_dentro_mostra_dias_exercicios_e_execucao(): void
    {
        $this->actingAs($this->p)->get(route('workouts.show', $this->plan))->assertOk()
            ->assertSee('Voltar para treinos')
            ->assertSee('Supino reto')
            ->assertSee('Descer devagar')
            ->assertSee('Bi-set')
            ->assertSee('Feito há 2 dias', false)
            ->assertSee('Ainda não feito')
            ->assertDontSee('Ativar treino');

        $html = $this->actingAs($this->p)->get(route('workouts.show', $this->plan))->getContent();
        $this->assertStringContainsString('Inativar', $html);
        $this->assertStringContainsString(route('workouts.destroy', $this->plan), $html);
        $this->assertStringContainsString('Como Ana está seguindo', $html);
    }

    public function test_aluno_continua_vendo_a_tela_dele(): void
    {
        $this->actingAs($this->ana)->get(route('workouts.show', $this->plan))->assertOk()
            ->assertSee('Progresso de Hoje')
            ->assertDontSee('Voltar para treinos');

        $this->actingAs($this->ana)->get(route('workouts.index'))->assertOk()
            ->assertSee('Meus Treinos')
            ->assertDontSee('Treinos dos alunos');
    }
}
