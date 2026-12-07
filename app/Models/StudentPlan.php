<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentPlan extends Model
{
    protected $fillable = [
        'student_id',
        'personal_id',
        'financial_plan_id',
        'price',
        'start_date',
        'due_date',
        'periodicity',
        'custom_days',
        'status',
    ];

    /** Dias bloqueado até o aluno passar para a lista de inativos (o acesso continua bloqueado). */
    public const INACTIVE_AFTER_DAYS = 3;

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'due_date'   => 'date',
            'price'      => 'decimal:2',
        ];
    }

    /** Quanto este aluno paga: o valor próprio dele, ou o valor do plano. */
    public function amount(): float
    {
        return (float) ($this->price ?? $this->financialPlan?->price ?? 0);
    }

    public function hasCustomPrice(): bool
    {
        return $this->price !== null && $this->financialPlan && (float) $this->price !== (float) $this->financialPlan->price;
    }

    /**
     * Regra de inadimplência (rotina da meia-noite, botão "Verificar inadimplência" e assessor):
     * - pagamento pendente com vencimento passado vira "vencido";
     * - plano com vencimento passado é bloqueado no dia seguinte ao vencimento (status suspended),
     *   sem tolerância. Depois de INACTIVE_AFTER_DAYS dias bloqueado, o aluno aparece como inativo.
     * - plano vencido sem nenhuma cobrança daquele vencimento ganha a cobrança (já como vencida),
     *   para não sumir da lista de quem deve (antes era o botão "Gerar cobranças").
     * Ao dar baixa no pagamento, o plano volta para "active" (markPaid) e o aluno é liberado.
     *
     * @return array{payments_overdue:int, blocked:int, charges_created:int}
     */
    public static function applyOverdueRules(?int $personalId = null): array
    {
        $today = \Illuminate\Support\Carbon::today();
        $scope = fn ($q) => $personalId ? $q->where('personal_id', $personalId) : $q;

        $chargesCreated = 0;
        $missing = $scope(static::query())
            ->with('financialPlan')
            ->whereIn('status', ['active', 'overdue'])
            ->whereDate('due_date', '<', $today)
            ->get();
        foreach ($missing as $sp) {
            $exists = Payment::where('student_plan_id', $sp->id)
                ->whereDate('due_date', $sp->due_date)
                ->exists();
            if (! $exists && $sp->financialPlan) {
                Payment::create([
                    'student_plan_id' => $sp->id,
                    'student_id'      => $sp->student_id,
                    'personal_id'     => $sp->personal_id,
                    'amount'          => $sp->amount(),
                    'due_date'        => $sp->due_date,
                    'status'          => 'overdue',
                ]);
                $chargesCreated++;
            }
        }

        $paymentsOverdue = $scope(Payment::query())
            ->where('status', 'pending')
            ->whereDate('due_date', '<', $today)
            ->update(['status' => 'overdue']);

        $blocked = $scope(static::query())
            ->whereIn('status', ['active', 'overdue'])
            ->whereDate('due_date', '<', $today)
            ->update(['status' => 'suspended']);

        return ['payments_overdue' => $paymentsOverdue, 'blocked' => $blocked, 'charges_created' => $chargesCreated];
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function personal()
    {
        return $this->belongsTo(User::class, 'personal_id');
    }

    public function financialPlan()
    {
        return $this->belongsTo(FinancialPlan::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function statusLabel(): string
    {
        return match($this->status) {
            'active'    => 'Ativo',
            'overdue'   => 'Atrasado',
            'suspended' => 'Suspenso',
            default     => $this->status,
        };
    }

    public function statusColor(): string
    {
        return match($this->status) {
            'active'    => 'green',
            'overdue'   => 'yellow',
            'suspended' => 'red',
            default     => 'gray',
        };
    }
}
