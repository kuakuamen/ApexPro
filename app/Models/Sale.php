<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Venda de um plano para o aluno (início de um contrato). Fica no histórico do aluno, aba Vendas.
 * Encerrada quando o contrato é cancelado (troca de plano, parou de treinar...) — ended_at + end_reason.
 */
class Sale extends Model
{
    protected $fillable = [
        'personal_id', 'student_id', 'student_plan_id', 'financial_plan_id',
        'plan_name', 'amount', 'sold_at', 'ended_at', 'end_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount'   => 'decimal:2',
            'sold_at'  => 'date',
            'ended_at' => 'date',
        ];
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function studentPlan()
    {
        return $this->belongsTo(StudentPlan::class);
    }

    /** Venda do contrato em andamento (não encerrada e com o contrato ainda existindo). */
    public function isCurrent(): bool
    {
        return $this->ended_at === null && $this->student_plan_id !== null;
    }
}
