<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Comissão de uma mensalidade paga por um indicado: a_liberar -> disponivel -> pago (ou cancelado no estorno). */
class AffiliateCommission extends Model
{
    public const STATUSES = [
        'a_liberar' => 'A liberar',
        'disponivel' => 'Disponível',
        'pago' => 'Pago',
        'cancelado' => 'Cancelado',
    ];

    protected $fillable = [
        'affiliate_id', 'affiliate_referral_id', 'referred_user_id', 'asaas_payment_id', 'payment_value',
        'commission_percent', 'amount', 'status', 'payment_confirmed_at', 'release_at', 'released_at',
        'paid_at', 'paid_by', 'affiliate_payout_id', 'cancelled_at', 'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'payment_value' => 'decimal:2',
            'commission_percent' => 'decimal:2',
            'amount' => 'decimal:2',
            'payment_confirmed_at' => 'datetime',
            'release_at' => 'datetime',
            'released_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function affiliate()
    {
        return $this->belongsTo(Affiliate::class);
    }

    public function referral()
    {
        return $this->belongsTo(AffiliateReferral::class, 'affiliate_referral_id');
    }

    public function payout()
    {
        return $this->belongsTo(AffiliatePayout::class, 'affiliate_payout_id');
    }

    public function referredUser()
    {
        return $this->belongsTo(User::class, 'referred_user_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
