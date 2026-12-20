{{--
    Faixa da semana do aluno (dietas por dia da semana).
    Parâmetros: $week ([1..7 => DietPlan|null]), $selected (dia 1..7 em destaque), $today (dia de hoje 1..7).
--}}
@php
    $wsPalette = ['#10b981', '#8b5cf6', '#f59e0b', '#3b82f6', '#f43f5e'];
    $wsDiets = collect($week)->filter()->unique('id')->values();
    $wsColor = $wsDiets->mapWithKeys(fn ($d, $i) => [$d->id => $wsPalette[$i % count($wsPalette)]])->all();
@endphp
<style>
    .ws-week { display: grid; grid-template-columns: repeat(7, 1fr); gap: 6px; }
    .ws-day { position: relative; display: flex; flex-direction: column; align-items: center; gap: 5px; padding: 9px 0 8px; border-radius: 14px; border: 1.5px solid var(--st-line); background: #fff; color: var(--st-tx); text-decoration: none; font-size: 12.5px; font-weight: 700; }
    .ws-day i { width: 8px; height: 8px; border-radius: 50%; background: var(--c, #d4d4dd); }
    .ws-day.on { border-color: transparent; background: linear-gradient(135deg, #10b981, #059669); color: #fff; box-shadow: 0 6px 16px rgba(5, 150, 105, .28); }
    .ws-day.on i { background: #fff; }
    .ws-day.off { opacity: .45; pointer-events: none; }
    .ws-day small { position: absolute; top: -7px; left: 50%; transform: translateX(-50%); font-size: 9px; font-weight: 800; letter-spacing: .03em; text-transform: uppercase; color: #059669; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 99px; padding: 0 5px; }
    .ws-day.on small { color: #059669; }
    .ws-legend { display: flex; flex-wrap: wrap; gap: 6px 14px; margin-top: 10px; font-size: 12.5px; color: var(--st-mut, #6b6b80); }
    .ws-legend span { display: inline-flex; align-items: center; gap: 6px; }
    .ws-legend i { width: 8px; height: 8px; border-radius: 50%; }
</style>
<div class="st-card" style="padding:14px 12px 12px;">
    <div class="ws-week">
        @foreach(\App\Models\DietPlan::DAYS as $wd => $wl)
            @php $wdiet = $week[$wd] ?? null; @endphp
            <a @if($wdiet) href="{{ route('diets.show', ['diet' => $wdiet, 'dia' => $wd]) }}" @endif
               class="ws-day {{ $wd === (int) $selected ? 'on' : '' }} {{ $wdiet ? '' : 'off' }}"
               style="--c: {{ $wdiet ? $wsColor[$wdiet->id] : '#d4d4dd' }};"
               title="{{ $wdiet ? $wdiet->name : 'Sem dieta neste dia' }}">
                @if($wd === (int) $today)<small>hoje</small>@endif
                {{ $wl }}
                <i></i>
            </a>
        @endforeach
    </div>
    @if($wsDiets->count() > 1)
        <div class="ws-legend">
            @foreach($wsDiets as $ld)
                <span><i style="background: {{ $wsColor[$ld->id] }}"></i>{{ $ld->name }}</span>
            @endforeach
        </div>
    @endif
</div>
