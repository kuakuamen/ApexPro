@extends('layouts.app')
@section('title', 'Carteira')
@section('theme', 'light')

@section('content')
@php
    $pct = fn ($v) => rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') . '%';
    $forma = fn ($r) => $r->method === 'card' ? 'Cartão' : 'Pix';
    $dias = fn ($n) => $n === 1 ? '1 dia' : $n . ' dias';
@endphp
<style>
    .wl { --line: #ececf3; --mute: #6b6b80; padding: 14px 0 30px; color: #14141c; }
    .wl h1 { font-size: 28px; font-weight: 800; margin: 4px 0; }
    .wl h2 { font-size: 16.5px; font-weight: 700; margin-bottom: 4px; }
    .wl-mute { color: var(--mute); font-size: 13.5px; line-height: 1.5; }
    .wl-test { background: #fffbeb; border: 1px solid #fde68a; color: #854d0e; border-radius: 12px; padding: 10px 14px; font-size: 13.5px; margin-bottom: 16px; }
    .wl-card { background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 18px 20px; box-shadow: 0 1px 2px rgba(20, 20, 40, .03); min-width: 0; }
    .wl-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin: 16px 0 14px; align-items: start; }
    .wl-l { font-size: 13px; font-weight: 600; color: var(--mute); }
    .wl-v { font-size: 31px; font-weight: 800; letter-spacing: -.02em; margin: 6px 0; }
    .wl-hero { background: linear-gradient(135deg, #0f172a, #312e81 60%, #6d28d9); border: 0; color: #fff; }
    .wl-hero .wl-l, .wl-hero .wl-mute { color: #c7d2fe; }
    .wl-row { display: flex; align-items: center; gap: 12px; padding: 11px 0; border-top: 1px solid #f3f3f8; }
    .wl-row > div:first-child { flex: 1; min-width: 0; }
    .wl-row b { display: block; font-size: 14px; font-weight: 600; }
    .wl-row small { display: block; font-size: 12.5px; color: var(--mute); }
    .wl-row .r { text-align: right; white-space: nowrap; }
    .wl-form { display: flex; gap: 10px; margin-top: 14px; flex-wrap: wrap; }
    .wl-form input { flex: 1; min-width: 150px; border: 1px solid #d4d4de; border-radius: 12px; padding: 11px 14px; font-size: 16px; color: #14141c; background: #fff; }
    .wl-form button, .wl-btn { text-decoration: none; border: 0; border-radius: 12px; padding: 11px 20px; font-size: 14.5px; font-weight: 700; color: #fff; background: #7c3aed; cursor: pointer; }
    .wl-form button:hover { background: #6d28d9; }
    .wl-err { color: #be123c; font-size: 13.5px; font-weight: 600; margin-top: 8px; }
    .wl-sum { background: #f5f3ff; border: 1px solid #ddd6fe; border-radius: 14px; padding: 14px 16px; margin: 16px 0 6px; }
    .wl-sum div { display: flex; justify-content: space-between; gap: 12px; font-size: 14px; padding: 4px 0; }
    .wl-sum .t { font-size: 18px; font-weight: 800; color: #5b21b6; border-top: 1px solid #ddd6fe; margin-top: 6px; padding-top: 10px; }
    @media (max-width: 800px) { .wl-grid { grid-template-columns: 1fr; } .wl h1 { font-size: 23px; } }
</style>

<div class="wl">
    @include('personal.financial._nav', ['activeTab' => 'wallet', 'light' => true])

    @if($isTest)
        <div class="wl-test">
            @if($real)<b>Ambiente de testes do Asaas.</b> Nenhum dinheiro de verdade é movimentado.
            @else<b>Dados de teste.</b> Os alunos e valores desta tela são inventados. Nenhum dinheiro é movimentado.@endif
        </div>
    @endif

    <h1>Carteira</h1>
    <p class="wl-mute">O que os alunos pagaram pelo app, já com a taxa descontada.</p>

    @if($real && $canReceive && $account?->status !== 'approved')
        <div class="wl-card" style="margin-top:16px;">
            <h2>{{ $account ? 'Sua conta de recebimento ainda não está liberada' : 'Receba dos alunos pelo app' }}</h2>
            <p class="wl-mute">{{ $account ? 'Falta o Asaas aprovar seu cadastro.' : 'Cartão e Pix, com baixa automática na mensalidade.' }}</p>
            <div class="wl-form"><a class="wl-btn" href="{{ route('personal.financial.receiving') }}">{{ $account ? 'Ver situação' : 'Ativar recebimento' }}</a></div>
        </div>
    @endif
    @if($resubscribe->isNotEmpty())
        <div class="wl-test" style="margin:16px 0 0;">
            <b>Cartão parado depois de mudança no plano:</b> {{ $resubscribe->map(fn ($c) => $c->student?->name)->filter()->join(', ', ' e ') }}.
            Peça para assinar de novo no app, em Perfil › Financeiro.
        </div>
    @endif

    <div class="wl-grid">
        <div class="wl-card wl-hero">
            <div class="wl-l">Saldo disponível</div>
            <div class="wl-v">{{ $availableTotal === null ? '—' : $brl($availableTotal) }}</div>
            <div class="wl-mute">{{ $availableTotal === null ? 'O Asaas não respondeu agora. Tente de novo em alguns minutos.' : ($real ? 'Para sacar, entre na sua conta no Asaas.' : 'Já pode ser sacado.') }}</div>
        </div>
        <div class="wl-card">
            <div class="wl-l">Saldo futuro</div>
            <div class="wl-v">{{ $brl($futureTotal) }}</div>
            <div class="wl-mute">Previsão. Pode mudar se um aluno pedir reembolso.</div>
        </div>
    </div>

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
            <form method="GET" action="{{ route('personal.financial.wallet') }}#antecipar" class="wl-form">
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
                <form method="POST" action="{{ route('personal.financial.wallet.anticipate') }}" x-data="{ go: false }" @submit="go = true" style="margin-top:14px;">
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

    <div class="wl-card">
        <h2>Prazos e taxas</h2>
        <div class="wl-row"><div><b>Cartão</b><small>disponível em {{ $terms['card_days'] }} dias</small></div><div class="r"><b>{{ $pct(config('apexpay.card_fee')) }}</b></div></div>
        <div class="wl-row"><div><b>Pix</b><small>disponível no dia seguinte</small></div><div class="r"><b>{{ $pct(config('apexpay.pix_fee')) }}</b></div></div>
    </div>
</div>
@endsection
