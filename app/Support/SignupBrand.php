<?php

namespace App\Support;

use App\Models\User;

/** Cores da página do link de cadastro: a cor escolhida pelo personal, a do texto por cima dela e um tom claro. */
class SignupBrand
{
    public const DEFAULT = '#7c3aed';

    /** Sugestões na janela do link (o personal também pode escolher qualquer cor). */
    public const PRESETS = ['#7c3aed', '#2563eb', '#0891b2', '#059669', '#16a34a', '#ca8a04', '#ea580c', '#dc2626', '#db2777', '#111827'];

    public static function color(?User $personal): string
    {
        $c = (string) ($personal?->signup_color ?: ($personal?->post_style['accent'] ?? ''));

        return preg_match('/^#[0-9a-fA-F]{6}$/', $c) ? strtolower($c) : self::DEFAULT;
    }

    /** ['color' => cor, 'ink' => texto sobre a cor, 'soft' => fundo clarinho, 'deep' => cor mais escura para textos] */
    public static function for(?User $personal): array
    {
        $c = self::color($personal);
        [$r, $g, $b] = self::rgb($c);
        $lum = (0.2126 * self::lin($r) + 0.7152 * self::lin($g) + 0.0722 * self::lin($b));
        $mix = fn (array $to, float $t) => sprintf('#%02x%02x%02x', ...array_map(fn ($v, $w) => (int) round($v + ($w - $v) * $t), [$r, $g, $b], $to));

        return [
            'color' => $c,
            // Texto preto ou branco: o que tiver mais contraste com a cor
            'ink' => ($lum + 0.05) / 0.05 > 1.05 / ($lum + 0.05) ? '#0b0b12' : '#ffffff',
            'soft' => $mix([255, 255, 255], 0.92),
            // Cores muito claras (amarelo, branco) ficam ilegíveis como texto: escurece
            'deep' => $lum > 0.35 ? $mix([0, 0, 0], 0.45) : $c,
        ];
    }

    private static function rgb(string $hex): array
    {
        return array_map('hexdec', str_split(ltrim($hex, '#'), 2));
    }

    private static function lin(int $v): float
    {
        $s = $v / 255;

        return $s <= 0.04045 ? $s / 12.92 : (($s + 0.055) / 1.055) ** 2.4;
    }
}
