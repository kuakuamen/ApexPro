<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\ScoreEvent;
use App\Models\User;
use App\Models\WorkoutCheckin;
use App\Models\WorkoutDay;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use App\Support\InactiveStudents;
use App\Support\Ranking;
use App\Support\WorkoutSummary;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "Quem treinou?", alunos parados e ranking pelo assessor: só consulta, com as contas do painel. */
class AssistantTrainingsTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-token-0123456789abcdef0123456789abcdef';

    private User $p;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.assistant.token' => self::TOKEN]);
        Carbon::setTestNow('2026-12-15 20:00:00');
        $this->p = $this->personal('(45) 99999-8888');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function personal(string $phone): User
    {
        $p = User::factory()->create(['role' => 'personal', 'phone' => $phone, 'is_active' => true]);
        ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);

        return $p;
    }

    /** Aluno com treino, que treinou nas datas dadas. */
    private function student(User $p, string $name, array $dates, array $extra = []): User
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => $name, 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);
        $w = WorkoutPlan::create(['student_id' => $s->id, 'personal_id' => $p->id, 'name' => 'Treino', 'is_active' => true]);
        WorkoutPlan::whereKey($w->id)->update(['created_at' => now()->subDays(40)]);
        $d = WorkoutDay::create(['workout_plan_id' => $w->id, 'name' => 'Treino A', 'order' => 1]);
        $e = Exercise::create(['workout_day_id' => $d->id, 'name' => 'Supino', 'sets' => 3, 'reps' => '12', 'order' => 1]);
        foreach ($dates as $date) {
            WorkoutLog::create(['student_id' => $s->id, 'exercise_id' => $e->id, 'date' => $date, 'completed_at' => $date . ' 19:00']);
            ScoreEvent::create(['student_id' => $s->id, 'type' => 'treino', 'date' => $date, 'points' => 10]);
            WorkoutCheckin::create(['student_id' => $s->id, 'personal_id' => $p->id, 'workout_plan_id' => $w->id, 'workout_day_id' => $d->id,
                'day_name' => 'Treino A', 'date' => $date, 'exercises_done' => 1, 'exercises_total' => 1, 'duration_sec' => 2700] + $extra);
        }

        return $s;
    }

    private function api(string $path, string $from = '5545999998888')
    {
        return $this->withHeaders(['Authorization' => 'Bearer ' . self::TOKEN, 'X-Whatsapp-From' => $from])->getJson("/api/assistant/{$path}");
    }

    public function test_quem_treinou_hoje_num_dia_e_no_periodo(): void
    {
        $ana = $this->student($this->p, 'Ana', ['2026-12-15', '2026-12-10'], ['note' => 'Senti o ombro']);
        $this->student($this->p, 'Bia', ['2026-12-10']);

        $this->api('trainings')->assertOk()->assertJsonCount(1, 'workouts')
            ->assertJson(['today' => '2026-12-15', 'workouts_count' => 1, 'by_student' => null, 'workouts' => [[
                'student' => 'Ana', 'workout' => 'Treino A', 'minutes' => 45, 'note' => 'Senti o ombro', 'needs_attention' => true]]]);
        $this->api('trainings?date=2026-12-10')->assertOk()->assertJson(['workouts_count' => 2, 'students_count' => 2]);
        $this->api('trainings?from=2026-12-09')->assertOk()->assertJson(['workouts_count' => 3, 'students_count' => 2, 'by_student' => [['student' => 'Ana', 'workouts' => 2]]]);
        $this->api("trainings?from=2026-12-01&student_id={$ana->id}")->assertOk()->assertJson(['workouts_count' => 2, 'students_count' => 1]);
        $this->api('trainings?date=2026-12-11')->assertOk()->assertJson(['workouts_count' => 0, 'workouts' => []]);
        $this->api('trainings?from=2026-01-01')->assertStatus(422)->assertJson(['error' => 'bad_period']);
        $this->api('trainings?from=2026-12-15&to=2026-12-01')->assertStatus(422);
        $this->assertCount(1, WorkoutSummary::today($this->p));
    }

    public function test_parados_e_ranking_iguais_ao_painel(): void
    {
        $this->student($this->p, 'Ana', ['2026-12-14', '2026-12-10']);
        $this->student($this->p, 'Bia', ['2026-12-05']);
        $this->student($this->p, 'Caio', []);

        $rows = InactiveStudents::for($this->p);
        $r = $this->api('trainings/inactive')->assertOk()->assertJson(['count' => $rows->count(), 'min_days' => InactiveStudents::MIN_DAYS]);
        $this->assertSame($rows->map(fn ($x) => $x['student']->name)->values()->all(), array_column($r->json('students'), 'student'));
        $this->assertContains('Bia', array_column($r->json('students'), 'student'));
        $this->assertNotContains('Ana', array_column($r->json('students'), 'student'));

        $r = $this->api('trainings/ranking')->assertOk()->assertJson(['month' => '2026-12', 'ranking' => [['position' => 1, 'student' => 'Ana', 'workouts' => 2], ['student' => 'Bia']]]);
        $this->assertSame(Ranking::forPersonal($this->p, now())->first()['points'], $r->json('ranking.0.points'));
        $this->assertSame(['Caio'], $r->json('without_points'));
        $this->api('trainings/ranking?month=2026-11')->assertOk()->assertJson(['month' => '2026-11', 'ranking' => []]);
        $this->api('trainings/ranking?month=xx')->assertStatus(422);
    }

    public function test_outro_personal_nao_ve(): void
    {
        $ana = $this->student($this->p, 'Ana', ['2026-12-15', '2026-12-01']);
        $this->student($this->p, 'Bia', ['2026-12-01']);
        $this->personal('(45) 98888-7777');
        $other = '5545988887777';

        $this->api('trainings', $other)->assertOk()->assertJson(['workouts_count' => 0]);
        $this->api("trainings?student_id={$ana->id}", $other)->assertStatus(404)->assertJson(['error' => 'student_not_found']);
        $this->api('trainings/inactive', $other)->assertOk()->assertJson(['count' => 0]);
        $this->api('trainings/ranking', $other)->assertOk()->assertJson(['ranking' => [], 'without_points' => []]);
    }
}
