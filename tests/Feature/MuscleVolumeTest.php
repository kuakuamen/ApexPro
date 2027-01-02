<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Models\WorkoutDay;
use App\Models\WorkoutPlan;
use App\Support\MuscleVolume;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Cartão "Volume por grupamento muscular" na tela do treino do personal. */
class MuscleVolumeTest extends TestCase
{
    use RefreshDatabase;

    private function plan(array $exercises): WorkoutPlan
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $ana = User::factory()->create(['role' => 'aluno', 'name' => 'Ana Souza', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $ana->id, 'type' => 'personal']);
        $plan = WorkoutPlan::create(['student_id' => $ana->id, 'personal_id' => $p->id, 'name' => 'Treino', 'is_active' => true]);
        $day = WorkoutDay::create(['workout_plan_id' => $plan->id, 'name' => 'A', 'order' => 1]);
        foreach ($exercises as $i => $e) {
            Exercise::create($e + ['workout_day_id' => $day->id, 'order' => $i + 1]);
        }

        return $plan;
    }

    public function test_musculo_principal_pelo_nome(): void
    {
        foreach ([
            'Agachamento sumô com halteres' => 'Glúteos', 'Agachamento livre' => 'Quadríceps', 'Levantamento terra com halteres' => 'Posterior de coxa',
            'Elevação pélvica com barra' => 'Glúteos', 'Cadeira abdutora' => 'Glúteos', 'Cadeira adutora' => 'Adutores', 'Flexão de joelhos (mesa flexora)' => 'Posterior de coxa',
            'Flexão de braço' => 'Peitoral', 'Crucifixo inverso com halteres' => 'Ombros', 'Tríceps coice na polia' => 'Tríceps', 'Glúteo na polia (coice)' => 'Glúteos',
            'Rosca direta com desenvolvimento' => 'Bíceps', 'Remada curvada' => 'Costas', 'Panturrilha no leg press' => 'Panturrilhas', 'Abdominal bicicleta' => 'Abdômen',
            'Esteira' => null, 'Alongamento de peitoral' => null, 'Exercício inventado xyz' => 'Outros',
        ] as $name => $muscle) {
            $this->assertSame($muscle, MuscleVolume::muscle($name), $name);
        }
    }

    public function test_soma_series_repeticoes_e_kg(): void
    {
        $plan = $this->plan([
            ['name' => 'Agachamento livre', 'sets' => 3, 'reps' => '12/10/8', 'load' => '20/30/40'],
            ['name' => 'Leg press', 'sets' => 4, 'reps' => '8-10', 'load' => '5 placas'],
            ['name' => 'Supino reto', 'sets' => 3, 'reps' => '10', 'load' => '30kg'],
            ['name' => 'Prancha frontal', 'sets' => 3, 'reps' => '40', 'exercise_type' => 'seconds'],
            ['name' => 'Esteira', 'sets' => 1, 'reps' => '10 min'],
        ]);
        $v = MuscleVolume::forDays($plan->days()->with('exercises')->get());

        $this->assertSame(13, $v['sets']);
        $this->assertSame(['name' => 'Quadríceps', 'sets' => 7, 'reps' => 66, 'kg' => 860, 'pct' => 54], $v['groups'][0]);
        $this->assertSame(96, $v['reps']);
        $this->assertSame(1760, $v['kg']);
        $this->assertTrue($v['kg_partial']);
        $this->assertSame(['Esteira'], $v['skipped']);
    }

    public function test_repeticoes_por_perna_ou_lado_contam(): void
    {
        foreach (['10-12 por perna' => 33, '12 cada lado' => 36, '10 reps por braço' => 30, '12 repetições' => 36, '30 seg' => 0, '10 min' => 0, 'máx' => 0] as $reps => $total) {
            $plan = $this->plan([['name' => 'Afundo', 'sets' => 3, 'reps' => $reps]]);
            $this->assertSame($total, MuscleVolume::forDays($plan->days()->with('exercises')->get())['reps'], $reps);
        }
    }

    public function test_cartao_aparece_so_para_o_personal(): void
    {
        $plan = $this->plan([['name' => 'Supino reto', 'sets' => 4, 'reps' => '10']]);
        $this->actingAs($plan->personal)->get(route('workouts.show', $plan))->assertOk()
            ->assertSee('Volume por grupamento muscular')->assertSee('Peitoral')->assertSee('40 repetições');
        $this->actingAs($plan->student)->get(route('workouts.show', $plan))->assertOk()->assertDontSee('Volume por grupamento muscular');
    }

    public function test_treino_sem_exercicios_nao_quebra(): void
    {
        $plan = $this->plan([]);
        $this->actingAs($plan->personal)->get(route('workouts.show', $plan))->assertOk()->assertSee('As séries aparecem aqui');
    }
}
