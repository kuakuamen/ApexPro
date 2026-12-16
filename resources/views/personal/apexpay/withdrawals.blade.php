@extends('layouts.app')
@section('title', 'Saques')
@section('theme', 'light')

@section('content')
@php
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $cor = fn ($w) => match (true) { $w->status === 'DONE' => 'ok', in_array($w->status, ['FAILED', 'BLOCKED'], true) => 'bad', $w->status === 'CANCELLED' => '', default => 'wait' };
    $dest = $info && $payout ? \App\Models\Withdrawal::destinationLabel($payout, $info) : '';
    $to = old('to', $payout['to'] ?? 'pix');
    $fields = [['bank', 'Código do banco', 'Ex.: 748', 3], ['agency', 'Agência, sem dígito', '', 5], ['account', 'Conta, sem dígito', '', 15], ['digit', 'Dígito da conta', '', 1]];
@endphp
@include('personal.apexpay._style')
<style>
    .sq label.l { display: block; font-size: 13px; font-weight: 600; margin: 14px 0 5px; }
    .sq input[type=text], .sq input[type=password], .sq select { width: 100%; border: 1px solid #d4d4de; border-radius: 12px; padding: 11px 14px; font-size: 16px; color: #14141c; background: #fff; }
    .sq-val { display: flex; gap: 10px; } .sq-val input { flex: 1; min-width: 0; }
    .sq-val .sq-go { border: 0; background: #fff; color: #4c1d95; border-radius: 12px; padding: 0 26px; font-size: 16px; font-weight: 800; white-space: nowrap; cursor: pointer; } .sq-go:disabled { opacity: .7; }
    .sq-dest { margin-top: 14px; font-size: 13.5px; color: #ddd6fe; } .sq-dest b { color: #fff; } .sq-dest a { color: #fff; text-decoration: underline; margin-left: 6px; }
    .sq-to { display: flex; gap: 12px; align-items: flex-start; border: 1px solid #e4e4ee; border-radius: 14px; padding: 12px 14px; margin-top: 8px; cursor: pointer; }
    .sq-to input { width: 18px; height: 18px; margin-top: 2px; accent-color: #7c3aed; flex-shrink: 0; }
    .sq-to b { display: block; font-size: 14.5px; } .sq-to small { font-size: 12.5px; color: #6b6b7b; }
    .sq-bank { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 12px; }
</style>
<div class="wl sq">
    @include('personal.apexpay._nav', ['current' => 'withdrawals'])

    @if($isTest)
        <div class="wl-test"><b>Ambiente de testes.</b> Nenhum dinheiro de verdade é movimentado.</div>
    @endif

    <h1>Saques</h1>
    <p class="wl-mute">Mande o saldo disponível para a sua conta no banco.</p>

    @if(session('error'))<div class="wl-err" role="alert">{{ session('error') }}</div>@endif

    @if($info && $info['allowed'] && ! $editing && ! $waiting && $balance >= 100)
        <form method="POST" action="{{ route('personal.apexpay.withdrawals.store') }}" x-data="{ go: false }" @submit="go = true">
            @csrf
            <input type="hidden" name="reference" value="{{ $reference }}">
            <div class="wl-card wl-hero" style="margin:16px 0 14px;">
                <div class="wl-l">Saldo disponível</div>
                <div class="wl-v">{{ $brl($balance / 100) }}</div>
                <label class="l" for="sq-v">Quanto você quer sacar (R$)</label>
                <div class="sq-val">
                    <input id="sq-v" type="text" name="amount" inputmode="decimal" value="{{ old('amount', number_format($balance / 100, 2, ',', '.')) }}" maxlength="15" autocomplete="off" required>
                    <button type="submit" class="sq-go" :disabled="go" x-text="go ? 'Enviando...' : 'Sacar'">Sacar</button>
                </div>
                @error('cents')<div class="wl-err" role="alert">{{ $message }}</div>@enderror
                <div class="sq-dest">Vai para: <b>{{ $dest }}</b> <a href="{{ route('personal.apexpay.withdrawals', ['trocar' => 1]) }}">Trocar</a></div>
            </div>
            @if($info['fee'] !== null)
                <p class="wl-mute">{{ $info['free'] > 0 ? "Você tem {$info['free']} saques grátis por mês. Depois, " . $brl($info['fee']) . ' cada.' : $brl($info['fee']) . ' por saque.' }}</p>
            @endif
        </form>
    @else
        <div class="wl-card wl-hero" style="margin:16px 0 14px;">
            <div class="wl-l">Saldo disponível</div>
            <div class="wl-v">{{ $balance === null ? '—' : $brl($balance / 100) }}</div>
            <div class="wl-mute">{{ $problem ?? 'Pagamentos no cartão entram aqui quando são liberados.' }}</div>
        </div>

        @if(! $account?->canCharge())
            <div class="wl-card">
                <h2>Sua conta de recebimento ainda não está liberada</h2>
                <div class="wl-form"><a class="wl-btn" href="{{ route('personal.apexpay.receiving') }}">Ir para Conta</a></div>
            </div>
        @elseif($info && ! $info['allowed'])
            <div class="wl-card">
                <h2>O saque ainda não está liberado</h2>
                <p class="wl-mute">Seu dinheiro está guardado. Em caso de dúvida, fale com o suporte do Apex.</p>
            </div>
        @elseif($waiting)
            <div class="wl-card">
                <h2>Estamos conferindo seu último saque</h2>
                <p class="wl-mute">Para o dinheiro não sair duas vezes, um novo saque só abre depois que soubermos o resultado.</p>
            </div>
        @elseif($info && $editing)
            <form method="POST" action="{{ route('personal.apexpay.withdrawals.destination') }}" class="wl-card" x-data="{ to: @js($to), kt: @js(old('key_type', $payout['key_type'] ?? 'EMAIL')), go: false }" @submit="go = true">
                @csrf
                <h2>Para onde vai o dinheiro</h2>
                <p class="wl-mute">{{ $payout ? "Hoje vai para: {$dest}. Escolha o novo destino." : 'Você preenche uma vez só. Depois é só clicar em Sacar.' }}</p>
                <label class="sq-to"><input type="radio" name="to" value="pix" x-model="to" @checked($to === 'pix')><span><b>Pix na chave {{ $info['doc_type'] }} {{ $info['doc_masked'] }}</b><small>Essa chave precisa estar cadastrada no seu banco.</small></span></label>
                <label class="sq-to"><input type="radio" name="to" value="key" x-model="to" @checked($to === 'key')><span><b>Outra chave Pix</b><small>E-mail, celular ou aleatória, no nome de {{ $info['name'] }}</small></span></label>
                <label class="sq-to"><input type="radio" name="to" value="bank" x-model="to" @checked($to === 'bank')><span><b>Conta no banco</b><small>No nome de {{ $info['name'] }}</small></span></label>
                @error('to')<div class="wl-err" role="alert">{{ $message }}</div>@enderror

                <div x-show="to === 'key'" x-cloak>
                    <label class="l" for="sq-kt">Tipo da chave</label>
                    <select id="sq-kt" name="key_type" x-model="kt">
                        @foreach(['EMAIL' => 'E-mail', 'PHONE' => 'Celular', 'EVP' => 'Aleatória'] as $k => $l)
                            <option value="{{ $k }}" @selected(old('key_type', $payout['key_type'] ?? 'EMAIL') === $k)>{{ $l }}</option>
                        @endforeach
                    </select>
                    <label class="l" for="sq-key">Chave Pix</label>
                    <input id="sq-key" type="text" name="key" value="{{ old('key') }}" maxlength="77" autocomplete="off" spellcheck="false" :inputmode="kt === 'PHONE' ? 'tel' : (kt === 'EMAIL' ? 'email' : 'text')" :placeholder="kt === 'PHONE' ? '45 99999-0000' : (kt === 'EMAIL' ? 'voce@email.com' : 'Cole a chave do seu banco')" :required="to === 'key'">
                    @error('key')<div class="wl-err" role="alert">{{ $message }}</div>@enderror
                </div>

                <div class="sq-bank" x-show="to === 'bank'" x-cloak>
                    @foreach($fields as [$n, $l, $ph, $max])
                        <div>
                            <label class="l" for="sq-{{ $n }}">{{ $l }}</label>
                            <input id="sq-{{ $n }}" type="text" name="{{ $n }}" value="{{ old($n) }}" placeholder="{{ $ph }}" maxlength="{{ $max }}" autocomplete="off" :required="to === 'bank'">
                            @error($n)<div class="wl-err" role="alert">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                    <div style="grid-column:1/-1;">
                        <label class="l" for="sq-type">Tipo de conta</label>
                        <select id="sq-type" name="type">
                            <option value="CONTA_CORRENTE">Corrente ou de pagamento</option>
                            <option value="CONTA_POUPANCA" @selected(old('type') === 'CONTA_POUPANCA')>Poupança</option>
                        </select>
                    </div>
                </div>

                <label class="l" for="sq-p">Sua senha do Apex</label>
                <input id="sq-p" type="password" name="password" autocomplete="current-password" required>
                @error('password')<div class="wl-err" role="alert">{{ $message }}</div>@enderror
                <div class="wl-form"><button type="submit" :disabled="go" x-text="go ? 'Salvando...' : 'Salvar'">Salvar</button>@if($payout) <a class="wl-link" style="margin-left:14px;" href="{{ route('personal.apexpay.withdrawals') }}">Cancelar</a>@endif</div>
            </form>
        @elseif($info)
            <div class="wl-card"><p class="wl-mute">Você ainda não tem saldo para sacar.</p><p style="font-size:14px;margin-top:8px;">Quando tiver, vai para: <b>{{ $dest }}</b> <a class="wl-link" style="margin-left:6px;" href="{{ route('personal.apexpay.withdrawals', ['trocar' => 1]) }}">Trocar</a></p></div>
        @endif
    @endif

    @if($list->isNotEmpty())
        <div class="wl-card" style="margin-top:14px;">
            <h2>Seus saques</h2>
            @foreach($list as $w)
                <div class="wl-row">
                    <div>
                        <b>{{ $brl($w->amount) }}</b>
                        <small>{{ $w->created_at->copy()->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i') }} · {{ $w->destination }}</small>
                        @if($w->fail_reason)
                            <small>{{ $w->fail_reason }}</small>
                        @endif
                    </div>
                    <div class="r">
                        <span class="wl-pill {{ $cor($w) }}">{{ $w->label() }}</span>
                        @if($w->receipt_url)
                            <small><a class="wl-link" href="{{ $w->receipt_url }}" target="_blank" rel="noopener">Comprovante</a></small>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
