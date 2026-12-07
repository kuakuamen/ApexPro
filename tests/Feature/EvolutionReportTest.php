<?php

namespace Tests\Feature;

use App\Models\BodyMeasurement;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Support\EvolutionReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Evolução: comparativo com as coxas (proximal/medial/distal), dados da tela e PDF com gráficos. */
class EvolutionReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function setupData(int $evaluations = 2): array
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0, 'name' => 'Eduardo Luiz']);
        ProfessionalSubscription::create([
            'user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addYear(),
        ]);
        $s = User::factory()->create(['role' => 'aluno', 'name' => 'Lilian Poggere', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);

        $rows = [
            ['date' => '2025-11-08', 'ombro' => 104, 'chest' => 96, 'weight' => 79.7, 'height' => 164, 'body_fat' => 36.3, 'muscle_mass' => 50.8, 'waist' => 88, 'abdomen' => 101, 'hips' => 111, 'right_arm' => 31, 'right_calf' => 38,
                'right_thigh_proximal' => 62, 'left_thigh_proximal' => 61.5, 'right_thigh_medial' => 56, 'left_thigh_medial' => 55.5, 'right_thigh_distal' => 45, 'left_thigh_distal' => 44.5,
                'subescapular' => 32, 'tricipital' => 29, 'bicipital' => 16, 'toracica' => 22, 'abdominal_fold' => 40, 'axilar_media' => 22, 'suprailiaca' => 32, 'coxa_fold' => 40, 'panturrilha_fold' => 25, 'sum_skinfolds' => 258],
            ['date' => '2026-01-15', 'ombro' => 102, 'torax' => 94, 'weight' => 75.4, 'height' => 164, 'body_fat' => 32.8, 'muscle_mass' => 50.6, 'waist' => 85, 'abdomen' => 96, 'hips' => 107, 'right_arm' => 30, 'right_calf' => 37.8,
                'right_thigh_proximal' => 60, 'left_thigh_proximal' => 59.5, 'right_thigh_medial' => 54.5, 'left_thigh_medial' => 54, 'right_thigh_distal' => 44, 'left_thigh_distal' => 43.8,
                'subescapular' => 26, 'tricipital' => 27, 'bicipital' => 14, 'toracica' => 19, 'abdominal_fold' => 37, 'axilar_media' => 18, 'suprailiaca' => 28, 'coxa_fold' => 33, 'panturrilha_fold' => 23, 'sum_skinfolds' => 225],
            ['date' => '2026-03-27', 'ombro' => 101, 'torax' => 92, 'weight' => 71.6, 'height' => 164, 'body_fat' => 29.65, 'muscle_mass' => 50.37, 'waist' => 82, 'abdomen' => 90.5, 'hips' => 104, 'right_arm' => 29.5, 'left_arm' => 30, 'right_calf' => 37.5, 'left_calf' => 37,
                'right_thigh_proximal' => 58, 'left_thigh_proximal' => 57.5, 'right_thigh_medial' => 53, 'left_thigh_medial' => 52.5, 'right_thigh_distal' => 43, 'left_thigh_distal' => 43,
                'subescapular' => 20, 'tricipital' => 24, 'bicipital' => 13, 'toracica' => 17, 'abdominal_fold' => 35, 'axilar_media' => 15, 'suprailiaca' => 24, 'coxa_fold' => 27, 'panturrilha_fold' => 22, 'sum_skinfolds' => 197],
        ];
        $use = $evaluations === 2 ? [$rows[0], $rows[2]] : $rows;
        foreach ($use as $r) {
            BodyMeasurement::forceCreate($r + ['student_id' => $s->id, 'professional_id' => $p->id]);
        }

        return [$p, $s];
    }

    public function test_data_includes_thigh_comparison_and_keeps_old_keys(): void
    {
        [$p, $s] = $this->setupData();

        $json = $this->actingAs($p)->getJson(route('personal.evolution.data', $s))->assertOk()->json();

        // chaves antigas (usadas pelo assistente do WhatsApp)
        $this->assertSame(['08/11/2025', '27/03/2026'], $json['dates']);
        $this->assertEquals([79.7, 71.6], $json['weights']);
        $this->assertSame('27/03/2026', $json['comparison']['last_date']);
        $this->assertEquals(-8.1, $json['summary']['weight']['diff']);

        // coxas
        $this->assertSame(['Proximal', 'Medial', 'Distal'], array_column($json['thighs'], 'label'));
        $this->assertSame('−4,0', $json['thighs'][0]['right']['delta_text']);
        $pernas = collect($json['vs_prev']['groups'])->firstWhere('key', 'pernas');
        $this->assertContains('Coxa medial esquerda', array_column($pernas['rows'], 'label'));
        $this->assertArrayHasKey('right_thigh_distal', $json['series']);

        // mapa do corpo: pontos numerados, braços/pernas com direito e esquerdo
        $this->assertStringContainsString('<svg', $json['map']['svg']);
        $keys = array_column($json['map']['prev'], 'key');
        $this->assertSame(['ombro', 'torax', 'waist', 'abdomen', 'hips', 'arm', 'thigh_p', 'thigh_m', 'thigh_d', 'calf'], $keys);
        // tórax = peitoral: avaliação antiga só tinha "chest" (96), a nova tem "torax" (92)
        $torax = collect($json['map']['prev'])->firstWhere('key', 'torax');
        $this->assertSame('Tórax (peitoral)', $torax['label']);
        $this->assertSame('−4,0', $torax['value']['delta_text']);
        $medial = collect($json['map']['prev'])->firstWhere('key', 'thigh_m');
        $this->assertSame(8, $medial['n']);
        $this->assertSame('−3,0', $medial['right']['delta_text']);
        $this->assertSame('−3,0', $medial['left']['delta_text']);
    }

    public function test_core_points_always_show_even_without_measure(): void
    {
        $points = \App\Support\BodyMap::points(['waist' => [80, 78]]);
        $this->assertSame(['ombro', 'torax', 'waist', 'abdomen', 'hips', 'arm', 'thigh_p', 'thigh_m', 'thigh_d', 'calf'], array_column($points, 'key'));
        $this->assertTrue($points[2]['measured']);
        $this->assertFalse($points[0]['measured']);
    }

    public function test_personal_can_compare_any_two_evaluations(): void
    {
        [$p, $s] = $this->setupData(3);
        $ids = BodyMeasurement::where('student_id', $s->id)->orderBy('date')->pluck('id')->all();

        // padrão: anterior → última
        $def = $this->actingAs($p)->getJson(route('personal.evolution.data', $s))->json('pair');
        $this->assertSame(['15/01/2026', '27/03/2026'], [$def['from_date'], $def['to_date']]);
        $this->assertTrue($def['is_default']);
        $this->assertSame(['08/11/2025', '15/01/2026', '27/03/2026'], array_column($this->getJson(route('personal.evolution.data', $s))->json('evaluations'), 'date'));

        // escolhida: primeira → segunda (e funciona mesmo se vier invertido)
        $pair = $this->getJson(route('personal.evolution.data', $s) . "?from={$ids[1]}&to={$ids[0]}")->json('pair');
        $this->assertSame(['08/11/2025', '15/01/2026'], [$pair['from_date'], $pair['to_date']]);
        $this->assertFalse($pair['is_default']);
        $this->assertEquals(-4.3, $pair['kpis']['weight']['diff']);
        $this->assertSame([0, 1], [$pair['from_index'], $pair['to_index']]);
        $medial = collect($pair['map'])->firstWhere('key', 'thigh_m');
        $this->assertSame('−1,5', $medial['right']['delta_text']);

        // PDF sai com as mesmas datas
        $html = view('personal.evolution.pdf', [
            'student' => $s, 'professional' => $p, 'report' => EvolutionReport::build($s, $ids[0], $ids[1]), 'generatedAt' => now(),
        ])->render();
        $this->assertStringContainsString('Resumo em 15/01/2026', $html);
        $this->assertStringContainsString('comparado com a avaliação de 08/11/2025', $html);
        $this->get(route('personal.evolution.export-pdf', $s) . "?from={$ids[0]}&to={$ids[1]}")->assertOk();
    }

    public function test_all_skinfolds_listed_when_any_was_measured(): void
    {
        $a = new BodyMeasurement(['date' => '2026-01-01', 'subescapular' => 20, 'waist' => 80]);
        $b = new BodyMeasurement(['date' => '2026-02-01', 'subescapular' => 18, 'tricipital' => 15, 'waist' => 79]);
        $groups = collect(EvolutionReport::compare($a, $b)['groups'])->keyBy('key');

        $dobras = $groups['dobras']['rows'];
        $this->assertCount(10, $dobras);
        $this->assertSame('−2,0', $dobras[0]['delta_text']);
        $this->assertSame('15,0', $dobras[1]['last_text']);
        $this->assertTrue($dobras[2]['missing']);
        $this->assertSame('Soma das dobras', end($dobras)['label']);
        // sem nenhuma dobra, o grupo não aparece
        $none = EvolutionReport::compare(new BodyMeasurement(['waist' => 80]), new BodyMeasurement(['waist' => 78]));
        $this->assertNull(collect($none['groups'])->firstWhere('key', 'dobras'));
    }

    public function test_tones_follow_goal_direction(): void
    {
        [, $s] = $this->setupData();
        $r = EvolutionReport::build($s);
        $rows = collect($r['vs_prev']['groups'])->flatMap(fn ($g) => $g['rows'])->keyBy('field');

        $this->assertSame('good', $rows['body_fat']['tone']);
        $this->assertSame('bad', $rows['muscle_mass']['tone']);
        $this->assertSame('good', $rows['sum_skinfolds']['tone']);
        $this->assertSame('neutral', $rows['waist']['tone']);
        $this->assertNull($r['vs_first']);
    }

    public function test_pdf_has_charts_thighs_and_since_start(): void
    {
        [$p, $s] = $this->setupData(3);

        $html = view('personal.evolution.pdf', [
            'student' => $s, 'professional' => $p, 'report' => EvolutionReport::build($s), 'generatedAt' => now(),
        ])->render();

        $this->assertStringContainsString('Gráficos da evolução', $html);
        $this->assertStringContainsString('data:image/svg+xml;base64,', $html);
        $this->assertStringContainsString('Mapa de medidas', $html);
        $this->assertStringContainsString('Coxa medial', $html);
        $this->assertStringContainsString('Desde 08/11/2025', $html);

        $res = $this->actingAs($p)->get(route('personal.evolution.export-pdf', $s))->assertOk();
        $this->assertStringStartsWith('%PDF', $res->getContent());
        if ($out = getenv('EVO_PDF_OUT')) {
            file_put_contents($out, $res->getContent());
            file_put_contents($out . '.json', $this->getJson(route('personal.evolution.data', $s))->getContent());
            // prévia: o comparativo de cada par de avaliações
            $ids = BodyMeasurement::where('student_id', $s->id)->orderBy('date')->pluck('id')->all();
            $pairs = [];
            foreach ($ids as $a) foreach ($ids as $b) if ($a < $b) $pairs["$a-$b"] = $this->getJson(route('personal.evolution.data', $s) . "?from=$a&to=$b")->json('pair');
            file_put_contents($out . '.pairs.json', json_encode($pairs, JSON_UNESCAPED_UNICODE));
        }
    }

    public function test_index_page_renders_new_layout(): void
    {
        [$p] = $this->setupData();

        $this->actingAs($p)->get(route('personal.evolution.index'))
            ->assertOk()
            ->assertSee('Evolução dos alunos')
            ->assertSee('Lilian Poggere')
            ->assertSee('Mapa de medidas');
    }
}
