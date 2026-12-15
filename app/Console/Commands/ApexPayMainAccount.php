<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ApexPay\AsaasGateway;
use App\Services\ApexPay\GatewayException;
use App\Support\CardSubscriptions;
use Illuminate\Console\Command;

class ApexPayMainAccount extends Command
{
    protected $signature = 'apexpay:conta-principal {personal : id do personal dono da conta}';

    protected $description = 'Apex Pay: o personal recebe na própria conta do Apex no Asaas, sem subconta e sem divisão';

    public function handle(AsaasGateway $gateway): int
    {
        $personal = User::where('role', 'personal')->find($this->argument('personal'));
        if (! CardSubscriptions::on() || ! $personal || ! CardSubscriptions::visibleTo($personal)) {
            $this->error('Personal não encontrado ou fora do Apex Pay.');

            return self::FAILURE;
        }
        try {
            $account = $gateway->useMainAccount($personal);
        } catch (GatewayException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Conta principal ligada. Situação: {$account->status}.");

        return self::SUCCESS;
    }
}
