<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\BodyMeasurement;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Support\AssessmentResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** PDF "Resultado da avaliação" para o aluno: composição explicada, fotos, postura da IA, medidas e comparativo. */
class MeasurementResultPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $p;
    private User $s;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('private');
        $this->p = User::factory()->create(['role' => 'personal', 'name' => 'Eduardo Luiz', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->s = User::factory()->create(['role' => 'aluno', 'name' => 'Ana Souza', 'gender' => 'Feminino', 'birth_date' => now()->subYears(32), 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $this->s->id, 'type' => 'personal']);
    }

    private function photo(): string
    {
        $im = imagecreatetruecolor(300, 400);
        imagefill($im, 0, 0, imagecolorallocate($im, 220, 220, 230));
        ob_start();
        imagejpeg($im);
        imagedestroy($im);
        $path = 'assessments/' . uniqid() . '.jpg';
        Storage::disk('private')->put($path, (string) ob_get_clean());

        return $path;
    }

    private function measurement(string $date, array $extra = []): BodyMeasurement
    {
        return BodyMeasurement::create(array_merge([
            'student_id' => $this->s->id, 'professional_id' => $this->p->id, 'date' => $date,
            'weight' => 68, 'height' => 165, 'body_fat' => 28, 'waist' => 76, 'hips' => 100, 'tricipital' => 20,
        ], $extra));
    }

    private function posture(string $when): Assessment
    {
        $a = Assessment::create([
            'student_id' => $this->s->id, 'personal_id' => $this->p->id, 'status' => 'approved',
            'ai_analysis_data' => [
                'posture_analysis' => [
                    'shoulders' => 'Severidade: moderada. Evidencias visuais: ombros projetados para frente. Impacto funcional: sobrecarga no trapézio. Prioridade de correcao: alta.',
                    'knees' => 'Severidade: ausente. Evidencias visuais: joelhos alinhados. Impacto funcional: nenhum. Prioridade de correcao: baixa.',
                ],
                'suggested_focus' => ['strengthen' => ['Romboides', 'Trapézio médio'], 'stretch' => ['Peitoral menor']],
            ],
        ]);
        $a->forceFill(['created_at' => $when])->save();

        return $a;
    }

    public function test_primeira_avaliacao_ja_gera_pdf_com_tudo(): void
    {
        $m = $this->measurement(now()->subDays(2)->toDateString(), ['photo_front' => $this->photo(), 'photo_back' => $this->photo(), 'notes' => 'Muito bem, Ana!']);
        $this->posture(now()->subDays(3)->toDateTimeString());

        $this->actingAs($this->p)->get(route('personal.measurements.result-pdf', $m))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $r = AssessmentResult::build($m, $this->p->id);
        $this->assertNull($r['previous']);
        $this->assertSame(['Média', 'ok'], $r['composition']['fat_class']);        // 28% em mulher
        $this->assertSame(19.0, round($r['composition']['now']['fat_mass'], 1));  // 68 × 28%
        $this->assertSame(49.0, round($r['composition']['now']['lean_mass'], 1));
        $this->assertSame(['Sobrepeso', 'warn'], $r['composition']['imc_class']); // 68 kg e 1,65 m = IMC 25,0
        $this->assertCount(2, $r['photos']);
        $this->assertSame('Ombros', $r['posture']['found'][0]['title']);

        $html = view('personal.measurements.result-pdf', ['r' => $r, 'professional' => $this->p, 'generatedAt' => now()])->render();
        foreach (['Resultado da avaliação física', 'Ana Souza', 'Composição corporal', 'Massa magra', 'Suas fotos', 'Análise da sua postura',
                     'Ombros para frente', 'Romboides', 'Peitoral menor', 'Dentro do esperado', 'Suas medidas', 'Cintura', 'Recado do seu personal',
                     'Muito bem, Ana!', 'avaliação de partida'] as $txt) {
            $this->assertStringContainsString($txt, $html, "faltou: $txt");
        }
        $this->assertStringContainsString('data:image/jpeg;base64,', $html);
        $this->assertStringNotContainsString('>Antes<', $html); // sem comparativo na 1ª
    }

    public function test_segunda_avaliacao_compara_com_a_anterior(): void
    {
        $this->measurement(now()->subDays(60)->toDateString(), ['weight' => 71, 'body_fat' => 31, 'waist' => 80]);
        $m = $this->measurement(now()->toDateString());

        $r = AssessmentResult::build($m, $this->p->id);
        $this->assertSame(2, $r['number']);
        $this->assertEqualsWithDelta(-3.0, $r['composition']['delta']['weight'], 0.01);
        $this->assertEqualsWithDelta(-3.0, $r['composition']['delta']['body_fat'], 0.01);
        $this->assertNull($r['posture']); // sem análise da IA perto da data: a seção some

        $html = view('personal.measurements.result-pdf', ['r' => $r, 'professional' => $this->p, 'generatedAt' => now()])->render();
        $this->assertStringContainsString('>Antes<', $html);
        $this->assertStringContainsString('−3,0 kg', $html);
        $this->assertStringContainsString('2ª avaliação', $html);
        $this->assertStringNotContainsString('Análise da sua postura', $html);
    }

    public function test_postura_de_outra_epoca_nao_entra(): void
    {
        $m = $this->measurement(now()->toDateString());
        $this->posture(now()->subDays(120)->toDateTimeString());

        $this->assertNull(AssessmentResult::build($m, $this->p->id)['posture']);
    }

    public function test_outro_personal_nao_baixa_e_perfil_tem_os_botoes(): void
    {
        $m = $this->measurement(now()->toDateString());
        $outro = User::factory()->create(['role' => 'personal', 'is_active' => true]);
        ProfessionalSubscription::create(['user_id' => $outro->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->actingAs($outro)->get(route('personal.measurements.result-pdf', $m))->assertForbidden();

        $this->actingAs($this->p)->get(route('personal.students.show', $this->s))->assertOk()
            ->assertSee('Resultado da avaliação')
            ->assertSee(route('personal.measurements.result-pdf', $m), false);
    }

    public function test_analise_postural_do_personal_aparece_no_pdf_mesmo_sem_ia(): void
    {
        $this->actingAs($this->p)->get(route('personal.measurements.create', $this->s))->assertOk()
            ->assertSee('name="posture_notes"', false)
            ->assertSee('Análise postural (sua avaliação)');

        $m = $this->measurement(now()->toDateString(), ['posture_notes' => "Ombro direito mais alto.\nLeve hiperlordose."]);
        $this->actingAs($this->p)->get(route('personal.measurements.edit', $m))->assertOk()
            ->assertSee('Ombro direito mais alto.');

        $r = AssessmentResult::build($m, $this->p->id);
        $this->assertNull($r['posture']);
        $html = view('personal.measurements.result-pdf', ['r' => $r, 'professional' => $this->p, 'generatedAt' => now()])->render();
        $this->assertStringContainsString('Análise da sua postura', $html);
        $this->assertStringContainsString('O que o seu personal observou', $html);
        $this->assertStringContainsString('Ombro direito mais alto.<br />', $html);
        $this->assertStringContainsString('Feita pelo seu personal', $html);

        // com IA também: aparecem os dois
        $this->posture(now()->toDateTimeString());
        $html = view('personal.measurements.result-pdf', ['r' => AssessmentResult::build($m, $this->p->id), 'professional' => $this->p, 'generatedAt' => now()])->render();
        $this->assertStringContainsString('O que o seu personal observou', $html);
        $this->assertStringContainsString('O que a análise das fotos encontrou', $html);
        $this->assertStringContainsString('Romboides', $html);
    }

    public function test_personal_salva_a_analise_postural_ao_editar(): void
    {
        $m = $this->measurement(now()->toDateString());
        $this->actingAs($this->p)->put(route('personal.measurements.update', $m), [
            'date' => now()->toDateString(), 'weight' => 68, 'height' => 165, 'posture_notes' => 'Joelhos levemente valgos.',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Joelhos levemente valgos.', $m->fresh()->posture_notes);
    }
}
