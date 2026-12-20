@extends('layouts.auth')

@section('title', 'Login')

@section('content')
    @include('auth._switch', ['active' => 'personal'])

    <h2>Bem-vindo de volta</h2>
    <p class="auth-sub">Entre com seu e-mail e senha para acessar sua conta.</p>

    @include('auth._login_form')

    <div class="auth-sep">Ainda não usa o ApexPro?</div>
    <a href="{{ route('register') }}" class="auth-btn auth-btn-ghost">Criar conta de profissional</a>
@endsection
