<?php

namespace App\Services\ApexPay;

use App\Models\Anticipation;
use Illuminate\Support\Carbon;

/** Um pagamento de aluno na carteira do personal. Valores em centavos. */
final class Receivable
{
    public function __construct(
        public readonly string $id,
        public readonly string $student,
        public readonly string $plan,
        public readonly string $method, // card | pix
        public readonly int $gross,
        public readonly int $fee,
        public readonly Carbon $paidOn,
        public readonly Carbon $availableOn,
        public readonly ?string $anticipation = null, // situação do pedido de antecipação, se houver
        public readonly ?int $quotedFee = null,       // taxa de antecipação informada pelo gateway
    ) {}

    public function withAnticipationFee(int $cents): self
    {
        return new self($this->id, $this->student, $this->plan, $this->method, $this->gross, $this->fee, $this->paidOn, $this->availableOn, $this->anticipation, $cents);
    }

    /** Aplica a taxa e o prazo do Apex Pay (config/apexpay.php). */
    public static function fromPayment(string $id, string $student, string $plan, string $method, int $gross, Carbon $paidOn): self
    {
        if (! in_array($method, ['card', 'pix'], true)) {
            throw new \InvalidArgumentException("Forma de pagamento desconhecida: {$method}");
        }

        return new self(
            $id, $student, $plan, $method, $gross,
            (int) round($gross * config("apexpay.{$method}_fee") / 100),
            $paidOn->copy()->startOfDay(),
            $paidOn->copy()->startOfDay()->addDays((int) config("apexpay.{$method}_days")),
        );
    }

    public function net(): int
    {
        return $this->gross - $this->fee;
    }

    public function isAvailable(): bool
    {
        return $this->availableOn->lte(Carbon::today());
    }

    /** Só o cartão a receber pode ser antecipado: o Pix já cai no dia seguinte. */
    public function canAnticipate(): bool
    {
        return $this->method === 'card' && ! $this->isAvailable()
            && ($this->anticipation === null || in_array($this->anticipation, Anticipation::FAILED, true));
    }

    public function daysLeft(): int
    {
        return max(0, (int) Carbon::today()->diffInDays($this->availableOn, false));
    }

    /** Taxa para receber agora, proporcional aos dias que faltam. */
    public function anticipationFee(?float $ratePerMonth = null): int
    {
        return $this->quotedFee
            ?? (int) round($this->net() * ($ratePerMonth ?? config('apexpay.anticipation_fee_month')) / 100 * $this->daysLeft() / 30);
    }
}
