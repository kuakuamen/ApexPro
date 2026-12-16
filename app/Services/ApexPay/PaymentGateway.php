<?php

namespace App\Services\ApexPay;

use App\Models\AppCharge;
use App\Models\GatewayAccount;
use App\Models\Payment;
use App\Models\StudentPlan;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Support\Collection;

/** O que o Apex Pay precisa de um gateway de pagamento. A tela não sabe qual gateway está por trás. */
interface PaymentGateway
{
    /** Os valores são de teste? A tela avisa o personal quando forem. */
    public function isTest(): bool;

    /** Dá para cobrar alunos de verdade (ou no ambiente de testes do gateway)? */
    public function canCharge(): bool;

    /** Os alunos deste personal já podem pagar pelo app? */
    public function accepts(int $personalId): bool;

    /** Saldo que o personal pode sacar agora, em centavos. */
    public function balance(User $personal): int;

    /**
     * Pagamentos confirmados dos alunos na carteira do personal (a receber e liberados há pouco).
     *
     * @return Collection<int, Receivable>
     */
    public function receivables(User $personal): Collection;

    /**
     * Condições da conta do personal: taxa de antecipação (% ao mês) e dias para o cartão cair.
     *
     * @return array{anticipation_rate: float, card_days: int}
     */
    public function terms(User $personal): array;

    /** Quanto o personal pode pedir de antecipação agora, em centavos. Null = não dá para pedir (sem conta ou sem resposta). */
    public function anticipationLimit(User $personal): ?int;

    /**
     * Pede a antecipação destes pagamentos. Lança GatewayException sem pedir nada se a taxa passar de $maxFee centavos.
     *
     * @param array<int, string> $ids ids dos Receivable
     * @return int quantos pedidos foram aceitos para análise
     */
    public function requestAnticipation(User $personal, array $ids, int $maxFee): int;

    /** Simula antecipar até $cents. Não pede nem movimenta dinheiro. */
    public function simulateAnticipation(User $personal, int $cents): AnticipationQuote;

    /** Abre a conta de recebimento do personal. $data já validado (ver ReceivingController). */
    public function openAccount(User $personal, array $data): GatewayAccount;

    /** Página segura do gateway onde o aluno cadastra o cartão e assina o plano. */
    public function subscribe(StudentPlan $plan): AppCharge;

    /** Página segura do gateway para pagar uma mensalidade em aberto no Pix. */
    public function payWithPix(Payment $payment): AppCharge;

    /** Para de cobrar o cartão do aluno. Lança GatewayException se o gateway não confirmar. */
    public function cancel(AppCharge $charge): void;

    /**
     * O titular da conta e as condições de saque. allowed = false quando a chave não tem permissão para sacar.
     *
     * @return array{allowed: bool, name: string, doc: string, doc_type: string, doc_masked: string, fee: ?float, free: int}
     */
    public function withdrawalInfo(GatewayAccount $account): array;

    /**
     * Saca para uma conta do próprio titular. $to: to = pix (chave CPF/CNPJ do titular), key (key_type, key) ou bank (bank, agency, account, digit, type).
     * Status UNKNOWN = o gateway não respondeu e o saque pode ter entrado: não repetir.
     */
    public function withdraw(GatewayAccount $account, int $cents, array $to, string $reference): Withdrawal;

    /** Lança GatewayException se a chave Pix não existir ou não for do titular da conta. Tipos: EMAIL, PHONE, EVP. */
    public function checkPixKey(GatewayAccount $account, string $type, string $key): void;

    /** Atualiza os saques que ainda não terminaram. */
    public function syncWithdrawals(GatewayAccount $account): void;

    /** Busca no gateway o que mudou na conta (conciliação, e testes sem webhook). */
    public function sync(GatewayAccount $account): void;
}
