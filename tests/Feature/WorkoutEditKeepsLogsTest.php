<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Models\WorkoutCheckin;
use App\Models\WorkoutDay;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Salvar o treino na tela de edição não pode apagar as cargas que o aluno já anotou. */
class WorkoutEditKeepsLogsTest extends TestCase
{
    use RefreshDatabase;

    private User $p;
    private User $s;
    private WorkoutPlan $w;
    private WorkoutDay $a;
    private WorkoutDay $b;
    private Exercise $supino;
    private Exercise $remada;
    private Exercise $agacho;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->p = $this->personal();
        $this->s = User::factory()->create(['role' => 'aluno', 'name' => 'Ana Souza', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $this->s->id, 'type' => 'personal']);
        $this->w = $this->plan($this->p, $this->s);
        [$this->a, $this->b] = $this->w->days()->get()->all();
        [$this->supino, $this->remada] = $this->a->exercises()->get()->all();
        $this->agacho = $this->b->exercises()->first();
        $this->log($this->supino);
    }

    private function personal(): User
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addYear()]);

        return $p;
    }

    private function plan(User $p, User $s): WorkoutPlan
    {
        $w = WorkoutPlan::create(['student_id' => $s->id, 'personal_id' => $p->id, 'name' => 'Treino', 'is_active' => true]);
        $a = $w->days()->create(['name' => 'Treino A', 'order' => 0]);
        $a->exercises()->create(['name' => 'Supino Xyz', 'sets' => '3', 'reps' => '10', 'order' => 0]);
        $a->exercises()->create(['name' => 'Remada Xyz', 'sets' => '3', 'reps' => '10', 'order' => 1]);
        $w->days()->create(['name' => 'Treino B', 'order' => 1])->exercises()->create(['name' => 'Agachamento Xyz', 'sets' => '3', 'reps' => '10', 'order' => 0]);

        return $w;
    }

    private function log(Exercise $e, string $date = '2026-12-01'): WorkoutLog
    {
        return WorkoutLog::create(['student_id' => $this->s->id, 'exercise_id' => $e->id, 'date' => $date, 'completed_at' => $date . ' 19:00',
            'sets_data' => [['kg' => '40', 'reps' => '10', 'done' => true]]]);
    }

    private function row(Exercise|string $e, array $extra = []): array
    {
        return $extra + ['id' => $e instanceof Exercise ? $e->id : '', 'name' => $e instanceof Exercise ? $e->name : $e, 'custom_exercise' => 1, 'sets' => '3', 'reps' => '10'];
    }

    private function save(array $days, array $extra = [])
    {
        return $this->actingAs($this->p)->from(route('workouts.edit', $this->w))
            ->put(route('workouts.update', $this->w), ['name' => 'Treino', 'days' => $days] + $extra);
    }

    /** @return array[] o formulário como a tela manda, sem mudar nada */
    private function same(): array
    {
        return [
            ['id' => $this->a->id, 'name' => 'Treino A', 'exercises' => [$this->row($this->supino), $this->row($this->remada)]],
            ['id' => $this->b->id, 'name' => 'Treino B', 'exercises' => [$this->row($this->agacho)]],
        ];
    }

    public function test_salvar_mantem_as_cargas_anotadas(): void
    {
        $days = $this->same();
        $days[0]['exercises'][0]['sets'] = '4';
        $this->save($days)->assertSessionHasNoErrors();

        $this->assertSame(1, WorkoutLog::count(), 'Salvar o treino apagou as cargas anotadas.');
        $this->assertSame('4', (string) Exercise::where('name', 'Supino Xyz')->value('sets'));
    }

    public function test_mexer_so_no_nome_do_dia_mantem_as_cargas_e_o_treino_feito(): void
    {
        $c = WorkoutCheckin::create(['student_id' => $this->s->id, 'personal_id' => $this->p->id, 'workout_plan_id' => $this->w->id,
            'workout_day_id' => $this->a->id, 'day_name' => 'Treino A', 'date' => '2026-12-01', 'exercises_done' => 2, 'exercises_total' => 2]);
        $days = $this->same();
        $days[0]['name'] = 'Superior';
        $this->save($days)->assertSessionHasNoErrors();

        $this->assertSame(1, WorkoutLog::count(), 'Renomear o dia apagou as cargas anotadas.');
        $this->assertSame($this->a->id, $c->fresh()->workout_day_id, 'O treino feito perdeu a ligação com o dia.');
    }

    public function test_reordenar_mover_e_incluir_mantem_os_registros(): void
    {
        $this->save([
            ['id' => $this->b->id, 'name' => 'Treino B', 'exercises' => [$this->row($this->agacho), $this->row($this->supino), $this->row('Novo Xyz'), $this->row('Supino Xyz')]],
            ['id' => $this->a->id, 'name' => 'Treino A', 'exercises' => [$this->row($this->remada)]],
        ])->assertSessionHasNoErrors();

        $this->assertSame([$this->b->id, $this->a->id], $this->w->days()->pluck('id')->all());
        $this->assertSame(['Agachamento Xyz', 'Supino Xyz', 'Novo Xyz', 'Supino Xyz'], $this->b->exercises()->pluck('name')->all());
        $this->assertSame($this->supino->id, $this->b->exercises()->pluck('id')[1]);
        $this->assertSame([5, 1], [Exercise::count(), WorkoutLog::count()]); // a cópia é um exercício novo, sem as cargas do outro
    }

    public function test_tirar_ou_trocar_exercicio_anotado_so_com_confirmacao(): void
    {
        $removed = $this->same();
        array_shift($removed[0]['exercises']);
        $swapped = $this->same();
        $swapped[0]['exercises'][0]['name'] = 'Crucifixo Xyz';
        $dayOut = [$this->same()[1]];

        foreach ([$removed, $swapped, $dayOut] as $days) {
            $this->save($days, ['name' => 'Mudou'])->assertSessionHasErrors('days');
            $this->assertStringContainsString('Supino Xyz (1 dia de treino, 1 dia com carga)', session('errors')->first('days'));
            $this->assertSame([3, 1, 'Treino'], [Exercise::count(), WorkoutLog::count(), $this->w->fresh()->name]);
        }

        $this->save($swapped, ['confirm_loss' => 1])->assertSessionHasNoErrors();
        $this->assertSame(0, WorkoutLog::count());
        $this->assertNull($this->supino->fresh());
        $this->assertSame(['Crucifixo Xyz', 'Remada Xyz'], $this->a->exercises()->pluck('name')->all());
        $this->assertNotNull($this->remada->fresh());
    }

    public function test_tirar_exercicio_sem_anotacao_nao_pede_confirmacao(): void
    {
        $days = $this->same();
        array_pop($days[0]['exercises']);
        $this->save($days)->assertSessionHasNoErrors();
        $this->assertNull($this->remada->fresh());
        $this->assertSame(1, WorkoutLog::count());
    }

    public function test_pagina_aberta_antes_sem_ids_mantem_pelo_nome(): void
    {
        $days = array_map(fn ($d) => ['name' => $d['name'], 'exercises' => array_map(fn ($e) => array_diff_key($e, ['id' => 1]), $d['exercises'])], $this->same());
        $this->save($days)->assertSessionHasNoErrors();
        $this->assertNotNull($this->supino->fresh());
        $this->assertSame([3, 1], [Exercise::count(), WorkoutLog::count()]);
        $this->assertSame([$this->a->id, $this->b->id], $this->w->days()->pluck('id')->all());
    }

    public function test_id_de_outro_treino_nao_mexe_nele(): void
    {
        $p2 = $this->personal();
        $other = $this->plan($p2, User::factory()->create(['role' => 'aluno', 'is_active' => true]));
        $day = $other->days()->first();
        $ex = $day->exercises()->first();
        $before = $other->fresh('days.exercises')->toArray();

        $days = $this->same();
        $days[1] = ['id' => $day->id, 'name' => 'Invasor', 'exercises' => [$this->row($this->agacho), $this->row($ex, ['sets' => '99'])]];
        $this->save($days)->assertSessionHasNoErrors();

        $this->assertSame($before, $other->fresh('days.exercises')->toArray());
        $this->assertSame(3, $other->days()->withCount('exercises')->get()->sum('exercises_count'));
        $this->assertNotNull($this->agacho->fresh());
        $this->actingAs($p2)->put(route('workouts.update', $this->w), ['name' => 'X', 'days' => $this->same()])->assertForbidden();
    }

    public function test_tela_manda_os_ids_e_avisa(): void
    {
        $this->actingAs($this->p)->get(route('workouts.edit', $this->w))->assertOk()
            ->assertSee("'][exercises][' + ri + '][id]'", false)->assertSee('confirm_loss', false)->assertSee('1 dia com carga');
        $this->actingAs($this->p)->get(route('workouts.create'))->assertOk()->assertDontSee('confirm_loss', false);
    }
}
