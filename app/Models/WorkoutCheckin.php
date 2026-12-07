<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Treino finalizado pelo aluno (com nota e recado opcionais). */
class WorkoutCheckin extends Model
{
    public const RATINGS = [
        'pesado' => ['😫', 'Pesado'],
        'ok' => ['😐', 'Ok'],
        'bom' => ['💪', 'Bom'],
        'excelente' => ['🔥', 'Excelente'],
    ];

    protected $fillable = [
        'student_id', 'personal_id', 'workout_plan_id', 'workout_day_id', 'day_name', 'date',
        'exercises_done', 'exercises_total', 'duration_sec', 'rating', 'note',
    ];

    protected $casts = ['date' => 'date'];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /** Precisa de atenção: achou pesado ou deixou recado. */
    public function needsAttention(): bool
    {
        return $this->rating === 'pesado' || trim((string) $this->note) !== '';
    }

    public function ratingLabel(): ?string
    {
        return $this->rating ? implode(' ', self::RATINGS[$this->rating] ?? []) : null;
    }

    public function minutes(): ?int
    {
        return $this->duration_sec ? max(1, (int) round($this->duration_sec / 60)) : null;
    }
}
