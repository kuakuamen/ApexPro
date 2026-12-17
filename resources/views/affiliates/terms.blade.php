@extends('layouts.app')
@section('title', 'Termos do Programa de Afiliados')
@section('theme', 'light')

@section('content')
@include('affiliates._style')
<div class="af" style="max-width:820px;">
    <a href="{{ route('affiliates.index') }}" class="af-link" style="font-size:13.5px;">← Voltar para Afiliados</a>
    <h1 style="margin-top:10px;">Termos do Programa de Afiliados</h1>
    <p class="af-mute">Versão {{ $version }} · atualizada em {{ $date->format('d/m/Y') }}</p>
    @if($affiliate?->terms_accepted_at)
        <p class="af-pill ok" style="margin-top:10px;">Você aceitou a versão {{ $affiliate->terms_version ?? '1.0' }} em {{ $affiliate->terms_accepted_at->format('d/m/Y') }} às {{ $affiliate->terms_accepted_at->format('H:i') }}</p>
    @endif

    <div class="af-card" style="margin-top:16px;">
        @include('affiliates._terms')
    </div>

    @unless($affiliate)
        <div style="margin-top:16px;"><a href="{{ route('affiliates.index') }}" class="af-btn" style="display:inline-block;">Voltar e entrar no programa</a></div>
    @endunless
</div>
@endsection
