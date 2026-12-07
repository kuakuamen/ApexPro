@extends('layouts.auth')

@section('title', 'Recuperar senha')

@section('content')
    <h2>Esqueceu a senha?</h2>
    <p class="auth-sub">Sem problema. Informe o e-mail da sua conta e enviaremos um link para você criar uma senha nova.</p>

    @if (session('status'))
        <div class="auth-alert is-ok" role="status">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="auth-alert is-error" role="alert">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form action="{{ route('password.email') }}" method="POST" data-once>
        @csrf
        <div class="auth-field">
            <label for="email" class="auth-label"><span>E-mail</span></label>
            <div class="auth-input-wrap">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7l9 6 9-6M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z"/></svg>
                <input id="email" name="email" type="email" autocomplete="email" required autofocus
                       class="auth-input @error('email') is-invalid @enderror" placeholder="seu@email.com" value="{{ old('email') }}">
            </div>
        </div>

        <button type="submit" class="auth-btn auth-btn-primary" data-label="Enviando..." style="margin-top:8px">
            <span>Enviar link de recuperação</span>
        </button>
    </form>

    <a href="{{ route('login') }}" class="auth-link auth-back">&larr; Voltar para o login</a>
@endsection
