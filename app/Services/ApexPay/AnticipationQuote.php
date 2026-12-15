<?php

namespace App\Services\ApexPay;

use Illuminate\Support\Collection;

/** Resultado de uma simulação de antecipação. Valores em centavos. */
final class AnticipationQuote
{
    /**
     * @param Collection<int, Receivable> $items
     * @param bool $exact taxa informada pelo gateway (senão é estimativa)
     * @param int $needDocuments parcelas que ficaram de fora porque o gateway pede documento
     */
    public function __construct(
        public readonly int $requested,
        public readonly Collection $items,
        public readonly bool $exact = false,
        public readonly int $needDocuments = 0,
    ) {}

    /**
     * Escolhe as parcelas inteiras que cabem no valor pedido, começando pelas que vencem antes
     * (menos dias = taxa menor).
     *
     * @param Collection<int, Receivable> $receivables
     */
    public static function pick(Collection $receivables, int $cents): self
    {
        $left = $cents;
        $items = $receivables->filter->canAnticipate()
            ->sortBy(fn (Receivable $r) => $r->availableOn->timestamp)
            ->filter(function (Receivable $r) use (&$left) {
                if ($r->net() > $left) {
                    return false;
                }
                $left -= $r->net();

                return true;
            })->values();

        return new self($cents, $items);
    }

    public function amount(): int
    {
        return (int) $this->items->sum(fn (Receivable $r) => $r->net());
    }

    public function fee(): int
    {
        return (int) $this->items->sum(fn (Receivable $r) => $r->anticipationFee());
    }

    public function receives(): int
    {
        return $this->amount() - $this->fee();
    }
}
