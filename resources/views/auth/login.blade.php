@extends('layouts.auth')

@section('title', 'Login')

@section('content')
    <h2>Bem-vindo de volta</h2>
    <p class="auth-sub">Entre com seu e-mail e senha para acessar sua conta.</p>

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

    <form action="{{ route('login') }}" method="POST" data-once id="login-form">
        @csrf

        <div class="auth-field">
            <label for="email" class="auth-label"><span>E-mail</span></label>
            <div class="auth-input-wrap">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7l9 6 9-6M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z"/></svg>
                <input id="email" name="email" type="email" autocomplete="username" required autofocus
                       class="auth-input @error('email') is-invalid @enderror" placeholder="seu@email.com" value="{{ old('email') }}">
            </div>
        </div>

        @include('auth._password', [
            'id' => 'password', 'label' => 'Senha', 'autocomplete' => 'current-password',
            'extra' => '<a href="' . e(route('password.request')) . '" class="auth-link" style="font-size:13.5px">Esqueceu a senha?</a>',
        ])

        <div class="auth-row">
            <label class="auth-check" for="remember">
                <input id="remember" name="remember" type="checkbox" @checked(old('remember', true))>
                Manter conectado
            </label>
        </div>

        <button type="submit" class="auth-btn auth-btn-primary" data-label="Entrando...">
            <span>Entrar</span>
            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
    </form>

    <div class="auth-sep">Ainda não usa o ApexPro?</div>
    <a href="{{ route('register') }}" class="auth-btn auth-btn-ghost">Criar conta de personal</a>
@endsection

@push('scripts')
<script>
    (function () {
        // lembra o último e-mail usado neste aparelho (quando "Manter conectado" está marcado)
        var key = 'apexpro_last_login_email';
        var form = document.getElementById('login-form');
        var email = document.getElementById('email');
        var remember = document.getElementById('remember');
        if (!form || !email || !remember) return;

        var saved = localStorage.getItem(key);
        if (!email.value && saved) {
            email.value = saved;
            document.getElementById('password').focus();
        }
        form.addEventListener('submit', function () {
            var v = (email.value || '').trim();
            if (!v) return;
            if (remember.checked) localStorage.setItem(key, v); else localStorage.removeItem(key);
        });
    })();
</script>
@endpush
