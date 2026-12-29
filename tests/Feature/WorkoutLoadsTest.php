<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Models\WorkoutDay;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use App\Support\LoadProgress;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Aba "Cargas" do treino: evolução das cargas anotadas pelo aluno, por exercício. */
class WorkoutLoadsTest extends TestCase
{
    use RefreshDatabase;

    private User $p;
    private User $s;
    private WorkoutPlan $w;
    private Exercise $agach;
    private Exercise $prancha;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-12-28 10:00:00');
        $this->p = $this->personal();
        $this->s = User::factory()->create(['role' => 'aluno', 'name' => 'Fernanda Lima', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $this->s->id, 'type' => 'personal']);

        $this->w = WorkoutPlan::create(['student_id' => $this->s->id, 'personal_id' => $this->p->id, 'name' => 'Hipertrofia', 'is_active' => true]);
        $d = WorkoutDay::create(['workout_plan_id' => $this->w->id, 'name' => 'Treino A', 'order' => 1]);
        $this->agach = Exercise::create(['workout_day_id' => $d->id, 'name' => 'Agachamento livre', 'sets' => 3, 'reps' => '10', 'order' => 1]);
        $this->prancha = Exercise::create(['workout_day_id' => $d->id, 'name' => 'Prancha', 'sets' => 3, 'reps' => '30', 'order' => 2]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function personal(): User
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true]);
        ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);

        return $p;
    }

    private function log(Exercise $ex, string $date, array $sets): void
    {
        WorkoutLog::create(['student_id' => $this->s->id, 'exercise_id' => $ex->id, 'date' => $date, 'completed_at' => $date . ' 19:00', 'sets_data' => $sets]);
    }

    public function test_le_carga_escrita_de_varios_jeitos(): void
    {
        $this->assertSame(22.5, LoadProgress::kg('22,5'));
        $this->assertSame(20.0, LoadProgress::kg('20 kg'));
        $this->assertSame(17.5, LoadProgress::kg('17.5kg'));
        $this->assertNull(LoadProgress::kg('peso do corpo'));
        $this->assertNull(LoadProgress::kg(''));
        $this->assertSame(12, LoadProgress::reps('12 reps'));
    }

    public function test_maior_carga_por_dia_primeira_ultima_e_recorde(): void
    {
        $this->log($this->agach, '2026-12-01', [['kg' => '40', 'reps' => '12', 'done' => true], ['kg' => '45', 'reps' => '10', 'done' => true]]);
        $this->log($this->agach, '2026-12-08', [['kg' => '50', 'reps' => '8', 'done' => true], ['kg' => '60', 'reps' => '5', 'done' => false]]); // série não feita não conta
        $this->log($this->agach, '2026-12-15', [['kg' => '48', 'reps' => '10', 'done' => true]]);

        // Treino antigo com o mesmo exercício: o histórico continua
        $old = WorkoutPlan::create(['student_id' => $this->s->id, 'personal_id' => $this->p->id, 'name' => 'Antigo', 'is_active' => false]);
        $od = WorkoutDay::create(['workout_plan_id' => $old->id, 'name' => 'A', 'order' => 1]);
        $oex = Exercise::create(['workout_day_id' => $od->id, 'name' => 'Agachamento Livre ', 'sets' => 3, 'reps' => '10', 'order' => 1]);
        $this->log($oex, '2026-11-20', [['kg' => '36', 'reps' => '12', 'done' => true]]);

        $rows = LoadProgress::forWorkout($this->w);
        $a = $rows->firstWhere('name', 'Agachamento livre');
        $this->assertSame([36.0, 45.0, 50.0, 48.0], $a['points']->pluck('top')->all());
        $this->assertSame(10, $a['points'][1]['reps']);
        $this->assertSame(12.0, $a['delta']);
        $this->assertSame(33, $a['pct']);
        $this->assertSame('2026-12-08', $a['last_up']);
        $this->assertSame(50.0, $a['best']);
        $this->assertTrue($rows->firstWhere('name', 'Prancha')['points']->isEmpty());
    }

    public function test_personal_ve_a_aba_cargas_com_os_graficos(): void
    {
        $this->log($this->agach, '2026-12-01', [['kg' => '40', 'reps' => '12', 'done' => true]]);
        $this->log($this->agach, '2026-12-15', [['kg' => '50', 'reps' => '10', 'done' => true]]);

        $this->actingAs($this->p)->get(route('workouts.show', $this->w))->assertOk()
            ->assertSee('Cargas')
            ->assertSee('De 40 kg (01/12) para 50 kg', false)
            ->assertSee('▲ +10 kg (+25%)', false)
            ->assertSee('Último recorde em 15/12', false)
            ->assertSee('Sem carga anotada: Prancha.', false)
            ->assertSee('chart.umd.min.js', false);
    }

    public function test_aluno_ve_as_proprias_cargas_e_sem_registro_aparece_o_aviso(): void
    {
        $this->actingAs($this->s)->get(route('workouts.show', ['workout' => $this->w, 'aba' => 'cargas']))->assertOk()
            ->assertSee('Ainda não tem carga anotada')->assertSee('anote o peso de cada série');
    }

    public function test_aba_cargas_no_perfil_do_aluno_lista_os_treinos(): void
    {
        $this->log($this->agach, '2026-12-01', [['kg' => '40', 'reps' => '12', 'done' => true]]);
        $this->log($this->agach, '2026-12-15', [['kg' => '50', 'reps' => '10', 'done' => true]]);
        $old = WorkoutPlan::create(['student_id' => $this->s->id, 'personal_id' => $this->p->id, 'name' => 'Treino de outubro', 'is_active' => false]);
        $od = WorkoutDay::create(['workout_plan_id' => $old->id, 'name' => 'A', 'order' => 1]);
        $oex = Exercise::create(['workout_day_id' => $od->id, 'name' => 'Supino reto', 'sets' => 3, 'reps' => '10', 'order' => 1]);
        $this->log($oex, '2026-10-10', [['kg' => '20', 'reps' => '10', 'done' => true]]);

        $res = $this->actingAs($this->p)->get(route('personal.students.show', ['student' => $this->s, 'aba' => 'cargas']))->assertOk();
        $res->assertSee('Evolução das cargas')
            ->assertSee('Hipertrofia')->assertSee('Treino de outubro')
            ->assertSee('1 exercício com carga')
            ->assertSee('Todos os exercícios')
            ->assertSee('De 40 kg (01/12) para 50 kg', false)
            ->assertSee('chart.umd.min.js', false);
        // O treino ativo vem primeiro
        $html = substr($res->getContent(), strpos($res->getContent(), 'class="slt-list"'));
        $this->assertLessThan(strpos($html, 'Treino de outubro<span'), strpos($html, 'Hipertrofia<span'));

        $this->actingAs($this->personal())->get(route('personal.students.show', ['student' => $this->s, 'aba' => 'cargas']))->assertForbidden();
    }

    public function test_outro_personal_nao_ve_as_cargas(): void
    {
        $this->log($this->agach, '2026-12-01', [['kg' => '40', 'reps' => '12', 'done' => true]]);
        $this->actingAs($this->personal())->get(route('workouts.show', $this->w))->assertForbidden();
    }
}
