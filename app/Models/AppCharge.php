<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cobrança feita pelo app: assinatura no cartão (recorrente) ou Pix de uma mensalidade. */
class AppCharge extends Model
{
    /** Recorrência que ainda cobra o cartão do aluno. */
    public const RUNNING = ['active', 'past_due'];

    protected $fillable = [
        'gateway_account_id', 'student_id', 'student_plan_id', 'payment_id', 'method', 'amount', 'status',
        'checkout_id', 'checkout_url', 'checkout_expires_at', 'provider_subscription_id',
        'card_brand', 'card_last4', 'invoice_url', 'cancel_reason',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'checkout_expires_at' => 'datetime'];
    }

    public function account()
    {
        return $this->belongsTo(GatewayAccount::class, 'gateway_account_id');
    }

    public function studentPlan()
    {
        return $this->belongsTo(StudentPlan::class);
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function scopeRunning($q)
    {
        return $q->where('method', 'card')->whereIn('status', self::RUNNING);
    }

    public function cardLabel(): string
    {
        return $this->card_last4 ? trim(ucfirst(strtolower((string) $this->card_brand)) . ' final ' . $this->card_last4) : 'Cartão de crédito';
    }
}
