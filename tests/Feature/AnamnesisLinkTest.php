<?php

namespace Tests\Feature;

use App\Models\NutritionAnamnesisSubmission;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** Anamnese nutricional pelo link: aluno novo, sem avaliação, informa corpo, treino e rotina. */
class AnamnesisLinkTest extends TestCase
{
    use RefreshDatabase;

    private User $p;
    private User $s;
    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->p = User::factory()->create(['role' => 'personal', 'is_active' => true]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->s = User::factory()->create(['role' => 'aluno', 'name' => 'Aluno De Fora', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $this->s->id, 'type' => 'personal']);
        $this->url = URL::temporarySignedRoute('diets.anamnesis-link.show', now()->addDay(), ['professional' => $this->p->id, 'student' => $this->s->id]);
    }

    private function answers(array $a = []): array
    {
        return ['anamnesis' => $a + ['main_goal' => 'Ganhar massa', 'weight_kg' => '72,5', 'height_cm' => '1,72', 'trains_now' => 'Sim, treino atualmente']];
    }

    private function payload(): array
    {
        return NutritionAnamnesisSubmission::where('student_id', $this->s->id)->firstOrFail()->payload;
    }

    public function test_formulario_mostra_os_campos_novos(): void
    {
        $this->get($this->url)->assertOk()->assertSee('Peso atual (kg)')->assertSee('Altura (cm)')->assertSee('Você treina hoje?')
            ->assertSee('Nível de treino')->assertSee('anamnesis[injuries]', false)->assertDontSee('puxados automaticamente');
    }

    public function test_grava_respostas_com_virgula_altura_em_metros_e_alergia_digitada(): void
    {
        $this->post($this->url, $this->answers(['training_level' => 'Intermediário', 'training_days_per_week' => '4', 'training_types' => ['Musculação'],
            'food_allergies_other' => 'Corante', 'injuries' => 'Joelho direito', 'body_measures' => 'Cintura 84, quadril 98,5', 'age' => '31', 'sex' => 'Masculino', 'pregnancy' => 'Grávida']))->assertOk();

        $d = $this->payload();
        $this->assertSame(['72.5', '172', 'Intermediário', '4', ['Musculação'], 'Joelho direito', '31', ''],
            [$d['weight_kg'], $d['height_cm'], $d['training_level'], $d['training_days_per_week'], $d['training_types'], $d['injuries'], $d['age'], $d['pregnancy']]);
        $this->assertSame('Cintura 84, quadril 98,5', $d['body_measures']);
        $this->assertSame([['Outra'], 'Corante'], [$d['food_allergies'], $d['food_allergies_other']]);
    }

    public function test_exige_o_basico_e_explica_o_que_falta(): void
    {
        $this->from($this->url)->post($this->url, ['anamnesis' => ['weight_kg' => 'abc']])->assertRedirect($this->url)
            ->assertSessionHasErrors(['anamnesis.main_goal', 'anamnesis.weight_kg', 'anamnesis.height_cm', 'anamnesis.trains_now']);
        $this->get($this->url)->assertSee('Preencha: altura.')->assertSee('Use só números em: peso atual.');
        $this->assertSame(0, NutritionAnamnesisSubmission::count());
    }

    public function test_quem_nunca_treinou_entra_como_iniciante(): void
    {
        $this->post($this->url, $this->answers(['trains_now' => 'Nunca treinei', 'body_measures' => '', 'training_level' => 'Avançado', 'training_days_per_week' => '5']))->assertOk();

        $this->assertSame('', $this->payload()['body_measures']); // medidas são opcionais
        $this->assertSame(['Iniciante', ''], [$this->payload()['training_level'], $this->payload()['training_days_per_week']]);
    }

    public function test_idade_e_sexo_vem_do_cadastro_e_data_errada_nao_trava(): void
    {
        $this->s->update(['birth_date' => now()->subYears(30)->subDay(), 'gender' => 'F']);
        $this->get($this->url)->assertSee('value="30"', false)->assertSee('value="Feminino" selected', false);

        $this->s->update(['birth_date' => now()->subYear()]);
        $this->get($this->url)->assertOk()->assertDontSee('name="anamnesis[age]" value="1"', false);
    }

    public function test_personal_ve_as_respostas_na_nova_dieta_e_salva_sem_perder(): void
    {
        $this->post($this->url, $this->answers(['training_level' => 'Avançado', 'supplements' => 'Creatina']))->assertOk();
        $this->actingAs($this->p);

        $this->get(route('diets.create', ['student_id' => $this->s->id]))->assertOk()
            ->assertSee('anamnesis[training_level]', false)->assertSee('Creatina');
        $this->postJson(route('diets.anamnesis.save'), ['student_id' => $this->s->id, 'anamnesis' => $this->payload()])->assertOk();
        $this->assertSame(['Avançado', 'Creatina'], [$this->payload()['training_level'], $this->payload()['supplements']]);
    }

    public function test_ia_recebe_peso_altura_idade_e_treino_de_quem_nao_tem_avaliacao(): void
    {
        $ai = new class extends \App\Services\DietAiService {
            public string $prompt = '';

            public function __construct()
            {
                $this->apiKeys = ['x'];
            }

            protected function callWithFallback(callable $fn): mixed
            {
                $model = new class($this) {
                    public function __construct(private $ai) {}
                    public function generativeModel($m) { return $this; }
                    public function generateContent($p) { $this->ai->prompt = $p; throw new \RuntimeException('parar aqui'); }
                };

                return $fn($model, 'm');
            }
        };
        try {
            $ai->generateDiet(['gender' => null, 'anamnesis' => ['weight_kg' => '72.5', 'height_cm' => '172', 'age' => '31', 'sex' => 'Masculino', 'training_level' => 'Avançado', 'body_measures' => 'Cintura 84']]);
        } catch (\RuntimeException) {
        }

        foreach (['- Peso (kg): 72.5', '- Altura (cm): 172', '- Idade: 31', '- Genero: Masculino', '- Nivel de treino: Avançado', '- Medidas informadas pelo aluno: Cintura 84'] as $t) {
            $this->assertStringContainsString($t, $ai->prompt);
        }
    }
}
