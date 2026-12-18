<?php

namespace Tests\Feature;

use App\Models\BodyMeasurement;
use App\Models\Exercise;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Models\WorkoutDay;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** App do aluno: visual novo, execução série a série, evolução com PDF e segurança. */
class StudentAppTest extends TestCase
{
    use RefreshDatabase;

    private User $p;
    private User $s;
    private WorkoutPlan $w;
    private WorkoutDay $d;
    private Exercise $e;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->p = User::factory()->create(['role' => 'personal', 'name' => 'Eduardo Lima', 'phone' => '(45) 99999-8888', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->s = $this->student('Ana Souza');

        $this->w = WorkoutPlan::create(['student_id' => $this->s->id, 'personal_id' => $this->p->id, 'name' => 'Hipertrofia', 'is_active' => true]);
        $this->d = WorkoutDay::create(['workout_plan_id' => $this->w->id, 'name' => 'Treino A', 'order' => 1]);
        $this->e = Exercise::create(['workout_day_id' => $this->d->id, 'name' => 'Supino reto', 'sets' => 3, 'reps' => '12/10/8',
            'load' => '30/35/40', 'rest_time' => '90', 'observation' => 'Desça devagar', 'order' => 1]);
    }

    private function student(string $name): User
    {
        $u = User::factory()->create(['role' => 'aluno', 'name' => $name, 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $u->id, 'type' => 'personal']);

        return $u;
    }

    public function test_inicio_mostra_personal_whatsapp_e_navegacao_nova(): void
    {
        $this->actingAs($this->s)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('apx-student', false)
            ->assertSee('Treino de hoje')
            ->assertSee('Começar treino')
            ->assertSee('Falar com Eduardo')
            ->assertSee('https://wa.me/5545999998888', false)
            ->assertSee('Evolução');
    }

    public function test_execucao_usa_as_series_do_personal_sem_carga_inventada(): void
    {
        $r = $this->actingAs($this->s)->get(route('student.workout.active', ['workout' => $this->w, 'day' => $this->d]))->assertOk();
        $plan = $r->viewData('plan');

        $this->assertSame('1min30', $plan[0]['rest_label']);
        $this->assertSame(['12', '10', '8'], array_column($plan[0]['rows'], 'target_reps'));
        $this->assertSame(['30', '35', '40'], array_column($plan[0]['rows'], 'target_load'));
        $r->assertDontSee('placeholder="60"', false)->assertSee('Recado de Eduardo');
    }

    public function test_video_3d_do_catalogo_roda_sozinho_em_loop_com_capa(): void
    {
        $dir = public_path('media/exercicios/videos');
        $criouDir = ! is_dir($dir);
        @mkdir($dir, 0775, true);
        $jpg = $dir . '/teste-video-3d.jpg';
        file_put_contents($jpg, 'x');
        try {
            $url = rtrim((string) config('app.url'), '/') . '/media/exercicios/videos/teste-video-3d.mp4';
            $this->e->update(['video_url' => $url]);

            $plan = $this->actingAs($this->s)->get(route('student.workout.active', ['workout' => $this->w, 'day' => $this->d]))
                ->assertOk()
                ->assertSee('autoplay loop muted playsinline', false)
                ->viewData('plan');

            $this->assertSame('clip', $plan[0]['media_type']);
            $this->assertStringEndsWith('/media/exercicios/videos/teste-video-3d.jpg', (string) $plan[0]['poster']);
            $this->assertNull(\App\Support\SetPlan::posterUrl(str_replace('teste-video-3d', 'nao-existe', $url)));
        } finally {
            @unlink($jpg);
            $criouDir && @rmdir($dir);
        }
    }

    public function test_carga_e_repeticoes_ficam_salvas_e_aparecem_na_proxima_vez(): void
    {
        $this->actingAs($this->s)->postJson(route('student.exercise.toggle', $this->e->id), [
            'mode' => 'complete',
            'sets' => [['kg' => '32', 'reps' => '12', 'done' => true], ['kg' => '36', 'reps' => '10', 'done' => true]],
        ])->assertOk()->assertJson(['status' => 'completed']);

        $log = WorkoutLog::where('student_id', $this->s->id)->where('exercise_id', $this->e->id)->first();
        $this->assertSame('32', $log->sets_data[0]['kg']);
        $this->assertSame('10', $log->sets_data[1]['reps']);

        // Num outro dia, o app mostra "Última vez"
        $log->update(['date' => now()->subDays(3)->toDateString()]);
        $plan = $this->actingAs($this->s)->get(route('student.workout.active', ['workout' => $this->w, 'day' => $this->d]))->viewData('plan');
        $this->assertContains('32 kg × 12', $plan[0]['last']['sets']);
    }

    public function test_aluno_nao_marca_exercicio_de_outro_aluno(): void
    {
        $outro = $this->student('Bruno Reis');

        $this->actingAs($outro)->postJson(route('student.exercise.toggle', $this->e->id), ['mode' => 'complete'])
            ->assertStatus(403);
        $this->assertSame(0, WorkoutLog::count());
    }

    public function test_treino_de_dias_anteriores_nao_aparece_como_feito_hoje(): void
    {
        WorkoutLog::create(['student_id' => $this->s->id, 'exercise_id' => $this->e->id, 'date' => now()->subDays(2)->toDateString(), 'completed_at' => now()->subDays(2)]);

        $this->actingAs($this->s)->get(route('workouts.show', $this->w))
            ->assertOk()->assertSee('Progresso de Hoje')->assertDontSee('Feito hoje');

        WorkoutLog::create(['student_id' => $this->s->id, 'exercise_id' => $this->e->id, 'date' => now('America/Sao_Paulo')->toDateString(), 'completed_at' => now()]);

        $this->actingAs($this->s)->get(route('workouts.show', $this->w))->assertSee('Feito hoje');
    }

    public function test_evolucao_lista_avaliacoes_e_aluno_baixa_so_o_pdf_dele(): void
    {
        $m = BodyMeasurement::create(['student_id' => $this->s->id, 'professional_id' => $this->p->id, 'date' => '2026-11-10', 'weight' => 72.4, 'body_fat' => 21]);
        BodyMeasurement::create(['student_id' => $this->s->id, 'professional_id' => $this->p->id, 'date' => '2026-10-01', 'weight' => 75]);

        $this->actingAs($this->s)->get(route('student.progress'))
            ->assertOk()
            ->assertSee('Minhas avaliações')
            ->assertSee('Avaliação de 10/11/2026')
            ->assertSee(route('student.measurements.pdf', $m), false)
            ->assertSee('kg desde o início');

        $this->actingAs($this->s)->get(route('student.measurements.pdf', $m))
            ->assertOk()->assertHeader('content-type', 'application/pdf');

        $outro = $this->student('Bruno Reis');
        $this->actingAs($outro)->get(route('student.measurements.pdf', $m))->assertForbidden();

        // A tela antiga de evolução leva para a nova
        $this->actingAs($this->s)->get(route('student.evolution'))->assertRedirect(route('student.progress'));
    }

    public function test_perfil_e_dieta_do_aluno_no_visual_novo(): void
    {
        $diet = \App\Models\DietPlan::create(['student_id' => $this->s->id, 'nutritionist_id' => $this->p->id, 'name' => 'Plano de cutting', 'is_active' => true]);
        $cafe = $diet->meals()->create(['name' => 'Café da manhã', 'time' => '07:30', 'order' => 0]);
        $cafe->foods()->create(['name' => 'Ovos', 'quantity' => '2 un', 'calories' => '150']);
        $cafe->foods()->create(['name' => 'Pão', 'quantity' => '1 un', 'calories' => '1.200']);

        $this->actingAs($this->s)->get(route('student.profile'))
            ->assertOk()->assertSee('Seu personal')->assertSee('Eduardo Lima')->assertSee('Sair da conta');

        $this->actingAs($this->s)->get(route('diets.show', $diet))
            ->assertOk()->assertSee('Plano de cutting')->assertSee('1.350 kcal por dia');

        // A tela inicial soma as calorias do mesmo jeito
        $this->actingAs($this->s)->get(route('student.dashboard'))->assertSee('1.350 kcal');
    }
}
