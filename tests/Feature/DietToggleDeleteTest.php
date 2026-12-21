<?php

namespace Tests\Feature;

use App\Models\DietFood;
use App\Models\DietPlan;
use App\Models\Meal;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Aba Dietas do aluno: ativar/desativar e apagar dieta (só o profissional dono). */
class DietToggleDeleteTest extends TestCase
{
    use RefreshDatabase;

    private User $personal;
    private User $student;
    private DietPlan $diet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->personal = $this->makePersonal();
        $this->student = User::factory()->create(['role' => 'aluno', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->personal->id, 'student_id' => $this->student->id, 'type' => 'personal']);
        $this->diet = DietPlan::create(['student_id' => $this->student->id, 'nutritionist_id' => $this->personal->id, 'name' => 'Dieta X', 'is_active' => true]);
        $this->diet->meals()->create(['name' => 'Almoço', 'order' => 0])->foods()->create(['name' => 'Arroz', 'quantity' => '100 g', 'calories' => '130']);
    }

    private function makePersonal(): User
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true]);
        ProfessionalSubscription::create([
            'user_id' => $p->id, 'plan_id' => 'plan_starter', 'plan_name' => 'Starter', 'max_students' => 15,
            'price' => 3, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth(),
        ]);

        return $p;
    }

    public function test_aba_mostra_botoes_e_dono_ativa_desativa(): void
    {
        $this->actingAs($this->personal)->get(route('personal.students.show', ['student' => $this->student->id, 'aba' => 'dietas']))
            ->assertOk()->assertSee('Desativar')->assertSee(route('diets.destroy', $this->diet), false);

        $back = route('personal.students.show', ['student' => $this->student->id, 'aba' => 'dietas']);
        $this->actingAs($this->personal)->patch(route('diets.toggle-active', $this->diet))->assertRedirect($back)->assertSessionHas('success');
        $this->assertFalse($this->diet->fresh()->is_active);
        $this->actingAs($this->personal)->patch(route('diets.toggle-active', $this->diet))->assertRedirect($back);
        $this->assertTrue($this->diet->fresh()->is_active);
    }

    public function test_dono_apaga_com_refeicoes_e_alimentos(): void
    {
        $this->actingAs($this->personal)->delete(route('diets.destroy', $this->diet))
            ->assertRedirect(route('personal.students.show', ['student' => $this->student->id, 'aba' => 'dietas']))
            ->assertSessionHas('success');
        $this->assertNull(DietPlan::find($this->diet->id));
        $this->assertSame(0, Meal::count());
        $this->assertSame(0, DietFood::count());
    }

    public function test_aluno_e_outro_profissional_nao_podem(): void
    {
        $other = $this->makePersonal();
        foreach ([$this->student, $other] as $u) {
            $this->actingAs($u)->patch(route('diets.toggle-active', $this->diet))->assertForbidden();
            $this->actingAs($u)->delete(route('diets.destroy', $this->diet))->assertForbidden();
        }
        $this->assertTrue($this->diet->fresh()->is_active);
    }
}
