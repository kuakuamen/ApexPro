@extends('layouts.app')

@section('content')
<div class="st">
    <div class="st-row" style="justify-content:space-between;">
        @include('student._brand', ['professional' => $professional])
    </div>
    <div style="margin-top:4px;">
        <h1 class="st-h1">Treino e dieta travados</h1>
        <div class="st-sub">Sua evolução e seu perfil continuam liberados.</div>
    </div>
    @include('student._locked-card', ['access' => $access])
    <a href="{{ route('student.dashboard') }}" class="st-btn" style="background:#fff;border:1px solid #ececf3;color:#14141c;">Voltar para o início</a>
</div>
@endsection
