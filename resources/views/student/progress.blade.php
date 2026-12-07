@extends('layouts.app')

@section('content')
@php
    use App\Support\StIcon;

    $num = fn ($v, $d = 1) => $v === null || $v === '' ? '—' : rtrim(rtrim(number_format((float) $v, $d, ',', '.'), '0'), ',');
    $first = $measurements->last();
    $totalDelta = ($latestMeasurement && $first && $first->id !== $latestMeasurement->id && $latestMeasurement->weight && $first->weight)
        ? round((float) $latestMeasurement->weight - (float) $first->weight, 1) : null;

    // Gráfico de peso (SVG simples)
    $W = 320; $H = 130; $pad = 14;
    $vals = $weightPoints->pluck('value');
    $chart = null;
    if ($vals->count() >= 2) {
        $min = $vals->min(); $max = $vals->max();
        $span = max(1, $max - $min);
        $n = $vals->count();
        $pts = $weightPoints->values()->map(function ($p, $i) use ($n, $W, $H, $pad, $min, $span) {
            return [
                'x' => round($pad + $i * ($W - 2 * $pad) / ($n - 1), 1),
                'y' => round($pad + ($H - 2 * $pad) * (1 - ($p['value'] - $min) / $span), 1),
                'v' => $p['value'], 'd' => $p['date'],
            ];
        });
        $line = $pts->map(fn ($p) => $p['x'] . ',' . $p['y'])->implode(' ');
        $area = $pad . ',' . ($H - 4) . ' ' . $line . ' ' . ($W - $pad) . ',' . ($H - 4);
        $chart = compact('pts', 'line', 'area');
    }
    $maxWeek = max(1, collect($weeklyStats)->max('count'));
@endphp

