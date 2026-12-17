<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Quem indica o Apex: personal (parceiro ou afiliado) ou, no futuro, alguém de fora com o papel "affiliate". */
class Affiliate extends Model
{
    public const TYPES = ['afiliado' => 'Afiliado', 'parceiro' => 'Parceiro'];

    protected $fillable = [
        'user_id', 'type', 'code', 'commission_percent', 'discount_percent', 'status',
        'exempt_from_subscription', 'asaas_wallet_id', 'terms_accepted_at', 'terms_version',
    ];

    protected function casts(): array
    {
        return [
            'commission_percent' => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'exempt_from_subscription' => 'boolean',
            'terms_accepted_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function referrals()
    {
        return $this->hasMany(AffiliateReferral::class);
    }

    public function commissions()
    {
        return $this->hasMany(AffiliateCommission::class);
    }

    public function payouts()
    {
        return $this->hasMany(AffiliatePayout::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'ativo';
    }

    /** Parceiro com isenção ativa: usa o Apex sem pagar a mensalidade. */
    public function grantsExemption(): bool
    {
        return $this->exempt_from_subscription && $this->isActive();
    }

    public static function normalizeCode(?string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
    }
}
