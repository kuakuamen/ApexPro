@extends('layouts.app')
@section('title', 'Importar alunos')
@section('theme', 'light')

@section('content')
@include('personal.imports._style')
<div class="imp">
    <a href="{{ route('personal.imports.index') }}" class="imp-back">← Importações</a>
    <p class="imp-eyebrow">Cadastro de alunos</p>
    <h1 class="imp-title">Importar alunos</h1>
    <p class="imp-sub">Envie a lista dos seus alunos. Na próxima tela você confere cada um antes de cadastrar.</p>

    @include('personal.imports._warn')

    @if(session('error') || $errors->any())
        <div class="imp-err">{{ session('error') ?: $errors->first() }}</div>
    @endif

    <div class="imp-two">
        <form method="POST" action="{{ route('personal.imports.students.read') }}" enctype="multipart/form-data" class="imp-card" data-imp-form>
            @csrf
            <span class="imp-lbl">Arquivo com a lista de alunos</span>
            @include('personal.imports._uploader', [
                'name' => 'file', 'multiple' => false,
                'accept' => '.xlsx,.xls,.csv,.pdf,.jpg,.jpeg,.png,.webp,.heic,.heif',
                'hint' => 'Planilha Excel (.xlsx, .xls, .csv), PDF ou foto',
            ])
            <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-top:18px">
                <button type="submit" class="imp-btn">Ler lista de alunos</button>
                <a href="{{ route('personal.imports.students.template') }}" class="imp-btn2">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Baixar planilha modelo
                </a>
            </div>
            @if($quota)
                <p class="imp-quota">Planilha não gasta nada. PDF e foto usam 1 leitura com IA (restam {{ $quota['remaining'] }} hoje).</p>
            @endif
        </form>

        <div class="imp-card imp-tips">
            <h3>Como funciona</h3>
            <ul>
                <li>A planilha precisa de uma coluna <b>Nome</b>. As outras são opcionais: E-mail, Telefone, Nascimento e Sexo.</li>
                <li>O <b>e-mail é obrigatório</b> para cadastrar: é com ele que o aluno entra no app. Se faltar, você pode digitar na revisão.</li>
                <li>Alunos que já são seus ou e-mails já usados no ApexPro são pulados automaticamente.</li>
                <li>Depois de cadastrado, o aluno cria a própria senha em <b>“Esqueci minha senha”</b> na tela de login.</li>
            </ul>
        </div>
    </div>
</div>
@include('personal.imports._scripts')
@endsection
