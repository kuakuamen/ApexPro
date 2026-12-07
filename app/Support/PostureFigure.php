<?php

namespace App\Support;

/**
 * Desenha o "boneco" de cada desvio postural em SVG (sem imagem externa, sem custo).
 * Corpo com sombreado (efeito 3D), linha ideal tracejada em verde e a região do desvio
 * destacada em vermelho. Quanto mais grave, mais acentuado o desenho.
 */
class PostureFigure
{
    private const AMOUNT = [0 => 0.0, 1 => 0.85, 2 => 1.15, 3 => 1.5];

    public static function svg(string $key, string $variant, int $level, string $uid): string
    {
        $a = $variant === 'normal' ? 0.0 : (self::AMOUNT[$level] ?? 1.0);
        $hl = $variant === 'normal' ? null : $key;

        return match ($key) {
            'lordosis' => self::side($uid, ['lord' => $variant === 'flat' ? -4 * $a : 7 * $a], $hl ? 'lumbar' : null),
            'scoliosis' => self::frontBack($uid, true, ['spine' => $variant === 'c' ? 'c' : 's', 'sp' => 7 * $a, 'tilt' => 3.5 * $a, 'hs' => 3 * $a], $hl ? 'spine' : null),
            'shoulders' => $variant === 'uneven'
                ? self::frontBack($uid, false, ['tilt' => 6 * $a], 'shoulders')
                : self::side($uid, ['sh' => 6 * $a, 'kyph' => 4.5 * $a], $hl ? 'shoulder' : null),
            'head_position' => $variant === 'tilt'
                ? self::frontBack($uid, false, ['head' => 11 * $a], 'head')
                : self::side($uid, ['head' => 9 * $a, 'sh' => 1.5 * $a], $hl ? 'head' : null),
            'knees' => match ($variant) {
                'hyperext' => self::side($uid, ['kb' => 6 * $a], 'knee'),
                'varus' => self::frontBack($uid, false, ['kv' => -6 * $a], 'knees'),
                default => self::frontBack($uid, false, ['kv' => 6.5 * $a], $hl ? 'knees' : null),
            },
            'feet' => self::frontBack($uid, true, ['fp' => ($variant === 'supination' ? -4 : 4) * $a], $hl ? 'feet' : null),
            default => self::side($uid, [], null),
        };
    }

