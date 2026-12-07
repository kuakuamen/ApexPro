@php
    $posture = is_array($analysis['posture_analysis'] ?? null) ? $analysis['posture_analysis'] : [];
    $postureLabels = [
        'head_position' => 'Cabeça', 'shoulders' => 'Ombros', 'scoliosis' => 'Coluna (escoliose)',
        'lordosis' => 'Lordose / pelve', 'knees' => 'Joelhos', 'feet' => 'Pés',
        'general_assessment' => 'Avaliação geral',
    ];
    $focus = $analysis['suggested_focus'] ?? [];
    $risks = $analysis['risk_factors'] ?? [];
    $causes = is_array($analysis['deviation_causes'] ?? null) ? $analysis['deviation_causes'] : [];
    $correctives = is_array($analysis['corrective_exercises'] ?? null) ? $analysis['corrective_exercises'] : [];
    $asList = fn ($v) => is_array($v) ? $v : (($v === null || $v === '') ? [] : [$v]);
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Avaliação postural - {{ $student->name }}</title>
    <style>
        @page { size: A4; margin: 22px 26px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #1f2937; font-size: 10.5px; line-height: 1.45; }
        h1 { font-size: 17px; margin: 0 0 2px; color: #111827; }
        h2 { font-size: 12.5px; margin: 16px 0 6px; color: #3730a3; border-bottom: 1px solid #c7d2fe; padding-bottom: 3px; }
        .muted { color: #6b7280; }
        .header { border: 1px solid #c7d2fe; background: #eef2ff; border-radius: 8px; padding: 10px 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; vertical-align: top; padding: 5px 6px; border-bottom: 1px solid #e5e7eb; }
        th { background: #f3f4f6; font-size: 10px; }
        .label { width: 24%; font-weight: bold; }
        .pill { display: inline-block; padding: 1px 6px; border-radius: 8px; font-size: 9.5px; margin: 0 3px 3px 0; }
        .low { background: #ecfdf5; color: #065f46; }
        .medium { background: #fffbeb; color: #92400e; }
        .high { background: #fef2f2; color: #991b1b; }
        .note { margin-top: 18px; font-size: 9px; color: #6b7280; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Avaliação postural</h1>
        <div><strong>{{ $student->name }}</strong>@if($student->birth_date) · {{ $student->birth_date->age }} anos @endif</div>
        <div class="muted">
            Personal: {{ $personal->name }} · Avaliado em {{ $assessment->created_at->timezone('America/Sao_Paulo')->format('d/m/Y') }}
            @if($assessment->goal) · Objetivo: {{ $assessment->goal }} @endif
        </div>
    </div>

    @if(!empty($posture))
        <h2>Análise dos desvios</h2>
        <table>
            @foreach($posture as $key => $text)
                <tr>
                    <td class="label">{{ $postureLabels[$key] ?? ucfirst(str_replace('_', ' ', $key)) }}</td>
                    <td>{{ is_array($text) ? implode(' · ', $text) : $text }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if(!empty($causes))
        <h2>Prováveis causas</h2>
        <table>
            @foreach($causes as $c)
                <tr>
                    <td class="label">{{ $c['deviation'] ?? '-' }}</td>
                    <td>{{ implode('; ', $asList($c['probable_causes'] ?? [])) }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if(!empty($correctives))
        <h2>Exercícios corretivos</h2>
        <table>
            <tr><th>Exercício</th><th>Alvo</th><th>Dosagem</th><th>Dica</th></tr>
            @foreach($correctives as $ex)
                <tr>
                    <td>{{ $ex['name'] ?? '-' }}</td>
                    <td>{{ $ex['target'] ?? '' }}</td>
                    <td>{{ $ex['dosage'] ?? '' }}</td>
                    <td>{{ $ex['tips'] ?? '' }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if(!empty($focus))
        <h2>Foco sugerido</h2>
        <table>
            <tr><td class="label">Fortalecer</td><td>{{ implode(', ', $asList($focus['strengthen'] ?? [])) }}</td></tr>
            <tr><td class="label">Alongar / mobilizar</td><td>{{ implode(', ', $asList($focus['stretch'] ?? [])) }}</td></tr>
        </table>
    @endif

    @if(!empty(array_filter([$risks['low'] ?? [], $risks['medium'] ?? [], $risks['high'] ?? []])))
        <h2>Fatores de risco</h2>
        @foreach(['high' => 'Alto', 'medium' => 'Médio', 'low' => 'Baixo'] as $level => $levelLabel)
            @foreach($asList($risks[$level] ?? []) as $risk)
                <span class="pill {{ $level }}">{{ $levelLabel }}: {{ $risk }}</span>
            @endforeach
        @endforeach
    @endif

    @if($workout)
        <h2>Treino: {{ $workout->name }}</h2>
        @foreach($workout->days->sortBy('order') as $day)
            <p style="margin: 8px 0 4px;"><strong>{{ $day->name }}</strong></p>
            <table>
                <tr><th style="width:38%">Exercício</th><th style="width:10%">Séries</th><th style="width:12%">Reps</th><th>Orientação</th></tr>
                @foreach($day->exercises as $ex)
                    <tr>
                        <td>{{ $ex->name }}</td>
                        <td>{{ $ex->sets }}</td>
                        <td>{{ $ex->reps }}</td>
                        <td>{{ $ex->observation }}</td>
                    </tr>
                @endforeach
            </table>
        @endforeach
    @endif

    <p class="note">
        Avaliação de apoio ao profissional, feita por análise de imagens com inteligência artificial e revisada pelo personal.
        Não substitui avaliação médica ou fisioterapêutica. Gerado em {{ $generatedAt->format('d/m/Y H:i') }}.
    </p>
</body>
</html>
