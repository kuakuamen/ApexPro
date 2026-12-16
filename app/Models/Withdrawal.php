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

    /** Como o destino aparece na tela, com os números escondidos. $info vem de PaymentGateway::withdrawalInfo(). */
    public static function destinationLabel(array $payout, array $info): string
    {
        $key = $payout['key'] ?? '';

        return mb_substr(match ($payout['to'] . ($payout['key_type'] ?? '')) {
            'bank' => "Banco {$payout['bank']}, conta final " . substr($payout['account'], -3) . '-' . strtoupper($payout['digit']),
            'keyEMAIL' => 'Pix ' . substr($key, 0, 2) . '***' . strstr($key, '@'),
            'keyPHONE' => 'Pix celular final ' . substr($key, -4),
            'keyEVP' => 'Pix chave aleatória final ' . substr($key, -4),
            default => "Pix {$info['doc_type']} {$info['doc_masked']}",
        }, 0, 80);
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
