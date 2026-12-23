<?php

namespace Tests\Feature;

use App\Models\DietPlan;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Models\WorkoutPlan;
use App\Support\Library\DietLibrary;
use App\Support\Library\Library;
use App\Support\Library\WorkoutLibrary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Biblioteca de treinos e dietas prontos: menu, telas, aplicar ao aluno e assistente do WhatsApp. */
class LibraryTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-token-0123456789abcdef0123456789abcdef';

    private User $p;
    private User $marcos;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.assistant.token' => self::TOKEN]);
        $this->p = User::factory()->create(['role' => 'personal', 'phone' => '(45) 99999-8888', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->marcos = $this->student($this->p, 'Marcos Luiz');
    }

    private function student(User $p, string $name): User
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => $name, 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);

        return $s;
    }

    private function api(): self
    {
        return $this->withHeaders(['Authorization' => 'Bearer ' . self::TOKEN, 'X-Whatsapp-From' => '5545999998888', 'Accept' => 'application/json']);
    }

    public function test_biblioteca_tem_os_modelos_pedidos(): void
    {
        $this->assertGreaterThanOrEqual(10, count(WorkoutLibrary::all()));
        $this->assertGreaterThanOrEqual(10, count(DietLibrary::all()));

        $tCats = collect(WorkoutLibrary::all())->pluck('categories')->flatten()->unique();
        foreach (['iniciante', 'feminino', 'masculino', 'gluteos', 'quadriceps', 'peito', 'costas', 'reabilitacao', 'funcional'] as $c) {
            $this->assertTrue($tCats->contains($c), "faltou treino de $c");
        }
        $dCats = collect(DietLibrary::all())->pluck('categories')->flatten()->unique();
        foreach (['low-carb', 'high-carb', 'cetogenica', 'sem-gluten', 'sem-lactose', 'vegana'] as $c) {
            $this->assertTrue($dCats->contains($c), "faltou dieta $c");
        }
        // chaves únicas e todo dia de treino com exercícios; toda dieta com kcal
        $this->assertSame(count(WorkoutLibrary::all()), collect(WorkoutLibrary::all())->pluck('key')->unique()->count());
        $this->assertSame(count(DietLibrary::all()), collect(DietLibrary::all())->pluck('key')->unique()->count());
        foreach (DietLibrary::all() as $d) {
            $this->assertGreaterThan(1000, $d['kcal'], $d['key']);
        }
    }

    public function test_busca_entende_o_pedido_falado(): void
    {
        $this->assertSame('iniciante-adaptacao-ab', Library::search('treino', 'treino A iniciante')[0]['key']);
        $this->assertSame('reabilitacao-pos-cirurgia-joelho', Library::search('treino', 'recuperação pós cirurgia de joelho')[0]['key']);
        $this->assertSame('zero-lactose-1800', Library::search('dieta', 'dieta zero lactose')[0]['key']);
        $this->assertSame('cetogenica-1700', Library::search('dieta', 'cetogênica')[0]['key']);
    }

    public function test_menu_e_telas_da_biblioteca(): void
    {
        $this->actingAs($this->p)->get(route('personal.dashboard'))->assertSee('Biblioteca')->assertSee(route('personal.library.index', 'treinos'), false);

        $this->actingAs($this->p)->get(route('personal.library.index', 'treinos'))
            ->assertOk()->assertSee('Treinos prontos')->assertSee('Foco em Glúteos')->assertSee('Dietas');
        $this->actingAs($this->p)->get(route('personal.library.index', ['dietas', 'categoria' => 'vegana']))
            ->assertOk()->assertSee('Vegana')->assertDontSee('Cetogênica (até');
        $this->actingAs($this->p)->get(route('personal.library.show', ['treinos', 'peito-foco']))
            ->assertOk()->assertSee('Supino reto com barra')->assertSee('Marcos Luiz')->assertSee('Usar para um aluno');

        // aluno não entra na biblioteca
        $this->actingAs($this->marcos)->get(route('personal.library.index', 'treinos'))->assertStatus(403);
    }

    public function test_personal_aplica_treino_e_dieta_para_o_aluno(): void
    {
        $old = WorkoutPlan::create(['student_id' => $this->marcos->id, 'personal_id' => $this->p->id, 'name' => 'Antigo', 'is_active' => true]);

        $this->actingAs($this->p)->post(route('personal.library.apply', ['treinos', 'iniciante-adaptacao-ab']), [
            'student_id' => $this->marcos->id, 'replace_active' => '1',
        ])->assertRedirect();

        $plan = WorkoutPlan::where('student_id', $this->marcos->id)->where('is_active', true)->with('days.exercises')->first();
        $this->assertSame('Iniciante – Adaptação (Treino A e B)', $plan->name);
        $this->assertCount(2, $plan->days);
        $this->assertSame('Leg press 45°', $plan->days[0]->exercises[0]->name);
        $this->assertSame('seconds', $plan->days[0]->exercises->firstWhere('name', 'Prancha frontal')->exercise_type);
        $this->assertFalse($old->fresh()->is_active);

        $this->actingAs($this->p)->post(route('personal.library.apply', ['dietas', 'vegana-2000']), [
            'student_id' => $this->marcos->id, 'replace_active' => '1', 'name' => 'Vegana do Marcos',
        ])->assertRedirect();
        $diet = DietPlan::where('student_id', $this->marcos->id)->with('meals.foods')->first();
        $this->assertSame('Vegana do Marcos', $diet->name);
        $this->assertSame(5, $diet->meals->count());
        $this->assertNotNull($diet->meals[0]->foods[0]->calories);

        // aluno de outro personal: recusado
        $outroP = User::factory()->create(['role' => 'personal', 'is_active' => true]);
        $estranho = $this->student($outroP, 'Estranho');
        $this->actingAs($this->p)->post(route('personal.library.apply', ['treinos', 'peito-foco']), ['student_id' => $estranho->id])
            ->assertSessionHasErrors('student_id');
        $this->assertSame(0, WorkoutPlan::where('student_id', $estranho->id)->count());
    }

    public function test_personal_salva_treino_na_biblioteca_e_usa_com_outro_aluno(): void
    {
        $w = WorkoutPlan::create(['student_id' => $this->marcos->id, 'personal_id' => $this->p->id, 'name' => 'Hipertrofia volta das férias – Marcos', 'is_active' => true]);
        $d = $w->days()->create(['name' => 'Treino A', 'order' => 0]);
        $d->exercises()->create(['name' => 'Supino reto', 'sets' => '4', 'reps' => '10', 'load' => '30', 'rest_time' => '90', 'video_url' => 'https://exemplo.test/supino.gif', 'order' => 0]);

        // a página do treino tem o botão
        $this->actingAs($this->p)->get(route('workouts.show', $w))->assertOk()->assertSee('Salvar na biblioteca');

        $this->actingAs($this->p)->post(route('personal.library.save-workout', $w), ['categories' => ['masculino', 'inexistente']])
            ->assertRedirect()->assertSessionHas('success');
        $t = \App\Models\LibraryTemplate::first();
        $this->assertSame('Hipertrofia volta das férias', $t->name); // sem o nome do aluno
        $this->assertSame(['masculino'], $t->categories);

        // aparece em "Meus modelos" e só para ele
        $this->actingAs($this->p)->get(route('personal.library.index', ['treinos', 'categoria' => 'meus']))
            ->assertOk()->assertSee('Hipertrofia volta das férias')->assertSee('Seu modelo')->assertDontSee('Foco em Peito');
        $outroP = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $outroP->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->actingAs($outroP)->get(route('personal.library.show', ['treinos', 'meu-' . $t->id]))->assertNotFound();
        $this->actingAs($outroP)->post(route('personal.library.save-workout', $w))->assertForbidden();

        // usar com a Lorena: mantém carga e vídeo
        $lorena = $this->student($this->p, 'Lorena Dias');
        $this->actingAs($this->p)->post(route('personal.library.apply', ['treinos', 'meu-' . $t->id]), ['student_id' => $lorena->id, 'replace_active' => '1'])->assertRedirect();
        $ex = WorkoutPlan::where('student_id', $lorena->id)->first()->days()->first()->exercises()->first();
        $this->assertSame('30', $ex->load);
        $this->assertSame('https://exemplo.test/supino.gif', $ex->video_url);

        // excluir o modelo não mexe nos treinos criados
        $this->actingAs($this->p)->delete(route('personal.library.destroy', ['treinos', 'meu-' . $t->id]))->assertRedirect();
        $this->assertSame(0, \App\Models\LibraryTemplate::count());
        $this->assertSame(1, WorkoutPlan::where('student_id', $lorena->id)->count());
    }

    public function test_modelo_de_dieta_guarda_o_horario_e_modelo_antigo_com_hora_errada_nao_quebra(): void
    {
        $diet = DietPlan::create(['student_id' => $this->marcos->id, 'nutritionist_id' => $this->p->id, 'name' => 'Cutting', 'start_date' => now(), 'is_active' => true]);
        $diet->meals()->create(['name' => 'Café', 'time' => '07:30', 'order' => 0])->foods()->create(['name' => 'Ovo', 'quantity' => '2 un']);
        $diet->meals()->create(['name' => 'Ceia', 'time' => null, 'order' => 1])->foods()->create(['name' => 'Iogurte', 'quantity' => '1 un']);

        $t = Library::saveDiet($diet->fresh(), $this->p);
        $this->assertSame(['07:30', null], array_column($t->data['meals'], 'time'));

        $apply = fn () => $this->actingAs($this->p)->post(route('personal.library.apply', ['dietas', 'meu-' . $t->id]), ['student_id' => $this->marcos->id])->assertRedirect();
        $apply();
        $this->assertSame('07:30', DietPlan::latest('id')->first()->meals[0]->time->format('H:i'));

        // modelo salvo antes da correção: entra sem horário, em vez de dar erro 500
        $data = $t->data;
        $data['meals'][0]['time'] = '2026-';
        $t->update(['data' => $data]);
        $apply();
        $this->assertNull(DietPlan::latest('id')->first()->meals[0]->time);
        $this->actingAs($this->p)->get(route('personal.library.show', ['dietas', 'meu-' . $t->id]))->assertOk()->assertDontSee('2026- ·');
    }


    public function test_salvar_dieta_e_salvar_pelo_assistente(): void
    {
        $diet = DietPlan::create(['student_id' => $this->marcos->id, 'nutritionist_id' => $this->p->id, 'name' => 'Cutting do Marcos', 'is_active' => true]);
        $m = $diet->meals()->create(['name' => 'Café', 'time' => '07:00', 'order' => 0]);
        $m->foods()->create(['name' => 'Ovos', 'quantity' => '3 un', 'calories' => '210']);

        $this->actingAs($this->p)->get(route('diets.show', $diet))->assertOk()->assertSee('Salvar na biblioteca');
        $this->actingAs($this->p)->post(route('personal.library.save-diet', $diet), ['name' => 'Cutting rápido'])->assertRedirect();
        $this->actingAs($this->p)->get(route('personal.library.show', ['dietas', 'meu-' . \App\Models\LibraryTemplate::first()->id]))
            ->assertOk()->assertSee('Cutting rápido')->assertSee('210 kcal');

        // pelo WhatsApp
        $w = WorkoutPlan::create(['student_id' => $this->marcos->id, 'personal_id' => $this->p->id, 'name' => 'Treino do Marcos', 'is_active' => true]);
        $w->days()->create(['name' => 'A', 'order' => 0])->exercises()->create(['name' => 'Agachamento', 'sets' => '3', 'reps' => '10', 'order' => 0]);
        $this->api()->postJson("/api/assistant/workouts/{$w->id}/library", ['name' => 'Pernas básico'])
            ->assertCreated()->assertJsonPath('name', 'Pernas básico');
        $this->api()->getJson('/api/assistant/library?type=treino&q=pernas basico')
            ->assertOk()->assertJsonPath('items.0.name', 'Pernas básico')->assertJsonPath('items.0.own', true);
    }

    public function test_assistente_lista_e_aplica_pelo_pedido_falado(): void
    {
        $this->api()->getJson('/api/assistant/library?type=dieta&q=zero lactose')
            ->assertOk()->assertJsonPath('items.0.key', 'zero-lactose-1800');

        $this->api()->postJson("/api/assistant/students/{$this->marcos->id}/library/apply", ['type' => 'treino', 'query' => 'treino A iniciante'])
            ->assertCreated()->assertJsonPath('template', 'iniciante-adaptacao-ab')->assertJsonPath('student', 'Marcos Luiz');
        $this->assertSame(1, WorkoutPlan::where('student_id', $this->marcos->id)->where('is_active', true)->count());

        $lorena = $this->student($this->p, 'Lorena Dias');
        $this->api()->postJson("/api/assistant/students/{$lorena->id}/library/apply", ['type' => 'dieta', 'query' => 'use dieta zero lactose para a Lorena'])
            ->assertCreated()->assertJsonPath('template', 'zero-lactose-1800');
        $this->assertTrue(DietPlan::where('student_id', $lorena->id)->where('is_active', true)->exists());

        // pedido vago: devolve opções em vez de escolher sozinho
        $this->api()->postJson("/api/assistant/students/{$lorena->id}/library/apply", ['type' => 'treino', 'query' => 'um treino bom'])
            ->assertStatus(409)->assertJsonPath('error', 'ambiguous');
    }

    public function test_criar_treino_mostra_as_quatro_opcoes_e_leva_o_aluno(): void
    {
        $ana = $this->student($this->p, 'Ana Paula');
        Library::applyWorkout(WorkoutLibrary::find('gluteos-foco-ab'), $ana, $this->p);

        $r = $this->actingAs($this->p)->get(route('workouts.create', ['student_id' => $this->marcos->id]))->assertOk();
        $r->assertSee('Criar treino novo')->assertSee('Copiar de outro aluno')->assertSee('Criar com IA')->assertSee('Treino da biblioteca');
        $r->assertSee(route('personal.ai-assessment.index'), false)->assertSee('Ana Paula');

        // A IA e a Biblioteca já abrem com o aluno escolhido
        $this->actingAs($this->p)->get(route('personal.ai-assessment.index', ['student_id' => $this->marcos->id]))
            ->assertOk()->assertSee('value="' . $this->marcos->id . '" selected', false);
        $this->actingAs($this->p)->get(route('personal.library.index', ['treinos', 'aluno' => $this->marcos->id]))
            ->assertOk()->assertSee('aluno=' . $this->marcos->id, false);
    }
}
