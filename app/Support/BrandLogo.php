<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Logotipo do personal para os PDFs (treino, avaliação, evolução, dieta).
 * Reduz a imagem e devolve como data URI PNG (mantém o fundo transparente), porque o dompdf não lê URLs do próprio site.
 */
class BrandLogo
{
    /** Para o topo do PDF: ['src' => data URI, 'w' => largura, 'h' => altura] já no tamanho de exibição. */
    public static function forPdf(?User $owner, int $boxW = 150, int $boxH = 40): ?array
    {
        $src = self::dataUri($owner);
        if (! $src) {
            return null;
        }
        $size = @getimagesizefromstring(base64_decode(substr($src, strpos($src, ',') + 1)));
        [$w, $h] = $size ? [$size[0], $size[1]] : [$boxW, $boxH];
        $scale = min($boxW / $w, $boxH / $h);

        return ['src' => $src, 'w' => (int) round($w * $scale), 'h' => (int) round($h * $scale)];
    }

    public static function dataUri(?User $owner, int $maxW = 480, int $maxH = 160): ?string
    {
        $path = $owner?->brand_logo_path;
        if (! $path) {
            return null;
        }
        try {
            $disk = Storage::disk('public');
            if (! $disk->exists($path)) {
                return null;
            }
            $raw = $disk->get($path);
        } catch (\Throwable) {
            return null;
        }
        if (! function_exists('imagecreatefromstring')) {
            $mime = str_ends_with(strtolower($path), '.png') ? 'image/png' : 'image/jpeg';

            return 'data:' . $mime . ';base64,' . base64_encode($raw);
        }
        $img = @imagecreatefromstring($raw);
        if (! $img) {
            return null;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, $maxW / $w, $maxH / $h);
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $out = imagecreatetruecolor($nw, $nh);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 255, 255, 255, 127));
        imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start();
        imagepng($out, null, 6);
        $png = (string) ob_get_clean();
        imagedestroy($img);
        imagedestroy($out);

        return $png === '' ? null : 'data:image/png;base64,' . base64_encode($png);
    }
}
