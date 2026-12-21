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
    @if($photoList->isNotEmpty())
        @php
            $baViews = ['front' => 'Frente', 'back' => 'Costas', 'side_right' => 'Lado D', 'side_left' => 'Lado E'];
        @endphp
        <style>
            .ba-sels { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 10px; }
            .ba-sels label { display: block; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; color: var(--st-mut); margin-bottom: 4px; }
            .ba-sels select { width: 100%; border: 1px solid var(--st-line); border-radius: 12px; padding: 9px 10px; font-size: 14px; font-weight: 600; background: #fff; color: var(--st-tx); }
            .ba-tabs { display: flex; background: var(--st-soft); border-radius: 12px; padding: 4px; gap: 2px; margin-bottom: 10px; overflow-x: auto; }
            .ba-tabs button { flex: 1; padding: 7px 6px; border-radius: 9px; font-size: 13px; font-weight: 700; color: var(--st-mut); white-space: nowrap; }
            .ba-tabs button.on { background: #fff; color: var(--st-v); box-shadow: 0 1px 3px rgba(20,20,40,.12); }
            .ba-tabs button:disabled { opacity: .4; }
            .ba-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
            .ba-grid.one { grid-template-columns: 1fr; max-width: 260px; margin: 0 auto; }
            .ba-pane { position: relative; aspect-ratio: 3 / 4; border-radius: 14px; overflow: hidden; background: #0f0f17; display: block; width: 100%; padding: 0; }
            .ba-pane img { width: 100%; height: 100%; object-fit: contain; display: block; }
            .ba-tag { position: absolute; left: 6px; top: 6px; padding: 3px 8px; border-radius: 99px; font-size: 11px; font-weight: 800; color: #fff; background: rgba(15,15,23,.65); }
            .ba-tag.after { background: linear-gradient(135deg, rgba(34,211,238,.9), rgba(168,85,247,.9)); }
            .ba-empty { position: absolute; inset: 0; display: grid; place-items: center; text-align: center; color: #9a9ab0; font-size: 12px; background: var(--st-soft); border: 1.5px dashed var(--st-line); border-radius: 14px; }
            .ba-angle { font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; color: var(--st-mut); margin: 12px 0 6px; }
            .ba-angle:first-child { margin-top: 0; }
            .ba-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 12px; }
            .ba-st { border: 1px solid var(--st-line); border-radius: 12px; padding: 8px 10px; }
            .ba-st span { display: block; font-size: 10.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; color: #9a9ab0; }
            .ba-st b { font-size: 15px; font-weight: 800; }
            .ba-st small { display: block; font-size: 11.5px; font-weight: 800; }
            .ba-st small.good { color: #059669; } .ba-st small.bad { color: #e11d48; } .ba-st small.neu { color: #9a9ab0; }
            .ba-full { position: fixed; inset: 0; z-index: 9000; background: rgba(8,8,14,.94); display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 16px; }
            .ba-full img { max-width: 100%; max-height: 82vh; object-fit: contain; border-radius: 10px; }
            .ba-full p { color: #fff; font-size: 14px; font-weight: 700; margin-top: 10px; }
            .ba-full button { position: absolute; top: 14px; right: 14px; width: 40px; height: 40px; border-radius: 99px; background: rgba(255,255,255,.15); color: #fff; font-size: 22px; }
        </style>

        <div class="st-section">Antes e depois</div>
        <div class="st-card" x-data="studentBeforeAfter(@js($photoList))">
            {{-- Escolher quais avaliações comparar --}}
            <template x-if="list.length > 1">
                <div class="ba-sels">
                    <div>
                        <label for="baL">Antes</label>
                        <select id="baL" x-model.number="leftId">
                            <template x-for="m in list" :key="m.id"><option :value="m.id" x-text="m.date" :selected="m.id === leftId"></option></template>
                        </select>
                    </div>
                    <div>
                        <label for="baR">Depois</label>
                        <select id="baR" x-model.number="rightId">
                            <template x-for="m in list" :key="m.id"><option :value="m.id" x-text="m.date" :selected="m.id === rightId"></option></template>
                        </select>
                    </div>
                </div>
            </template>

            {{-- Ângulo: uma de cada vez ou as 4 juntas --}}
            <div class="ba-tabs">
                @foreach($baViews as $k => $label)
                    <button type="button" :class="{ on: view === '{{ $k }}' }" @click="view = '{{ $k }}'"
                            :disabled="!L.photos['{{ $k }}'] && !R.photos['{{ $k }}']">{{ $label }}</button>
                @endforeach
                <button type="button" :class="{ on: view === 'all' }" @click="view = 'all'">Todas</button>
            </div>

            <template x-for="a in shownAngles()" :key="a">
                <div>
                    <div class="ba-angle" x-show="view === 'all'" x-text="labels[a]"></div>
                    <div class="ba-grid" :class="{ one: single }">
                        <template x-for="side in sides()" :key="side + a">
                            <div>
                                <template x-if="M(side).photos[a]">
                                    <button type="button" class="ba-pane" @click="open(side, a)" :aria-label="'Ver foto em tela cheia'">
                                        <img :src="M(side).photos[a]" alt="" loading="lazy">
                                        <span class="ba-tag" :class="{ after: side === 'R' }" x-text="tag(side)"></span>
                                    </button>
                                </template>
                                <template x-if="!M(side).photos[a]">
                                    <div class="ba-pane" style="background:transparent;">
                                        <div class="ba-empty"><div>Sem foto deste ângulo<br><small x-text="M(side).date"></small></div></div>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <div class="st-mut" style="font-size:12px;margin-top:8px;text-align:center;">Toque na foto para ver maior</div>

            <template x-if="!single && L.id !== R.id">
                <div class="ba-stats">
                    <div class="ba-st"><span>Intervalo</span><b x-text="daysTxt()"></b></div>
                    <div class="ba-st"><span>Peso</span><b x-text="fmt(R.weight, ' kg')"></b><small :class="tone(R.weight, L.weight)" x-text="diff(R.weight, L.weight)"></small></div>
                    <div class="ba-st"><span>Gordura</span><b x-text="fmt(R.fat, '%')"></b><small :class="tone(R.fat, L.fat)" x-text="diff(R.fat, L.fat)"></small></div>
                </div>
            </template>

            {{-- Tela cheia --}}
            <template x-if="full">
                <div class="ba-full" @click.self="full = null" @keydown.escape.window="full = null">
                    <button type="button" @click="full = null" aria-label="Fechar">×</button>
                    <img :src="full.src" alt="">
                    <p x-text="full.label"></p>
                </div>
            </template>
        </div>

        <script>
            function studentBeforeAfter(list) {
                return {
                    list,
                    labels: { front: 'Frente', back: 'Costas', side_right: 'Lado D', side_left: 'Lado E' },
                    leftId: list[0].id,
                    rightId: list[list.length - 1].id,
                    view: 'front',
                    full: null,
                    init() {
                        // Começa no primeiro ângulo que tem foto
                        const first = Object.keys(this.labels).find(k => this.L.photos[k] || this.R.photos[k]);
                        if (first) this.view = first;
                    },
                    get single() { return this.list.length < 2; },
                    get L() { return this.list.find(m => m.id === this.leftId) || this.list[0]; },
                    get R() { return this.list.find(m => m.id === this.rightId) || this.list[this.list.length - 1]; },
                    M(side) { return side === 'L' ? this.L : this.R; },
                    sides() { return this.single ? ['R'] : ['L', 'R']; },
                    shownAngles() {
                        // Em "Todas", pula o ângulo que não tem foto em nenhuma das duas avaliações
                        return this.view === 'all'
                            ? Object.keys(this.labels).filter(k => this.L.photos[k] || this.R.photos[k])
                            : [this.view];
                    },
                    tag(side) { return this.single ? this.R.date : (side === 'L' ? 'Antes · ' : 'Depois · ') + this.M(side).date; },
                    open(side, a) { this.full = { src: this.M(side).photos[a], label: this.labels[a] + ' · ' + this.M(side).date }; },
                    num(v) { return v.toLocaleString('pt-BR', { maximumFractionDigits: 1 }); },
                    fmt(v, u) { return v === null ? '—' : this.num(v) + u; },
                    diff(a, b) {
                        if (a === null || b === null) return '';
                        const d = Math.round((a - b) * 10) / 10;
                        return d === 0 ? 'igual' : (d > 0 ? '+' : '−') + this.num(Math.abs(d));
                    },
                    tone(a, b) { if (a === null || b === null || a === b) return 'neu'; return a < b ? 'good' : 'bad'; },
                    daysTxt() {
                        if (!this.L.iso || !this.R.iso) return '—';
                        const d = Math.abs(Math.round((new Date(this.R.iso) - new Date(this.L.iso)) / 86400000));
                        return d === 1 ? '1 dia' : d + ' dias';
                    },
                };
            }
        </script>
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
