@extends('layouts.auth')

@section('title', 'Área do aluno')

@section('pitch')
    <span class="auth-eyebrow">Área do aluno</span>
    <h1>Seu treino, sua dieta e sua evolução <span>na palma da mão.</span></h1>
    <p>Tudo o que seu profissional preparou para você, num app simples de usar no celular.</p>

    <ul class="auth-feats">
        <li>
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h2v12H4zM18 6h2v12h-2zM6 12h12M2 9v6M22 9v6"/></svg>
            <span><strong>Treino do dia</strong> com vídeo dos exercícios e registro das cargas</span>
        </li>
        <li>
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span><strong>Dieta</strong> com suas refeições, horários e quantidades</span>
        </li>
        <li>
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 15l4-4 3 3 5-6"/></svg>
            <span><strong>Evolução</strong> com suas avaliações, fotos e ranking</span>
        </li>
    </ul>
@endsection

@section('content')
    @include('auth._switch', ['active' => 'aluno'])

    <h2>Olá, aluno!</h2>
    <p class="auth-sub">Entre com o e-mail e a senha que seu profissional cadastrou para você.</p>

    @include('auth._login_form')

    <div class="auth-note">
        <b>Ainda não tem acesso?</b> Sua conta é criada pelo seu profissional. Peça para ele te cadastrar no ApexPro.
    </div>
@endsection
