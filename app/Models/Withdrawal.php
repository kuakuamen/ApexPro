<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Saque do saldo do personal no Asaas para a conta bancária dele. */
class Withdrawal extends Model
{
    public const FINAL = ['DONE', 'FAILED', 'CANCELLED'];

    protected $fillable = ['gateway_account_id', 'reference', 'gateway_id', 'amount', 'destination', 'status', 'authorized', 'fail_reason', 'receipt_url'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'authorized' => 'boolean'];
    }

    public function scopeOpen($q)
    {
        return $q->whereNotIn('status', self::FINAL);
    }

    public function label(): string
    {
        return match (true) {
            $this->status === 'DONE' => 'Enviado',
            $this->status === 'FAILED' => 'Não deu certo',
            $this->status === 'CANCELLED' => 'Cancelado',
            $this->status === 'UNKNOWN' => 'Conferindo',
            $this->status === 'BLOCKED' => 'Em análise',
            default => 'Em andamento',
        };
    }
}
