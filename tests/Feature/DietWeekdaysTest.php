<?php

namespace Tests\Feature;

use App\Models\DietPlan;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Dietas por dia da semana: o personal marca os dias, o aluno vê a dieta do dia. */
class DietWeekdaysTest extends TestCase
{
    use RefreshDatabase;

    private User $personal;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->personal = User::factory()->create(['role' => 'personal', 'is_active' => true]);
        ProfessionalSubscription::create([
            'user_id' => $this->personal->id, 'plan_id' => 'plan_starter', 'plan_name' => 'Starter', 'max_students' => 15,
            'price' => 3, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth(),
        ]);
        $this->student = User::factory()->create(['role' => 'aluno', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->personal->id, 'student_id' => $this->student->id, 'type' => 'personal']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function payload(string $name, array $days): array
    {
        return [
            'student_id' => $this->student->id, 'name' => $name, 'weekdays' => $days,
            'meals' => [['name' => 'Almoço', 'foods' => [['name' => 'Arroz', 'quantity' => '150 g', 'calories' => '190']]]],
        ];
    }

    public function test_dias_salvam_e_dieta_do_dia_aparece_para_o_aluno(): void
    {
        $this->actingAs($this->personal)->post(route('diets.store'), $this->payload('Dieta A', ['5', '1', '3', '3']))->assertSessionHasNoErrors();
        $this->actingAs($this->personal)->post(route('diets.store'), $this->payload('Dieta B', [2, 4, 6, 7]))
            ->assertSessionHasNoErrors()->assertSessionMissing('warning');

        $a = DietPlan::where('name', 'Dieta A')->firstOrFail();
        $b = DietPlan::where('name', 'Dieta B')->firstOrFail();
        $this->assertSame([1, 3, 5], $a->days());
        $this->assertSame('Seg, Qua, Sex', $a->daysLabel());

        // Quarta-feira em São Paulo: dieta A.
        Carbon::setTestNow(Carbon::parse('2026-12-23 10:00', 'America/Sao_Paulo'));
        $this->actingAs($this->student)->get(route('diets.index'))
            ->assertOk()->assertSee('Dieta de hoje · quarta')->assertSee('Dieta A');
        $this->actingAs($this->student)->get(route('diets.show', $b) . '?dia=4')
            ->assertOk()->assertSee('Dieta de quinta');

        $this->actingAs($this->personal)->get(route('diets.show', $a))->assertOk()->assertSee('Seg, Qua, Sex');
    }

    public function test_perfil_do_aluno_mostra_a_dieta_de_hoje_para_o_personal(): void
    {
        // Domingo: vale a do fim de semana, mesmo a de seg-sex sendo mais nova.
        $this->actingAs($this->personal)->post(route('diets.store'), $this->payload('Fim de semana', [6, 7]));
        $this->actingAs($this->personal)->post(route('diets.store'), $this->payload('Semana', [1, 2, 3, 4, 5]));
        Carbon::setTestNow(Carbon::parse('2026-12-20 10:00', 'America/Sao_Paulo'));

        $html = $this->actingAs($this->personal)->get(route('personal.students.show', $this->student))->assertOk()->getContent();
        $card = substr($html, strpos($html, 'Dieta de hoje (domingo)'), 600);
        $this->assertStringContainsString('Fim de semana', $card);
        $this->assertStringContainsString('Sáb, Dom', $card);
        $this->assertStringContainsString('Seg, Ter, Qua, Qui, Sex', $html); // aba Dietas
    }

    public function test_aviso_quando_duas_dietas_ativas_usam_o_mesmo_dia(): void
    {
        $this->actingAs($this->personal)->post(route('diets.store'), $this->payload('Dieta A', [1, 3, 5]));
        $this->actingAs($this->personal)->post(route('diets.store'), $this->payload('Dieta B', [3, 4]))
            ->assertSessionHas('warning', fn ($w) => str_contains($w, '"Dieta A" (Qua)'));
    }

    public function test_sem_dias_ou_todos_marcados_fica_como_antes(): void
    {
        $this->actingAs($this->personal)->post(route('diets.store'), $this->payload('Normal', []))->assertSessionHasNoErrors();
        $this->actingAs($this->personal)->post(route('diets.store'), $this->payload('Todos', [1, 2, 3, 4, 5, 6, 7]))->assertSessionHasNoErrors();
        $this->assertNull(DietPlan::where('name', 'Normal')->value('weekdays'));
        $this->assertNull(DietPlan::where('name', 'Todos')->value('weekdays'));

        $this->actingAs($this->student)->get(route('diets.index'))->assertOk()->assertDontSee('Dieta de hoje');
    }

    public function test_texto_dos_dias_para_a_ia(): void
    {
        $this->assertSame('esta dieta vale so em segunda, quarta e sexta (nos outros dias o aluno segue outra dieta)', DietPlan::weekdaysPromptText([5, 1, 3]));
        $this->assertSame('', DietPlan::weekdaysPromptText([]));
        $this->assertSame('', DietPlan::weekdaysPromptText([1, 2, 3, 4, 5, 6, 7]));
    }

    public function test_assessor_aprova_dieta_com_dias_sem_inativar_a_dos_outros_dias(): void
    {
        config(['services.assistant.token' => 'test-token-0123456789abcdef0123456789abcdef']);
        $this->personal->update(['phone' => '(45) 99999-8888']);
        $api = fn () => $this->withHeaders(['Authorization' => 'Bearer test-token-0123456789abcdef0123456789abcdef', 'X-Whatsapp-From' => '5545999998888', 'Accept' => 'application/json']);

        $base = DietPlan::create(['student_id' => $this->student->id, 'nutritionist_id' => $this->personal->id, 'name' => 'Base', 'is_active' => true]);
        $b = DietPlan::create(['student_id' => $this->student->id, 'nutritionist_id' => $this->personal->id, 'name' => 'Dieta B', 'weekdays' => [2, 4], 'is_active' => true]);
        $b->meals()->create(['name' => 'Almoço', 'order' => 0])->foods()->create(['name' => 'Arroz', 'quantity' => '150 g', 'calories' => '190']);
        $velha = DietPlan::create(['student_id' => $this->student->id, 'nutritionist_id' => $this->personal->id, 'name' => 'Velha seg', 'weekdays' => [1], 'is_active' => true]);
        $draft = \App\Models\AssistantDraft::create([
            'personal_id' => $this->personal->id, 'student_id' => $this->student->id, 'type' => 'ai_diet', 'input' => ['weekdays' => [1, 3, 5]],
            'result' => ['name' => 'Dieta A', 'goal' => 'x', 'meals' => [['name' => 'Café', 'time' => '07:00', 'foods' => [['name' => 'Ovo', 'quantity' => '2', 'calories' => '146']]]]],
            'status' => 'pending', 'expires_at' => now()->addDay(),
        ]);

        $res = $api()->postJson("/api/assistant/drafts/{$draft->id}/approve")->assertStatus(201);
        $res->assertJsonPath('diet.days_label', 'Seg, Qua, Sex');
        $this->assertSame([1, 3, 5], DietPlan::findOrFail($res->json('diet_id'))->days());
        $this->assertTrue($base->fresh()->is_active);   // todos os dias: vira a dieta dos dias livres
        $this->assertTrue($b->fresh()->is_active);      // outros dias
        $this->assertFalse($velha->fresh()->is_active); // segunda também: substituída

        // Mudar os dias depois.
        $api()->patchJson("/api/assistant/diets/{$b->id}", ['weekdays' => [2, 4, 6, 7]])->assertOk()
            ->assertJsonPath('diet.days_label', 'Ter, Qui, Sáb, Dom');
    }
}
