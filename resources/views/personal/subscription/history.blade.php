@extends('layouts.app')
@section('title', 'Plano e pagamentos')
@section('theme', 'light')

@php
    $plans = \App\Support\ApexPlans::defaults();
    // Planos antigos (antes do plano único) aparecem com nome legível.
    $planName = fn ($id) => $plans[$id]['name'] ?? match ($id) {
        'plan_starter' => 'Starter (plano antigo)',
        'plan_pro' => 'Pro (plano antigo)',
        'plan_elite' => 'Elite (plano antigo)',
        default => $id ? ucfirst(str_replace(['plan_', '_'], ['', ' '], $id)) : '—',
    };
    $statusInfo = [
        'approved' => ['Aprovado', 'ok'],
        'paid' => ['Aprovado', 'ok'],
        'confirmed' => ['Aprovado', 'ok'],
        'pending' => ['Pendente', 'warn'],
        'in_process' => ['Processando', 'warn'],
        'rejected' => ['Recusado', 'bad'],
        'cancelled' => ['Cancelado', 'off'],
        'refunded' => ['Estornado', 'off'],
        'charged_back' => ['Contestado', 'bad'],
    ];
    $expires = $user->subscription_expires_at;
    $lifetime = $expires && $expires->year >= 2037;
    $active = $user->is_active && $expires && $expires->isFuture();
    $paid = $transactions->whereIn('status', ['approved', 'paid', 'confirmed']);
@endphp

