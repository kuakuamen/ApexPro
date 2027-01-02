{{-- Séries e volume por grupamento muscular, na coluna da direita do treino (visão do personal). Recebe: $days --}}
@php
    $mv = \App\Support\MuscleVolume::forDays($days);
    // Cores na ordem dos maiores; do oitavo grupamento em diante, cinza
    $mvColors = ['#8b5cf6', '#f59e0b', '#3b82f6', '#f43f5e', '#22b8cf', '#db2777', '#10b981'];
    $mvColor = fn ($i) => $mvColors[$i] ?? '#a0a0b4';
    $mvNum = fn ($n) => number_format($n, 0, ',', '.');
    $mvSets = fn ($n) => $n . ' ' . ($n === 1 ? 'série' : 'séries');
    // Gráfico redondo no tamanho do das calorias da dieta: 104px, anel de 16px
    $mvLen = 2 * M_PI * 44;
    $mvGap = count($mv['groups']) > 1 ? 2 : 0;
    $mvAt = 0;
@endphp
<style>
    .mv-top { display: flex; align-items: center; gap: 16px; }
    .mv-donut { position: relative; width: 104px; height: 104px; flex-shrink: 0; }
    .mv-donut svg { display: block; width: 104px; height: 104px; transform: rotate(-90deg); }
    .mv-donut circle { fill: none; stroke-width: 16; pointer-events: stroke; transition: stroke-width .15s; }
    .mv-donut circle:hover { stroke-width: 18; }
    .mv-donut span { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; font-size: 20px; line-height: 1.15; font-weight: 800; color: #0b0b12; pointer-events: none; }
    .mv-donut small { font-size: 10px; font-weight: 600; color: #6b6b80; }
    .mv-totals { font-size: 12.5px; line-height: 1.35; color: #6b6b80; }
    .mv-totals b { display: block; font-size: 16px; font-weight: 800; color: #0b0b12; }
    .mv-totals p + p { margin-top: 8px; }
    .mv-list { margin-top: 14px; }
    .mv-item { padding: 8px 0; border-top: 1px solid #f3f3f8; }
    .mv-line { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #33334a; }
    .mv-line i { width: 9px; height: 9px; border-radius: 3px; flex-shrink: 0; background: var(--mv); }
    .mv-line b { margin-left: auto; font-weight: 700; color: #0b0b12; white-space: nowrap; }
    .mv-line em { width: 34px; text-align: right; font-style: normal; font-size: 12px; color: #6b6b80; }
    .mv-sub { margin: 1px 0 0 17px; font-size: 12px; color: #6b6b80; }
</style>
<div class="ws-side-card" id="volume-por-musculo">
    <p class="ws-side-title">Volume por grupamento muscular</p>
    @if($mv['sets'] > 0)
        <div class="mv-top">
            <div class="mv-donut">
                <svg viewBox="0 0 104 104" role="img" aria-label="Séries por grupamento muscular: {{ collect($mv['groups'])->map(fn ($g) => $g['name'] . ' ' . $g['sets'])->join(', ') }}">
                    @foreach($mv['groups'] as $g)
                        @php $mvPart = $g['sets'] / $mv['sets'] * $mvLen; @endphp
                        <circle cx="52" cy="52" r="44" stroke="{{ $mvColor($loop->index) }}" stroke-dasharray="{{ round(max(1, $mvPart - $mvGap), 2) }} {{ round($mvLen, 2) }}" stroke-dashoffset="{{ round(-$mvAt, 2) }}"><title>{{ $g['name'] }}: {{ $mvSets($g['sets']) }} ({{ $g['pct'] }}%)</title></circle>
                        @php $mvAt += $mvPart; @endphp
                    @endforeach
                </svg>
                <span>{{ $mv['sets'] }}<small>{{ $mv['sets'] === 1 ? 'série' : 'séries' }}</small></span>
            </div>
            <div class="mv-totals">
                @if($mv['reps'] > 0)<p><b>{{ $mvNum($mv['reps']) }}</b>repetições</p>@endif
                @if($mv['kg'] > 0)<p><b>{{ $mvNum($mv['kg']) }} kg</b>séries × reps × carga</p>@endif
            </div>
        </div>
        <div class="mv-list">
            @foreach($mv['groups'] as $g)
                <div class="mv-item">
                    <div class="mv-line" style="--mv: {{ $mvColor($loop->index) }};"><i></i>{{ $g['name'] }}<b>{{ $mvSets($g['sets']) }}</b><em>{{ $g['pct'] }}%</em></div>
                    @if($g['reps'] > 0)<p class="mv-sub">{{ $mvNum($g['reps']) }} repetições{{ $g['kg'] > 0 ? ' · ' . $mvNum($g['kg']) . ' kg' : '' }}</p>@endif
                </div>
            @endforeach
        </div>
        <p class="ws-hint">Soma os dias do treino, cada um feito uma vez. Cada exercício conta no músculo principal, e faixas como 8-10 contam pelo meio.@if($mv['kg'] === 0) Preencha a carga em kg para ver o volume em kg.@elseif($mv['kg_partial']) Os kg somam só os exercícios com carga preenchida.@endif</p>
    @else
        <p class="ws-hint" style="margin-top:0;">As séries aparecem aqui quando o treino tiver exercícios de força com séries preenchidas.</p>
    @endif
    @if($mv['skipped'])
        <p class="ws-hint">Fora da conta: {{ \Illuminate\Support\Str::limit(implode(', ', $mv['skipped']), 90) }}.</p>
    @endif
</div>
