@extends('layouts.app')
@section('title', 'Alunos importados')
@section('theme', 'light')

@section('content')
@include('personal.imports._style')
@php $created = $result['created'] ?? []; $skipped = $result['skipped'] ?? []; @endphp
<div class="imp" style="max-width:48rem">
    <div class="imp-card" style="text-align:center;padding:34px 24px">
        <div style="width:64px;height:64px;border-radius:20px;margin:0 auto 14px;display:flex;align-items:center;justify-content:center;background:{{ count($created) ? 'linear-gradient(135deg,#10b981,#14b8a6)' : '#f1f2f7' }}">
            <svg width="32" height="32" fill="none" stroke="{{ count($created) ? '#fff' : '#6b6b80' }}" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M5 13l4 4L19 7"/></svg>
        </div>
        <h1 class="imp-title" style="font-size:26px">
            @if(count($created) === 1) 1 aluno cadastrado @elseif(count($created)) {{ count($created) }} alunos cadastrados @else Nenhum aluno cadastrado @endif
        </h1>
        @if(count($created))
            <p class="imp-sub" style="margin:6px auto 0">Eles já aparecem em <b>Meus alunos</b>. Avise cada um para entrar no app pela opção <b>“Esqueci minha senha”</b> com o e-mail cadastrado e criar a própria senha.</p>
        @endif
        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:22px">
            <a href="{{ route('personal.students.index') }}" class="imp-btn">Ver meus alunos</a>
            <a href="{{ route('personal.imports.index') }}" class="imp-btn2">Voltar para Importações</a>
        </div>
    </div>

    @if(count($skipped))
        <div class="imp-card" style="margin-top:16px">
            <h3 style="font-size:15px;font-weight:800;color:var(--imp-ink);margin-bottom:10px">Não cadastrados ({{ count($skipped) }})</h3>
            <ul style="font-size:14px;color:#3a3a4d">
                @foreach($skipped as [$who, $why])
                    <li style="display:flex;justify-content:space-between;gap:12px;padding:8px 0;border-bottom:1px solid #f1f2f7"><span>{{ $who }}</span><span style="color:#b45309;font-weight:600">{{ $why }}</span></li>
                @endforeach
            </ul>
            <p class="imp-quota">Você pode cadastrar esses alunos depois em <a href="{{ route('personal.students.create') }}" style="color:#14b8a6;font-weight:700">Novo aluno</a>.</p>
        </div>
    @endif
</div>
@endsection
