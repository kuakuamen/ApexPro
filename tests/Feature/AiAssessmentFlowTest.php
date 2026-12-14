<?php

namespace Tests\Feature;

use App\Models\BodyMeasurement;
use App\Models\Exercise;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Models\WorkoutPlan;
use App\Services\AiAnalysisService;
use App\Support\PostureFigure;
use App\Support\PostureReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Avaliação com IA: tela em 4 passos, rotina enviada à IA, resultado com bonecos e treino no editor novo. */
class AiAssessmentFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function setupPersonal(): array
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create([
            'user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addYear(),
        ]);
        $s = User::factory()->create(['role' => 'aluno', 'name' => 'Fernanda Lima', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);

        return [$p, $s];
    }

    private function analysis(): array
    {
        return [
            'posture_analysis' => [
                'lordosis' => 'Severidade: moderada. Evidencias visuais: Curvatura lombar aumentada. Impacto funcional: Sobrecarga lombar. Prioridade de correcao: alta.',
                'scoliosis' => 'Severidade: ausente. Evidencias visuais: Coluna alinhada. Impacto funcional: Nenhum. Prioridade de correcao: baixa.',
                'knees' => 'Severidade: leve. Evidencias visuais: Leve valgo dinâmico. Impacto funcional: Menor estabilidade. Prioridade de correcao: media.',
            ],
            'suggested_focus' => ['strengthen' => ['glúteo médio'], 'stretch' => 'flexores do quadril, peitoral menor'],
            'workout_recommendation' => ['type' => 'Hipertrofia', 'priority' => 'Core', 'days' => [
                ['name' => 'Treino A', 'exercises' => [['name' => 'Prancha', 'sets' => 3, 'reps' => '40s', 'rest' => 45, 'notes' => 'Quadril neutro']]],
            ]],
            'risk_factors' => ['high' => ['Sobrecarga lombar'], 'medium' => [], 'low' => []],
        ];
    }

    public function test_index_shows_steps_student_card_and_routine_options(): void
    {
        [$p, $s] = $this->setupPersonal();
        BodyMeasurement::forceCreate(['student_id' => $s->id, 'professional_id' => $p->id, 'date' => now()->toDateString(), 'weight' => 68, 'height' => 165, 'pain_points' => 'Joelho esquerdo ao agachar']);

        $this->actingAs($p)->get(route('personal.ai-assessment.index'))
            ->assertOk()
            ->assertSee('Objetivo e rotina')
            ->assertSee('Dias por semana')
            ->assertSee('name="training_location"', false)
            ->assertSee('Joelho esquerdo ao agachar')
            ->assertSee('1,65')
            ->assertSee('Uso de IA hoje');
    }

    public function test_no_image_flow_sends_routine_to_ai_and_shows_new_review(): void
    {
        [$p, $s] = $this->setupPersonal();
        $result = $this->analysis();
        $result['posture_analysis'] = ['general_assessment' => 'Aluna sem lesões.', 'recommendations' => ['Fortalecer o core']];

        $this->mock(AiAnalysisService::class, function ($mock) use ($result) {
            $mock->shouldReceive('generateWorkoutWithoutImages')->once()
                ->withArgs(fn ($data) => $data['days_per_week'] === 4 && $data['session_minutes'] === 45 && $data['training_location'] === 'casa')
                ->andReturn($result);
        });

        $this->actingAs($p)->post(route('personal.ai-assessment.analyze-no-images'), [
            'student_id' => $s->id, 'goal' => 'Hipertrofia', 'experience_level' => 'Iniciante',
            'days_per_week' => '4', 'session_minutes' => '45', 'training_location' => 'casa',
        ])->assertOk()
            ->assertSee('Resultado da análise')
            ->assertSee('Aluna sem lesões.')
            ->assertSee('Sessões do treino')
            ->assertSee('Aprovar e enviar para o aluno')
            ->assertSee('name="workout_name"', false);
    }

    public function test_review_shows_medical_restrictions_and_flagged_exercises(): void
    {
        [$p, $s] = $this->setupPersonal();
        $result = $this->analysis();
        $result['posture_analysis'] = ['general_assessment' => 'Ok.'];
        $result['medical_restrictions'] = [['restriction' => 'Agachamento com no máximo 90° de flexão do joelho', 'source' => 'Laudo do ortopedista'], ['restriction' => '', 'source' => 'x']];
        $result['workout_recommendation']['days'][0]['exercises'][] = ['name' => 'Agachamento no Smith', 'sets' => 3, 'reps' => '10', 'rest' => 60, 'notes' => 'RESTRIÇÃO MÉDICA: descer no máximo até 90° de joelho'];

        $this->mock(AiAnalysisService::class, fn ($mock) => $mock->shouldReceive('generateWorkoutWithoutImages')->once()->andReturn($result));

        $this->actingAs($p)->post(route('personal.ai-assessment.analyze-no-images'), [
            'student_id' => $s->id, 'goal' => 'Hipertrofia', 'experience_level' => 'Iniciante',
        ])->assertOk()
            ->assertSee('Restrições médicas')
            ->assertSee('Agachamento com no máximo 90° de flexão do joelho')
            ->assertSee('Laudo do ortopedista')
            ->assertSee('Exercícios ajustados pela IA (1)')
            ->assertSee('RESTRIÇÃO MÉDICA: descer no máximo até 90° de joelho')
            ->assertDontSee('A IA não marcou nenhum exercício');
    }

    public function test_review_without_restrictions_has_no_medical_box(): void
    {
        [$p, $s] = $this->setupPersonal();
        $result = $this->analysis();
        $this->mock(AiAnalysisService::class, fn ($mock) => $mock->shouldReceive('generateWorkoutWithoutImages')->once()->andReturn($result));

        $this->actingAs($p)->post(route('personal.ai-assessment.analyze-no-images'), [
            'student_id' => $s->id, 'goal' => 'Hipertrofia', 'experience_level' => 'Iniciante',
        ])->assertOk()->assertDontSee('Restrições médicas');
    }

    public function test_posture_report_reads_severity_type_and_order(): void
    {
        $cards = PostureReport::cards($this->analysis());

        $this->assertSame(['lordosis', 'knees', 'scoliosis'], array_column($cards, 'key'));
        $this->assertSame('moderada', $cards[0]['severity']);
        $this->assertSame('hyper', $cards[0]['variant']);
        $this->assertSame('alta', $cards[0]['priority']);
        $this->assertSame('Curvatura lombar aumentada.', $cards[0]['evidence']);
        $this->assertSame('valgus', $cards[1]['variant']);
        $this->assertFalse($cards[2]['present']);
        $this->assertSame('varus', PostureReport::card('knees', 'Severidade: leve. Evidencias visuais: joelho varo.')['variant']);
        $this->assertSame('uneven', PostureReport::card('shoulders', 'Severidade: leve. Evidencias visuais: ombro direito mais alto.')['variant']);
        $this->assertSame('c', PostureReport::card('scoliosis', 'Severidade: leve. Evidencias visuais: curva em C para a direita.')['variant']);

        foreach (['lordosis' => 'hyper', 'scoliosis' => 's', 'shoulders' => 'forward', 'head_position' => 'tilt', 'knees' => 'hyperext', 'feet' => 'pronation'] as $k => $v) {
            $this->assertStringStartsWith('<svg', PostureFigure::svg($k, $v, 2, 't' . $k));
        }
    }

    public function test_review_shows_figures_and_workout_editor(): void
    {
        [$p, $s] = $this->setupPersonal();
        $this->actingAs($p);

        $html = view('personal.ai-assessment.review', [
            'student' => $s, 'analysisResult' => $this->analysis(), 'allExercises' => collect(), 'catalogExercises' => [],
            'frontPath' => 'assessments/a.jpg', 'sidePath' => null, 'backPath' => null,
            'request' => \Illuminate\Http\Request::create('/', 'POST', ['goal' => 'Hipertrofia', 'experience_level' => 'Iniciante']),
        ])->withErrors([])->render();

        $this->assertStringContainsString('Hiperlordose lombar', $html);
        $this->assertStringContainsString('Joelhos valgos', $html);
        $this->assertStringContainsString('Sem desvio', $html);
        $this->assertStringContainsString('Sobrecarga lombar', $html);
        $this->assertStringContainsString('Refazer com IA', $html);
        $this->assertStringContainsString('"exercise_type":"seconds"', $html);
        $this->assertStringContainsString('"rest":"45"', $html);
    }

    public function test_store_saves_new_editor_fields(): void
    {
        [$p, $s] = $this->setupPersonal();

        $this->actingAs($p)->post(route('personal.ai-assessment.store'), [
            'student_id' => $s->id, 'goal' => 'Hipertrofia', 'workout_name' => 'Treino IA',
            'ai_analysis_data' => json_encode($this->analysis()),
            'days' => [[
                'name' => 'Treino A',
                'exercises' => [
                    ['name' => 'Prancha lateral', 'custom_exercise' => 1, 'sets' => '3', 'exercise_type' => 'seconds', 'reps' => '40', 'rest_time' => '45', 'observation' => 'Quadril neutro', 'group_key' => ''],
                    ['name' => 'Supino', 'custom_exercise' => 1, 'sets' => '4', 'exercise_type' => 'reps', 'reps' => '10', 'load' => '20/22', 'rest_time' => '', 'group_key' => 'g1'],
                    ['name' => 'Crucifixo', 'custom_exercise' => 1, 'sets' => '4', 'exercise_type' => 'reps', 'reps' => '12', 'group_key' => 'g1'],
                ],
            ]],
        ])->assertRedirect();

        $plan = WorkoutPlan::where('student_id', $s->id)->firstOrFail();
        $ex = Exercise::whereIn('workout_day_id', $plan->days()->pluck('id'))->orderBy('order')->get();
        $this->assertSame('seconds', $ex[0]->exercise_type);
        $this->assertSame('45s', $ex[0]->rest_time);
        $this->assertSame('Quadril neutro', $ex[0]->observation);
        $this->assertSame('20/22', $ex[1]->load);
        $this->assertSame('60s', $ex[1]->rest_time);
        $this->assertSame('g1', $ex[2]->group_key);
    }
}