@section('content')
<style>
    .pay { --line:#ececf3; --mute:#6b6b80; --soft:#f4f5fa; --ink:#14141c; --grad:linear-gradient(135deg,#22d3ee,#a855f7); max-width:60rem; margin:0 auto; padding:14px 0 8px; }
    .pay-eyebrow { font-size:11px; letter-spacing:.14em; color:#8b5cf6; font-weight:700; text-transform:uppercase; }
    .pay-title { font-size:28px; font-weight:800; color:var(--ink); margin:4px 0 18px; }
    .pay-hero { position:relative; overflow:hidden; border-radius:20px; padding:24px; color:#fff; background:
        radial-gradient(420px 260px at 100% 0%, rgba(168,85,247,.55), transparent 70%),
        radial-gradient(380px 240px at 0% 100%, rgba(34,211,238,.28), transparent 70%), #0b0b14; }
    .pay-hero small { color:#b7b8cc; font-size:12.5px; }
    .pay-plan { font-size:26px; font-weight:800; margin:2px 0 4px; }
    .pay-badge { display:inline-flex; align-items:center; gap:6px; font-size:12px; font-weight:700; padding:5px 11px; border-radius:99px; }
    .pay-badge.on { background:rgba(16,185,129,.18); color:#6ee7b7; }
    .pay-badge.off { background:rgba(244,63,94,.18); color:#fda4af; }
    .pay-badge.life { background:rgba(255,255,255,.14); color:#fff; }
    .pay-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; margin-top:20px; }
    .pay-stat { background:rgba(255,255,255,.07); border:1px solid rgba(255,255,255,.08); border-radius:14px; padding:12px 14px; }
    .pay-stat b { display:block; font-size:17px; margin-top:2px; }
    .pay-actions { display:flex; gap:10px; flex-wrap:wrap; margin-top:18px; }
    .pay-btn { display:inline-flex; align-items:center; gap:8px; border-radius:12px; padding:11px 18px; font-weight:800; font-size:14px; color:#fff; background:var(--grad); }
    .pay-sec { display:flex; justify-content:space-between; align-items:flex-end; margin:26px 0 10px; }
    .pay-sec h2 { font-size:17px; font-weight:800; color:var(--ink); }
    .pay-sec span { font-size:13px; color:var(--mute); }
    .pay-list { background:#fff; border:1px solid var(--line); border-radius:18px; overflow:hidden; }
    .pay-row { display:grid; grid-template-columns:44px minmax(0,1fr) auto auto; gap:14px; align-items:center; padding:14px 18px; border-bottom:1px solid #f1f2f7; }
    .pay-row:last-child { border-bottom:0; }
    .pay-ico { width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; background:var(--soft); color:#6b6b80; }
    .pay-row h3 { font-size:14.5px; font-weight:700; color:var(--ink); }
    .pay-row p { font-size:12.5px; color:var(--mute); margin-top:2px; }
    .pay-val { font-weight:800; font-size:15px; color:var(--ink); text-align:right; white-space:nowrap; }
    .pay-st { font-size:12px; font-weight:700; padding:4px 10px; border-radius:99px; white-space:nowrap; }
    .pay-st.ok { background:#ecfdf5; color:#047857; }
    .pay-st.warn { background:#fffbeb; color:#b45309; }
    .pay-st.bad { background:#fff1f2; color:#be123c; }
    .pay-st.off { background:#f1f2f7; color:#6b6b80; }
    .pay-row.is-off .pay-val { color:#9a9bb0; text-decoration:line-through; }
    .pay-empty { padding:40px 20px; text-align:center; color:var(--mute); }
    @media (max-width:700px) {
        .pay-grid { grid-template-columns:1fr; }
        .pay-row { grid-template-columns:40px minmax(0,1fr) auto; }
        .pay-row .pay-st { grid-column:2; justify-self:start; }
        .pay-ico { width:40px; height:40px; }
    }
</style>

<div class="pay">
    <p class="pay-eyebrow">Minha assinatura</p>
    <h1 class="pay-title">Plano e pagamentos</h1>

    <div class="pay-hero">
        <small>Seu plano</small>
        <div class="pay-plan">{{ $lifetime ? 'Acesso vitalício' : $planName($subscription?->plan_id) }}</div>
        @if($lifetime)
            <span class="pay-badge life">✦ Sem cobranças</span>
        @elseif($active)
            <span class="pay-badge on">● Ativa</span>
        @else
            <span class="pay-badge off">● Vencida</span>
        @endif

        <div class="pay-grid">
            <div class="pay-stat">
                <small>{{ $lifetime ? 'Validade' : ($active ? 'Válido até' : 'Venceu em') }}</small>
                <b>{{ $lifetime ? 'Sem vencimento' : ($expires ? $expires->format('d/m/Y') : '—') }}</b>
            </div>
            <div class="pay-stat">
                <small>Forma de pagamento</small>
                <b>{{ $lifetime ? '—' : match ($subscription?->last_payment_method) { 'pix' => 'Pix', 'credit_card', 'card' => 'Cartão de crédito', default => '—' } }}</b>
            </div>
            <div class="pay-stat">
                <small>Pagamentos aprovados</small>
                <b>{{ $paid->count() }} · R$ {{ number_format($paid->sum('amount'), 2, ',', '.') }}</b>
            </div>
        </div>

        @unless($lifetime)
            <div class="pay-actions">
                <a href="{{ route('subscription.renew') }}" class="pay-btn">{{ $active ? 'Renovar ou trocar de plano' : 'Renovar agora' }}</a>
            </div>
        @endunless
    </div>

    <div class="pay-sec">
        <h2>Histórico de pagamentos</h2>
        <span>{{ $transactions->count() }} {{ $transactions->count() === 1 ? 'registro' : 'registros' }}</span>
    </div>

    <div class="pay-list">
        @forelse($transactions as $tx)
            @php [$label, $tone] = $statusInfo[$tx->status] ?? [ucfirst((string) $tx->status), 'off']; @endphp
            <div class="pay-row {{ $tone === 'off' ? 'is-off' : '' }}">
                <div class="pay-ico">
                    @if($tx->payment_method === 'pix')
                        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    @else
                        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    @endif
                </div>
                <div>
                    <h3>{{ $planName($tx->plan_id) }}</h3>
                    <p>{{ $tx->created_at->format('d/m/Y') }} · {{ $tx->payment_method === 'pix' ? 'Pix' : 'Cartão' }}@if($tx->card_last_four) final {{ $tx->card_last_four }}@endif</p>
                </div>
                <span class="pay-st {{ $tone }}">{{ $label }}</span>
                <div class="pay-val">R$ {{ number_format($tx->amount, 2, ',', '.') }}</div>
            </div>
        @empty
            <div class="pay-empty">Nenhum pagamento ainda.</div>
        @endforelse
    </div>
</div>
@endsection
