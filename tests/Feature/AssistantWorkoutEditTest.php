<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Models\WorkoutDay;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use App\Services\Assessor\AssessorApi;
use App\Services\Assessor\AssessorStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Mudar o treino que o aluno já tem, pelo assessor: mudança pontual, com aviso do que se perde. */
class AssistantWorkoutEditTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-token-0123456789abcdef0123456789abcdef';

    private User $p;
    private User $s;
    private WorkoutPlan $w;
    private WorkoutDay $a;
    private WorkoutDay $b;
    /** @var array<string, Exercise> */
    private array $ex = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.assistant.token' => self::TOKEN]);
        $this->p = $this->personal('(45) 99999-8888');
        $this->s = User::factory()->create(['role' => 'aluno', 'name' => 'Fernanda Lima', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $this->s->id, 'type' => 'personal']);
        $this->w = WorkoutPlan::create(['student_id' => $this->s->id, 'personal_id' => $this->p->id, 'name' => 'Hipertrofia', 'goal' => 'Ganhar massa', 'is_active' => true]);
        $this->a = WorkoutDay::create(['workout_plan_id' => $this->w->id, 'name' => 'Treino A', 'order' => 1]);
        $this->b = WorkoutDay::create(['workout_plan_id' => $this->w->id, 'name' => 'Treino B', 'order' => 2]);
        foreach ([['a', 'Exercício Um'], ['a', 'Exercício Dois'], ['a', 'Exercício Três'], ['b', 'Exercício Quatro']] as $i => [$day, $name]) {
            $this->ex[$name] = Exercise::create(['workout_day_id' => $this->{$day}->id, 'name' => $name, 'sets' => 3, 'reps' => '10',
                'load' => '30', 'rest_time' => '60s', 'observation' => 'devagar', 'order' => $i]);
        }
    }

    private function personal(string $phone): User
    {
        $p = User::factory()->create(['role' => 'personal', 'phone' => $phone, 'is_active' => true]);
        ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);

        return $p;
    }

    private function id(string $n): int
    {
        return $this->ex["Exercício {$n}"]->id;
    }

    private function log(string $n, string $date, ?string $kg = '40'): WorkoutLog
    {
        return WorkoutLog::create(['student_id' => $this->s->id, 'exercise_id' => $this->id($n), 'date' => $date, 'completed_at' => $date . ' 19:00',
            'sets_data' => [['kg' => $kg, 'reps' => '10', 'done' => true]]]);
    }

    private function assistant(string $method, string $path, array $json = [], string $from = '5545999998888')
    {
        return $this->withHeaders(['Authorization' => 'Bearer ' . self::TOKEN, 'X-Whatsapp-From' => $from])->json($method, "/api/assistant/{$path}", $json);
    }

    private function edit(array ...$changes)
    {
        return $this->assistant('PATCH', "workouts/{$this->w->id}", ['changes' => $changes]);
    }

    /** @return string[] nomes do dia, na ordem */
    private function names(WorkoutDay $d): array
    {
        return $d->exercises()->pluck('name')->all();
    }

    public function test_consulta_traz_os_ids(): void
    {
        $this->assistant('GET', "workouts/{$this->w->id}")->assertOk()
            ->assertJsonFragment(['day_id' => $this->a->id])->assertJsonFragment(['id' => $this->id('Um'), 'name' => 'Exercício Um']);
    }

    public function test_alterar_mantem_o_registro_e_as_cargas_anotadas(): void
    {
        $log = $this->log('Um', '2026-12-01');
        $r = $this->edit(['action' => 'update_exercise', 'exercise_id' => $this->id('Um'), 'sets' => 4, 'load' => '40 kg', 'rest_time' => 90, 'observation' => ''])->assertOk();

        $e = $this->ex['Exercício Um']->fresh();
        $this->assertEquals(['4', '10', '40', '90s', null], [$e->sets, $e->reps, $e->load, $e->rest_time, $e->observation]);
        $this->assertNotNull($log->fresh());
        $this->assertSame([], $r->json('warnings'));
        $this->assertStringContainsString('Treino A, Exercício Um: séries 3 → 4', $r->json('changes.0'));
        $this->assertSame(1, WorkoutPlan::count());
    }

    public function test_trocar_e_remover_avisam_que_as_cargas_somem(): void
    {
        $this->log('Um', '2026-12-01');
        $this->log('Um', '2026-12-08', null);
        $r = $this->edit(['action' => 'swap_exercise', 'exercise_id' => $this->id('Um'), 'name' => 'Movimento Zzz'], ['action' => 'remove_exercise', 'exercise_id' => $this->id('Três')])->assertOk();

        $this->assertSame(['Movimento Zzz', 'Exercício Dois'], $this->names($this->a));
        $new = $this->a->exercises()->first();
        $this->assertEquals(['3', '10', '60s', null, null], [$new->sets, $new->reps, $new->rest_time, $new->load, $new->observation]);
        $this->assertSame(['ATENÇÃO: apaga o que o aluno já anotou em Exercício Um (2 dias de treino, 1 dia com carga). Não dá para desfazer.'], $r->json('warnings'));
        $this->assertSame(['Movimento Zzz'], $r->json('custom_exercises_without_video'));
        $this->assertSame(0, WorkoutLog::count());
    }

    public function test_incluir_mover_e_reordenar(): void
    {
        $log = $this->log('Um', '2026-12-01');
        $this->edit(['action' => 'add_exercise', 'day_id' => $this->a->id, 'name' => 'Movimento Zzz', 'sets' => 4, 'reps' => 12, 'position' => 2])->assertOk();
        $this->assertSame(['Exercício Um', 'Movimento Zzz', 'Exercício Dois', 'Exercício Três'], $this->names($this->a));

        $this->edit(['action' => 'move_exercise', 'exercise_id' => $this->id('Um'), 'day_id' => $this->b->id, 'position' => 1])->assertOk()->assertJson(['warnings' => []]);
        $this->assertSame(['Exercício Um', 'Exercício Quatro'], $this->names($this->b));
        $this->assertNotNull($log->fresh());

        $this->edit(['action' => 'reorder_exercises', 'day_id' => $this->b->id, 'exercise_ids' => [$this->id('Quatro'), $this->id('Um')]])->assertOk();
        $this->assertSame(['Exercício Quatro', 'Exercício Um'], $this->names($this->b));
        $this->edit(['action' => 'reorder_exercises', 'day_id' => $this->b->id, 'exercise_ids' => [$this->id('Um')]])->assertStatus(422)->assertJson(['error' => 'bad_order']);
    }

    public function test_conjugar_e_desfazer(): void
    {
        $this->edit(['action' => 'pair_exercises', 'exercise_ids' => [$this->id('Um'), $this->id('Três')]])->assertOk();
        $this->assertSame(['Exercício Um', 'Exercício Três', 'Exercício Dois'], $this->names($this->a));
        $keys = $this->a->exercises()->pluck('group_key');
        $this->assertNotNull($keys[0]);
        $this->assertSame($keys[0], $keys[1]);
        $this->assertNull($keys[2]);

        $this->edit(['action' => 'unpair_exercise', 'exercise_id' => $this->id('Três')])->assertOk();
        $this->assertSame([null, null, null], $this->a->exercises()->pluck('group_key')->all());
        $this->edit(['action' => 'pair_exercises', 'exercise_ids' => [$this->id('Um'), $this->id('Quatro')]])->assertStatus(422)->assertJson(['error' => 'bad_pair']);
    }

    public function test_dias_nome_e_objetivo(): void
    {
        $this->log('Quatro', '2026-12-01');
        $r = $this->assistant('PATCH', "workouts/{$this->w->id}", ['name' => 'Verão', 'goal' => 'Definição', 'changes' => [
            ['action' => 'rename_day', 'day_id' => $this->a->id, 'name' => 'Superior'],
            ['action' => 'remove_day', 'day_id' => $this->b->id],
            ['action' => 'add_day', 'name' => 'Inferior', 'exercises' => [['name' => 'Movimento Zzz', 'sets' => 3, 'reps' => '15'], ['name' => 'Movimento Yyy', 'with_previous' => true]]],
        ]])->assertOk();

        $w = $this->w->fresh('days.exercises');
        $this->assertSame(['Verão', 'Definição', ['Superior', 'Inferior']], [$w->name, $w->goal, $w->days->pluck('name')->all()]);
        $this->assertNotNull($w->days[1]->exercises[0]->group_key);
        $this->assertSame($w->days[1]->exercises[0]->group_key, $w->days[1]->exercises[1]->group_key);
        $this->assertStringContainsString('Exercício Quatro', $r->json('warnings.0'));
    }

    public function test_tudo_ou_nada_e_previa_nao_grava(): void
    {
        $up = ['action' => 'update_exercise', 'exercise_id' => $this->id('Um'), 'load' => '99'];
        $this->edit($up, ['action' => 'remove_exercise', 'exercise_id' => 999999])->assertStatus(404)->assertJson(['error' => 'exercise_not_found']);
        $this->edit(['action' => 'remove_exercise', 'exercise_id' => $this->id('Quatro')])->assertStatus(422)->assertJson(['error' => 'empty_day']);
        $this->edit(['action' => 'update_exercise', 'exercise_id' => $this->id('Um'), 'load' => '30'])->assertStatus(422)->assertJson(['error' => 'nothing_to_change']);
        $this->assistant('PATCH', "workouts/{$this->w->id}", [])->assertStatus(422);

        $this->log('Dois', '2026-12-01');
        $this->assistant('POST', "workouts/{$this->w->id}/edit-preview", ['changes' => [$up, ['action' => 'remove_exercise', 'exercise_id' => $this->id('Dois')]]])
            ->assertOk()->assertJsonCount(2, 'changes')->assertJsonCount(1, 'warnings')->assertJson(['student' => 'Fernanda Lima', 'workout_name' => 'Hipertrofia']);
        $this->assertSame('30', $this->ex['Exercício Um']->fresh()->load);
        $this->assertSame([4, 1], [Exercise::count(), WorkoutLog::count()]);
    }

    public function test_outro_personal_e_aluno_desvinculado(): void
    {
        $other = $this->personal('(45) 98888-7777');
        $body = ['changes' => [['action' => 'remove_exercise', 'exercise_id' => $this->id('Um')]]];
        foreach (['PATCH' => "workouts/{$this->w->id}", 'POST' => "workouts/{$this->w->id}/edit-preview"] as $m => $path) {
            $this->assistant($m, $path, $body, '5545988887777')->assertStatus(404);
        }

        // Treino próprio não abre porta para exercício ou dia do treino de outro personal.
        $s2 = User::factory()->create(['role' => 'aluno', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $other->id, 'student_id' => $s2->id, 'type' => 'personal']);
        $w2 = WorkoutPlan::create(['student_id' => $s2->id, 'personal_id' => $other->id, 'name' => 'Outro', 'is_active' => true]);
        $d2 = WorkoutDay::create(['workout_plan_id' => $w2->id, 'name' => 'Dia', 'order' => 1]);
        Exercise::create(['workout_day_id' => $d2->id, 'name' => 'Qualquer', 'order' => 1]);
        $this->assistant('PATCH', "workouts/{$w2->id}", $body, '5545988887777')->assertStatus(404)->assertJson(['error' => 'exercise_not_found']);
        $this->assistant('PATCH', "workouts/{$w2->id}", ['changes' => [['action' => 'move_exercise', 'exercise_id' => $d2->exercises()->first()->id, 'day_id' => $this->a->id]]], '5545988887777')
            ->assertStatus(404)->assertJson(['error' => 'day_not_found']);

        ProfessionalStudent::where('student_id', $this->s->id)->delete();
        $this->edit(...$body['changes'])->assertStatus(404)->assertJson(['error' => 'student_not_found']);
        $this->assertSame(5, Exercise::count());
    }

    public function test_assessor_do_painel_mostra_o_resumo_e_so_grava_depois_do_sim(): void
    {
        $this->log('Dois', '2026-12-01');
        $this->app->make(\Illuminate\Contracts\Http\Kernel::class); // registra os middlewares, como numa página real
        $this->actingAs($this->p);
        $api = new AssessorApi($this->p, new AssessorStore($this->p));
        $data = ['pending' => [], 'attachments' => []];
        $call = ['method' => 'PATCH', 'path' => "workouts/{$this->w->id}", 'json' => ['changes' => [['action' => 'remove_exercise', 'exercise_id' => $this->id('Dois')]]]];

        [$r, $cards] = $api->run($call, $data);
        $this->assertSame('needs_confirmation', $r['error']);
        $this->assertSame(['Treino A: tirar Exercício Dois'], $r['summary']['changes']);
        $this->assertCount(1, $r['summary']['warnings']);
        $this->assertStringContainsString('Fernanda Lima', $cards[0]['label']);
        $this->assertStringContainsString('ATENÇÃO', $cards[0]['label']);
        $this->assertSame(4, Exercise::count());

        // Outro pedido na mesma conversa não herda o resumo do primeiro.
        [$r2] = $api->run(['method' => 'PATCH', 'path' => "workouts/{$this->w->id}", 'json' => ['name' => 'Verão']], $data);
        $this->assertSame(['Nome do treino: Hipertrofia → Verão'], $r2['summary']['changes']);
        $this->assertArrayNotHasKey('warnings', $r2['summary']);
        unset($data['pending'][array_key_last($data['pending'])]);

        $done = $api->runPending(array_key_first($data['pending']), $data);
        $this->assertTrue($done['result']['ok'], json_encode($done));
        $this->assertSame(3, Exercise::count());

        // Pedido impossível nem chega a pedir confirmação.
        [$r] = $api->run($call, $data);
        $this->assertSame(['exercise_not_found', false], [$r['error'], $r['executed']]);
        $this->assertSame([], $data['pending']);
    }
}
