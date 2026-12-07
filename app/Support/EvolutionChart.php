<?php

namespace App\Support;

/**
 * Gráficos em SVG desenhados no servidor, para o PDF da evolução (o PDF não roda JavaScript).
 * Devolve uma data-URI pronta para <img src="...">.
 */
class EvolutionChart
{
    /**
     * @param  array  $labels  datas (eixo X)
     * @param  array  $sets  [['label' => 'Peso', 'color' => '#6366f1', 'values' => [..], 'fill' => true], ...]
     */
    public static function line(array $labels, array $sets, int $w = 520, int $h = 210, string $unit = ''): string
    {
        $padL = 40; $padR = 16; $padT = 16; $padB = 30;
        $cw = $w - $padL - $padR;
        $ch = $h - $padT - $padB;
        $n = count($labels);

        $all = [];
        foreach ($sets as $s) {
            foreach ($s['values'] as $v) {
                if ($v !== null) {
                    $all[] = (float) $v;
                }
            }
        }
        if (! $all || $n === 0) {
            return self::uri('<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '"></svg>');
        }
        [$min, $max, $step] = self::scale(min($all), max($all));

        $x = fn ($i) => $padL + ($n === 1 ? $cw / 2 : $cw * $i / ($n - 1));
        $y = fn ($v) => $padT + $ch - ($v - $min) / max($max - $min, 0.0001) * $ch;

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">';
        $svg .= '<rect x="0" y="0" width="' . $w . '" height="' . $h . '" fill="#ffffff"/>';

        // grade + eixo Y
        for ($v = $min; $v <= $max + $step / 2; $v += $step) {
            $yy = round($y($v), 1);
            $svg .= '<line x1="' . $padL . '" y1="' . $yy . '" x2="' . ($w - $padR) . '" y2="' . $yy . '" stroke="#eceef5" stroke-width="1"/>';
            $svg .= '<text x="' . ($padL - 6) . '" y="' . ($yy + 3) . '" font-size="9" fill="#8b8ba0" text-anchor="end" font-family="DejaVu Sans">' . self::fmt($v, $step) . '</text>';
        }

        // eixo X: até 6 rótulos
        $every = max(1, (int) ceil($n / 6));
        foreach ($labels as $i => $lab) {
            if ($i % $every !== 0 && $i !== $n - 1) {
                continue;
            }
            $anchor = $n === 1 ? 'middle' : ($i === 0 ? 'start' : ($i === $n - 1 ? 'end' : 'middle'));
            $svg .= '<text x="' . round($x($i), 1) . '" y="' . ($h - 10) . '" font-size="9" fill="#8b8ba0" text-anchor="' . $anchor . '" font-family="DejaVu Sans">' . e($lab) . '</text>';
        }

        foreach ($sets as $s) {
            $pts = [];
            foreach ($s['values'] as $i => $v) {
                if ($v !== null) {
                    $pts[] = [round($x($i), 1), round($y((float) $v), 1), (float) $v];
                }
            }
            if (! $pts) {
                continue;
            }
            $color = $s['color'];
            if (! empty($s['fill']) && count($pts) > 1) {
                $base = $padT + $ch;
                $d = 'M' . $pts[0][0] . ' ' . $base;
                foreach ($pts as $p) {
                    $d .= ' L' . $p[0] . ' ' . $p[1];
                }
                $d .= ' L' . end($pts)[0] . ' ' . $base . ' Z';
                $svg .= '<path d="' . $d . '" fill="' . $color . '" fill-opacity="0.10" stroke="none"/>';
            }
            if (count($pts) > 1) {
                $svg .= '<polyline points="' . implode(' ', array_map(fn ($p) => $p[0] . ',' . $p[1], $pts)) . '" fill="none" stroke="' . $color . '" stroke-width="2.4" stroke-linejoin="round" stroke-linecap="round"/>';
            }
            foreach ($pts as $k => $p) {
                $svg .= '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="3.6" fill="#ffffff" stroke="' . $color . '" stroke-width="2"/>';
                if ($k === 0 || $k === count($pts) - 1) {
                    $svg .= '<text x="' . $p[0] . '" y="' . ($p[1] - 8) . '" font-size="9" font-weight="bold" fill="' . $color . '" text-anchor="' . ($k === 0 && count($pts) > 1 ? 'start' : (count($pts) > 1 ? 'end' : 'middle')) . '" font-family="DejaVu Sans">' . number_format($p[2], 1, ',', '.') . $unit . '</text>';
                }
            }
        }

        return self::uri($svg . '</svg>');
    }

    /** Escala "redonda" para o eixo Y, com folga em cima e embaixo. */
    private static function scale(float $lo, float $hi): array
    {
        if ($hi - $lo < 0.001) {
            $lo -= 1;
            $hi += 1;
        }
        $pad = ($hi - $lo) * 0.15;
        $lo -= $pad;
        $hi += $pad;
        $raw = ($hi - $lo) / 4;
        $mag = 10 ** floor(log10($raw));
        $step = $mag;
        foreach ([1, 2, 2.5, 5, 10] as $m) {
            if ($m * $mag >= $raw) {
                $step = $m * $mag;
                break;
            }
        }
        $min = floor($lo / $step) * $step;
        $max = ceil($hi / $step) * $step;

        return [$min, $max, $step];
    }

    private static function fmt(float $v, float $step): string
    {
        return number_format($v, fmod($step, 1.0) != 0.0 ? 1 : 0, ',', '.');
    }

    private static function uri(string $svg): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
