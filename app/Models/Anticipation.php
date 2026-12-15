<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Antecipação de um pagamento no cartão, pedida pelo personal ao Asaas. */
class Anticipation extends Model
{
    /** Ainda em análise. */
    public const OPEN = ['PENDING', 'SCHEDULED'];

    /** Negada ou cancelada: o pagamento pode ser antecipado de novo. */
    public const FAILED = ['DENIED', 'CANCELLED'];

    protected $fillable = ['personal_id', 'gateway_id', 'gateway_payment_id', 'amount', 'fee', 'status', 'denial', 'credited_at'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'fee' => 'decimal:2', 'credited_at' => 'datetime'];
    }
}
