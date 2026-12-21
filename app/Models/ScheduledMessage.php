<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Mensagem que o personal escreveu e programou para os alunos (a cada N dias, numa hora). */
class ScheduledMessage extends Model
{
    protected $fillable = ['personal_id', 'body', 'audience', 'student_ids', 'every_days', 'send_time', 'next_run_on', 'last_run_on', 'is_active'];

    protected $casts = [
        'student_ids' => 'array',
        'every_days' => 'integer',
        'next_run_on' => 'date',
        'last_run_on' => 'date',
        'is_active' => 'boolean',
    ];

    public function personal()
    {
        return $this->belongsTo(User::class, 'personal_id');
    }

    public function sends()
    {
        return $this->hasMany(ScheduledMessageSend::class);
    }

    /** "a cada 15 dias", "toda semana"... */
    public function frequencyLabel(): string
    {
        return match ($this->every_days) {
            1 => 'todo dia',
            7 => 'toda semana',
            14 => 'a cada 2 semanas',
            30 => 'a cada 30 dias',
            default => "a cada {$this->every_days} dias",
        };
    }
}
