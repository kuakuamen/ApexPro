<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Horário fixo da semana de um aluno (ou de alguém sem cadastro). */
class WeeklySlot extends Model
{
    public const DAYS = [1 => 'Segunda', 2 => 'Terça', 3 => 'Quarta', 4 => 'Quinta', 5 => 'Sexta', 6 => 'Sábado', 7 => 'Domingo'];
    public const SHORT = [1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 7 => 'Dom'];

    protected $fillable = ['personal_id', 'student_id', 'person_name', 'weekday', 'start_time', 'duration_min', 'notes'];

    protected $casts = ['weekday' => 'integer', 'duration_min' => 'integer'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function personLabel(): string
    {
        return $this->student?->name ?? $this->person_name ?? 'Sem nome';
    }

    /** "07:00" */
    public function time(): string
    {
        return substr((string) $this->start_time, 0, 5);
    }

    public function endTime(): string
    {
        [$h, $m] = array_map('intval', explode(':', $this->time()));
        $t = $h * 60 + $m + $this->duration_min;

        return sprintf('%02d:%02d', intdiv($t, 60) % 24, $t % 60);
    }
}
