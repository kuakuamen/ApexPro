<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>Relatório de evolução - {{ $student->name }}</title>
<style>
    @page { size: A4; margin: 26px 28px 40px; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #14141c; font-size: 10px; }
    .muted { color: #6b6b80; }
    table { border-collapse: collapse; width: 100%; }

    .hero { background: #0b0b14; border-radius: 14px; padding: 18px 20px; color: #fff; }
    .hero td { vertical-align: top; }
    .brand { font-size: 13px; font-weight: bold; color: #22d3ee; letter-spacing: .3px; }
    .brand span { color: #c084fc; }
    .hero h1 { margin: 6px 0 2px; font-size: 21px; color: #fff; }
    .hero .sub { color: #a5a7c4; font-size: 10.5px; }
    .hero .meta { text-align: right; font-size: 9.5px; color: #a5a7c4; line-height: 1.6; }
    .hero .meta b { color: #fff; }
    .bar { height: 4px; border-radius: 4px; margin-top: 14px; background: #6366f1; }
    .bar i { display: block; float: left; height: 4px; width: 33.3%; }

    .sec { margin-top: 16px; page-break-inside: avoid; }
    .sec-t { font-size: 13px; font-weight: bold; margin: 0 0 8px; color: #14141c; }
    .sec-t small { font-size: 9.5px; font-weight: normal; color: #6b6b80; margin-left: 6px; }

    .kpis td { width: 25%; padding: 0 4px; vertical-align: top; }
    .kpis td:first-child { padding-left: 0; } .kpis td:last-child { padding-right: 0; }
    .kpi { border: 1px solid #ececf3; border-radius: 12px; padding: 11px 12px; background: #fff; }
    .kpi .l { font-size: 8.5px; text-transform: uppercase; letter-spacing: .5px; color: #6b6b80; }
    .kpi .v { font-size: 20px; font-weight: bold; margin: 4px 0 6px; color: #14141c; }
    .kpi .v small { font-size: 10px; font-weight: normal; color: #6b6b80; }
    .kpi .d { font-size: 8.5px; color: #6b6b80; margin-top: 3px; }

    .pill { display: inline-block; padding: 2px 7px; border-radius: 20px; font-weight: bold; font-size: 9px; }
    .good { background: #dcfce7; color: #047857; }
    .bad { background: #ffe4e6; color: #be123c; }
    .neutral { background: #eef0f6; color: #4b4b63; }

    .hl td { padding: 0 4px 0 0; }
    .hl-c { border-radius: 10px; padding: 8px 10px; background: #f5f3ff; border: 1px solid #e4dcfd; }
    .hl-c b { display: block; font-size: 14px; color: #5b21b6; }
    .hl-c span { font-size: 8.5px; color: #6b6b80; }

    .charts td { width: 50%; vertical-align: top; padding: 0 5px 10px; }
    .charts td.l { padding-left: 0; } .charts td.r { padding-right: 0; }
    .chart { border: 1px solid #ececf3; border-radius: 12px; padding: 10px 10px 6px; }
    .chart h3 { margin: 0 0 2px; font-size: 10.5px; }
    .legend { font-size: 8.5px; color: #6b6b80; margin-bottom: 4px; }
    .dot { display: inline-block; width: 7px; height: 7px; border-radius: 4px; margin: 0 3px 0 6px; }
    .chart img { width: 100%; }

    .card { border: 1px solid #ececf3; border-radius: 12px; overflow: hidden; }
    .tbl th { background: #f6f7fb; color: #6b6b80; font-size: 8.5px; text-transform: uppercase; letter-spacing: .4px; padding: 7px 9px; text-align: center; font-weight: bold; }
    .tbl th.lft, .tbl td.lft { text-align: left; }
    .tbl td { padding: 6px 9px; border-top: 1px solid #f0f1f6; text-align: center; font-size: 9.5px; }
    .tbl td.lft { font-weight: bold; color: #2a2a38; }
    .tbl td.old { color: #8b8ba0; }
    .tbl td.new { font-weight: bold; }
    .tbl .grp td { background: #fbfbfe; color: #6366f1; font-weight: bold; text-align: left; font-size: 9px; text-transform: uppercase; letter-spacing: .5px; padding: 6px 9px; }
    .hint { font-weight: normal; color: #8b8ba0; font-size: 8px; }

    .map td { padding: 5px 6px; border-top: 1px solid #f0f1f6; font-size: 9.5px; vertical-align: middle; }
    .map .c { text-align: center; white-space: nowrap; }
    .map .map-gh td { border-top: 0; padding-top: 9px; color: #6366f1; font-weight: bold; font-size: 8.5px; text-transform: uppercase; letter-spacing: .5px; border-bottom: 1px solid #ececf3; }
    .map .map-gh td.c { color: #8b8ba0; }
    .map .n { display: block; width: 17px; height: 17px; line-height: 17px; border-radius: 9px; background: #8b5cf6; color: #fff; font-weight: bold; font-size: 8.5px; text-align: center; }
    .old-t { color: #8b8ba0; }
    .side-h { font-size: 9px; font-weight: bold; color: #6366f1; }
    .note { margin-top: 6px; font-size: 8.5px; color: #8b8ba0; }

    .footer { position: fixed; bottom: -26px; left: 0; right: 0; text-align: center; font-size: 8px; color: #8b8ba0; }
</style>
</head>
<body>
@php
    $R = $report;
    // As duas avaliações comparadas: as que o personal escolheu na tela (padrão: anterior → última)
    $P = $R['pair'];
    $S = $P ? $P['kpis'] : null;
    $cmp = $P;
    $first = $P ? $P['since_first'] : null;
    $sinceRow = function ($field) use ($first) { if (! $first) return null; foreach ($first['groups'] as $g) foreach ($g['rows'] as $row) if ($row['field'] === $field) return $row; return null; };
    $fmt = fn ($v, $d = 1) => $v === null ? '—' : number_format((float) $v, $d, ',', '.');
    $sign = fn ($d, $dec = 1) => $d === null ? '—' : (abs($d) < 0.05 ? '=' : ($d > 0 ? '+' : '−') . number_format(abs($d), $dec, ',', '.'));
    $tone = function ($d, $good) { if ($d === null || abs($d) < 0.05 || ! $good) return 'neutral'; return (($good === 'down') === ($d < 0)) ? 'good' : 'bad'; };
    $period = ($R['count'] >= 2) ? ($R['dates'][0] . ' a ' . end($R['dates'])) : ($R['dates'][0] ?? '—');
    $ser = $R['series'];

    // Destaques: maiores mudanças em medidas-chave (desde o início quando há 3+ avaliações)
    $base = $cmp;
    $highlights = [];
    if ($base) {
        $pick = ['weight' => 'de peso', 'body_fat' => 'pontos de gordura', 'sum_skinfolds' => 'na soma das dobras', 'waist' => 'de cintura', 'abdomen' => 'de abdômen', 'hips' => 'de quadril', 'muscle_mass' => 'de massa muscular'];
        foreach ($base['groups'] as $g) foreach ($g['rows'] as $row) {
            if (isset($pick[$row['field']]) && $row['delta'] !== null && abs($row['delta']) >= 0.1) {
                $highlights[$row['field']] = [$row['delta_text'] . ' ' . ($row['field'] === 'body_fat' ? '' : $row['unit']), $pick[$row['field']]];
            }
        }
        $highlights = array_slice(array_replace(array_intersect_key(array_flip(array_keys($pick)), $highlights), $highlights), 0, 4, true);
    }

    $charts = [];
    if ($R['count'] >= 2) {
        if (isset($ser['weight']) || isset($ser['muscle_mass'])) {
            $sets = []; $leg = [];
            if (isset($ser['weight'])) { $sets[] = ['color' => '#6366f1', 'values' => $ser['weight'], 'fill' => true]; $leg[] = ['#6366f1', 'Peso (kg)']; }
            if (isset($ser['muscle_mass'])) { $sets[] = ['color' => '#10b981', 'values' => $ser['muscle_mass']]; $leg[] = ['#10b981', 'Massa muscular (kg)']; }
            $charts[] = ['Peso e massa muscular', $leg, \App\Support\EvolutionChart::line($R['dates'], $sets, 360, 190)];
        }
        if (isset($ser['body_fat'])) {
            $charts[] = ['% de gordura corporal', [['#f59e0b', '% de gordura']], \App\Support\EvolutionChart::line($R['dates'], [['color' => '#f59e0b', 'values' => $ser['body_fat'], 'fill' => true]], 360, 190, '%')];
        }
        $circ = array_filter(['waist' => ['#06b6d4', 'Cintura'], 'abdomen' => ['#a855f7', 'Abdômen'], 'hips' => ['#ec4899', 'Quadril']], fn ($v, $k) => isset($ser[$k]), ARRAY_FILTER_USE_BOTH);
        if ($circ) {
            $charts[] = ['Cintura, abdômen e quadril (cm)', array_values($circ), \App\Support\EvolutionChart::line($R['dates'], array_map(fn ($k) => ['color' => $circ[$k][0], 'values' => $ser[$k]], array_keys($circ)), 360, 190)];
        }
        if (isset($ser['sum_skinfolds'])) {
            $charts[] = ['Soma das dobras cutâneas (mm)', [['#e11d48', 'Soma das dobras']], \App\Support\EvolutionChart::line($R['dates'], [['color' => '#e11d48', 'values' => $ser['sum_skinfolds'], 'fill' => true]], 360, 190)];
        }
    }
@endphp

<div class="footer">ApexPro · Relatório de evolução de {{ $student->name }} · gerado em {{ $generatedAt->format('d/m/Y \à\s H:i') }}</div>

{{-- Cabeçalho --}}
<div class="hero">
    <table><tr>
        <td style="width:60%">
            @include('pdf._brand', ['owner' => $professional])
            <h1>{{ $student->name }}</h1>
            <div class="sub">Relatório de evolução física · {{ $P ? ($P['from_date'] . ' → ' . $P['to_date']) : $period }} · {{ $R['count'] }} {{ $R['count'] === 1 ? 'avaliação' : 'avaliações' }}</div>
        </td>
        <td class="meta" style="width:40%">
            Profissional: <b>{{ $professional->name ?? 'Profissional' }}</b><br>
            @if(!empty($professional->cref))CREF: <b>{{ $professional->cref }}</b><br>@endif
            @if(!empty($professional->phone))Telefone: <b>{{ $professional->phone }}</b><br>@endif
            @if(!empty($professional->email))E-mail: <b>{{ $professional->email }}</b><br>@endif
            Emitido em: <b>{{ $generatedAt->format('d/m/Y H:i') }}</b>
        </td>
    </tr></table>
    <div class="bar"><i style="background:#22d3ee"></i><i style="background:#6366f1"></i><i style="background:#a855f7"></i></div>
</div>

@if(!$S)
    <div class="sec"><div class="card" style="padding:16px">Ainda não há avaliações suficientes para comparar. Assim que a próxima avaliação for registrada, este relatório mostrará a evolução.</div></div>
@else
    {{-- Resumo --}}
    <div class="sec">
        <div class="sec-t">Resumo em {{ $cmp['to_date'] }} <small>comparado com a avaliação de {{ $cmp['from_date'] }}</small></div>
        <table class="kpis"><tr>
            @foreach([['weight', 'Peso', 'kg', 'down', 1], ['muscle_mass', 'Massa muscular', 'kg', 'up', 1], ['body_fat', '% de gordura', '%', 'down', 1], ['imc', 'IMC', '', 'down', 1]] as [$f, $lab, $u, $good, $dec])
                @php $k = $S[$f] ?? null; @endphp
                <td><div class="kpi">
                    <div class="l">{{ $lab }}</div>
                    <div class="v">{{ $fmt($k['value'] ?? null, $dec) }} <small>{{ $u }}</small></div>
                    <span class="pill {{ $tone($k['diff'] ?? null, $good) }}">{{ $sign($k['diff'] ?? null) }} {{ $u }}</span>
                    @php $sr = $sinceRow($f); @endphp
                    @if($sr && $sr['delta'] !== null)
                        <div class="d">desde a primeira ({{ $first['from_date'] }}): <b>{{ $sign($sr['delta']) }} {{ $u }}</b></div>
                    @endif
                </div></td>
            @endforeach
        </tr></table>
    </div>

    @if($highlights)
        <div class="sec">
            <div class="sec-t">Destaques <small>{{ $cmp['from_date'] }} → {{ $cmp['to_date'] }}</small></div>
            <table class="hl"><tr>
                @foreach($highlights as [$val, $txt])
                    <td style="width:{{ round(100 / count($highlights), 2) }}%"><div class="hl-c"><b>{{ $val }}</b><span>{{ $txt }}</span></div></td>
                @endforeach
            </tr></table>
        </div>
    @endif

    {{-- Gráficos --}}
    @if($charts)
        <div class="sec" style="page-break-inside:auto">
            <div class="sec-t">Gráficos da evolução</div>
            <table class="charts">
                @foreach(array_chunk($charts, 2) as $pair)
                    <tr>
                        @foreach($pair as $i => [$title, $leg, $img])
                            <td class="{{ $i === 0 ? 'l' : 'r' }}"><div class="chart">
                                <h3>{{ $title }}</h3>
                                <div class="legend">@foreach($leg as [$c, $t])<span class="dot" style="background:{{ $c }}"></span>{{ $t }}@endforeach</div>
                                <img src="{{ $img }}" alt="">
                            </div></td>
                        @endforeach
                        @if(count($pair) === 1)<td class="r"></td>@endif
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    {{-- Mapa de medidas --}}
    @php
        $mapRows = $P ? $P['map'] : null;
        $mapFrom = $cmp['from_date'] ?? '';
        $mv = fn ($r) => $r ? ('<span class="old-t">' . e($r['prev_text']) . '</span> → <b>' . e($r['last_text']) . '</b>' . ($r['delta'] !== null ? ' <span class="pill neutral">' . e($r['delta_text']) . '</span>' : '')) : '<span class="old-t"><i>não medido</i></span>';
    @endphp
    @if($mapRows)
        <div class="sec">
            <div class="sec-t">Mapa de medidas <small>circunferências em cm · {{ $mapFrom }} → {{ $cmp['to_date'] ?? '' }}</small></div>
            <div class="card" style="padding:12px">
                <table><tr>
                    <td style="width:190px;vertical-align:top;padding-right:12px">
                        <img src="{{ \App\Support\BodyMap::svg(\App\Support\BodyMap::points($R['series']), true) }}" style="width:180px" alt="">
                    </td>
                    <td style="vertical-align:top">
                        <table class="map">
                            @foreach(\App\Support\BodyMap::GROUP_TITLES as $gk => $gt)
                                @php $pts = array_values(array_filter($mapRows, fn ($p) => $p['group'] === $gk)); @endphp
                                @if($pts)
                                    <tr class="map-gh">
                                        <td colspan="2">{{ $gt }}</td>
                                        @if($gk === 'tronco')<td colspan="2" class="c">antes → agora</td>@else<td class="c">Direito</td><td class="c">Esquerdo</td>@endif
                                    </tr>
                                    @foreach($pts as $p)
                                        <tr>
                                            <td style="width:22px"><span class="n">{{ $p['n'] }}</span></td>
                                            <td><b>{{ $p['label'] }}</b><br><span class="hint">{{ $p['hint'] }}</span></td>
                                            @if($p['pair'])
                                                <td class="c">{!! $mv($p['right']) !!}</td><td class="c">{!! $mv($p['left']) !!}</td>
                                            @else
                                                <td class="c" colspan="2">{!! $mv($p['value']) !!}</td>
                                            @endif
                                        </tr>
                                    @endforeach
                                @endif
                            @endforeach
                        </table>
                    </td>
                </tr></table>
            </div>
        </div>
    @endif

    {{-- Comparativo completo --}}
    @if($cmp)
        <div class="sec" style="page-break-inside:auto">
            <div class="sec-t">Comparativo de medidas <small>{{ $cmp['from_date'] }} → {{ $cmp['to_date'] }}</small></div>
            <div class="note" style="margin:0 0 8px"><span class="pill good">verde</span> melhorou &nbsp; <span class="pill bad">vermelho</span> piorou &nbsp; <span class="pill neutral">cinza</span> circunferências e peso: o ideal depende do objetivo do aluno.</div>
            <div class="card">
                <table class="tbl">
                    <thead><tr>
                        <th class="lft" style="width:34%">Medida</th>
                        <th>{{ $cmp['from_date'] }}</th>
                        <th>{{ $cmp['to_date'] }}</th>
                        <th>Variação</th>
                        @if($first)<th>Desde {{ $first['from_date'] }}</th>@endif
                    </tr></thead>
                    <tbody>
                        @foreach($cmp['groups'] as $g)
                            @php $fr = $first ? collect($first['groups'])->firstWhere('key', $g['key']) : null; $frRows = $fr ? collect($fr['rows'])->keyBy('field') : collect(); @endphp
                            <tr class="grp"><td colspan="{{ $first ? 5 : 4 }}">{{ $g['title'] }}</td></tr>
                            @foreach($g['rows'] as $row)
                                <tr>
                                    <td class="lft">{{ $row['label'] }} @if($row['unit'])<span class="hint">({{ $row['unit'] }})</span>@endif</td>
                                    <td class="old">{{ $row['prev_text'] }}</td>
                                    <td class="new">{{ $row['last_text'] }}</td>
                                    <td><span class="pill {{ $row['tone'] }}">{{ $row['delta_text'] }}</span></td>
                                    @if($first)
                                        @php $fx = $frRows->get($row['field']); @endphp
                                        <td><span class="pill {{ $fx['tone'] ?? 'neutral' }}">{{ $fx['delta_text'] ?? '—' }}</span></td>
                                    @endif
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endif

{{-- Histórico --}}
@if(count($R['history']) > 0)
    <div class="sec" style="page-break-inside:auto">
        <div class="sec-t">Histórico de avaliações</div>
        <div class="card">
            <table class="tbl">
                <thead><tr>
                    <th class="lft">Data</th><th>Peso (kg)</th><th>Massa musc. (kg)</th><th>% gordura</th><th>IMC</th><th>Cintura (cm)</th><th>Quadril (cm)</th><th>Dobras (mm)</th>
                </tr></thead>
                <tbody>
                    @foreach($R['history'] as $i => $h)
                        <tr>
                            <td class="lft">{{ $h['date'] ?? '—' }} @if($i === 0)<span class="pill good" style="font-size:7.5px">atual</span>@endif</td>
                            <td>{{ $h['weight'] ?? '—' }}</td><td>{{ $h['muscle_mass'] ?? '—' }}</td><td>{{ $h['body_fat'] ?? '—' }}</td>
                            <td>{{ $h['imc'] ?? '—' }}</td><td>{{ $h['waist'] ?? '—' }}</td><td>{{ $h['hips'] ?? '—' }}</td><td>{{ $h['sum_skinfolds'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
</body>
</html>
