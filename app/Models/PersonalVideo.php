<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Vídeo de exercício gravado pelo personal ("Biblioteca > Meus vídeos"). */
class PersonalVideo extends Model
{
    protected $fillable = ['user_id', 'name', 'name_key', 'muscle_group', 'path', 'poster_path', 'duration_seconds', 'size_bytes'];

    protected $appends = ['url', 'poster_url'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function keyFor(string $name): string
    {
        return Str::of($name)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->squish()->limit(140, '')->toString();
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    public function getPosterUrlAttribute(): ?string
    {
        return $this->poster_path ? Storage::disk('public')->url($this->poster_path) : null;
    }

    /** Endereços dos vídeos do personal (para conferir o que veio do formulário do treino). */
    public static function urlsFor(int $userId): array
    {
        return static::where('user_id', $userId)->get()->map->url->all();
    }

    /** Vídeos do personal por nome de exercício (normalizado) => url. */
    public static function byKeyFor(int $userId): array
    {
        return static::where('user_id', $userId)->orderBy('id')->get()
            ->mapWithKeys(fn (self $v) => [$v->name_key => $v->url])->all();
    }

    /**
     * Vídeo a usar no exercício: o do personal, se ele tiver um do mesmo exercício;
     * senão o que veio (GIF da plataforma). Um vídeo do personal já escolhido é mantido.
     */
    public static function pick(array $byKey, ?string $name, ?string $fallback): ?string
    {
        if ($fallback && str_contains($fallback, '/personal-videos/')) {
            return $fallback;
        }

        return $byKey[static::keyFor((string) $name)] ?? $fallback;
    }

    /** Lista para as telas (JSON). */
    public function toItem(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'key' => $this->name_key,
            'group' => $this->muscle_group,
            'url' => $this->url,
            'poster' => $this->poster_url,
            'seconds' => $this->duration_seconds,
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (PersonalVideo $v) {
            Storage::disk('public')->delete(array_filter([$v->path, $v->poster_path]));
        });
    }
}
