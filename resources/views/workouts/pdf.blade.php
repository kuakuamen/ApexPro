<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Plano de treino - {{ $workout->student->name ?? 'Aluno' }}</title>
<style>
    @page { size: A4; margin: 24px 26px 34px; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #14141c; font-size: 10px; line-height: 1.4; }
    table { border-collapse: collapse; width: 100%; }

    .hero { background: #0b0b14; border-radius: 14px; padding: 18px 20px 16px; color: #fff; }
    .hero td { vertical-align: top; }
    .brand { font-size: 13px; font-weight: bold; color: #22d3ee; letter-spacing: .3px; }
    .brand span { color: #c084fc; }
    .eyebrow { margin-top: 10px; font-size: 8.5px; font-weight: bold; letter-spacing: 1.2px; text-transform: uppercase; color: #a78bfa; }
    .hero h1 { margin: 3px 0 3px; font-size: 20px; line-height: 1.2; color: #fff; }
    .notes { margin: 12px 0 4px; padding: 10px 12px; border: 1px solid #e4e4ec; border-left: 4px solid #6366f1; border-radius: 8px; background: #f8f8fc; font-size: 10.5px; line-height: 1.5; color: #33334a; }
    .notes-t { font-size: 9px; font-weight: bold; letter-spacing: .06em; text-transform: uppercase; color: #6366f1; margin-bottom: 3px; }
    .hero .goal { color: #a5f3fc; font-size: 10.5px; }
    .hero .meta { text-align: right; font-size: 9.5px; color: #a5a7c4; line-height: 1.7; }
    .hero .meta b { color: #fff; }
    .bar { height: 4px; margin-top: 14px; }
    .bar td { height: 4px; padding: 0; }

    .kpis { margin-top: 12px; }
    .kpis td { width: 25%; padding: 0 4px; vertical-align: top; }
    .kpis td:first-child { padding-left: 0; } .kpis td:last-child { padding-right: 0; }
    .kpi { border: 1px solid #ececf3; border-radius: 10px; padding: 8px 11px; }
    .kpi .l { font-size: 8px; text-transform: uppercase; letter-spacing: .5px; color: #6b6b80; }
    .kpi .v { font-size: 16px; font-weight: bold; color: #14141c; margin-top: 2px; }

    .day { margin-top: 16px; }
    .day-head { border-radius: 10px; background: #f6f5ff; border: 1px solid #e4dcfd; padding: 8px 12px; page-break-after: avoid; }
    .day-head td { vertical-align: middle; }
    .day-num { width: 26px; height: 26px; border-radius: 8px; color: #fff; font-weight: bold; font-size: 12px; text-align: center; line-height: 1; padding-top: 6px; }
    .keep { page-break-inside: avoid; }
    .day-name { font-size: 13px; font-weight: bold; color: #14141c; padding-left: 9px; }
    .day-sub { font-size: 9px; color: #6b6b80; text-align: right; white-space: nowrap; }

    .ex { margin-top: 7px; border: 1px solid #ececf3; border-radius: 10px; page-break-inside: avoid; }
    .ex.grp { border-left: 3px solid #a78bfa; }
    .ex td.c { vertical-align: top; padding: 9px 10px; }
    .thumb { width: 82px; padding-right: 0 !important; }
    .thumb img { width: 72px; height: 72px; border-radius: 8px; border: 1px solid #ececf3; }
    .thumb .ph { width: 72px; height: 72px; border-radius: 8px; background: #f3f3f8; color: #b4b4c6; text-align: center; font-size: 22px; font-weight: bold; line-height: 72px; }
    .ex-name { font-size: 12px; font-weight: bold; color: #14141c; }
    .ex-name .n { color: #8b5cf6; }
    .tag { display: inline-block; margin: 4px 4px 0 0; padding: 2px 7px; border-radius: 20px; font-size: 8px; font-weight: bold; text-transform: uppercase; letter-spacing: .3px; }
    .tag.grp { background: #ede9fe; color: #6d28d9; }
    .tag.tec { background: #fff1e6; color: #c2410c; }
    .tag.sec { background: #e0f7fb; color: #0e7490; }
    .sets { margin-top: 6px; width: auto; }
    .sets td { padding: 3px 7px; border: 1px solid #ececf3; text-align: center; font-size: 9px; }
    .sets tr.h td { background: #f6f7fb; color: #6b6b80; font-size: 7.5px; text-transform: uppercase; letter-spacing: .3px; font-weight: bold; }
    .sets td.lbl { text-align: left; color: #6b6b80; font-weight: bold; background: #fafafd; }
    .obs { margin-top: 6px; padding: 6px 9px; border-radius: 8px; background: #fffbeb; border: 1px solid #fde68a; color: #3f3a26; font-size: 9.5px; }
    .obs b { color: #92400e; }
    .stats { width: 150px; }
    .stats td { width: 50%; padding: 2px; }
    .st { border-radius: 8px; background: #f6f7fb; padding: 5px 6px; text-align: center; }
    .st .l { font-size: 7.5px; text-transform: uppercase; letter-spacing: .4px; color: #6b6b80; }
    .st .v { font-size: 12px; font-weight: bold; color: #14141c; margin-top: 1px; }
    .st .v.sm { font-size: 9.5px; }

    .empty { padding: 12px; color: #8a8aa0; }
    .legend { margin-top: 16px; border: 1px solid #ececf3; border-radius: 10px; padding: 9px 12px; font-size: 9px; color: #55556a; page-break-inside: avoid; }
    .legend b { color: #14141c; }
    .footer { margin-top: 12px; text-align: center; font-size: 8.5px; color: #8a8aa0; }
</style>
</head>
<body>
@php
    $thumbs = $thumbs ?? [];
    $days = $workout->days->sortBy('order')->values();
    $totalExercises = $days->sum(fn ($d) => $d->exercises->count());
    $totalSets = $days->sum(fn ($d) => $d->exercises->sum(fn ($e) => (int) $e->sets));
    $studentName = $workout->student->name ?? 'Aluno';
    $professionalName = $workout->personal->name ?? '—';
    $palette = ['#8b5cf6', '#06b6d4', '#6366f1', '#10b981', '#f59e0b', '#f43f5e', '#3b82f6', '#84cc16'];

    // Técnicas que o personal escreve na observação viram etiqueta (o texto completo aparece logo abaixo)
    $techniques = [
        'Drop set' => '/drop[\s-]?set/iu',
        'Rest-pause' => '/rest[\s-]?pause/iu',
        'Pirâmide' => '/pir[aâ]mide/iu',
        'Cluster' => '/cluster/iu',
        'Super-set' => '/super[\s-]?s[eé]rie|super[\s-]?set/iu',
        'Isometria' => '/isometri|isom[eé]tric/iu',
        'Excêntrica lenta' => '/exc[eê]ntrica lenta|negativa lenta|descida lenta/iu',
        'Progressão de carga' => '/progress[aã]o de carga|aumentar (a )?carga|subir (a )?carga/iu',
        'Até a falha' => '/at[eé] a falha|falha conc[eê]ntrica/iu',
        'Parciais' => '/repeti[cç](ão|ões) parcia|parciais/iu',
        'FST-7' => '/fst[\s-]?7/iu',
        'Método 21' => '/m[eé]todo 21|\b21s\b/iu',
    ];
    $tecOf = function (?string $obs) use ($techniques) {
        $found = [];
        foreach ($techniques as $label => $re) {
            if ($obs && preg_match($re, $obs)) $found[] = $label;
        }
        return $found;
    };
    // "12/10/8" -> ['12','10','8']  ("8-10" continua uma faixa só)
    $parts = fn ($v) => array_values(array_filter(array_map('trim', preg_split('#[/;|]#', (string) $v)), fn ($x) => $x !== ''));
    $kg = fn ($v) => preg_match('/^\d+([.,]\d+)?$/', (string) $v) ? $v . ' kg' : $v;
    $secs = fn ($v) => preg_match('/^\d+$/', (string) $v) ? $v . 's' : $v;
@endphp

<div class="hero">
    <table>
        <tr>
            <td style="width:62%;">
                @include('pdf._brand', ['owner' => $workout->personal])
                <div class="eyebrow">Plano de treino</div>
                <h1>{{ $workout->name }}</h1>
                @if($workout->goal)<div class="goal">Objetivo: {{ $workout->goal }}</div>@endif
            </td>
            <td class="meta">
                Aluno: <b>{{ $studentName }}</b><br>
                Personal: <b>{{ $professionalName }}</b><br>
                @if($workout->start_date || $workout->end_date)
                    Período: <b>{{ $workout->start_date?->format('d/m/Y') ?? '—' }}</b> a <b>{{ $workout->end_date?->format('d/m/Y') ?? 'sem data' }}</b><br>
                @endif
                Gerado em: <b>{{ optional($generatedAt)->format('d/m/Y H:i') }}</b>
            </td>
        </tr>
    </table>
    <table class="bar"><tr><td style="background:#22d3ee;"></td><td style="background:#6366f1;"></td><td style="background:#a855f7;"></td></tr></table>
</div>

@if(filled($workout->notes))
    <div class="notes"><div class="notes-t">Observações gerais</div>{!! nl2br(e($workout->notes)) !!}</div>
@endif

<table class="kpis">
    <tr>
        <td><div class="kpi"><div class="l">Dias de treino</div><div class="v">{{ $days->count() }}</div></div></td>
        <td><div class="kpi"><div class="l">Exercícios</div><div class="v">{{ $totalExercises }}</div></div></td>
        <td><div class="kpi"><div class="l">Séries no total</div><div class="v">{{ $totalSets }}</div></div></td>
        <td><div class="kpi"><div class="l">Situação</div><div class="v" style="color:{{ $workout->is_active ? '#059669' : '#6b6b80' }};">{{ $workout->is_active ? 'Ativo' : 'Inativo' }}</div></div></td>
    </tr>
</table>

@forelse($days as $day)
    @php
        $exercises = $day->exercises->sortBy('order')->values();
        $dc = $palette[$loop->index % count($palette)];
        $groupSizes = $exercises->pluck('group_key')->filter()->countBy();
        $daySets = $exercises->sum(fn ($e) => (int) $e->sets);
    @endphp
    <div class="day">
        <div class="keep">
        <div class="day-head">
            <table>
                <tr>
                    <td style="width:26px;"><div class="day-num" style="background:{{ $dc }};">{{ $loop->iteration }}</div></td>
                    <td class="day-name">{{ $day->name }}</td>
                    <td class="day-sub">{{ $exercises->count() }} {{ $exercises->count() === 1 ? 'exercício' : 'exercícios' }} · {{ $daySets }} séries</td>
                </tr>
            </table>
        </div>
        @if($exercises->isEmpty())</div>@endif

        @forelse($exercises as $ex)
            @php
                $conj = $ex->group_key ? ([2 => 'Bi-set', 3 => 'Tri-set'][$groupSizes[$ex->group_key] ?? 0] ?? 'Circuito') : null;
                $reps = $parts($ex->reps);
                $loads = $parts($ex->load);
                $isSec = $ex->isSeconds();
                // Sem carga de verdade ("0/0/0"): não mostra carga
                if (count($loads) && collect($loads)->every(fn ($l) => preg_match('/^0+([.,]0+)?$/', $l))) { $loads = []; }
                // Repetições ou cargas diferentes em cada série: mostra série a série
                $perSet = count(array_unique($reps)) > 1 || count(array_unique($loads)) > 1;
                // Tudo igual ("60/60/60"): vira um valor só
                if (! $perSet) { $reps = array_slice($reps, 0, 1); $loads = array_slice($loads, 0, 1); }
                $repsTxt = $reps[0] ?? null;
                $loadTxt = $loads[0] ?? null;
                $n = $perSet ? max(count($reps), count($loads), (int) $ex->sets) : 0;
                $tecs = $tecOf($ex->observation);
            @endphp
            <table class="ex {{ $conj ? 'grp' : '' }}">
                <tr>
                    <td class="c thumb">
                        @if(isset($thumbs[$ex->id]))
                            <img src="{{ $thumbs[$ex->id] }}" alt="">
                        @else
                            <div class="ph">{{ $loop->iteration }}</div>
                        @endif
                    </td>
                    <td class="c">
                        <div class="ex-name"><span class="n">{{ $loop->iteration }}.</span> {{ $ex->name }}</div>
                        @if($conj || $isSec || $tecs)
                            <div>
                                @if($conj)<span class="tag grp">{{ $conj }} · fazer em sequência</span>@endif
                                @if($isSec)<span class="tag sec">Por tempo</span>@endif
                                @foreach($tecs as $tec)<span class="tag tec">{{ $tec }}</span>@endforeach
                            </div>
                        @endif
                        @if($perSet)
                            <table class="sets">
                                <tr class="h"><td class="lbl"></td>@for($i = 0; $i < $n; $i++)<td>{{ $i + 1 }}ª série</td>@endfor</tr>
                                <tr><td class="lbl">{{ $isSec ? 'Tempo' : 'Reps' }}</td>@for($i = 0; $i < $n; $i++)@php $r = $reps[$i] ?? (count($reps) ? $reps[count($reps) - 1] : '—'); @endphp<td>{{ $isSec ? $secs($r) : $r }}</td>@endfor</tr>
                                @if(count($loads))
                                    <tr><td class="lbl">Carga</td>@for($i = 0; $i < $n; $i++)<td>{{ $kg($loads[$i] ?? $loads[count($loads) - 1]) }}</td>@endfor</tr>
                                @endif
                            </table>
                        @endif
                        @if($ex->observation)
                            <div class="obs"><b>Obs. do personal:</b> {{ $ex->observation }}</div>
                        @endif
                    </td>
                    <td class="c stats">
                        <table>
                            <tr>
                                <td><div class="st"><div class="l">Séries</div><div class="v">{{ $ex->sets ?: '—' }}</div></div></td>
                                <td><div class="st"><div class="l">{{ $isSec ? 'Tempo' : 'Reps' }}</div><div class="v {{ strlen((string) $repsTxt) > 5 || count($reps) > 1 ? 'sm' : '' }}">{{ count($reps) > 1 ? 'por série' : ($repsTxt ? ($isSec ? $secs($repsTxt) : $repsTxt) : '—') }}</div></div></td>
                            </tr>
                            <tr>
                                <td><div class="st"><div class="l">Carga</div><div class="v sm">{{ count($loads) > 1 ? 'por série' : ($loadTxt ? $kg($loadTxt) : '—') }}</div></div></td>
                                <td><div class="st"><div class="l">Descanso</div><div class="v sm">{{ $ex->rest_time ? $secs($ex->rest_time) : '—' }}</div></div></td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
            @if($loop->first)</div>@endif
        @empty
            <p class="empty">Sem exercícios neste dia.</p>
        @endforelse
    </div>
@empty
    <p class="empty">Nenhum dia de treino cadastrado.</p>
@endforelse

<div class="legend">
    <b>Como ler:</b> faça os exercícios na ordem. <b>Bi-set / Tri-set</b> (faixa roxa ao lado): faça um exercício atrás do outro e descanse só no fim do grupo.
    Quando aparece a tabela por série, siga as repetições e a carga de cada série. Para ver o vídeo da execução, abra o treino no app ApexPro.
</div>

<div class="footer">ApexPro · Plano de treino de {{ $studentName }} · gerado em {{ optional($generatedAt)->format('d/m/Y H:i') }}</div>
</body>
</html>
