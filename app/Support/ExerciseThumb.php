<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Foto do exercício para o PDF do treino.
 * O GIF da execução (video_url) vira uma imagem parada (1º quadro), pequena, em PNG embutido no PDF.
 * Fica guardada em storage/app/pdf-thumbs para não baixar/converter de novo.
 */
class ExerciseThumb
{
    private const WIDTH = 160;

    /** @return string|null data:image/png;base64,... ou null quando não dá para gerar */
    public static function dataUri(?string $url): ?string
    {
        $url = trim((string) $url);
        if (SetPlan::isVideo($url)) {
            // vídeo do personal: usa a capa (JPG) gerada no envio
            $url = (string) SetPlan::posterUrl($url);
        }
        if ($url === '' || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        $dir = storage_path('app/pdf-thumbs');
        $cache = $dir . '/' . sha1($url) . '.png';
        if (is_file($cache)) {
            return 'data:image/png;base64,' . base64_encode((string) file_get_contents($cache));
        }

        $raw = self::fetch($url);
        if ($raw === null) {
            return null;
        }

        $img = @imagecreatefromstring($raw); // GIF animado: pega o 1º quadro
        if (! $img) {
            return null;
        }

        $w = imagesx($img);
        $h = imagesy($img);
        if ($w < 1 || $h < 1) {
            imagedestroy($img);
            return null;
        }
        $nw = min(self::WIDTH, $w);
        $nh = (int) max(1, round($h * $nw / $w));
        $out = imagecreatetruecolor($nw, $nh);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagepng($out, null, 8);
        $png = (string) ob_get_clean();
        imagedestroy($img);
        imagedestroy($out);

        if ($png === '') {
            return null;
        }
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($cache, $png);

        return 'data:image/png;base64,' . base64_encode($png);
    }

    /** Arquivo do próprio site (/media/..., /storage/...) ou endereço http(s) externo. */
    private static function fetch(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH) ?: '';
        $host = parse_url($url, PHP_URL_HOST);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        // Mesmo site: lê direto do disco (mais rápido e não depende da internet)
        if ($path !== '' && (! $host || $host === $appHost)) {
            $public = realpath(public_path());
            $file = realpath(public_path(ltrim(rawurldecode($path), '/')));
            if ($file && $public && str_starts_with($file, $public) && is_file($file) && filesize($file) < 8_000_000) {
                return (string) file_get_contents($file);
            }
            if (! $host) {
                return null;
            }
        }

        if (! preg_match('#^https?://#i', $url)) {
            return null;
        }

        try {
            $res = Http::timeout(6)->get($url);
            if ($res->successful() && strlen($res->body()) < 8_000_000) {
                return $res->body();
            }
        } catch (\Throwable $e) {
            Log::info('PDF do treino: não consegui baixar a imagem do exercício', ['url' => $url, 'erro' => $e->getMessage()]);
        }

        return null;
    }
}
