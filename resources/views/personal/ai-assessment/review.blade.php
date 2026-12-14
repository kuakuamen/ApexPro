@extends('layouts.app')
@section('title', 'Resultado da análise')
@section('theme', 'light')

@php
    use App\Support\PostureFigure;
    use App\Support\PostureReport;

    $analysis = is_array($analysisResult ?? null) ? $analysisResult : [];
    $withRegions = \App\Support\PostureReport::hasRegions($analysis);
    $cards = $withRegions ? \App\Support\PostureReport::cards($analysis) : [];
    $found = array_values(array_filter($cards, fn ($c) => $c['present']));
    $fine = array_values(array_filter($cards, fn ($c) => ! $c['present']));
    $highPriority = count(array_filter($found, fn ($c) => $c['priority'] === 'alta'));
    $strengthen = \App\Support\PostureReport::list($analysis['suggested_focus']['strengthen'] ?? []);
    $stretch = \App\Support\PostureReport::list($analysis['suggested_focus']['stretch'] ?? []);
    $risks = [];
    foreach (['high' => 'Alto', 'medium' => 'Médio', 'low' => 'Baixo'] as $lvl => $lbl) {
        foreach (\App\Support\PostureReport::list($analysis['risk_factors'][$lvl] ?? []) as $r) {
            $risks[] = [$lvl, $lbl, $r];
        }
    }
    $general = $analysis['posture_analysis']['general_assessment'] ?? null;
    $recommendations = \App\Support\PostureReport::list($analysis['posture_analysis']['recommendations'] ?? []);
    $rec = $analysis['workout_recommendation'] ?? [];

    // Treino da IA no formato do editor novo (sessões, séries, reps/segundos, intervalo, observações)
    $aiSessions = collect($rec['days'] ?? [])->values()->map(function ($day, $i) {
        return [
            'name' => (string) ($day['name'] ?? ('Treino ' . chr(65 + $i))),
            'exercises' => collect($day['exercises'] ?? [])->map(function ($ex) {
                $reps = trim((string) ($ex['reps'] ?? ''));
                $isSeconds = (bool) preg_match('/\d\s*(s|seg|segundos?)\b/iu', $reps);
                return [
                    'name' => (string) ($ex['name'] ?? ''),
                    'video_url' => (string) ($ex['video_url'] ?? $ex['media_url'] ?? ''),
                    'sets' => (string) ($ex['sets'] ?? ''),
                    'exercise_type' => $isSeconds ? 'seconds' : 'reps',
                    'reps' => $isSeconds ? trim(preg_replace('/\s*(segundos?|seg|s)\b/iu', '', $reps)) : $reps,
                    'rest_time' => preg_replace('/\D/', '', (string) ($ex['rest'] ?? $ex['rest_time'] ?? '')),
                    'observation' => (string) ($ex['notes'] ?? $ex['observation'] ?? ''),
                    'group_key' => (string) ($ex['group_key'] ?? ''),
                ];
            })->all(),
        ];
    })->all();
    if (empty($aiSessions)) {
        $aiSessions = [['name' => 'Treino A', 'exercises' => []]];
    }

    // Restrições médicas lidas nos exames/laudos + exercícios que a IA marcou com o limite
    $medRestrictions = \App\Services\AiAnalysisService::medicalRestrictions($analysis);
    $medFlagged = [];
    foreach ($aiSessions as $sess) {
        foreach ($sess['exercises'] as $ex) {
            if (mb_stripos($ex['observation'], 'restrição médica') !== false || mb_stripos($ex['observation'], 'restricao medica') !== false) {
                $medFlagged[] = ['session' => $sess['name'], 'name' => $ex['name'], 'note' => $ex['observation']];
            }
        }
    }

    $aiReview = [
        'action' => route('personal.ai-assessment.store'),
        'pdf_action' => route('personal.ai-assessment.pdf'),
        'student_name' => $student->name,
        'plan_name' => 'Treino IA: ' . ($rec['type'] ?? $request->goal),
        'sessions' => $aiSessions,
        'submit' => 'Aprovar e enviar para o aluno',
        'hidden' => [
            'student_id' => $student->id,
            'goal' => $request->goal,
            'experience_level' => $request->experience_level,
            'front_path' => $frontPath ?? '',
            'side_path' => $sidePath ?? '',
            'back_path' => $backPath ?? '',
            'ai_analysis_data' => json_encode($analysis, JSON_UNESCAPED_UNICODE),
        ],
    ];
    $levelColors = [0 => '#10b981', 1 => '#f59e0b', 2 => '#f97316', 3 => '#e11d48'];
