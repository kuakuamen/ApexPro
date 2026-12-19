<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
@php
    $s = $r['student'];
    $m = $r['measurement'];
    $c = $r['composition'];
    $now = $c['now'];
    $hasPrev = (bool) $r['previous'];
    $first = \Illuminate\Support\Str::of($s->name)->explode(' ')->first();
    $fmt = fn ($v, $d = 1) => $v === null ? '—' : number_format((float) $v, $d, ',', '.');
    // diferença para a avaliação anterior: good = 'down' (diminuir é bom), 'up' (aumentar é bom) ou null (neutro)
    $diff = function ($d, $good = null, $dec = 1, $unit = '') {
        if ($d === null) return '';
        if (abs($d) < 0.05) return '<span class="df neutral">= igual</span>';
        $tone = ! $good ? 'neutral' : ((($good === 'down') === ($d < 0)) ? 'good' : 'bad');
        return '<span class="df ' . $tone . '">' . ($d > 0 ? '+' : '−') . number_format(abs($d), $dec, ',', '.') . ($unit ? ' ' . $unit : '') . '</span>';
    };
    $toneCls = ['good' => 'good', 'ok' => 'ok', 'warn' => 'warn', 'bad' => 'bad'];
    $sev = ['leve' => ['Leve', 'warn'], 'moderada' => ['Moderado', 'bad'], 'acentuada' => ['Acentuado', 'bad'], 'ausente' => ['Sem alteração', 'good']];
    $posture = $r['posture'];
    $dateTxt = $m->date?->format('d/m/Y') ?? '—';
