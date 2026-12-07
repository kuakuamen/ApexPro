<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pontos do ranking (treino finalizado / dieta do dia). */
class ScoreEvent extends Model
{
    protected $fillable = ['student_id', 'type', 'date', 'points', 'detail'];

    protected $casts = ['date' => 'date', 'points' => 'integer'];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
