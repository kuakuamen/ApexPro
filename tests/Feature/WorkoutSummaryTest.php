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
use App\Support\WorkoutSummary;
use Illuminate\Support\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Treino finalizado: nota/recado do aluno, "Treinos de hoje" no painel e resumo das 5h no WhatsApp do personal. */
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
            ->assertSee('Aumentei a carga')->assertSee('Resumo às 5h ligado');

        $this->actingAs($this->p)->post(route('personal.workout-summary'), ['on' => 0])->assertRedirect();
        $this->assertFalse($this->p->fresh()->workout_summary);
        $this->actingAs($this->p->fresh())->get(route('personal.dashboard'))->assertOk()->assertSee('Resumo desligado');
    }

    private function due(): \Illuminate\Testing\TestResponse
    {
        return $this->api()->getJson('/api/assistant/system/workouts-summary/due')->assertOk();
    }

    private function sent(): void
    {
        $this->api()->postJson("/api/assistant/system/workouts-summary/{$this->p->id}/sent")->assertOk()->assertJsonPath('updated', true);
    }

    public function test_resumo_sai_as_5h_com_o_dia_anterior_inteiro_uma_vez_so(): void
    {
        [$ana, $w, $d, $e] = $this->student('Ana Paula');
        [$bia, $w2, $d2, $e2] = $this->student('Bia Souza');
        Carbon::setTestNow('2026-12-15 00:00:30');
        $this->finish($ana, $w, $d, $e);
        Carbon::setTestNow('2026-12-15 23:59:30'); // treinou tarde da noite: entra
        $id = $this->finish($bia, $w2, $d2, $e2);
        WorkoutCheckin::whereKey($id)->update(['rating' => 'pesado', 'note' => 'Joelho doeu']);
        $this->due()->assertJsonCount(0, 'summaries'); // à noite não vai mais nada

        [$caio, $w3, $d3, $e3] = $this->student('Caio Lima');
        Carbon::setTestNow('2026-12-16 00:00:30'); // já é o dia seguinte: fica para o outro resumo
        $this->finish($caio, $w3, $d3, $e3);
        Carbon::setTestNow('2026-12-16 04:59:59');
        $this->due()->assertJsonCount(0, 'summaries');

        Carbon::setTestNow('2026-12-16 05:00:00');
        $res = $this->due()->assertJsonCount(1, 'summaries')->assertJsonPath('summaries.0.to', '554599998888')->assertJsonPath('summaries.0.count', 2);
        $msg = $res->json('summaries.0.message');
        $this->assertStringContainsString('Bom dia, Eduardo! Treinos de ontem, 15/12: 2 alunos treinaram.', $msg);
        $this->assertStringContainsString('⚠️ *Bia Souza*', $msg);
        $this->assertStringContainsString('Recado: "Joelho doeu"', $msg);
        $this->assertStringNotContainsString('Caio', $msg);
        $this->assertStringNotContainsString('noite', $msg);
        $this->assertLessThan(strpos($msg, 'Ana Paula'), strpos($msg, 'Bia Souza')); // quem precisa de atenção vem antes

        $this->sent();
        $this->assertSame('2026-12-15', Carbon::parse($this->p->fresh()->workout_summary_sent_on)->toDateString());
        $this->due()->assertJsonCount(0, 'summaries');

        // No outro dia vai só o Caio; em dia sem treino não vai nada
        Carbon::setTestNow('2026-12-17 05:05:00');
        $this->assertStringContainsString('Caio Lima', $this->due()->assertJsonPath('summaries.0.count', 1)->json('summaries.0.message'));
        $this->sent();
        Carbon::setTestNow('2026-12-18 05:05:00');
        $this->due()->assertJsonCount(0, 'summaries');
    }

    public function test_robo_fora_as_5h_manda_ate_o_meio_dia(): void
    {
        [$ana, $w, $d, $e] = $this->student('Ana Paula');
        $this->finish($ana, $w, $d, $e);
        Carbon::setTestNow('2026-12-16 11:59:00');
        $this->due()->assertJsonCount(1, 'summaries');
        Carbon::setTestNow('2026-12-16 12:00:00');
        $this->due()->assertJsonCount(0, 'summaries');
    }

    /** Troca das 20h para as 5h: o que já saiu às 20h não repete; o que não saiu vai na manhã seguinte. */
    public function test_troca_de_horario_nao_repete_nem_perde_dia(): void
    {
        [$ana, $w, $d, $e] = $this->student('Ana Paula');
        $this->finish($ana, $w, $d, $e);

        // Publicado de manhã, com o resumo de ontem (14) já enviado às 20h: o do dia 14 não repete e o do dia 15 vai no dia 16
        $this->p->forceFill(['workout_summary_sent_on' => '2026-12-14'])->save();
        $this->due()->assertJsonCount(0, 'summaries');
        Carbon::setTestNow('2026-12-16 05:00:00');
        $this->due()->assertJsonCount(1, 'summaries');

        // Publicado depois das 20h do dia 15, com o resumo do dia 15 já enviado: não repete
        $this->p->forceFill(['workout_summary_sent_on' => '2026-12-15'])->save();
        $this->due()->assertJsonCount(0, 'summaries');
    }

    /** O servidor roda em UTC: 5h é no horário de Brasília (8h UTC), e o dia vira à meia-noite de Brasília (3h UTC). */
    public function test_horario_de_brasilia_com_servidor_em_utc(): void
    {
        $this->assertSame('America/Sao_Paulo', config('app.timezone'));
        [$ana, $w, $d, $e] = $this->student('Ana Paula');
        Carbon::setTestNow(Carbon::parse('2026-12-16 02:30:00', 'UTC')->setTimezone('America/Sao_Paulo')); // 23h30 do dia 15
        $this->finish($ana, $w, $d, $e);
        Carbon::setTestNow(Carbon::parse('2026-12-16 07:59:00', 'UTC')->setTimezone('America/Sao_Paulo'));
        $this->due()->assertJsonCount(0, 'summaries');
        Carbon::setTestNow(Carbon::parse('2026-12-16 08:00:00', 'UTC')->setTimezone('America/Sao_Paulo'));
        $this->assertStringContainsString('ontem, 15/12', $this->due()->assertJsonCount(1, 'summaries')->json('summaries.0.message'));
    }

    public function test_resumo_desligado_ou_sem_chave_nao_vai(): void
    {
        [$ana, $w, $d, $e] = $this->student('Ana Paula');
        $this->finish($ana, $w, $d, $e);
        Carbon::setTestNow('2026-12-16 05:10:00');
        $this->p->forceFill(['workout_summary' => false])->save();
        $this->due()->assertJsonCount(0, 'summaries');
        $this->flushHeaders()->getJson('/api/assistant/system/workouts-summary/due')->assertStatus(401);
    }

    // ─── Horário de cada personal ───────────────────────────────────────────

    private function ask(string $method, string $path, array $body = [])
    {
        return $this->withHeaders(['Authorization' => 'Bearer ' . self::TOKEN, 'X-Whatsapp-From' => '5545999998888'])->json($method, "/api/assistant/{$path}", $body);
    }

    private function at(string $when): void
    {
        Carbon::setTestNow($when);
    }

    public function test_horarios_aceitos(): void
    {
        foreach (['22h' => '22:00', '22:30' => '22:30', '7' => '07:00', '6h05' => '06:05', '0:00' => '00:00', '23:30' => '23:30', '5 horas' => '05:00'] as $in => $out) {
            $this->assertSame($out, WorkoutSummary::parseTime((string) $in), (string) $in);
        }
        foreach (['22:03', '24:00', '23:35', '23:55', '10:60', 'noite', '', '-1', '22:0'] as $bad) {
            $this->assertNull(WorkoutSummary::parseTime($bad), $bad);
        }
    }

    public function test_assessor_mostra_muda_e_desliga_so_o_do_proprio_personal(): void
    {
        $other = User::factory()->create(['role' => 'personal', 'phone' => '(45) 98888-7777', 'is_active' => true]);
        $this->ask('GET', 'settings/workout-summary')->assertOk()->assertJson(['on' => true, 'time' => '05:00',
            'description' => 'resumo ligado, todo dia às 5h, com os treinos do dia anterior inteiro']);

        $this->ask('POST', 'settings/workout-summary/preview', ['time' => '22h'])->assertOk()->assertJsonPath('title', 'todo dia às 22h')
            ->assertJsonPath('changes.1', 'Vai ficar: resumo ligado, todo dia às 22h, com os treinos do próprio dia, até essa hora')->assertJsonPath('warnings', []);
        $this->assertSame('05:00', $this->p->fresh()->workout_summary_time); // prévia não grava

        $this->ask('PATCH', 'settings/workout-summary', ['time' => '22h'])->assertOk()->assertJsonPath('time', '22:00');
        $this->ask('PATCH', 'settings/workout-summary', ['on' => false])->assertOk();
        $me = $this->p->fresh();
        $this->assertSame([false, '22:00'], [$me->workout_summary, $me->workout_summary_time]);
        $this->assertSame([true, '05:00'], [$other->fresh()->workout_summary, $other->fresh()->workout_summary_time]);

        // Desligado continua desligado se ele só mudar a hora
        $this->assertStringContainsString('está desligado', $this->ask('POST', 'settings/workout-summary/preview', ['time' => '06:00'])->assertOk()->json('warnings.0'));
        $this->ask('PATCH', 'settings/workout-summary', ['time' => '06:00'])->assertOk()->assertJsonPath('on', false);

        $this->ask('PATCH', 'settings/workout-summary', ['time' => '22:03'])->assertStatus(422)->assertJsonPath('error', 'bad_time');
        $this->ask('PATCH', 'settings/workout-summary', [])->assertStatus(422);
        $this->ask('PATCH', 'settings/workout-summary', ['on' => true, 'personal_id' => $other->id])->assertStatus(422)->assertJsonPath('error', 'unknown_field');
    }

    public function test_meu_assessor_pede_confirmacao_antes_de_mudar(): void
    {
        $this->app->make(\Illuminate\Contracts\Http\Kernel::class);
        $this->actingAs($this->p);
        $api = new \App\Services\Assessor\AssessorApi($this->p, new \App\Services\Assessor\AssessorStore($this->p));
        $data = ['pending' => [], 'attachments' => []];
        [$r, $cards] = $api->run(['method' => 'PATCH', 'path' => 'settings/workout-summary', 'json' => ['time' => '22:00']], $data);
        $this->assertSame('needs_confirmation', $r['error']);
        $this->assertStringContainsString('todo dia às 22h', json_encode([$r, $cards], JSON_UNESCAPED_UNICODE));
        $this->assertSame('05:00', $this->p->fresh()->workout_summary_time);
        $api->runPending(array_key_first($data['pending']), $data);
        $this->assertSame('22:00', $this->p->fresh()->workout_summary_time);
    }

    public function test_noite_traz_o_proprio_dia_e_meio_dia_e_a_divisa(): void
    {
        [$ana, $w, $d, $e] = $this->student('Ana Paula');
        $this->finish($ana, $w, $d, $e); // 15/12 às 10h
        $this->p->forceFill(['workout_summary_time' => '22:00'])->save();
        $this->at('2026-12-15 21:59:00');
        $this->due()->assertJsonCount(0, 'summaries');
        $this->at('2026-12-15 22:00:00');
        $msg = $this->due()->assertJsonCount(1, 'summaries')->json('summaries.0.message');
        $this->assertStringContainsString('Boa noite, Eduardo! Treinos de hoje, 15/12, até 22h: 1 aluno treinou.', $msg);
        $this->sent();
        $this->assertSame('2026-12-15', $this->p->fresh()->workout_summary_sent_on->toDateString());
        $this->due()->assertJsonCount(0, 'summaries');

        $this->p->forceFill(['workout_summary_sent_on' => null, 'workout_summary_time' => '11:55'])->save();
        $this->at('2026-12-16 11:55:00');
        $this->assertStringContainsString('ontem, 15/12', $this->due()->json('summaries.0.message'));
        $this->p->forceFill(['workout_summary_time' => '12:00'])->save();
        $this->at('2026-12-15 12:00:00');
        $this->assertStringContainsString('Boa tarde, Eduardo! Treinos de hoje, 15/12, até 12h', $this->due()->json('summaries.0.message'));
    }

    public function test_envio_que_passa_da_meia_noite_marca_o_dia_certo(): void
    {
        [$ana, $w, $d, $e] = $this->student('Ana Paula');
        $this->finish($ana, $w, $d, $e);
        $this->p->forceFill(['workout_summary_time' => '23:30'])->save();
        $this->at('2026-12-15 23:44:00');
        $this->due()->assertJsonCount(1, 'summaries');
        $this->at('2026-12-16 00:05:00');
        $this->sent();
        $this->assertSame('2026-12-15', $this->p->fresh()->workout_summary_sent_on->toDateString());
    }

    /** Troca de horário a qualquer momento: nunca repete um dia, e se algum ficar sem resumo o personal é avisado antes. */
    public function test_trocar_o_horario_nao_repete_nem_pula_dia_sem_avisar(): void
    {
        [$ana, $w, $d, $e] = $this->student('Ana Paula');
        foreach (['12', '13', '14', '15', '16', '17', '18'] as $day) { // treina todo dia às 9h
            $this->at("2026-12-{$day} 09:00:00");
            $this->finish($ana, $w, $d, $e);
        }
        $times = ['00:00', '05:00', '11:00', '12:00', '20:00', '23:30'];
        foreach ($times as $old) {
            foreach ($times as $new) {
                foreach (['00:30', '04:00', '07:00', '11:30', '13:00', '19:30', '21:00', '23:50'] as $change) {
                    $case = "{$old} -> {$new} às {$change}";
                    User::whereKey($this->p->id)->update(['workout_summary' => true, 'workout_summary_time' => $old, 'workout_summary_sent_on' => '2026-12-12']);
                    $got = [];
                    $warned = [];
                    $changed = false;
                    for ($t = Carbon::parse('2026-12-14 00:00:00'); $t->lt('2026-12-18 00:00:00'); $t->addMinutes(30)) {
                        if (! $changed && $t->gte("2026-12-15 {$change}")) {
                            $me = $this->p->fresh();
                            $next = (clone $me)->forceFill(['workout_summary_time' => $new]);
                            foreach (WorkoutSummary::skippedDays($me, $next, Carbon::parse("2026-12-15 {$change}")) as $msg) {
                                preg_match('/dia (\d\d)/', $msg, $m);
                                $warned[] = (int) $m[1];
                            }
                            $me->forceFill(['workout_summary_time' => $new])->save();
                            $changed = true;
                        }
                        foreach (WorkoutSummary::due($t->copy()) as $r) {
                            $got[] = $r['day']->day;
                            $r['personal']->forceFill(['workout_summary_sent_on' => WorkoutSummary::sentDay($r['personal'], $t->copy())->toDateString()])->save();
                        }
                    }
                    $this->assertSame(array_values(array_unique($got)), $got, "repetiu: {$case}");
                    $missing = array_values(array_diff([13, 14, 15, 16], $got));
                    sort($missing);
                    if ($old >= '12:00') { // à noite, o dia 13 já tinha saído antes do período do teste
                        $missing = array_values(array_diff($missing, [13]));
                        $warned = array_values(array_diff($warned, [13]));
                    }
                    $this->assertSame($missing, $warned, "pulou sem avisar (ou avisou à toa): {$case}; recebeu " . implode(',', $got));
                }
            }
        }
    }

    public function test_painel_muda_o_horario(): void
    {
        $this->student('Ana Paula');
        $this->actingAs($this->p)->post(route('personal.workout-summary'), ['time' => '22:00'])->assertRedirect()->assertSessionHas('success');
        $me = $this->p->fresh();
        $this->assertSame([true, '22:00'], [$me->workout_summary, $me->workout_summary_time]);
        $this->actingAs($me)->get(route('personal.dashboard'))->assertOk()->assertSee('Resumo às 22h ligado')->assertSee('Mudar horário');
        $this->actingAs($me)->post(route('personal.workout-summary'), ['time' => '22:03'])->assertSessionHas('error');
        $this->assertSame('22:00', $this->p->fresh()->workout_summary_time);
    }

    public function test_coluna_nova_volta_atras(): void
    {
        $m = require database_path('migrations/2026_12_29_120000_add_workout_summary_time_to_users.php');
        $m->down();
        $this->assertFalse(\Schema::hasColumn('users', 'workout_summary_time'));
        $this->assertTrue(\Schema::hasColumn('users', 'workout_summary_sent_on'));
        $m->up();
        $this->assertSame('05:00', User::find($this->p->id)->workout_summary_time);
    }
}