    /** Vista de lado, olhando para a direita. */
    private static function side(string $uid, array $p, ?string $zone): string
    {
        $lord = $p['lord'] ?? 0;
        $sh = $p['sh'] ?? 0;
        $ky = $p['kyph'] ?? 0;
        $hf = $p['head'] ?? 0;
        $kb = $p['kb'] ?? 0;

        $back = [[47 + $sh * .5 - $ky * .3, 50], [43 - $ky + $sh * .3, 66], [45 - $ky * .3 + $lord * .3, 82], [49 + $lord, 96], [44 - $lord * .45, 113], [49, 128]];
        $front = [[66, 128], [69 + $lord * .3, 114], [70 + $lord * .7, 99], [69 + $lord * .2, 84], [72 + $sh * .6, 66], [65 + $sh, 50]];
        $torso = self::closed(array_merge($back, $front));
        $spine = self::open(array_map(fn ($pt, $i) => [$pt[0] + ($i === 4 ? 7 : 5), $pt[1] + ($i === 0 ? 3 : 0)], array_slice($back, 0, 5), array_keys(array_slice($back, 0, 5))));
        $ideal = self::open([[50, 53], [47, 66], [49, 82], [54, 96], [50, 113]]);

        $hx = 60 + $hf;
        $s = self::defs($uid);
        $s .= '<ellipse cx="60" cy="203" rx="26" ry="4" fill="#000" opacity=".08"/>';
        $s .= self::plumb(56);
        // perna de trás (mais escura) e da frente
        $s .= self::limb([[55, 120], [55 - $kb, 155], [54, 189]], 14, "url(#{$uid}d)");
        $s .= '<path d="M47 199 L72 199 Q76 193 69 190 L56 188 Q49 190 47 199Z" fill="url(#' . $uid . 'd)"/>';
        $s .= self::limb([[58, 118], [58 - $kb, 154], [57, 189]], 15, "url(#{$uid}b)");
        $s .= '<path d="M50 200 L75 200 Q79 194 72 191 L59 189 Q52 191 50 200Z" fill="url(#' . $uid . 'b)"/>';
        $s .= '<path d="' . $torso . '" fill="url(#' . $uid . 'b)"/>';
        $s .= self::limb([[57 + $sh * .5 + 2, 48], [$hx - 1, 34]], 11, "url(#{$uid}b)");
        $s .= '<ellipse cx="' . self::n($hx) . '" cy="24" rx="12.5" ry="14.5" fill="url(#' . $uid . 'h)"/>';
        $s .= '<ellipse cx="' . self::n($hx + 11.5) . '" cy="26" rx="2.4" ry="3" fill="#b4acd8"/>';
        $s .= '<ellipse cx="' . self::n($hx - 2) . '" cy="25" rx="2.6" ry="3.6" fill="#a59cd0"/>';
        if ($lord != 0 || $ky != 0) {
            $s .= '<path d="' . $ideal . '" fill="none" stroke="#10b981" stroke-width="1.6" stroke-dasharray="3 3" opacity=".9"/>';
        }
        $s .= '<path d="' . $spine . '" fill="none" stroke="' . ($zone === 'lumbar' || $zone === 'shoulder' ? '#e11d48' : '#7c6fb8') . '" stroke-width="2.6" stroke-linecap="round" stroke-dasharray="0.1 4.2"/>';
        $s .= self::limb([[57 + $sh, 56], [58 + $sh * 1.1, 92], [61 + $sh, 120]], 10, "url(#{$uid}a)");
        $s .= '<circle cx="' . self::n(61 + $sh) . '" cy="124" r="5.5" fill="url(#' . $uid . 'a)"/>';

        $s .= match ($zone) {
            'lumbar' => self::glow($uid, 50 + $lord, 99, 15),
            'shoulder' => self::glow($uid, 56 + $sh * .6, 60, 15),
            'head' => self::glow($uid, $hx, 30, 18),
            'knee' => self::glow($uid, 57 - $kb, 154, 12),
            default => '',
        };

        return self::wrap($s, 'Vista de lado');
    }

