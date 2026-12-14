<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Exame, laudo ou indicação médica do aluno. O arquivo fica no disco privado (não tem link público). */
class StudentDocument extends Model
{
    public const DISK = 'private';

    public const KINDS = [
        'exame' => 'Exame',
        'laudo' => 'Laudo médico',
        'indicacao' => 'Indicação / receita',
        'atestado' => 'Atestado',
        'outro' => 'Outro',
    ];

    protected $fillable = ['personal_id', 'student_id', 'kind', 'title', 'document_date', 'notes', 'path', 'original_name', 'mime', 'size_bytes'];

    protected function casts(): array
    {
        return ['document_date' => 'date'];
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? 'Outro';
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }

    public function sizeLabel(): string
    {
        $kb = $this->size_bytes / 1024;

        return $kb >= 1024 ? number_format($kb / 1024, 1, ',', '') . ' MB' : max(1, (int) round($kb)) . ' KB';
    }

    protected static function booted(): void
    {
        static::deleting(fn (self $d) => Storage::disk(self::DISK)->delete($d->path));
    }
}
