<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cliente que assinou o Apex indicado por um afiliado (pelo cupom ou pelo link). */
class AffiliateReferral extends Model
{
    protected $fillable = [
        'affiliate_id', 'referred_user_id', 'source', 'code', 'discount_percent',
        'full_price', 'first_charge_value', 'full_price_restored_at',
    ];

    protected function casts(): array
    {
        return [
            'discount_percent' => 'decimal:2',
            'full_price' => 'decimal:2',
            'first_charge_value' => 'decimal:2',
            'full_price_restored_at' => 'datetime',
        ];
    }

    public function affiliate()
    {
        return $this->belongsTo(Affiliate::class);
    }

    public function referredUser()
    {
        return $this->belongsTo(User::class, 'referred_user_id');
    }

    public function commissions()
    {
        return $this->hasMany(AffiliateCommission::class);
    }
}
