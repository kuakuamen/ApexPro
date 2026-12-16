@extends('layouts.app')
@section('title', 'Receber pelo app')
@section('theme', 'light')

@section('content')
@php
    $pct = fn ($v) => rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') . '%';
    $brl = fn ($v) => 'R$ ' . number_format($v, 2, ',', '.');
    $net = fn ($m) => $brl(200 - round(200 * config("apexpay.{$m}_fee") / 100, 2));
    // Abaixo deste valor o custo do Asaas passa da taxa anunciada
    $low = fn ($m) => ($d = config("apexpay.{$m}_fee") - config("apexpay.asaas.{$m}_cost_percent")) > 0 ? ceil(config("apexpay.asaas.{$m}_cost_fixed") / $d * 100 - 0.001) : 0;
    $doc = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) old('cpf_cnpj', $user->cpf)));
    $f = fn ($name, $default = null) => old($name, $default);
    $fields = [
        ['name', 'Nome completo ou razão social', $user->name, 'text', 'name', 'full'],
        ['email', 'E-mail', $user->email, 'email', 'email', ''],
        ['phone', 'Celular com DDD', $user->phone, 'tel', 'tel-national', ''],
    ];
    $address = [
        ['postal_code', 'CEP', $user->address_cep, 'text', 'postal-code', ''],
        ['address', 'Rua', $user->address_street, 'text', 'address-line1', ''],
        ['address_number', 'Número', $user->address_number, 'text', 'off', ''],
        ['province', 'Bairro', $user->address_neighborhood, 'text', 'address-level3', ''],
    ];
