<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Models\WorkoutPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Editor de treino no estilo Next Fit: sessões, séries, repetições ou segundos, carga, intervalo e conjugados (bi-set).
 */
class WorkoutEditorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function personalWithStudent(): array
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create([
            'user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addYear(),
        ]);
        $s = User::factory()->create(['role' => 'aluno', 'name' => 'Ana Souza', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);

        return [$p, $s];
    }

    private function ex(string $name, array $extra = []): array
    {
        return array_merge(['name' => $name, 'custom_exercise' => 1, 'sets' => '3', 'exercise_type' => 'reps', 'reps' => '12/10/8', 'load' => '', 'rest_time' => '60', 'observation' => '', 'group_key' => ''], $extra);
    }

    public function test_create_page_shows_sessions_editor(): void
    {
        [$p] = $this->personalWithStudent();

        $this->actingAs($p)->get(route('workouts.create'))
            ->assertOk()
            ->assertSee('Sessões do treino')
            ->assertSee('Ana Souza');
    }

    public function test_store_saves_sessions_seconds_load_and_biset(): void
    {
        [$p, $s] = $this->personalWithStudent();

        $this->actingAs($p)->post(route('workouts.store'), [
            'student_id' => $s->id,
            'name' => 'Hipertrofia',
            'days' => [
                ['name' => 'Posterior e glúteo', 'exercises' => [
                    $this->ex('Prancha baixa', ['exercise_type' => 'seconds', 'reps' => '60/60/60', 'load' => '10', 'group_key' => 'g1']),
                    $this->ex('Abdominal infra', ['reps' => '15', 'load' => '0/0/0', 'group_key' => 'g1']),
                    $this->ex('Stiff', ['load' => '20/22/24', 'group_key' => 'sozinho']),
                ]],
                ['name' => 'Superiores', 'exercises' => [$this->ex('Remada baixa')]],
            ],
        ])->assertRedirectContains('/editar');

        $plan = WorkoutPlan::where('student_id', $s->id)->firstOrFail();
        $this->assertSame(['Posterior e glúteo', 'Superiores'], $plan->days()->orderBy('order')->pluck('name')->all());

        $prancha = Exercise::where('name', 'Prancha baixa')->firstOrFail();
        $this->assertSame('seconds', $prancha->exercise_type);
        $this->assertSame('60s', $prancha->rest_time);
        $this->assertSame('g1', $prancha->group_key);
        $this->assertSame('g1', Exercise::where('name', 'Abdominal infra')->value('group_key'));

        $stiff = Exercise::where('name', 'Stiff')->firstOrFail();
        $this->assertSame('20/22/24', $stiff->load);
        $this->assertNull($stiff->group_key, 'Conjugado com um exercício só não vale.');

        $this->actingAs($p)->get(route('workouts.edit', $plan))
            ->assertOk()
            ->assertSee('Posterior e glúteo')
            ->assertSee('20/22/24');
    }

    public function test_failed_update_keeps_the_old_workout(): void
    {
        [$p, $s] = $this->personalWithStudent();
        $this->actingAs($p)->post(route('workouts.store'), [
            'student_id' => $s->id, 'name' => 'Treino original',
            'days' => [['name' => 'Treino A', 'exercises' => [$this->ex('Supino reto')]]],
        ]);
        $plan = WorkoutPlan::firstOrFail();

        // Exercício "do catálogo" que não existe: o salvamento falha no meio.
        $this->actingAs($p)->put(route('workouts.update', $plan), [
            'name' => 'Treino novo',
            'days' => [['name' => 'Treino B', 'exercises' => [$this->ex('Exercicio que nao existe xyz', ['custom_exercise' => 0])]]],
        ])->assertSessionHasErrors('days');

        $plan->refresh();
        $this->assertSame('Treino original', $plan->name);
        $this->assertSame(['Treino A'], $plan->days()->pluck('name')->all());
        $this->assertSame(1, Exercise::count());
    }

    public function test_student_sees_seconds_and_load(): void
    {
        [$p, $s] = $this->personalWithStudent();
        $this->actingAs($p)->post(route('workouts.store'), [
            'student_id' => $s->id, 'name' => 'Treino',
            'days' => [['name' => 'Treino A', 'exercises' => [
                $this->ex('Prancha baixa', ['exercise_type' => 'seconds', 'reps' => '60/60/60', 'group_key' => 'g']),
                $this->ex('Agachamento', ['load' => '40/45/50', 'group_key' => 'g']),
            ]]],
        ]);
        $plan = WorkoutPlan::firstOrFail();

        $this->actingAs($p)->get(route('workouts.show', $plan))
            ->assertOk()
            ->assertSee('Seg')
            ->assertSee('40/45/50')
            ->assertSee('Bi-set');
    }

    public function test_exercicio_com_gif_antigo_salva_como_esta(): void
    {
        [$p, $s] = $this->personalWithStudent();
        $gif = "https://apexproai.com.br/media/gifdotreino/123.gif";
        $this->actingAs($p)->post(route("workouts.store"), [
            "student_id" => $s->id, "name" => "Treino",
            "days" => [["name" => "Treino A", "exercises" => [
                $this->ex("Exercicio antigo sem equivalente xyz", ["custom_exercise" => 0, "video_url" => $gif]),
            ]]],
        ])->assertSessionHasNoErrors()->assertRedirectContains('/editar');

        $ex = Exercise::firstOrFail();
        $this->assertSame("Exercicio antigo sem equivalente xyz", $ex->name);
        $this->assertSame($gif, $ex->video_url);
    }

    public function test_observacoes_gerais_salvam_e_aparecem_para_o_aluno(): void
    {
        [$p, $s] = $this->personalWithStudent();
        $days = [['name' => 'Treino A', 'exercises' => [$this->ex('Supino reto')]]];
        $this->actingAs($p)->post(route('workouts.store'), [
            'student_id' => $s->id, 'name' => 'Treino', 'notes' => "  Aquecer 10 min antes.\nBeba água.  ", 'days' => $days,
        ])->assertSessionHasNoErrors();
        $plan = WorkoutPlan::firstOrFail();
        $this->assertSame("Aquecer 10 min antes.\nBeba água.", $plan->notes);

        $this->actingAs($p)->get(route('workouts.show', $plan))->assertOk()->assertSee('Observações gerais')->assertSee('Aquecer 10 min antes.');
        $this->actingAs($p)->get(route('workouts.edit', $plan))->assertOk()->assertSee('Aquecer 10 min antes.');

        // Apagar o texto deixa o treino sem observação (e o bloco some).
        $this->actingAs($p)->put(route('workouts.update', $plan), ['name' => 'Treino', 'notes' => '   ', 'days' => $days])->assertSessionHasNoErrors();
        $this->assertNull($plan->fresh()->notes);
        $this->actingAs($p)->get(route('workouts.show', $plan))->assertOk()->assertDontSee('Observações gerais');
    }
}
