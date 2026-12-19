<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Uma foto de um envio. Arquivo no disco privado. */
class CheckinPhoto extends Model
{
    public const DISK = 'private';

    /** Máximo de fotos num envio (o personal combina com o aluno quantas mandar). */
    public const MAX_PER_CHECKIN = 10;

    protected $fillable = ['photo_checkin_id', 'pose', 'path', 'mime', 'size_bytes'];

    public function checkin()
    {
        return $this->belongsTo(PhotoCheckin::class, 'photo_checkin_id');
    }


    public function url(): string
    {
        return route('checkin-photos.file', $this->id) . '?v=' . ($this->updated_at?->timestamp ?? 0);
    }

    protected static function booted(): void
    {
        static::deleting(fn (self $p) => Storage::disk(self::DISK)->delete($p->path));
    }
}
