{{-- Aba "Evolução" do perfil do aluno. Espera $student e $evo (App\Support\EvolutionReport::build com ?de=&ate=). --}}
@php
    $ER = 'App\Support\EvolutionReport';
    $e = $evo;
    $pair = $e['pair'];
    $last = $e['last'];
    $kpis = [
        ['weight', 'Peso', 'kg', null, 1],
        ['body_fat', 'Gordura', '%', 'down', 2],
        ['muscle_mass', 'Massa muscular', 'kg', 'up', 1],
        ['imc', 'IMC', '', null, 1],
    ];
    $tone = function ($d, $good) {
        if ($d === null || abs($d) < 0.05 || ! $good) return 'neu';
        return (($good === 'down') === ($d < 0)) ? 'good' : 'bad';
    };
    $chart = [
        'dates' => $e['dates'],
        'weight' => $e['series']['weight'] ?? [],
        'body_fat' => $e['series']['body_fat'] ?? [],
        'muscle_mass' => $e['series']['muscle_mass'] ?? [],
        'from' => $pair['from_index'] ?? null,
        'to' => $pair['to_index'] ?? null,
    ];
    // valor da 1ª avaliação → avaliação "até" (para o "desde a 1ª")
    $sinceFirst = function (string $f, int $dec) use ($e, $pair) {
        $s = $e['series'][$f] ?? null;
        if (! $s || ! $pair || $pair['from_index'] === 0) return null;
        $a = $s[0]; $b = $s[$pair['to_index']] ?? null;
        return ($a !== null && $b !== null) ? round($b - $a, $dec) : null;
    };
    $nEval = count($e['evaluations']);
    $mapSvg = $pair ? \App\Support\BodyMap::svg(\App\Support\BodyMap::points($e['series'])) : null;
    $baseUrl = route('personal.students.show', $student);
