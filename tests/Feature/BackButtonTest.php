<?php

namespace Tests\Feature;

use App\Models\DietPlan;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Support\BackUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "Voltar" da dieta e do treino volta para a tela de onde o personal veio (ex.: aba Dietas do aluno). */
class BackButtonTest extends TestCase
{
    use RefreshDatabase;

    private User $personal;
    private User $student;
    private DietPlan $diet;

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
        $this->diet = DietPlan::create(['student_id' => $this->student->id, 'nutritionist_id' => $this->personal->id, 'name' => 'Plano X', 'is_active' => true]);
        $this->diet->meals()->create(['name' => 'Almoço', 'order' => 0])->foods()->create(['name' => 'Arroz', 'quantity' => '150 g', 'calories' => '190']);
    }

    public function test_so_aceita_caminho_do_proprio_site(): void
    {
        $this->assertSame('/personal/alunos/5?aba=dietas', BackUrl::safe('/personal/alunos/5?aba=dietas'));
        $this->assertNull(BackUrl::safe('https://outro.com/x'));
        $this->assertNull(BackUrl::safe('//outro.com/x'));
        $this->assertNull(BackUrl::safe('/\\outro.com'));
        $this->assertNull(BackUrl::safe('javascript:alert(1)'));
    }

    public function test_dieta_aberta_pela_aba_do_aluno_volta_para_a_aba(): void
    {
        $from = '/personal/alunos/' . $this->student->id . '?aba=dietas';
        $html = $this->actingAs($this->personal)->withHeader('referer', url($from))
            ->get(route('diets.show', $this->diet))->assertOk()->getContent();

        $this->assertStringContainsString('href="' . e($from) . '"', $html);
        $this->assertStringContainsString('Voltar para o aluno', $html);
        $this->assertStringContainsString(e(route('diets.edit', ['diet' => $this->diet, 'voltar' => $from])), $html);
    }

    public function test_sem_origem_volta_para_a_lista_e_ignora_endereco_de_fora(): void
    {
        $html = $this->actingAs($this->personal)->withHeader('referer', 'https://outro.com/personal/alunos/1')
            ->get(route('diets.show', ['diet' => $this->diet, 'voltar' => 'https://outro.com']))->assertOk()->getContent();
        $this->assertStringContainsString('href="/dietas"', $html);
        $this->assertStringContainsString('Voltar para dietas', $html);
    }

    public function test_salvar_a_edicao_mantem_o_caminho_de_volta(): void
    {
        $from = '/personal/alunos/' . $this->student->id . '?aba=dietas';
        $this->actingAs($this->personal)->get(route('diets.edit', ['diet' => $this->diet, 'voltar' => $from]))
            ->assertOk()->assertSee('name="voltar" value="' . e($from) . '"', false);

        $this->actingAs($this->personal)->put(route('diets.update', $this->diet), [
            'name' => 'Plano X', 'voltar' => $from,
            'meals' => [['name' => 'Almoço', 'foods' => [['name' => 'Arroz', 'quantity' => '150 g', 'calories' => '190']]]],
        ])->assertRedirect(route('diets.show', ['diet' => $this->diet, 'voltar' => $from]));

        // Depois de salvar, o Voltar da dieta leva para a aba do aluno.
        $this->actingAs($this->personal)->get(route('diets.show', ['diet' => $this->diet, 'voltar' => $from]))
            ->assertOk()->assertSee('href="' . e($from) . '"', false);
    }

    public function test_aba_dietas_do_aluno_abre_pela_url(): void
    {
        $this->actingAs($this->personal)->get(route('personal.students.show', ['student' => $this->student, 'aba' => 'dietas']))
            ->assertOk()->assertSee("activeTab: 'diets'", false);
    }

    public function test_aba_dietas_tem_criar_dieta_que_volta_para_a_aba(): void
    {
        $from = '/personal/alunos/' . $this->student->id . '?aba=dietas';
        $newUrl = route('diets.create', ['student_id' => $this->student->id, 'voltar' => $from]);
        $this->actingAs($this->personal)->get(route('personal.students.show', ['student' => $this->student, 'aba' => 'dietas']))
            ->assertOk()->assertSee('Criar dieta')->assertSee(e($newUrl), false);

        // A tela de criar já vem com o aluno escolhido e guarda o caminho de volta.
        $html = $this->actingAs($this->personal)->get($newUrl)->assertOk()->getContent();
        $this->assertStringContainsString('"student_id":' . $this->student->id . ',', $html);
        $this->assertStringContainsString('name="voltar" value="' . e($from) . '"', $html);

        // Aluno de outro personal não vem pré-escolhido.
        $outro = User::factory()->create(['role' => 'aluno', 'is_active' => true]);
        $html = $this->actingAs($this->personal)->get(route('diets.create', ['student_id' => $outro->id]))->assertOk()->getContent();
        $this->assertStringNotContainsString('"student_id":' . $outro->id, $html);

        // Salvar volta para a aba Dietas do aluno.
        $this->actingAs($this->personal)->post(route('diets.store'), [
            'student_id' => $this->student->id, 'name' => 'Plano novo', 'voltar' => $from,
            'meals' => [['name' => 'Almoço', 'foods' => [['name' => 'Arroz', 'quantity' => '150 g', 'calories' => '190']]]],
        ])->assertRedirect($from);
    }
}
