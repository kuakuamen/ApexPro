<?php

namespace Tests\Feature;

use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\ScoreEvent;
use App\Models\User;
use App\Support\Boneco;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "Meu boneco": evolui com os treinos e a dieta reais (score_events), boneco do sexo do aluno. */
class BonecoTest extends TestCase
{
    use RefreshDatabase;

    private User $p;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-12-15 18:00:00');
        $this->p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function student(?string $gender, string $name = 'Ana Paula'): User
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => $name, 'gender' => $gender, 'is_active' => true, 'boneco_look' => ['on' => true]]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $s->id, 'type' => 'personal']);

        return $s;
    }

    private function treinos(User $s, int $n, int $startDaysAgo = 0): void
    {
        for ($i = 0; $i < $n; $i++) {
            ScoreEvent::create(['student_id' => $s->id, 'type' => 'treino', 'date' => now()->subDays($startDaysAgo + $i)->toDateString(), 'points' => 10]);
        }
    }

    public function test_niveis_e_formas(): void
    {
        $this->assertSame(1, Boneco::levelFor(0));
        $this->assertSame(1, Boneco::levelFor(49));
        $this->assertSame(2, Boneco::levelFor(50));
        $this->assertSame(3, Boneco::levelFor(150));
        $this->assertSame(0, Boneco::stageFor(4));
        $this->assertSame(1, Boneco::stageFor(5));
        $this->assertSame(2, Boneco::stageFor(15));
        $this->assertSame(3, Boneco::stageFor(35));
        $this->assertSame(4, Boneco::stageFor(500));
    }

    public function test_xp_vem_dos_treinos_e_da_dieta(): void
    {
        $s = $this->student('Feminino');
        $this->treinos($s, 6);
        ScoreEvent::create(['student_id' => $s->id, 'type' => 'dieta', 'date' => now()->toDateString(), 'points' => 5, 'detail' => 'tudo']);
        ScoreEvent::create(['student_id' => $s->id, 'type' => 'dieta', 'date' => now()->subDay()->toDateString(), 'points' => 2, 'detail' => 'parte']);
        ScoreEvent::create(['student_id' => $s->id, 'type' => 'dieta', 'date' => now()->subDays(2)->toDateString(), 'points' => 0, 'detail' => 'nao']);

        $b = Boneco::stats($s);
        $this->assertSame(6 * 20 + 10 + 4, $b['xp']);
        $this->assertSame(2, $b['level']);
        $this->assertSame(1, $b['stage']);
        $this->assertSame('Em forma', $b['stage_name']);
        $this->assertSame(9, $b['treinos_to_next']);
        $this->assertSame(50, $b['constancy']);   // 6 treinos de 12 em 30 dias
        $this->assertFalse($b['tired']);
    }

    public function test_fica_cansado_sem_treinar_mas_nao_perde_nada(): void
    {
        $s = $this->student('Masculino', 'Lucas Andrade');
        $this->treinos($s, 20, 6);

        $b = Boneco::stats($s);
        $this->assertTrue($b['tired']);
        $this->assertSame(6, $b['days_idle']);
        $this->assertSame(2, $b['stage']); // continua "Definido"
        $this->assertSame(400, $b['xp']);
    }

    public function test_boneco_do_sexo_do_aluno(): void
    {
        $this->assertSame('f', Boneco::genderOf($this->student('Feminino', 'A')));
        $this->assertSame('f', Boneco::genderOf($this->student('F', 'B')));
        $this->assertSame('m', Boneco::genderOf($this->student('Masculino', 'C')));
        $this->assertSame('m', Boneco::genderOf($this->student('M', 'D')));
        $this->assertNull(Boneco::genderOf($this->student('Outro', 'E')));
        $this->assertNull(Boneco::genderOf($this->student(null, 'F')));
    }

    public function test_pagina_mostra_o_boneco_e_o_inicio_tem_o_atalho(): void
    {
        $s = $this->student('Feminino');
        $this->treinos($s, 3);

        $this->actingAs($s)->get(route('student.boneco'))->assertOk()
            ->assertSee('Meu boneco')->assertSee('Ana')->assertSee('Iniciante')->assertSee('faltam 2 treinos');

        $this->actingAs($s)->get(route('student.dashboard'))->assertOk()->assertSee('Meu boneco')->assertSee(route('student.boneco'), false);
    }

    public function test_sem_sexo_no_cadastro_o_aluno_escolhe(): void
    {
        $s = $this->student("Outro");

        $this->actingAs($s)->get(route("student.boneco"))->assertOk()->assertSee("Escolha seu boneco");
        $this->actingAs($s)->get(route("student.boneco", ["boneco" => "f"]))->assertRedirect(route("student.boneco"));
        $this->assertSame("f", Boneco::bonecoGender($s->fresh()));

        $this->actingAs($s->fresh())->get(route("student.boneco"))->assertOk()
            ->assertDontSee("Escolha seu boneco")->assertSee("Trocar para boneco masculino")->assertSee("Pele negra, cabelo black");
    }

    public function test_aluno_com_sexo_definido_nao_troca_pelo_link(): void
    {
        $s = $this->student("Masculino", "Lucas");
        $this->actingAs($s)->get(route("student.boneco", ["boneco" => "f"]))->assertOk()->assertDontSee("Trocar para boneco")->assertSee("Pele negra, barba");
        $this->assertSame("m", Boneco::bonecoGender($s->fresh()));
    }

    public function test_personal_nao_acessa_a_pagina_do_boneco(): void
    {
        $this->actingAs($this->p)->get(route("student.boneco"))->assertStatus(403);
    }

    public function test_salva_o_visual_do_boneco(): void
    {
        $s = $this->student("Feminino");
        $url = route("student.boneco.look");

        $this->actingAs($s)->postJson($url, ["skin" => "#8d5a3b", "hair" => "#B5432B", "hairStyle" => "hair_buns", "top" => "#ec4899"])
            ->assertOk()->assertJsonPath("look.hairStyle", "hair_buns");
        $this->assertEquals(["skin" => "#8d5a3b", "hair" => "#B5432B", "hairStyle" => "hair_buns", "top" => "#ec4899"], Boneco::look($s->fresh()));

        // salvar de novo mantém o que não mudou
        $this->actingAs($s)->postJson($url, ["eyes" => "#2e6fb5"])->assertOk();
        $this->assertSame("hair_buns", Boneco::look($s->fresh())["hairStyle"]);

        // cor inválida e cabelo que não existe são recusados
        $this->actingAs($s)->postJson($url, ["skin" => "red; x"])->assertStatus(422);
        $this->actingAs($s)->postJson($url, ["hairStyle" => "../male"])->assertStatus(422);

        // a página entrega o visual salvo para o boneco 3D
        $this->actingAs($s)->get(route("student.boneco"))->assertOk()->assertSee("hair_buns", false);
    }

    public function test_personal_nao_salva_visual(): void
    {
        $this->actingAs($this->p)->postJson(route("student.boneco.look"), ["skin" => "#ffffff"])->assertStatus(403);
    }

    private function avaliacao(User $s, string $date, array $data): void
    {
        \App\Models\BodyMeasurement::create(['student_id' => $s->id, 'professional_id' => $this->p->id, 'date' => $date] + $data);
    }

    public function test_nivel_de_gordura_do_boneco(): void
    {
        // mulher de 160 cm e 90 kg: IMC 35,2, bem acima do peso
        $this->assertEqualsWithDelta(0.747, Boneco::fatLevel(null, 35.2, 'f'), 0.01);
        $this->assertSame(0.0, Boneco::fatLevel(null, 19.0, 'f'));
        $this->assertSame(1.0, Boneco::fatLevel(null, 45.0, 'm'));
        // % de gordura vale mais que o IMC e depende do sexo
        $this->assertEqualsWithDelta(0.4, Boneco::fatLevel(30.0, 22.0, 'f'), 0.001);
        $this->assertEqualsWithDelta(0.692, Boneco::fatLevel(30.0, 22.0, 'm'), 0.001);
        $this->assertNull(Boneco::fatLevel(null, null, 'f'));
    }

    public function test_boneco_segue_as_avaliacoes(): void
    {
        $s = $this->student('Feminino');
        $this->assertSame(['now' => null, 'first' => null, 'count' => 0], Boneco::body($s, 'f'));

        $this->avaliacao($s, '2026-09-01', ['weight' => 90, 'height' => 1.60]);   // altura em metros
        $this->avaliacao($s, '2026-10-01', ['notes' => 'sem medidas']);            // não conta
        $this->avaliacao($s, '2026-12-01', ['weight' => 78, 'height' => 160]);     // altura em cm

        $b = Boneco::body($s, 'f');
        $this->assertSame(2, $b['count']);
        $this->assertSame('01/09/2026', $b['first']['date']);
        $this->assertSame(160.0, $b['first']['height']);
        $this->assertSame(35.2, $b['first']['bmi']);
        $this->assertSame(30.5, $b['now']['bmi']);
        $this->assertLessThan($b['first']['fat'], $b['now']['fat']); // emagreceu: o boneco afina

        $this->actingAs($s)->get(route('student.boneco'))->assertOk()
            ->assertSee('Seu corpo hoje')->assertSee('160')->assertSee('bem acima do peso')
            ->assertSee('Primeira avaliação · 01/09/2026')->assertSee('-12 kg');
    }

    public function test_sem_avaliacao_o_boneco_fica_no_formato_padrao(): void
    {
        $s = $this->student('Masculino', 'Lucas');
        $this->actingAs($s)->get(route('student.boneco'))->assertOk()
            ->assertSee('formato padrão')->assertDontSee('Seu corpo hoje');
    }

    public function test_imagens_dos_personagens_estao_no_projeto(): void
    {
        $this->assertSame('img', Boneco::STYLE);
        foreach (['f', 'm'] as $g) {
            foreach (Boneco::characters($g) as [$c]) {
                foreach ([1, 2, 3, 4, 5] as $b) foreach (['A', 'B', 'C'] as $m) foreach ([0, 1, 2, 3] as $v) {
                    $this->assertFileExists(public_path("boneco-img/$c-b$b-$m-$v.webp"));
                }
            }
        }
    }

    public function test_corpo_e_musculo_das_imagens(): void
    {
        $this->assertSame(2, Boneco::bodyLevel(null));
        $this->assertSame(1, Boneco::bodyLevel(0.0));
        $this->assertSame(2, Boneco::bodyLevel(0.12));
        $this->assertSame(3, Boneco::bodyLevel(0.4));
        $this->assertSame(4, Boneco::bodyLevel(0.747)); // mulher de 160 cm e 90 kg
        $this->assertSame(5, Boneco::bodyLevel(1.0));
        $this->assertSame('A', Boneco::muscleLevel(0));
        $this->assertSame('A', Boneco::muscleLevel(1));
        $this->assertSame('B', Boneco::muscleLevel(2));
        $this->assertSame('C', Boneco::muscleLevel(4));
    }

    public function test_aluno_escolhe_o_personagem_do_seu_sexo(): void
    {
        $s = $this->student('Masculino', 'Lucas');
        $url = route('student.boneco.look');
        $this->assertSame('m', Boneco::character($s, 'm')); // padrão: o primeiro

        $this->actingAs($s)->postJson($url, ['character' => 'm3'])->assertOk()->assertJsonPath('look.character', 'm3');
        $this->assertSame('m3', Boneco::character($s->fresh(), 'm'));
        $this->actingAs($s)->postJson($url, ['character' => 'f2'])->assertStatus(422); // personagem do outro sexo

        // a página mostra o corpo pela avaliação e o músculo pelos treinos
        $this->treinos($s, 16); // Definido: músculo B
        $this->avaliacao($s, '2026-12-01', ['weight' => 100, 'height' => 175]); // IMC 32,7: corpo 4
        $this->actingAs($s->fresh())->get(route('student.boneco'))->assertOk()
            ->assertSee('boneco-img/m3-b4-B-0.webp', false)->assertSee('"character":"m3"', false);
    }

    public function test_modelos_anime_estao_no_projeto(): void
    {
        if (! is_dir(public_path("boneco-anime"))) {
            $this->markTestSkipped("Modelos anime (estilo antigo) não vão no pacote.");
        }
        foreach (["female", "male", "hair_ponytail", "hair_bob", "hair_short", "hair_twintail", "hair_messy"] as $m) {
            $this->assertFileExists(public_path("boneco-anime/$m.vrm"));
        }
        // todo corte oferecido na tela é aceito ao salvar
        foreach (["f", "m"] as $g) foreach (Boneco::hairOptions($g) as [$v]) $this->assertContains($v, Boneco::HAIR_STYLES);
    }

    public function test_modelos_3d_estao_no_projeto(): void
    {
        if (! is_dir(public_path("boneco3d"))) {
            $this->markTestSkipped("Modelos 3D (estilo antigo) não vão no pacote.");
        }
        foreach (["male", "female", "hair_long", "hair_buns", "hair_simpleparted", "hair_buzzed", "hair_buzzedfemale", "hair_beard"] as $m) {
            $this->assertFileExists(public_path("boneco3d/$m.glb"));
        }
        $this->assertFileExists(public_path("boneco3d/LICENSE-Quaternius-CC0.txt"));
    }

    public function test_boneco_e_opcional_comeca_desligado_e_o_aluno_liga_e_desliga(): void
    {
        $s = User::factory()->create(['role' => 'aluno', 'gender' => 'f', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $s->id, 'type' => 'personal']);

        // Novo aluno: boneco desligado, só o convite na tela inicial.
        $this->assertFalse(Boneco::enabled($s));
        $this->actingAs($s)->get(route('student.dashboard'))->assertOk()->assertSee('opcional')->assertDontSee('bn-mini');
        $this->actingAs($s)->get(route('student.boneco'))->assertRedirect(route('student.dashboard'));

        // Liga: vai para a tela do boneco.
        $this->actingAs($s)->post(route('student.boneco.toggle'), ['on' => 1])->assertRedirect(route('student.boneco'));
        $this->assertTrue(Boneco::enabled($s->fresh()));
        $this->actingAs($s)->get(route('student.boneco'))->assertOk()->assertSee('Desativar boneco');
        $this->actingAs($s)->get(route('student.dashboard'))->assertSee('bn-mini');

        // Personaliza e desliga: o visual fica guardado.
        $this->actingAs($s)->postJson(route('student.boneco.look'), ['hair' => '#111111'])->assertOk();
        $this->actingAs($s)->post(route('student.boneco.toggle'), ['on' => 0])->assertRedirect(route('student.dashboard'));
        $s->refresh();
        $this->assertFalse(Boneco::enabled($s));
        $this->assertSame('#111111', $s->boneco_look['hair']);
        $this->assertArrayNotHasKey('on', Boneco::look($s));
    }

    public function test_quem_ja_tinha_personalizado_continua_com_o_boneco_ligado(): void
    {
        $s = User::factory()->create(['role' => 'aluno', 'gender' => 'm', 'is_active' => true, 'boneco_look' => ['hair' => '#111111']]);
        $this->assertTrue(Boneco::enabled($s));
    }
}