@endphp
<style>
    .rc { --line: #ececf3; --mute: #6b6b80; padding: 14px 0 30px; color: #14141c; }
    .rc h1 { font-size: 28px; font-weight: 800; margin: 4px 0; }
    .rc h2 { font-size: 16.5px; font-weight: 700; margin-bottom: 4px; }
    .rc-mute { color: var(--mute); font-size: 13.5px; line-height: 1.5; }
    .rc-test { background: #fffbeb; border: 1px solid #fde68a; color: #854d0e; border-radius: 12px; padding: 10px 14px; font-size: 13.5px; margin-bottom: 16px; }
    .rc-fail { background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; border-radius: 12px; padding: 12px 16px; font-size: 14px; line-height: 1.5; margin-top: 14px; max-width: 760px; }
    .rc-pick { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 14px; max-width: 760px; }
    .rc-pick a { background: #fff; border: 1px solid var(--line); border-radius: 14px; padding: 13px 16px; text-decoration: none; color: #14141c; }
    .rc-pick a.on { background: #f5f3ff; border-color: #7c3aed; box-shadow: inset 0 0 0 1px #7c3aed; }
    .rc-pick b { display: block; font-size: 14.5px; } .rc-pick small { font-size: 12.5px; color: var(--mute); }
    .rc-steps { list-style: decimal; padding-left: 20px; margin: 12px 0 16px; font-size: 14px; line-height: 1.55; } .rc-steps li { margin-bottom: 6px; }
    .rc-steps a { color: #6d28d9; font-weight: 600; }
    .rc-more { margin-top: 14px; } .rc-more summary { cursor: pointer; font-size: 13.5px; font-weight: 600; color: #6d28d9; }
    .rc-card { background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 18px 20px; margin-top: 14px; max-width: 760px; }
    .rc-row { display: flex; align-items: center; gap: 12px; padding: 11px 0; border-top: 1px solid #f3f3f8; }
    .rc-row:first-of-type { margin-top: 8px; }
    .rc-row > div:first-child { flex: 1; min-width: 0; }
    .rc-row b { display: block; font-size: 14px; font-weight: 600; }
    .rc-row small { display: block; font-size: 12.5px; color: var(--mute); }
    .rc-row .r { text-align: right; white-space: nowrap; }
    .rc-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-top: 12px; }
    .rc-grid .full { grid-column: 1 / -1; }
    .rc label.l { display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px; }
    .rc input:not([type=checkbox]), .rc select { width: 100%; border: 1px solid #d4d4de; border-radius: 12px; padding: 11px 14px; font-size: 16px; color: #14141c; background: #fff; }
    .rc-err { color: #be123c; font-size: 13px; font-weight: 600; margin-top: 5px; }
    .rc-ok { display: flex; gap: 10px; align-items: flex-start; font-size: 14px; line-height: 1.5; margin-top: 18px; }
    .rc-ok input { width: 19px; height: 19px; flex-shrink: 0; margin-top: 1px; accent-color: #7c3aed; }
    .rc-btn { display: inline-block; border: 0; border-radius: 12px; padding: 13px 22px; font-size: 15px; font-weight: 700; color: #fff; background: #7c3aed; cursor: pointer; margin-top: 16px; text-decoration: none; }
    .rc-btn:hover { background: #6d28d9; }
    @media (max-width: 640px) { .rc-grid { grid-template-columns: 1fr; } .rc h1 { font-size: 23px; } .rc-btn { width: 100%; text-align: center; } }
</style>

<div class="rc">
    @include('personal.apexpay._nav', ['current' => 'receiving'])

    @if($isTest)
        <div class="rc-test"><b>Ambiente de testes.</b> Nenhum dinheiro de verdade é movimentado aqui.</div>
    @endif

    <h1>Receber pelo app</h1>
    <p class="rc-mute">Seus alunos pagam no cartão ou no Pix, e a baixa da mensalidade entra sozinha.</p>

    {{-- Fica na tela até a próxima tentativa: o aviso do canto some sozinho --}}
    @if(session('error') || $errors->any())
        <div class="rc-fail" role="alert"><b>{{ $account?->account_id ? 'Não deu certo.' : 'Sua conta ainda não foi ativada.' }}</b> {{ session('error') ?: ($errors->first('api_key') ?: ($errors->first('email') ?: 'Confira os campos marcados abaixo.')) }}</div>
    @endif

    @if($account?->account_id)
        <div class="rc-card">
            @if($account->status === 'approved')
                <h2>Sua conta está aprovada ✅</h2>
                <p class="rc-mute">Seus alunos já podem pagar pelo app, em Perfil › Financeiro. Você acompanha tudo em Visão geral.</p>
                <a href="{{ route('personal.apexpay.index') }}" class="rc-btn">Ir para a visão geral</a>
            @elseif($account->status === 'rejected')
                <h2>Sua conta não foi aprovada</h2>
                <p class="rc-mute">Entre na sua conta no Asaas para ver o motivo e o que precisa ser corrigido.</p>
            @else
                <h2>Seu cadastro está em análise</h2>
                <p class="rc-mute">{{ $account->isLinked() ? 'Entre na sua conta no Asaas e termine o cadastro.' : 'O Asaas mandou um e-mail para você criar sua senha e enviar seus documentos.' }} Depois da aprovação, seus alunos já podem pagar pelo app.</p>
            @endif
            @if($account->status !== 'approved')
                <form method="POST" action="{{ route('personal.apexpay.receiving.refresh') }}">@csrf
                    <button type="submit" class="rc-btn">Atualizar situação</button>
                </form>
            @endif
        </div>
    @endif

    @if($account?->isMain())
    <div class="rc-card">
        <h2>Conta principal do Apex</h2>
        <p class="rc-mute">Os pagamentos dos seus alunos caem na conta principal do Apex. Sai só a taxa do cartão ou do Pix.</p>
    </div>
    @else
    <div class="rc-card">
        <h2>Quanto custa</h2>
        <p class="rc-mute">Sem mensalidade. A taxa sai de cada pagamento. Exemplo com uma mensalidade de R$ 200,00:</p>
        <div class="rc-row"><div><b>Cartão</b><small>taxa de {{ $pct(config('apexpay.card_fee')) }} · previsão de {{ config('apexpay.card_days') }} dias para cair</small></div><div class="r"><b>{{ $net('card') }}</b><small>para você</small></div></div>
        <div class="rc-row"><div><b>Pix</b><small>taxa de {{ $pct(config('apexpay.pix_fee')) }} · cai até o dia seguinte</small></div><div class="r"><b>{{ $net('pix') }}</b><small>para você</small></div></div>
        @if($low('card') > 0 || $low('pix') > 0)
            <p class="rc-mute" style="margin-top:6px;">Cada pagamento tem um custo fixo. Por isso, em mensalidades baixas (até {{ $brl($low('card')) }} no cartão ou {{ $brl($low('pix')) }} no Pix) a taxa pode ficar um pouco maior.</p>
        @endif
    </div>
    @endif

    @if($account?->isLinked())
        <details class="rc-more" @if($errors->has('api_key')) open @endif><summary>Trocar a chave do Asaas</summary>@include('personal.apexpay._link', ['change' => true])</details>
    @endif

    @unless($account?->account_id)
    @php $has = request()->boolean('tenho-conta') || $errors->has('api_key'); @endphp
    {{-- Só interessa a quem já usa o Asaas por fora: aparece quando o cadastro é recusado por isso --}}
    @if($has || session('error') || $errors->has('email'))
    <div class="rc-pick" role="group" aria-label="Você já tem conta no Asaas?">
        <a href="{{ route('personal.apexpay.receiving') }}" class="{{ $has ? '' : 'on' }}"><b>Abrir conta nova</b><small>Nunca usei o Asaas</small></a>
        <a href="{{ route('personal.apexpay.receiving', ['tenho-conta' => 1]) }}" class="{{ $has ? 'on' : '' }}"><b>Já tenho conta no Asaas</b><small>No meu CPF ou CNPJ</small></a>
    </div>
    @endif
    @if($has)
        @include('personal.apexpay._link', ['change' => false])
    @else
    <form method="POST" action="{{ route('personal.apexpay.receiving.store') }}" class="rc-card" x-data="{ doc: @js($doc), go: false }" @submit="go = true">
        @csrf
        <h2>Seus dados</h2>
        <p class="rc-mute">O Asaas é a empresa que processa os pagamentos. Ele vai abrir uma conta no seu nome.</p>
        <div class="rc-grid">
            @foreach($fields as [$name, $label, $default, $type, $auto, $cls])
                <div class="{{ $cls }}">
                    <label class="l" for="rc-{{ $name }}">{{ $label }}</label>
                    <input id="rc-{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $f($name, $default) }}" autocomplete="{{ $auto }}" required>
                    @error($name)<div class="rc-err" role="alert">{{ $message }}</div>@enderror
                </div>
            @endforeach
            <div>
                <label class="l" for="rc-doc">CPF ou CNPJ</label>
                <input id="rc-doc" name="cpf_cnpj" value="{{ $f('cpf_cnpj', $user->cpf) }}" autocomplete="off" maxlength="20" required
                       @input="doc = $event.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '')">
                @error('cpf_cnpj')<div class="rc-err" role="alert">{{ $message }}</div>@enderror
            </div>
            <div x-show="doc.length <= 11">
                <label class="l" for="rc-birth">Data de nascimento</label>
                <input id="rc-birth" name="birth_date" type="date" value="{{ $f('birth_date', $user->birth_date?->format('Y-m-d')) }}" autocomplete="bday">
                @error('birth_date')<div class="rc-err" role="alert">{{ $message }}</div>@enderror
            </div>
            <div x-show="doc.length > 11" x-cloak>
                <label class="l" for="rc-company">Tipo de empresa</label>
                <select id="rc-company" name="company_type">
                    <option value="">Escolha</option>
                    @foreach(\App\Http\Controllers\ReceivingController::COMPANY_TYPES as $k => $v)
                        <option value="{{ $k }}" @selected($f('company_type') === $k)>{{ $v }}</option>
                    @endforeach
                </select>
                @error('company_type')<div class="rc-err" role="alert">{{ $message }}</div>@enderror
            </div>
            <div>
                <label class="l" for="rc-income">Renda ou faturamento por mês (R$)</label>
                <input id="rc-income" name="income" inputmode="decimal" value="{{ $f('income') }}" placeholder="Ex.: 5.000,00" maxlength="15" required>
                @error('income')<div class="rc-err" role="alert">{{ $message }}</div>@enderror
            </div>
            @foreach($address as [$name, $label, $default, $type, $auto, $cls])
                <div class="{{ $cls }}">
                    <label class="l" for="rc-{{ $name }}">{{ $label }}</label>
                    <input id="rc-{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $f($name, $default) }}" autocomplete="{{ $auto }}" required>
                    @error($name)<div class="rc-err" role="alert">{{ $message }}</div>@enderror
                </div>
            @endforeach
        </div>

        <label class="rc-ok">
            <input type="checkbox" name="consent" value="1" required>
            <span>Autorizo o Apex a enviar estes dados ao Asaas para abrir minha conta de recebimento, e aceito as taxas acima.</span>
        </label>
        @error('consent')<div class="rc-err" role="alert">{{ $message }}</div>@enderror
        <button type="submit" class="rc-btn" :disabled="go" x-text="go ? 'Enviando...' : 'Ativar recebimento'">Ativar recebimento</button>
    </form>
    @endif
    @endunless

    <p class="rc-mute" style="margin-top:14px;">Pagamentos processados pelo <a href="https://www.asaas.com" target="_blank" rel="noopener" style="color:#6d28d9;font-weight:600;">Asaas</a>.</p>
</div>
@endsection
