@extends('layouts.app')

@if(auth()->user()->role === 'personal')
    @section('theme', 'light')
@endif

@section('content')
@if(auth()->user()->role === 'personal')
    @include('workouts.partials.show-personal')
@else
@php

    $todayLogIds = array_map('intval', $todayLogs ?? []);
    $daysOrdered = $workout->days->sortBy('order')->values();
    $currentDay = $daysOrdered->first(fn ($d) => (int) $d->id === (int) ($currentDayId ?? 0)) ?: $daysOrdered->first();
    $todayTotal = $currentDay ? max(1, $currentDay->exercises->count()) : 1;
    $todayDone = $currentDay ? $currentDay->exercises->filter(fn ($ex) => in_array((int) $ex->id, $todayLogIds, true))->count() : 0;
    $pct = (int) round($todayDone / $todayTotal * 100);
@endphp
<div class="st" x-data="{ tab: @js(request('aba') === 'cargas' ? 'cargas' : 'treino') }">
    <div class="st-row" style="align-items:flex-start;">
        <a href="{{ route('workouts.index') }}" class="st-back" aria-label="Voltar">{!! \App\Support\StIcon::svg('arrow-left') !!}</a>
        <div style="flex:1;min-width:0;">
            <h1 class="st-h1" style="font-size:21px;">{{ $workout->name }}</h1>
            @if($workout->goal)<div class="st-sub">{{ $workout->goal }}</div>@endif
        </div>
    </div>

    @if(filled($workout->notes))
        {{-- Observações gerais do treino, escritas pelo profissional --}}
        <div class="st-note" style="flex-direction:column;gap:4px;">
            <div style="display:flex;align-items:center;gap:8px;font-weight:700;">{!! \App\Support\StIcon::svg('message', 'st-i') !!}Observações do seu profissional</div>
            <div style="white-space:pre-line;font-weight:500;">{{ $workout->notes }}</div>
        </div>
    @endif

    @include('workouts.partials.loads-tabs')

    <div x-show="tab === 'treino'">
    @if($currentDay)
        <div class="st-card">
            <div class="st-row" style="justify-content:space-between;margin-bottom:10px;">
                <div>
                    <div class="st-row-title" style="font-size:14px;">Progresso de Hoje</div>
                    <div class="st-row-sub">{{ $todayDone }} de {{ $todayTotal }} exercícios · {{ $currentDay->name }}</div>
                </div>
                <div style="font-size:24px;font-weight:800;color:{{ $pct >= 100 ? 'var(--st-g)' : 'var(--st-v)' }};">{{ $pct }}%</div>
            </div>
            <div class="st-bar"><div style="width:{{ $pct }}%;{{ $pct >= 100 ? 'background:var(--st-g);' : '' }}"></div></div>
        </div>
    @endif

    @foreach($daysOrdered as $day)
        @php
            $isCurrent = $currentDay && $currentDay->id === $day->id;
            $firstPending = $day->exercises->first(fn ($ex) => ! in_array((int) $ex->id, $todayLogIds, true))?->id ?? $day->exercises->first()?->id;
            $groupSizes = $day->exercises->pluck('group_key')->filter()->countBy();
        @endphp
        <div class="st-card" style="padding:0;overflow:hidden;{{ $isCurrent ? 'border-color:var(--st-v);border-width:1.5px;' : '' }}" x-data="{ open: {{ $isCurrent ? 'true' : 'false' }} }">
            <div class="st-row" style="padding:14px 14px 14px 16px;">
                <button type="button" @click="open = !open" class="st-row" style="flex:1;min-width:0;background:none;border:0;padding:0;text-align:left;cursor:pointer;">
                    <div class="st-ic {{ $isCurrent ? 'v' : 'v2' }}" style="width:36px;height:36px;font-weight:800;font-size:15px;">{{ $loop->iteration }}</div>
                    <div style="min-width:0;">
                        <div class="st-row-title">{{ $day->name }}</div>
                        <div class="st-row-sub">
                            {{ $day->exercises->count() }} exercícios
                            @if($isCurrent) · <span style="color:var(--st-v);font-weight:700;">treino de hoje</span>@endif
                        </div>
                    </div>
                </button>
                @if($day->exercises->isNotEmpty())
                    <a href="{{ route('student.workout.active', ['workout' => $workout, 'day' => $day, 'exercise_id' => $firstPending]) }}"
                       class="st-btn st-btn-sm {{ $isCurrent ? 'st-btn-v' : 'st-btn-line' }}">{!! \App\Support\StIcon::svg('play', 'st-i') !!} Começar</a>
                @endif
                <button type="button" @click="open = !open" style="background:none;border:0;padding:4px;cursor:pointer;color:#a0a0b4;" aria-label="Mostrar exercícios">
                    <span :style="open ? 'display:inline-block;transform:rotate(180deg)' : 'display:inline-block'">{!! \App\Support\StIcon::svg('chevron-down', 'st-i') !!}</span>
                </button>
            </div>

            <div x-show="open" x-cloak style="border-top:1px solid var(--st-line);padding:6px 12px 12px;">
                @foreach($day->exercises as $exercise)
                    @php
                        $done = in_array((int) $exercise->id, $todayLogIds, true);
                        $conj = $exercise->group_key ? ([2 => 'Bi-set', 3 => 'Tri-set'][$groupSizes[$exercise->group_key] ?? 0] ?? 'Circuito') : null;
                        $rest = \App\Support\SetPlan::restLabel($exercise->rest_time);
                        // Bi-set/tri-set: os exercícios do grupo ficam juntos, com uma faixa roxa e um título só
                        $prevEx = $day->exercises->values()->get($loop->index - 1);
                        $grpStart = $conj && ($loop->first || ! $prevEx || $prevEx->group_key !== $exercise->group_key);
                    @endphp
                    @if($grpStart)
                        <div style="margin:10px 0 0;padding:6px 10px;border-left:3px solid #a78bfa;background:var(--st-vbg, #f3efff);border-radius:0 10px 0 0;font-size:13px;font-weight:700;color:var(--st-v);">{{ $conj }} · faça um atrás do outro e descanse no fim</div>
                    @endif
                    <a href="{{ route('student.workout.active', ['workout' => $workout, 'day' => $day, 'exercise_id' => $exercise->id]) }}"
                       class="st-row" style="padding:10px 4px;border-bottom:1px solid {{ $loop->last ? 'transparent' : 'var(--st-line)' }};align-items:flex-start;{{ $conj ? 'border-left:3px solid #a78bfa;padding-left:10px;' : '' }}">
                        <div style="width:54px;height:54px;border-radius:13px;background:var(--st-soft);flex-shrink:0;overflow:hidden;display:flex;align-items:center;justify-content:center;">
                            @if(\App\Support\SetPlan::isImage($exercise->video_url))
                                <img src="{{ $exercise->video_url }}" alt="" loading="lazy" style="width:100%;height:100%;object-fit:cover;" onerror="this.remove()">
                            @elseif(\App\Support\SetPlan::isVideo($exercise->video_url))
                                <video src="{{ $exercise->video_url }}" poster="{{ \App\Support\SetPlan::posterUrl($exercise->video_url) }}" muted playsinline preload="metadata" style="width:100%;height:100%;object-fit:cover;"></video>
                            @else
                                <span style="font-weight:800;color:#b4b4c4;">{{ $loop->iteration }}</span>
                            @endif
                        </div>
                        <div style="flex:1;min-width:0;">
                            <div class="st-row-title" style="font-size:15px;">{{ $exercise->name }}</div>
                            <div style="display:flex;flex-wrap:wrap;gap:5px;margin-top:5px;">
                                @foreach(\App\Support\SetPlan::summary($exercise) as $bit)<span class="st-pill n">{{ $bit }}</span>@endforeach
                                @if($rest)<span class="st-pill c">{{ $rest }} descanso</span>@endif
                                @if($conj)<span class="st-pill v">{{ $conj }} · em sequência</span>@endif
                            </div>
                            @if($exercise->observation)
                                <div style="font-size:13px;color:var(--st-o-dk);margin-top:6px;line-height:1.35;">{{ $exercise->observation }}</div>
                            @endif
                        </div>
                        <span style="color:{{ $done ? 'var(--st-g)' : '#d0d0dc' }};margin-top:2px;" title="{{ $done ? 'Feito hoje' : '' }}">{!! \App\Support\StIcon::svg($done ? 'check-circle' : 'circle', 'st-i', 2.2) !!}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach
    </div>

    <div x-show="tab === 'cargas'" x-cloak>
        @include('workouts.partials.loads-script')
        @include('workouts.partials.loads', ['loads' => $loads ?? collect(), 'isStudent' => true])
    </div>
</div>
@endif
@endsection
