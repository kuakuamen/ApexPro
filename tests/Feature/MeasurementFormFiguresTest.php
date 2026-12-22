<?php

namespace Tests\Feature;

use App\Models\BodyMeasurement;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Nova avaliação: bonecos de dobras (frente/costas) e de circunferências numeradas. */
class MeasurementFormFiguresTest extends TestCase
{
    use RefreshDatabase;

    private User $p;
    private User $s;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->s = User::factory()->create(['role' => 'aluno', 'name' => 'Lucas Teste', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $this->s->id, 'type' => 'personal']);
    }

    public function test_tela_mostra_os_bonecos_e_todos_os_campos(): void
    {
        $r = $this->actingAs($this->p)->get(route('personal.measurements.create', $this->s))->assertOk()
            ->assertSee('med-lt', false)
            ->assertSee('Boneco de frente com os pontos de dobra', false)
            ->assertSee('Boneco de costas com os pontos de dobra', false)
            ->assertSee('Boneco com os pontos de circunferência numerados', false)
            ->assertSee('Abdômen inferior')
            ->assertSee('Coxa proximal');

        $fields = ['subescapular', 'tricipital', 'bicipital', 'toracica', 'abdominal_fold', 'axilar_media', 'suprailiaca', 'coxa_fold', 'panturrilha_fold', 'sum_skinfolds',
            'ombro', 'torax', 'waist', 'abdomen', 'abdomen_inferior', 'hips', 'right_arm', 'left_arm', 'right_arm_contracted', 'left_arm_contracted',
            'right_forearm', 'left_forearm', 'right_thigh_proximal', 'left_thigh_proximal', 'right_thigh_medial', 'left_thigh_medial',
            'right_thigh_distal', 'left_thigh_distal', 'right_calf', 'left_calf'];
        foreach ($fields as $f) {
            $this->assertSame(1, preg_match_all('/<input[^>]*name="' . $f . '"/s', $r->getContent()), "campo $f deve aparecer uma vez");
        }
    }

    public function test_quadro_de_calculos_usa_a_tabela_do_sexo_do_aluno(): void
    {
        $this->s->update(['gender' => 'M', 'birth_date' => '1994-03-12']);
        $this->actingAs($this->p)->get(route('personal.measurements.create', $this->s))->assertOk()
            ->assertSee('Cálculos')
            ->assertSee('Obesidade grau I')
            ->assertSee('Pollock 7')
            ->assertSee('Classificação do % de gordura')
            ->assertSee('Homens, por idade', false)
            ->assertSee('toracica\u0022,\u0022abdominal_fold', false);

        $this->s->update(['gender' => 'F']);
        $this->actingAs($this->p)->get(route('personal.measurements.create', $this->s))->assertOk()
            ->assertSee('Mulheres, por idade', false)
            ->assertSee('[\u0022tricipital\u0022,\u0022suprailiaca', false);
    }

    public function test_editar_mostra_bonecos_com_valores_salvos(): void
    {
        $m = BodyMeasurement::forceCreate(['student_id' => $this->s->id, 'professional_id' => $this->p->id, 'date' => now()->subDays(3)->toDateString(),
            'weight' => 80.8, 'height' => 1.78, 'toracica' => 12.5, 'right_thigh_medial' => 57, 'ombro' => 115, 'guedes_fat_pct' => 17.5]);

        $r = $this->actingAs($this->p)->get(route('personal.measurements.edit', $m))->assertOk()
            ->assertSee('med-lt', false)
            ->assertSee('Boneco de frente com os pontos de dobra', false)
            ->assertSee('Boneco com os pontos de circunferência numerados', false)
            ->assertSee('Classificação do % de gordura');
        $html = $r->getContent();
        $this->assertMatchesRegularExpression('/type="hidden" name="guedes_fat_pct" value="17\.50?"/', $html);
        $this->assertMatchesRegularExpression('/toracica: [^,]*12\.5/', $html);
        $this->assertMatchesRegularExpression('/right_thigh_medial[^,]*57/', $html);
        $this->assertSame(1, preg_match_all('/<input[^>]*name="ombro"/', $html));
    }

    public function test_editar_salva_e_recalcula_guedes_com_dobras_do_homem(): void
    {
        $this->s->update(['gender' => 'M', 'birth_date' => now()->subYears(32)->toDateString()]);
        $m = BodyMeasurement::forceCreate(['student_id' => $this->s->id, 'professional_id' => $this->p->id, 'date' => now()->subDays(3)->toDateString(),
            'weight' => 80, 'height' => 1.78, 'guedes_fat_pct' => 99]);

        $this->actingAs($this->p)->put(route('personal.measurements.update', $m), [
            'date' => $m->date->toDateString(), 'weight' => 80, 'height' => 1.78,
            'tricipital' => 12, 'suprailiaca' => 16, 'abdominal_fold' => 24, 'ombro' => 116,
            'guedes_fat_pct' => 99, 'selected_protocol' => 'guedes',
        ]);

        $m->refresh();
        $this->assertEquals(116, (float) $m->ombro);
        $d = 1.17136 - 0.06706 * log10(52);
        $this->assertEqualsWithDelta((4.95 / $d - 4.5) * 100, (float) $m->guedes_fat_pct, 0.05);
    }

    public function test_salvar_com_dobras_e_circunferencias(): void
    {
        $this->actingAs($this->p)->post(route('personal.measurements.store', $this->s), [
            'date' => now()->toDateString(), 'weight' => 82, 'height' => 1.78,
            'toracica' => 12.5, 'subescapular' => 18, 'sum_skinfolds' => 30.5,
            'ombro' => 118, 'right_thigh_medial' => 58, 'left_calf' => 38.5,
            'skip_skinfold_protocol' => 1,
        ]);

        $m = BodyMeasurement::where('student_id', $this->s->id)->first();
        $this->assertNotNull($m);
        $this->assertEquals(12.5, (float) $m->toracica);
        $this->assertEquals(118, (float) $m->ombro);
        $this->assertEquals(58, (float) $m->right_thigh_medial);
        $this->assertEquals(38.5, (float) $m->left_calf);
    }

    public function test_altura_digitada_em_metros_vira_centimetros(): void
    {
        $p = \App\Models\User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        \App\Models\ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $s = \App\Models\User::factory()->create(['role' => 'aluno', 'is_active' => true]);
        \App\Models\ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);
        foreach (['1,78', '178'] as $h) {
            $this->actingAs($p)->post(route('personal.measurements.store', $s), ['date' => now()->toDateString(), 'weight' => '80,5', 'height' => $h, 'skip_skinfold_protocol' => '1'])->assertSessionHasNoErrors();
            $this->assertSame(178.0, (float) \App\Models\BodyMeasurement::latest('id')->first()->height);
        }
    }
}
