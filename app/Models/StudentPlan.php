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
        'duration_cycles',
        'charges_left',
        'status',
        'never_block',
    ];

    /**
     * Dia (contado a partir do vencimento) em que o aluno sem pagamento passa para Inativos.
     * Ex.: vence dia 10 → dia 11 bloqueado, dia 15 inativo. O acesso continua bloqueado; ao lançar
     * o pagamento o plano ganha novo vencimento e o aluno volta para Ativos sozinho.
     */
    public const INACTIVE_FROM_DAY = 5;

    /** Cartão automático (Apex Pay): plano que acaba ou muda de valor/período não pode continuar sendo cobrado. */
    protected static function booted(): void
    {
        static::updating(function (self $sp) {
            if ($sp->isDirty(['price', 'financial_plan_id', 'periodicity', 'custom_days'])) {
                \App\Support\CardSubscriptions::stopPlan($sp, 'plan_changed');
            }
        });
        static::deleting(fn (self $sp) => \App\Support\CardSubscriptions::stopPlan($sp, 'ended'));
    }

    /** Plano com duração definida que já não tem mais cobrança: due_date passa a ser o dia em que ele termina. */
    public function inLastCycle(): bool
    {
        return $this->charges_left === 0;
    }

    /** O plano acabou (uma vez só ou prazo definido). Não é dívida: o aluno vai direto para Inativos. */
    public function isFinished(?\Illuminate\Support\Carbon $today = null): bool
    {
        return $this->inLastCycle() && $this->due_date && $this->due_date->lt(($today ?? \Illuminate\Support\Carbon::today())->copy()->startOfDay());
    }

    /** Dia em que o plano termina; null = renova sozinho. */
    public function endsOn(): ?\Illuminate\Support\Carbon
    {
        if ($this->charges_left === null || ! $this->due_date) {
            return null;
        }
        $end = $this->due_date->copy();
        for ($i = 0; $i < $this->charges_left; $i++) {
            $end = \App\Support\StudentBilling::nextDue($end, (string) $this->periodicity, $this->custom_days);
        }

        return $end;
    }

    public function periodText(): string
    {
        return FinancialPlan::periodTextFor($this->periodicity, $this->custom_days, $this->duration_cycles);
    }

    /** Planos em que o due_date é uma cobrança de verdade, e não o fim do plano. */
    public function scopeCharging($q)
    {
        return $q->where(fn ($w) => $w->whereNull('charges_left')->orWhere('charges_left', '>', 0));
    }

    /** Vencimento até esta data = aluno inativo (já no 5º dia sem pagamento). */
    public static function inactiveCutoff(): \Illuminate\Support\Carbon
    {
        return \Illuminate\Support\Carbon::today()->subDays(self::INACTIVE_FROM_DAY);
    }

    /** Bloqueado por falta de pagamento, mas ainda não inativo. */
    public function scopeBlockedNotInactive($q)
    {
        return $q->whereIn('status', ['overdue', 'suspended'])
            ->where(fn ($w) => $w->whereNull('due_date')->orWhereDate('due_date', '>', self::inactiveCutoff()));
    }

    /** Inativo: 5 dias ou mais sem pagamento. */
    public function scopeInactiveByPayment($q)
    {
        return $q->whereIn('status', ['active', 'overdue', 'suspended'])->whereDate('due_date', '<=', self::inactiveCutoff());
    }

    /**
     * Treino travado AGORA: plano suspenso, ou venceu e já passou da tolerância do personal
     * (Financeiro › Treino de quem não pagou; padrão 0 = trava no dia seguinte ao vencimento).
     * Calculado pela data, então o treino some no dia do bloqueio mesmo antes da rotina da meia-noite rodar.
     * Continua travado depois que o aluno vira inativo (5º dia), até o personal dar baixa no pagamento.
     */
    public function locksTraining(?\Illuminate\Support\Carbon $today = null): bool
    {
        if ($this->status === 'suspended') {
            return true;
        }
        if (! in_array($this->status, ['active', 'overdue'], true) || $this->never_block || ! $this->due_date) {
            return false;
        }
        $p = $this->personal;
        if (! $p || ! $p->block_students) {
            return false;
        }
        $today = ($today ?? \Illuminate\Support\Carbon::today())->copy()->startOfDay();
        $due = $this->due_date->copy()->startOfDay();
        if ($this->inLastCycle()) {
            return $due->lt($today); // o plano terminou: a tolerância é só para quem deve
        }

        return $due->lt($today) && (int) $due->diffInDays($today) > (int) $p->block_after_days
            && ! \App\Support\CardSubscriptions::covers($this, $today);
    }

    /** O aluno tem algum plano que trava o treino agora. */
    public static function studentLocked(int $studentId): bool
    {
        return static::with('personal:id,block_students,block_after_days')
            ->where('student_id', $studentId)
            ->whereIn('status', ['active', 'overdue', 'suspended'])
            ->get()
            ->contains(fn (self $sp) => $sp->locksTraining());
    }

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'due_date'   => 'date',
            'price'      => 'decimal:2',
            'never_block' => 'boolean',
            'duration_cycles' => 'integer',
            'charges_left' => 'integer',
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
     *   sem tolerância. A partir do INACTIVE_FROM_DAY-º dia sem pagamento, o aluno aparece como inativo.
     * - plano vencido sem nenhuma cobrança daquele vencimento ganha a cobrança (já como vencida),
     *   para não sumir da lista de quem deve (antes era o botão "Gerar cobranças").
     * - plano que terminou (sem mais cobranças) não gera dívida nem fica suspenso.
     * Ao dar baixa no pagamento, o plano volta para "active" (markPaid) e o aluno é liberado.
     *
     * @return array{payments_overdue:int, blocked:int, charges_created:int}
     */
    public static function applyOverdueRules(?int $personalId = null): array
    {
        $today = \Illuminate\Support\Carbon::today();
        $scope = fn ($q) => $personalId ? $q->where('personal_id', $personalId) : $q;

        $chargesCreated = 0;
        $missing = $scope(static::query())->charging()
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

        // Trava o treino conforme a regra do personal (Financeiro › Treino de quem não pagou):
        // no dia seguinte ao vencimento, depois de X dias de tolerância, ou nunca. Aluno marcado
        // "nunca travar" fica de fora.
        $blocked = 0;
        $late = $scope(static::query())->charging()
            ->with('personal:id,block_students,block_after_days')
            ->whereIn('status', ['active', 'overdue'])
            ->where('never_block', false)
            ->whereDate('due_date', '<', $today)
            ->get();
        foreach ($late as $sp) {
            $p = $sp->personal;
            if (! $p || ! $p->block_students) {
                continue;
            }
            if ($sp->due_date->copy()->startOfDay()->diffInDays($today) > (int) $p->block_after_days
                && ! \App\Support\CardSubscriptions::covers($sp, $today)) {
                $sp->update(['status' => 'suspended']);
                $blocked++;
            }
        }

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
