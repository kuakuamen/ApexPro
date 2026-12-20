{{-- Topo do login: "Sou profissional" / "Sou aluno". Parâmetro: $active ('personal' | 'aluno') --}}
<nav class="auth-switch" aria-label="Tipo de acesso">
    <a href="{{ route('login') }}" class="{{ $active === 'personal' ? 'on' : '' }}" @if($active === 'personal') aria-current="page" @endif>
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7h-4V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2H4a1 1 0 00-1 1v11a1 1 0 001 1h16a1 1 0 001-1V8a1 1 0 00-1-1zM10 5h4v2h-4z"/></svg>
        Sou profissional
    </a>
    <a href="{{ route('login.student') }}" class="{{ $active === 'aluno' ? 'on' : '' }}" @if($active === 'aluno') aria-current="page" @endif>
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h2v12H4zM18 6h2v12h-2zM6 12h12M2 9v6M22 9v6"/></svg>
        Sou aluno
    </a>
</nav>
