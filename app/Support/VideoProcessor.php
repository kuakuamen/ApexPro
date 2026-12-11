<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

/**
 * Prepara o vídeo enviado pelo personal para abrir em qualquer celular:
 * converte para MP4 (H.264 + AAC, até 720p, "faststart"), corta em 30 segundos e tira a capa (1º quadro).
 * Usa o ffmpeg do servidor. Sem ffmpeg (ex.: computador de testes), guarda o arquivo como veio,
 * aceitando só MP4/WebM, que já abrem no navegador.
 */
class VideoProcessor
{
    public const MAX_SECONDS = 30;

    /** @return array{path:string, poster_path:?string, duration:?int, size:int} */
    public static function store(UploadedFile $file, string $dir, ?float $clientSeconds = null): array
    {
        $disk = Storage::disk('public');
        $disk->makeDirectory($dir);
        $base = $dir . '/' . Str::random(24);
        $ffmpeg = self::bin('ffmpeg');

        if ($ffmpeg === null) {
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
            if (! in_array($ext, ['mp4', 'webm'], true)) {
                throw ValidationException::withMessages(['video' => 'Envie o vídeo em MP4.']);
            }
            self::checkSeconds($clientSeconds);
            $path = $base . '.' . $ext;
            $disk->putFileAs($dir, $file, basename($path));

            return ['path' => $path, 'poster_path' => null, 'duration' => $clientSeconds ? (int) round($clientSeconds) : null, 'size' => (int) $file->getSize()];
        }

        $seconds = self::probeSeconds($file->getRealPath()) ?? $clientSeconds;
        self::checkSeconds($seconds);

        @set_time_limit(280);
        $out = $disk->path($base . '.mp4');
        $poster = $disk->path($base . '.jpg');

        $convert = new Process([
            $ffmpeg, '-y', '-v', 'error', '-i', $file->getRealPath(),
            '-t', (string) self::MAX_SECONDS,
            '-vf', "scale='min(720,iw)':-2",
            '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '26', '-pix_fmt', 'yuv420p',
            '-c:a', 'aac', '-b:a', '96k', '-movflags', '+faststart', $out,
        ]);
        $convert->setTimeout(270)->run();
        if (! $convert->isSuccessful() || ! is_file($out) || filesize($out) === 0) {
            @unlink($out);
            report(new \RuntimeException('Falha ao converter vídeo: ' . Str::limit($convert->getErrorOutput(), 500)));
            throw ValidationException::withMessages(['video' => 'Não consegui abrir esse vídeo. Tente gravar de novo ou enviar outro arquivo.']);
        }

        $thumb = new Process([$ffmpeg, '-y', '-v', 'error', '-ss', '0.5', '-i', $out, '-frames:v', '1', '-vf', 'scale=480:-2', '-q:v', '4', $poster]);
        $thumb->setTimeout(60)->run();

        return [
            'path' => $base . '.mp4',
            'poster_path' => is_file($poster) ? $base . '.jpg' : null,
            'duration' => $seconds ? (int) min(self::MAX_SECONDS, round($seconds)) : null,
            'size' => (int) filesize($out),
        ];
    }

    private static function checkSeconds(?float $seconds): void
    {
        // 1 segundo de folga: o celular às vezes marca 30,4 s num vídeo de 30.
        if ($seconds !== null && $seconds > self::MAX_SECONDS + 1) {
            throw ValidationException::withMessages(['video' => 'O vídeo tem ' . (int) round($seconds) . ' segundos. O limite é ' . self::MAX_SECONDS . ' segundos: corte o vídeo no celular e envie de novo.']);
        }
    }

    private static function probeSeconds(string $file): ?float
    {
        $ffprobe = self::bin('ffprobe');
        if ($ffprobe === null) {
            return null;
        }
        $p = new Process([$ffprobe, '-v', 'error', '-show_entries', 'format=duration', '-of', 'default=nw=1:nk=1', $file]);
        $p->setTimeout(30)->run();
        $v = trim($p->getOutput());

        return is_numeric($v) ? (float) $v : null;
    }

    public static function bin(string $name): ?string
    {
        $configured = config('services.ffmpeg.' . $name);
        if ($configured !== null) {
            return $configured !== '' && is_file($configured) ? $configured : null;
        }
        foreach (['/usr/bin/' . $name, '/usr/local/bin/' . $name] as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}
