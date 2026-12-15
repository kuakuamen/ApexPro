@extends('layouts.app')
@section('title', 'Antecipações')
@section('theme', 'light')

@section('content')
@php
    $pct = fn ($v) => rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') . '%';
    $dias = fn ($n) => $n === 1 ? '1 dia' : $n . ' dias';
@endphp
@include('personal.apexpay._style')
<div class="wl">
    @include('personal.apexpay._nav', ['current' => 'anticipation'])

    @if($isTest)
        <div class="wl-test">
            @if($real)<b>Ambiente de testes do Asaas.</b> Nenhum dinheiro de verdade é movimentado.
            @else<b>Dados de teste.</b> Os alunos e valores desta tela são inventados. Nenhum dinheiro é movimentado.@endif
        </div>
    @endif

    <h1>Antecipações</h1>
    <p class="wl-mute" style="margin-bottom:16px;">Receba antes o que os alunos já pagaram no cartão.</p>

    <div class="wl-card" id="antecipar">
        <h2>{{ $real ? 'Antecipar' : 'Simular antecipação' }}</h2>
        @if($anticipableTotal > 0 && $allowed === null)
            <p class="wl-mute">Não conseguimos consultar seu limite no Asaas agora. Tente de novo em alguns minutos.</p>
        @elseif($anticipableTotal > 0 && $allowed <= 0)
            <p class="wl-mute">Você não tem limite para antecipar agora. Quem libera o limite é o Asaas, depois de uma análise de crédito.</p>
        @elseif($max > 0)
            <p class="wl-mute">
                Você tem {{ $brl($anticipableTotal) }} no cartão para receber e pode antecipar até <b>{{ $brl($max) }}</b> agora.
                A taxa é de {{ $pct($terms['anticipation_rate']) }} ao mês, proporcional aos dias que faltam.
            </p>
            <form method="GET" action="{{ route('personal.apexpay.anticipation') }}" class="wl-form">
                <input type="text" name="valor" inputmode="decimal" value="{{ $typed }}" placeholder="Ex.: 500,00" aria-label="Quanto você quer antecipar, em reais" required maxlength="15">
                <button type="submit">Simular</button>
            </form>
            @if($error)<div class="wl-err" role="alert">{{ $error }}</div>@endif
        @else
            <p class="wl-mute">Você não tem valores no cartão para antecipar agora.</p>
        @endif

        @if($quote)
            <div class="wl-sum">
                <div><span>Valor antecipado</span><b>{{ $brl($quote->amount()) }}</b></div>
                <div><span>Taxa de antecipação</span><b>- {{ $brl($quote->fee()) }}</b></div>
                <div class="t"><span>Você recebe</span><span>{{ $brl($quote->receives()) }}</span></div>
            </div>
            @if($quote->amount() < $quote->requested)
                <p class="wl-mute" style="margin:8px 0;">Você pediu {{ $brl($quote->requested) }}. A antecipação é por parcela inteira, então entraram as que cabem nesse valor.</p>
            @endif
            @foreach($quote->items as $r)
                <div class="wl-row">
                    <div><b>{{ $r->student }}</b><small>{{ $r->plan }} · cairia em {{ $r->availableOn->format('d/m') }} (faltam {{ $dias($r->daysLeft()) }})</small></div>
                    <div class="r"><b>{{ $brl($r->net()) }}</b><small>taxa {{ $brl($r->anticipationFee()) }}</small></div>
                </div>
            @endforeach
            @if($quote->needDocuments > 0)
                <p class="wl-mute" style="margin-top:10px;">{{ $quote->needDocuments === 1 ? '1 parcela ficou' : $quote->needDocuments . ' parcelas ficaram' }} de fora porque o Asaas pede nota fiscal ou contrato.</p>
            @endif
            @if($real)
                <form method="POST" action="{{ route('personal.apexpay.anticipate') }}" x-data="{ go: false }" @submit="go = true" style="margin-top:14px;">
                    @csrf
                    @foreach($quote->items as $r)<input type="hidden" name="ids[]" value="{{ $r->id }}">@endforeach
                    <input type="hidden" name="fee" value="{{ $quote->fee() }}">
                    <label style="display:flex;gap:10px;align-items:flex-start;font-size:14px;line-height:1.5;">
                        <input type="checkbox" name="agree" value="1" required style="width:19px;height:19px;flex-shrink:0;margin-top:1px;accent-color:#7c3aed;">
                        <span>Concordo em pagar {{ $brl($quote->fee()) }} de taxa para receber {{ $brl($quote->receives()) }} antes.</span>
                    </label>
                    <div class="wl-form"><button type="submit" :disabled="go" x-text="go ? 'Enviando...' : 'Pedir antecipação'">Pedir antecipação</button></div>
                </form>
                <p class="wl-mute" style="margin-top:10px;">O Asaas analisa o pedido e pode negar.@unless($quote->exact) A taxa desta tela é uma estimativa.@endunless</p>
            @else
                <p class="wl-mute" style="margin-top:10px;">Isto é só uma simulação com dados de teste.</p>
            @endif
        @endif
        @error('agree')<div class="wl-err" role="alert">{{ $message }}</div>@enderror

        @if($asked->isNotEmpty())
            <h2 style="margin-top:18px;">Seus pedidos</h2>
            @foreach($asked as $a)
                <div class="wl-row">
                    <div>
                        <b>{{ ['PENDING' => 'Em análise', 'SCHEDULED' => 'Agendado', 'DENIED' => 'Negado', 'CANCELLED' => 'Cancelado'][$a->status] ?? 'Pago' }}</b>
                        <small>pedido em {{ $a->created_at->setTimezone('America/Sao_Paulo')->format('d/m') }}@if($a->denial) · {{ $a->denial }}@endif</small>
                    </div>
                    <div class="r"><b>{{ $brl((int) round(($a->amount - $a->fee) * 100)) }}</b><small>taxa {{ $brl((int) round($a->fee * 100)) }}</small></div>
                </div>
            @endforeach
        @endif
    </div>
</div>
@endsection
