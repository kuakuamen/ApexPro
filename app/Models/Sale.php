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
        'plan_name', 'amount', 'sold_at', 'ended_at', 'end_reason', 'replaced',
    ];

    protected function casts(): array
    {
        return [
            'amount'   => 'decimal:2',
            'sold_at'  => 'date',
            'ended_at' => 'date',
            'replaced' => 'array',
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

    /**
     * Último pagamento recebido deste contrato, entre os pagamentos do aluno. Contrato encerrado perde a ligação
     * com os pagamentos: aí vale o recebido sem contrato, e que não é avulso, do período em que ele durou.
     */
    public function lastPayment(\Illuminate\Support\Collection $payments): ?Payment
    {
        $paid = $payments->where('status', 'paid');
        if ($this->student_plan_id !== null) {
            $paid = $paid->where('student_plan_id', $this->student_plan_id);
        } elseif ($this->ended_at) {
            $paid = $paid->filter(fn (Payment $p) => $p->student_plan_id === null && blank($p->notes) && $p->due_date->gte($this->sold_at)
                && ($p->due_date->lt($this->ended_at) || $this->sold_at->equalTo($this->ended_at) && $p->due_date->equalTo($this->ended_at)));
        } else {
            return null;
        }

        return $paid->sortBy([['due_date', 'desc'], ['id', 'desc']])->first();
    }

    /** Venda recente que substituiu outro contrato: excluir reabre o anterior. Depois de 7 dias não é mais engano de lançamento. */
    public function canReopenPrevious(): bool
    {
        return $this->isCurrent() && $this->replaced !== null && $this->created_at->gt(now()->subDays(7));
    }

    /** Venda do contrato em andamento (não encerrada e com o contrato ainda existindo). */
    public function isCurrent(): bool
    {
        return $this->ended_at === null && $this->student_plan_id !== null;
    }
}
