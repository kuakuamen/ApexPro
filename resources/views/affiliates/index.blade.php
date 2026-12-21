@extends('layouts.app')
@section('title', 'Afiliados')
@section('theme', 'light')

@section('content')
@include('affiliates._style')
@php
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $pct = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',') . '%';
    $subStatus = function ($user) {
        $s = $user?->professionalSubscription;
        if (! $s) return ['Sem assinatura', ''];
        if ($s->status === 'active' && $s->trial_ends_at && $s->trial_ends_at->isFuture()) return ['Em teste grátis', 'blue'];
        return match ($s->status) {
            'active' => ['Assinatura ativa', 'ok'],
            'pending' => ['Aguardando pagamento', 'wait'],
            'overdue' => ['Pagamento em atraso', 'bad'],
            'cancelled' => [$s->expires_at && $s->expires_at->isFuture() ? 'Cancelou (acesso até ' . $s->expires_at->format('d/m') . ')' : 'Cancelada', 'bad'],
            'suspended' => ['Suspensa', 'bad'],
            default => [ucfirst($s->status), ''],
        };
    };
    $commPill = ['a_liberar' => 'wait', 'disponivel' => 'blue', 'pago' => 'ok', 'cancelado' => 'bad'];
    $medal = [1 => '🥇', 2 => '🥈', 3 => '🥉'];