    /** Vista de frente ou de costas. */
    private static function frontBack(string $uid, bool $isBack, array $p, ?string $zone): string
    {
        $t = $p['tilt'] ?? 0;      // ombro esquerdo mais baixo
        $hs = $p['hs'] ?? 0;       // quadril deslocado
        $kv = $p['kv'] ?? 0;       // + valgo / - varo
        $fp = $p['fp'] ?? 0;       // + pronação / - supinação
        $ht = $p['head'] ?? 0;     // inclinação da cabeça (graus)
        $sp = $p['sp'] ?? 0;

        $torso = self::closed([
            [54, 45], [36, 51 + $t], [40, 66 + $t * .6], [45 + $hs * .5, 96], [40 + $hs, 115], [60 + $hs, 121],
            [80 + $hs, 115], [75 + $hs * .5, 96], [80, 66 - $t * .6], [84, 51 - $t], [66, 45],
        ]);

        $s = self::defs($uid);
        $s .= '<ellipse cx="60" cy="203" rx="30" ry="4" fill="#000" opacity=".08"/>';
        $s .= self::plumb(60);
        // pernas
        foreach ([[48.5, 1], [71.5, -1]] as [$x, $dir]) {
            $knee = $x + $dir * $kv;
            $heel = $x - $dir * $fp;
            $s .= self::limb([[$x + $hs, 117], [$knee, 154], [$x, 189]], 13.5, "url(#{$uid}b)");
            $s .= $isBack
                ? '<ellipse cx="' . self::n($heel) . '" cy="197" rx="7" ry="5.5" fill="url(#' . $uid . 'd)"/>'
                : '<ellipse cx="' . self::n($x - $dir * 1.5) . '" cy="198" rx="8.5" ry="5" fill="url(#' . $uid . 'd)"/>';
            if ($isBack && $fp != 0) {
                $s .= '<path d="M' . self::n($x) . ' 176 L' . self::n($heel) . ' 197" stroke="#e11d48" stroke-width="2.2" stroke-linecap="round"/>';
            }
        }
        $s .= '<path d="' . $torso . '" fill="url(#' . $uid . 'b)"/>';
        // braços
        $s .= self::limb([[37, 54 + $t], [31, 92 + $t], [29, 123 + $t]], 10, "url(#{$uid}a)");
        $s .= self::limb([[83, 54 - $t], [89, 92 - $t], [91, 123 - $t]], 10, "url(#{$uid}a)");
        $s .= '<circle cx="29" cy="' . self::n(127 + $t) . '" r="5.5" fill="url(#' . $uid . 'a)"/><circle cx="91" cy="' . self::n(127 - $t) . '" r="5.5" fill="url(#' . $uid . 'a)"/>';
        // pescoço e cabeça
        $s .= '<g transform="rotate(' . self::n($ht) . ' 60 44)">';
        $s .= self::limb([[60, 46], [60, 34]], 12, "url(#{$uid}b)");
        $s .= '<ellipse cx="60" cy="22" rx="12.5" ry="14.5" fill="url(#' . $uid . 'h)"/>';
        $s .= $isBack ? '' : '<path d="M55 30 Q60 33 65 30" stroke="#a59cd0" stroke-width="1.6" fill="none" stroke-linecap="round"/>';
        $s .= '</g>';

        if ($isBack) {
            $pts = ($p['spine'] ?? 's') === 'c'
                ? [[60, 47], [60 + $sp * .7, 66], [60 + $sp, 86], [60 + $sp * .5, 104], [60 + $hs, 116]]
                : [[60, 47], [60 + $sp, 66], [60, 84], [60 - $sp * .85, 100], [60 + $hs, 116]];
            $s .= '<path d="' . self::open($pts) . '" fill="none" stroke="' . ($zone === 'spine' ? '#e11d48' : '#7c6fb8') . '" stroke-width="2.6" stroke-linecap="round" stroke-dasharray="0.1 4.2"/>';
        }
        if ($zone === 'shoulders') {
            $s .= '<path d="M30 ' . self::n(51 + $t) . ' L90 ' . self::n(51 - $t) . '" stroke="#e11d48" stroke-width="1.8" stroke-linecap="round"/>';
            $s .= '<path d="M28 51 L92 51" stroke="#10b981" stroke-width="1.5" stroke-dasharray="3 3"/>';
        }
        if ($zone === 'knees') {
            $s .= '<path d="M48.5 117 L48.5 189 M71.5 117 L71.5 189" stroke="#10b981" stroke-width="1.4" stroke-dasharray="3 3"/>';
        }

        $s .= match ($zone) {
            'spine' => self::glow($uid, 60 + $sp * .4, 80, 15),
            'shoulders' => self::glow($uid, 36, 52 + $t, 11) . self::glow($uid, 84, 52 - $t, 11),
            'knees' => self::glow($uid, 48.5 + $kv, 154, 11) . self::glow($uid, 71.5 - $kv, 154, 11),
            'feet' => self::glow($uid, 48.5 - $fp, 194, 10) . self::glow($uid, 71.5 + $fp, 194, 10),
            'head' => self::glow($uid, 60, 26, 18),
            default => '',
        };

        return self::wrap($s, $isBack ? 'Vista de costas' : 'Vista de frente');
    }

