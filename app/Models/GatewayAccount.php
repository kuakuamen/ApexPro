<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Subconta do personal no gateway de pagamento. */
class GatewayAccount extends Model
{
    protected $fillable = ['uuid', 'personal_id', 'provider', 'account_id', 'wallet_id', 'api_key', 'webhook_token', 'status', 'payout'];

    protected $hidden = ['api_key', 'webhook_token', 'payout'];

    protected function casts(): array
    {
        return ['api_key' => 'encrypted', 'webhook_token' => 'encrypted', 'payout' => 'encrypted:array'];
    }

    public function personal()
    {
        return $this->belongsTo(User::class, 'personal_id');
    }

    public function charges()
    {
        return $this->hasMany(AppCharge::class);
    }

    /** É a própria conta do Apex no Asaas (dono do Apex que também atende alunos): não há divisão com ela mesma. */
    public function isMain(): bool
    {
        return $this->wallet_id !== null && $this->wallet_id === config('apexpay.asaas.wallet_id');
    }

    /** Pronta para cobrar alunos. */
    public function canCharge(): bool
    {
        return $this->status === 'approved' && ! empty($this->api_key);
    }
}
