<?php

namespace Tests\Feature;

use App\Models\DietPlan;
use App\Models\Exercise;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\ScoreEvent;
use App\Models\User;
use App\Models\WorkoutDay;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use App\Support\Ranking;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Ranking mensal: treino finalizado +10 (1/dia), dieta do dia 5/2/0, zera todo mês. */
class RankingTest extends TestCase
{
    use RefreshDatabase;

    private User $p;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-12-15 18:00:00');
        $this->p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @return array{0: User, 1: WorkoutPlan, 2: WorkoutDay, 3: Exercise} */
    private function student(string $name): array
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => $name, 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $s->id, 'type' => 'personal']);
        $w = WorkoutPlan::create(['student_id' => $s->id, 'personal_id' => $this->p->id, 'name' => 'Treino', 'is_active' => true]);
        $d = WorkoutDay::create(['workout_plan_id' => $w->id, 'name' => 'Treino A', 'order' => 1]);
        $e = Exercise::create(['workout_day_id' => $d->id, 'name' => 'Supino', 'sets' => 3, 'reps' => '12', 'order' => 1]);

        return [$s, $w, $d, $e];
    }

    public function test_finalizar_treino_da_10_pontos_uma_vez_por_dia(): void
    {
        [$ana, $w, $d, $e] = $this->student('Ana Paula');
        $url = route('student.workout.finish', [$w, $d]);

        // Sem nenhum exercício marcado hoje: não pontua
        $this->actingAs($ana)->postJson($url)->assertOk()->assertJsonPath('awarded', false);

        WorkoutLog::create(['student_id' => $ana->id, 'exercise_id' => $e->id, 'date' => '2026-12-15', 'completed_at' => now()]);
        $this->actingAs($ana)->postJson($url)->assertOk()
            ->assertJsonPath('awarded', true)->assertJsonPath('points', 10)
            ->assertJsonPath('month_points', 10)->assertJsonPath('position', 1);
        // Finalizar de novo no mesmo dia não soma
        $this->actingAs($ana)->postJson($url)->assertOk()->assertJsonPath('awarded', false)->assertJsonPath('month_points', 10);

        // Treino de outro aluno: 403
        [$bia] = $this->student('Bia');
        $this->actingAs($bia)->postJson($url)->assertForbidden();
    }

    public function test_dieta_do_dia_vale_5_2_ou_0_e_pode_trocar(): void
    {
        [$ana] = $this->student('Ana Paula');
        DietPlan::create(['student_id' => $ana->id, 'nutritionist_id' => $this->p->id, 'name' => 'Dieta', 'is_active' => true]);

        $this->actingAs($ana)->get(route('student.dashboard'))->assertOk()->assertSee('Como foi sua dieta hoje?');

        $this->actingAs($ana)->post(route('student.diet.checkin'), ['answer' => 'parte'])->assertRedirect();
        $this->assertSame(2, (int) ScoreEvent::where('student_id', $ana->id)->sum('points'));
        $this->actingAs($ana)->post(route('student.diet.checkin'), ['answer' => 'tudo']);
        $this->assertSame(5, (int) ScoreEvent::where('student_id', $ana->id)->sum('points'));
        $this->assertSame(1, ScoreEvent::where('student_id', $ana->id)->count());
        $this->actingAs($ana)->post(route('student.diet.checkin'), ['answer' => 'xyz'])->assertSessionHasErrors('answer');
    }

    public function test_ranking_do_mes_ordena_zera_no_mes_seguinte_e_aparece_para_aluno_e_personal(): void
    {
        [$ana] = $this->student('Ana Paula');
        [$bruno] = $this->student('Bruno Lima');
        [$carla] = $this->student('Carla Dias');
        $ev = fn ($s, $type, $date, $pts) => ScoreEvent::create(['student_id' => $s->id, 'type' => $type, 'date' => $date, 'points' => $pts]);
        $ev($ana, 'treino', '2026-12-10', 10);
        $ev($ana, 'dieta', '2026-12-10', 5);
        $ev($bruno, 'treino', '2026-12-11', 10);
        $ev($bruno, 'treino', '2026-12-12', 10);
        $ev($carla, 'treino', '2026-11-30', 10); // mês passado: não conta

        $rows = Ranking::forPersonal($this->p);
        $this->assertSame(['Bruno Lima', 'Ana Paula', 'Carla Dias'], $rows->map(fn ($r) => $r['student']->name)->all());
        $this->assertSame([20, 15, 0], $rows->pluck('points')->all());
        $this->assertSame([1, 2, 3], $rows->pluck('position')->all());

        // Aluno vê o ranking com nome curto dos colegas
        $this->actingAs($ana)->get(route('student.ranking'))->assertOk()
            ->assertSee('Ranking de Dezembro')->assertSee('Bruno L.')->assertDontSee('Bruno Lima')
            ->assertSee('Faltam 5 pontos para alcançar o 1º lugar.');

        // Personal vê nome completo na página Ranking (menu lateral); a tela inicial não mostra o ranking
        $this->actingAs($this->p)->get(route('personal.dashboard'))->assertOk()->assertDontSee('Ranking do mês');
        $this->actingAs($this->p)->get(route('personal.ranking'))->assertOk()->assertSee('Ana Paula')->assertSee('20');

        // Virou o mês: zera
        Carbon::setTestNow('2027-01-02 10:00:00');
        $this->assertSame([0, 0, 0], Ranking::forPersonal($this->p)->pluck('points')->all());
    }
}
