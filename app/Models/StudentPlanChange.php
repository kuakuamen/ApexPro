<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Uma mudança no plano do aluno (vinculou, trocou, mudou valor/vencimento, encerrou) e o motivo. */
class StudentPlanChange extends Model
{
    protected $fillable = ['personal_id', 'student_id', 'action', 'from_plan', 'to_plan', 'from_price', 'to_price', 'reason'];

    protected $casts = ['from_price' => 'decimal:2', 'to_price' => 'decimal:2'];

    public const LABELS = ['vinculou' => 'Plano vinculado', 'trocou' => 'Troca de plano', 'alterou' => 'Valor ou vencimento alterado', 'encerrou' => 'Plano encerrado'];

    public function label(): string
    {
        return self::LABELS[$this->action] ?? $this->action;
    }
}
