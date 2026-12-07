@extends('layouts.app')

@if(auth()->user()->role === 'personal')
    @section('theme', 'light')
@endif

@section('content')
@if(auth()->user()->role === 'personal')
    @include('workouts.partials.index-personal')
@else
@php $wColors = ['v', 'c', 'o', 'p', 'g']; @endphp
<div class="st">
    <div>
        <h1 class="st-h1">Meus Treinos</h1>
        <div class="st-sub">{{ $workouts->count() }} {{ $workouts->count() === 1 ? 'treino ativo' : 'treinos ativos' }}</div>
    </div>

    @forelse($workouts as $workout)
        @php $totalEx = $workout->days->sum(fn ($d) => $d->exercises->count()); @endphp
        <a href="{{ route('workouts.show', $workout) }}" class="st-card st-row">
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
