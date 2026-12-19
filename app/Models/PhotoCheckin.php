<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Um envio de fotos do aluno (check-in da semana): data, peso, recado e o retorno do personal. */
class PhotoCheckin extends Model
{
    protected $fillable = [
        'personal_id', 'student_id', 'taken_on', 'weight', 'student_note', 'sent_by',
        'seen_at', 'feedback', 'feedback_at', 'feedback_read_at',
    ];

    protected function casts(): array
    {
        return [
            'taken_on' => 'date',
            'weight' => 'decimal:2',
            'seen_at' => 'datetime',
            'feedback_at' => 'datetime',
            'feedback_read_at' => 'datetime',
        ];
    }

    public function photos()
    {
        return $this->hasMany(CheckinPhoto::class)->orderBy('id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /** Enviado pelo aluno e o personal ainda não abriu. */
    public function isNew(): bool
    {
        return $this->sent_by === 'aluno' && $this->seen_at === null;
    }

    protected static function booted(): void
    {
        // Apaga os arquivos junto (o banco apaga as linhas das fotos em cascata).
        static::deleting(fn (self $c) => $c->photos()->get()->each->delete());
    }
}
