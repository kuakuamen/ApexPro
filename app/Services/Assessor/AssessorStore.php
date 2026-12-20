<?php

namespace App\Services\Assessor;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Conversa do assessor no painel (aba "Meu assessor"), uma por personal.
 * Guarda: o histórico que vai para a IA (contents), o que aparece na tela (transcript),
 * as ações esperando o "Confirmar" (pending) e as fotos anexadas (attachments).
 */
class AssessorStore
{
    private const TTL_DAYS = 7;
    private const MAX_CONTENTS = 40;
    private const MAX_TRANSCRIPT = 80;
    public const PENDING_TTL_MIN = 30;

    public function __construct(private User $personal)
    {
    }

    private function key(): string
    {
        return 'assessor-web:' . $this->personal->id;
    }

    public function load(): array
    {
        $data = Cache::get($this->key());

        return is_array($data) ? $data + $this->blank() : $this->blank();
    }

    public function save(array $data): void
    {
        $data['contents'] = $this->trimContents($data['contents'] ?? []);
        $data['transcript'] = array_slice($data['transcript'] ?? [], -self::MAX_TRANSCRIPT);
        Cache::put($this->key(), $data, now()->addDays(self::TTL_DAYS));
    }

    public function reset(): void
    {
        Cache::forget($this->key());
        Storage::disk('local')->deleteDirectory($this->dir() . '/anexos');
    }

    private function blank(): array
    {
        return ['contents' => [], 'transcript' => [], 'pending' => [], 'attachments' => []];
    }

    /** Corta o começo do histórico sem separar uma chamada da IA da resposta do sistema. */
    private function trimContents(array $contents): array
    {
        while (count($contents) > self::MAX_CONTENTS) {
            array_shift($contents);
            while ($contents && !self::isUserText($contents[0])) {
                array_shift($contents);
            }
        }

        return array_values($contents);
    }

    public static function isUserText(array $content): bool
    {
        if (($content['role'] ?? '') !== 'user') {
            return false;
        }
        foreach ($content['parts'] ?? [] as $p) {
            if (isset($p['functionResponse'])) {
                return false;
            }
        }

        return true;
    }

    public function dir(): string
    {
        return 'assessor/' . $this->personal->id;
    }

    /** Guarda a foto enviada no chat e devolve o id do anexo. */
    public function storeAttachment(\Illuminate\Http\UploadedFile $file): array
    {
        $id = Str::lower(Str::random(10));
        $ext = strtolower($file->guessExtension() ?: 'jpg');
        $path = $file->storeAs($this->dir() . '/anexos', $id . '.' . $ext, 'local');

        return [
            'id' => $id,
            'path' => $path,
            'mime' => $file->getMimeType() ?: 'image/jpeg',
            'name' => Str::limit($file->getClientOriginalName() ?: ($id . '.' . $ext), 60, ''),
            'at' => now()->toIso8601String(),
        ];
    }

    /** Guarda um PDF/planilha devolvido pelo sistema e devolve o id para baixar. */
    public function storeFile(string $bytes, string $filename): string
    {
        $id = Str::lower(Str::random(16));
        $safe = preg_replace('/[^\w.\-]+/', '_', $filename) ?: 'apex.pdf';
        Storage::disk('local')->put($this->dir() . '/arquivos/' . $id . '/' . Str::limit($safe, 120, ''), $bytes);

        return $id;
    }

    public function filePath(string $id): ?string
    {
        if (!preg_match('/^[a-z0-9]{16}$/', $id)) {
            return null;
        }
        $files = Storage::disk('local')->files($this->dir() . '/arquivos/' . $id);

        return $files[0] ?? null;
    }
}
