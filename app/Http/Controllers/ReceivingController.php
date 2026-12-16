<?php

namespace App\Http\Controllers;

use App\Models\GatewayAccount;
use App\Rules\Cpf;
use App\Services\ApexPay\GatewayException;
use App\Services\ApexPay\PaymentGateway;
use App\Support\CardSubscriptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** O personal ativa o recebimento pelo app (abre a conta dele no Asaas). */
class ReceivingController extends Controller
{
    public const COMPANY_TYPES = ['MEI' => 'MEI', 'LIMITED' => 'Limitada (LTDA)', 'INDIVIDUAL' => 'Empresa individual', 'ASSOCIATION' => 'Associação'];

    public function show(Request $request, PaymentGateway $gateway)
    {
        $this->available($gateway);

        return view('personal.apexpay.receiving', [
            'user' => $request->user(),
            'account' => GatewayAccount::where('personal_id', $request->user()->id)->first(),
            'isTest' => $gateway->isTest(),
        ]);
    }

    public function store(Request $request, PaymentGateway $gateway)
    {
        $this->available($gateway);
        $digits = fn ($f) => preg_replace('/\D/', '', (string) $request->input($f));
        $income = WalletController::toCents((string) $request->input('income'));
        $typed = $request->except('_token');
        $request->merge([
            'cpf_cnpj' => preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $request->input('cpf_cnpj'))),
            'phone' => $digits('phone'),
            'postal_code' => $digits('postal_code'),
            'income' => $income === null ? null : $income / 100,
        ]);
        $isCompany = strlen((string) $request->input('cpf_cnpj')) === 14;

        $v = validator($request->all(), [
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:100',
            'cpf_cnpj' => ['required', $isCompany ? 'regex:/^[A-Z0-9]{12}\d{2}$/' : new Cpf()],
            'birth_date' => [$isCompany ? 'exclude' : 'required', 'date', 'before:-18 years'],
            'company_type' => [$isCompany ? 'required' : 'exclude', 'in:' . implode(',', array_keys(self::COMPANY_TYPES))],
            'phone' => ['required', 'regex:/^\d{2}9\d{8}$/'],
            'income' => 'required|numeric|min:1',
            'postal_code' => 'required|digits:8',
            'address' => 'required|string|max:120',
            'address_number' => 'required|string|max:10',
            'province' => 'required|string|max:80',
            'consent' => 'accepted',
        ], [
            'required' => 'Preencha este campo.',
            'email.email' => 'Digite um e-mail válido.',
            'cpf_cnpj.regex' => 'Digite um CPF ou CNPJ válido.',
            'birth_date.before' => 'É preciso ter 18 anos ou mais.',
            'phone.regex' => 'Digite o celular com DDD, por exemplo 45 99999-0000.',
            'income.required' => 'Digite um valor, por exemplo 5.000,00.',
            'income.min' => 'Digite um valor, por exemplo 5.000,00.',
            'postal_code.digits' => 'O CEP tem 8 números.',
            'consent.accepted' => 'Marque esta opção para continuar.',
        ], ['cpf_cnpj' => 'CPF']);
        if ($v->fails()) {
            return back()->withErrors($v)->withInput($typed);
        }

        // Dois cliques não podem abrir duas contas
        $lock = Cache::lock('apexpay-account-' . $request->user()->id, 60);
        if (! $lock->get()) {
            return back()->with('error', 'Seu cadastro já está sendo enviado. Aguarde um instante.');
        }
        try {
            $gateway->openAccount($request->user(), $v->validated());
        } catch (GatewayException $e) {
            if (preg_match('/e-?mail.*em uso/iu', $e->getMessage())) {
                return back()->withInput($typed)->withErrors(['email' => 'Este e-mail já tem conta no Asaas. Se a conta é sua, escolha "Já tenho conta no Asaas".']);
            }

            return back()->withInput($typed)->with('error', preg_match('/(CPF|CNPJ).*em uso/iu', $e->getMessage())
                ? 'Este CPF ou CNPJ já tem conta no Asaas. Escolha "Já tenho conta no Asaas" para ligar a sua.' : $e->getMessage());
        } finally {
            $lock->release();
        }

        return redirect()->route('personal.apexpay.receiving')->with('success', 'Cadastro enviado! Agora é só esperar a análise.');
    }

    /** "Já tenho conta no Asaas": liga a conta pela chave que o personal criou nela. A chave nunca volta para a tela. */
    public function link(Request $request, PaymentGateway $gateway)
    {
        $this->available($gateway);
        $key = preg_replace('/\s+/', '', (string) $request->input('api_key'));
        $prefix = $gateway->isTest() ? '$aact_hmlg_' : '$aact_prod_';
        $fail = fn (string $m) => redirect()->route('personal.apexpay.receiving', ['tenho-conta' => 1])->withErrors(['api_key' => $m]);
        if (! str_starts_with($key, $prefix) || strlen($key) > 500) {
            return $fail("Essa não parece ser uma chave do Asaas. Ela começa com {$prefix}");
        }
        if (! $request->boolean('consent')) {
            return $fail('Marque a autorização para continuar.');
        }

        $lock = Cache::lock('apexpay-account-' . $request->user()->id, 60);
        if (! $lock->get()) {
            return $fail('Sua conta já está sendo ligada. Aguarde um instante.');
        }
        try {
            $account = $gateway->linkAccount($request->user(), $key);
        } catch (GatewayException $e) {
            return $fail($e->getMessage());
        } finally {
            $lock->release();
        }

        return redirect()->route('personal.apexpay.receiving')->with('success', $account->status === 'approved'
            ? 'Conta ligada! Seus alunos já podem pagar pelo app.'
            : 'Conta ligada! Agora falta o Asaas aprovar seu cadastro.');
    }

    /** "Atualizar situação": busca a situação da conta na hora. */
    public function refresh(Request $request, PaymentGateway $gateway)
    {
        $this->available($gateway);
        $account = GatewayAccount::where('personal_id', $request->user()->id)->firstOrFail();
        $gateway->sync($account);

        return back()->with('success', match ($account->fresh()->status) {
            'approved' => 'Conta aprovada! Seus alunos já podem pagar pelo app.',
            'rejected' => 'Sua conta não foi aprovada.',
            default => 'Situação atualizada. Seu cadastro ainda está em análise.',
        });
    }

    private function available(PaymentGateway $gateway): void
    {
        abort_unless(CardSubscriptions::visibleTo(request()->user()) && $gateway->canCharge(), 404);
    }
}
