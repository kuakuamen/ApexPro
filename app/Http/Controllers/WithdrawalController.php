<?php

namespace App\Http\Controllers;

use App\Models\GatewayAccount;
use App\Models\Withdrawal;
use App\Services\ApexPay\GatewayException;
use App\Services\ApexPay\PaymentGateway;
use App\Support\CardSubscriptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Saque do Apex Pay. O personal guarda uma vez para onde vai o dinheiro (com a senha) e depois só clica em Sacar.
 * O destino é sempre do próprio titular: isso é garantido no gateway, não na tela.
 */
class WithdrawalController extends Controller
{
    private const BANK = ['bank', 'agency', 'account', 'digit', 'type'];

    public function index(Request $request, PaymentGateway $gateway)
    {
        $account = $this->account($request, $gateway);
        $info = $balance = $problem = null;
        if ($account?->canCharge()) {
            try {
                $info = $gateway->withdrawalInfo($account);
                if ($info['allowed']) {
                    $gateway->syncWithdrawals($account);
                }
                $balance = $gateway->balance($request->user());
            } catch (GatewayException) {
                $problem = 'Não conseguimos ver seu saldo agora. Tente de novo em alguns minutos.';
            }
        }
        $payout = $account?->payout;

        return view('personal.apexpay.withdrawals', [
            'isTest' => $gateway->isTest(),
            'account' => $account,
            'info' => $problem ? null : $info,
            'balance' => $balance,
            'problem' => $problem,
            'payout' => $payout,
            'editing' => ! $payout || $request->boolean('trocar') || $request->session()->has('errors') && old('to'),
            'waiting' => $account && Withdrawal::where('gateway_account_id', $account->id)->where('status', 'UNKNOWN')->exists(),
            'reference' => (string) Str::uuid(),
            'list' => $account ? Withdrawal::where('gateway_account_id', $account->id)->latest('id')->limit(20)->get() : collect(),
        ]);
    }

    /** Guarda para onde vai o dinheiro. Pede a senha porque vale para todos os próximos saques. */
    public function destination(Request $request, PaymentGateway $gateway)
    {
        $account = $this->account($request, $gateway);
        abort_unless($account?->canCharge(), 404);

        $request->merge(collect(['bank', 'agency', 'account', 'digit'])
            ->mapWithKeys(fn ($f) => [$f => preg_replace('/[^0-9Xx]/', '', (string) $request->input($f))])->all());
        $type = $request->input('key_type');
        $typed = trim((string) $request->input('key'));
        $key = match ($type) {
            'PHONE' => preg_replace('/^55(?=\d{11}$)/', '', preg_replace('/\D/', '', $typed)),
            default => mb_strtolower($typed),
        };
        // O que ficou digitado numa opção que não foi escolhida está escondido na tela e não pode travar o envio
        $request->merge(['key' => $request->input('to') === 'key' ? $key : null]
            + ($request->input('to') === 'bank' ? [] : array_fill_keys(self::BANK, null)));
        $bank = 'required_if:to,bank|nullable|';
        $v = validator($request->all(), [
            'to' => 'required|in:pix,key,bank',
            'key_type' => 'required_if:to,key|nullable|in:EMAIL,PHONE,EVP',
            'key' => ['required_if:to,key', 'nullable', 'max:77', ...match ($type) {
                'PHONE' => ['regex:/^[1-9]{2}9\d{8}$/'],
                'EVP' => ['uuid'],
                default => ['email'],
            }],
            'bank' => $bank . 'digits:3',
            'agency' => $bank . 'digits_between:1,5',
            'account' => $bank . 'digits_between:1,15',
            'digit' => $bank . 'regex:/^[0-9X]$/i',
            'type' => $bank . 'in:CONTA_CORRENTE,CONTA_POUPANCA',
            'password' => 'required|current_password',
        ], [
            'required_if' => 'Preencha este campo.',
            'key.*' => match ($type) {
                'PHONE' => 'Digite o celular com DDD, por exemplo 45 99999-0000.',
                'EVP' => 'Cole a chave aleatória completa, como aparece no seu banco.',
                default => 'Digite um e-mail válido.',
            },
            'bank.digits' => 'O código do banco tem 3 números.',
            'agency.digits_between' => 'Digite a agência sem o dígito.',
            'account.digits_between' => 'Digite só os números da conta.',
            'digit.regex' => 'Digite só o dígito.',
            'password.*' => 'A senha do Apex não confere.',
        ]);
        if ($v->fails()) {
            return $this->back()->withErrors($v)->withInput(['key' => $typed] + $request->only('to', 'key_type', ...self::BANK));
        }
        $to = $request->input('to');
        if ($to === 'key') {
            try {
                $gateway->checkPixKey($account, $type, $key);
            } catch (GatewayException $e) {
                return $this->back()->withErrors(['key' => $e->getMessage()])->withInput(['key' => $typed] + $request->only('to', 'key_type'));
            }
        }
        $account->update(['payout' => ['to' => $to] + match ($to) {
            'bank' => $request->only(self::BANK),
            'key' => ['key_type' => $type, 'key' => $key],
            default => [],
        }]);

        return $this->back()->with('success', 'Pronto! Agora é só clicar em Sacar.');
    }

    public function store(Request $request, PaymentGateway $gateway)
    {
        $account = $this->account($request, $gateway);
        abort_unless($account?->canCharge(), 404);
        if (! $account->payout) {
            return $this->back()->with('error', 'Antes, diga para onde vai o dinheiro.');
        }

        $request->merge(['cents' => WalletController::toCents((string) $request->input('amount'))]);
        $v = validator($request->all(), ['reference' => 'required|uuid', 'cents' => 'required|integer|min:100'],
            ['cents.*' => 'Digite um valor a partir de R$ 1,00, por exemplo 500,00.']);
        if ($v->fails()) {
            return $this->back()->withErrors($v)->withInput($request->only('amount'));
        }

        $lock = Cache::lock('apexpay-withdraw-' . $account->id, 120);
        if (! $lock->get()) {
            return $this->back()->with('error', 'Seu saque já está sendo enviado. Aguarde um instante.');
        }
        try {
            $w = $gateway->withdraw($account, $request->integer('cents'), $account->payout, $request->input('reference'));
        } catch (GatewayException $e) {
            return $this->back()->withInput($request->only('amount'))->with('error', $e->getMessage());
        } finally {
            $lock->release();
        }

        return $this->back()->with(...match ($w->status) {
            'UNKNOWN' => ['warning', 'Estamos conferindo seu saque. Não peça de novo: o resultado aparece aqui.'],
            'DONE' => ['success', 'Saque enviado! O dinheiro já foi para a sua conta.'],
            default => ['success', 'Saque pedido! O dinheiro está indo para a sua conta.'],
        });
    }

    private function account(Request $request, PaymentGateway $gateway): ?GatewayAccount
    {
        abort_unless(CardSubscriptions::menuFor($request->user()) && $gateway->canCharge(), 404);

        return GatewayAccount::where('personal_id', $request->user()->id)->first();
    }

    private function back()
    {
        return redirect()->route('personal.apexpay.withdrawals');
    }
}
