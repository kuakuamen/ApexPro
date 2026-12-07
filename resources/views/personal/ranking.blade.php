@extends('layouts.app')

@section('theme', 'light')

@section('content')
@php
    use App\Support\Ranking;
    $medal = [1 => '🥇', 2 => '🥈', 3 => '🥉'];
@endphp
<div style="padding-top:24px;display:flex;flex-direction:column;gap:20px;max-width:900px;">
    <div>
        <span class="apx-eyebrow">Alunos</span>
        <h1 style="margin-top:6px;font-size:28px;font-weight:800;color:#0b0b12;">Ranking de {{ $month }} 🏆</h1>
        <p style="margin-top:6px;font-size:14px;color:#6b6b80;line-height:1.55;">
            Treino finalizado no app vale <b>{{ Ranking::WORKOUT_POINTS }} pontos</b> (1 por dia). A dieta do dia vale
            <b>{{ Ranking::DIET_POINTS['tudo'] }}</b> (segui tudo), <b>{{ Ranking::DIET_POINTS['parte'] }}</b> (em parte) ou 0.
            Zera todo mês. No app, os alunos veem os colegas só pelo primeiro nome e a inicial.
        </p>
    </div>

    <section class="apx-card">
        @forelse($rows as $r)
            <div style="display:flex;align-items:center;gap:14px;padding:12px 22px;border-bottom:1px solid #f5f5f9;">
                <span style="width:34px;text-align:center;font-weight:800;color:#8a8aa0;font-size:{{ $r['points'] > 0 && isset($medal[$r['position']]) ? '22px' : '14px' }};">
                    {{ $r['points'] > 0 ? ($medal[$r['position']] ?? $r['position'] . 'º') : '–' }}
                </span>
                <div style="min-width:0;flex:1;">
                    <p class="apx-row-name">{{ $r['student']->name }}</p>
                    <p class="apx-row-sub">{{ $r['treinos'] }} {{ $r['treinos'] === 1 ? 'treino' : 'treinos' }} · {{ $r['dietas'] }} {{ $r['dietas'] === 1 ? 'dia' : 'dias' }} de dieta</p>
                </div>
                <b style="font-size:16px;color:#0b0b12;white-space:nowrap;">{{ $r['points'] }} <span style="font-size:12px;color:#8a8aa0;">pts</span></b>
            </div>
        @empty
            <div style="padding:32px 22px;text-align:center;color:#6b6b80;font-size:14px;">Você ainda não tem alunos ativos.</div>
        @endforelse
    </section>
</div>
@endsection
