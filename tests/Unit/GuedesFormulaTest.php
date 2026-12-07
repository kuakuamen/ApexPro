<?php

namespace Tests\Unit;

use App\Services\BodyCompositionService;
use PHPUnit\Framework\TestCase;

/** Guedes (1985): homem = tricipital + supra-ilíaca + abdominal; mulher = subescapular + supra-ilíaca + coxa. */
class GuedesFormulaTest extends TestCase
{
    public function test_homem_usa_tricipital_suprailiaca_abdominal(): void
    {
        $folds = ['tricipital' => 12, 'suprailiaca' => 16, 'abdominal_fold' => 24, 'subescapular' => 99, 'coxa_fold' => 99];
        $r = BodyCompositionService::calculateGuedes(80, 30, 'M', $folds);
        $d = 1.17136 - 0.06706 * log10(52);
        $this->assertEqualsWithDelta($d, $r['density'], 0.0001);
        $this->assertEqualsWithDelta((4.95 / $d - 4.5) * 100, $r['fat_pct'], 0.05);
    }

    public function test_mulher_usa_subescapular_suprailiaca_coxa(): void
    {
        $folds = ['subescapular' => 15, 'suprailiaca' => 14, 'coxa_fold' => 25, 'tricipital' => 99, 'abdominal_fold' => 99];
        $r = BodyCompositionService::calculateGuedes(60, 30, 'F', $folds);
        $this->assertEqualsWithDelta(1.16650 - 0.07063 * log10(54), $r['density'], 0.0001);
    }

    public function test_sem_alguma_dobra_nao_calcula(): void
    {
        $this->assertNull(BodyCompositionService::calculateGuedes(80, 30, 'M', ['tricipital' => 12, 'suprailiaca' => 16]));
    }
}
