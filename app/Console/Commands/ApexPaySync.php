<?php

namespace App\Console\Commands;

use App\Models\GatewayAccount;
use App\Services\ApexPay\PaymentGateway;
use App\Support\CardSubscriptions;
use Illuminate\Console\Command;

class ApexPaySync extends Command
{
    protected $signature = 'apexpay:sync {--personal= : Só a conta deste personal (id)}';

    protected $description = 'Apex Pay: confere contas, assinaturas e pagamentos no Asaas';

    public function handle(PaymentGateway $gateway): int
    {
        if (! CardSubscriptions::on()) {
            $this->info('O Apex Pay não está usando o Asaas.');

            return self::SUCCESS;
        }
        $failed = 0;
        $accounts = GatewayAccount::when($this->option('personal'), fn ($q, $id) => $q->where('personal_id', $id))->get();
        foreach ($accounts as $account) {
            try {
                $gateway->sync($account);
            } catch (\Throwable $e) {
                // Uma conta com problema não impede as outras
                $failed++;
                report($e);
                $this->error("Conta do personal {$account->personal_id}: {$e->getMessage()}");
            }
        }
        $this->info((count($accounts) - $failed) . ' conta(s) conferida(s), ' . $failed . ' com falha.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
