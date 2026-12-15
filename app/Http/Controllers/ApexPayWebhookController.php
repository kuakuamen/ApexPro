<?php

namespace App\Http\Controllers;

use App\Models\GatewayAccount;
use App\Services\ApexPay\AsaasGateway;
use App\Support\CardSubscriptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Avisos do Asaas sobre as cobranças dos alunos (um endereço e um token por personal). */
class ApexPayWebhookController extends Controller
{
    public function handle(Request $request, string $uuid, AsaasGateway $gateway)
    {
        abort_unless(CardSubscriptions::on(), 404);
        $account = GatewayAccount::where('uuid', $uuid)->first();
        abort_unless($account && hash_equals((string) $account->webhook_token, (string) $request->header('asaas-access-token')), 401);

        try {
            $gateway->handleEvent($account, $request->json()->all());
        } catch (\Throwable $e) {
            // 500 = o Asaas tenta de novo. Sem o corpo no log: tem dados pessoais.
            Log::error('Apex Pay: falha ao processar aviso', [
                'account' => $account->id, 'event' => $request->json('event'), 'event_id' => $request->json('id'),
                'error' => $e::class, 'at' => basename($e->getFile()) . ':' . $e->getLine(),
            ]);

            return response()->json(['ok' => false], 500);
        }

        return response()->json(['ok' => true]);
    }
}
