@extends('layouts.app')
@section('title', 'Afiliados')
@section('theme', 'light')

@section('content')
@include('affiliates._style')
@php $pct = fn ($v) => rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') . '%'; @endphp
<div class="af">
    <span class="apx-eyebrow">Indique e ganhe</span>
    <h1>Quero ser afiliado</h1>
    <p class="af-mute">Indique o Apex para outros personais e ganhe {{ $pct($commission) }} de cada mensalidade que eles pagarem, todos os meses, enquanto continuarem assinando. Sem taxa para entrar.</p>

    <div class="af-steps">
        <div class="af-step"><b>1</b><span class="af-mute">Escolha o código do seu cupom e compartilhe o cupom ou o seu link.</span></div>
        <div class="af-step"><b>2</b><span class="af-mute">Quem assina com ele ganha {{ $pct($discount) }} de desconto na primeira mensalidade.</span></div>
        <div class="af-step"><b>3</b><span class="af-mute">Você ganha {{ $pct($commission) }} de todas as mensalidades pagas por quem você indicou.</span></div>
    </div>

    <form method="POST" action="{{ route('affiliates.store') }}" class="af-card" style="max-width:640px;">
        @csrf
        <h2>Código do seu cupom</h2>
        <p class="af-mute" style="margin-bottom:10px;">Só letras e números, de 4 a 20. Ele também vira o seu link de indicação.</p>
        <input type="text" name="code" value="{{ old('code', $suggested) }}" maxlength="20" class="af-input" autocomplete="off" required>
        @error('code')<p class="af-err">{{ $message }}</p>@enderror

        <h2 style="margin-top:18px;">Termos e taxas</h2>
        <div class="af-sum">
            <div><b>{{ $pct($commission) }}</b>de todas as mensalidades do indicado</div>
            <div><b>{{ $pct($discount) }}</b>de desconto só na 1ª cobrança dele</div>
            <div><b>{{ $holdDays }} dias</b>a liberar antes do repasse</div>
            <div><b>R$ 0</b>sem taxa para entrar</div>
        </div>
        <p style="margin-top:12px;"><a href="{{ route('affiliates.terms') }}" target="_blank" rel="noopener" class="af-link">Ler os termos e taxas completos</a> <span class="af-mute">(abre em outra aba · versão {{ $version }})</span></p>

        <label style="display:flex;gap:10px;align-items:flex-start;margin-top:14px;font-size:14px;cursor:pointer;">
            <input type="checkbox" name="accept_terms" value="1" required style="margin-top:3px;width:18px;height:18px;" {{ old('accept_terms') ? 'checked' : '' }}>
            <span>Li e aceito os <a href="{{ route('affiliates.terms') }}" target="_blank" rel="noopener" class="af-link">Termos do Programa de Afiliados</a>.</span>
        </label>
        @error('accept_terms')<p class="af-err">{{ $message }}</p>@enderror

        <div style="margin-top:18px;"><button type="submit" class="af-btn">Quero ser afiliado</button></div>
        <p class="af-consent">Ao clicar você concorda com os <a href="{{ route('affiliates.terms') }}" target="_blank" rel="noopener" class="af-link">Termos do Programa de Afiliados</a>.</p>
    </form>
</div>
@endsection
