<?php

namespace App\Support;

/**
 * Mapa de medidas: boneco de frente (SVG desenhado pelo sistema) com os pontos de circunferência numerados.
 * Visto de frente: o lado direito do aluno fica à esquerda da imagem.
 */
class BodyMap
{
    /**
     * Pontos do mapa, na ordem da numeração.
     * [chave, rótulo, grupo, [campo direito, campo esquerdo] ou [campo único], dica]
     */
    public const POINTS = [
        ['ombro', 'Ombros', 'tronco', ['ombro'], 'na linha dos ombros'],
        ['torax', 'Tórax (peitoral)', 'tronco', ['torax'], 'na linha do peito'],
        ['waist', 'Cintura', 'tronco', ['waist'], 'parte mais fina'],
        ['abdomen', 'Abdômen', 'tronco', ['abdomen'], 'na linha do umbigo'],
        ['abdomen_inferior', 'Abdômen inferior', 'tronco', ['abdomen_inferior'], 'abaixo do umbigo'],
        ['hips', 'Quadril', 'tronco', ['hips'], 'parte mais larga'],
        ['arm', 'Braço relaxado', 'bracos', ['right_arm', 'left_arm'], 'meio do braço'],
        ['arm_c', 'Braço contraído', 'bracos', ['right_arm_contracted', 'left_arm_contracted'], 'bíceps contraído'],
        ['forearm', 'Antebraço', 'bracos', ['right_forearm', 'left_forearm'], 'parte mais larga'],
        ['thigh_p', 'Coxa proximal', 'pernas', ['right_thigh_proximal', 'left_thigh_proximal'], 'perto do quadril'],
        ['thigh', 'Coxa', 'pernas', ['right_thigh', 'left_thigh'], 'medida única'],
        ['thigh_m', 'Coxa medial', 'pernas', ['right_thigh_medial', 'left_thigh_medial'], 'meio da coxa'],
        ['thigh_d', 'Coxa distal', 'pernas', ['right_thigh_distal', 'left_thigh_distal'], 'perto do joelho'],
        ['calf', 'Panturrilha', 'pernas', ['right_calf', 'left_calf'], 'parte mais larga'],
    ];

    public const GROUP_TITLES = ['tronco' => 'Tronco', 'bracos' => 'Braços', 'pernas' => 'Pernas'];

    /**
     * Onde cada ponto aparece no desenho: [y, x1, x2] para o tronco;
     * para braços e pernas, [y, [x1, x2] do lado direito do aluno, [x1, x2] do lado esquerdo].
     */
    private const POS = [
        'ombro' => [84, 66, 174],
        'torax' => [114, 83, 157],
        'waist' => [152, 90, 150],
        'abdomen' => [170, 88, 152],
        'abdomen_inferior' => [186, 85, 155],
        'hips' => [206, 78, 162],
        'arm' => [124, [52, 79], [161, 188]],
        'arm_c' => [140, [51, 76], [164, 189]],
        'forearm' => [190, [48, 68], [172, 192]],
        'thigh_p' => [224, [80, 118], [122, 160]],
        'thigh' => [243, [81, 116], [124, 159]],
        'thigh_m' => [262, [83, 115], [125, 157]],
        'thigh_d' => [292, [87, 112], [128, 153]],
        'calf' => [342, [86, 109], [131, 154]],
    ];

    /** Pontos que sempre aparecem (campos principais da avaliação física), mesmo sem medida. */
    public const CORE = ['ombro', 'torax', 'waist', 'abdomen', 'hips', 'arm', 'thigh_p', 'thigh_m', 'thigh_d', 'calf'];

    /** Pontos do mapa, já numerados: os principais sempre; os outros só se tiverem alguma medida. */
    public static function points(array $series): array
    {
        $out = [];
        $n = 0;
        foreach (self::POINTS as [$key, $label, $group, $fields, $hint]) {
            $has = false;
            foreach ($fields as $f) {
                if (! empty($series[$f]) && count(array_filter($series[$f], fn ($v) => $v !== null)) > 0) {
                    $has = true;
                }
            }
            if ($has || in_array($key, self::CORE, true)) {
                $out[] = ['n' => ++$n, 'key' => $key, 'label' => $label, 'group' => $group, 'fields' => $fields, 'hint' => $hint, 'pair' => count($fields) === 2, 'measured' => $has];
            }
        }

        return $out;
    }

