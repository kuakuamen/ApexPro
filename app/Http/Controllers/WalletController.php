<?php

namespace App\Http\Controllers;

use App\Models\Anticipation;
use App\Models\GatewayAccount;
use App\Services\ApexPay\GatewayException;
use App\Services\ApexPay\PaymentGateway;
use App\Services\ApexPay\Receivable;
use App\Support\CardSubscriptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Carteira do personal no Apex Pay: saldo disponível, saldo futuro e simulação de antecipação. */
class WalletController extends Controller
{
    public function index(Request $request, PaymentGateway $gateway)
    {
        abort_unless(CardSubscriptions::visibleTo($request->user()), 404);
        // Dados inventados nunca aparecem para um personal de verdade.
        abort_if(config('apexpay.driver') === 'fake' && app()->environment('production'), 404);

        $personal = $request->user();
        $net = fn ($items) => (int) $items->sum(fn (Receivable $r) => $r->net());

        $real = CardSubscriptions::on();
        $all = $gateway->receivables($personal);
        $available = $all->filter->isAvailable();
        $future = $all->reject->isAvailable()->sortBy(fn (Receivable $r) => $r->availableOn->timestamp)->values();
        $anticipable = $future->filter->canAnticipate();
        $limit = (int) round(config('apexpay.anticipation_limit') * 100);
        // Com o Asaas, vale o que ele liberou na conta. Null = não deu para consultar ou a conta não está pronta.
        $allowed = $real && $anticipable->isNotEmpty() ? $gateway->anticipationLimit($personal) : $limit;
        $max = min($allowed ?? 0, $net($anticipable));

        // O saldo vem do Asaas; se ele não responder, a tela abre do mesmo jeito.
        $balance = null;
        try {
            $balance = $gateway->balance($personal);
        } catch (GatewayException) {
        }

        $quote = null;
        $error = null;
        $typed = trim((string) $request->query('valor', ''));
        if ($typed !== '') {
            $cents = self::toCents($typed);
            if ($cents === null || $cents <= 0) {
                $error = 'Digite um valor válido, por exemplo 500,00.';
            } elseif ($cents > $max) {
                $error = 'Você pode antecipar até ' . self::brl($max) . ' agora.';
            } else {
                try {
                    $quote = $gateway->simulateAnticipation($personal, $cents);
                } catch (GatewayException $e) {
                    $error = $e->getMessage();
                }
                if ($quote?->items->isEmpty() && $quote->needDocuments > 0) {
                    $quote = null;
                    $error = 'Para antecipar esse valor, o Asaas pede nota fiscal ou contrato. Faça o pedido direto na sua conta Asaas.';
                } elseif ($quote?->items->isEmpty()) {
                    $quote = null;
                    $error = 'A antecipação é por parcela inteira. A menor parcela é de '
                        . self::brl((int) $anticipable->min(fn (Receivable $r) => $r->net())) . '.';
                }
            }
        }

        return view('personal.financial.wallet', [
            'isTest' => $gateway->isTest(),
            'available' => $available->sortByDesc(fn (Receivable $r) => $r->availableOn->timestamp)->values(),
            'availableTotal' => $balance,
            'real' => $real,
            'account' => $real ? GatewayAccount::where('personal_id', $personal->id)->first() : null,
            'resubscribe' => $real ? CardSubscriptions::needResubscribe($personal->id) : collect(),
            'canReceive' => $gateway->canCharge(),
            'future' => $future,
            'futureTotal' => $net($future),
            'anticipableTotal' => $net($anticipable),
            'allowed' => $allowed,
            'terms' => $gateway->terms($personal),
            'asked' => $real ? Anticipation::where('personal_id', $personal->id)->latest('id')->limit(5)->get() : collect(),
            'max' => $max,
            'typed' => $typed,
            'quote' => $quote,
            'error' => $error,
            'brl' => fn (int $cents) => self::brl($cents),
        ]);
    }

    /** Pede de verdade a antecipação que acabou de ser simulada. */
    public function anticipate(Request $request, PaymentGateway $gateway)
    {
        abort_unless(CardSubscriptions::visibleTo($request->user()) && CardSubscriptions::on(), 404);
        $data = $request->validate([
            'ids' => 'required|array|max:50',
            'ids.*' => 'required|string|max:60',
            'fee' => 'required|integer|min:0',
            'agree' => 'accepted',
        ], ['agree.accepted' => 'Marque que você concorda com a taxa para pedir a antecipação.']);

        // Dois cliques não podem pedir duas vezes
        $lock = Cache::lock('apexpay-anticipate-' . $request->user()->id, 120);
        if (! $lock->get()) {
            return back()->with('error', 'Seu pedido já está sendo enviado. Aguarde um instante.');
        }
        try {
            $sent = $gateway->requestAnticipation($request->user(), $data['ids'], (int) $data['fee']);
        } catch (GatewayException $e) {
            return redirect()->route('personal.financial.wallet')->with('error', $e->getMessage());
        } finally {
            $lock->release();
        }
        $total = count(array_unique($data['ids']));

        return redirect()->route('personal.financial.wallet')->with('success', $sent === $total
            ? 'Pedido enviado! O Asaas vai analisar, e a resposta aparece aqui na carteira.'
            : "Enviamos {$sent} de {$total} parcelas. Simule de novo para pedir as que faltaram.");
    }

    /** "1.000,50", "1000,50", "1000.50" ou "1000" em centavos; null se não for um valor. */
    public static function toCents(string $value): ?int
    {
        $v = preg_replace('/^R\$\s*/u', '', trim($value));
        if (preg_match('/^(\d{1,3}(\.\d{3})+|\d{1,8})(,\d{1,2})?$/', $v)) {
            $v = str_replace(',', '.', str_replace('.', '', $v));
        } elseif (! preg_match('/^\d{1,8}\.\d{1,2}$/', $v)) {
            return null;
        }

        return (int) round((float) $v * 100);
    }

    private static function brl(int $cents): string
    {
        return 'R$ ' . number_format($cents / 100, 2, ',', '.');
    }
}