<div class="st">
    <div>
        <h1 class="st-h1">Sua evolução</h1>
        <div class="st-sub">Avaliações, fotos e treinos</div>
    </div>

    {{-- Corpo --}}
    @if($latestMeasurement)
        <div class="st-stats">
            <div class="st-stat"><b>{{ $num($latestMeasurement->weight) }}</b><span>kg hoje</span></div>
            @if($totalDelta !== null)
                <div class="st-stat {{ $totalDelta < 0 ? 'good' : '' }}"><b>{{ $totalDelta > 0 ? '+' : ($totalDelta < 0 ? '−' : '') }}{{ $num(abs($totalDelta)) }}</b><span>kg desde o início</span></div>
            @else
                <div class="st-stat"><b>{{ $latestMeasurement->date?->format('d/m') ?? '—' }}</b><span>última avaliação</span></div>
            @endif
            <div class="st-stat"><b>{{ $latestMeasurement->body_fat ? $num($latestMeasurement->body_fat) . '%' : '—' }}</b><span>gordura</span></div>
        </div>
    @endif

    @if($chart)
        <div class="st-card">
            <div class="st-row" style="justify-content:space-between;margin-bottom:6px;">
                <div class="st-row-title" style="font-size:14px;">Peso</div>
                <span class="st-pill n">{{ $weightPoints->first()['date'] }} – {{ $weightPoints->last()['date'] }}</span>
            </div>
            <svg viewBox="0 0 {{ $W }} {{ $H + 18 }}" style="width:100%;height:auto;display:block;" role="img" aria-label="Gráfico do peso nas avaliações">
                <defs>
                    <linearGradient id="stWg" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0" stop-color="#7c3aed" stop-opacity=".22"/>
                        <stop offset="1" stop-color="#7c3aed" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                <polygon points="{{ $chart['area'] }}" fill="url(#stWg)"/>
                <polyline points="{{ $chart['line'] }}" fill="none" stroke="#7c3aed" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"/>
                @foreach($chart['pts'] as $i => $p)
                    @php $last = $i === $chart['pts']->count() - 1; @endphp
                    <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="{{ $last ? 5 : 3.5 }}" fill="{{ $last ? '#7c3aed' : '#fff' }}" stroke="#7c3aed" stroke-width="2"/>
                    @if($i === 0 || $last)
                        <text x="{{ $p['x'] }}" y="{{ $H + 14 }}" text-anchor="{{ $i === 0 ? 'start' : 'end' }}" font-size="11" fill="#6b6b80" font-family="Outfit, sans-serif">{{ $num($p['v']) }} kg</text>
                    @endif
                @endforeach
            </svg>
        </div>
    @endif

    {{-- Avaliações --}}
    <div class="st-section">Minhas avaliações</div>
    @forelse($measurements as $m)
        <a href="{{ route('student.measurements.pdf', $m) }}" class="st-card st-row">
            <div class="st-ic {{ $loop->first ? 'v' : 'c' }}">{!! StIcon::svg('file') !!}</div>
            <div style="flex:1;min-width:0;">
                <div class="st-row-title">Avaliação de {{ $m->date?->format('d/m/Y') ?? '—' }}</div>
                <div class="st-row-sub">
                    @if($m->weight){{ $num($m->weight) }} kg @endif
                    @if($m->body_fat)· {{ $num($m->body_fat) }}% gordura @endif
                    @if(!$m->weight && !$m->body_fat) Resultado completo em PDF @endif
                </div>
            </div>
            <span class="st-pill v">{!! StIcon::svg('download', 'st-i') !!} PDF</span>
        </a>
    @empty
        <div class="st-card st-empty">
            <div class="st-ic v">{!! StIcon::svg('ruler') !!}</div>
            <div class="st-row-title">Nenhuma avaliação ainda</div>
            <div class="st-row-sub">Quando {{ $professional ? \App\Support\StudentContext::firstName($professional) : 'seu personal' }} fizer sua avaliação, o resultado aparece aqui para baixar.</div>
        </div>
    @endforelse

    {{-- Antes e depois --}}
    @if($photoAfter)
        <div class="st-section">Antes e depois</div>
        <div class="st-card">
            <div style="display:grid;grid-template-columns:{{ $photoBefore ? '1fr 1fr' : '1fr' }};gap:10px;">
                @foreach(array_filter([$photoBefore, $photoAfter]) as $p)
                    <div>
                        <img src="{{ route('measurement.photo', ['measurementId' => $p->id, 'type' => 'front']) }}" alt="Foto de {{ $p->date?->format('d/m/Y') }}" loading="lazy"
                             style="width:100%;aspect-ratio:3/4;object-fit:cover;border-radius:14px;background:var(--st-soft);display:block;">
                        <div style="text-align:center;font-size:13px;margin-top:6px;">
                            <b>{{ $photoBefore && $p->id === $photoBefore->id ? 'Antes' : 'Agora' }}</b>
                            <span class="st-mut">· {{ $p->date?->format('d/m/Y') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Treinos --}}
    <div class="st-section">Seus treinos</div>
    <div class="st-stats">
        <div class="st-stat"><b>{{ $totalWorkouts }}</b><span>no total</span></div>
        <div class="st-stat"><b>{{ $thisMonthCount }}</b><span>este mês</span></div>
        <div class="st-stat"><b>{{ $bestStreak }}</b><span>melhor sequência</span></div>
    </div>
    <div class="st-card">
        <div class="st-row" style="justify-content:space-between;margin-bottom:12px;">
            <div class="st-row-title" style="font-size:14px;">Últimas 8 semanas</div>
            @if($streak > 1)<span class="st-pill o">{!! StIcon::svg('flame', 'st-i') !!} {{ $streak }} dias seguidos</span>@endif
        </div>
        <div style="display:flex;align-items:flex-end;gap:8px;height:96px;">
            @foreach($weeklyStats as $w)
                <div style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;gap:4px;">
                    <span style="font-size:11px;font-weight:700;color:{{ $w['count'] ? 'var(--st-v)' : '#c0c0cc' }};">{{ $w['count'] }}</span>
                    <div style="width:100%;border-radius:7px;background:{{ $loop->last ? 'var(--st-v)' : 'var(--st-v2)' }};height:{{ $w['count'] ? max(8, round($w['count'] / $maxWeek * 64)) : 4 }}px;{{ $w['count'] ? '' : 'background:#ececf2;' }}"></div>
                </div>
            @endforeach
        </div>
        <div class="st-mut" style="font-size:12px;margin-top:8px;text-align:center;">dias treinados por semana</div>
    </div>
</div>
@endsection
