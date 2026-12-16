<?php

namespace Tests\Feature;

use App\Models\AssistantDraft;
use App\Models\DietPlan;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Services\DietAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Assessor: mudar a dieta que já existe (sem IA) e aprovar dieta nova no lugar da atual. */
class AssistantDietEditTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-token-0123456789abcdef0123456789abcdef';

    private User $personal;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.assistant.token' => self::TOKEN]);
        $this->personal = $this->makePersonal('(45) 99999-8888');
        $this->student = User::factory()->create(['role' => 'aluno', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->personal->id, 'student_id' => $this->student->id, 'type' => 'personal']);
    }

    private function makePersonal(string $phone): User
    {
        $p = User::factory()->create(['role' => 'personal', 'phone' => $phone, 'is_active' => true]);
        ProfessionalSubscription::create([
            'user_id' => $p->id, 'plan_id' => 'plan_starter', 'plan_name' => 'Starter', 'max_students' => 15,
            'price' => 3, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth(),
        ]);

        return $p;
    }

    private function api(string $from = '5545999998888'): self
    {
        return $this->withHeaders(['Authorization' => 'Bearer ' . self::TOKEN, 'X-Whatsapp-From' => $from, 'Accept' => 'application/json']);
    }

    private function diet(string $name = 'Plano atual'): DietPlan
    {
        $d = DietPlan::create(['student_id' => $this->student->id, 'nutritionist_id' => $this->personal->id, 'name' => $name, 'is_active' => true]);
        $a = $d->meals()->create(['name' => 'Almoço', 'time' => '12:00', 'order' => 0]);
        $a->foods()->create(['name' => 'Arroz', 'quantity' => '150 g', 'calories' => '190', 'protein' => 4, 'carbs' => 42, 'fat' => 0, 'observation' => 'pese os GRÃOS']);
        $l = $d->meals()->create(['name' => 'Lanche da tarde', 'time' => '15:00', 'order' => 1]);
        $l->foods()->create(['name' => 'Whey', 'quantity' => '40 g', 'calories' => '120', 'protein' => 24, 'carbs' => 3, 'fat' => 1.5]);

        return $d->load('meals.foods');
    }

    private function draft(): AssistantDraft
    {
        return AssistantDraft::create([
            'personal_id' => $this->personal->id, 'student_id' => $this->student->id, 'type' => 'ai_diet', 'input' => [],
            'result' => ['name' => 'Plano IA', 'goal' => 'x', 'daily_kcal_target' => 1800, 'meals' => [
                ['name' => 'Café', 'time' => '07:00', 'foods' => [['name' => 'Ovo', 'quantity' => '2', 'calories' => '146']]],
            ]],
            'status' => 'pending', 'expires_at' => now()->addDay(),
        ]);
    }

    private function edit(DietPlan $d, array $body, string $from = '5545999998888')
    {
        return $this->api($from)->patchJson("/api/assistant/diets/{$d->id}", $body);
    }

    public function test_adds_one_food_and_keeps_everything_else_without_ai(): void
    {
        $this->mock(DietAiService::class)->shouldNotReceive('generateDiet', 'estimateFoods');
        $d = $this->diet();
        $foods = DB::table('diet_foods')->orderBy('id')->get()->toArray();
        $meals = DB::table('meals')->orderBy('id')->get()->toArray();

        $this->edit($d, ['changes' => [['action' => 'add_food', 'meal_id' => $d->meals[1]->id, 'name' => 'Maçã', 'quantity' => '1 unidade', 'calories' => 72, 'carbs' => 19]]])
            ->assertOk()->assertJson(['ok' => true, 'diet_id' => $d->id, 'total_kcal_before' => 310, 'total_kcal' => 382]);

        $this->assertSame(1, DietPlan::count());
        $this->assertSame(0, DB::table('ai_usages')->count());
        $this->assertEquals($foods, DB::table('diet_foods')->orderBy('id')->limit(2)->get()->toArray());
        $this->assertEquals($meals, DB::table('meals')->orderBy('id')->get()->toArray());
        $this->assertDatabaseHas('diet_foods', ['meal_id' => $d->meals[1]->id, 'name' => 'Maçã', 'calories' => '72']);
    }

    public function test_show_returns_ids_and_real_total(): void
    {
        $d = $this->diet();
        $this->api()->getJson("/api/assistant/diets/{$d->id}")->assertOk()
            ->assertJsonPath('diet.total_kcal', 310)
            ->assertJsonPath('diet.meals.0.time', '12:00')
            ->assertJsonPath('diet.meals.1.time', '15:00')
            ->assertJsonPath('diet.meals.1.meal_id', $d->meals[1]->id)
            ->assertJsonPath('diet.meals.1.foods.0.id', $d->meals[1]->foods[0]->id);
    }

    public function test_changes_quantity_observation_meal_and_removes(): void
    {
        $d = $this->diet();
        $rice = $d->meals[0]->foods[0];
        $this->edit($d, ['name' => 'Dia de inferiores', 'changes' => [
            ['action' => 'update_food', 'food_id' => $rice->id, 'quantity' => '200 g', 'calories' => 253],
            ['action' => 'update_meal', 'meal_id' => $d->meals[1]->id, 'time' => '16:30'],
            ['action' => 'add_meal', 'name' => 'Ceia', 'time' => '22:00', 'foods' => [['name' => 'Iogurte', 'quantity' => '170 g', 'calories' => 75]]],
        ]])->assertOk()->assertJson(['total_kcal' => 448, 'diet' => ['name' => 'Dia de inferiores']]);

        $rice->refresh();
        $this->assertSame('pese os GRÃOS', $rice->observation);
        $this->assertNull($rice->protein); // macros antigas não servem para a quantidade nova
        $this->assertSame('16:30', $d->meals[1]->fresh()->time->format('H:i'));
        $this->assertSame(['Almoço', 'Lanche da tarde', 'Ceia'], $d->fresh()->meals->pluck('name')->all());

        $this->edit($d, ['changes' => [['action' => 'update_food', 'food_id' => $rice->id, 'observation' => 'integral']]])
            ->assertOk()->assertJson(['total_kcal' => 448]);
        $this->edit($d, ['changes' => [['action' => 'remove_meal', 'meal_id' => $d->meals[1]->id]]])->assertOk()->assertJson(['total_kcal' => 328]);
    }

    public function test_is_all_or_nothing_and_refuses_bad_requests(): void
    {
        $d = $this->diet();
        $other = $this->diet('Outra');
        $rice = $d->meals[0]->foods[0];
        $ok = ['action' => 'update_food', 'food_id' => $rice->id, 'observation' => 'mudou'];

        $this->edit($d, ['changes' => [$ok, ['action' => 'remove_food', 'food_id' => $other->meals[0]->foods[0]->id]]])->assertStatus(404)->assertJson(['error' => 'food_not_found']);
        $this->edit($d, ['changes' => [$ok, ['action' => 'remove_meal', 'meal_id' => $other->meals[0]->id]]])->assertStatus(404)->assertJson(['error' => 'meal_not_found']);
        $this->edit($d, ['changes' => [$ok, ['action' => 'remove_food', 'food_id' => $d->meals[1]->foods[0]->id]]])->assertStatus(422)->assertJson(['error' => 'empty_meal']);
        $this->edit($d, ['changes' => [$ok, ['action' => 'update_food', 'food_id' => $rice->id, 'quantity' => '300 g']]])->assertStatus(422)->assertJson(['error' => 'missing_calories']);
        $this->edit($d, ['changes' => [$ok, ['action' => 'add_food', 'meal_id' => $d->meals[0]->id, 'name' => 'Pera', 'quantity' => '1']]])->assertStatus(422);
        $this->edit($d, [])->assertStatus(422);

        $this->assertSame('pese os GRÃOS', $rice->fresh()->observation);
        $this->assertSame(4, DB::table('diet_foods')->count());
    }

    public function test_another_personal_cannot_edit_or_see_the_diet(): void
    {
        $this->makePersonal('(45) 98888-7777');
        $d = $this->diet();
        $this->edit($d, ['name' => 'invadida'], '5545988887777')->assertStatus(404)->assertJson(['error' => 'diet_not_found']);
        $this->assertSame('Plano atual', $d->fresh()->name);
    }

    public function test_approving_a_new_diet_replaces_the_active_one(): void
    {
        $old = $this->diet();
        $stranger = DietPlan::create(['student_id' => $this->student->id, 'nutritionist_id' => $this->makePersonal('(45) 98888-7777')->id, 'name' => 'De outro', 'is_active' => true]);

        $new = $this->api()->postJson("/api/assistant/drafts/{$this->draft()->id}/approve")->assertStatus(201)
            ->assertJson(['kept_others' => false, 'diet' => ['total_kcal' => 146]])->json('diet_id');

        $this->assertFalse($old->fresh()->is_active);
        $this->assertSame(2, $old->fresh()->meals()->count()); // inativa, não apagada
        $this->assertTrue(DietPlan::find($new)->is_active);
        $this->assertTrue($stranger->fresh()->is_active);
    }

    public function test_keeps_both_when_asked_and_student_sees_both(): void
    {
        $old = $this->diet('Dia de superiores');
        $new = $this->api()->postJson("/api/assistant/drafts/{$this->draft()->id}/approve", ['keep_others' => true, 'name' => 'Dia de inferiores'])
            ->assertStatus(201)->assertJson(['kept_others' => true])->json('diet_id');

        $this->assertTrue($old->fresh()->is_active);
        $this->flushHeaders();
        $this->actingAs($this->student)->get(route('diets.index'))->assertOk()->assertSee('Dia de superiores')->assertSee('Dia de inferiores');
        $this->actingAs($this->student)->get(route('diets.show', $old))->assertOk();
        $this->actingAs($this->student)->get(route('diets.show', $new))->assertOk();
    }

    public function test_diet_can_be_reactivated(): void
    {
        $d = $this->diet();
        $this->edit($d, ['is_active' => false])->assertOk();
        $this->assertFalse($d->fresh()->is_active);
        $this->edit($d, ['is_active' => true])->assertOk();
        $this->assertTrue($d->fresh()->is_active);
        $this->assertSame(2, $d->fresh()->meals()->count());
    }
}