    private static function defs(string $uid): string
    {
        return '<defs>'
            . '<linearGradient id="' . $uid . 'b" gradientUnits="userSpaceOnUse" x1="28" y1="0" x2="92" y2="0"><stop offset="0" stop-color="#f5f3ff"/><stop offset=".45" stop-color="#d9d4f1"/><stop offset="1" stop-color="#9d94cc"/></linearGradient>'
            . '<linearGradient id="' . $uid . 'd" gradientUnits="userSpaceOnUse" x1="28" y1="0" x2="92" y2="0"><stop offset="0" stop-color="#cfc8ec"/><stop offset="1" stop-color="#8f86c2"/></linearGradient>'
            . '<linearGradient id="' . $uid . 'a" gradientUnits="userSpaceOnUse" x1="20" y1="0" x2="100" y2="0"><stop offset="0" stop-color="#ebe8fa"/><stop offset=".5" stop-color="#cdc6ea"/><stop offset="1" stop-color="#a69ed2"/></linearGradient>'
            . '<radialGradient id="' . $uid . 'h" cx=".38" cy=".32" r=".75"><stop offset="0" stop-color="#ffffff"/><stop offset=".55" stop-color="#ddd8f3"/><stop offset="1" stop-color="#a39ad0"/></radialGradient>'
            . '<radialGradient id="' . $uid . 'g"><stop offset="0" stop-color="#f43f5e" stop-opacity=".55"/><stop offset=".6" stop-color="#f43f5e" stop-opacity=".2"/><stop offset="1" stop-color="#f43f5e" stop-opacity="0"/></radialGradient>'
            . '</defs>';
    }

    private static function plumb(float $x): string
    {
        return '<path d="M' . self::n($x) . ' 2 L' . self::n($x) . ' 206" stroke="#10b981" stroke-width="1.2" stroke-dasharray="4 4" opacity=".75"/>';
    }

    private static function glow(string $uid, float $x, float $y, float $r): string
    {
        return '<circle cx="' . self::n($x) . '" cy="' . self::n($y) . '" r="' . self::n($r) . '" fill="url(#' . $uid . 'g)"/>'
            . '<circle cx="' . self::n($x) . '" cy="' . self::n($y) . '" r="' . self::n($r * .72) . '" fill="none" stroke="#f43f5e" stroke-width="1.3" stroke-dasharray="2 2.5"/>';
    }

    private static function limb(array $pts, float $w, string $paint): string
    {
        return '<path d="' . self::open($pts) . '" fill="none" stroke="' . $paint . '" stroke-width="' . self::n($w) . '" stroke-linecap="round" stroke-linejoin="round"/>';
    }

    private static function wrap(string $inner, string $label): string
    {
        return '<svg viewBox="0 0 120 210" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="' . $label . '">' . $inner . '</svg>';
    }

    /** Curva suave passando pelos pontos (Catmull-Rom → Bézier). */
    private static function open(array $p): string
    {
        $n = count($p);
        if ($n < 3) {
            return 'M' . self::pt($p[0]) . ' L' . self::pt($p[$n - 1]);
        }
        $d = 'M' . self::pt($p[0]);
        for ($i = 0; $i < $n - 1; $i++) {
            $p0 = $p[max(0, $i - 1)];
            $p1 = $p[$i];
            $p2 = $p[$i + 1];
            $p3 = $p[min($n - 1, $i + 2)];
            $d .= ' C' . self::pt([$p1[0] + ($p2[0] - $p0[0]) / 6, $p1[1] + ($p2[1] - $p0[1]) / 6])
                . ' ' . self::pt([$p2[0] - ($p3[0] - $p1[0]) / 6, $p2[1] - ($p3[1] - $p1[1]) / 6])
                . ' ' . self::pt($p2);
        }

        return $d;
    }

    private static function closed(array $p): string
    {
        $n = count($p);
        $d = 'M' . self::pt($p[0]);
        for ($i = 0; $i < $n; $i++) {
            $p0 = $p[($i - 1 + $n) % $n];
            $p1 = $p[$i];
            $p2 = $p[($i + 1) % $n];
            $p3 = $p[($i + 2) % $n];
            $d .= ' C' . self::pt([$p1[0] + ($p2[0] - $p0[0]) / 6, $p1[1] + ($p2[1] - $p0[1]) / 6])
                . ' ' . self::pt([$p2[0] - ($p3[0] - $p1[0]) / 6, $p2[1] - ($p3[1] - $p1[1]) / 6])
                . ' ' . self::pt($p2);
        }

        return $d . 'Z';
    }

    private static function pt(array $p): string
    {
        return self::n($p[0]) . ' ' . self::n($p[1]);
    }

    private static function n(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
    }
}
