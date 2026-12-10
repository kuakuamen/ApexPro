<?php

namespace Tests\Feature;

use App\Models\DietPlan;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Models\WorkoutDay;
use App\Models\WorkoutPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Abas Treino e Dieta do aluno: botão para baixar o PDF (só no app do aluno). */
class StudentPdfDownloadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_student_sees_and_downloads_workout_and_diet_pdf(): void
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create([
            'user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addYear(),
        ]);
        $s = User::factory()->create(['role' => 'aluno', 'name' => 'Ana Souza', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);

        $w = WorkoutPlan::create(['student_id' => $s->id, 'personal_id' => $p->id, 'name' => 'Treino A', 'is_active' => true]);
        WorkoutDay::create(['workout_plan_id' => $w->id, 'name' => 'A', 'order' => 1]);
        $d = DietPlan::create(['student_id' => $s->id, 'nutritionist_id' => $p->id, 'name' => 'Plano inicial', 'is_active' => true]);
        $d->meals()->create(['name' => 'Almoço', 'order' => 0])->foods()->create(['name' => 'Arroz', 'quantity' => '100g', 'calories' => '130']);

        $this->actingAs($s)->get(route('workouts.index'))->assertOk()
            ->assertSee('Baixar treino em PDF')->assertSee(route('workouts.pdf', $w), false);
        $this->actingAs($s)->get(route('diets.index'))->assertOk()
            ->assertSee('Baixar dieta em PDF')->assertSee(route('diets.pdf', $d), false);

        $this->actingAs($s)->get(route('workouts.pdf', $w))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($s)->get(route('diets.pdf', $d))->assertOk()->assertHeader('content-type', 'application/pdf');

        // o personal não ganha esses botões na lista dele
        $this->actingAs($p)->get(route('workouts.index'))->assertOk()->assertDontSee('Baixar treino em PDF');
        $this->actingAs($p)->get(route('diets.index'))->assertOk()->assertDontSee('Baixar dieta em PDF');
    }
}
