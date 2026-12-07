<?php

namespace Tests\Feature;

use App\Models\DietPlan;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Lista de dietas do personal no tema claro: cards com refeições, kcal e alunos sem dieta. */
class DietListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_personal_sees_cards_with_kcal_and_students_without_diet(): void
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create([
            'user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addYear(),
        ]);
        $ana = User::factory()->create(['role' => 'aluno', 'name' => 'Ana Souza', 'is_active' => true]);
        $bruno = User::factory()->create(['role' => 'aluno', 'name' => 'Bruno Lima', 'is_active' => true]);
        foreach ([$ana, $bruno] as $s) {
            ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);
        }

        $diet = DietPlan::create(['student_id' => $ana->id, 'nutritionist_id' => $p->id, 'name' => 'Plano inicial', 'goal' => 'Perder gordura', 'is_active' => true]);
        $cafe = $diet->meals()->create(['name' => 'Café da manhã', 'order' => 0]);
        $cafe->foods()->create(['name' => 'Ovos', 'quantity' => '2 un', 'calories' => '150 kcal']);
        $cafe->foods()->create(['name' => 'Pão', 'quantity' => '1 un', 'calories' => '1.200']);
        $diet->meals()->create(['name' => 'Almoço', 'order' => 1])->foods()->create(['name' => 'Arroz', 'quantity' => '100g', 'calories' => '130']);

        $this->actingAs($p)->get(route('diets.index'))
            ->assertOk()
            ->assertSee('Planos alimentares')
            ->assertSee('Ana Souza')
            ->assertSee('Perder gordura')
            ->assertSee('1.480')
            ->assertSee('Sem dieta ativa')
            ->assertSee('+ Bruno', false)
            ->assertSee('apx-light', false);
    }

    public function test_student_keeps_old_list(): void
    {
        $s = User::factory()->create(['role' => 'aluno', 'is_active' => true]);

        $this->actingAs($s)->get(route('diets.index'))
            ->assertOk()
            ->assertSee('Meus Planos Alimentares')
            ->assertDontSee('Sem dieta ativa');
    }

    public function test_personal_sees_diet_detail_with_meal_calories(): void
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create([
            'user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addYear(),
        ]);
        $ana = User::factory()->create(['role' => 'aluno', 'name' => 'Ana Souza', 'phone' => '(45) 99999-1111', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $ana->id, 'type' => 'personal']);
        $diet = DietPlan::create(['student_id' => $ana->id, 'nutritionist_id' => $p->id, 'name' => 'Plano inicial', 'goal' => 'Perder gordura', 'description' => 'Beber 3 litros de água', 'is_active' => true]);
        $cafe = $diet->meals()->create(['name' => 'Café da manhã', 'time' => '07:30', 'order' => 0]);
        $cafe->foods()->create(['name' => 'Ovos', 'quantity' => '2 un', 'calories' => '150']);
        $cafe->foods()->create(['name' => 'Pão integral', 'quantity' => '1 un', 'calories' => '1.200']);

        $this->actingAs($p)->get(route('diets.show', $diet))
            ->assertOk()
            ->assertSee('Ana Souza')
            ->assertSee('Calorias por refeição')
            ->assertSee('1.350')
            ->assertSee('07:30')
            ->assertSee('Beber 3 litros de água')
            ->assertSee('Enviar ao aluno no WhatsApp');

        // O aluno continua com a tela antiga dele
        $this->actingAs($ana)->get(route('diets.show', $diet))
            ->assertOk()
            ->assertDontSee('Calorias por refeição');
    }
}
