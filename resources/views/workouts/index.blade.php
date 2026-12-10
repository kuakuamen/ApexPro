@extends('layouts.app')

@if(auth()->user()->role === 'personal')
    @section('theme', 'light')
@endif

@section('content')
@if(auth()->user()->role === 'personal')
    @include('workouts.partials.index-personal')
@else
@php $wColors = ['v', 'c', 'o', 'p', 'g']; @endphp
<style>.st-dl { display: flex; align-items: center; justify-content: center; gap: 7px; margin-top: 12px; padding: 10px 14px; border-radius: 12px; border: 1.5px solid var(--st-line); color: var(--st-tx); font-size: 14px; font-weight: 700; text-decoration: none; } .st-dl .st-i { width: 18px; height: 18px; color: var(--st-v); } .st-dl:active { transform: scale(.99); }</style>
<div class="st">
    <div>
        <h1 class="st-h1">Meus Treinos</h1>
        <div class="st-sub">{{ $workouts->count() }} {{ $workouts->count() === 1 ? 'treino ativo' : 'treinos ativos' }}</div>
    </div>

    @forelse($workouts as $workout)
        @php $totalEx = $workout->days->sum(fn ($d) => $d->exercises->count()); @endphp
        <div class="st-card">
        <a href="{{ route('workouts.show', $workout) }}" class="st-row">
            <div class="st-ic {{ $wColors[$loop->index % count($wColors)] }}">{!! \App\Support\StIcon::svg('barbell') !!}</div>
            <div style="flex:1;min-width:0;">
                <div class="st-row-title">{{ $workout->name }}</div>
                <div class="st-row-sub">
                    @if($workout->goal){{ $workout->goal }} · @endif
                    {{ $workout->days->count() }} {{ $workout->days->count() === 1 ? 'dia' : 'dias' }} · {{ $totalEx }} exercícios
                </div>
            </div>
            {!! \App\Support\StIcon::svg('chevron-right', 'st-chev') !!}
        </a>
        <a href="{{ route('workouts.pdf', $workout) }}" class="st-dl">{!! \App\Support\StIcon::svg('download', 'st-i') !!} Baixar treino em PDF</a>
        </div>
    @empty
        <div class="st-card st-empty">
            <div class="st-ic v">{!! \App\Support\StIcon::svg('barbell') !!}</div>
            <div class="st-row-title">Nenhum treino ainda</div>
            <div class="st-row-sub">Assim que seu personal montar, ele aparece aqui.</div>
        </div>
    @endforelse
</div>
@endif
@endsection