@endphp

@section('content')
<style>
    .rv { padding: 14px 0 8px; display: flex; flex-direction: column; gap: 18px; }
    .rv-top { display: flex; justify-content: space-between; align-items: flex-end; gap: 14px; flex-wrap: wrap; }
    .rv-eyebrow { font-size: 11px; letter-spacing: .14em; color: #8b5cf6; font-weight: 700; text-transform: uppercase; }
    .rv-title { font-size: 28px; font-weight: 800; color: #14141c; margin: 4px 0; }
    .rv-sub { color: #6b6b80; font-size: 14.5px; }
    .rv-card { background: #fff; border: 1px solid #ececf3; border-radius: 18px; padding: 20px 22px; box-shadow: 0 1px 2px rgba(20, 20, 40, .04); }
    .rv-h2 { font-size: 18px; font-weight: 800; color: #14141c; display: flex; align-items: center; gap: 10px; }
    .rv-h2 small { font-size: 13px; font-weight: 400; color: #8b8ba0; }
    .rv-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    .rv-stat { background: #fff; border: 1px solid #ececf3; border-radius: 16px; padding: 14px 16px; }
    .rv-stat span { display: block; font-size: 12px; color: #6b6b80; }
    .rv-stat b { display: block; font-size: 22px; font-weight: 800; color: #14141c; margin-top: 2px; }
    .rv-stat b.sm { font-size: 15px; line-height: 1.35; }
    .rv-stat.is-alert { border-color: #fecdd3; background: #fff5f6; }
    .rv-stat.is-alert b { color: #be123c; }

    .rv-devs { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-top: 14px; }
    .rv-dev { display: flex; gap: 16px; border: 1px solid #ececf3; border-radius: 16px; padding: 14px; background: #fff; }
    .rv-dev.is-found { border-color: #fbd0d8; background: linear-gradient(180deg, #fff, #fff8f9); }
    .rv-fig { width: 128px; flex-shrink: 0; border-radius: 13px; background: radial-gradient(120% 90% at 50% 10%, #ffffff, #f3f1fb); padding: 6px 4px 2px; position: relative; }
    .rv-fig svg { width: 100%; height: auto; display: block; }
    .rv-fig-tag { position: absolute; left: 6px; bottom: 6px; font-size: 10px; color: #8b8ba0; background: rgba(255, 255, 255, .85); padding: 1px 6px; border-radius: 6px; }
    .rv-dev-body { flex: 1; min-width: 0; }
    .rv-dev-head { display: flex; align-items: flex-start; gap: 8px; flex-wrap: wrap; }
    .rv-dev-title { font-size: 16.5px; font-weight: 800; color: #14141c; }
    .rv-dev-type { font-size: 12.5px; color: #be123c; font-weight: 600; width: 100%; margin-top: -2px; }
    .rv-dev.is-fine .rv-dev-type { color: #047857; }
    .rv-pill { font-size: 11.5px; font-weight: 700; padding: 3px 9px; border-radius: 20px; margin-left: auto; white-space: nowrap; }
    .rv-meter { display: flex; gap: 4px; margin: 9px 0 4px; }
    .rv-meter i { flex: 1; height: 6px; border-radius: 6px; background: #eef0f6; }
    .rv-meter-l { display: flex; justify-content: space-between; font-size: 10.5px; color: #a1a1b5; }
    .rv-dl { margin-top: 10px; font-size: 13px; color: #3b3b52; line-height: 1.5; }
    .rv-dl b { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: #8b8ba0; margin-top: 8px; }
    .rv-what { margin-top: 10px; font-size: 12.5px; color: #6b6b80; }
    .rv-what summary { cursor: pointer; color: #7c3aed; font-weight: 600; list-style: none; }
    .rv-what summary::-webkit-details-marker { display: none; }
    .rv-what p { margin-top: 6px; background: #f6f5fc; border-radius: 10px; padding: 9px 11px; }
    .rv-fine { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 12px; margin-top: 12px; }
    .rv-fine .rv-dev { padding: 10px; gap: 10px; align-items: center; }
    .rv-fine .rv-fig { width: 64px; padding: 3px 2px 0; }
    .rv-fine .rv-fig-tag { display: none; }
    .rv-ok { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 700; color: #047857; background: #ecfdf5; padding: 3px 9px; border-radius: 20px; margin-top: 4px; }
    .rv-ok.is-gray { color: #6b6b80; background: #f1f2f8; }
    .rv-raw { font-size: 12.5px; color: #6b6b80; margin-top: 4px; line-height: 1.45; }

    .rv-two { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 16px; }
    .rv-chips { display: flex; flex-wrap: wrap; gap: 7px; margin-top: 10px; }
    .rv-chip { font-size: 13px; padding: 6px 12px; border-radius: 20px; font-weight: 600; }
    .rv-chip.is-str { background: #ecfdf5; color: #047857; }
    .rv-chip.is-stretch { background: #eff6ff; color: #1d4ed8; }
    .rv-lbl { font-size: 12px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; margin-top: 14px; }
    .rv-risk { display: flex; gap: 10px; align-items: flex-start; padding: 9px 0; border-bottom: 1px solid #f1f2f8; font-size: 13.5px; color: #2a2a3a; }
    .rv-risk:last-child { border-bottom: 0; }
    .rv-risk em { font-style: normal; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 20px; flex-shrink: 0; margin-top: 1px; }
    .rv-risk em.high { background: #fff1f2; color: #be123c; }
    .rv-risk em.medium { background: #fff7ed; color: #c2410c; }
    .rv-risk em.low { background: #f1f2f8; color: #52526a; }
    .rv-general { font-size: 14px; color: #3b3b52; line-height: 1.6; margin-top: 10px; }
    .rv-list { margin-top: 10px; display: flex; flex-direction: column; gap: 8px; }
    .rv-list li { list-style: none; font-size: 13.5px; color: #2a2a3a; padding-left: 22px; position: relative; }
    .rv-list li::before { content: "✓"; position: absolute; left: 0; color: #10b981; font-weight: 900; }

    .rv-refine { display: flex; gap: 10px; margin-top: 12px; }
    .rv-refine input { flex: 1; min-width: 0; border: 1.5px solid #e2e4ee; border-radius: 12px; padding: 11px 14px; font: inherit; font-size: 14px; color: #14141c; }
    .rv-refine input:focus { outline: none; border-color: #8b5cf6; box-shadow: 0 0 0 3px rgba(139, 92, 246, .15); }
    .rv-refine button { background: #14141c; color: #fff; font-weight: 700; font-size: 14px; padding: 11px 20px; border-radius: 12px; white-space: nowrap; }
    .rv-hint { font-size: 12px; color: #8b8ba0; margin-top: 6px; }
    .rv-quick { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
    .rv-quick button { font-size: 12px; padding: 5px 11px; border-radius: 20px; border: 1.5px solid #e6e7ef; color: #3b3b52; background: #fff; }
    .rv-quick button:hover { border-color: #c4b5fd; color: #6d28d9; }
    .rv-prio { display: inline-flex; gap: 6px; align-items: center; font-size: 13px; color: #3b3b52; background: #f6f5fc; border-radius: 10px; padding: 7px 12px; margin-top: 10px; }
    .rv .wk { padding: 0; max-width: none; }

    .rv-load { position: fixed; inset: 0; z-index: 80; display: none; align-items: center; justify-content: center; background: rgba(11, 11, 16, .82); backdrop-filter: blur(4px); }
    .rv-load.is-on { display: flex; }
    .rv-load-box { background: #fff; border-radius: 22px; padding: 30px 28px; width: min(400px, 92vw); text-align: center; }
    .rv-spin { width: 60px; height: 60px; margin: 0 auto 16px; border-radius: 50%; border: 5px solid #ede9fe; border-top-color: #8b5cf6; border-right-color: #22d3ee; animation: rv-rot 1s linear infinite; }
    @keyframes rv-rot { to { transform: rotate(360deg); } }
    .rv-load-box h3 { font-size: 19px; font-weight: 800; color: #14141c; }
    .rv-load-box p { font-size: 13px; color: #8b8ba0; margin-top: 8px; }

    @media (max-width: 1100px) { .rv-devs, .rv-two { grid-template-columns: 1fr; } }
    @media (max-width: 760px) { .rv-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } .rv-refine { flex-direction: column; } }
    @media (max-width: 480px) { .rv-dev { flex-direction: column; } .rv-fig { width: 140px; margin: 0 auto; } .rv-fine .rv-dev { flex-direction: row; } }
</style>

<div class="rv">
    <div class="rv-top">
        <div>
            <div class="rv-eyebrow">Avaliação com IA</div>
            <h1 class="rv-title">Resultado da análise</h1>
            <p class="rv-sub">{{ $student->name }} · {{ $request->goal }}{{ $request->experience_level ? ' · ' . $request->experience_level : '' }} · {{ now()->format('d/m/Y') }}</p>
        </div>
        <a href="{{ route('personal.ai-assessment.index') }}" class="apx-btn apx-btn-line">← Nova avaliação</a>
    </div>

    @if($errors->any())
        <div class="rv-card" style="border-color:#fecdd3;background:#fff1f2;color:#9f1239;font-size:14px;">{{ $errors->first() }}</div>
    @endif

    @if(count($medRestrictions))
        <div class="rv-card rv-med">
            <div class="rv-med-h"><span>🩺</span><div><b>Restrições médicas</b><small>Lidas nos exames e laudos do aluno. Confira se o treino abaixo respeita cada uma antes de aprovar.</small></div></div>
            <ul class="rv-med-list">
                @foreach($medRestrictions as $r)
                    <li><b>{{ $r['restriction'] }}</b>@if($r['source'])<small>{{ $r['source'] }}</small>@endif</li>
                @endforeach
            </ul>
            @if(count($medFlagged))
                <div class="rv-med-sub">Exercícios ajustados pela IA ({{ count($medFlagged) }})</div>
                <ul class="rv-med-ex">
                    @foreach($medFlagged as $fx)
                        <li><b>{{ $fx['name'] }}</b> <small>{{ $fx['session'] }}</small><span>{{ $fx['note'] }}</span></li>
                    @endforeach
                </ul>
            @else
                <div class="rv-med-sub warn">A IA não marcou nenhum exercício com o limite. Revise o treino com atenção.</div>
            @endif
        </div>
        <style>
            .rv-med { border: 1.5px solid #fecdd3 !important; background: linear-gradient(180deg, #fff1f2, #fff) !important; }
            .rv-med-h { display: flex; gap: 12px; align-items: flex-start; }
            .rv-med-h > span { width: 40px; height: 40px; border-radius: 12px; background: #ffe4e6; display: grid; place-items: center; font-size: 20px; flex-shrink: 0; }
            .rv-med-h b { display: block; font-size: 17px; font-weight: 800; color: #9f1239; }
            .rv-med-h small { display: block; font-size: 13px; color: #6b6b80; margin-top: 2px; }
            .rv-med-list { margin: 14px 0 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 8px; }
            .rv-med-list li { padding: 10px 12px; border-radius: 12px; background: #fff; border: 1px solid #fecdd3; font-size: 14px; color: #14141c; }
            .rv-med-list li::before { content: '⚠️ '; }
            .rv-med-list small { display: block; font-size: 12px; color: #77728a; margin-top: 2px; }
            .rv-med-sub { margin-top: 14px; font-size: 12.5px; font-weight: 800; color: #9f1239; text-transform: uppercase; letter-spacing: .04em; }
            .rv-med-sub.warn { text-transform: none; letter-spacing: 0; font-size: 13.5px; padding: 10px 12px; border-radius: 12px; background: #fff7ed; color: #9a3412; border: 1px solid #fed7aa; }
            .rv-med-ex { margin: 8px 0 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 6px; }
            .rv-med-ex li { font-size: 13.5px; color: #14141c; }
            .rv-med-ex small { color: #77728a; margin-left: 4px; }
            .rv-med-ex span { display: block; color: #9f1239; font-size: 13px; }
        </style>
    @endif

    @if($withRegions)
        <div class="rv-stats">
            <div class="rv-stat {{ count($found) ? 'is-alert' : '' }}"><span>Desvios encontrados</span><b>{{ count($found) }} de {{ count($cards) }}</b></div>
            <div class="rv-stat {{ $highPriority ? 'is-alert' : '' }}"><span>Prioridade alta</span><b>{{ $highPriority }}</b></div>
            <div class="rv-stat"><span>Dentro do esperado</span><b>{{ count($fine) }}</b></div>
            <div class="rv-stat"><span>Foco do treino</span><b class="sm">{{ \Illuminate\Support\Str::limit($rec['priority'] ?? $request->goal, 60) }}</b></div>
        </div>

        <div class="rv-card">
            <div class="rv-h2">Pontos de atenção <small>do mais importante para o menos importante</small></div>
            @if(count($found))
                <div class="rv-devs">
                    @foreach($found as $i => $c)
                        @php $color = $levelColors[$c['level']] ?? '#f59e0b'; @endphp
                        <div class="rv-dev is-found">
                            <div class="rv-fig">
                                {!! \App\Support\PostureFigure::svg($c['key'], $c['variant'], $c['level'], 'pf' . $i) !!}
                                <span class="rv-fig-tag">{{ in_array($c['key'], ['scoliosis', 'feet']) || in_array($c['variant'], ['uneven', 'tilt', 'valgus', 'varus']) ? ($c['key'] === 'scoliosis' || $c['key'] === 'feet' ? 'de costas' : 'de frente') : 'de lado' }}</span>
                            </div>
                            <div class="rv-dev-body">
                                <div class="rv-dev-head">
                                    <span class="rv-dev-title">{{ $c['title'] }}</span>
                                    <span class="rv-pill" style="background:{{ $color }}1a;color:{{ $color }};">{{ ucfirst($c['severity']) }}</span>
                                    <span class="rv-dev-type">{{ $c['variant_label'] }}{{ $c['priority'] ? ' · prioridade ' . ($c['priority'] === 'media' ? 'média' : $c['priority']) : '' }}</span>
                                </div>
                                <div class="rv-meter" aria-label="Gravidade {{ $c['severity'] }}">
                                    @for($s = 1; $s <= 3; $s++)
                                        <i style="{{ $s <= $c['level'] ? 'background:' . $color : '' }}"></i>
                                    @endfor
                                </div>
                                <div class="rv-meter-l"><span>leve</span><span>moderada</span><span>acentuada</span></div>
                                <div class="rv-dl">
                                    @if($c['evidence'])<b>O que a IA viu</b>{{ $c['evidence'] }}@endif
                                    @if($c['impact'])<b>Impacto no dia a dia e no treino</b>{{ $c['impact'] }}@endif
                                    @if(! $c['evidence'] && ! $c['impact'])<b>Análise</b>{{ $c['raw'] }}@endif
                                </div>
                                <details class="rv-what">
                                    <summary>Entenda este desvio</summary>
                                    <p>{{ $c['explain'] }}</p>
                                </details>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="rv-general">Nenhum desvio relevante encontrado nas fotos. 🎉</p>
            @endif

            @if(count($fine))
                <div class="rv-lbl" style="color:#047857;margin-top:20px;">Dentro do esperado</div>
                <div class="rv-fine">
                    @foreach($fine as $i => $c)
                        <div class="rv-dev is-fine">
                            <div class="rv-fig">{!! \App\Support\PostureFigure::svg($c['key'], 'normal', 0, 'pn' . $i) !!}</div>
                            <div class="rv-dev-body">
                                <span class="rv-dev-title" style="font-size:15px;">{{ $c['title'] }}</span><br>
                                @if($c['inconclusive'])
                                    <span class="rv-ok is-gray">? Inconclusivo pela foto</span>
                                @else
                                    <span class="rv-ok">✓ Sem desvio</span>
                                @endif
                                <p class="rv-raw">{{ \Illuminate\Support\Str::limit($c['evidence'] ?? $c['raw'], 110) }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @elseif($general || count($recommendations))
        <div class="rv-card">
            <div class="rv-h2">Avaliação geral <small>sem fotos, a partir dos dados do aluno</small></div>
            @if($general)<p class="rv-general">{{ $general }}</p>@endif
            @if(count($recommendations))
                <ul class="rv-list">
                    @foreach($recommendations as $r)<li>{{ $r }}</li>@endforeach
                </ul>
            @endif
        </div>
    @endif

    <div class="rv-two">
        <div class="rv-card">
            <div class="rv-h2">Estratégia corretiva</div>
            @if(count($strengthen))
                <div class="rv-lbl" style="color:#047857;">💪 Fortalecer</div>
                <div class="rv-chips">@foreach($strengthen as $x)<span class="rv-chip is-str">{{ $x }}</span>@endforeach</div>
            @endif
            @if(count($stretch))
                <div class="rv-lbl" style="color:#1d4ed8;">🧘 Alongar e soltar</div>
                <div class="rv-chips">@foreach($stretch as $x)<span class="rv-chip is-stretch">{{ $x }}</span>@endforeach</div>
            @endif
            @if(! count($strengthen) && ! count($stretch))
                <p class="rv-general">A IA não sugeriu focos específicos.</p>
            @endif
            @if(! empty($rec['priority']))
                <div class="rv-prio"><b>Prioridade do treino:</b> {{ $rec['priority'] }}</div>
            @endif
        </div>
        <div class="rv-card">
            <div class="rv-h2">Riscos para ficar de olho</div>
            @forelse($risks as [$lvl, $lbl, $txt])
                <div class="rv-risk"><em class="{{ $lvl }}">{{ $lbl }}</em><span>{{ $txt }}</span></div>
            @empty
                <p class="rv-general">Nenhum risco relevante apontado.</p>
            @endforelse
        </div>
    </div>

    <div class="rv-card">
        <div class="rv-h2">Algo não bateu? Peça um ajuste à IA</div>
        @if($frontPath)
        <form id="refine-form" action="{{ route('personal.ai-assessment.refine') }}" method="POST">
            @csrf
            <input type="hidden" name="student_id" value="{{ $student->id }}">
            <input type="hidden" name="goal" value="{{ $request->goal }}">
            <div class="rv-quick">
                @foreach(['O aluno não tem lordose, remova isso', 'Trocar exercícios de impacto', 'Treino mais curto', 'Mais foco em glúteos', 'Incluir mais corretivos de postura'] as $q)
                    <button type="button" data-quick="{{ $q }}">{{ $q }}</button>
                @endforeach
            </div>
            <div class="rv-refine">
                <label for="rv-feedback" class="sr-only">O que mudar</label>
                <input id="rv-feedback" type="text" name="feedback" placeholder="Ex.: o aluno não tem lordose. Remova isso e ajuste o treino." required>
                <button type="submit">Refazer com IA</button>
            </div>
            <p class="rv-hint">A IA refaz a análise e o treino com o seu recado.</p>
        </form>
        @else
            <p class="rv-hint" style="font-size:13px;">Sem fotos, ajuste o treino direto no editor abaixo ou faça uma nova avaliação com outro recado.</p>
        @endif
    </div>

    <div>
        <div class="rv-h2" style="margin:6px 0 2px;">Treino sugerido pela IA <small>ajuste o que quiser antes de aprovar</small></div>
        @include('workouts.partials.editor', ['aiReview' => $aiReview, 'catalogExercises' => $catalogExercises ?? []])
    </div>
</div>

<div id="rv-load" class="rv-load" role="alert" aria-live="polite">
    <div class="rv-load-box">
        <div class="rv-spin"></div>
        <h3>Refazendo com IA...</h3>
        <p>Ajustando a análise e o treino com o seu recado. Pode levar até 1 minuto.</p>
    </div>
</div>

<script>
document.querySelectorAll('[data-quick]').forEach(function (b) {
    b.addEventListener('click', function () {
        var input = document.getElementById('rv-feedback');
        input.value = input.value.trim() ? input.value.trim().replace(/[.]?$/, '. ') + b.dataset.quick : b.dataset.quick;
        input.focus();
    });
});
var rf = document.getElementById('refine-form');
if (rf) rf.addEventListener('submit', function () { document.getElementById('rv-load').classList.add('is-on'); });
window.addEventListener('pageshow', function () { document.getElementById('rv-load').classList.remove('is-on'); });
</script>
@endsection
