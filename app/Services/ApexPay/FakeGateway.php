<?php

namespace App\Services\ApexPay;

use App\Models\AppCharge;
use App\Models\GatewayAccount;
use App\Models\Payment;
use App\Models\StudentPlan;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Carteira com dados de teste (alunos e valores inventados, datas relativas a hoje). */
class FakeGateway implements PaymentGateway
{
    // aluno, plano, forma, valor em centavos, pago há quantos dias
    private const SALES = [
        ['Ana Teste', 'Consultoria mensal', 'card', 20000, 2],
        ['Bruno Teste', 'Presencial 2x', 'card', 25000, 6],
        ['Carla Teste', 'Consultoria mensal', 'card', 18000, 11],
        ['Diego Teste', 'Consultoria mensal', 'card', 20000, 17],
        ['Elisa Teste', 'Presencial 3x', 'card', 32000, 23],
        ['Fábio Teste', 'Consultoria mensal', 'card', 20000, 31],
        ['Gabi Teste', 'Treino online', 'pix', 15000, 0],
        ['Hugo Teste', 'Consultoria mensal', 'pix', 20000, 1],
        ['Iara Teste', 'Presencial 2x', 'pix', 22000, 3],
    ];

    public function isTest(): bool
    {
        return true;
    }

    public function canCharge(): bool
    {
        return false;
    }

    public function accepts(int $personalId): bool
    {
        return false;
    }

    public function balance(User $personal): int
    {
        return (int) $this->receivables($personal)->filter->isAvailable()->sum(fn (Receivable $r) => $r->net());
    }

    public function receivables(User $personal): Collection
    {
        return collect(self::SALES)->map(fn (array $s, int $i) => Receivable::fromPayment(
            'teste-' . ($i + 1), $s[0], $s[1], $s[2], $s[3], Carbon::today()->subDays($s[4])
        ));
    }

    public function terms(User $personal): array
    {
        return ['anticipation_rate' => (float) config('apexpay.anticipation_fee_month'), 'card_days' => (int) config('apexpay.card_days')];
    }

    public function anticipationLimit(User $personal): ?int
    {
        return null;
    }

    public function requestAnticipation(User $personal, array $ids, int $maxFee): int
    {
        throw $this->unavailable();
    }

    public function simulateAnticipation(User $personal, int $cents): AnticipationQuote
    {
        return AnticipationQuote::pick($this->receivables($personal), $cents);
    }

    public function openAccount(User $personal, array $data): GatewayAccount
    {
        throw $this->unavailable();
    }

    public function withdrawalInfo(GatewayAccount $account): array
    {
        throw $this->unavailable();
    }

    public function withdraw(GatewayAccount $account, int $cents, array $to, string $reference): Withdrawal
    {
        throw $this->unavailable();
    }

    public function checkPixKey(GatewayAccount $account, string $type, string $key): void
    {
        throw $this->unavailable();
    }

    public function syncWithdrawals(GatewayAccount $account): void {}

    public function subscribe(StudentPlan $plan): AppCharge
    {
        throw $this->unavailable();
    }

    public function payWithPix(Payment $payment): AppCharge
    {
        throw $this->unavailable();
    }

    public function cancel(AppCharge $charge): void
    {
        throw $this->unavailable();
    }

    public function sync(GatewayAccount $account): void {}

    private function unavailable(): GatewayException
    {
        return new GatewayException('O recebimento pelo app ainda não está disponível.');
    }
}