@endphp
<title>Resultado da avaliação - {{ $s->name }}</title>
<style>
    @page { size: A4; margin: 26px 28px 40px; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #14141c; font-size: 10px; line-height: 1.45; }
    table { border-collapse: collapse; width: 100%; }
    .muted { color: #6b6b80; }

    .hero { background: #0b0b14; border-radius: 14px; padding: 18px 20px; color: #fff; }
    .hero td { vertical-align: top; }
    .brand { font-size: 13px; font-weight: bold; color: #22d3ee; letter-spacing: .3px; }
    .brand span { color: #c084fc; }
    .hero .eyebrow { margin-top: 8px; font-size: 9px; text-transform: uppercase; letter-spacing: 1px; color: #a5a7c4; }
    .hero h1 { margin: 2px 0 2px; font-size: 22px; color: #fff; }
    .hero .sub { color: #a5a7c4; font-size: 10.5px; }
    .hero .meta { text-align: right; font-size: 9.5px; color: #a5a7c4; line-height: 1.7; }
    .hero .meta b { color: #fff; }
    .bar { height: 4px; margin-top: 14px; }
    .bar i { display: block; float: left; height: 4px; width: 33.33%; }

    .intro { margin-top: 12px; padding: 10px 12px; border-radius: 10px; background: #f5f3ff; border: 1px solid #e4dcfd; color: #3b3b52; font-size: 10px; }

    .sec { margin-top: 18px; }
    .sec-t { font-size: 13.5px; font-weight: bold; margin: 0 0 3px; color: #14141c; }
    .sec-s { font-size: 9.5px; color: #6b6b80; margin: 0 0 9px; }
    .keep { page-break-inside: avoid; }

    .kpis td { width: 25%; padding: 0 4px; vertical-align: top; }
    .kpis td.f { padding-left: 0; } .kpis td.l { padding-right: 0; }
    .kpi { border: 1px solid #ececf3; border-radius: 12px; padding: 10px 11px; background: #fff; height: 118px; }
    .kpi .lb { font-size: 8.5px; text-transform: uppercase; letter-spacing: .5px; color: #6b6b80; }
    .kpi .v { font-size: 20px; font-weight: bold; margin: 3px 0 4px; color: #14141c; }
    .kpi .v small { font-size: 10px; font-weight: normal; color: #6b6b80; }
    .kpi .ex { font-size: 8.3px; color: #6b6b80; margin-top: 5px; line-height: 1.35; }

    .pill { display: inline-block; padding: 2px 8px; border-radius: 20px; font-weight: bold; font-size: 8.5px; }
    .good { background: #dcfce7; color: #047857; }
    .ok { background: #e0f2fe; color: #0369a1; }
    .warn { background: #fef3c7; color: #b45309; }
    .bad { background: #ffe4e6; color: #be123c; }
    .neutral { background: #eef0f6; color: #4b4b63; }
    .df { display: inline-block; padding: 1px 6px; border-radius: 20px; font-weight: bold; font-size: 8.3px; }

    .split td { vertical-align: top; }
    .massbar { height: 16px; border-radius: 8px; overflow: hidden; background: #eef0f6; margin: 6px 0 6px; }
    .massbar i { display: block; float: left; height: 16px; }
    .leg { font-size: 9px; color: #4b4b63; }
    .dot { display: inline-block; width: 8px; height: 8px; border-radius: 4px; margin-right: 4px; }

    .scale td { padding: 0 1px; }
    .scale .seg { height: 7px; border-radius: 3px; }
    .scale .nm { font-size: 7.5px; color: #8b8ba0; text-align: center; padding-top: 3px; }
    .scale .on .nm { color: #14141c; font-weight: bold; }

    .card { border: 1px solid #ececf3; border-radius: 12px; overflow: hidden; }
    .tbl th { background: #f6f7fb; color: #6b6b80; font-size: 8.3px; text-transform: uppercase; letter-spacing: .4px; padding: 6px 9px; text-align: right; font-weight: bold; }
    .tbl th.lft, .tbl td.lft { text-align: left; }
    .tbl td { padding: 5px 9px; border-top: 1px solid #f0f1f6; text-align: right; font-size: 9.5px; }
    .tbl td.lft { color: #2a2a38; }
    .tbl td.val { font-weight: bold; }
    .tbl td.old { color: #8b8ba0; }
    .grid2 td.gc { width: 50%; vertical-align: top; padding: 0 5px 10px; }
    .grid2 td.gc.a { padding-left: 0; } .grid2 td.gc.b { padding-right: 0; }
    .gt { font-size: 9px; font-weight: bold; color: #6366f1; text-transform: uppercase; letter-spacing: .5px; padding: 7px 9px; background: #fbfbfe; }

    .photos td { vertical-align: top; padding: 0 4px; text-align: center; }
    .photo { border: 1px solid #ececf3; border-radius: 10px; padding: 4px; background: #fff; }
    .photo img { width: 100%; border-radius: 7px; }
    .photo p { margin: 4px 0 1px; font-size: 8.5px; color: #6b6b80; font-weight: bold; }

    .pc { border: 1px solid #ececf3; border-radius: 12px; padding: 10px 12px; margin-bottom: 8px; background: #fff; }
    .pc.lv2, .pc.lv3 { border-left: 4px solid #f43f5e; }
    .pc.lv1 { border-left: 4px solid #f59e0b; }
    .pc h4 { margin: 0; font-size: 11.5px; }
    .pc h4 small { font-weight: normal; color: #6b6b80; font-size: 9.5px; margin-left: 4px; }
    .pc .what { margin-top: 4px; color: #4b4b63; font-size: 9.3px; }
    .pc .lbl { font-weight: bold; color: #2a2a38; }
    .pbox { padding: 10px 12px; border-radius: 12px; background: #eef2ff; border: 1px solid #c7d2fe; color: #1e1b4b; font-size: 10px; margin-bottom: 8px; }
    .pbox-t { font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: .5px; color: #4f46e5; margin-bottom: 4px; }
    .okline { padding: 8px 12px; border-radius: 10px; background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; font-size: 9.5px; }
    .focus td { width: 50%; vertical-align: top; padding: 0 5px; }
    .focus td.a { padding-left: 0; } .focus td.b { padding-right: 0; }
    .fbox { border-radius: 12px; padding: 10px 12px; }
    .fbox h5 { margin: 0 0 5px; font-size: 10.5px; }
    .fbox ul { margin: 0; padding-left: 14px; }
    .fbox li { margin-bottom: 2px; font-size: 9.5px; }

    .notes { border-radius: 12px; padding: 10px 12px; background: #fffbeb; border: 1px solid #fde68a; color: #4b3b0a; font-size: 10px; }
    .next { border-radius: 12px; padding: 12px 14px; background: #0b0b14; color: #e7e7f3; font-size: 10px; }
    .next b { color: #fff; }
    .tiny { font-size: 8px; color: #8b8ba0; margin-top: 8px; }
    .footer { position: fixed; bottom: -26px; left: 0; right: 0; text-align: center; font-size: 8px; color: #8b8ba0; }
</style>
</head>
<body>
<div class="footer">ApexPro · Resultado da avaliação de {{ $s->name }} · {{ $dateTxt }}</div>

{{-- Topo --}}
<div class="hero">
    <table><tr>
        <td>
            @include('pdf._brand', ['owner' => $professional])
            <div class="eyebrow">Resultado da avaliação física</div>
            <h1>{{ $s->name }}</h1>
            <div class="sub">
                @if($r['age']) {{ $r['age'] }} anos · @endif
                @if($now['height']) {{ $fmt($now['height'], 2) }} m · @endif
                Avaliação de {{ $dateTxt }}
                @if($r['number'] && $r['total'] > 1) · {{ $r['number'] }}ª avaliação @endif
            </div>
        </td>
        <td class="meta" style="width:38%">
            Personal: <b>{{ $professional->name }}</b><br>
            @if($hasPrev) Comparado com: <b>{{ $r['previous']->date?->format('d/m/Y') }}</b><br>@endif
            Gerado em {{ $generatedAt->format('d/m/Y \à\s H:i') }}
        </td>
    </tr></table>
    <div class="bar"><i style="background:#22d3ee"></i><i style="background:#6366f1"></i><i style="background:#a855f7"></i></div>
</div>

<div class="intro">
    Olá, {{ $first }}! Aqui está o resultado da sua avaliação, explicado de um jeito simples.
    @if($hasPrev) Ao lado de cada número aparece o quanto mudou desde a avaliação anterior
        (<span class="df good">verde</span> = mudou para melhor, <span class="df bad">vermelho</span> = merece atenção).
    @else Esta é a sua avaliação de partida: nas próximas, vamos comparar com estes números para ver a sua evolução.
    @endif
</div>

{{-- Composição corporal --}}
<div class="sec keep">
    <p class="sec-t">Composição corporal</p>
    <p class="sec-s">Do que o seu corpo é feito: quanto é gordura e quanto é massa magra (músculos, ossos, órgãos e água).</p>
    <table class="kpis"><tr>
        <td class="f"><div class="kpi">
            <div class="lb">Peso</div>
            <div class="v">{{ $fmt($now['weight']) }} <small>kg</small></div>
            {!! $diff($c['delta']['weight'], null, 1, 'kg') !!}
            <div class="ex">Sozinho não diz tudo: veja junto com a gordura e a massa magra.</div>
        </div></td>
        <td><div class="kpi">
            <div class="lb">Gordura corporal</div>
            <div class="v">{{ $fmt($now['body_fat']) }} <small>%</small></div>
            @if($c['fat_class'])<span class="pill {{ $c['fat_class'][1] }}">{{ $c['fat_class'][0] }}</span>@endif
            {!! $diff($c['delta']['body_fat'], 'down', 1, 'pts') !!}
            <div class="ex">Parte do seu peso que é gordura.</div>
        </div></td>
        <td><div class="kpi">
            <div class="lb">Massa magra</div>
            <div class="v">{{ $fmt($now['lean_mass']) }} <small>kg</small></div>
            {!! $diff($c['delta']['lean_mass'], 'up', 1, 'kg') !!}
            <div class="ex">Músculos, ossos, órgãos e água. Ajuda o metabolismo.</div>
        </div></td>
        <td class="l"><div class="kpi">
            <div class="lb">IMC</div>
            <div class="v">{{ $fmt($now['imc']) }}</div>
            @if($c['imc_class'])<span class="pill {{ $c['imc_class'][1] }}">{{ $c['imc_class'][0] }}</span>@endif
            <div class="ex">Peso em relação à altura. Não separa músculo de gordura.</div>
        </div></td>
    </tr></table>

    @if($now['fat_mass'] !== null && $now['lean_mass'] !== null && $now['weight'])
        @php $pf = max(2, min(98, round($now['fat_mass'] / $now['weight'] * 100))); @endphp
        <table class="split" style="margin-top:10px"><tr>
            <td style="width:58%; padding-right:12px">
                <div class="card" style="padding:10px 12px">
                    <b style="font-size:10.5px">Como o seu peso se divide</b>
                    <div class="massbar"><i style="width:{{ 100 - $pf }}%; background:#10b981"></i><i style="width:{{ $pf }}%; background:#f59e0b"></i></div>
                    <span class="leg"><span class="dot" style="background:#10b981"></span>Massa magra <b>{{ $fmt($now['lean_mass']) }} kg</b></span>
                    &nbsp;&nbsp;
                    <span class="leg"><span class="dot" style="background:#f59e0b"></span>Gordura <b>{{ $fmt($now['fat_mass']) }} kg</b> {!! $diff($c['delta']['fat_mass'], 'down', 1, 'kg') !!}</span>
                    @if($now['muscle_mass'] !== null && abs($now['muscle_mass'] - $now['lean_mass']) > 0.2)
                        <div class="leg" style="margin-top:4px">Massa muscular: <b>{{ $fmt($now['muscle_mass']) }} kg</b> {!! $diff($c['delta']['muscle_mass'], 'up', 1, 'kg') !!}</div>
                    @endif
                </div>
            </td>
            <td>
                @if($c['fat_class'])
                    @php
                        $names = ['Atlético', 'Bom (em forma)', 'Média', 'Acima do recomendado'];
                        $colors = ['#10b981', '#34d399', '#38bdf8', '#f43f5e'];
                    @endphp
                    <div class="card" style="padding:10px 12px">
                        <b style="font-size:10.5px">Onde você está (% de gordura)</b>
                        <table class="scale" style="margin-top:7px"><tr>
                            @foreach($names as $i => $nm)
                                <td class="{{ $c['fat_class'][0] === $nm ? 'on' : '' }}">
                                    <div class="seg" style="background:{{ $colors[$i] }}; {{ $c['fat_class'][0] === $nm ? '' : 'opacity:.3' }}"></div>
                                    <div class="nm">{{ $c['fat_class'][0] === $nm ? '▲ ' : '' }}{{ $nm }}</div>
                                </td>
                            @endforeach
                        </tr></table>
                        <div class="tiny" style="margin-top:5px">Faixas gerais de referência para {{ $r['female'] ? 'mulheres' : 'homens' }}.@if($c['protocol_label']) Cálculo: {{ $c['protocol_label'] }}.@endif</div>
                    </div>
                @endif
            </td>
        </tr></table>
    @endif

    @if($now['rcq'] !== null)
        <div class="card" style="padding:8px 12px; margin-top:8px">
            <b>Relação cintura/quadril:</b> {{ $fmt($now['rcq'], 2) }}
            <span class="pill {{ $c['rcq_class'][1] }}">{{ $c['rcq_class'][0] }}</span>
            <span class="muted"> · Mostra se a gordura se concentra mais na barriga. Quanto menor, melhor para a saúde do coração.</span>
        </div>
    @endif
</div>

{{-- Fotos --}}
@if($r['photos'])
    <div class="sec keep">
        <p class="sec-t">Suas fotos</p>
        <p class="sec-s">Registro de hoje. Nas próximas avaliações, comparamos lado a lado para enxergar a mudança.</p>
        @php $n = count($r['photos']); $w = 25; @endphp
        <table class="photos"><tr>
            @foreach($r['photos'] as $i => $p)
                <td style="width:{{ $w }}%; {{ $i === 0 ? 'padding-left:0' : '' }}">
                    <div class="photo"><img src="{{ $p['src'] }}" alt=""><p>{{ $p['label'] }}</p></div>
                </td>
            @endforeach
            @for($k = $n; $k < 4; $k++)<td style="width:25%"></td>@endfor
        </tr></table>
    </div>
@endif

{{-- Postura --}}
@php $pn = trim((string) $m->posture_notes); @endphp
@if($posture || $pn !== '')
    <div class="sec">
        <div class="keep">
            <p class="sec-t">Análise da sua postura</p>
            <p class="sec-s">
                @if($pn !== '' && $posture) Feita pelo seu personal e com a ajuda da inteligência artificial a partir das suas fotos ({{ $posture['date']->format('d/m/Y') }}).
                @elseif($posture) Feita a partir das suas fotos em {{ $posture['date']->format('d/m/Y') }}.
                @else Feita pelo seu personal na avaliação de {{ $dateTxt }}.
                @endif
                São pontos de atenção para o treino, não um diagnóstico médico.
            </p>
            @if($pn !== '')
                <div class="pbox">
                    <div class="pbox-t">O que o seu personal observou</div>
                    {!! nl2br(e($pn)) !!}
                </div>
            @endif
            @if($posture && ! $posture['found'])
                <div class="okline">A análise das fotos não encontrou desvio importante. Ótimo sinal!</div>
            @endif
        </div>
        @if($posture && $posture['found'] && $pn !== '')
            <p class="sec-t" style="font-size:11.5px; margin-top:12px">O que a análise das fotos encontrou</p>
        @endif
        @foreach($posture['found'] ?? [] as $pc)
            @php $sv = $sev[$pc['severity']] ?? ['Leve', 'warn']; @endphp
            <div class="pc keep lv{{ $pc['level'] }}">
                <h4>{{ $pc['title'] }} <small>{{ $pc['variant_label'] }}</small>
                    <span class="pill {{ $sv[1] }}" style="float:right">{{ $sv[0] }}</span></h4>
                <div class="what">{{ $pc['explain'] }}</div>
                @if($pc['evidence'])<div class="what"><span class="lbl">O que vimos nas fotos:</span> {{ $pc['evidence'] }}</div>@endif
                @if($pc['impact'])<div class="what"><span class="lbl">Por que cuidar:</span> {{ $pc['impact'] }}</div>@endif
            </div>
        @endforeach
        @if($posture && $posture['found'] && $posture['ok'])
            <div class="okline keep">
                <b>Dentro do esperado:</b> {{ collect($posture['ok'])->pluck('title')->implode(', ') }}.
            </div>
        @endif

        @if($posture && ($posture['strengthen'] || $posture['stretch']))
            <div class="keep" style="margin-top:10px">
                <p class="sec-t" style="font-size:12px">O que vamos trabalhar no seu treino</p>
                <table class="focus" style="margin-top:6px"><tr>
                    @if($posture['strengthen'])
                        <td class="a"><div class="fbox" style="background:#ecfeff; border:1px solid #a5f3fc">
                            <h5 style="color:#0e7490">Fortalecer</h5>
                            <ul>@foreach($posture['strengthen'] as $it)<li>{{ $it }}</li>@endforeach</ul>
                        </div></td>
                    @endif
                    @if($posture['stretch'])
                        <td class="{{ $posture['strengthen'] ? 'b' : 'a' }}"><div class="fbox" style="background:#f5f3ff; border:1px solid #ddd6fe">
                            <h5 style="color:#6d28d9">Alongar e soltar</h5>
                            <ul>@foreach($posture['stretch'] as $it)<li>{{ $it }}</li>@endforeach</ul>
                        </div></td>
                    @endif
                </tr></table>
            </div>
        @endif
    </div>
@endif

{{-- Medidas --}}
@if($r['groups'])
    <div class="sec">
        <div class="keep">
            <p class="sec-t">Suas medidas</p>
            <p class="sec-s">Circunferências em centímetros e dobras cutâneas em milímetros.@if($hasPrev) A coluna "Antes" é a avaliação de {{ $r['previous']->date?->format('d/m/Y') }}.@endif</p>
        </div>
        @php $chunks = array_chunk($r['groups'], 2); @endphp
        @foreach($chunks as $row)
            <table class="grid2 keep"><tr>
                @foreach($row as $gi => $g)
                    <td class="gc {{ $gi === 0 ? 'a' : 'b' }}">
                        <div class="card">
                            <div class="gt">{{ $g['title'] }}</div>
                            <table class="tbl">
                                <tr><th class="lft">Medida</th>@if($hasPrev)<th>Antes</th>@endif<th>Hoje</th>@if($hasPrev)<th>Mudou</th>@endif</tr>
                                @foreach($g['rows'] as $row2)
                                    <tr>
                                        <td class="lft">{{ $row2['label'] }}</td>
                                        @if($hasPrev)<td class="old">{{ $fmt($row2['prev']) }}</td>@endif
                                        <td class="val">{{ $fmt($row2['value']) }} <span class="muted" style="font-weight:normal">{{ $row2['unit'] }}</span></td>
                                        @if($hasPrev)<td>{!! $diff($row2['delta'], $g['key'] === 'dobras' ? 'down' : null) !!}</td>@endif
                                    </tr>
                                @endforeach
                            </table>
                        </div>
                    </td>
                @endforeach
                @if(count($row) === 1)<td class="gc b"></td>@endif
            </tr></table>
        @endforeach
    </div>
@endif

{{-- Observações do personal --}}
@if(trim((string) $m->notes) !== '')
    <div class="sec keep">
        <p class="sec-t">Recado do seu personal</p>
        <div class="notes">{!! nl2br(e($m->notes)) !!}</div>
    </div>
@endif

<div class="sec keep">
    <div class="next">
        <b>Próximos passos:</b> siga o treino montado para você e fale com seu treinador sobre quando será a próxima avaliação.
        Assim a gente compara estes números e mostra exatamente o quanto você evoluiu.
    </div>
    <div class="tiny">Este relatório é uma avaliação física para orientar o treino. Ele não substitui avaliação médica.</div>
</div>
</body>
</html>
