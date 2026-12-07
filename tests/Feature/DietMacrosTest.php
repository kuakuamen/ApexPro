<?php

namespace Tests\Feature;

use App\Models\DietFood;
use App\Models\DietPlan;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Services\DietAiService;
use App\Support\Nutrition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dieta com macros (proteína, carbo, gordura), botão editar e cálculo automático. */
class DietMacrosTest extends TestCase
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
        $s = User::factory()->create(['role' => 'aluno', 'name' => 'Ana Souza', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);

        return [$p, $s];
    }

    private function meals(): array
    {
        return [[
            'name' => 'Almoço', 'time' => '12:30',
            'foods' => [
                // sem kcal: sai das macros (4*30 + 4*0 + 9*5 = 165)
                ['name' => 'Frango grelhado', 'quantity' => '100 g', 'calories' => '', 'protein' => '30', 'carbs' => '0', 'fat' => '5', 'observation' => ''],
                ['name' => 'Arroz branco', 'quantity' => '150 g', 'calories' => '192', 'protein' => '3,8', 'carbs' => '42', 'fat' => '0,3', 'observation' => 'Cozido'],
            ],
        ]];
    }

    public function test_nutrition_helper_math(): void
    {
        $this->assertSame(1200.0, Nutrition::number('1.200'));
        $this->assertSame(12.5, Nutrition::number('12,5 g'));
        $this->assertSame('165', Nutrition::cleanFood(['protein' => 30, 'carbs' => 0, 'fat' => 5])['calories']);
        $this->assertSame(['protein' => 30, 'carbs' => 40, 'fat' => 30], Nutrition::split(['protein' => 75, 'carbs' => 100, 'fat' => 33.3333]));
    }

    public function test_store_saves_macros_and_derives_kcal(): void
    {
        [$p, $s] = $this->setupPersonal();

        $this->actingAs($p)->post(route('diets.store'), [
            'student_id' => $s->id, 'name' => 'Plano', 'goal' => 'Perder gordura', 'meals' => $this->meals(),
        ])->assertRedirect(route('diets.index'));

        $frango = DietFood::where('name', 'Frango grelhado')->firstOrFail();
        $this->assertSame('165', $frango->calories);
        $this->assertEquals(30, $frango->protein);
        $arroz = DietFood::where('name', 'Arroz branco')->firstOrFail();
        $this->assertEquals(3.8, $arroz->protein);
        $this->assertEquals(0.3, $arroz->fat);
    }

    public function test_edit_and_update_replace_meals(): void
    {
        [$p, $s] = $this->setupPersonal();
        $this->actingAs($p)->post(route('diets.store'), ['student_id' => $s->id, 'name' => 'Plano', 'meals' => $this->meals()]);
        $diet = DietPlan::firstOrFail();

        $this->actingAs($p)->get(route('diets.edit', $diet))
            ->assertOk()
            ->assertSee('Editar dieta')
            ->assertSee('Frango grelhado')
            ->assertSee('Ana Souza');

        $this->actingAs($p)->put(route('diets.update', $diet), [
            'name' => 'Plano ajustado',
            'meals' => [['name' => 'Jantar', 'time' => '', 'foods' => [
                ['name' => 'Ovos', 'quantity' => '3 unidades', 'calories' => '210', 'protein' => '18', 'carbs' => '1,5', 'fat' => '15'],
            ]]],
        ])->assertRedirect(route('diets.show', $diet));

        $diet->refresh()->load('meals.foods');
        $this->assertSame('Plano ajustado', $diet->name);
        $this->assertSame($s->id, $diet->student_id);
        $this->assertSame(['Jantar'], $diet->meals->pluck('name')->all());
        $this->assertSame(1, DietFood::count());

        $this->actingAs($p)->get(route('diets.show', $diet))
            ->assertOk()
            ->assertSee('Macros do dia')
            ->assertSee('Editar dieta')
            ->assertSee('P 18g', false);

        $this->actingAs($p)->get(route('diets.pdf', $diet))->assertOk();
    }

    public function test_other_personal_cannot_edit(): void
    {
        [$p, $s] = $this->setupPersonal();
        $diet = DietPlan::create(['student_id' => $s->id, 'nutritionist_id' => $p->id, 'name' => 'Plano', 'is_active' => true]);
        [$other] = $this->setupPersonal();

        $this->actingAs($other)->get(route('diets.edit', $diet))->assertForbidden();
        $this->actingAs($other)->put(route('diets.update', $diet), ['name' => 'x', 'meals' => $this->meals()])->assertForbidden();
    }

    public function test_estimate_foods_endpoint(): void
    {
        [$p] = $this->setupPersonal();
        $this->mock(DietAiService::class, function ($mock) {
            $mock->shouldReceive('estimateFoods')->once()->andReturn([
                ['calories' => '192', 'protein' => 3.8, 'carbs' => 42.0, 'fat' => 0.3],
            ]);
        });

        $this->actingAs($p)->postJson(route('diets.estimate-foods'), ['foods' => [['name' => 'Arroz branco cozido', 'quantity' => '150 g']]])
            ->assertOk()
            ->assertJsonPath('foods.0.calories', '192')
            ->assertJsonPath('foods.0.carbs', 42);

        $this->actingAs($p)->postJson(route('diets.estimate-foods'), ['foods' => []])->assertStatus(422);
    }
}
