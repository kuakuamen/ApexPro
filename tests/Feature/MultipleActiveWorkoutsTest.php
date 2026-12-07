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

/** O aluno pode ter vários treinos ativos (ex.: "Treino de férias AB") e escolhe qual fazer. */
class MultipleActiveWorkoutsTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-token-0123456789abcdef0123456789abcdef';

    private User $p;
    private User $s;
    private WorkoutPlan $main;
    private WorkoutPlan $ferias;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.assistant.token' => self::TOKEN]);
        $this->p = User::factory()->create(['role' => 'personal', 'phone' => '(45) 99999-8888', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->s = User::factory()->create(['role' => 'aluno', 'name' => 'Ana Souza', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $this->s->id, 'type' => 'personal']);

        $this->main = $this->plan('Hipertrofia ABC', true);
        $this->ferias = $this->plan('Treino de férias AB', false);
    }

    private function plan(string $name, bool $active): WorkoutPlan
    {
        $w = WorkoutPlan::create(['student_id' => $this->s->id, 'personal_id' => $this->p->id, 'name' => $name, 'is_active' => $active]);
        $d = WorkoutDay::create(['workout_plan_id' => $w->id, 'name' => "Dia A de $name", 'order' => 1]);
        Exercise::create(['workout_day_id' => $d->id, 'name' => "Agachamento $name", 'sets' => 3, 'reps' => '10', 'order' => 1]);

        return $w;
    }

    private function ex(string $name): array
    {
        return ['name' => $name, 'custom_exercise' => 1, 'sets' => '3', 'exercise_type' => 'reps', 'reps' => '10', 'load' => '', 'rest_time' => '60', 'observation' => '', 'group_key' => ''];
    }

    public function test_ativar_um_treino_nao_inativa_os_outros(): void
    {
        $this->actingAs($this->p)->patch(route('workouts.toggle-active', $this->ferias))->assertRedirect();

        $this->assertTrue($this->main->fresh()->is_active);
        $this->assertTrue($this->ferias->fresh()->is_active);
    }

    public function test_criar_treino_mantem_os_outros_ativos_a_menos_que_o_personal_peca(): void
    {
        $this->actingAs($this->p)->post(route('workouts.store'), [
            'student_id' => $this->s->id, 'name' => 'Férias 2', 'days' => [['name' => 'A', 'exercises' => [$this->ex('Flexão')]]],
        ])->assertRedirect();
        $this->assertTrue($this->main->fresh()->is_active);
        $this->assertTrue(WorkoutPlan::where('name', 'Férias 2')->value('is_active'));

        $this->actingAs($this->p)->post(route('workouts.store'), [
            'student_id' => $this->s->id, 'name' => 'Fase 2', 'deactivate_others' => '1', 'days' => [['name' => 'A', 'exercises' => [$this->ex('Supino')]]],
        ])->assertRedirect();
        $this->assertFalse($this->main->fresh()->is_active);
        $this->assertFalse((bool) WorkoutPlan::where('name', 'Férias 2')->value('is_active'));
        $this->assertTrue((bool) WorkoutPlan::where('name', 'Fase 2')->value('is_active'));
    }

    public function test_tela_de_criar_avisa_dos_treinos_ativos_do_aluno(): void
    {
        $this->actingAs($this->p)->get(route('workouts.create', ['student_id' => $this->s->id]))->assertOk()
            ->assertSee('deactivate_others', false)
            ->assertSee('Hipertrofia ABC');
    }

    public function test_aluno_escolhe_qual_treino_fazer_na_tela_inicial(): void
    {
        $this->ferias->update(['is_active' => true]);

        $this->actingAs($this->s)->get(route('student.dashboard'))->assertOk()
            ->assertSee('Você tem 2 treinos')
            ->assertSee('Hipertrofia ABC')
            ->assertSee('Treino de férias AB')
            ->assertSee(route('student.dashboard', ['treino' => $this->ferias->id]), false);

        // escolheu o de férias: ele vira o "Treino do Dia" e fica lembrado
        $this->actingAs($this->s)->get(route('student.dashboard', ['treino' => $this->ferias->id]))->assertOk()
            ->assertSee('Dia A de Treino de férias AB');
        $this->actingAs($this->s)->get(route('student.dashboard'))->assertOk()
            ->assertSee('Dia A de Treino de férias AB');

        // lista "Meus Treinos" mostra os dois
        $this->actingAs($this->s)->get(route('workouts.index'))->assertOk()
            ->assertSee('Hipertrofia ABC')->assertSee('Treino de férias AB');
    }

    public function test_sem_escolha_mostra_o_ultimo_treino_que_o_aluno_fez(): void
    {
        $this->ferias->update(['is_active' => true]);
        $ex = $this->main->days()->first()->exercises()->first();
        WorkoutLog::create(['student_id' => $this->s->id, 'exercise_id' => $ex->id, 'date' => now()->subDay()->toDateString(), 'completed_at' => now()->subDay()]);

        $this->actingAs($this->s)->get(route('student.dashboard'))->assertOk()
            ->assertSee('Dia A de Hipertrofia ABC');
    }

    public function test_assessor_ativa_treino_sem_inativar_os_outros(): void
    {
        $this->withHeaders(['Authorization' => 'Bearer ' . self::TOKEN, 'X-Whatsapp-From' => '5545999998888', 'Accept' => 'application/json'])
            ->patchJson("/api/assistant/workouts/{$this->ferias->id}/active", ['active' => true])->assertOk();

        $this->assertTrue($this->main->fresh()->is_active);
        $this->assertTrue($this->ferias->fresh()->is_active);
    }
    public function test_aba_treinos_do_aluno_tem_chave_de_ativar_e_volta_para_a_aba(): void
    {
        $ex = $this->main->days()->first()->exercises()->first();
        WorkoutLog::create(['student_id' => $this->s->id, 'exercise_id' => $ex->id, 'date' => now()->subDays(3)->toDateString(), 'completed_at' => now()->subDays(3)]);

        $url = route('personal.students.show', $this->s) . '?aba=treinos';
        $html = $this->actingAs($this->p)->get($url)->assertOk()
            ->assertSee('Treinos de Ana')
            ->assertSee('1 ativo', false)
            ->assertSee('Último treino há 3 dias', false)
            ->assertSee('Treino de férias AB')
            ->getContent();
        $this->assertSame(2, substr_count($html, 'class="swt-toggle'));
        $this->assertStringContainsString("activeTab: 'workouts'", $html);

        // ligar o de férias volta para a mesma página (aba Treinos) e os dois ficam ativos
        $this->actingAs($this->p)->from($url)->patch(route('workouts.toggle-active', $this->ferias))->assertRedirect($url);
        $this->assertTrue($this->main->fresh()->is_active);
        $this->assertTrue($this->ferias->fresh()->is_active);
    }
}
