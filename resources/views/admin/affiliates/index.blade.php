@extends('admin.layout')

@section('title', 'Afiliados')
@section('page-title', 'Afiliados')

@section('admin-content')
@include('admin.affiliates._style')
@php
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
@endphp

<div class="afa-tabs">
    <a href="{{ route('admin.affiliates.index') }}" class="afa-tab on">Afiliados</a>
    <a href="{{ route('admin.affiliates.commissions') }}" class="afa-tab">Comissões e repasses</a>
</div>

@if($betaOnly)
    <div class="afa-note"><i class="fas fa-flask"></i> Piloto: a aba Afiliados e os cupons só funcionam para o admin e os e-mails de <b>AFFILIATES_BETA_EMAILS</b>. Para liberar a todos, use <b>AFFILIATES_ENABLED_FOR_ALL=true</b>.</div>
@endif

<div class="afa-stats">
    <div class="afa-stat"><small>A liberar (30 dias)</small><b>{{ $brl($totals['a_liberar']) }}</b></div>
    <div class="afa-stat"><small>Disponível para repasse</small><b>{{ $brl($totals['disponivel']) }}</b></div>
    <div class="afa-stat"><small>Já pago</small><b>{{ $brl($totals['pago']) }}</b></div>
</div>

@forelse($affiliates as $a)
    <div class="afa-card">
        <div class="afa-head">
            <div class="who">
                <b>{{ $a->user?->name ?? 'Conta removida' }}</b>
                <small>{{ $a->user?->email }} · desde {{ $a->created_at->format('d/m/Y') }}</small>
            </div>
            <span class="afa-code">{{ $a->code }}</span>
            <span class="afa-pill {{ $a->type }}">{{ \App\Models\Affiliate::TYPES[$a->type] ?? $a->type }}</span>
            @if($a->status !== 'ativo')<span class="afa-pill pausado">Pausado</span>@endif
            @if($a->exempt_from_subscription)<span class="afa-pill pago">Isento da mensalidade</span>@endif
        </div>
        <div class="afa-nums" style="margin-top:8px;">
            <span>Indicados: <b>{{ $a->referrals_count }}</b></span>
            <span>Total ganho: <b>{{ $brl($a->earned ?? 0) }}</b></span>
            <span>Disponível: <b>{{ $brl($a->available ?? 0) }}</b></span>
            @if(($a->available ?? 0) > 0)<a href="{{ route('admin.affiliates.commissions', ['affiliate' => $a->id, 'status' => 'disponivel']) }}" style="color:#8b5cf6;">Pagar</a>@endif
        </div>
        <form method="POST" action="{{ route('admin.affiliates.update', $a) }}" class="afa-form">
            @csrf
            @method('PATCH')
            <div>
                <label>Cupom</label>
                <input type="text" name="code" value="{{ $a->code }}" maxlength="20" required style="text-transform:uppercase;font-weight:700;">
            </div>
            <div>
                <label>Tipo</label>
                <select name="type">
                    @foreach(\App\Models\Affiliate::TYPES as $k => $label)
                        <option value="{{ $k }}" @selected($a->type === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Comissão (%)</label>
                <input type="number" name="commission_percent" step="0.01" min="0" max="100" value="{{ $num($a->commission_percent) }}">
            </div>
            <div>
                <label>Desconto do cupom (%)</label>
                <input type="number" name="discount_percent" step="0.01" min="0" max="100" value="{{ $num($a->discount_percent) }}">
            </div>
            <div>
                <label>Situação</label>
                <select name="status">
                    <option value="ativo" @selected($a->status === 'ativo')>Ativo</option>
                    <option value="pausado" @selected($a->status === 'pausado')>Pausado</option>
                </select>
            </div>
            <div>
                <label style="display:flex;gap:6px;align-items:center;cursor:pointer;">
                    <input type="checkbox" name="exempt_from_subscription" value="1" @checked($a->exempt_from_subscription)> Isento da mensalidade
                </label>
                <input type="text" name="asaas_wallet_id" value="{{ $a->asaas_wallet_id }}" placeholder="walletId Asaas (futuro)">
            </div>
            <div><button class="afa-btn" type="submit">Salvar</button></div>
        </form>
    </div>
@empty
    <div class="afa-card" style="text-align:center;color:#6b6b80;">Nenhum afiliado ainda. Os personais entram pela aba "Afiliados" do Apex.</div>
@endforelse
@endsection
