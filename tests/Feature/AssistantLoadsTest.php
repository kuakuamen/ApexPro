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

/** Evolução das cargas pelo assessor (WhatsApp e "Meu assessor"). */
class AssistantLoadsTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-token-0123456789abcdef0123456789abcdef';

    private User $p;
    private User $s;
    private Exercise $agach;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.assistant.token' => self::TOKEN]);
        $this->p = $this->personal('(45) 99999-8888');
        $this->s = User::factory()->create(['role' => 'aluno', 'name' => 'Fernanda Lima', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $this->s->id, 'type' => 'personal']);
        $w = WorkoutPlan::create(['student_id' => $this->s->id, 'personal_id' => $this->p->id, 'name' => 'Hipertrofia', 'is_active' => true]);
        $d = WorkoutDay::create(['workout_plan_id' => $w->id, 'name' => 'Treino A', 'order' => 1]);
        $this->agach = Exercise::create(['workout_day_id' => $d->id, 'name' => 'Agachamento livre', 'sets' => 3, 'reps' => '10', 'order' => 1]);
        Exercise::create(['workout_day_id' => $d->id, 'name' => 'Elevação pélvica', 'sets' => 3, 'reps' => '10', 'order' => 2]);
    }

    private function personal(string $phone): User
    {
        $p = User::factory()->create(['role' => 'personal', 'phone' => $phone, 'is_active' => true]);
        ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);

        return $p;
    }

    private function log(string $date, string $kg, int $reps): void
    {
        WorkoutLog::create(['student_id' => $this->s->id, 'exercise_id' => $this->agach->id, 'date' => $date, 'completed_at' => $date . ' 19:00',
            'sets_data' => [['kg' => $kg, 'reps' => (string) $reps, 'done' => true]]]);
    }

    private function loads(string $query = '', string $from = '5545999998888')
    {
        return $this->withHeaders(['Authorization' => 'Bearer ' . self::TOKEN, 'X-Whatsapp-From' => $from])
            ->getJson("/api/assistant/students/{$this->s->id}/loads{$query}");
    }

    public function test_resumo_das_cargas(): void
    {
        $this->log('2026-12-01', '40', 12);
        $this->log('2026-12-15', '50', 10);

        $r = $this->loads()->assertOk()->assertJson(['ok' => true, 'student' => 'Fernanda Lima', 'workout_records' => 2, 'without_load' => ['Elevação pélvica']])
            ->assertJsonCount(1, 'exercises')->assertJsonMissingPath('exercises.0.history');
        $e = $r->json('exercises.0');
        $this->assertEquals(['date' => '2026-12-01', 'kg' => 40, 'reps' => 12], $e['first']);
        $this->assertEquals(['date' => '2026-12-15', 'kg' => 50, 'reps' => 10], $e['last']);
        $this->assertEquals([10, 25, 50, '2026-12-15'], [$e['change_kg'], $e['change_percent'], $e['best_kg'], $e['last_record_date']]);
    }

    public function test_um_exercicio_traz_o_historico_e_ignora_acento(): void
    {
        $this->log('2026-12-01', '40', 12);
        $this->log('2026-12-15', '50', 10);

        $this->loads('?exercise=AGACHAMENTO')->assertOk()->assertJsonCount(2, 'exercises.0.history')->assertJsonCount(0, 'without_load');
        $this->loads('?exercise=elevacao%20pelvica')->assertOk()->assertJsonCount(0, 'exercises')->assertJson(['without_load' => ['Elevação pélvica']]);
        $this->loads('?exercise=supino')->assertStatus(404)->assertJson(['error' => 'exercise_not_found']);
    }

    public function test_sem_carga_anotada_e_um_dia_so(): void
    {
        $this->loads()->assertOk()->assertJsonCount(0, 'exercises')->assertJson(['workout_records' => 0]);
        $this->log('2026-12-01', '40', 12);
        $this->loads()->assertOk()->assertJsonPath('exercises.0.change_kg', null);
    }

    public function test_outro_personal_nao_ve(): void
    {
        $this->log('2026-12-01', '40', 12);
        $this->personal('(45) 98888-7777');
        $this->loads('', '5545988887777')->assertStatus(404)->assertJson(['error' => 'student_not_found']);
    }

    public function test_assessor_do_painel_consulta_sem_pedir_confirmacao(): void
    {
        $this->log('2026-12-01', '40', 12);
        $this->app->make(\Illuminate\Contracts\Http\Kernel::class); // registra os middlewares, como numa página real
        $this->actingAs($this->p);
        $data = ['pending' => [], 'attachments' => []];
        [$r] = (new AssessorApi($this->p, new AssessorStore($this->p)))->run(['method' => 'GET', 'path' => "students/{$this->s->id}/loads"], $data);
        $this->assertTrue($r['ok'], json_encode($r));
        $this->assertCount(1, $r['exercises']);
        $this->assertSame([], $data['pending']);
    }
}
