@extends('layouts.app')
@section('title', 'Importações')
@section('theme', 'light')

@section('content')
@include('personal.imports._style')
<div class="imp">
    <p class="imp-eyebrow">Importações</p>
    <h1 class="imp-title">Traga seus dados de outro aplicativo</h1>
    <p class="imp-sub">Veio do MFit, Tecnofit, de uma planilha ou de fichas de papel? Envie o PDF, as fotos ou a planilha e o ApexPro monta tudo para você.</p>

    @include('personal.imports._warn')

    <div class="imp-grid3">
        <a href="{{ route('personal.imports.students') }}" class="imp-card imp-opt">
            <div class="imp-ico" style="background:linear-gradient(135deg,#3b82f6,#22d3ee)">
                <svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <h2>Cadastro de alunos</h2>
            <p>Cadastre muitos alunos de uma vez com nome, e-mail, telefone e nascimento.</p>
            <div class="imp-tags"><span class="imp-tag">Planilha Excel</span><span class="imp-tag">PDF</span><span class="imp-tag">Foto</span></div>
            <span class="imp-go">Importar alunos →</span>
        </a>
        <a href="{{ route('personal.imports.workout') }}" class="imp-card imp-opt">
            <div class="imp-ico" style="background:linear-gradient(135deg,#fb923c,#f43f5e)">
                <svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
            </div>
            <h2>Treinos</h2>
            <p>Envie o treino de um aluno e ele vira um treino do ApexPro, com os exercícios, séries e repetições.</p>
            <div class="imp-tags"><span class="imp-tag">PDF</span><span class="imp-tag">Foto</span><span class="imp-tag">Print da tela</span><span class="imp-tag">Planilha Excel</span></div>
            <span class="imp-go">Importar treino →</span>
        </a>
        <a href="{{ route('personal.imports.assessment') }}" class="imp-card imp-opt">
            <div class="imp-ico" style="background:linear-gradient(135deg,#10b981,#14b8a6)">
                <svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
            </div>
            <h2>Avaliações físicas</h2>
            <p>Traga o histórico de medidas: peso, % de gordura, circunferências e dobras cutâneas.</p>
            <div class="imp-tags"><span class="imp-tag">PDF</span><span class="imp-tag">Foto</span><span class="imp-tag">Print da tela</span><span class="imp-tag">Planilha Excel</span></div>
            <span class="imp-go">Importar avaliação →</span>
        </a>
    </div>
</div>
@endsection
