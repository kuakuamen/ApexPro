<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Models\WorkoutPlan;
use App\Services\Assessor\AssessorApi;
use App\Services\Assessor\AssessorStore;
use App\Services\ExerciseCatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Treino novo pelo assessor (ditado ou lido de um PDF): fiel ao pedido, sem trocar nem inventar exercício. */
class AssistantNewWorkoutTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-token-0123456789abcdef0123456789abcdef';
    private const CATALOG = ['Abdominal', 'Adutor', 'Afundo com rosca direta', 'Agachamento livre', 'Cadeira abdutora', 'Cadeira flexora (variação)',
        'Cadeira flexora unilateral', 'Crossover', 'Crucifixo com halteres', 'Leg press', 'Leg press 45', 'Prancha', 'Prancha (2)', 'Remada unilateral',
        'Rosca direta com barra', 'Rosca direta w', 'Rosca Scott', 'Supino inclinado', 'Supino reto', 'Tríceps coice na polia', 'Tríceps no banco'];

    private string $storage;
    private User $p;
    private User $s;

    protected function setUp(): void
    {
        parent::setUp();
        // Catálogo pequeno e fixo, no lugar do arquivo real.
        $this->storage = sys_get_temp_dir() . '/apex-catalogo-' . uniqid();
        File::ensureDirectoryExists($this->storage . '/app');
        File::put($this->storage . '/app/' . ExerciseCatalogService::CATALOG_FILE, json_encode(array_map(
            fn ($n) => ['name' => $n, 'gif_url' => '/media/exercicios/' . \Illuminate\Support\Str::slug($n) . '.gif'], self::CATALOG)));
        $this->app->useStoragePath($this->storage);

        config(['services.assistant.token' => self::TOKEN]);
        $this->p = User::factory()->create(['role' => 'personal', 'phone' => '(45) 99999-8888', 'is_active' => true]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->s = User::factory()->create(['role' => 'aluno', 'name' => 'Aluno Fictício', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $this->s->id, 'type' => 'personal']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storage);
        parent::tearDown();
    }

    private function send(array $json, string $end = '')
    {
        return $this->withHeaders(['Authorization' => 'Bearer ' . self::TOKEN, 'X-Whatsapp-From' => '5545999998888'])
            ->postJson("/api/assistant/students/{$this->s->id}/workouts{$end}", $json);
    }

    /** Treino inventado para o teste, com o que costuma vir em PDF: dropset, conjugado, dia off e coisas sem informar. */
    private function sheet(): array
    {
        return ['name' => 'Ficha Teste', 'goal' => '', 'notes' => "8 a 12 repetições em tudo.\nDIA OFF depois do Treino A.", 'days' => [
            ['name' => 'Treino A', 'exercises' => [
                ['name' => 'Supino reto', 'sets' => 4, 'reps' => '8-12'],
                ['name' => 'Crucifixo com halteres', 'sets' => 4, 'reps' => '8-12', 'observation' => 'DROPSET 12-10-8 kg'],
                ['name' => 'Prancha abdominal', 'sets' => 3, 'rest_time' => ''],
            ]],
            ['name' => 'Treino B', 'exercises' => [
                ['name' => 'Rosca direta', 'sets' => 3, 'reps' => 10, 'load' => '20 kg', 'rest_time' => 45],
                ['name' => 'Tríceps no banco', 'sets' => 3, 'reps' => 10, 'with_previous' => true],
                ['name' => 'Rosca scott', 'sets' => 3, 'reps' => 10],
            ]],
        ]];
    }

    public function test_busca_so_aceita_o_mesmo_exercicio(): void
    {
        $same = [
            'supino RETO' => 'Supino reto', 'Rosca scott' => 'Rosca Scott', 'Crucifixo com halter' => 'Crucifixo com halteres',
            'Cadeira flexora' => 'Cadeira flexora (variação)', 'Cross over' => 'Crossover', 'Supino inclinadu' => 'Supino inclinado',
            'Cadeira adutora' => 'Adutor', 'Prancha abdominal' => 'Prancha', 'Prancha' => 'Prancha', 'Tríceps coice no crossover' => 'Tríceps coice na polia',
        ];
        $unsafe = ['Rosca direta', 'Rosca', 'Supino', 'Remada unilateral na máquina', 'Elevação lateral no crossover', 'Abdominal suspenso',
            'Leg press 40', 'Leg press unilateral', 'Supino reto com barra', 'Agachamento', '', '???'];
        $c = app(ExerciseCatalogService::class);
        foreach ($same as $in => $out) {
            $this->assertSame($out, $c->canonicalize($in), $in);
            $this->assertNotEmpty($c->resolveCatalogExerciseOrFail($in)['media_url']);
        }
        foreach ($unsafe as $in) {
            $this->assertNull($c->canonicalize($in), $in);
        }
    }

    public function test_adutora_e_abdutora_nunca_se_confundem(): void
    {
        File::put($this->storage . '/app/' . ExerciseCatalogService::CATALOG_FILE, json_encode([['name' => 'Cadeira abdutora', 'gif_url' => '/media/exercicios/a.gif']]));
        $this->assertNull(app(ExerciseCatalogService::class)->canonicalize('Cadeira adutora'));
    }

    public function test_grava_fiel_ao_pedido(): void
    {
        $r = $this->send($this->sheet())->assertStatus(201);
        $this->assertSame(['Rosca direta'], $r->json('custom_exercises_without_video'));

        $w = WorkoutPlan::with('days.exercises')->sole();
        $this->assertStringContainsString('DIA OFF', $w->notes);
        [$a, $b] = $w->days->sortBy('order')->values()->map(fn ($d) => $d->exercises->sortBy('order')->values())->all();
        $this->assertSame(['Supino reto', 'Crucifixo com halteres', 'Prancha'], $a->pluck('name')->all());
        $this->assertSame([null, null, null], $a->pluck('rest_time')->all());
        $this->assertSame([null, null, null], $a->pluck('group_key')->all());
        $this->assertNull($a[2]->reps);
        $this->assertSame('DROPSET 12-10-8 kg', $a[1]->observation);

        $this->assertSame(['Rosca direta', 'Tríceps no banco', 'Rosca Scott'], $b->pluck('name')->all());
        $this->assertNull($b[0]->video_url);
        $this->assertSame(['20', '45s'], [$b[0]->load, $b[0]->rest_time]);
        $this->assertNotNull($b[0]->group_key);
        $this->assertSame($b[0]->group_key, $b[1]->group_key);
        $this->assertNull($b[2]->group_key);
    }

    public function test_previa_mostra_tudo_e_nao_grava(): void
    {
        $old = WorkoutPlan::create(['student_id' => $this->s->id, 'personal_id' => $this->p->id, 'name' => 'Treino antigo', 'is_active' => true]);
        $r = $this->send($this->sheet(), '/preview')->assertOk()->assertJson(['student' => 'Aluno Fictício', 'workout_name' => 'Ficha Teste']);
        $this->assertSame(['1. Supino reto (4 séries, 8-12 reps)', '2. Crucifixo com halteres (4 séries, 8-12 reps, obs.: DROPSET 12-10-8 kg)', '3. Prancha (3 séries)'], $r->json('days.0.exercises'));
        $this->assertStringEndsWith('[junto com o anterior]', $r->json('days.1.exercises.1'));
        $this->assertStringNotContainsString('junto', $r->json('days.1.exercises.2'));
        $this->assertSame(['Estes treinos do aluno continuam ativos: Treino antigo'], $r->json('warnings'));

        $off = $this->send($this->sheet() + ['deactivate_others' => true], '/preview')->assertOk();
        $this->assertStringContainsString('INATIVOS: Treino antigo', $off->json('warnings.0'));
        $this->assertSame([1, 0], [WorkoutPlan::count(), Exercise::count()]);
        $this->assertTrue((bool) $old->fresh()->is_active);
    }

    public function test_dia_de_descanso_vai_para_as_observacoes(): void
    {
        $x = $this->sheet();
        $x['notes'] = 'Beber água.';
        array_splice($x['days'], 1, 0, [['name' => 'Dia Off', 'exercises' => [['name' => 'Descanso', 'sets' => 1, 'observation' => 'Dia off']]], ['name' => 'FOLGA', 'exercises' => []]]);
        $p = $this->send($x, '/preview')->assertOk()->assertJsonCount(2, 'days');
        $this->assertStringContainsString('dia de descanso', $p->json('warnings.0'));
        $this->send($x)->assertStatus(201);
        $w = WorkoutPlan::sole();
        $this->assertSame(['Treino A', 'Treino B'], $w->days()->pluck('name')->all());
        $this->assertStringStartsWith("Beber água.\nDia de descanso depois de Treino A.", $w->notes);
        $this->send(['name' => 'X', 'days' => [['name' => 'Off', 'exercises' => [['name' => 'Descanso']]]]], '/preview')->assertOk(); // só descanso: não some calado
    }

    public function test_exercicio_com_descanso_no_nome_continua(): void
    {
        $days = [['name' => 'Descanso ativo', 'exercises' => [['name' => 'Descanso ativo na bike', 'reps' => '20 min']]],
            ['name' => 'Dia Off', 'exercises' => [['name' => 'Descanso'], ['name' => 'Abdominal', 'observation' => 'descanso de 30 s']]]];
        $this->send(['name' => 'X', 'days' => $days], '/preview')->assertOk()->assertJsonCount(2, 'days')->assertJsonCount(2, 'days.1.exercises')->assertJson(['warnings' => []]);
    }

    public function test_regra_de_repeticoes_nao_vira_segundos(): void
    {
        $day = fn (array $hold) => ['name' => 'X', 'days' => [['name' => 'A', 'exercises' => [
            ['name' => 'Supino reto', 'reps' => '10-12'], ['name' => 'Leg press', 'reps' => '10 a 12'], $hold]]]];
        foreach ([['name' => 'Prancha', 'reps' => '10-12', 'exercise_type' => 'seconds'], ['name' => 'Prancha abdominal', 'reps' => '10-12']] as $hold) {
            $r = $this->send($day($hold), '/preview')->assertOk()->assertJsonCount(1, 'warnings');
            $this->assertSame('3. Prancha', $r->json('days.0.exercises.2'));
            $this->assertStringContainsString('10-12 reps', $r->json('days.0.exercises.0'));
        }
        // Tempo de verdade e exercício em movimento ficam como vieram.
        foreach ([['name' => 'Prancha', 'reps' => '30', 'exercise_type' => 'seconds'], ['name' => 'Prancha', 'reps' => '30-40', 'exercise_type' => 'seconds'],
            ['name' => 'Prancha', 'reps' => '10-12 seg'], ['name' => 'Abdominal', 'reps' => '10-12']] as $ok) {
            $r = $this->send($day($ok), '/preview')->assertOk()->assertJson(['warnings' => []]);
            $this->assertStringContainsString($ok['reps'], $r->json('days.0.exercises.2'));
        }
    }

    public function test_recusa_exercicio_sem_nome_e_conjugado_sem_anterior(): void
    {
        $x = $this->sheet();
        unset($x['days'][0]['exercises'][0]['name']);
        $this->assertStringContainsString('sem nome', $this->send($x)->assertStatus(422)->getContent());

        $x = $this->sheet();
        $x['days'][0]['exercises'][0]['with_previous'] = true;
        $this->send($x, '/preview')->assertStatus(422);
        $this->assertSame(0, WorkoutPlan::count());
    }

    public function test_aluno_de_outro_personal_nao_abre(): void
    {
        ProfessionalStudent::query()->delete();
        $this->send($this->sheet())->assertStatus(404);
        $this->send($this->sheet(), '/preview')->assertStatus(404);
        $this->assertSame(0, WorkoutPlan::count());
    }

    public function test_meu_assessor_mostra_o_treino_inteiro_antes_do_confirmar(): void
    {
        $this->app->make(\Illuminate\Contracts\Http\Kernel::class); // registra os middlewares, como numa página real
        $this->actingAs($this->p);
        $api = new AssessorApi($this->p, new AssessorStore($this->p));
        $data = ['pending' => [], 'attachments' => []];

        [$r, $cards] = $api->run(['method' => 'POST', 'path' => "students/{$this->s->id}/workouts", 'json' => $this->sheet()], $data);
        $this->assertSame('needs_confirmation', $r['error']);
        $this->assertCount(2, $r['summary']['workout']['days']);
        foreach (['Aluno Fictício', 'Treino A', 'DROPSET 12-10-8 kg', 'Rosca Scott', 'DIA OFF', 'Sem vídeo: Rosca direta', '[junto com o anterior]'] as $t) {
            $this->assertStringContainsString($t, $cards[0]['label']);
        }
        $this->assertSame(0, WorkoutPlan::count());

        $done = $api->runPending($cards[0]['id'], $data);
        $this->assertTrue($done['result']['ok']);
        $this->assertSame(6, WorkoutPlan::sole()->days->sum(fn ($d) => $d->exercises->count()));

        [$bad, $none] = $api->run(['method' => 'POST', 'path' => "students/{$this->s->id}/workouts", 'json' => ['name' => 'X', 'days' => []]], $data);
        $this->assertFalse($bad['executed']);
        $this->assertSame([], $none);
    }
}
