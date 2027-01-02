@extends('layouts.app')

@section('theme', 'light')

@section('content')
@php
    $isEdit = isset($diet) && $diet;
    $canUseDietAi = ($canUseDietAi ?? false) && ! $isEdit;
    $goalOptions = [
        'Perder gordura',
        'Ganhar massa',
        'Saude geral',
        'Definicao',
        'Performance esportiva',
    ];
    $diseaseOptions = ['Diabetes', 'Hipertensao', 'Colesterol alto', 'Tireoide', 'Nenhuma', 'Outra'];
    $restrictionOptions = ['Lactose', 'Gluten', 'Frutose', 'Nenhuma', 'Outra'];
    $allergyOptions = ['Amendoim', 'Frutos do mar', 'Ovos', 'Nozes', 'Soja', 'Nenhuma', 'Outra'];
    $eatsOutOptions = ['Todos os dias', '3-4x por semana', '1-2x por semana', 'Raramente'];
    $alcoholOptions = ['Nao', 'Socialmente', '1-2x por semana', 'Frequentemente'];
    $foodStyleOptions = ['Sem restricao', 'Vegetariano', 'Vegano', 'Low carb', 'Cetogenico', 'Outro'];
    $trainingPeriodOptions = ['Manha', 'Tarde', 'Noite', 'Varia'];
    $preWorkoutOptions = ['Sim, sempre', 'As vezes', 'Nao, treino em jejum'];
    $postWorkoutOptions = ['Sim, sempre', 'As vezes', 'Nao costumo'];
    $emotionalEatingOptions = ['Nunca', 'Raramente', 'As vezes', 'Frequentemente'];
    $dietHistoryOptions = ['Nunca tentei', 'Tentei e mantive', 'Tentei mas nao consegui manter'];

    $rawMeals = old('meals');
    if (!is_array($rawMeals) || count($rawMeals) === 0) {
        $rawMeals = $editMeals ?? null;
    }
    if (!is_array($rawMeals) || count($rawMeals) === 0) {
        $rawMeals = [[
            'name' => '',
            'time' => '',
            'foods' => [[
                'name' => '',
                'quantity' => '',
                'calories' => '',
                'observation' => '',
            ]],
        ]];
    }

    $initialState = [
        'student_id' => old('student_id', $isEdit ? $diet->student_id : ($students->contains('id', (int) request()->query('student_id')) ? (int) request()->query('student_id') : '')),
        'name' => old('name', $isEdit ? $diet->name : ''),
        'goal' => old('goal', $isEdit ? (string) $diet->goal : ''),
        'initial_kcal' => old('initial_kcal', $isEdit ? (string) (($diet->anamnesis['kcal_day'] ?? '') ?: '') : ''),
        'weekdays' => array_map('strval', array_map('intval', (array) old('weekdays', $isEdit ? $diet->days() : []))),
        'anamnesis' => is_array($initialAnamnesis ?? null) ? $initialAnamnesis : [],
    ];
@endphp

