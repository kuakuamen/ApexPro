<?php

namespace Tests\Feature;

use App\Models\AssistantDraft;
use App\Models\FinancialPlan;
use App\Models\Payment;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\StudentPlan;
use App\Models\User;
use App\Services\BodyCompositionService;
use App\Services\ExerciseCatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * API do assistente do WhatsApp (/api/assistant). Não chama a IA: rascunhos são criados direto no banco.
 */
class AssistantApiTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-token-0123456789abcdef0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.assistant.token' => self::TOKEN]);
    }

    private function personal(array $attrs = [], string $subStatus = 'active'): User
    {
        $p = User::factory()->create(array_merge([
            'role' => 'personal',
            'phone' => '(45) 99999-8888',
            'is_active' => true,
            'max_students' => 15,
        ], $attrs));

        ProfessionalSubscription::create([
            'user_id' => $p->id,
            'plan_id' => 'plan_starter',
            'plan_name' => 'Starter',
            'max_students' => 15,
            'price' => 3,
            'status' => $subStatus,
            'starts_at' => now()->subMonth(),
            'expires_at' => $subStatus === 'active' ? now()->addMonth() : now()->subDay(),
        ]);

        return $p;
    }

    private function student(User $personal, array $attrs = []): User
    {
        $s = User::factory()->create(array_merge([
            'role' => 'aluno',
            'gender' => 'M',
            'birth_date' => now()->subYears(30)->toDateString(),
            'is_active' => true,
        ], $attrs));
        ProfessionalStudent::create(['professional_id' => $personal->id, 'student_id' => $s->id, 'type' => 'personal']);

        return $s;
    }

    private function api(string $from = '5545999998888'): self
    {
        return $this->withHeaders([
            'Authorization' => 'Bearer ' . self::TOKEN,
            'X-Whatsapp-From' => $from,
            'Accept' => 'application/json',
        ]);
    }

    public function test_rejects_wrong_token(): void
    {
        $this->personal();
        $this->withHeaders(['Authorization' => 'Bearer errado', 'X-Whatsapp-From' => '5545999998888'])
            ->getJson('/api/assistant/me')
            ->assertStatus(401)->assertJson(['ok' => false, 'error' => 'invalid_token']);
    }

    public function test_unknown_number_is_refused(): void
    {
        $this->personal();
        $this->api('5511912345678')->getJson('/api/assistant/me')
            ->assertStatus(403)->assertJson(['error' => 'not_registered']);
    }

    public function test_identifies_personal_with_mask_and_without_ninth_digit(): void
    {
        $p = $this->personal();
        $this->api('554599998888')->getJson('/api/assistant/me')
            ->assertOk()->assertJsonPath('personal.name', $p->name);
    }

    public function test_expired_subscription_gets_renew_link(): void
    {
        $this->personal([], 'suspended');
        $this->api()->getJson('/api/assistant/me')
            ->assertStatus(402)->assertJson(['error' => 'subscription_inactive']);
    }

    public function test_cannot_access_student_of_another_personal(): void
    {
        $this->personal();
        $other = $this->personal(['phone' => '11988887777']);
        $foreign = $this->student($other);

        $this->api()->getJson("/api/assistant/students/{$foreign->id}")
            ->assertStatus(404)->assertJson(['error' => 'student_not_found']);
    }

    public function test_creates_student_with_temporary_password(): void
    {
        $p = $this->personal();

        $res = $this->api()->postJson('/api/assistant/students', [
            'name' => 'João Teste',
            'email' => 'joao.teste@example.com',
            'cpf' => '529.982.247-25',
            'birth_date' => '1995-04-10',
            'gender' => 'masculino',
            'phone' => '(45) 98888-7777',
            'address_cep' => '85810000',
            'address_street' => 'Rua A',
            'address_number' => '100',
            'address_neighborhood' => 'Centro',
            'address_city' => 'Cascavel',
            'address_state' => 'pr',
        ])->assertStatus(201)->assertJson(['ok' => true]);

        $this->assertNotEmpty($res->json('login.temporary_password'));
        $id = $res->json('student.id');
        $this->assertTrue(ProfessionalStudent::where('professional_id', $p->id)->where('student_id', $id)->exists());
        $this->assertSame('M', User::find($id)->gender);
        $this->assertSame('PR', User::find($id)->address_state);
    }

    public function test_student_limit_is_enforced(): void
    {
        $p = $this->personal(['max_students' => 1]);
        $this->student($p);

        $this->api()->postJson('/api/assistant/students', ['name' => 'X'])
            ->assertStatus(422)->assertJson(['error' => 'student_limit']);
    }

    public function test_measurement_uses_chosen_protocol_from_system_formula(): void
    {
        $p = $this->personal();
        $s = $this->student($p);
        $folds = ['toracica' => 12, 'abdominal_fold' => 20, 'coxa_fold' => 16];

        $res = $this->api()->postJson("/api/assistant/students/{$s->id}/measurements", array_merge([
            'protocol' => 'pollock3',
            'weight' => '82,4',
            'height' => 178,
            'injuries' => 'Condromalácia joelho direito',
        ], $folds))->assertStatus(201);

        $expected = BodyCompositionService::calculatePollock3(82.4, 30, 'M', $folds);
        $this->assertEqualsWithDelta($expected['fat_pct'], $res->json('body_fat'), 0.01);
        $this->assertEqualsWithDelta($expected['lean_mass'], $res->json('lean_mass'), 0.01);
        $this->assertSame('pollock3', $res->json('protocol'));
    }

    public function test_measurement_reports_missing_skinfolds(): void
    {
        $p = $this->personal();
        $s = $this->student($p);

        $this->api()->postJson("/api/assistant/students/{$s->id}/measurements", [
            'protocol' => 'pollock7', 'weight' => 80, 'tricipital' => 10,
        ])->assertStatus(422)->assertJson(['error' => 'missing_skinfolds'])
          ->assertJsonFragment(['missing' => ['subescapular', 'toracica', 'axilar_media', 'abdominal_fold', 'suprailiaca', 'coxa_fold']]);
    }

    public function test_approving_ai_workout_draft_creates_active_workout_and_assessment(): void
    {
        $p = $this->personal();
        $s = $this->student($p);

        $this->mock(ExerciseCatalogService::class, function ($m) {
            $m->shouldReceive('resolveCatalogExerciseGuaranteed')->andReturnUsing(
                fn ($name) => ['name' => $name, 'media_url' => 'https://example.com/v.mp4']
            );
        });

        $draft = AssistantDraft::create([
            'personal_id' => $p->id,
            'student_id' => $s->id,
            'type' => 'ai_workout',
            'input' => ['goal' => 'Emagrecimento', 'experience_level' => 'Iniciante'],
            'result' => ['workout_recommendation' => ['type' => 'Fullbody', 'days' => [
                ['name' => 'Treino A', 'exercises' => [['name' => 'Agachamento livre', 'sets' => 3, 'reps' => '12', 'notes' => 'controle']]],
            ]]],
            'status' => 'pending',
            'expires_at' => now()->addDay(),
        ]);

        $res = $this->api()->postJson("/api/assistant/drafts/{$draft->id}/approve")->assertStatus(201);

        $this->assertDatabaseHas('workout_plans', ['id' => $res->json('workout_id'), 'student_id' => $s->id, 'is_active' => true]);
        $this->assertDatabaseHas('assessments', ['id' => $res->json('assessment_id'), 'status' => 'approved']);
        $this->assertSame('approved', $draft->fresh()->status);

        // aprovar de novo não duplica
        $this->api()->postJson("/api/assistant/drafts/{$draft->id}/approve")->assertStatus(409);
    }

    public function test_cannot_use_draft_of_another_personal(): void
    {
        $this->personal();
        $other = $this->personal(['phone' => '11988887777']);
        $s = $this->student($other);
        $draft = AssistantDraft::create([
            'personal_id' => $other->id, 'student_id' => $s->id, 'type' => 'ai_workout',
            'result' => [], 'status' => 'pending', 'expires_at' => now()->addDay(),
        ]);

        $this->api()->postJson("/api/assistant/drafts/{$draft->id}/approve")->assertStatus(404);
    }

    public function test_mark_payment_paid_schedules_next_due(): void
    {
        $p = $this->personal();
        $s = $this->student($p);
        $plan = FinancialPlan::create(['personal_id' => $p->id, 'name' => 'Mensal', 'price' => 250, 'periodicity' => 'monthly', 'active' => true]);
        $sp = StudentPlan::create([
            'student_id' => $s->id, 'personal_id' => $p->id, 'financial_plan_id' => $plan->id,
            'start_date' => now()->subMonth()->toDateString(), 'due_date' => now()->subDays(2)->toDateString(),
            'periodicity' => 'monthly', 'status' => 'overdue',
        ]);
        $pay = Payment::create([
            'student_plan_id' => $sp->id, 'student_id' => $s->id, 'personal_id' => $p->id,
            'amount' => 250, 'due_date' => now()->subDays(2)->toDateString(), 'status' => 'overdue',
        ]);

        $this->api()->getJson('/api/assistant/financial/overdue')
            ->assertOk()->assertJsonPath('students.0.student_id', $s->id);

        $this->api()->patchJson("/api/assistant/financial/payments/{$pay->id}/paid", ['payment_method' => 'pix'])
            ->assertOk()->assertJsonPath('payment.status', 'paid')->assertJsonPath('next_payment.status', 'pending');

        $this->assertSame('active', $sp->fresh()->status);
    }
}
