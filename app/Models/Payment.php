<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'student_plan_id',
        'service_id',
        'student_id',
        'personal_id',
        'amount',
        'original_amount',
        'discount_type',
        'discount_value',
        'due_date',
        'paid_at',
        'payment_method',
        'status',
        'notes',
        'gateway_payment_id',
        'gateway_fee',
        'apex_fee',
        'net_amount',
        'available_at',
    ];

    protected function casts(): array
    {
        return [
            'amount'   => 'decimal:2',
            'due_date' => 'date',
            'paid_at'  => 'date',
            'available_at' => 'date',
        ];
    }

    /** Venceu e não foi pago, de qualquer data. */
    public function scopeLate($q)
    {
        return $q->where(fn ($w) => $w->where('status', 'overdue')
            ->orWhere(fn ($w2) => $w2->where('status', 'pending')->whereDate('due_date', '<', today())));
    }

    /**
     * Atrasados que o personal ainda vai cobrar: até a véspera do dia em que o aluno vira inativo
     * (StudentPlan::INACTIVE_FROM_DAY); aluno desativado pelo personal já é inativo e não entra. Nesse dia a cobrança só sai da lista; ela continua em aberto
     * no perfil do aluno, nos relatórios e na busca por nome em Pagamentos.
     */
    public function scopeRecentlyLate($q)
    {
        return $q->late()->whereDate('due_date', '>', StudentPlan::inactiveCutoff())
            ->whereDoesntHave('student', fn ($s) => $s->where('is_active', false));
    }

    public function studentPlan()
    {
        return $this->belongsTo(StudentPlan::class);
    }

    /** Serviço avulso (aula avulsa, avaliação...); vazio em mensalidade e em lançamento livre. */
    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function personal()
    {
        return $this->belongsTo(User::class, 'personal_id');
    }

    /** Pago pelo app (Apex Pay), com baixa automática. */
    public function viaApexPay(): bool
    {
        return $this->status === 'paid' && $this->gateway_payment_id !== null;
    }

    /** Como foi pago: pelo app (Apex Pay; lá o cartão é sempre a cobrança automática) ou baixa que o personal deu à mão. Vazio enquanto não foi pago. */
    public function methodLabel(): ?string
    {
        if ($this->status !== 'paid') {
            return null;
        }
        if ($this->viaApexPay()) {
            return 'Apex Pay · ' . ($this->payment_method === 'cartao' ? 'Recorrência' : 'Pix');
        }

        return match ($this->payment_method) {
            'pix'      => 'Pix manual',
            'cartao'   => 'Cartão manual',
            'dinheiro' => 'Dinheiro',
            'outro'    => 'Outro',
            default    => 'Não informado',
        };
    }

    public function statusLabel(): string
    {
        return match($this->status) {
            'paid'    => 'Pago',
            'pending' => 'Pendente',
            'overdue' => 'Atrasado',
            default   => $this->status,
        };
    }

    public function statusColor(): string
    {
        return match($this->status) {
            'paid'    => 'green',
            'pending' => 'yellow',
            'overdue' => 'red',
            default   => 'gray',
        };
    }
}