    /** SVG do boneco com os pontos. $uri = true devolve data-URI (para o PDF). */
    public static function svg(array $points, bool $uri = false): string
    {
        $s = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 430" width="240" height="430" class="ev-map-svg">';
        if (! $uri) {
            $s .= '<defs><linearGradient id="bmG" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ede9fe"/><stop offset="1" stop-color="#dff6fd"/></linearGradient></defs>';
            $fill = 'url(#bmG)';
        } else {
            $fill = '#ece8fd';
        }

        // corpo
        $s .= self::silhouette($fill);

        // pontos
        foreach ($points as $p) {
            $pos = self::POS[$p['key']];
            $y = $pos[0];
            $segs = is_array($pos[1]) ? [$pos[1], $pos[2]] : [[$pos[1], $pos[2]]];
            $s .= '<g class="bm-pt" data-n="' . $p['n'] . '"' . (($p['measured'] ?? true) ? '' : ' opacity="0.35"') . '>';
            foreach ($segs as [$x1, $x2]) {
                $s .= '<line x1="' . $x1 . '" y1="' . $y . '" x2="' . $x2 . '" y2="' . $y . '" stroke="#8b5cf6" stroke-width="1.6" stroke-dasharray="3 2.5" stroke-opacity=".7"/>';
            }
            foreach ($segs as [$x1, $x2]) {
                $cx = count($segs) === 1 ? 120 : ($x1 + $x2) / 2;
                if (count($segs) === 2) {
                    // braços: número por fora; pernas: no meio da perna
                    $cx = $p['group'] === 'bracos' ? ($x1 < 120 ? $x1 - 11 : $x2 + 11) : $cx;
                }
                $s .= '<circle class="bm-dot" cx="' . $cx . '" cy="' . $y . '" r="7" fill="#ffffff" stroke="#8b5cf6" stroke-width="1.5"/>';
                $s .= '<text class="bm-num" x="' . $cx . '" y="' . ($y + 3.2) . '" font-size="9" font-weight="bold" fill="#6d28d9" text-anchor="middle" font-family="Roboto, DejaVu Sans, sans-serif">' . $p['n'] . '</text>';
            }
            $s .= '</g>';
        }

        $s .= '<text x="62" y="424" font-size="10" fill="#9a9ab0" text-anchor="middle" font-family="Roboto, DejaVu Sans, sans-serif">direito</text>';
        $s .= '<text x="178" y="424" font-size="10" fill="#9a9ab0" text-anchor="middle" font-family="Roboto, DejaVu Sans, sans-serif">esquerdo</text>';
        $s .= '</svg>';

        return $uri ? 'data:image/svg+xml;base64,' . base64_encode($s) : $s;
    }

    /**
     * Só o desenho do corpo (cabeça, tronco, pernas e braços), no quadro 240×430.
     * $back = true desenha de costas: coluna e escápulas no lugar do umbigo.
     */
    public static function silhouette(string $fill, bool $back = false): string
    {
        $s = '<circle cx="120" cy="36" r="21" fill="' . $fill . '" stroke="#c4b5fd" stroke-width="1.5"/>';
        $s .= '<path d="' . self::bodyPath() . '" fill="' . $fill . '" stroke="#c4b5fd" stroke-width="1.5" stroke-linejoin="round"/>';
        foreach ([false, true] as $mirror) {
            $s .= '<path d="' . self::armPath($mirror) . '" fill="' . $fill . '" stroke="#c4b5fd" stroke-width="1.5" stroke-linejoin="round"/>';
        }
        if ($back) {
            $s .= '<path d="M120 66 V200" fill="none" stroke="#d8cffd" stroke-width="1.2"/>';
            $s .= '<path d="M96 92 q6 22 18 24 M144 92 q-6 22 -18 24" fill="none" stroke="#d8cffd" stroke-width="1.2"/>';
            $s .= '<path d="M92 214 q14 10 28 0 q14 10 28 0" fill="none" stroke="#d8cffd" stroke-width="1.2"/>';
        } else {
            $s .= '<circle cx="120" cy="172" r="1.8" fill="#c4b5fd"/>';
            $s .= '<path d="M92 304 q8 6 16 0 M132 304 q8 6 16 0" fill="none" stroke="#d8cffd" stroke-width="1.2"/>';
        }

        return $s;
    }

    /** Tronco + pernas: metade esquerda da imagem espelhada. */
    private static function bodyPath(): string
    {
        $half = [
            [120, 58], [106, 60], [105, 70], [94, 76], [78, 79], [68, 86], [70, 100], [82, 112], [86, 130],
            [89, 150], [86, 172], [80, 192], [77, 210], [79, 240], [83, 270], [88, 300], [86, 322],
            [86, 345], [91, 372], [94, 396], [84, 408], [86, 413], [106, 413], [107, 398], [110, 372],
            [112, 345], [111, 322], [113, 300], [116, 262], [118, 236], [120, 226],
        ];
        $right = array_map(fn ($p) => [240 - $p[0], $p[1]], array_reverse(array_slice($half, 0, -1)));

        return self::smooth(array_merge($half, array_slice($right, 0, -1))) . ' Z';
    }

    private static function armPath(bool $mirror): string
    {
        $pts = [[72, 82], [60, 94], [55, 120], [52, 150], [50, 170], [47, 200], [48, 228], [44, 244], [50, 254], [60, 250], [62, 230], [67, 200], [72, 170], [78, 140], [82, 112], [80, 94]];
        if ($mirror) {
            $pts = array_map(fn ($p) => [240 - $p[0], $p[1]], $pts);
        }

        return self::smooth($pts) . ' Z';
    }

    /** Curva suave passando pelos pontos (Catmull-Rom → Bézier), fechada. */
    private static function smooth(array $p): string
    {
        $n = count($p);
        $d = 'M' . $p[0][0] . ' ' . $p[0][1];
        for ($i = 0; $i < $n; $i++) {
            $p0 = $p[($i - 1 + $n) % $n];
            $p1 = $p[$i];
            $p2 = $p[($i + 1) % $n];
            $p3 = $p[($i + 2) % $n];
            $c1 = [round($p1[0] + ($p2[0] - $p0[0]) / 6, 1), round($p1[1] + ($p2[1] - $p0[1]) / 6, 1)];
            $c2 = [round($p2[0] - ($p3[0] - $p1[0]) / 6, 1), round($p2[1] - ($p3[1] - $p1[1]) / 6, 1)];
            $d .= ' C' . $c1[0] . ' ' . $c1[1] . ' ' . $c2[0] . ' ' . $c2[1] . ' ' . $p2[0] . ' ' . $p2[1];
        }

        return $d;
    }
}
