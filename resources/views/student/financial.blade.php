@extends('layouts.app')

@section('content')
@php
    use App\Support\StIcon;
    use App\Support\StudentContext;
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $today = \Illuminate\Support\Carbon::today();
    $metodo = fn ($m) => ['pix' => 'Pix', 'cartao' => 'Cartão', 'card' => 'Cartão', 'dinheiro' => 'Dinheiro', 'cash' => 'Dinheiro'][$m] ?? null;
@endphp

<div class="st">
    <div class="st-row">
        <a href="{{ route('student.profile') }}" class="st-back" aria-label="Voltar para o perfil">{!! StIcon::svg('arrow-left') !!}</a>
        <div>
            <h1 class="st-h1">Financeiro</h1>
            <div class="st-sub">Seu plano e seus pagamentos</div>
        </div>
    </div>

    @if($returned)
        <div class="st-card"><div class="st-row-title">Recebemos seu pedido ✅</div><div class="st-row-sub" style="margin-top:4px;">A confirmação do pagamento pode levar alguns minutos para aparecer aqui.</div></div>
    @endif

    {{-- Quem acabou de se cadastrar pelo link e foi pagar volta por aqui, sem passar pela tela de cadastro concluído --}}
    @if(\App\Support\SignupWhatsapp::recent() && ($whats = \App\Support\SignupWhatsapp::link(auth()->user(), $plans->first()?->personal ?? $professional, $plans->first())))
        <div class="st-card">
            <div class="st-row-title">Avise {{ StudentContext::firstName($plans->first()?->personal ?? $professional) }} do seu cadastro</div>
            <div class="st-row-sub" style="margin-top:4px;">A mensagem já vai pronta com o resumo do seu plano. É só enviar.</div>
            <a href="{{ $whats }}" target="_blank" rel="noopener" class="st-btn" style="margin-top:12px;background:#128c4a;color:#fff;">Enviar pelo WhatsApp</a>
        </div>
    @endif

    @if($access && ! collect($app)->pluck('charge')->filter()->count())
        @include('student._pay', ['access' => $access, 'banner' => true])
    @endif

    @forelse($plans as $sp)
        @php
            $done = $sp->isFinished();
            $late = ! $done && ($sp->status === 'suspended' || ($sp->due_date && $sp->due_date->lt($today)));
            $dueToday = ! $late && ! $sp->inLastCycle() && $sp->due_date?->isSameDay($today);
            [$tone, $label] = $done ? ['r', 'Terminou'] : ($late ? ['r', 'Atrasado'] : ($dueToday ? ['o', 'Vence hoje'] : ['g', 'Em dia']));
            $cada = $sp->periodText();
        @endphp
        <div class="st-card">
            <div class="st-row" style="align-items:flex-start;">
                <div style="flex:1;min-width:0;">
                    <div class="st-eyebrow">Meu plano</div>
                    <div class="st-row-title" style="font-size:18px;margin-top:4px;">{{ $sp->financialPlan?->name ?? 'Plano' }}</div>
                </div>
                <span class="st-pill {{ $tone }}">{{ $label }}</span>
            </div>
            <div style="margin:10px 0 8px;"><b style="font-size:28px;font-weight:800;">{{ $brl($sp->amount()) }}</b> <span class="st-mut" style="font-size:14px;">{{ $cada }}</span></div>
            @foreach([
                ['calendar', 'Início', $sp->start_date?->format('d/m/Y') ?? '—'],
                ['clock', $done ? 'Terminou em' : ($sp->inLastCycle() ? 'Termina em' : ($late ? 'Venceu em' : 'Próximo vencimento')), $sp->due_date?->format('d/m/Y') ?? '—'],
                ['wallet', 'Pagamento', $app[$sp->id]['charge'] ? 'No cartão, automático' : ($app[$sp->id]['card'] || $app[$sp->id]['pix'] ? 'Pelo app ou direto com ' : 'Direto com ') . StudentContext::firstName($sp->personal)],
            ] as [$icon, $k, $v])
                <div class="st-row" style="padding:11px 0;border-top:1px solid var(--st-line);">
                    <span class="st-mut">{!! StIcon::svg($icon) !!}</span>
                    <span class="st-mut" style="font-size:14px;">{{ $k }}</span>
                    <span style="margin-left:auto;font-weight:600;font-size:14px;text-align:right;">{{ $v }}</span>
                </div>
            @endforeach
        </div>
        @include('student._app-pay', ['sp' => $sp, 'o' => $app[$sp->id]])
    @empty
        <div class="st-card st-empty">
            <div class="st-ic v">{!! StIcon::svg('wallet') !!}</div>
            <div class="st-row-title">Você ainda não tem um plano</div>
            <div class="st-row-sub">Quando {{ StudentContext::firstName($professional) }} cadastrar seu plano, ele aparece aqui.</div>
        </div>
    @endforelse

    <div class="st-section">Pagamentos feitos</div>
    @if($payments->total() > 0)
        <div class="st-stats" style="grid-template-columns:repeat(2,minmax(0,1fr));">
            <div class="st-stat"><b>{{ $brl($paidThisYear) }}</b><span>pagos em {{ $today->year }}</span></div>
            <div class="st-stat"><b>{{ $brl($paidTotal) }}</b><span>desde o início</span></div>
        </div>
        <div class="st-card" style="padding-top:4px;padding-bottom:4px;">
            @foreach($payments as $p)
                @php $sub = array_filter([($p->paid_at ?? $p->due_date)?->format('d/m/Y'), $metodo($p->payment_method)]); @endphp
                <div class="st-row" style="padding:12px 0;{{ $loop->first ? '' : 'border-top:1px solid var(--st-line);' }}">
                    <span style="color:var(--st-g);">{!! StIcon::svg('check-circle') !!}</span>
                    <div style="flex:1;min-width:0;">
                        <div class="st-row-title">{{ $p->studentPlan?->financialPlan?->name ?? ($p->service_id ? $p->notes : 'Pagamento') }}</div>
                        <div class="st-row-sub">{{ implode(' · ', $sub) }}</div>
                    </div>
                    <b style="font-size:15px;white-space:nowrap;">{{ $brl($p->amount) }}</b>
                </div>
            @endforeach
        </div>
        @if($payments->hasPages())
            <div class="st-row">
                @if($payments->previousPageUrl())<a href="{{ $payments->previousPageUrl() }}" class="st-btn st-btn-line">Mais recentes</a>@endif
                @if($payments->nextPageUrl())<a href="{{ $payments->nextPageUrl() }}" class="st-btn st-btn-line">Mais antigos</a>@endif
            </div>
        @endif
    @else
        <div class="st-card st-empty"><div class="st-row-sub">Nenhum pagamento registrado ainda.</div></div>
    @endif
</div>
@endsection
