{{--
    Aba "Cargas" do treino: um gráfico por exercício com a maior carga de cada dia (o que o aluno anotou na tela de treino).
    Variáveis: $loads (LoadProgress::forWorkout), $isStudent (texto fala com o aluno ou com o personal)
--}}
@php
    $num = fn ($v) => number_format((float) $v, fmod((float) $v, 1) == 0.0 ? 0 : 1, ',', '.');
    $withData = $loads->filter(fn ($r) => $r['points']->isNotEmpty());
    $chartData = $loads->values()->map(fn ($r, $i) => [
        'id' => 'ld-' . $i,
        'labels' => $r['points']->map(fn ($p) => \Carbon\Carbon::parse($p['date'])->format('d/m'))->all(),
        'top' => $r['points']->pluck('top')->all(),
        'reps' => $r['points']->pluck('reps')->all(),
        'volume' => $r['points']->pluck('volume')->all(),
    ])->filter(fn ($c) => count($c['top']) > 0)->values();
    $byDay = $loads->values()->map(fn ($r, $i) => $r + ['i' => $i])->groupBy('day');
@endphp
<style>
    .ld { font-family: Inter, ui-sans-serif, system-ui, sans-serif; color: #0f172a; }
    .ld-intro { margin: 0 0 14px; font-size: 14px; color: #64748b; line-height: 1.5; }
    .ld-sum { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-bottom: 16px; }
    .ld-sum div { padding: 12px 14px; border-radius: 16px; background: #fff; border: 1px solid #e8e8f0; }
    .ld-sum b { display: block; font-size: 22px; font-weight: 800; }
    .ld-sum span { font-size: 12.5px; color: #64748b; font-weight: 600; }
    .ld-day { margin: 18px 0 8px; font-size: 13px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; color: #6d28d9; }
    .ld-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .ld-card { padding: 14px 14px 10px; border-radius: 18px; background: #fff; border: 1px solid #e8e8f0; box-shadow: 0 4px 14px rgba(15,23,42,.04); min-width: 0; }
    .ld-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
    .ld-name { font-size: 15px; font-weight: 800; line-height: 1.25; }
    .ld-sub { margin-top: 2px; font-size: 12.5px; color: #64748b; }
    .ld-now { text-align: right; white-space: nowrap; }
    .ld-now b { font-size: 20px; font-weight: 800; }
    .ld-now small { font-size: 12px; color: #64748b; font-weight: 700; margin-left: 2px; }
    .ld-chip { display: inline-block; margin-top: 3px; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 800; background: #f1f5f9; color: #475569; }
    .ld-chip.up { background: #dcfce7; color: #15803d; }
    .ld-chip.down { background: #fee2e2; color: #b91c1c; }
    .ld-chart { position: relative; height: 150px; margin-top: 10px; }
    .ld-noload { margin: 8px 2px 0; font-size: 13px; color: #94a3b8; }
    .ld-none { margin-top: 10px; padding: 14px; border-radius: 12px; background: #f8fafc; font-size: 13px; color: #94a3b8; text-align: center; }
    .ld-empty { padding: 26px 20px; border-radius: 18px; background: #fff; border: 1.5px dashed #d9d3fb; text-align: center; }
    .ld-empty b { display: block; font-size: 16px; margin-bottom: 6px; }
    .ld-empty p { margin: 0; font-size: 14px; color: #64748b; line-height: 1.5; }
    @media (max-width: 760px) { .ld-grid { grid-template-columns: 1fr; } .ld-sum b { font-size: 19px; } }
</style>

<div class="ld" x-data="workoutLoads(@js($chartData))" x-init="$watch('tab', v => v === 'cargas' && draw())">
    @if($withData->isEmpty())
        <div class="ld-empty">
            <b>Ainda não tem carga anotada</b>
            <p>
                @if($isStudent)
                    Na tela do treino, anote o peso de cada série. Depois de alguns treinos, aqui aparece um gráfico de cada exercício mostrando sua evolução.
                @else
                    Quando o aluno anotar o peso das séries na tela de treino do app, aqui aparece um gráfico de cada exercício com a evolução das cargas.
                @endif
            </p>
        </div>
    @else
        <p class="ld-intro">
            {{ $isStudent ? 'A maior carga que você anotou em cada treino.' : 'A maior carga que o aluno anotou em cada treino, por exercício.' }}
            Toque no gráfico para ver as repetições do dia.
        </p>
        @php
            $ups = $withData->filter(fn ($r) => ($r['delta'] ?? 0) > 0)->count();
            $lastDate = $withData->map(fn ($r) => $r['last']['date'])->max();
        @endphp
        <div class="ld-sum">
            <div><b>{{ $withData->count() }}</b><span>exercícios com carga</span></div>
            <div><b style="color:#15803d;">{{ $ups }}</b><span>subiram de carga</span></div>
            <div><b>{{ \Carbon\Carbon::parse($lastDate)->format('d/m') }}</b><span>última anotação</span></div>
        </div>

        @foreach($byDay as $dayName => $rows)
            <div class="ld-day">{{ $dayName }}</div>
            @php $noLoad = $rows->filter(fn ($r) => $r['points']->isEmpty()); @endphp
            <div class="ld-grid">
                @foreach($rows->filter(fn ($r) => $r['points']->isNotEmpty()) as $r)
                    <div class="ld-card">
                        <div class="ld-head">
                            <div style="min-width:0;">
                                <div class="ld-name">{{ $r['name'] }}</div>
                                <div class="ld-sub">
                                    @if($r['points']->count() > 1)
                                        De {{ $num($r['first']['top']) }} kg ({{ \Carbon\Carbon::parse($r['first']['date'])->format('d/m') }}) para {{ $num($r['last']['top']) }} kg · {{ $r['points']->count() }} treinos
                                    @else
                                        1 treino anotado
                                    @endif
                                    <br>{{ $r['last_up'] ? 'Último recorde em ' . \Carbon\Carbon::parse($r['last_up'])->format('d/m') . ' · ' : '' }}recorde {{ $num($r['best']) }} kg
                                </div>
                            </div>
                            @if($r['last'])
                                <div class="ld-now">
                                    <b>{{ $num($r['last']['top']) }}</b><small>kg</small>
                                    @if($r['delta'] !== null)
                                        <div><span class="ld-chip {{ $r['delta'] > 0 ? 'up' : ($r['delta'] < 0 ? 'down' : '') }}">{{ $r['delta'] > 0 ? '▲ +' : ($r['delta'] < 0 ? '▼ −' : '') }}{{ $r['delta'] == 0 ? 'igual' : $num(abs($r['delta'])) . ' kg' }}@if($r['pct'] && $r['delta'] != 0) ({{ $r['pct'] > 0 ? '+' : '−' }}{{ abs($r['pct']) }}%)@endif</span></div>
                                    @endif
                                </div>
                            @endif
                        </div>
                        @if($r['points']->isNotEmpty())
                            <div class="ld-chart"><canvas id="ld-{{ $r['i'] }}" aria-label="Evolução da carga de {{ $r['name'] }}"></canvas></div>
                        @else
                            <div class="ld-none">{{ $isStudent ? 'Anote o peso das séries para ver o gráfico.' : 'O aluno ainda não anotou carga neste exercício.' }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
            @if($noLoad->isNotEmpty())
                <p class="ld-noload">Sem carga anotada: {{ $noLoad->pluck('name')->join(', ', ' e ') }}.</p>
            @endif
        @endforeach
    @endif
</div>

