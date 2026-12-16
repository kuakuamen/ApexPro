@extends('layouts.app')
@section('title', 'Apex Pay')
@section('theme', 'light')

@section('content')
@php
    $pct = fn ($v) => rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') . '%';
    $forma = fn ($r) => $r->method === 'card' ? 'Cartão' : 'Pix';
@endphp
@include('personal.apexpay._style')
<div class="wl">
    @include('personal.apexpay._nav', ['current' => 'index'])

    @if($isTest)
        <div class="wl-test">
            @if($real)<b>Ambiente de testes.</b> Nenhum dinheiro de verdade é movimentado.
            @else<b>Dados de teste.</b> Os alunos e valores desta tela são inventados. Nenhum dinheiro é movimentado.@endif
        </div>
    @endif

    <h1>Visão geral</h1>
    <p class="wl-mute">O que os alunos pagaram pelo app, já com a taxa descontada.</p>

    @if($real && $canReceive && $account?->status !== 'approved')
        <div class="wl-card" style="margin-top:16px;">
            <h2>{{ $account ? 'Sua conta de recebimento ainda não está liberada' : 'Receba dos alunos pelo app' }}</h2>
            <p class="wl-mute">{{ $account ? 'Seu cadastro está em análise.' : 'Cartão e Pix, com baixa automática na mensalidade.' }}</p>
            <div class="wl-form"><a class="wl-btn" href="{{ route('personal.apexpay.receiving') }}">{{ $account ? 'Ver situação' : 'Ativar recebimento' }}</a></div>
        </div>
    @endif
    @if($resubscribe->isNotEmpty())
        <div class="wl-test" style="margin:16px 0 0;">
            <b>Cartão parado depois de mudança no plano:</b> {{ $resubscribe->map(fn ($c) => $c->student?->name)->filter()->join(', ', ' e ') }}.
            Peça para assinar de novo em <a class="wl-link" href="{{ route('personal.apexpay.recurring') }}">Recorrências</a>.
        </div>
    @endif

    @if($max > 0)
        <div class="wl-strip">
            <div><b>Você pode antecipar até {{ $brl($max) }}</b>Receba antes o que já foi pago no cartão.</div>
            <a href="{{ route('personal.apexpay.anticipation') }}">Simular agora</a>
        </div>
    @endif

    <div class="wl-grid">
        <div class="wl-card wl-hero">
            <div class="wl-l">Saldo disponível</div>
            <div class="wl-v">{{ $availableTotal === null ? '—' : $brl($availableTotal) }}</div>
            <div class="wl-mute">{{ $availableTotal === null ? 'Não conseguimos ver seu saldo agora. Tente de novo em alguns minutos.' : 'Já pode ser sacado.' }}</div>
            @if($real && $canReceive && $account?->canCharge())
                <a href="{{ route('personal.apexpay.withdrawals') }}" style="display:inline-block;margin-top:14px;background:#fff;color:#4c1d95;font-weight:700;font-size:14px;border-radius:12px;padding:10px 22px;text-decoration:none;">Sacar</a>
            @endif
        </div>
        <div class="wl-card">
            <div class="wl-l">Saldo futuro</div>
            <div class="wl-v">{{ $brl($futureTotal) }}</div>
            <div class="wl-mute">Previsão. Pode mudar se um aluno pedir reembolso.</div>
        </div>
    </div>

    <div class="wl-card" style="display:flex;align-items:center;gap:14px;margin-bottom:14px;">
        <div style="flex:1;min-width:0;">
            <h2>Recorrências</h2>
            <p class="wl-mute">{{ $recurring === 0 ? 'Nenhum aluno no cartão automático ainda.' : ($recurring === 1 ? '1 aluno no cartão automático.' : $recurring . ' alunos no cartão automático.') }}@if($pastDue > 0) <b style="color:#be123c;">{{ $pastDue }} com cartão recusado.</b>@endif</p>
        </div>
        <a class="wl-link" href="{{ route('personal.apexpay.recurring') }}">Ver todas</a>
    </div>

    <div class="wl-grid">
        @foreach([['A receber', $future, 'Nenhum valor a receber.', 'cai em'], [$real ? 'Liberados nos últimos 30 dias' : 'Já disponível', $available, 'Nenhum valor disponível.', 'disponível desde']] as [$titulo, $lista, $vazio, $quando])
            <div class="wl-card">
                <h2>{{ $titulo }}</h2>
                @forelse($lista as $r)
                    <div class="wl-row">
                        <div><b>{{ $r->student }}</b><small>{{ $forma($r) }} · {{ $quando }} {{ $r->availableOn->format('d/m') }}{{ in_array($r->anticipation, \App\Models\Anticipation::OPEN, true) ? ' · antecipação em análise' : '' }}</small></div>
                        <div class="r"><b>{{ $brl($r->net()) }}</b><small>de {{ $brl($r->gross) }}</small></div>
                    </div>
                @empty
                    <p class="wl-mute">{{ $vazio }}</p>
                @endforelse
            </div>
        @endforeach
    </div>

    @unless($account?->isMain())
    <div class="wl-card">
        <h2>Prazos e taxas</h2>
        <div class="wl-row"><div><b>Cartão</b><small>disponível em {{ $terms['card_days'] }} dias</small></div><div class="r"><b>{{ $pct(config('apexpay.card_fee')) }}</b></div></div>
        <div class="wl-row"><div><b>Pix</b><small>disponível no dia seguinte</small></div><div class="r"><b>{{ $pct(config('apexpay.pix_fee')) }}</b></div></div>
    </div>
    @endunless
</div>
@endsection
