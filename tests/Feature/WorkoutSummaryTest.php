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
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Treino finalizado: nota/recado do aluno, "Treinos de hoje" no painel e resumo das 20h no WhatsApp do personal. */
class WorkoutSummaryTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-token-0123456789abcdef0123456789abcdef';

    private User $p;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.assistant.token' => self::TOKEN]);
        Carbon::setTestNow('2026-12-15 10:00:00');
        $this->p = User::factory()->create(['role' => 'personal', 'name' => 'Eduardo Luiz', 'phone' => '(45) 99999-8888',
            'is_active' => true, 'max_students' => 0]);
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
        $d = WorkoutDay::create(['workout_plan_id' => $w->id, 'name' => 'Treino A - Peito', 'order' => 1]);
        $e = Exercise::create(['workout_day_id' => $d->id, 'name' => 'Supino', 'sets' => 3, 'reps' => '12', 'order' => 1]);
        Exercise::create(['workout_day_id' => $d->id, 'name' => 'Crucifixo', 'sets' => 3, 'reps' => '12', 'order' => 2]);

        return [$s, $w, $d, $e];
    }

    private function finish(User $s, WorkoutPlan $w, WorkoutDay $d, Exercise $e, int $duration = 2700): int
    {
        if (! WorkoutLog::where('student_id', $s->id)->where('exercise_id', $e->id)->whereDate('date', now()->toDateString())->exists()) {
            WorkoutLog::create(['student_id' => $s->id, 'exercise_id' => $e->id, 'date' => now()->toDateString(), 'completed_at' => now()]);
        }

        return (int) $this->actingAs($s)->postJson(route('student.workout.finish', [$w, $d]), ['duration' => $duration])
            ->assertOk()->json('checkin_id');
    }

    private function api()
    {
        return $this->withHeaders(['Authorization' => 'Bearer ' . self::TOKEN, 'Accept' => 'application/json']);
    }

    public function test_finalizar_registra_e_aluno_avalia_so_o_proprio_treino(): void
    {
        [$ana, $w, $d, $e] = $this->student('Ana Paula');

        // Sem exercício marcado: nada registrado
        $this->actingAs($ana)->postJson(route('student.workout.finish', [$w, $d]))->assertOk()->assertJsonPath('checkin_id', null);
        $this->assertSame(0, WorkoutCheckin::count());

        $id = $this->finish($ana, $w, $d, $e);
        $c = WorkoutCheckin::findOrFail($id);
        $this->assertSame([1, 2, 45], [$c->exercises_done, $c->exercises_total, $c->minutes()]);

        // Finalizar de novo no mesmo dia atualiza o mesmo registro
        $this->assertSame($id, $this->finish($ana, $w, $d, $e));
        $this->assertSame(1, WorkoutCheckin::count());

        $this->actingAs($ana)->postJson(url("/aluno/treino/checkin/{$id}"), ['rating' => 'pesado'])->assertOk();
        $this->actingAs($ana)->postJson(url("/aluno/treino/checkin/{$id}"), ['note' => 'Senti o ombro'])->assertOk();
        $c->refresh();
        $this->assertSame(['pesado', 'Senti o ombro'], [$c->rating, $c->note]);
        $this->assertTrue($c->needsAttention());

        $this->actingAs($ana)->postJson(url("/aluno/treino/checkin/{$id}"), ['rating' => 'xyz'])->assertStatus(422);
        [$bia] = $this->student('Bia');
        $this->actingAs($bia)->postJson(url("/aluno/treino/checkin/{$id}"), ['rating' => 'bom'])->assertForbidden();
    }

    public function test_painel_mostra_treinos_de_hoje_e_liga_desliga_o_resumo(): void
    {
        [$ana, $w, $d, $e] = $this->student('Ana Paula');
        $this->actingAs($this->p)->get(route('personal.dashboard'))->assertOk()
            ->assertSee('Treinos de hoje')->assertSee('Ninguém finalizou treino hoje ainda');

        $id = $this->finish($ana, $w, $d, $e);
        WorkoutCheckin::whereKey($id)->update(['rating' => 'bom', 'note' => 'Aumentei a carga']);

        $this->actingAs($this->p)->get(route('personal.dashboard'))->assertOk()
            ->assertSee('Ana Paula')->assertSee('Treino A - Peito')->assertSee('1/2 exercícios')
            ->assertSee('Aumentei a carga')->assertSee('Resumo às 20h ligado');

        $this->actingAs($this->p)->post(route('personal.workout-summary'), ['on' => 0])->assertRedirect();
        $this->assertFalse($this->p->fresh()->workout_summary);
        $this->actingAs($this->p->fresh())->get(route('personal.dashboard'))->assertOk()->assertSee('Resumo às 20h desligado');
    }

    public function test_resumo_so_depois_das_20h_uma_vez_por_dia(): void
    {
        [$ana, $w, $d, $e] = $this->student('Ana Paula');
        [$bia, $w2, $d2, $e2] = $this->student('Bia Souza');
        $this->finish($ana, $w, $d, $e);
        $id = $this->finish($bia, $w2, $d2, $e2);
        WorkoutCheckin::whereKey($id)->update(['rating' => 'pesado', 'note' => 'Joelho doeu']);

        // Antes das 20h: nada
        $this->api()->getJson('/api/assistant/system/workouts-summary/due')->assertOk()->assertJsonCount(0, 'summaries');

        Carbon::setTestNow('2026-12-15 20:05:00');
        $res = $this->api()->getJson('/api/assistant/system/workouts-summary/due')->assertOk()
            ->assertJsonCount(1, 'summaries')->assertJsonPath('summaries.0.to', '5545999998888')
            ->assertJsonPath('summaries.0.count', 2);
        $msg = $res->json('summaries.0.message');
        $this->assertStringContainsString('Boa noite, Eduardo! Hoje 2 alunos treinaram', $msg);
        $this->assertStringContainsString('⚠️ *Bia Souza*', $msg);
        $this->assertStringContainsString('Recado: "Joelho doeu"', $msg);
        $this->assertLessThan(strpos($msg, 'Ana Paula'), strpos($msg, 'Bia Souza')); // quem precisa de atenção vem antes

        $this->api()->postJson("/api/assistant/system/workouts-summary/{$this->p->id}/sent")->assertOk()->assertJsonPath('updated', true);
        $this->api()->getJson('/api/assistant/system/workouts-summary/due')->assertOk()->assertJsonCount(0, 'summaries');

        // Desligado: não vai
        Carbon::setTestNow('2026-12-16 20:10:00');
        $this->finish($ana, $w, $d, $e);
        $this->p->forceFill(['workout_summary' => false])->save();
        $this->api()->getJson('/api/assistant/system/workouts-summary/due')->assertOk()->assertJsonCount(0, 'summaries');

        $this->flushHeaders()->getJson('/api/assistant/system/workouts-summary/due')->assertStatus(401);
    }
}
