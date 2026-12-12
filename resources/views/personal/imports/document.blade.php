@extends('layouts.app')
@php
    $isWorkout = $kind === 'workout';
    $t = $isWorkout
        ? ['title' => 'Importar treino', 'eyebrow' => 'Treinos', 'h1' => 'Importar treino', 'action' => route('personal.imports.workout.read'),
           'sub' => 'Envie o PDF ou as fotos do treino (de outro app, de uma planilha ou da ficha de papel). O ApexPro monta o treino com os dias e exercícios.',
           'btn' => 'Ler treino', 'tips' => [
               'Pode mandar <b>até 6 arquivos</b>: por exemplo, um print para cada dia (A, B, C…).',
               'O treino entra como <b>rascunho desativado</b>. O aluno só vê depois que você revisar e ativar.',
               'Exercícios que existem na biblioteca já vêm com o vídeo.',
               'Fotos nítidas, de frente e com boa luz, dão menos erros.',
           ]]
        : ['title' => 'Importar avaliação', 'eyebrow' => 'Avaliações físicas', 'h1' => 'Importar avaliação física', 'action' => route('personal.imports.assessment.read'),
           'sub' => 'Envie o PDF ou as fotos de uma avaliação (de outro app ou da ficha de papel). Peso, % de gordura, circunferências e dobras são preenchidos para você.',
           'btn' => 'Ler avaliação', 'tips' => [
               'Envie <b>uma avaliação por vez</b> (até 6 páginas ou fotos da mesma avaliação).',
               'A data da avaliação é mantida, para o histórico de evolução ficar certo.',
               'Você confere cada medida na próxima tela antes de salvar.',
               'Fotos nítidas, de frente e com boa luz, dão menos erros.',
           ]];
@endphp
@section('title', $t['title'])
@section('theme', 'light')

@section('content')
@include('personal.imports._style')
<div class="imp">
    <a href="{{ route('personal.imports.index') }}" class="imp-back">← Importações</a>
    <p class="imp-eyebrow">{{ $t['eyebrow'] }}</p>
    <h1 class="imp-title">{{ $t['h1'] }}</h1>
    <p class="imp-sub">{{ $t['sub'] }}</p>

    @include('personal.imports._warn')

    @if(session('error') || $errors->any())
        <div class="imp-err">{{ session('error') ?: $errors->first() }}</div>
    @endif

    @if($students->isEmpty())
        <div class="imp-card" style="text-align:center">
            <p class="imp-sub" style="margin:0 auto 14px">Você ainda não tem alunos. Cadastre ou importe seus alunos primeiro.</p>
            <a href="{{ route('personal.imports.students') }}" class="imp-btn">Importar alunos</a>
        </div>
    @else
        <div class="imp-two">
            <form method="POST" action="{{ $t['action'] }}" enctype="multipart/form-data" class="imp-card" data-imp-form>
                @csrf
                <label class="imp-lbl" for="imp-student">Aluno</label>
                <select name="student_id" id="imp-student" class="imp-select" required>
                    <option value="">Escolha o aluno…</option>
                    @foreach($students as $s)
                        <option value="{{ $s->id }}" @selected(old('student_id', request('aluno')) == $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>

                <span class="imp-lbl" style="margin-top:18px">{{ $isWorkout ? 'PDF, fotos ou planilha do treino' : 'PDF, fotos ou planilha da avaliação' }}</span>
                @include('personal.imports._uploader', [
                    'name' => 'files[]', 'multiple' => true,
                    'accept' => '.pdf,.jpg,.jpeg,.png,.webp,.heic,.heif,.xlsx,.xls,.csv',
                    'hint' => 'PDF, JPG, PNG ou planilha Excel · até 6 arquivos',
                ])

                <div style="margin-top:18px">
                    <button type="submit" class="imp-btn">{{ $t['btn'] }}</button>
                </div>
                @if($quota)
                    <p class="imp-quota">Usa 1 leitura com IA (restam {{ $quota['remaining'] }} hoje).</p>
                @endif
            </form>

            <div class="imp-card imp-tips">
                <h3>Dicas</h3>
                <ul>
                    @foreach($t['tips'] as $tip)<li>{!! $tip !!}</li>@endforeach
                </ul>
            </div>
        </div>
    @endif
</div>
@include('personal.imports._scripts')
@endsection