@endphp
<style>
    .evt { display: flex; flex-direction: column; gap: 18px; color: #14141c; }
    .evt-card { background: #fff; border: 1px solid #ececf3; border-radius: 20px; padding: 20px 22px; box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); }
    .evt-head { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
    .evt-head h3 { font-size: 18px; font-weight: 800; letter-spacing: -.01em; }
    .evt-head p { font-size: 13.5px; color: #6b6b80; margin-top: 2px; }
    .evt-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-left: auto; }
    .evt-btn { display: inline-flex; align-items: center; gap: 7px; padding: 9px 14px; border-radius: 12px; font-size: 13.5px; font-weight: 700; border: 1px solid #ececf3; color: #3b3b4f; background: #fff; transition: .12s; }
    .evt-btn:hover { border-color: #c4b5fd; background: #faf8ff; }
    .evt-btn.pri { border: 0; color: #fff; background: linear-gradient(135deg, #22d3ee, #a855f7); box-shadow: 0 8px 20px -10px rgba(139,92,246,.6); }
    .evt-btn svg { width: 16px; height: 16px; }
    .evt-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    .evt-kpi { background: #fff; border: 1px solid #ececf3; border-radius: 18px; padding: 16px 18px; }
    .evt-kpi small { display: block; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #6b6b80; }
    .evt-kpi b { display: block; font-size: 26px; font-weight: 800; letter-spacing: -.02em; margin-top: 4px; }
    .evt-kpi b span { font-size: 14px; font-weight: 600; color: #6b6b80; margin-left: 2px; }
    .evt-kpi .d { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; font-size: 12px; }
    .evt-chip { padding: 3px 8px; border-radius: 99px; font-weight: 700; background: #f1f1f6; color: #4b4b63; }
    .evt-chip.good { background: #dcfce7; color: #047857; }
    .evt-chip.bad { background: #ffe4e6; color: #be123c; }
    .evt-chip em { font-style: normal; font-weight: 500; opacity: .75; }
    .evt-seg { display: inline-flex; padding: 4px; border-radius: 12px; background: #f3f3f8; gap: 2px; }
    .evt-seg button { padding: 6px 12px; border-radius: 9px; font-size: 13px; font-weight: 700; color: #6b6b80; }
    .evt-seg button.on { background: #fff; color: #5b21b6; box-shadow: 0 1px 3px rgba(20,20,40,.1); }
    .evt-chart { position: relative; height: 260px; margin-top: 14px; }
    .evt-two { display: grid; grid-template-columns: minmax(0, 340px) minmax(0, 1fr); gap: 18px; align-items: start; }
    .evt-map svg { width: 100%; max-width: 260px; height: auto; display: block; margin: 6px auto 0; }
    .evt-pts { display: flex; flex-direction: column; margin-top: 12px; }
    .evt-pt { display: grid; grid-template-columns: 24px 1fr auto; gap: 10px; align-items: center; padding: 8px 0; border-top: 1px solid #f1f1f6; font-size: 13px; }
    .evt-pt i { width: 22px; height: 22px; border-radius: 50%; display: grid; place-items: center; font-style: normal; font-size: 11px; font-weight: 800; color: #fff; background: linear-gradient(135deg, #22d3ee, #a855f7); }
    .evt-pt .v { text-align: right; color: #3b3b4f; white-space: nowrap; }
    .evt-pt .v small { color: #9a9ab0; font-weight: 600; margin-left: 3px; }
    .evt-pt .muted { color: #9a9ab0; }
    .evt-h4 { font-size: 15px; font-weight: 800; }
    .evt-sub { font-size: 12.5px; color: #6b6b80; }
    .evt-grp { margin-top: 16px; }
    .evt-grp h5 { font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: #7c3aed; margin-bottom: 6px; }
    .evt-tbl { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    .evt-tbl th { text-align: right; font-size: 11.5px; font-weight: 700; color: #9a9ab0; text-transform: uppercase; letter-spacing: .05em; padding: 6px 8px; }
    .evt-tbl th:first-child, .evt-tbl td:first-child { text-align: left; padding-left: 0; }
    .evt-tbl td { text-align: right; padding: 8px; border-top: 1px solid #f1f1f6; color: #3b3b4f; white-space: nowrap; }
    .evt-tbl td:first-child { color: #14141c; font-weight: 600; white-space: normal; }
    .evt-tbl td.last { font-weight: 800; color: #14141c; }
    .evt-scroll { overflow-x: auto; }
    .evt-empty { text-align: center; padding: 38px 20px; }
    .evt-empty .ic { width: 54px; height: 54px; margin: 0 auto 12px; border-radius: 16px; display: grid; place-items: center; color: #fff; background: linear-gradient(135deg, #22d3ee, #a855f7); }
    .evt-empty b { display: block; font-size: 16px; font-weight: 800; }
    .evt-empty p { color: #6b6b80; font-size: 14px; margin: 6px auto 16px; max-width: 420px; }
    @media (max-width: 1024px) { .evt-two { grid-template-columns: 1fr; } }
    @media (max-width: 760px) { .evt-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } .evt-kpi b { font-size: 22px; } .evt-cmpbar .evt-seg { margin-left: 0; } }
    .evt-cmpbar { display: flex; flex-wrap: wrap; align-items: center; gap: 12px 18px; padding: 14px 18px; }
    .evt-cmpbar .ico { width: 32px; height: 32px; border-radius: 10px; display: grid; place-items: center; background: #f3efff; color: #7c3aed; font-weight: 800; }
    .evt-cmp-sel { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .evt-cmp-sel label { display: flex; align-items: center; gap: 7px; font-size: 12px; color: #6b6b80; font-weight: 700; }
    .evt-cmp-sel select { border: 1px solid #ececf3; background: #f7f7fb; border-radius: 10px; padding: 8px 32px 8px 11px; font-size: 13.5px; font-weight: 700; color: #14141c; cursor: pointer; }
    .evt-cmp-sel select:focus { outline: none; border-color: #c4b5fd; box-shadow: 0 0 0 3px rgba(139, 92, 246, .12); }
    .evt-cmp-arrow { color: #a78bfa; font-weight: 800; }
    .evt-cmpbar .evt-seg { margin-left: auto; }
    .evt-cmpbar .evt-seg a { padding: 6px 12px; border-radius: 9px; font-size: 13px; font-weight: 700; color: #6b6b80; }
    .evt-cmpbar .evt-seg a.on { background: #fff; color: #5b21b6; box-shadow: 0 1px 3px rgba(20,20,40,.1); }
    .evt-loading { opacity: .5; pointer-events: none; transition: opacity .15s; }
</style>

<div class="evt" x-data="studentEvolution(@js($chart))" x-init="$watch('activeTab', v => v === 'evolution' && $nextTick(() => draw()))" :class="going && 'evt-loading'">
    <div class="evt-card evt-head">
        <div>
            <h3>Evolução de {{ \Illuminate\Support\Str::of($student->name)->explode(' ')->first() }}</h3>
            <p>
                @if($e['count'] === 0) Nenhuma avaliação registrada ainda.
                @else {{ $e['count'] }} {{ $e['count'] === 1 ? 'avaliação' : 'avaliações' }} · última em {{ $last?->date?->format('d/m/Y') }}
                @endif
            </p>
        </div>
        <div class="evt-actions">
            @if($last)
                <a class="evt-btn" href="{{ route('personal.measurements.result-pdf', $last) }}" title="PDF com o resultado da última avaliação, explicado para o aluno">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Resultado da avaliação
                </a>
            @endif
            @if($pair)
                <a class="evt-btn" href="{{ route('personal.evolution.export-pdf', [$student, 'from' => $pair['from_id'], 'to' => $pair['to_id']]) }}">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M6 20h12a2 2 0 002-2V8l-6-6H6a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    PDF da evolução
                </a>
            @endif
            <a class="evt-btn pri" href="{{ route('personal.measurements.create', $student) }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M12 5v14m-7-7h14"/></svg>
                Nova avaliação
            </a>
        </div>
    </div>

    @if(! $pair)
        <div class="evt-card evt-empty">
            <div class="ic"><svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 17l6-6 4 4 8-8M14 7h7v7"/></svg></div>
            <b>{{ $e['count'] === 0 ? 'Ainda sem avaliações' : 'Falta só mais uma avaliação' }}</b>
            <p>{{ $e['count'] === 0 ? 'Registre a primeira avaliação do aluno. A partir da segunda, aqui aparecem os gráficos, o mapa de medidas e o comparativo.' : 'Com a próxima avaliação, aqui aparecem os gráficos, o mapa de medidas e o comparativo com a de ' . $last?->date?->format('d/m/Y') . '.' }}</p>
            <a class="evt-btn pri" href="{{ route('personal.measurements.create', $student) }}">Registrar avaliação</a>
        </div>
    @else
        {{-- Escolha das avaliações a comparar --}}
        <div class="evt-card evt-cmpbar">
            <div style="display:flex;align-items:center;gap:10px">
                <span class="ico">⇄</span>
                <div><div class="evt-h4">Comparar avaliações</div><div class="evt-sub">{{ $nEval }} avaliações registradas</div></div>
            </div>
            <div class="evt-cmp-sel">
                <label>De
                    <select x-ref="de" @change="go($refs.de.value, $refs.ate.value)" aria-label="Avaliação inicial">
                        @foreach($e['evaluations'] as $i => $ev)
                            <option value="{{ $ev['id'] }}" @selected($ev['id'] === $pair['from_id']) @disabled($ev['id'] === $pair['to_id'])>{{ $ev['date'] }}{{ $i === 0 ? ' · primeira' : '' }}</option>
                        @endforeach
                    </select>
                </label>
                <span class="evt-cmp-arrow">→</span>
                <label>Até
                    <select x-ref="ate" @change="go($refs.de.value, $refs.ate.value)" aria-label="Avaliação final">
                        @foreach($e['evaluations'] as $i => $ev)
                            <option value="{{ $ev['id'] }}" @selected($ev['id'] === $pair['to_id']) @disabled($ev['id'] === $pair['from_id'])>{{ $ev['date'] }}{{ $i === $nEval - 1 ? ' · última' : '' }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            @if($nEval > 2)
                @php
                    $lastId = $e['evaluations'][$nEval - 1]['id'];
                    $isPrev = $pair['to_id'] === $lastId && $pair['from_id'] === $e['evaluations'][$nEval - 2]['id'];
                    $isFirst = $pair['to_id'] === $lastId && $pair['from_id'] === $e['evaluations'][0]['id'];
                @endphp
                <div class="evt-seg">
                    <a href="{{ $baseUrl }}?aba=evolucao" class="{{ $isPrev ? 'on' : '' }}">Anterior → última</a>
                    <a href="{{ $baseUrl }}?aba=evolucao&de={{ $e['evaluations'][0]['id'] }}&ate={{ $lastId }}" class="{{ $isFirst ? 'on' : '' }}">Primeira → última</a>
                </div>
            @endif
        </div>

        {{-- Números principais (na avaliação "até") --}}
        <div class="evt-kpis">
            @foreach($kpis as [$f, $label, $unit, $good, $dec])
                @php $k = $pair['kpis'][$f] ?? null; $sf = $sinceFirst($f, $dec); @endphp
                <div class="evt-kpi">
                    <small>{{ $label }}</small>
                    <b>{{ $ER::num($k['value'] ?? null) }}@if($unit && ($k['value'] ?? null) !== null)<span>{{ $unit }}</span>@endif</b>
                    @if(($k['value'] ?? null) !== null)
                        <div class="d">
                            <span class="evt-chip {{ $tone($k['diff'], $good) }}">{{ $ER::delta($k['diff']) }} <em>desde {{ $pair['from_date'] }}</em></span>
                            @if($sf !== null)
                                <span class="evt-chip {{ $tone($sf, $good) }}">{{ $ER::delta($sf) }} <em>desde a 1ª</em></span>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Gráfico --}}
        <div class="evt-card">
            <div class="evt-head">
                <div>
                    <div class="evt-h4">Linha do tempo</div>
                    <div class="evt-sub">Todas as avaliações · em destaque as duas comparadas</div>
                </div>
                <div class="evt-seg" style="margin-left:auto">
                    <button type="button" :class="metric === 'weight' && 'on'" @click="metric = 'weight'; draw()">Peso</button>
                    <button type="button" :class="metric === 'body_fat' && 'on'" @click="metric = 'body_fat'; draw()">Gordura</button>
                    <button type="button" :class="metric === 'muscle_mass' && 'on'" @click="metric = 'muscle_mass'; draw()">Massa muscular</button>
                </div>
            </div>
            <div class="evt-chart">
                <canvas x-ref="canvas"></canvas>
                <p x-show="!hasData()" class="evt-sub" style="position:absolute;inset:0;display:grid;place-items:center">Sem dados dessa medida nas avaliações.</p>
            </div>
        </div>

        <div class="evt-two">
            {{-- Mapa de medidas --}}
            @if($pair['map'])
                <div class="evt-card evt-map">
                    <div class="evt-h4">Mapa de medidas</div>
                    <div class="evt-sub">{{ $pair['from_date'] }} → {{ $pair['to_date'] }} · D = direito, E = esquerdo</div>
                    {!! $mapSvg !!}
                    <div class="evt-pts">
                        @foreach($pair['map'] as $p)
                            <div class="evt-pt">
                                <i>{{ $p['n'] }}</i>
                                <span>{{ $p['label'] }}</span>
                                <span class="v">
                                    @if($p['pair'])
                                        @if($p['right'] || $p['left'])
                                            D {{ $p['right']['last_text'] ?? '—' }}<small>{{ $p['right']['delta_text'] ?? '' }}</small>
                                            &nbsp; E {{ $p['left']['last_text'] ?? '—' }}<small>{{ $p['left']['delta_text'] ?? '' }}</small>
                                        @else <span class="muted">não medido</span> @endif
                                    @else
                                        @if($p['value']) {{ $p['value']['last_text'] }} cm<small>{{ $p['value']['delta_text'] }}</small>
                                        @else <span class="muted">não medido</span> @endif
                                    @endif
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Comparativo --}}
            <div class="evt-card" x-data="{ cmp: 'pair' }" @if(! $pair['map']) style="grid-column: 1 / -1" @endif>
                <div class="evt-head">
                    <div>
                        <div class="evt-h4">Comparativo de medidas</div>
                        <div class="evt-sub" x-show="cmp === 'pair'">{{ $pair['from_date'] }} → {{ $pair['to_date'] }}</div>
                        @if($pair['since_first'])<div class="evt-sub" x-show="cmp === 'first'" x-cloak>{{ $pair['since_first']['from_date'] }} → {{ $pair['since_first']['to_date'] }}</div>@endif
                    </div>
                    @if($pair['since_first'])
                        <div class="evt-seg" style="margin-left:auto">
                            <button type="button" :class="cmp === 'pair' && 'on'" @click="cmp = 'pair'">Datas escolhidas</button>
                            <button type="button" :class="cmp === 'first' && 'on'" @click="cmp = 'first'">Desde a 1ª</button>
                        </div>
                    @endif
                </div>
                @foreach(array_filter(['pair' => ['from_date' => $pair['from_date'], 'to_date' => $pair['to_date'], 'groups' => $pair['groups']], 'first' => $pair['since_first']]) as $which => $cmp)
                    <div class="evt-scroll" x-show="cmp === '{{ $which }}'" @if($which === 'first') x-cloak @endif>
                        @foreach($cmp['groups'] as $g)
                            <div class="evt-grp">
                                <h5>{{ $g['title'] }}</h5>
                                <table class="evt-tbl">
                                    <thead><tr><th>Medida</th><th>{{ $cmp['from_date'] }}</th><th>{{ $cmp['to_date'] }}</th><th>Diferença</th></tr></thead>
                                    <tbody>
                                        @foreach($g['rows'] as $r)
                                            <tr>
                                                <td>{{ $r['label'] }}</td>
                                                <td>{{ $r['prev_text'] }}</td>
                                                <td class="last">{{ $r['last_text'] }}</td>
                                                <td><span class="evt-chip {{ $r['tone'] === 'good' ? 'good' : ($r['tone'] === 'bad' ? 'bad' : '') }}">{{ $r['delta_text'] }}{{ $r['delta_text'] !== '—' && $r['delta_text'] !== '=' && $r['unit'] ? ' ' . $r['unit'] : '' }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Histórico --}}
        <div class="evt-card">
            <div class="evt-h4">Todas as avaliações</div>
            <div class="evt-scroll" style="margin-top:8px">
                <table class="evt-tbl">
                    <thead><tr><th>Data</th><th>Peso</th><th>Gordura %</th><th>Massa musc.</th><th>IMC</th><th>Cintura</th><th>Quadril</th></tr></thead>
                    <tbody>
                        @foreach($e['history'] as $h)
                            <tr>
                                <td>{{ $h['date'] }}</td>
                                <td class="last">{{ $h['weight'] ?? '—' }}</td>
                                <td>{{ $h['body_fat'] ?? '—' }}</td>
                                <td>{{ $h['muscle_mass'] ?? '—' }}</td>
                                <td>{{ $h['imc'] ?? '—' }}</td>
                                <td>{{ $h['waist'] ?? '—' }}</td>
                                <td>{{ $h['hips'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

@once
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
function studentEvolution(data) {
    const META = {
        weight: { label: 'Peso (kg)', color: '#8b5cf6' },
        body_fat: { label: 'Gordura (%)', color: '#f43f5e' },
        muscle_mass: { label: 'Massa muscular (kg)', color: '#06b6d4' },
    };
    let chart = null;
    return {
        metric: 'weight',
        going: false,
        hasData() { return (data[this.metric] || []).some(v => v !== null); },
        init() { if (this.activeTab === 'evolution') this.$nextTick(() => this.draw()); },
        go(de, ate) {
            if (!de || !ate || de === ate) return;
            this.going = true;
            window.location = @js($baseUrl) + '?aba=evolucao&de=' + de + '&ate=' + ate;
        },
        draw() {
            if (!window.Chart || !this.$refs.canvas) return;
            const m = META[this.metric];
            const vals = data[this.metric] || [];
            const hl = i => i === data.from || i === data.to;
            if (chart) chart.destroy();
            const ctx = this.$refs.canvas.getContext('2d');
            const grad = ctx.createLinearGradient(0, 0, 0, 260);
            grad.addColorStop(0, m.color + '33'); grad.addColorStop(1, m.color + '00');
            chart = new Chart(ctx, {
                type: 'line',
                data: { labels: data.dates, datasets: [{ label: m.label, data: vals, borderColor: m.color, backgroundColor: grad, fill: true, tension: .35, spanGaps: true, borderWidth: 3,
                    pointRadius: vals.map((_, i) => hl(i) ? 7 : 4), pointBackgroundColor: vals.map((_, i) => hl(i) ? m.color : '#fff'), pointBorderColor: m.color, pointBorderWidth: 2 }] },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ' ' + m.label + ': ' + (c.parsed.y ?? '—').toLocaleString('pt-BR') } } },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: '#6b6b80' } },
                        y: { grid: { color: '#f1f1f6' }, border: { display: false }, ticks: { color: '#6b6b80' } },
                    },
                },
            });
        },
    };
}
</script>
@endonce
