<?php

namespace App\Console\Commands;

use App\Http\Controllers\AsaasWebhookController;
use App\Models\ProfessionalSubscription;
use App\Services\AsaasService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncAsaasSubscriptions extends Command
{
    protected $signature = 'subscription:sync-asaas {--religar : Religa o aviso mesmo que ele tenha sido desligado no painel}';

    protected $description = 'Assinaturas do Apex: religa o aviso do Asaas se ele parou e registra pagamentos que ficaram sem baixa';

    public function handle(AsaasService $asaas, AsaasWebhookController $payments): int
    {
        $failed = 0;
        try {
            $hook = $asaas->ensureWebhook((bool) $this->option('religar'));
            $this->info("Aviso de pagamento: {$hook}.");
            if ($hook !== 'ok') {
                Log::error("Assinaturas do Apex: aviso de pagamento do Asaas estava parado ({$hook})");
            }
        } catch (\Throwable $e) {
            $failed++;
            report($e);
            $this->error($e->getMessage());
        }

        $recovered = 0;
        $subscriptions = ProfessionalSubscription::whereNotNull('asaas_subscription_id')
            ->orWhereHas('transactions', fn ($q) => $q->whereNotNull('asaas_checkout_id')->where('status', 'pending')->where('created_at', '>', now()->subDays(30)))
            ->get();
        foreach ($subscriptions as $subscription) {
            try {
                $recovered += $count = $payments->recoverPayments($subscription, $asaas);
                if ($count) {
                    Log::error("Assinaturas do Apex: {$count} pagamento(s) sem baixa registrados na conferência", ['user_id' => $subscription->user_id]);
                }
            } catch (\Throwable $e) {
                // Uma assinatura com problema não impede as outras
                $failed++;
                report($e);
                $this->error("Personal {$subscription->user_id}: {$e->getMessage()}");
            }
        }
        $this->info(count($subscriptions) . " assinatura(s) conferida(s), {$recovered} pagamento(s) registrado(s), {$failed} falha(s).");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
