<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Contas de dieta: kcal e macros (proteína, carboidrato, gordura).
 * 1 g de proteína = 4 kcal, 1 g de carboidrato = 4 kcal, 1 g de gordura = 9 kcal.
 */
class Nutrition
{
    /** "150 kcal" -> 150; "1.200" -> 1200; "12,5" -> 12.5; vazio -> 0 */
    public static function number($value): float
    {
        if ($value === null || ! preg_match('/\d[\d.,]*/', (string) $value, $m)) {
            return 0.0;
        }
        $n = rtrim($m[0], '.,');
        $n = preg_match('/^\d{1,3}(\.\d{3})+$/', $n) ? str_replace('.', '', $n) : str_replace(',', '.', $n);

        return max(0.0, (float) $n);
    }

    /** Número ou null (para macros, onde vazio é diferente de zero). */
    public static function nullableNumber($value): ?float
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        return round(min(5000, self::number($value)), 1);
    }

    public static function kcalFromMacros(?float $p, ?float $c, ?float $f): float
    {
        return 4 * (float) $p + 4 * (float) $c + 9 * (float) $f;
    }

    /**
     * Limpa os números de um alimento vindo do formulário, da IA ou do WhatsApp.
     * Se tem macros e não tem kcal, as kcal saem das macros.
     */
    public static function cleanFood(array $food): array
    {
        $p = self::nullableNumber($food['protein'] ?? null);
        $c = self::nullableNumber($food['carbs'] ?? null);
        $f = self::nullableNumber($food['fat'] ?? null);
        $kcal = self::number($food['calories'] ?? null);
        $hasMacros = $p !== null || $c !== null || $f !== null;

        if ($kcal <= 0 && $hasMacros) {
            $kcal = self::kcalFromMacros($p, $c, $f);
        }

        return [
            'calories' => $kcal > 0 ? (string) (int) round($kcal) : null,
            'protein' => $p,
            'carbs' => $c,
            'fat' => $f,
        ];
    }

    /** Soma kcal e macros de uma lista de alimentos (models ou arrays). */
    public static function sumFoods(iterable $foods): array
    {
        $t = ['kcal' => 0.0, 'protein' => 0.0, 'carbs' => 0.0, 'fat' => 0.0, 'has_macros' => false];
        foreach ($foods as $food) {
            $get = fn ($k) => is_array($food) ? ($food[$k] ?? null) : $food->{$k};
            $t['kcal'] += self::number($get('calories'));
            foreach (['protein', 'carbs', 'fat'] as $k) {
                $v = $get($k);
                if ($v !== null && $v !== '') {
                    $t[$k] += (float) $v;
                    $t['has_macros'] = true;
                }
            }
        }

        return $t;
    }

    /** Soma de várias refeições (cada uma com ->foods). */
    public static function sumMeals(Collection $meals): array
    {
        return self::sumFoods($meals->flatMap(fn ($m) => $m->foods));
    }

    /** % das kcal que vem de cada macro: ['protein' => 30, 'carbs' => 45, 'fat' => 25] */
    public static function split(array $t): array
    {
        $kp = 4 * $t['protein'];
        $kc = 4 * $t['carbs'];
        $kf = 9 * $t['fat'];
        $sum = $kp + $kc + $kf;
        if ($sum <= 0) {
            return ['protein' => 0, 'carbs' => 0, 'fat' => 0];
        }

        return [
            'protein' => (int) round($kp / $sum * 100),
            'carbs' => (int) round($kc / $sum * 100),
            'fat' => (int) round($kf / $sum * 100),
        ];
    }

    public static function g($value): string
    {
        $v = (float) $value;

        return ($v == (int) $v ? number_format($v, 0, ',', '.') : number_format($v, 1, ',', '.')) . 'g';
    }
}