<style>
    .df { max-width: 1120px; margin: 0 auto; padding: 24px 0 120px; display: flex; flex-direction: column; gap: 20px; }
    .df-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; }
    .df-title { margin-top: 6px; font-size: 28px; font-weight: 800; color: #0b0b12; }
    .df-sub { margin-top: 4px; font-size: 14px; color: #6b6b80; }
    .df-card { background: #fff; border: 1px solid #ececf3; border-radius: 16px; padding: 22px 24px; box-shadow: 0 8px 26px rgba(17, 17, 34, .05); }
    .df-card > summary { cursor: pointer; list-style: none; }
    .df-card > summary::-webkit-details-marker { display: none; }
    .df-h3 { font-size: 17px; font-weight: 700; color: #0b0b12; }
    .df-hint { font-size: 12.5px; color: #8a8aa0; margin-top: 3px; }
    .df-days-wrap { grid-column: 1 / -1; }
    .df-days { display: flex; flex-wrap: wrap; gap: 8px; }
    .df-day { position: relative; cursor: pointer; }
    .df-day input { position: absolute; opacity: 0; pointer-events: none; }
    .df-day span { display: inline-flex; align-items: center; justify-content: center; min-width: 54px; padding: 9px 12px; border-radius: 999px; border: 1.5px solid #e4e4ec; background: #fff; font-size: 13.5px; font-weight: 700; color: #55556a; transition: all .15s; user-select: none; }
    .df-day:hover span { border-color: #c4b5fd; }
    .df-day input:checked + span { color: #fff; border-color: transparent; background: var(--apx-grad); box-shadow: 0 4px 12px rgba(99, 102, 241, .25); }
    .df-day input:focus-visible + span { outline: 2px solid #8b5cf6; outline-offset: 2px; }
    .df-days-hint { margin-top: 8px; font-size: 12.5px; color: #8a8aa0; line-height: 1.45; }
    .df-grid { display: grid; gap: 16px; grid-template-columns: 1fr; }
    @media (min-width: 768px) { .df-grid { grid-template-columns: 1fr 1fr; } }
    .df-check { display: inline-flex; align-items: center; gap: 8px; font-size: 14px; color: #33334a; }
    .df-checkbox { width: 16px; height: 16px; accent-color: #7c3aed; }
    .df-anam { display: flex; flex-direction: column; gap: 18px; margin-top: 18px; }
    .df-linkbtn { display: inline-flex; align-items: center; gap: 7px; padding: 8px 12px; border-radius: 10px; border: 1px solid #ddd6fe; background: #fff; font-size: 13px; font-weight: 600; color: #5b21b6; }
    .df-linkbtn:hover { border-color: #8b5cf6; }
    .df-linkbtn.is-off { color: #a0a0b4; border-color: #ececf3; cursor: not-allowed; }
    .df-linkbtn svg { width: 16px; height: 16px; }
    .df-ai-notes { flex-basis: 100%; display: flex; flex-direction: column; gap: 6px; }
    .df-ai-notes label { font-size: 13px; font-weight: 700; color: #0b0b12; }
    .df-ai-notes label small { font-weight: 400; color: #8a8aa0; }
    .df-ai { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 22px; border-radius: 16px; background: linear-gradient(135deg, rgba(34,211,238,.08), rgba(168,85,247,.10)); border: 1px solid #e9e5ff; }
    .df-ok { font-size: 13px; color: #059669; margin-top: 6px; }
    .df-bad { font-size: 13px; color: #e11d48; margin-top: 6px; }

    .df-meal { background: #fff; border: 1px solid #ececf3; border-radius: 16px; overflow: hidden; box-shadow: 0 6px 20px rgba(17, 17, 34, .04); }
    .df-meal-head { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; padding: 14px 18px; border-bottom: 1px solid #f0f0f5; background: #fcfcfe; }
    .df-num { width: 32px; height: 32px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #fff; background: var(--apx-grad); flex-shrink: 0; }
    .df-meal-name { flex: 1; min-width: 180px; border: 0; border-bottom: 1.5px solid transparent; background: transparent; font-size: 16px; font-weight: 700; color: #0b0b12; padding: 4px 2px; }
    .df-meal-name:hover { border-bottom-color: #e4e4ee; }
    .df-meal-name:focus { outline: none; border-bottom-color: #8b5cf6; }
    .df-time { border: 1px solid #e4e4ee; border-radius: 9px; padding: 6px 8px; font-size: 13px; color: #33334a; background: #fff; }
    .df-totals { display: inline-flex; flex-wrap: wrap; gap: 6px; font-size: 12px; font-weight: 700; }
    .df-totals span { border-radius: 8px; padding: 4px 8px; }
    .t-k { background: rgba(245,158,11,.12); color: #b45309; }
    .t-p { background: rgba(244,63,94,.10); color: #e11d48; }
    .t-c { background: rgba(59,130,246,.10); color: #2563eb; }
    .t-g { background: rgba(16,185,129,.10); color: #059669; }
    .df-icon { width: 32px; height: 32px; border-radius: 9px; display: inline-flex; align-items: center; justify-content: center; color: #8a8aa0; }
    .df-icon:hover { background: #f3f3f8; color: #e11d48; }
    .df-icon svg { width: 17px; height: 17px; }
    .df-meal { display: flex; }
    .df-meal-body { flex: 1; min-width: 0; }
    .df-mbar { width: 42px; flex-shrink: 0; display: flex; flex-direction: column; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 0; color: #fff; background: linear-gradient(180deg, #22d3ee, #6366f1 55%, #a855f7); cursor: grab; }
    .df-mbar:active { cursor: grabbing; }
    .df-mbar button { width: 30px; height: 30px; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #fff; cursor: pointer; }
    .df-mbar button:hover:not(:disabled) { background: rgba(255, 255, 255, .2); }
    .df-mbar button:disabled { opacity: .35; cursor: default; }
    .df-dup { display: inline-flex; align-items: center; gap: 6px; height: 32px; padding: 0 12px; border-radius: 9px; border: 1px solid #e4e0fb; background: #f7f5ff; color: #6d28d9; font-size: 13px; font-weight: 700; }
    .df-dup:hover { background: #ede9fe; border-color: #c4b5fd; }
    .df-dup svg { width: 15px; height: 15px; }
    .df-mbar-num { font-size: 15px; font-weight: 800; }
    .df-meal-tools { display: inline-flex; align-items: center; gap: 2px; margin-left: auto; }
    .df-meal.dragging { opacity: .45; }
    .df-meal.drop-before { box-shadow: 0 -4px 0 #8b5cf6, 0 6px 20px rgba(17, 17, 34, .04); }
    .df-meal.drop-after { box-shadow: 0 4px 0 #8b5cf6, 0 6px 20px rgba(17, 17, 34, .04); }
    .df-meal.just-copied { animation: dfCopied 1.6s ease-out; }
    @keyframes dfCopied { 0% { box-shadow: 0 0 0 3px #8b5cf6; } 100% { box-shadow: 0 6px 20px rgba(17, 17, 34, .04); } }

    .df-foods { padding: 6px 12px 12px; }
    .df-cols, .df-food { display: grid; gap: 8px; align-items: center; grid-template-columns: minmax(160px, 2.2fr) minmax(90px, 1fr) repeat(4, minmax(58px, .62fr)) 64px; }
    .df-cols { padding: 8px 6px 4px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #8a8aa0; }
    .df-cols .c-p { color: #e11d48; } .df-cols .c-c { color: #2563eb; } .df-cols .c-g { color: #059669; } .df-cols .c-k { color: #b45309; }
    .df-food-wrap { border-radius: 12px; padding: 8px 6px; }
    .df-food-wrap:hover { background: #fafafd; }
    .df-in { width: 100%; border: 1px solid #e4e4ee; border-radius: 9px; padding: 8px 10px; font-size: 14px; color: #0b0b12; background: #fff; }
    .df-in:focus { outline: none; border-color: #8b5cf6; box-shadow: 0 0 0 3px rgba(139, 92, 246, .14); }
    .df-in.num { text-align: right; padding-right: 8px; }
    .df-in.flash { animation: dfflash 1.2s ease; }
    @keyframes dfflash { 0% { background: #ede9fe; } 100% { background: #fff; } }
    .df-obs { margin-top: 6px; }
    .df-obs input { border-style: dashed; font-size: 13px; color: #55556a; }
    .df-status { font-size: 12px; margin-top: 4px; padding-left: 2px; }
    .df-status.calc { color: #7c3aed; } .df-status.err { color: #e11d48; } .df-status.auto { color: #059669; }
    .df-actions { display: flex; justify-content: flex-end; gap: 2px; }
    .df-actions .df-icon.calc:hover { color: #7c3aed; }
    .df-add { display: inline-flex; align-items: center; gap: 6px; margin: 6px 6px 0; padding: 8px 12px; border-radius: 9px; font-size: 13px; font-weight: 700; color: #7c3aed; }
    .df-add:hover { background: rgba(139, 92, 246, .08); }
    .df-add-sub { color: #0e7490; }
    .df-add-sub:hover { background: rgba(14, 116, 144, .08); }
    .df-subbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; margin-top: 4px; }
    .df-subbar .df-add-sub { margin-left: auto; }
    .df-sub-toggle { display: inline-flex; align-items: center; gap: 6px; margin: 6px 6px 0; padding: 8px 10px; border-radius: 9px; font-size: 13px; font-weight: 700; color: #0e7490; }
    .df-sub-toggle:hover { background: rgba(14, 116, 144, .08); }
    .df-sub-toggle svg { width: 14px; height: 14px; transition: transform .15s; }
    .df-alt { margin-top: 12px; padding: 10px 8px 6px; border: 1.5px dashed #a5d8e6; border-radius: 14px; background: #f5fbfd; }
    .df-sub-head { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 2px 6px 6px; }
    .df-sub-head > div:first-child { flex: 1; min-width: 180px; }
    .df-sub-title { font-size: 14px; font-weight: 800; color: #0e7490; }
    .df-sub-hint { font-size: 12px; color: #6b7c85; }
    @media (max-width: 860px) {
        .df-cols { display: none; }
        .df-food { grid-template-columns: repeat(4, 1fr); }
        .df-food > .f-name { grid-column: 1 / -1; }
        .df-food > .f-qty { grid-column: 1 / 3; }
        .df-food > .f-k { grid-column: 3 / 4; }
        .df-food > .df-actions { grid-column: 4 / 5; }
        .df-food .f-lbl { display: block; font-size: 10.5px; color: #8a8aa0; margin-bottom: 2px; }
    }
    .f-lbl { display: none; }

    .df-sum { position: sticky; bottom: 12px; z-index: 20; display: flex; flex-wrap: wrap; align-items: center; gap: 14px 22px; padding: 14px 20px; border-radius: 16px; background: var(--apx-ink); color: #fff; box-shadow: 0 18px 40px rgba(17, 17, 34, .28); border: 1px solid rgba(139, 92, 246, .35); }
    .df-sum-k b { font-size: 24px; font-weight: 800; }
    .df-sum-k span { font-size: 12px; color: rgba(255,255,255,.6); display: block; }
    .df-sum-m { display: flex; gap: 16px; font-size: 13px; }
    .df-sum-m div b { display: block; font-size: 16px; }
    .df-sum-m small { color: rgba(255,255,255,.55); }
    .df-ring { position: relative; width: 58px; height: 58px; flex-shrink: 0; border-radius: 50%; background: rgba(255,255,255,.1); }
    .df-ring::after { content: ''; position: absolute; inset: 11px; border-radius: 50%; background: var(--apx-ink); }
    .df-sum .apx-btn { margin-left: auto; }
    .df-anam-save { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-top: 18px; padding-top: 16px; border-top: 1px solid #ececf3; }
    .df-warn { font-size: 12px; color: #fbbf24; }
</style>

<div class="df"
     x-data='dietForm(@json($rawMeals), @json($initialState), @json(route('diets.generate-ai')), @json(csrf_token()), @json($canUseDietAi), @json(array_values($goalOptions)), @json($studentAnamnesisSeed ?? []), @json(route('diets.anamnesis-pdf')), @json($studentContactMap ?? []), @json($anamnesisShareLinkMap ?? []), @json(route('diets.estimate-foods')), @json(route('diets.anamnesis.save')), @json($isEdit ? $diet->id : null))'>
    <div class="df-head">
        <div>
            <span class="apx-eyebrow">Dietas</span>
            <h1 class="df-title">{{ $isEdit ? 'Editar dieta' : 'Nova dieta' }}</h1>
            <p class="df-sub">Ao mudar a quantidade de um alimento, as calorias e os macros se ajustam sozinhos. Trocou o alimento? Ele é calculado de novo.</p>
        </div>
        @php $dfBack = \App\Support\BackUrl::resolve(route('diets.index', [], false), $isEdit ? ['/dietas/' . $diet->id] : ['/dietas/nova']); $dfBackGiven = \App\Support\BackUrl::safe(request()->input('voltar') ?? old('voltar')); @endphp
        <a href="{{ $isEdit ? route('diets.show', array_filter(['diet' => $diet, 'voltar' => $dfBackGiven])) : $dfBack }}" class="apx-btn apx-btn-line">Cancelar</a>
    </div>

    @if($errors->any())
        <div style="border:1px solid rgba(225,29,72,.3);background:rgba(225,29,72,.06);border-radius:12px;padding:12px 16px;font-size:14px;color:#be123c;">{{ $errors->first() }}</div>
    @endif

    <form action="{{ $isEdit ? route('diets.update', $diet) : route('diets.store') }}" method="POST" style="display:flex;flex-direction:column;gap:20px;">
        @csrf
        @if($isEdit ? $dfBackGiven : str_starts_with($dfBack, '/personal/alunos/'))<input type="hidden" name="voltar" value="{{ $isEdit ? $dfBackGiven : $dfBack }}">@endif
        @if($isEdit) @method('PUT') @endif

        <div class="df-card">
            <div class="df-grid">
                <div>
                    <label class="apx-label">Aluno <span class="req">*</span></label>
                    @if($isEdit)
                        <input type="text" class="apx-input" value="{{ $diet->student->name ?? '' }}" disabled style="background:#f6f6fa;color:#6b6b80;">
                    @else
                        <select name="student_id" x-model="studentId" class="apx-input" required>
                            <option value="">Selecione um aluno...</option>
                            @foreach($students as $student)
                                <option value="{{ $student->id }}">{{ $student->name }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div>
                    <label class="apx-label">Nome da dieta <span class="req">*</span></label>
                    <input type="text" name="name" x-model="planName" class="apx-input" placeholder="Ex.: Plano de definição" required maxlength="255">
                </div>
                <div>
                    <label class="apx-label">Objetivo</label>
                    @if($canUseDietAi)
                        <select x-model="goalSelect" @change="syncGoalValue()" class="apx-input">
                            <option value="">Selecione...</option>
                            @foreach($goalOptions as $goalOption)
                                <option value="{{ $goalOption }}">{{ $goalOption }}</option>
                            @endforeach
                            <option value="__custom__">Outro (digitar)</option>
                        </select>
                        <input type="text" x-model="goalCustom" @input="syncGoalValue()" x-show="goalSelect === '__custom__'" x-cloak class="apx-input" style="margin-top:10px;" placeholder="Digite o objetivo">
                        <input type="hidden" name="goal" :value="goal">
                    @else
                        <input type="text" name="goal" x-model="goal" class="apx-input" placeholder="Ex.: Perda de gordura">
                    @endif
                </div>
                <div>
                    <label class="apx-label">Meta de kcal por dia <span style="font-weight:400;color:#8a8aa0;">(opcional)</span></label>
                    <input type="number" name="initial_kcal" x-model="initialKcal" min="600" max="10000" step="1" class="apx-input" placeholder="Ex.: 2200">
                </div>
                {{-- Dias da semana: o aluno vê esta dieta só nesses dias (ex.: ciclo de carbo). Nenhum marcado = todos os dias. --}}
                @php $dfDays = array_map('intval', (array) old('weekdays', $isEdit ? $diet->days() : [])); @endphp
                <div class="df-days-wrap">
                    <label class="apx-label">Dias desta dieta</label>
                    <div class="df-days">
                        <label class="df-day"><input type="checkbox" :checked="weekdays.length === 0 || weekdays.length === 7" @change.prevent="weekdays = []; $event.target.checked = true"><span>Todos os dias</span></label>
                        @foreach(\App\Models\DietPlan::DAYS as $dn => $dl)
                            <label class="df-day"><input type="checkbox" name="weekdays[]" value="{{ $dn }}" x-model="weekdays" @checked(in_array($dn, $dfDays, true))><span>{{ $dl }}</span></label>
                        @endforeach
                    </div>
                    <p class="df-days-hint">Para alternar dietas (ex.: ciclo de carbo: dieta A seg/qua/sex e dieta B nos outros dias), crie as duas para o aluno e marque os dias de cada uma. No app ele vê a dieta do dia.</p>
                </div>
            </div>
        </div>

        <details class="df-card" {{ $isEdit ? '' : 'open' }}>
            <summary style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
                <div>
                    <p class="df-h3">Anamnese nutricional {{ $isEdit ? '(clique para abrir)' : '' }}</p>
                    <p class="df-hint">Ajuda a IA a acertar a dieta e fica no histórico do aluno.</p>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:8px;">
                    <button type="button" class="df-linkbtn" :class="!canDownloadAnamnesisPdf() && 'is-off'" @click.prevent="downloadAnamnesisPdf()">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M6 20h12a2 2 0 002-2V8l-6-6H6a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        Baixar PDF
                    </button>
                    <button type="button" class="df-linkbtn" :class="!canCopyAnamnesisLink() && 'is-off'" @click.prevent="copyAnamnesisLink()">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        Copiar link
                    </button>
                    <button type="button" class="df-linkbtn" :class="!canOpenStudentWhatsapp() && 'is-off'" @click.prevent="openStudentWhatsapp()">
                        <svg fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.5-3.9-4.7-4.1-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.3 0 .5l-.4.6-.3.4c.1.2.6 1 1.3 1.6.9.8 1.6 1 1.9 1.2.2.1.4.1.5-.1l.7-.9c.2-.2.4-.2.6-.1l1.9.9c.3.1.4.2.5.3.1.2.1.7-.1 1.3z"/></svg>
                        WhatsApp do aluno
                    </button>
                </div>
            </summary>
            <div class="df-anam">
                    <input type="hidden" name="anamnesis[main_goal]" :value="goal">
                    <input type="hidden" name="anamnesis[kcal_day]" :value="initialKcal">

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="apx-label">Peso atual (kg)</label>
                            <input type="number" step="0.1" min="20" max="400" name="anamnesis[weight_kg]" x-model="anamnesis.weight_kg" class="apx-input" placeholder="Ex: 72.5">
                        </div>
                        <div>
                            <label class="apx-label">Altura (cm)</label>
                            <input type="number" step="0.1" min="80" max="260" name="anamnesis[height_cm]" x-model="anamnesis.height_cm" class="apx-input" placeholder="Ex: 172">
                        </div>
                        <div>
                            <label class="apx-label">Peso desejado (kg)</label>
                            <input type="number" step="0.1" min="20" max="400" name="anamnesis[target_weight_kg]" x-model="anamnesis.target_weight_kg" class="apx-input" placeholder="Ex: 68">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="apx-label">Idade</label>
                            <input type="number" min="5" max="110" name="anamnesis[age]" x-model="anamnesis.age" class="apx-input" placeholder="Ex: 32">
                        </div>
                        <div>
                            <label class="apx-label">Sexo</label>
                            <select name="anamnesis[sex]" x-model="anamnesis.sex" class="apx-input">
                                <option value="">Selecione...</option>
                                @foreach($anamnesisOptions['sexOptions'] as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="apx-label">Medidas informadas pelo aluno</label>
                            <textarea name="anamnesis[body_measures]" x-model="anamnesis.body_measures" rows="2" class="apx-input" placeholder="Ex: cintura 84 cm, quadril 98 cm, braço 35 cm"></textarea>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="space-y-3">
                            <label class="apx-label">Doenca diagnosticada</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach($diseaseOptions as $option)
                                    <label class="df-check">
                                        <input type="checkbox" class="df-checkbox" name="anamnesis[diagnosed_conditions][]" value="{{ $option }}" x-model="anamnesis.diagnosed_conditions">
                                        <span>{{ $option }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <input type="text" name="anamnesis[diagnosed_conditions_other]" x-model="anamnesis.diagnosed_conditions_other" x-show="anamnesis.diagnosed_conditions.includes('Outra')" x-cloak class="apx-input" style="margin-top:10px;" placeholder="Qual outra doenca?">
                        </div>

                        <div>
                            <label class="apx-label">Medicamento continuo</label>
                            <textarea name="anamnesis[continuous_medication]" x-model="anamnesis.continuous_medication" rows="4" class="apx-input" placeholder="Se sim, qual?"></textarea>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="apx-label">Lesão ou dor</label>
                            <textarea name="anamnesis[injuries]" x-model="anamnesis.injuries" rows="3" class="apx-input" placeholder="Ex: dor no joelho direito"></textarea>
                        </div>
                        <div>
                            <label class="apx-label">Suplementos que usa</label>
                            <textarea name="anamnesis[supplements]" x-model="anamnesis.supplements" rows="3" class="apx-input" placeholder="Ex: whey, creatina"></textarea>
                        </div>
                        <div>
                            <label class="apx-label">Grávida ou amamentando?</label>
                            <select name="anamnesis[pregnancy]" x-model="anamnesis.pregnancy" class="apx-input">
                                <option value="">Selecione...</option>
                                @foreach($anamnesisOptions['pregnancyOptions'] as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="space-y-3">
                            <label class="apx-label">Restricao/intolerancia alimentar</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach($restrictionOptions as $option)
                                    <label class="df-check">
                                        <input type="checkbox" class="df-checkbox" name="anamnesis[food_restrictions][]" value="{{ $option }}" x-model="anamnesis.food_restrictions">
                                        <span>{{ $option }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <input type="text" name="anamnesis[food_restrictions_other]" x-model="anamnesis.food_restrictions_other" x-show="anamnesis.food_restrictions.includes('Outra')" x-cloak class="apx-input" style="margin-top:10px;" placeholder="Qual outra restricao?">
                        </div>

                        <div class="space-y-3">
                            <label class="apx-label">Alergia alimentar</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach($allergyOptions as $option)
                                    <label class="df-check">
                                        <input type="checkbox" class="df-checkbox" name="anamnesis[food_allergies][]" value="{{ $option }}" x-model="anamnesis.food_allergies">
                                        <span>{{ $option }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <input type="text" name="anamnesis[food_allergies_other]" x-model="anamnesis.food_allergies_other" x-show="anamnesis.food_allergies.includes('Outra')" x-cloak class="apx-input" style="margin-top:10px;" placeholder="Qual outra alergia?">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="apx-label">Refeicoes por dia</label>
                            <input type="number" min="1" max="15" name="anamnesis[meals_per_day]" x-model="anamnesis.meals_per_day" class="apx-input" placeholder="Ex: 5">
                        </div>
                        <div>
                            <label class="apx-label">Agua por dia (litros)</label>
                            <input type="number" step="0.1" min="0" max="20" name="anamnesis[water_liters_per_day]" x-model="anamnesis.water_liters_per_day" class="apx-input" placeholder="Ex: 2.5">
                        </div>
                        <div>
                            <label class="apx-label">Come fora com frequencia?</label>
                            <select name="anamnesis[eats_out_frequency]" x-model="anamnesis.eats_out_frequency" class="apx-input">
                                <option value="">Selecione...</option>
                                @foreach($eatsOutOptions as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="apx-label">Consome bebida alcoolica?</label>
                            <select name="anamnesis[alcohol_frequency]" x-model="anamnesis.alcohol_frequency" class="apx-input">
                                <option value="">Selecione...</option>
                                @foreach($alcoholOptions as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="apx-label">Estilo alimentar</label>
                            <select name="anamnesis[food_style]" x-model="anamnesis.food_style" class="apx-input">
                                <option value="">Selecione...</option>
                                @foreach($foodStyleOptions as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="anamnesis[food_style_other]" x-model="anamnesis.food_style_other" x-show="anamnesis.food_style === 'Outro'" x-cloak class="apx-input" style="margin-top:10px;" style="margin-top:12px;" placeholder="Qual outro estilo?">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="apx-label">Alimentos que nao consegue comer</label>
                            <textarea name="anamnesis[disliked_foods]" x-model="anamnesis.disliked_foods" rows="3" class="apx-input" placeholder="Ex: figado, brocolis..."></textarea>
                        </div>
                        <div>
                            <label class="apx-label">Alimentos favoritos</label>
                            <textarea name="anamnesis[favorite_foods]" x-model="anamnesis.favorite_foods" rows="3" class="apx-input" placeholder="Ex: ovos, arroz, frango..."></textarea>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="apx-label">Treina hoje?</label>
                            <select name="anamnesis[trains_now]" x-model="anamnesis.trains_now" class="apx-input">
                                <option value="">Selecione...</option>
                                @foreach($anamnesisOptions['trainsNowOptions'] as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="apx-label">Nível de treino</label>
                            <select name="anamnesis[training_level]" x-model="anamnesis.training_level" class="apx-input">
                                <option value="">Selecione...</option>
                                @foreach($anamnesisOptions['trainingLevelOptions'] as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="apx-label">Dias de treino por semana</label>
                            <input type="number" min="0" max="7" name="anamnesis[training_days_per_week]" x-model="anamnesis.training_days_per_week" class="apx-input" placeholder="Ex: 4">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="apx-label">Duração do treino</label>
                            <select name="anamnesis[training_duration]" x-model="anamnesis.training_duration" class="apx-input">
                                <option value="">Selecione...</option>
                                @foreach($anamnesisOptions['trainingDurationOptions'] as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="apx-label">Onde treina</label>
                            <select name="anamnesis[training_place]" x-model="anamnesis.training_place" class="apx-input">
                                <option value="">Selecione...</option>
                                @foreach($anamnesisOptions['trainingPlaceOptions'] as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="apx-label">Rotina fora do treino</label>
                            <select name="anamnesis[daily_activity]" x-model="anamnesis.daily_activity" class="apx-input">
                                <option value="">Selecione...</option>
                                @foreach($anamnesisOptions['dailyActivityOptions'] as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="apx-label">Modalidades</label>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            @foreach($anamnesisOptions['trainingTypeOptions'] as $option)
                                <label class="df-check">
                                    <input type="checkbox" class="df-checkbox" name="anamnesis[training_types][]" value="{{ $option }}" x-model="anamnesis.training_types">
                                    <span>{{ $option }}</span>
                                </label>
                            @endforeach
                        </div>
                        <input type="text" name="anamnesis[training_types_other]" x-model="anamnesis.training_types_other" x-show="anamnesis.training_types.includes('Outra')" x-cloak class="apx-input" style="margin-top:10px;" placeholder="Qual outra modalidade?">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="apx-label">Periodo de treino</label>
                            <select name="anamnesis[training_period]" x-model="anamnesis.training_period" class="apx-input">
                                <option value="">Selecione...</option>
                                @foreach($trainingPeriodOptions as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="apx-label">Come algo antes do treino?</label>
                            <select name="anamnesis[pre_workout_meal]" x-model="anamnesis.pre_workout_meal" class="apx-input">
                                <option value="">Selecione...</option>
                                @foreach($preWorkoutOptions as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="apx-label">Come algo apos treino?</label>
                            <select name="anamnesis[post_workout_meal]" x-model="anamnesis.post_workout_meal" class="apx-input">
                                <option value="">Selecione...</option>
                                @foreach($postWorkoutOptions as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="apx-label">Come por ansiedade/estresse?</label>
                            <select name="anamnesis[emotional_eating]" x-model="anamnesis.emotional_eating" class="apx-input">
                                <option value="">Selecione...</option>
                                @foreach($emotionalEatingOptions as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="apx-label">Historico com dieta</label>
                            <select name="anamnesis[diet_history]" x-model="anamnesis.diet_history" class="apx-input">
                                <option value="">Selecione...</option>
                                @foreach($dietHistoryOptions as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="apx-label">Horario com mais fome</label>
                            <input type="time" name="anamnesis[most_hungry_time]" x-model="anamnesis.most_hungry_time" class="apx-input">
                        </div>
                        <div>
                            <label class="apx-label">Horario com menos fome</label>
                            <input type="time" name="anamnesis[least_hungry_time]" x-model="anamnesis.least_hungry_time" class="apx-input">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="apx-label">Acorda às</label>
                            <input type="time" name="anamnesis[wake_time]" x-model="anamnesis.wake_time" class="apx-input">
                        </div>
                        <div>
                            <label class="apx-label">Dorme às</label>
                            <input type="time" name="anamnesis[sleep_time]" x-model="anamnesis.sleep_time" class="apx-input">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="apx-label">O que come em um dia normal</label>
                            <textarea name="anamnesis[usual_day_meals]" x-model="anamnesis.usual_day_meals" rows="3" class="apx-input" placeholder="Ex: café com pão, almoço no trabalho..."></textarea>
                        </div>
                        <div>
                            <label class="apx-label">Observações do aluno</label>
                            <textarea name="anamnesis[extra_notes]" x-model="anamnesis.extra_notes" rows="3" class="apx-input" placeholder="Algo mais que ajude a montar o protocolo"></textarea>
                        </div>
                    </div>

                    <div class="df-anam-save">
                        <div>
                            <p x-show="anamnesisError" x-text="anamnesisError" class="df-bad"></p>
                            <p x-show="anamnesisSaved" x-text="anamnesisSaved" class="df-ok"></p>
                        </div>
                        <button type="button" @click="saveAnamnesis()" :disabled="savingAnamnesis" class="apx-btn apx-btn-primary">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span x-text="savingAnamnesis ? 'Salvando...' : 'Salvar anamnese'"></span>
                        </button>
                    </div>
            </div>
        </details>

        @if($canUseDietAi)
            <div class="df-ai">
                <div>
                    <p class="df-h3">Gerar com IA</p>
                    <p class="df-hint">A IA monta as refeições com kcal e macros de cada alimento. Revise antes de salvar.</p>
                    <p x-show="aiError" x-text="aiError" class="df-bad"></p>
                    <p x-show="aiSuccess" x-text="aiSuccess" class="df-ok"></p>
                </div>
                <button type="button" @click="generateWithAi()" :disabled="generatingAi" class="apx-btn apx-btn-primary">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    <span x-text="generatingAi ? 'Gerando...' : 'Gerar dieta com IA'"></span>
                </button>
                <div class="df-ai-notes">
                    <label for="df-ai-notes">Recado para a IA <small>(opcional · o que você escrever aqui a IA segue)</small></label>
                    <textarea id="df-ai-notes" x-model="aiNotes" rows="3" maxlength="2000" class="apx-input" placeholder="Ex.: 5 refeições, café da manhã rápido, sem whey, jantar leve, ela come fora no almoço de segunda a sexta..."></textarea>
                </div>
            </div>
        @endif

        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
            <div>
                <p class="df-h3">Refeições</p>
                <p class="df-hint">Kcal = proteína × 4 + carboidrato × 4 + gordura × 9.</p>
            </div>
            <button type="button" class="df-linkbtn" @click="calcMissing()" x-show="missingCount() > 0" :disabled="calculating">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                <span x-text="calculating ? 'Calculando...' : 'Calcular kcal e macros que faltam (' + missingCount() + ')'"></span>
            </button>
        </div>
        <p x-show="calcError" x-text="calcError" class="df-bad" style="margin-top:-12px;"></p>

        <template x-for="(meal, mealIndex) in meals" :key="meal.id">
            <section class="df-meal" :data-meal-id="meal.id"
                     :draggable="dragArm === meal.id"
                     :class="{ 'dragging': dragFrom === mealIndex, 'drop-before': dragFrom !== null && dragOver === mealIndex && dragFrom > mealIndex, 'drop-after': dragFrom !== null && dragOver === mealIndex && dragFrom < mealIndex, 'just-copied': copiedId === meal.id }"
                     @dragstart="dragFrom = mealIndex; $event.dataTransfer.effectAllowed = 'move'; $event.dataTransfer.setData('text/plain', String(mealIndex))"
                     @dragover.prevent="if (dragFrom !== null) dragOver = mealIndex"
                     @drop.prevent="dropMeal(mealIndex)"
                     @dragend="dragFrom = null; dragOver = null; dragArm = null">
                {{-- Barra da esquerda, no estilo do editor de treino: subir, número, duplicar, descer. Segurar a barra e arrastar também muda a ordem (no computador). --}}
                <div class="df-mbar" title="Segure e arraste para mudar a ordem" @mousedown="dragArm = meal.id" @mouseup.window="dragArm = null">
                    <button type="button" @click="moveMeal(mealIndex, mealIndex - 1)" :disabled="mealIndex === 0" title="Subir refeição">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6" d="M12 19V5m-6 6l6-6 6 6"/></svg>
                    </button>
                    <span class="df-mbar-num" x-text="mealIndex + 1"></span>
                    <button type="button" @click="moveMeal(mealIndex, mealIndex + 1)" :disabled="mealIndex === meals.length - 1" title="Descer refeição">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6" d="M12 5v14m6-6l-6 6-6-6"/></svg>
                    </button>
                </div>
                <div class="df-meal-body">
                <div class="df-meal-head">
                    <input type="text" class="df-meal-name" :name="'meals[' + mealIndex + '][name]'" x-model="meal.name" placeholder="Nome da refeição (ex.: Café da manhã)" required maxlength="120">
                    <input type="time" class="df-time" :name="'meals[' + mealIndex + '][time]'" x-model="meal.time">
                    <div class="df-totals">
                        <span class="t-k" x-text="fmt(mealTotals(meal).kcal) + ' kcal'"></span>
                        <span class="t-p" x-text="'P ' + fmt1(mealTotals(meal).p) + 'g'"></span>
                        <span class="t-c" x-text="'C ' + fmt1(mealTotals(meal).c) + 'g'"></span>
                        <span class="t-g" x-text="'G ' + fmt1(mealTotals(meal).f) + 'g'"></span>
                    </div>
                    <div class="df-meal-tools">
                        <button type="button" class="df-dup" @click="duplicateMeal(mealIndex)" title="Duplicar refeição (cria uma cópia logo abaixo)">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            Duplicar
                        </button>
                        <button type="button" class="df-icon" @click="removeMeal(mealIndex)" x-show="meals.length > 1" title="Remover refeição">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </div>
                <div class="df-foods">
                    <div class="df-cols">
                        <span>Alimento</span><span>Quantidade</span><span class="c-k" style="text-align:right;">Kcal</span><span class="c-p" style="text-align:right;">Prot (g)</span><span class="c-c" style="text-align:right;">Carb (g)</span><span class="c-g" style="text-align:right;">Gord (g)</span><span></span>
                    </div>
                    <template x-for="(food, foodIndex) in meal.foods" :key="food.id">
                        <div class="df-food-wrap">
                            <div class="df-food">
                                <div class="f-name"><span class="f-lbl">Alimento</span>
                                    <input type="text" class="df-in" :name="'meals[' + mealIndex + '][foods][' + foodIndex + '][name]'" x-model="food.name" @change="onName(food)" placeholder="Ex.: Arroz branco cozido" required maxlength="160">
                                </div>
                                <div class="f-qty"><span class="f-lbl">Quantidade</span>
                                    <input type="text" class="df-in" :name="'meals[' + mealIndex + '][foods][' + foodIndex + '][quantity]'" x-model="food.quantity" @input="onQuantity(food)" @change="onQuantityDone(food)" placeholder="Ex.: 150 g" required maxlength="80">
                                </div>
                                <div class="f-k"><span class="f-lbl">Kcal</span>
                                    <input type="text" inputmode="decimal" class="df-in num" :class="food._flash && 'flash'" :name="'meals[' + mealIndex + '][foods][' + foodIndex + '][calories]'" x-model="food.calories" @input="onKcal(food)" placeholder="—" maxlength="20">
                                </div>
                                <div><span class="f-lbl">Prot (g)</span>
                                    <input type="text" inputmode="decimal" class="df-in num" :class="food._flash && 'flash'" :name="'meals[' + mealIndex + '][foods][' + foodIndex + '][protein]'" x-model="food.protein" @input="onMacro(food)" placeholder="—" maxlength="20">
                                </div>
                                <div><span class="f-lbl">Carb (g)</span>
                                    <input type="text" inputmode="decimal" class="df-in num" :class="food._flash && 'flash'" :name="'meals[' + mealIndex + '][foods][' + foodIndex + '][carbs]'" x-model="food.carbs" @input="onMacro(food)" placeholder="—" maxlength="20">
                                </div>
                                <div><span class="f-lbl">Gord (g)</span>
                                    <input type="text" inputmode="decimal" class="df-in num" :class="food._flash && 'flash'" :name="'meals[' + mealIndex + '][foods][' + foodIndex + '][fat]'" x-model="food.fat" @input="onMacro(food)" placeholder="—" maxlength="20">
                                </div>
                                <div class="df-actions">
                                    <button type="button" class="df-icon calc" @click="estimate([food])" title="Calcular kcal e macros com IA">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    </button>
                                    <button type="button" class="df-icon" @click="removeFood(mealIndex, foodIndex)" x-show="meal.foods.length > 1" title="Remover alimento">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                            </div>
                            <div class="df-obs">
                                <input type="text" class="df-in" :name="'meals[' + mealIndex + '][foods][' + foodIndex + '][observation]'" x-model="food.observation" placeholder="Observação (preparo, substituição, horário...)">
                            </div>
                            <p class="df-status" :class="food._status" x-show="food._msg" x-text="food._msg"></p>
                        </div>
                    </template>
                    <button type="button" class="df-add" @click="addFood(mealIndex)">+ Adicionar alimento</button>
                    {{-- Refeições substitutas (opções para trocar a refeição). Ficam recolhidas e não entram no total do dia. --}}
                    <div class="df-subbar">
                        <button type="button" class="df-sub-toggle" x-show="meal.subs.length" @click="meal.subsOpen = !meal.subsOpen">
                            <svg :style="meal.subsOpen && 'transform:rotate(90deg)'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M9 5l7 7-7 7"/></svg>
                            <span x-text="(meal.subsOpen ? 'Ocultar' : 'Exibir') + ' (' + meal.subs.length + (meal.subs.length === 1 ? ' refeição substituta)' : ' refeições substitutas)')"></span>
                        </button>
                        <button type="button" class="df-add df-add-sub" @click="addSub(mealIndex)">+ Adicionar substituta</button>
                    </div>
                    <div x-show="meal.subsOpen && meal.subs.length" x-cloak>
                    <template x-for="(sub, subIndex) in meal.subs" :key="sub.id">
                    <div class="df-alt" :data-sub-id="sub.id">
                        <div class="df-sub-head">
                            <div>
                                <p class="df-sub-title" x-text="'Substituta ' + (subIndex + 1)"></p>
                                <p class="df-sub-hint">Opção para trocar esta refeição. Não entra no total do dia.</p>
                            </div>
                            <div class="df-totals">
                                <span class="t-k" x-text="fmt(foodsTotals(sub.foods).kcal) + ' kcal'"></span>
                                <span class="t-p" x-text="'P ' + fmt1(foodsTotals(sub.foods).p) + 'g'"></span>
                                <span class="t-c" x-text="'C ' + fmt1(foodsTotals(sub.foods).c) + 'g'"></span>
                                <span class="t-g" x-text="'G ' + fmt1(foodsTotals(sub.foods).f) + 'g'"></span>
                            </div>
                            <button type="button" class="df-icon" @click="meal.subs.splice(subIndex, 1)" title="Remover esta substituta">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                        <template x-for="(food, foodIndex) in sub.foods" :key="food.id">
                            <div class="df-food-wrap">
                                <div class="df-food">
                                    <div class="f-name"><span class="f-lbl">Alimento</span>
                                        <input type="text" class="df-in" :name="'meals[' + mealIndex + '][subs][' + subIndex + '][foods][' + foodIndex + '][name]'" x-model="food.name" @change="onName(food)" placeholder="Ex.: Macarrão cozido" required maxlength="160">
                                    </div>
                                    <div class="f-qty"><span class="f-lbl">Quantidade</span>
                                        <input type="text" class="df-in" :name="'meals[' + mealIndex + '][subs][' + subIndex + '][foods][' + foodIndex + '][quantity]'" x-model="food.quantity" @input="onQuantity(food)" @change="onQuantityDone(food)" placeholder="Ex.: 150 g" required maxlength="80">
                                    </div>
                                    <div class="f-k"><span class="f-lbl">Kcal</span>
                                        <input type="text" inputmode="decimal" class="df-in num" :class="food._flash && 'flash'" :name="'meals[' + mealIndex + '][subs][' + subIndex + '][foods][' + foodIndex + '][calories]'" x-model="food.calories" @input="onKcal(food)" placeholder="—" maxlength="20">
                                    </div>
                                    <div><span class="f-lbl">Prot (g)</span>
                                        <input type="text" inputmode="decimal" class="df-in num" :class="food._flash && 'flash'" :name="'meals[' + mealIndex + '][subs][' + subIndex + '][foods][' + foodIndex + '][protein]'" x-model="food.protein" @input="onMacro(food)" placeholder="—" maxlength="20">
                                    </div>
                                    <div><span class="f-lbl">Carb (g)</span>
                                        <input type="text" inputmode="decimal" class="df-in num" :class="food._flash && 'flash'" :name="'meals[' + mealIndex + '][subs][' + subIndex + '][foods][' + foodIndex + '][carbs]'" x-model="food.carbs" @input="onMacro(food)" placeholder="—" maxlength="20">
                                    </div>
                                    <div><span class="f-lbl">Gord (g)</span>
                                        <input type="text" inputmode="decimal" class="df-in num" :class="food._flash && 'flash'" :name="'meals[' + mealIndex + '][subs][' + subIndex + '][foods][' + foodIndex + '][fat]'" x-model="food.fat" @input="onMacro(food)" placeholder="—" maxlength="20">
                                    </div>
                                    <div class="df-actions">
                                        <button type="button" class="df-icon calc" @click="estimate([food])" title="Calcular kcal e macros com IA">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                        </button>
                                        <button type="button" class="df-icon" @click="sub.foods.splice(foodIndex, 1)" x-show="sub.foods.length > 1" title="Remover alimento">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                </div>
                                <div class="df-obs">
                                    <input type="text" class="df-in" :name="'meals[' + mealIndex + '][subs][' + subIndex + '][foods][' + foodIndex + '][observation]'" x-model="food.observation" placeholder="Observação (preparo, substituição, horário...)">
                                </div>
                                <p class="df-status" :class="food._status" x-show="food._msg" x-text="food._msg"></p>
                            </div>
                        </template>
                        <button type="button" class="df-add" @click="sub.foods.push(thisDefaultFood(Date.now()))">+ Adicionar alimento</button>
                    </div>
                    </template>
                    </div>
                </div>
                </div>
            </section>
        </template>

        <div>
            <button type="button" class="apx-btn apx-btn-line" @click="addMeal()">+ Adicionar refeição</button>
        </div>

        <div class="df-sum">
            <div class="df-sum-k">
                <span>Total do dia</span>
                <b x-text="fmt(totals().kcal) + ' kcal'"></b>
                <span x-show="initialKcal" x-text="'Meta: ' + fmt(Number(initialKcal)) + ' kcal'"></span>
            </div>
            <div class="df-sum-m">
                <div><small>Proteína</small><b style="color:#fb7185;" x-text="fmt1(totals().p) + 'g'"></b><small x-text="split().p + '%' + perKg(totals().p)"></small></div>
                <div><small>Carboidrato</small><b style="color:#60a5fa;" x-text="fmt1(totals().c) + 'g'"></b><small x-text="split().c + '%' + perKg(totals().c)"></small></div>
                <div><small>Gordura</small><b style="color:#34d399;" x-text="fmt1(totals().f) + 'g'"></b><small x-text="split().f + '%' + perKg(totals().f)"></small></div>
            </div>
            <div class="df-ring" :style="{ background: ringBg() }" title="Divisão das calorias: proteína, carboidrato e gordura"></div>
            <span class="df-warn" x-show="targetWarning()" x-text="targetWarning()"></span>
            <button type="submit" class="apx-btn apx-btn-primary" @click="openIncompleteSubs()">{{ $isEdit ? 'Salvar alterações' : 'Salvar dieta' }}</button>
        </div>
    </form>
</div>

<script>
function dietForm(initialMeals, initialState, generateAiUrl, csrfToken, canUseDietAi, goalOptions, studentAnamnesisSeed, anamnesisPdfBaseUrl, studentContactMap, anamnesisShareLinkMap, estimateUrl, saveAnamnesisUrl, dietId) {
    const nowBase = Date.now();

    return {
        canUseDietAi: !!canUseDietAi,
        goalOptions: Array.isArray(goalOptions) ? goalOptions : [],
        studentAnamnesisSeed: (studentAnamnesisSeed && typeof studentAnamnesisSeed === 'object') ? studentAnamnesisSeed : {},
        anamnesisPdfBaseUrl: typeof anamnesisPdfBaseUrl === 'string' ? anamnesisPdfBaseUrl : '',
        studentContactMap: (studentContactMap && typeof studentContactMap === 'object') ? studentContactMap : {},
        anamnesisShareLinkMap: (anamnesisShareLinkMap && typeof anamnesisShareLinkMap === 'object') ? anamnesisShareLinkMap : {},
        generateAiUrl,
        csrfToken,
        generatingAi: false,
        estimateUrl,
        calculating: false,
        dragArm: null, dragFrom: null, dragOver: null, copiedId: null,
        calcError: '',
        aiError: '',
        aiSuccess: '',
        saveAnamnesisUrl,
        dietId: dietId || null,
        savingAnamnesis: false,
        anamnesisError: '',
        anamnesisSaved: '',

        studentId: initialState?.student_id ? String(initialState.student_id) : '',
        planName: initialState?.name || '',
        goal: initialState?.goal || '',
        goalSelect: '',
        goalCustom: '',
        initialKcal: initialState?.initial_kcal || '',
        aiNotes: '',
        weekdays: Array.isArray(initialState?.weekdays) ? initialState.weekdays.map(String) : [],
        anamnesis: thisNormalizeAnamnesis(initialState?.anamnesis || {}),

        meals: Array.isArray(initialMeals) && initialMeals.length
            ? initialMeals.map((meal, mealIndex) => thisNormalizeMeal(meal, mealIndex, nowBase))
            : [thisDefaultMeal(nowBase)],

        init() {
            // Tela aberta já com o aluno: aproveita o objetivo e as kcal da anamnese, como ao escolher o aluno na lista.
            this.initialKcal = this.initialKcal || this.anamnesis.kcal_day;
            this.applyGoal(this.goal || this.anamnesis.main_goal);
            this.syncAnamnesisGoalAndKcal();
            this.$watch('studentId', (value) => this.applyStudentAnamnesisSeed(value));
        },

        syncGoalValue() {
            if (!this.canUseDietAi) {
                this.syncAnamnesisGoalAndKcal();
                return;
            }

            if (this.goalSelect === '__custom__') {
                this.goal = this.goalCustom || '';
                this.syncAnamnesisGoalAndKcal();
                return;
            }

            this.goal = this.goalSelect || '';
            this.goalCustom = '';
            this.syncAnamnesisGoalAndKcal();
        },

        applyGoal(value) {
            this.goal = value || '';
            if (!this.canUseDietAi) {
                this.syncAnamnesisGoalAndKcal();
                return;
            }

            if (!this.goal) {
                this.goalSelect = '';
                this.goalCustom = '';
                this.syncAnamnesisGoalAndKcal();
                return;
            }

            if (this.goalOptions.includes(this.goal)) {
                this.goalSelect = this.goal;
                this.goalCustom = '';
                this.syncAnamnesisGoalAndKcal();
                return;
            }

            this.goalSelect = '__custom__';
            this.goalCustom = this.goal;
            this.syncAnamnesisGoalAndKcal();
        },

        syncAnamnesisGoalAndKcal() {
            this.anamnesis.main_goal = this.goal || '';
            this.anamnesis.kcal_day = this.initialKcal ? String(this.initialKcal) : '';
        },

        applyStudentAnamnesisSeed(studentId) {
            const key = studentId ? String(studentId) : '';
            const seed = key && this.studentAnamnesisSeed[key] ? this.studentAnamnesisSeed[key] : null;

            if (!seed) {
                this.anamnesis = thisNormalizeAnamnesis({
                    main_goal: this.goal || '',
                    kcal_day: this.initialKcal || '',
                });
                return;
            }

            this.anamnesis = thisNormalizeAnamnesis(seed);

            if (!this.goal && this.anamnesis.main_goal) {
                this.applyGoal(this.anamnesis.main_goal);
            } else {
                this.syncAnamnesisGoalAndKcal();
            }

            if (!this.initialKcal && this.anamnesis.kcal_day) {
                this.initialKcal = this.anamnesis.kcal_day;
            }
        },

        canDownloadAnamnesisPdf() {
            return !!this.studentId && !!this.anamnesisPdfBaseUrl;
        },

        anamnesisPdfHref() {
            if (!this.canDownloadAnamnesisPdf()) {
                return '';
            }

            return this.anamnesisPdfBaseUrl + '?student_id=' + encodeURIComponent(this.studentId);
        },

        downloadAnamnesisPdf() {
            const href = this.anamnesisPdfHref();
            if (!href) {
                window.alert('Selecione um aluno para baixar o PDF da anamnese.');
                return;
            }
            window.open(href, '_blank');
        },

        studentAnamnesisShareLink() {
            const key = this.studentId ? String(this.studentId) : '';
            return key && this.anamnesisShareLinkMap[key]
                ? String(this.anamnesisShareLinkMap[key])
                : '';
        },

        canCopyAnamnesisLink() {
            return this.studentAnamnesisShareLink() !== '';
        },

        async copyAnamnesisLink() {
            const link = this.studentAnamnesisShareLink();
            if (!link) {
                window.alert('Selecione um aluno para copiar o link da anamnese.');
                return;
            }

            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(link);
                } else {
                    throw new Error('Clipboard indisponivel');
                }
                window.alert('Link da anamnese copiado com sucesso.');
            } catch (error) {
                window.prompt('Copie o link da anamnese:', link);
            }
        },

        selectedStudentContact() {
            const key = this.studentId ? String(this.studentId) : '';
            return key && this.studentContactMap[key] ? this.studentContactMap[key] : null;
        },

        normalizeWhatsappPhone(rawPhone) {
            const digits = String(rawPhone || '').replace(/\D/g, '');
            if (!digits) {
                return '';
            }

            if (digits.startsWith('55') && digits.length >= 12) {
                return digits;
            }

            if (digits.length === 10 || digits.length === 11) {
                return '55' + digits;
            }

            return digits.length >= 12 ? digits : '';
        },

        studentWhatsappHref() {
            const contact = this.selectedStudentContact();
            if (!contact) {
                return '';
            }

            const phone = this.normalizeWhatsappPhone(contact.phone || '');
            if (!phone) {
                return '';
            }

            const studentName = String(contact.name || 'aluno').trim();
            const shareLink = this.studentAnamnesisShareLink();
            const message = shareLink
                ? 'Oi ' + studentName + ', tudo bem? Por favor, preencha este link da anamnese nutricional e me envie quando concluir: ' + shareLink
                : 'Oi ' + studentName + ', tudo bem? Vou te enviar o PDF da anamnese nutricional para voce responder e me devolver preenchido.';
            return 'https://wa.me/' + phone + '?text=' + encodeURIComponent(message);
        },

        canOpenStudentWhatsapp() {
            return this.studentWhatsappHref() !== '';
        },

        openStudentWhatsapp() {
            if (!this.studentId) {
                window.alert('Selecione um aluno para abrir o WhatsApp.');
                return;
            }

            const href = this.studentWhatsappHref();
            if (!href) {
                window.alert('Este aluno nao possui telefone valido para WhatsApp.');
                return;
            }

            window.open(href, '_blank');
        },

        async generateWithAi() {
            if (!this.canUseDietAi) {
                return;
            }

            this.aiError = '';
            this.aiSuccess = '';

            if (!this.studentId) {
                this.aiError = 'Selecione um aluno antes de gerar com IA.';
                return;
            }

            this.syncGoalValue();
            this.syncAnamnesisGoalAndKcal();
            this.generatingAi = true;

            try {
                const response = await fetch(this.generateAiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify({
                        student_id: this.studentId,
                        goal: this.goal,
                        initial_kcal: this.initialKcal,
                        notes: this.aiNotes,
                        weekdays: this.weekdays.map(Number),
                        anamnesis: this.anamnesis,
                    }),
                });

                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(data.message || 'Nao foi possivel gerar dieta com IA.');
                }

                if (data.name) this.planName = data.name;
                if (data.goal) this.applyGoal(data.goal);
                if (data.daily_kcal_target) this.initialKcal = String(data.daily_kcal_target);
                this.syncAnamnesisGoalAndKcal();

                if (Array.isArray(data.meals) && data.meals.length) {
                    const base = Date.now();
                    this.meals = data.meals.map((meal, index) => thisNormalizeMeal(meal, index, base));
                }

                this.aiSuccess = 'Dieta gerada com IA. Revise e ajuste antes de salvar.';
            } catch (error) {
                this.aiError = error?.message || 'Nao foi possivel gerar dieta com IA.';
            } finally {
                this.generatingAi = false;
            }
        },

        async saveAnamnesis() {
            this.anamnesisError = '';
            this.anamnesisSaved = '';

            if (!this.studentId) {
                this.anamnesisError = 'Selecione um aluno antes de salvar a anamnese.';
                return;
            }

            this.syncGoalValue();
            this.syncAnamnesisGoalAndKcal();
            this.savingAnamnesis = true;

            try {
                const response = await fetch(this.saveAnamnesisUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify({
                        student_id: this.studentId,
                        diet_id: this.dietId,
                        goal: this.goal,
                        initial_kcal: this.initialKcal || null,
                        anamnesis: this.anamnesis,
                    }),
                });

                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    const firstError = data.errors ? Object.values(data.errors)[0] : null;
                    throw new Error((Array.isArray(firstError) ? firstError[0] : null) || data.message || 'Nao foi possivel salvar a anamnese.');
                }

                if (data.anamnesis) {
                    this.studentAnamnesisSeed[String(this.studentId)] = data.anamnesis;
                }
                this.anamnesisSaved = 'Anamnese salva. Ela aparece na dieta deste aluno.';
            } catch (error) {
                this.anamnesisError = error?.message || 'Nao foi possivel salvar a anamnese.';
            } finally {
                this.savingAnamnesis = false;
            }
        },

        addMeal() {
            this.meals.push(thisDefaultMeal(Date.now()));
        },

        removeMeal(index) {
            this.meals.splice(index, 1);
        },

        // Muda a refeição de lugar (setas ou arrastar pelo pontilhado).
        moveMeal(from, to) {
            if (from === to || to < 0 || to >= this.meals.length) return;
            const [meal] = this.meals.splice(from, 1);
            this.meals.splice(to, 0, meal);
        },

        dropMeal(to) {
            const from = this.dragFrom;
            this.dragFrom = null; this.dragOver = null; this.dragArm = null;
            if (from === null) return;
            this.moveMeal(from, to);
        },

        // Copia a refeição logo abaixo da original e deixa o nome pronto para trocar (ex.: Almoço -> Janta).
        duplicateMeal(index) {
            const src = this.meals[index];
            const seed = Date.now();
            const cloneFood = (f, i) => ({
                ...f,
                id: seed + i + 1 + Math.random(),
                _base: f._base ? { ...f._base } : null,
                _status: '', _msg: '', _flash: false,
            });
            const copy = {
                id: seed + Math.random(),
                name: (src.name || '').trim() ? src.name.trim() + ' (cópia)' : '',
                time: '',
                foods: src.foods.map(cloneFood),
                subs: (src.subs || []).map((sub, k) => ({ id: seed + 500 + k + Math.random(), foods: sub.foods.map((f, i) => cloneFood(f, 100 * (k + 1) + i)) })),
                subsOpen: !!src.subsOpen,
            };
            this.meals.splice(index + 1, 0, copy);
            this.copiedId = copy.id;
            setTimeout(() => { if (this.copiedId === copy.id) this.copiedId = null; }, 1700);
            this.$nextTick(() => {
                const el = this.$root.querySelector('[data-meal-id="' + copy.id + '"]');
                if (!el) return;
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                const input = el.querySelector('.df-meal-name');
                if (input) { input.focus({ preventScroll: true }); input.select(); }
            });
        },

        addFood(mealIndex) {
            this.meals[mealIndex].foods.push(thisDefaultFood(Date.now()));
        },

        removeFood(mealIndex, foodIndex) {
            this.meals[mealIndex].foods.splice(foodIndex, 1);
        },

        // ---------- kcal e macros ----------
        // Regra: mudou a QUANTIDADE -> tudo escala na mesma proporção.
        // Mudou um MACRO -> kcal = P*4 + C*4 + G*9. Mudou as KCAL -> macros escalam junto.
        // Trocou o ALIMENTO -> calcula de novo com a IA (tabela TACO).
        onQuantity(food) {
            const b = food._base;
            const amt = dfAmount(food.quantity);
            if (!b || !b.amt || !amt || !(b.kcal || b.p || b.c || b.f)) return;
            const r = amt / b.amt;
            food.calories = b.kcal ? String(Math.round(b.kcal * r)) : food.calories;
            if (b.p !== null) food.protein = dfOut(b.p * r);
            if (b.c !== null) food.carbs = dfOut(b.c * r);
            if (b.f !== null) food.fat = dfOut(b.f * r);
            this.flash(food, 'auto', 'Ajustado para ' + food.quantity.trim() + '.');
        },
        onQuantityDone(food) {
            const hasValues = dfNum(food.calories) || dfNum(food.protein) || dfNum(food.carbs) || dfNum(food.fat);
            if (!hasValues && (food.name || '').trim()) this.estimate([food]);
        },
        onMacro(food) {
            const p = dfNum(food.protein), c = dfNum(food.carbs), f = dfNum(food.fat);
            if (p === null && c === null && f === null) return;
            food.calories = String(Math.round(4 * (p || 0) + 4 * (c || 0) + 9 * (f || 0)));
            dfRebase(food);
            food._msg = ''; food._status = '';
        },
        onKcal(food) {
            const k = dfNum(food.calories);
            const b = food._base;
            const oldMacroKcal = b ? 4 * (b.p || 0) + 4 * (b.c || 0) + 9 * (b.f || 0) : 0;
            if (k && oldMacroKcal > 0 && b.kcal) {
                const r = k / b.kcal;
                if (b.p !== null) food.protein = dfOut(b.p * r);
                if (b.c !== null) food.carbs = dfOut(b.c * r);
                if (b.f !== null) food.fat = dfOut(b.f * r);
            }
            dfRebase(food);
        },
        onName(food) {
            const name = (food.name || '').trim();
            if (!name || name === food._lastName) return;
            food._lastName = name;
            if ((food.quantity || '').trim()) this.estimate([food]);
            else { food._status = 'calc'; food._msg = 'Informe a quantidade para calcular as kcal e os macros.'; }
        },
        flash(food, status, msg) {
            food._status = status; food._msg = msg; food._flash = true;
            clearTimeout(food._t);
            food._t = setTimeout(() => { food._flash = false; if (food._status === 'auto') food._msg = ''; }, 2500);
        },
        missingFoods() {
            return this.meals.flatMap(m => m.foods.concat(...(m.subs || []).map(sub => sub.foods))).filter(f => (f.name || '').trim() && (f.quantity || '').trim()
                && (dfNum(f.calories) === null || (dfNum(f.protein) === null && dfNum(f.carbs) === null && dfNum(f.fat) === null)));
        },
        missingCount() { return this.missingFoods().length; },
        async calcMissing() {
            const list = this.missingFoods();
            for (let i = 0; i < list.length; i += 40) await this.estimate(list.slice(i, i + 40));
        },
        async estimate(foods) {
            foods = foods.filter(f => (f.name || '').trim());
            if (!foods.length) return;
            this.calcError = '';
            this.calculating = true;
            foods.forEach(f => { f._status = 'calc'; f._msg = 'Calculando kcal e macros...'; });
            try {
                const res = await fetch(this.estimateUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
                    body: JSON.stringify({ foods: foods.map(f => ({ name: f.name.trim(), quantity: (f.quantity || '').trim() })) }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.message || (res.status === 429 ? 'Muitos cálculos seguidos. Espere 1 minuto.' : 'Não consegui calcular agora.'));
                (data.foods || []).forEach((v, i) => {
                    const f = foods[i];
                    if (!f || !v) return;
                    f.calories = v.calories ? String(v.calories) : '';
                    f.protein = v.protein === null || v.protein === undefined ? '' : dfOut(v.protein);
                    f.carbs = v.carbs === null || v.carbs === undefined ? '' : dfOut(v.carbs);
                    f.fat = v.fat === null || v.fat === undefined ? '' : dfOut(v.fat);
                    f._lastName = f.name.trim();
                    dfRebase(f);
                    this.flash(f, 'auto', 'Calculado pela tabela TACO (confira).');
                });
            } catch (e) {
                this.calcError = e.message;
                foods.forEach(f => { f._status = 'err'; f._msg = e.message + ' Você também pode digitar os valores.'; });
            } finally {
                this.calculating = false;
            }
        },
        mealTotals(meal) { return this.foodsTotals(meal.foods); },
        // Antes de salvar: abre as substitutas com alimento sem nome/quantidade, para o navegador mostrar o campo.
        openIncompleteSubs() {
            this.meals.forEach(m => { if ((m.subs || []).some(sub => sub.foods.some(f => !(f.name || '').trim() || !(f.quantity || '').trim()))) m.subsOpen = true; });
        },
        // Nova refeição substituta (já com uma linha de alimento) e deixa a lista aberta.
        addSub(mealIndex) {
            const meal = this.meals[mealIndex];
            const sub = { id: Date.now() + Math.random(), foods: [thisDefaultFood(Date.now())] };
            meal.subs.push(sub);
            meal.subsOpen = true;
            this.$nextTick(() => {
                const el = this.$root.querySelector('[data-sub-id="' + sub.id + '"]');
                if (el) { el.scrollIntoView({ behavior: 'smooth', block: 'center' }); const i = el.querySelector('input'); if (i) i.focus({ preventScroll: true }); }
            });
        },
        foodsTotals(list) {
            return (list || []).reduce((t, f) => ({
                kcal: t.kcal + (dfNum(f.calories) || 0), p: t.p + (dfNum(f.protein) || 0),
                c: t.c + (dfNum(f.carbs) || 0), f: t.f + (dfNum(f.fat) || 0),
            }), { kcal: 0, p: 0, c: 0, f: 0 });
        },
        totals() {
            return this.meals.reduce((t, m) => { const x = this.mealTotals(m); return { kcal: t.kcal + x.kcal, p: t.p + x.p, c: t.c + x.c, f: t.f + x.f }; }, { kcal: 0, p: 0, c: 0, f: 0 });
        },
        split() {
            const t = this.totals(); const kp = 4 * t.p, kc = 4 * t.c, kf = 9 * t.f, s = kp + kc + kf;
            if (!s) return { p: 0, c: 0, f: 0 };
            return { p: Math.round(kp / s * 100), c: Math.round(kc / s * 100), f: Math.round(kf / s * 100) };
        },
        // Círculo (rosca) com a divisão das calorias: proteína, carboidrato e gordura.
        ringBg() {
            const s = this.split(), tot = s.p + s.c + s.f;
            if (!tot) return 'rgba(255,255,255,.1)';
            const a = s.p / tot * 100, b = a + s.c / tot * 100;
            return 'conic-gradient(#f43f5e 0 ' + a + '%, #3b82f6 ' + a + '% ' + b + '%, #10b981 ' + b + '% 100%)';
        },
        perKg(grams) {
            const w = dfNum(this.anamnesis && this.anamnesis.weight_kg);
            return w ? ' · ' + (grams / w).toFixed(1).replace('.', ',') + ' g/kg' : '';
        },
        targetWarning() {
            const goal = dfNum(this.initialKcal), k = this.totals().kcal;
            if (!goal || !k) return '';
            const diff = Math.round(k - goal);
            if (Math.abs(diff) <= goal * 0.05) return '';
            return (diff > 0 ? diff + ' kcal acima' : Math.abs(diff) + ' kcal abaixo') + ' da meta';
        },
        fmt(v) { return new Intl.NumberFormat('pt-BR', { maximumFractionDigits: 0 }).format(Math.round(v || 0)); },
        fmt1(v) { return new Intl.NumberFormat('pt-BR', { maximumFractionDigits: 1 }).format(Math.round((v || 0) * 10) / 10); },
    };
}

function thisDefaultFood(seed) {
    return {
        id: seed + Math.random(),
        name: '',
        quantity: '',
        calories: '',
        protein: '',
        carbs: '',
        fat: '',
        observation: '',
        _base: null, _status: '', _msg: '', _flash: false, _lastName: '',
    };
}

function thisDefaultMeal(seed) {
    return {
        id: seed + Math.random(),
        name: '',
        time: '',
        foods: [thisDefaultFood(seed + 1)],
        subs: [],
        subsOpen: false,
    };
}

function thisNormalizeMeal(meal, index, seed) {
    const time = typeof meal?.time === 'string' && /^\d{2}:\d{2}$/.test(meal.time) ? meal.time : '';
    const mapFood = (food, foodIndex) => ({
            id: seed + index + foodIndex + Math.random(),
            name: food?.name || '',
            quantity: food?.quantity || '',
            calories: food?.calories ? String(food.calories) : '',
            protein: food?.protein === null || food?.protein === undefined || food?.protein === '' ? '' : dfOut(dfNum(food.protein) ?? 0),
            carbs: food?.carbs === null || food?.carbs === undefined || food?.carbs === '' ? '' : dfOut(dfNum(food.carbs) ?? 0),
            fat: food?.fat === null || food?.fat === undefined || food?.fat === '' ? '' : dfOut(dfNum(food.fat) ?? 0),
            observation: food?.observation || '',
            _base: null, _status: '', _msg: '', _flash: false, _lastName: food?.name || '',
        });
    const foods = Array.isArray(meal?.foods) && meal.foods.length
        ? meal.foods.map(mapFood).map(f => { dfRebase(f); return f; })
        : [thisDefaultFood(seed + index + 10)];
    const subs = Array.isArray(meal?.subs)
        ? meal.subs.filter(sub => Array.isArray(sub?.foods) && sub.foods.length).map((sub, k) => ({
            id: seed + index + 500 + k + Math.random(),
            foods: sub.foods.map((f, i) => mapFood(f, 100 * (k + 1) + i)).map(f => { dfRebase(f); return f; }),
        }))
        : [];

    return {
        id: seed + index + Math.random(),
        name: meal?.name || '',
        time,
        foods,
        subs,
        subsOpen: false,
    };
}

function thisNormalizeAnamnesis(data) {
    const toArray = (value) => Array.isArray(value)
        ? value.map((item) => String(item).trim()).filter(Boolean)
        : [];

    const toStringValue = (value) => value === null || value === undefined ? '' : String(value);

    return {
        main_goal: toStringValue(data.main_goal || ''),
        weight_kg: toStringValue(data.weight_kg || ''),
        height_cm: toStringValue(data.height_cm || ''),
        target_weight_kg: toStringValue(data.target_weight_kg || ''),
        diagnosed_conditions: toArray(data.diagnosed_conditions),
        diagnosed_conditions_other: toStringValue(data.diagnosed_conditions_other || ''),
        continuous_medication: toStringValue(data.continuous_medication || ''),
        food_restrictions: toArray(data.food_restrictions),
        food_restrictions_other: toStringValue(data.food_restrictions_other || ''),
        food_allergies: toArray(data.food_allergies),
        food_allergies_other: toStringValue(data.food_allergies_other || ''),
        meals_per_day: toStringValue(data.meals_per_day || ''),
        water_liters_per_day: toStringValue(data.water_liters_per_day || ''),
        eats_out_frequency: toStringValue(data.eats_out_frequency || ''),
        alcohol_frequency: toStringValue(data.alcohol_frequency || ''),
        disliked_foods: toStringValue(data.disliked_foods || ''),
        favorite_foods: toStringValue(data.favorite_foods || ''),
        food_style: toStringValue(data.food_style || ''),
        food_style_other: toStringValue(data.food_style_other || ''),
        training_period: toStringValue(data.training_period || ''),
        pre_workout_meal: toStringValue(data.pre_workout_meal || ''),
        post_workout_meal: toStringValue(data.post_workout_meal || ''),
        emotional_eating: toStringValue(data.emotional_eating || ''),
        diet_history: toStringValue(data.diet_history || ''),
        most_hungry_time: toStringValue(data.most_hungry_time || ''),
        least_hungry_time: toStringValue(data.least_hungry_time || ''),
        kcal_day: toStringValue(data.kcal_day || ''),
        sex: toStringValue(data.sex || ''),
        age: toStringValue(data.age || ''),
        body_measures: toStringValue(data.body_measures || ''),
        pregnancy: toStringValue(data.pregnancy || ''),
        injuries: toStringValue(data.injuries || ''),
        supplements: toStringValue(data.supplements || ''),
        daily_activity: toStringValue(data.daily_activity || ''),
        wake_time: toStringValue(data.wake_time || ''),
        sleep_time: toStringValue(data.sleep_time || ''),
        usual_day_meals: toStringValue(data.usual_day_meals || ''),
        trains_now: toStringValue(data.trains_now || ''),
        training_level: toStringValue(data.training_level || ''),
        training_days_per_week: toStringValue(data.training_days_per_week || ''),
        training_duration: toStringValue(data.training_duration || ''),
        training_types_other: toStringValue(data.training_types_other || ''),
        training_place: toStringValue(data.training_place || ''),
        extra_notes: toStringValue(data.extra_notes || ''),
        training_types: toArray(data.training_types),
    };
}
// Número de um campo: "1.200" -> 1200, "12,5" -> 12.5, vazio -> null
function dfNum(v) {
    if (v === null || v === undefined) return null;
    const m = String(v).match(/\d[\d.,]*/);
    if (!m) return null;
    let n = m[0].replace(/[.,]$/, '');
    n = /^\d{1,3}(\.\d{3})+$/.test(n) ? n.replace(/\./g, '') : n.replace(',', '.');
    const x = parseFloat(n);
    return Number.isFinite(x) ? x : null;
}
// Quantidade: "150 g" -> 150, "1/2 unidade" -> 0.5, "1 e 1/2" -> 1.5, "2,5 colheres" -> 2.5
function dfAmount(q) {
    const s = String(q || '').replace('½', '1/2').replace('¼', '1/4');
    const mixed = s.match(/(\d+)\s*(?:e\s+)?(\d+)\s*\/\s*(\d+)/);
    if (mixed && Number(mixed[3])) return Number(mixed[1]) + Number(mixed[2]) / Number(mixed[3]);
    const frac = s.match(/(\d+)\s*\/\s*(\d+)/);
    if (frac && Number(frac[2])) return Number(frac[1]) / Number(frac[2]);
    const n = s.match(/\d+(?:[.,]\d+)?/);
    return n ? parseFloat(n[0].replace(',', '.')) : null;
}
function dfOut(v) { return String(Math.round(v * 10) / 10).replace('.', ','); }
// Guarda a "referência" do alimento: valores para a quantidade atual.
function dfRebase(food) {
    food._base = { amt: dfAmount(food.quantity), kcal: dfNum(food.calories), p: dfNum(food.protein), c: dfNum(food.carbs), f: dfNum(food.fat) };
}
</script>
@endsection