@endphp
<div class="af">
    <span class="apx-eyebrow">Indique e ganhe</span>
    <h1>Afiliados</h1>
    <p class="af-mute">
        Você ganha <b>{{ $pct($affiliate->commission_percent) }}</b> de todas as mensalidades pagas por quem você indicou.
        Quem assina com seu cupom ganha <b>{{ $pct($affiliate->discount_percent) }}</b> de desconto na primeira mensalidade.
        @if($affiliate->type === 'parceiro')<span class="af-pill blue" style="margin-left:4px;">Parceiro</span>@endif
        @if($affiliate->status !== 'ativo')<span class="af-pill bad" style="margin-left:4px;">Pausado</span>@endif
    </p>

    <div class="af-hero" style="margin-top:16px;">
        <h2 style="color:#fff;">Compartilhe e ganhe</h2>
        <p class="af-mute">Mande o cupom ou o link para outros personais. A venda fica ligada a você na hora da assinatura.</p>
        <div class="af-share">
            <div class="af-box">
                <small>Seu cupom</small>
                <div class="code"><span id="af-code">{{ $affiliate->code }}</span><button type="button" class="af-copy" data-copy="{{ $affiliate->code }}">Copiar</button></div>
                <details class="af-edit" @if($errors->code->any()) open @endif>
                    <summary>Trocar cupom</summary>
                    <form method="POST" action="{{ route('affiliates.code.update') }}">
                        @csrf
                        @method('PATCH')
                        <div class="row">
                            <input type="text" name="code" value="{{ old('code', $affiliate->code) }}" maxlength="20" required autocomplete="off" aria-label="Novo cupom">
                            <button type="submit" class="af-copy">Salvar</button>
                        </div>
                        @if($errors->code->any())<div class="err">{{ $errors->code->first('code') }}</div>@endif
                        <div class="hint">Só letras e números. O cupom e o link antigos param de valer, e quem já assinou continua sendo seu indicado.</div>
                    </form>
                </details>
            </div>
            <div class="af-box">
                <small>Seu link de indicação</small>
                <div class="code"><span class="url" id="af-link">{{ $link }}</span><button type="button" class="af-copy" data-copy="{{ $link }}">Copiar</button></div>
            </div>
        </div>
    </div>

    <div class="af-grid">
        <div class="af-card"><div class="af-l">Total ganho</div><div class="af-v">{{ $brl($totals['ganho']) }}</div><div class="af-mute">Só com indicação</div></div>
        <div class="af-card"><div class="af-l">A liberar</div><div class="af-v">{{ $brl($totals['a_liberar']) }}</div><div class="af-mute">Fica disponível {{ $holdDays }} dias após o pagamento</div></div>
        <div class="af-card"><div class="af-l">Disponível</div><div class="af-v" style="color:#4338ca;">{{ $brl($totals['disponivel']) }}</div><div class="af-mute">Aguardando repasse</div></div>
        <div class="af-card"><div class="af-l">Já pago</div><div class="af-v" style="color:#166534;">{{ $brl($totals['pago']) }}</div><div class="af-mute">Repassado para você</div></div>
    </div>

    <div class="af-card" style="margin-bottom:14px;" id="termos">
        <div style="display:flex;align-items:flex-start;gap:12px;flex-wrap:wrap;">
            <div style="flex:1;min-width:220px;">
                <h2>Termos e taxas</h2>
                <p class="af-mute">@if($affiliate->terms_accepted_at)Você aceitou a versão {{ $affiliate->terms_version ?? '1.0' }} em {{ $affiliate->terms_accepted_at->format('d/m/Y') }} às {{ $affiliate->terms_accepted_at->format('H:i') }}.@else Cadastro feito pelo Apex.@endif</p>
            </div>
            <a href="{{ route('affiliates.terms') }}" class="af-link">Ler os termos completos</a>
        </div>
        <div class="af-sum">
            <div><b>{{ $pct($affiliate->commission_percent) }}</b>de todas as mensalidades do indicado</div>
            <div><b>{{ $pct($affiliate->discount_percent) }}</b>de desconto só na 1ª cobrança dele</div>
            <div><b>{{ $holdDays }} dias</b>a liberar antes do repasse</div>
            <div><b>R$ 0</b>sem taxa para participar</div>
        </div>
    </div>

    <div class="af-two">
        <div style="display:flex;flex-direction:column;gap:14px;">
            <div class="af-card">
                <h2>Seus indicados <span class="af-mute" style="font-weight:600;">({{ $referrals->count() }})</span></h2>
                @forelse($referrals as $r)
                    @php [$label, $cls] = $subStatus($r->referredUser); @endphp
                    <div class="af-row">
                        <div><b>{{ $r->referredUser?->name ?? 'Conta removida' }}</b><small>Desde {{ $r->created_at->format('d/m/Y') }} · pelo {{ $r->source === 'link' ? 'link' : 'cupom' }}</small></div>
                        <div class="r"><span class="af-pill {{ $cls }}">{{ $label }}</span><small style="margin-top:4px;">{{ $brl($r->earned ?? 0) }} ganhos</small></div>
                    </div>
                @empty
                    <p class="af-mute" style="margin-top:6px;">Ninguém assinou com seu cupom ainda. Compartilhe o cupom ou o link acima.</p>
                @endforelse
            </div>

            <div class="af-card">
                <h2>Últimas comissões</h2>
                @forelse($commissions as $c)
                    <div class="af-row">
                        <div><b>{{ $c->referredUser?->name ?? 'Indicado' }}</b><small>Mensalidade de {{ $brl($c->payment_value) }} · {{ $c->payment_confirmed_at?->format('d/m/Y') }}
                            @if($c->status === 'a_liberar') · libera em {{ $c->release_at?->format('d/m/Y') }}@endif</small></div>
                        <div class="r"><b>{{ $brl($c->amount) }}</b><span class="af-pill {{ $commPill[$c->status] ?? '' }}">{{ $c->statusLabel() }}</span></div>
                    </div>
                @empty
                    <p class="af-mute" style="margin-top:6px;">As comissões aparecem aqui quando um indicado paga a mensalidade.</p>
                @endforelse
            </div>

            <div class="af-card">
                <h2>Seus recibos</h2>
                @forelse($payouts as $p)
                    <div class="af-row">
                        <div><b>Recibo nº {{ $p->number }}</b><small>Pix em {{ $p->paid_at->format('d/m/Y') }} · {{ $p->commissions_count }} {{ $p->commissions_count === 1 ? 'comissão' : 'comissões' }}</small></div>
                        <div class="r"><b>{{ $brl($p->total) }}</b><a href="{{ route('affiliates.receipt', $p) }}" class="af-pill" style="text-decoration:none;margin-top:4px;">Baixar PDF</a></div>
                    </div>
                @empty
                    <p class="af-mute" style="margin-top:6px;">Quando o Apex fizer o Pix das suas comissões, o recibo aparece aqui.</p>
                @endforelse
            </div>
        </div>

        <div class="af-card">
            <h2>Ranking dos afiliados 🏆</h2>
            <p class="af-mute">Quem mais faturou com indicação. Mostramos só o primeiro nome.</p>
            @forelse($ranking['top'] as $row)
                <div class="af-rank {{ $row['affiliate_id'] === $affiliate->id ? 'me' : '' }}">
                    <span class="pos" style="{{ isset($medal[$row['position']]) ? 'font-size:20px;' : '' }}">{{ $medal[$row['position']] ?? $row['position'] . 'º' }}</span>
                    <span class="nm">{{ $row['name'] }}{{ $row['affiliate_id'] === $affiliate->id ? ' (você)' : '' }}</span>
                    <b>{{ $brl($row['total']) }}</b>
                </div>
            @empty
                <p class="af-mute" style="margin-top:6px;">O ranking começa com as primeiras comissões.</p>
            @endforelse
            <div class="af-card" style="margin-top:14px;background:#faf8ff;border-color:#ede9fe;">
                @if($ranking['me'])
                    <b>Sua posição: {{ $ranking['me']['position'] }}º de {{ $ranking['count'] }}</b>
                    <p class="af-mute">{{ $brl($ranking['me']['total']) }} com indicação.</p>
                @else
                    <b>Você ainda não está no ranking</b>
                    <p class="af-mute">Entra assim que a primeira pessoa indicada pagar.</p>
                @endif
            </div>
        </div>
    </div>
</div>
<script>
    document.querySelectorAll(".af-copy[data-copy]").forEach(function (btn) {
        btn.addEventListener('click', function () {
            var text = btn.getAttribute('data-copy');
            var done = function () { var t = btn.textContent; btn.textContent = 'Copiado!'; setTimeout(function () { btn.textContent = t; }, 1600); };
            if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(text).then(done); return; }
            var ta = document.createElement('textarea'); ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
            document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); done(); } catch (e) {} document.body.removeChild(ta);
        });
    });
</script>
@endsection
