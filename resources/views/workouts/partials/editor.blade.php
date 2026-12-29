{{--
    Editor de treino no estilo Next Fit (usado em criar e editar).
    Sessões em abas; cada sessão tem blocos de exercícios. Um bloco com 2+ exercícios é um conjugado (bi-set, tri-set...).
    Variáveis: $workout (só na edição), $students, $selectedStudentId (criação), $catalogExercises, $importSessions.
    $aiReview (opcional): usado na tela de resultado da Avaliação com IA — action, hidden, student_name, plan_name, sessions, submit, pdf_action.
--}}
@php
    $isEdit = isset($workout) && $workout;

    $normalize = function ($ex) {
        $ex = is_array($ex) ? $ex : $ex->toArray();
        $video = $ex['video_url'] ?? '';
        return [
            'id' => (string) ($ex['id'] ?? ''),
            'name' => (string) ($ex['name'] ?? ''),
            'video_url' => (string) $video,
            'custom_exercise' => isset($ex['custom_exercise']) ? (int) (bool) $ex['custom_exercise'] : (($ex['name'] ?? '') !== '' && ! $video ? 1 : 0),
            'sets' => (string) ($ex['sets'] ?? ''),
            'exercise_type' => ($ex['exercise_type'] ?? 'reps') === 'seconds' ? 'seconds' : 'reps',
            'reps' => (string) ($ex['reps'] ?? ''),
            'load' => (string) ($ex['load'] ?? ''),
            'group_key' => (string) ($ex['group_key'] ?? ''),
            'rest' => preg_replace('/\D/', '', (string) ($ex['rest_time'] ?? '')),
            'observation' => (string) ($ex['observation'] ?? ''),
        ];
    };

    if (is_array(old('days'))) {
        $initialSessions = collect(old('days'))->values()->map(fn ($d) => [
            'id' => (string) ($d['id'] ?? ''),
            'name' => (string) ($d['name'] ?? ''),
            'exercises' => collect($d['exercises'] ?? [])->values()->map($normalize)->all(),
        ])->all();
    } elseif (isset($aiReview)) {
        $initialSessions = collect($aiReview['sessions'] ?? [])->values()->map(fn ($d) => [
            'name' => (string) ($d['name'] ?? ''),
            'exercises' => collect($d['exercises'] ?? [])->values()->map($normalize)->all(),
        ])->all();
    } elseif ($isEdit) {
        $initialSessions = $workout->days->sortBy('order')->values()->map(fn ($d) => [
            'id' => (string) $d->id,
            'name' => $d->name,
            'exercises' => $d->exercises->sortBy('order')->values()->map($normalize)->all(),
        ])->all();
    } else {
        $initialSessions = [['name' => 'Treino A', 'exercises' => []]];
    }

    $editorData = [
        'isEdit' => (bool) $isEdit,
        'sessions' => $initialSessions,
        'logged' => $loggedExercises ?? [], // exercícios com anotações do aluno, para avisar antes de apagar
        'catalog' => $catalogExercises ?? [],
        'imports' => $importSessions ?? [],
        // Biblioteca > Meus vídeos: só no criar/editar treino do personal (não na revisão da IA)
        'myVideos' => ! isset($aiReview) && auth()->user()?->role === 'personal'
            ? \App\Models\PersonalVideo::where('user_id', auth()->id())->latest()->get()->map->toItem()->values()->all()
            : null,
    ];
    $selectedStudent = old('student_id', $selectedStudentId ?? null);
@endphp

<style>
    .wk { max-width: 1120px; margin: 0 auto; padding: 24px 0 48px; display: flex; flex-direction: column; gap: 20px; }
    .wk-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; }
    .wk-title { margin-top: 6px; font-size: 28px; font-weight: 800; color: #0b0b12; }
    .wk-sub { margin-top: 4px; font-size: 14px; color: #6b6b80; }
    .wk-card { background: #fff; border: 1px solid #ececf3; border-radius: 16px; box-shadow: 0 8px 26px rgba(17, 17, 34, .05); }
    .wk-card-pad { padding: 22px 24px; }
    .wk-grid { display: grid; gap: 16px; grid-template-columns: 1fr; }
    @media (min-width: 768px) { .wk-grid { grid-template-columns: 1fr 1fr; } .wk-span2 { grid-column: span 2; } }

    .wk-sess-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 20px 24px 0; }
    .wk-sess-title { font-size: 17px; font-weight: 700; color: #33334a; }
    .wk-link { display: inline-flex; align-items: center; gap: 7px; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; color: #7c3aed; padding: 8px 10px; border-radius: 9px; transition: background .15s; }
    .wk-link:hover { background: rgba(139, 92, 246, .08); }
    .wk-link svg { width: 18px; height: 18px; }
    .wk-link.is-on { background: rgba(139, 92, 246, .12); }
    .wk-link.danger { color: #e11d48; }
    .wk-link.danger:hover { background: rgba(225, 29, 72, .07); }

    .wk-tabs { display: flex; align-items: flex-end; gap: 4px; overflow-x: auto; padding: 0 24px; border-bottom: 1px solid #ececf3; margin-top: 14px; }
    .wk-tab { position: relative; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; padding: 12px 14px; font-size: 13px; font-weight: 500; text-transform: uppercase; color: #6b6b80; }
    .wk-tab button { font: inherit; color: inherit; text-transform: inherit; letter-spacing: inherit; }
    .wk-tab:hover { color: #0b0b12; }
    .wk-tab.is-on { color: #7c3aed; font-weight: 700; }
    .wk-tab.is-on::after { content: ""; position: absolute; left: 8px; right: 8px; bottom: -1px; height: 3px; border-radius: 3px 3px 0 0; background: var(--apx-grad); }
    .wk-tab .wk-move { width: 22px; height: 22px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; background: #f3f3f8; color: #55556a; }
    .wk-tab .wk-move:hover { background: #e9e5ff; color: #7c3aed; }
    .wk-tab-add { color: #55556a; }

    .wk-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 18px 24px; }
    .wk-toolbar-l, .wk-toolbar-r { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .wk-btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; border-radius: 10px; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; }
    .wk-btn svg { width: 18px; height: 18px; }
    .wk-btn-fill { color: #fff; background: var(--apx-grad); box-shadow: 0 6px 18px rgba(99, 102, 241, .3); }
    .wk-btn-fill:hover { box-shadow: 0 8px 24px rgba(139, 92, 246, .45); }
    .wk-btn-line { color: #7c3aed; background: #fff; border: 1.5px solid #c4b5fd; }
    .wk-btn-line:hover { border-color: #8b5cf6; background: #faf8ff; }

    .wk-rename { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin: 0 24px 4px; padding: 12px 14px; border-radius: 12px; background: #faf8ff; border: 1px solid #e9e5ff; }
    .wk-rename .apx-input { max-width: 360px; }

    .wk-blocks { display: flex; flex-direction: column; gap: 14px; padding: 0 24px 24px; }
    .wk-block { position: relative; display: flex; border: 1px solid #e6e6ef; border-radius: 12px; background: #fff; }
    .wk-block.menu-open { z-index: 20; }
    .wk-bar { width: 40px; flex-shrink: 0; border-radius: 11px 0 0 11px; display: flex; flex-direction: column; align-items: center; justify-content: space-between; padding: 8px 0; color: #fff; background: linear-gradient(180deg, #22d3ee, #6366f1 55%, #a855f7); }
    .wk-bar button { width: 30px; height: 30px; border-radius: 8px; display: flex; align-items: center; justify-content: center; }
    .wk-bar button:hover:not(:disabled) { background: rgba(255, 255, 255, .2); }
    .wk-bar button:disabled { opacity: .35; cursor: default; }
    .wk-bar-label { writing-mode: vertical-rl; transform: rotate(180deg); font-size: 12px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
    .wk-items { flex: 1; min-width: 0; padding: 10px; display: flex; flex-direction: column; gap: 8px; }

    .wk-ex { position: relative; background: #f6f6fa; border-radius: 10px; padding: 12px 14px; display: grid; gap: 12px 16px; grid-template-columns: 1fr; }
    @media (min-width: 900px) {
        .wk-ex { grid-template-columns: minmax(0, 2.4fr) minmax(90px, .7fr) minmax(140px, 1fr) 32px; }
        .wk-ex-row2 { grid-column: 1 / -1; display: grid; gap: 12px 16px; grid-template-columns: minmax(110px, .9fr) minmax(110px, .9fr) minmax(110px, .8fr) minmax(0, 2fr); }
        .wk-ex-row2.no-load { grid-template-columns: minmax(110px, .9fr) minmax(110px, .8fr) minmax(0, 2.9fr); }
    }
    @media (max-width: 899px) { .wk-ex-row2 { display: grid; gap: 12px; grid-template-columns: 1fr 1fr; } .wk-ex-row2 .wk-obs { grid-column: span 2; } }
    .wk-f label { display: block; font-size: 11.5px; color: #6b6b80; margin-bottom: 3px; }
    .wk-f label .req { color: #e11d48; }
    .wk-in { width: 100%; background: transparent; border: 0; border-bottom: 1.5px solid #d6d6e2; padding: 5px 2px 6px; font-size: 15px; color: #0b0b12; border-radius: 0; }
    .wk-in::placeholder { color: #b0b0c2; }
    .wk-in:focus { outline: none; border-bottom-color: #8b5cf6; }
    select.wk-in { appearance: auto; cursor: pointer; }
    .wk-pick { display: flex; align-items: center; gap: 10px; width: 100%; text-align: left; border-bottom: 1.5px solid #d6d6e2; padding: 3px 2px 5px; font-size: 15px; color: #0b0b12; min-height: 34px; }
    .wk-pick:hover { border-bottom-color: #8b5cf6; }
    .wk-pick img { width: 34px; height: 34px; border-radius: 7px; object-fit: cover; background: #e9e9f1; flex-shrink: 0; }
    .wk-pick .ph { color: #8b5cf6; font-weight: 600; }
    .wk-pick video { width: 34px; height: 34px; border-radius: 7px; object-fit: cover; background: #e9e9f1; flex-shrink: 0; }
    .wk-pick .tag.mine { color: #6d28d9; background: #ede9fe; }
    .wk-swap { margin-top: 5px; display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 700; color: #7c3aed; background: none; border: 0; padding: 0; cursor: pointer; }
    .wk-swap:hover { text-decoration: underline; }
    .wk-swap svg { width: 14px; height: 14px; }
    .wk-vprev { aspect-ratio: 4 / 3; max-height: 200px; width: 100%; border-radius: 12px; background: #f4f4f8; display: flex; align-items: center; justify-content: center; overflow: hidden; }
    .wk-vprev img, .wk-vprev video { width: 100%; height: 100%; object-fit: contain; background: #fff; }
    .wk-vsec { margin: 14px 0 6px; font-size: 11px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #8a8aa0; }
    .wk-vrow { display: flex; align-items: center; gap: 10px; width: 100%; text-align: left; padding: 8px; border-radius: 12px; border: 1px solid #ececf3; background: #fff; margin-bottom: 6px; cursor: pointer; font-size: 14px; color: #0b0b12; }
    .wk-vrow:hover { border-color: #c4b5fd; background: #faf8ff; }
    .wk-vrow.on { border-color: #8b5cf6; box-shadow: 0 0 0 3px rgba(139, 92, 246, .15); }
    .wk-vrow video, .wk-vrow img { width: 54px; height: 42px; border-radius: 8px; object-fit: cover; background: #eee; flex-shrink: 0; }
    .wk-vrow em { margin-left: auto; font-style: normal; font-size: 12px; font-weight: 700; color: #7c3aed; }
    .wk-vbar { height: 8px; border-radius: 999px; background: #efeff6; overflow: hidden; margin: 8px 0 4px; }
    .wk-vbar i { display: block; height: 100%; background: linear-gradient(90deg, #22d3ee, #6366f1, #a855f7); transition: width .2s; }
    .wk-verr { font-size: 13px; color: #be123c; background: #fff1f2; border: 1px solid #fecdd3; border-radius: 10px; padding: 8px 12px; margin-top: 8px; }
    .wk-pick .tag { margin-left: auto; font-size: 10.5px; font-weight: 700; color: #b45309; background: #fef3c7; border-radius: 999px; padding: 2px 8px; white-space: nowrap; }
    .wk-dots { position: relative; align-self: center; }
    .wk-dots > button { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #55556a; }
    .wk-dots > button:hover { background: #e9e9f1; }
    .wk-menu { position: absolute; right: 0; top: 36px; z-index: 30; min-width: 210px; background: #fff; border: 1px solid #ececf3; border-radius: 12px; box-shadow: 0 16px 40px rgba(17, 17, 34, .16); padding: 6px; }
    .wk-menu button { display: flex; width: 100%; align-items: center; gap: 10px; padding: 9px 10px; border-radius: 8px; font-size: 14px; color: #33334a; text-align: left; }
    .wk-menu button:hover { background: #f3f3f8; }
    .wk-menu button.danger { color: #e11d48; }
    .wk-menu svg { width: 16px; height: 16px; }

    .wk-conj { display: flex; align-items: center; gap: 12px; padding: 2px 6px; }
    .wk-conj::before, .wk-conj::after { content: ""; flex: 1; height: 1px; background: #e6e6ef; }
    .wk-conj button { display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; text-transform: uppercase; color: #7c3aed; padding: 6px 10px; border-radius: 8px; }
    .wk-conj button:hover { background: rgba(139, 92, 246, .08); }
    .wk-add-bottom { width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px; padding: 14px; border: 1.5px dashed #c9bffb; border-radius: 12px; background: #faf8ff; color: #6d28d9; font-size: 14px; font-weight: 700; cursor: pointer; transition: background .15s, border-color .15s; }
    .wk-add-bottom:hover { background: #f3efff; border-color: #a78bfa; }
    .wk-add-bottom svg { width: 18px; height: 18px; }
    .wk-empty { margin: 0 24px 24px; padding: 28px; text-align: center; border: 1.5px dashed #d9d3fb; border-radius: 12px; color: #6b6b80; font-size: 14px; }

    .wk-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
    .wk-alert { border: 1px solid rgba(225, 29, 72, .3); background: rgba(225, 29, 72, .06); border-radius: 12px; padding: 12px 16px; font-size: 14px; color: #be123c; }

    .wk-modal-back { position: fixed; inset: 0; z-index: 80; background: rgba(9, 9, 13, .55); display: flex; align-items: flex-start; justify-content: center; padding: 6vh 12px 12px; }
    .wk-modal { width: 100%; max-width: 580px; max-height: 82vh; display: flex; flex-direction: column; background: #fff; border-radius: 16px; box-shadow: 0 30px 80px rgba(9, 9, 13, .35); overflow: hidden; }
    .wk-modal-head { display: flex; align-items: center; justify-content: space-between; padding: 16px 18px; border-bottom: 1px solid #f0f0f5; font-weight: 700; color: #0b0b12; }
    .wk-modal-body { padding: 14px 18px; overflow-y: auto; flex: 1; min-height: 0; }
    .wk-cat-item { display: flex; align-items: center; gap: 12px; width: 100%; text-align: left; padding: 8px; border-radius: 10px; font-size: 14px; color: #0b0b12; }
    .wk-cat-item:hover { background: #f5f3ff; }
    .wk-cat-item img { width: 44px; height: 44px; border-radius: 8px; object-fit: cover; background: #f0f0f5; flex-shrink: 0; }
    .wk-cat-item span { flex: 1; min-width: 0; }
    .wk-cat-tag { font-style: normal; font-size: 11px; font-weight: 600; color: #6d28d9; background: #f5f3ff; border-radius: 999px; padding: 2px 8px; flex-shrink: 0; }
    .wk-modal-foot { padding: 14px 18px; border-top: 1px solid #f0f0f5; background: #fcfcfe; }
    .wk-imp-plan { font-size: 12px; font-weight: 700; color: #8a8aa0; text-transform: uppercase; letter-spacing: .04em; margin: 12px 0 6px; }
    .wk-imp-sess { display: flex; align-items: center; justify-content: space-between; width: 100%; padding: 10px 12px; border: 1px solid #ececf3; border-radius: 10px; margin-bottom: 6px; font-size: 14px; color: #0b0b12; text-align: left; }
    .wk-imp-sess:hover { border-color: #c4b5fd; background: #faf8ff; }
    .wk-imp-sess span { font-size: 12px; color: #8a8aa0; }
    /* Formas de criar o treino (só na criação) */
    .wk-modes { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    .wk-mode { display: flex; flex-direction: column; align-items: flex-start; gap: 8px; padding: 16px; text-align: left; background: #fff; border: 1.5px solid #ececf3; border-radius: 16px; box-shadow: 0 8px 26px rgba(17, 17, 34, .04); color: #0b0b12; cursor: pointer; text-decoration: none; transition: border-color .15s, box-shadow .15s, transform .15s; }
    .wk-mode:hover { border-color: #c4b5fd; box-shadow: 0 12px 30px rgba(124, 58, 237, .10); transform: translateY(-1px); }
    .wk-mode.is-on { border-color: #7c3aed; background: linear-gradient(180deg, #faf8ff, #fff); box-shadow: 0 0 0 3px rgba(124, 58, 237, .12); }
    .wk-mode:disabled { opacity: .55; cursor: not-allowed; transform: none; }
    .wk-mode-ic { width: 38px; height: 38px; border-radius: 11px; display: grid; place-items: center; color: #fff; background: var(--c); }
    .wk-mode-ic svg { width: 20px; height: 20px; }
    .wk-mode b { font-size: 15px; font-weight: 800; }
    .wk-mode small { font-size: 12.5px; color: #6b6b80; line-height: 1.4; }
    .wk-mode .wk-mode-go { margin-top: auto; font-size: 12px; font-weight: 700; color: #7c3aed; }
    .wk-copied { padding: 12px 16px; border-radius: 12px; background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; font-size: 13.5px; }
    .wk-copy-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; width: 100%; padding: 12px; border: 1px solid #ececf3; border-radius: 12px; margin-bottom: 8px; text-align: left; }
    .wk-copy-row:hover { border-color: #c4b5fd; background: #faf8ff; }
    .wk-copy-row strong { display: block; font-size: 14px; color: #0b0b12; }
    .wk-copy-row span { font-size: 12px; color: #8a8aa0; }
    .wk-copy-row em { font-style: normal; font-size: 12.5px; font-weight: 700; color: #7c3aed; white-space: nowrap; }
    @media (max-width: 900px) { .wk-modes { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 520px) { .wk-modes { grid-template-columns: 1fr; } .wk-mode { flex-direction: row; align-items: center; } .wk-mode .wk-mode-go { display: none; } }
</style>

<script type="application/json" id="wk-data">@json($editorData)</script>

<div class="wk" x-data="workoutEditor(JSON.parse(document.getElementById('wk-data').textContent))" @keydown.escape.window="closeAll()">
    @unless(isset($aiReview))
    <div class="wk-head">
        <div>
            <span class="apx-eyebrow">Treinos</span>
            <h1 class="wk-title">{{ $isEdit ? 'Editar treino' : 'Criar treino' }}</h1>
            <p class="wk-sub">Monte as sessões do treino. Cada sessão vira uma aba para o aluno, igual ao app da academia.</p>
        </div>
        @php $wkBackGiven = \App\Support\BackUrl::safe(request()->input('voltar') ?? old('voltar')); $wkBack = $isEdit ? null : \App\Support\BackUrl::resolve(route('workouts.index', [], false), ['/treinos/novo']); @endphp
        <a href="{{ $isEdit ? route('workouts.show', array_filter(['workout' => $workout, 'voltar' => $wkBackGiven])) : $wkBack }}" class="apx-btn apx-btn-line">{{ $isEdit ? 'Voltar ao treino' : 'Cancelar' }}</a>
    </div>
    @endunless

    @if(! $isEdit && ! isset($aiReview))
    {{-- Formas de criar o treino --}}
    <div class="wk-modes">
        <button type="button" class="wk-mode" :class="mode === 'novo' && 'is-on'" @click="mode = 'novo'; document.getElementById('wk-form').scrollIntoView({ behavior: 'smooth', block: 'start' })">
            <span class="wk-mode-ic" style="--c:linear-gradient(135deg,#7c3aed,#a855f7)"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2.4" d="M12 5v14m7-7H5"/></svg></span>
            <b>Criar treino novo</b>
            <small>Monte do zero, exercício por exercício.</small>
        </button>
        <button type="button" class="wk-mode" :class="mode === 'copia' && 'is-on'" @click="copyOpen = true" :disabled="!imports.length" title="{{ empty($importSessions) ? 'Você ainda não tem treinos para copiar' : '' }}">
            <span class="wk-mode-ic" style="--c:linear-gradient(135deg,#0ea5e9,#22d3ee)"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg></span>
            <b>Copiar de outro aluno</b>
            <small>{{ empty($importSessions) ? 'Aparece quando você tiver treinos montados.' : 'Puxa um treino que você já montou e ajusta.' }}</small>
            <span class="wk-mode-go">Escolher treino →</span>
        </button>
        <a href="{{ route('personal.ai-assessment.index') }}" class="wk-mode" @click.prevent="goWithStudent($el.href, 'student_id')">
            <span class="wk-mode-ic" style="--c:linear-gradient(135deg,#ec4899,#f97316)"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z"/></svg></span>
            <b>Criar com IA</b>
            <small>A IA monta o treino com os dados do aluno (e fotos, se quiser).</small>
            <span class="wk-mode-go">Abrir Avaliação com IA →</span>
        </a>
        <a href="{{ route('personal.library.index', 'treinos') }}" class="wk-mode" @click.prevent="goWithStudent($el.href, 'aluno')">
            <span class="wk-mode-ic" style="--c:linear-gradient(135deg,#10b981,#84cc16)"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg></span>
            <b>Treino da biblioteca</b>
            <small>Modelos prontos e os que você salvou.</small>
            <span class="wk-mode-go">Abrir Biblioteca →</span>
        </a>
    </div>
    <div class="wk-copied" x-show="copiedFrom" x-cloak style="display:none">
        Treino copiado de <b x-text="copiedFrom"></b>. Confira o aluno, ajuste o que precisar e salve.
    </div>
    @endif

    @if($errors->any())
        <div class="wk-alert">{{ $errors->first() }}</div>
    @endif
    <div class="wk-alert" x-show="error" x-text="error" style="display:none"></div>

    <form id="wk-form" action="{{ isset($aiReview) ? $aiReview['action'] : ($isEdit ? route('workouts.update', $workout) : route('workouts.store')) }}" method="POST" @submit="checkBeforeSubmit($event)" style="display:flex;flex-direction:column;gap:20px;">
        @csrf
        @php $wkKeep = $isEdit ? ($wkBackGiven ?? null) : ((isset($wkBack) && str_starts_with($wkBack, '/personal/alunos/')) ? $wkBack : null); @endphp
        @if($wkKeep)<input type="hidden" name="voltar" value="{{ $wkKeep }}">@endif
        @if($isEdit) @method('PUT') @endif

        @if(isset($aiReview))
            @foreach($aiReview['hidden'] ?? [] as $hName => $hValue)
                <input type="hidden" name="{{ $hName }}" value="{{ $hValue }}">
            @endforeach
            <div class="wk-card wk-card-pad">
                <div class="wk-grid">
                    <div>
                        <label class="apx-label">Aluno</label>
                        <input type="text" class="apx-input" value="{{ $aiReview['student_name'] }}" disabled style="background:#f6f6fa;color:#6b6b80;">
                    </div>
                    <div>
                        <label class="apx-label" for="wk-plan-name">Nome do treino <span class="req">*</span></label>
                        <input id="wk-plan-name" type="text" name="workout_name" value="{{ old('workout_name', $aiReview['plan_name']) }}" class="apx-input" required maxlength="255">
                    </div>
                </div>
            </div>
        @else
        {{-- Dados do treino --}}
        @php
            // Treinos ativos de cada aluno (a partir de agora o aluno pode ter vários ativos ao mesmo tempo)
            $activeByStudent = $isEdit ? [] : \App\Models\WorkoutPlan::whereIn('student_id', $students->pluck('id'))->where('is_active', true)
                ->orderBy('name')->get(['student_id', 'name'])->groupBy('student_id')->map(fn ($g) => $g->pluck('name')->values())->all();
        @endphp
        <div class="wk-card wk-card-pad" x-data="{ aluno: @js((string) ($selectedStudent ?? '')), ativos: @js((object) $activeByStudent) }">
            <div class="wk-grid">
                <div>
                    <label class="apx-label">Aluno <span class="req">*</span></label>
                    @if($isEdit)
                        <input type="text" class="apx-input" value="{{ $workout->student->name ?? '' }}" disabled style="background:#f6f6fa;color:#6b6b80;">
                    @else
                        <select name="student_id" required class="apx-input" x-model="aluno">
                            <option value="">Selecione um aluno...</option>
                            @foreach($students as $student)
                                <option value="{{ $student->id }}" @selected((string) $selectedStudent === (string) $student->id)>{{ $student->name }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div>
                    <label class="apx-label">Nome do treino <span class="req">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $isEdit ? $workout->name : '') }}" class="apx-input" placeholder="Ex.: Hipertrofia iniciante" required maxlength="255">
                </div>
                <div class="wk-span2">
                    <label class="apx-label">Objetivo principal</label>
                    <input type="text" name="goal" value="{{ old('goal', $isEdit ? $workout->goal : '') }}" class="apx-input" placeholder="Ex.: Ganho de massa muscular" maxlength="255">
                </div>
                <div class="wk-span2">
                    <label class="apx-label" for="wk-notes">Observações gerais <span style="font-weight:500;color:#8a8aa0;">(o aluno vê no treino dele)</span></label>
                    <textarea id="wk-notes" name="notes" rows="3" class="apx-input" style="resize:vertical;min-height:84px;line-height:1.5;" maxlength="3000" placeholder="Orientações gerais para o aluno: aquecimento, cadência, descanso, cuidados...">{{ old('notes', $isEdit ? $workout->notes : '') }}</textarea>
                </div>
            </div>
            @unless($isEdit)
                <template x-if="aluno && ativos[aluno] && ativos[aluno].length">
                    <div style="margin-top:16px;padding:14px 16px;border-radius:12px;background:linear-gradient(135deg,rgba(34,211,238,.08),rgba(168,85,247,.08));border:1px solid #e9e5ff;">
                        <p style="font-size:13.5px;color:#33334a;">
                            Este aluno já tem <b x-text="ativos[aluno].length === 1 ? '1 treino ativo' : ativos[aluno].length + ' treinos ativos'"></b>:
                            <span x-text="ativos[aluno].join(', ')" style="font-weight:600;color:#6d28d9;"></span>.
                            O novo treino entra <b>junto</b> com eles, e o aluno escolhe qual fazer.
                        </p>
                        <label style="display:flex;align-items:center;gap:8px;margin-top:10px;font-size:13.5px;font-weight:600;color:#33334a;cursor:pointer;">
                            <input type="checkbox" name="deactivate_others" value="1" @checked(old('deactivate_others')) style="width:16px;height:16px;accent-color:#7c3aed;">
                            Inativar os outros treinos dele ao salvar (o aluno fica só com este)
                        </label>
                    </div>
                </template>
            @endunless
        </div>
        @endif

        {{-- Sessões do treino --}}
        <div class="wk-card">
            <div class="wk-sess-head">
                <span class="wk-sess-title">Sessões do treino</span>
                <div style="display:flex;gap:4px;">
                    <button type="button" class="wk-link" :class="reorder && 'is-on'" @click="reorder = !reorder" x-show="sessions.length > 1">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/></svg>
                        <span x-text="reorder ? 'Pronto' : 'Reordenar'"></span>
                    </button>
                    @if(isset($aiReview['pdf_action']))
                        <button type="button" class="wk-link" onclick="(function(f){var a=f.action,t=f.target;f.action=@js($aiReview['pdf_action']);f.target='_blank';f.submit();f.action=a;f.target=t;})(document.getElementById('wk-form'))">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            Exportar PDF
                        </button>
                    @elseif($isEdit)
                        <a href="{{ route('workouts.pdf', $workout) }}" target="_blank" class="wk-link">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            Imprimir
                        </a>
                    @endif
                </div>
            </div>

            <div class="wk-tabs">
                <template x-for="(s, si) in sessions" :key="s.uid">
                    <div class="wk-tab" :class="si === active && 'is-on'">
                        <button type="button" x-show="reorder" class="wk-move" @click="moveSession(si, -1)" :disabled="si === 0" title="Mover para a esquerda">‹</button>
                        <button type="button" @click="active = si; renaming = false" x-text="s.name || ('Sessão ' + (si + 1))"></button>
                        <button type="button" x-show="reorder" class="wk-move" @click="moveSession(si, 1)" :disabled="si === sessions.length - 1" title="Mover para a direita">›</button>
                    </div>
                </template>
                <button type="button" class="wk-tab wk-tab-add" @click="addSession()">+ Sessão</button>
            </div>

            <div class="wk-toolbar">
                <div class="wk-toolbar-l">
                    <button type="button" class="wk-btn wk-btn-fill" @click="addBlock()">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2.4" d="M12 5v14m7-7H5"/></svg>
                        Adicionar exercício
                    </button>
                    <button type="button" class="wk-btn wk-btn-line" @click="importOpen = true" x-show="imports.length">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="2" stroke-width="2"/><path stroke-linecap="round" stroke-width="2" d="M12 8v8m4-4H8"/></svg>
                        Importar sessão
                    </button>
                </div>
                <div class="wk-toolbar-r">
                    <button type="button" class="wk-link" @click="startRename()">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        Renomear
                    </button>
                    <button type="button" class="wk-link" @click="duplicateSession()">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        Duplicar
                    </button>
                    <button type="button" class="wk-link danger" @click="removeSession()" x-show="sessions.length > 1">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        Remover
                    </button>
                </div>
            </div>

            <div class="wk-rename" x-show="renaming" style="display:none">
                <input type="text" class="apx-input" x-model="renameValue" x-ref="renameInput" list="wk-session-names" maxlength="120" placeholder="Ex.: Posterior e glúteo" @keydown.enter.prevent="saveRename()">
                <button type="button" class="wk-btn wk-btn-fill" @click="saveRename()">Salvar nome</button>
                <button type="button" class="wk-link" @click="renaming = false">Cancelar</button>
            </div>
            <datalist id="wk-session-names">
                <option value="Treino A"><option value="Treino B"><option value="Treino C"><option value="Treino D">
                <option value="Superiores"><option value="Inferiores"><option value="Posterior e glúteo"><option value="Quadríceps">
                <option value="Peito e tríceps"><option value="Costas e bíceps"><option value="Ombros"><option value="Braços">
                <option value="Full body"><option value="Abdômen e core"><option value="Cardio">
            </datalist>

            <template x-if="current() && current().blocks.length === 0">
                <div class="wk-empty">Nenhum exercício nesta sessão ainda. Clique em <strong>Adicionar exercício</strong>.</div>
            </template>

            <div class="wk-blocks" x-show="current() && current().blocks.length">
                <template x-for="(b, bi) in (current() ? current().blocks : [])" :key="b.uid">
                    <div class="wk-block" :class="{ 'menu-open': b.items.some(i => i.uid === menu) }">
                        <div class="wk-bar">
                            <button type="button" @click="moveBlock(bi, -1)" :disabled="bi === 0" title="Subir">
                                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6" d="M12 19V5m-6 6l6-6 6 6"/></svg>
                            </button>
                            <span class="wk-bar-label" x-text="blockLabel(b)"></span>
                            <button type="button" @click="moveBlock(bi, 1)" :disabled="bi === current().blocks.length - 1" title="Descer">
                                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6" d="M12 5v14m6-6l-6 6-6-6"/></svg>
                            </button>
                        </div>
                        <div class="wk-items">
                            <template x-for="(ex, ei) in b.items" :key="ex.uid">
                                <div class="wk-ex">
                                    <div class="wk-f">
                                        <label>Exercício <span class="req">*</span></label>
                                        <button type="button" class="wk-pick" @click="openPicker(bi, ei)">
                                            <template x-if="ex.video_url && !isVideo(ex.video_url)"><img :src="ex.video_url" alt="" loading="lazy"></template>
                                            <template x-if="ex.video_url && isVideo(ex.video_url)"><video :src="ex.video_url" :poster="posterOf(ex.video_url)" muted playsinline preload="metadata"></video></template>
                                            <span x-show="ex.name" x-text="ex.name"></span>
                                            <span x-show="!ex.name" class="ph">Escolher exercício…</span>
                                            <span class="tag" x-show="ex.name && !ex.video_url">Sem vídeo</span>
                                            <span class="tag mine" x-show="ex.name && isMine(ex.video_url)">Seu vídeo</span>
                                        </button>
                                        <button type="button" class="wk-swap" x-show="canVideo && ex.name" @click="openVideo(bi, ei)">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                            Substituir vídeo
                                        </button>
                                    </div>
                                    <div class="wk-f">
                                        <label>Quant. séries <span class="req">*</span></label>
                                        <input type="text" inputmode="numeric" maxlength="3" class="wk-in" x-model="ex.sets" placeholder="3">
                                    </div>
                                    <div class="wk-f">
                                        <label>Tipo de exercício <span class="req">*</span></label>
                                        <select class="wk-in" x-model="ex.exercise_type">
                                            <option value="reps">Repetições</option>
                                            <option value="seconds">Segundos</option>
                                        </select>
                                    </div>
                                    <div class="wk-dots" @click.outside="if (menu === ex.uid) menu = null">
                                        <button type="button" @click="menu = (menu === ex.uid ? null : ex.uid)" title="Mais opções">
                                            <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>
                                        </button>
                                        <div class="wk-menu" x-show="menu === ex.uid" style="display:none">
                                            <button type="button" @click="openPicker(bi, ei); menu = null">
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                                Trocar exercício
                                            </button>
                                            <button type="button" x-show="canVideo && ex.name" @click="openVideo(bi, ei); menu = null">
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                                Substituir vídeo
                                            </button>
                                            <button type="button" @click="duplicateExercise(bi, ei); menu = null">
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                                Duplicar
                                            </button>
                                            <button type="button" x-show="b.items.length > 1" @click="splitExercise(bi, ei); menu = null">
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101M6 6l12 12"/></svg>
                                                Tirar do conjugado
                                            </button>
                                            <button type="button" class="danger" @click="removeExercise(bi, ei); menu = null">
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                Remover
                                            </button>
                                        </div>
                                    </div>

                                    <div class="wk-ex-row2" :class="ex.exercise_type === 'seconds' && 'no-load'">
                                        <div class="wk-f">
                                            <label x-text="ex.exercise_type === 'seconds' ? 'Segundos' : 'Repetições'"></label>
                                            <input type="text" class="wk-in" maxlength="60" x-model="ex.reps" :placeholder="ex.exercise_type === 'seconds' ? '60/60/60' : '12/10/8'">
                                        </div>
                                        <div class="wk-f" x-show="ex.exercise_type !== 'seconds'">
                                            <label>Carga (kg)</label>
                                            <input type="text" class="wk-in" maxlength="60" x-model="ex.load" placeholder="20/22/24">
                                        </div>
                                        <div class="wk-f">
                                            <label>Intervalo (seg)</label>
                                            <input type="text" inputmode="numeric" maxlength="4" class="wk-in" x-model="ex.rest" placeholder="60" @input="ex.rest = ex.rest.replace(/\D/g, '')">
                                        </div>
                                        <div class="wk-f wk-obs">
                                            <label>Observações</label>
                                            <input type="text" class="wk-in" maxlength="500" x-model="ex.observation" placeholder="Ex.: drop set na última, unilateral">
                                        </div>
                                    </div>
                                </div>
                            </template>
                            <div class="wk-conj">
                                <button type="button" @click="addConjugate(bi)">
                                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2.4" d="M12 5v14m7-7H5"/></svg>
                                    Exercício conjugado
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
                {{-- Botão de baixo: mesmo "Adicionar exercício" do topo, para não precisar voltar lá em cima --}}
                <button type="button" class="wk-add-bottom" @click="addBlockBottom()">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2.4" d="M12 5v14m7-7H5"/></svg>
                    Adicionar exercício
                </button>
            </div>
        </div>

        {{-- Campos enviados ao servidor (todas as sessões, na ordem da tela) --}}
        <div style="display:none">
            @if($isEdit)<input type="hidden" name="confirm_loss" value="0" x-ref="confirmLoss">@endif

            <template x-for="(s, si) in sessions" :key="'h' + s.uid">
                <div>
                    @if($isEdit)<input type="hidden" :name="'days[' + si + '][id]'" :value="s.id">@endif

                    <input type="hidden" :name="'days[' + si + '][name]'" :value="s.name">
                    <template x-for="(row, ri) in flat(s)" :key="'h' + row.ex.uid">
                        <div>
                            @if($isEdit)<input type="hidden" :name="'days[' + si + '][exercises][' + ri + '][id]'" :value="row.ex.id || ''">@endif

                            <input type="hidden" :name="'days[' + si + '][exercises][' + ri + '][name]'" :value="row.ex.name">
                            <input type="hidden" :name="'days[' + si + '][exercises][' + ri + '][custom_exercise]'" :value="row.ex.custom_exercise ? 1 : 0">
                            <input type="hidden" :name="'days[' + si + '][exercises][' + ri + '][video_url]'" :value="row.ex.video_url">
                            <input type="hidden" :name="'days[' + si + '][exercises][' + ri + '][keep_gif]'" :value="row.ex.keep_gif ? 1 : 0">
                            <input type="hidden" :name="'days[' + si + '][exercises][' + ri + '][sets]'" :value="row.ex.sets">
                            <input type="hidden" :name="'days[' + si + '][exercises][' + ri + '][exercise_type]'" :value="row.ex.exercise_type">
                            <input type="hidden" :name="'days[' + si + '][exercises][' + ri + '][reps]'" :value="row.ex.reps">
                            <input type="hidden" :name="'days[' + si + '][exercises][' + ri + '][load]'" :value="row.ex.exercise_type === 'seconds' ? '' : row.ex.load">
                            <input type="hidden" :name="'days[' + si + '][exercises][' + ri + '][rest_time]'" :value="row.ex.rest">
                            <input type="hidden" :name="'days[' + si + '][exercises][' + ri + '][observation]'" :value="row.ex.observation">
                            <input type="hidden" :name="'days[' + si + '][exercises][' + ri + '][group_key]'" :value="row.group">
                        </div>
                    </template>
                </div>
            </template>
        </div>

        <div class="wk-foot">
            <span class="wk-sub" style="margin:0;" x-text="summary()"></span>
            <button type="submit" class="apx-btn apx-btn-primary">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M5 13l4 4L19 7"/></svg>
                {{ isset($aiReview) ? ($aiReview['submit'] ?? 'Salvar treino') : ($isEdit ? 'Salvar alterações' : 'Salvar treino') }}
            </button>
        </div>
    </form>

    {{-- Escolher exercício --}}
    <div class="wk-modal-back" x-show="picker" style="display:none" @click.self="picker = null">
        <div class="wk-modal">
            <div class="wk-modal-head">
                Escolher exercício
                <button type="button" class="wk-link" @click="picker = null">Fechar</button>
            </div>
            <div style="padding:14px 18px 0;">
                <input type="text" class="apx-input" x-model="query" x-ref="pickerSearch" placeholder="Buscar exercício… (ex.: supino, agachamento)">
            </div>
            <div class="wk-modal-body">
                <template x-for="item in filteredCatalog()" :key="item.name">
                    <button type="button" class="wk-cat-item" @click="applyCatalog(item)">
                        <img :src="isVideo(item.media_url) ? posterOf(item.media_url) : item.media_url" alt="" loading="lazy">
                        <span x-text="item.name"></span>
                        <em x-show="isVideo(item.media_url)" class="wk-cat-tag">vídeo</em>
                    </button>
                </template>
                <p x-show="filteredCatalog().length === 0" class="wk-sub" style="padding:10px 4px;">Nenhum exercício do catálogo com esse nome. Use o campo abaixo para criar um personalizado.</p>
            </div>
            <div class="wk-modal-foot">
                <label class="apx-label">Exercício personalizado <span style="font-weight:400;color:#8a8aa0;">(fica sem vídeo demonstrativo)</span></label>
                <div style="display:flex;gap:8px;">
                    <input type="text" class="apx-input" x-model="customName" placeholder="Nome do exercício" @keydown.enter.prevent="applyCustom()">
                    <button type="button" class="wk-btn wk-btn-fill" @click="applyCustom()">Usar</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Substituir vídeo do exercício (GIF da plataforma <-> vídeo do personal) --}}
    <div class="wk-modal-back" x-show="vid" style="display:none" @click.self="!vBusy && (vid = null)">
        <div class="wk-modal" x-show="vid">
            <div class="wk-modal-head">
                Substituir vídeo
                <button type="button" class="wk-link" @click="vid = null" :disabled="vBusy">Fechar</button>
            </div>
            <div class="wk-modal-body" x-show="vid">
                <p style="margin:0 0 8px;font-weight:800;color:#0b0b12;" x-text="vidEx() && vidEx().name"></p>
                <div class="wk-vprev">
                    <template x-if="vidEx() && vidEx().video_url && isVideo(vidEx().video_url)"><video :src="vidEx().video_url" :poster="posterOf(vidEx().video_url)" controls muted playsinline loop autoplay preload="metadata"></video></template>
                    <template x-if="vidEx() && vidEx().video_url && !isVideo(vidEx().video_url)"><img :src="vidEx().video_url" alt=""></template>
                    <template x-if="vidEx() && !vidEx().video_url"><span class="wk-sub" style="margin:0;">Sem vídeo</span></template>
                </div>

                <p class="wk-vsec">Enviar vídeo novo</p>
                <label class="wk-vrow" style="justify-content:center;border-style:dashed;color:#6d28d9;font-weight:700;" x-show="!vBusy">
                    <svg style="width:18px;height:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    Escolher vídeo (até {{ \App\Support\VideoProcessor::MAX_SECONDS }} s)
                    <input type="file" accept="video/*" style="display:none" @change="uploadForEx($event.target.files[0]); $event.target.value = ''">
                </label>
                <div x-show="vBusy">
                    <div class="wk-vbar"><i :style="'width:' + vPct + '%'"></i></div>
                    <p class="wk-sub" style="margin:0;" x-text="vPct < 100 ? 'Enviando… ' + vPct + '%' : 'Preparando o vídeo para abrir em qualquer celular…'"></p>
                </div>
                <div class="wk-verr" x-show="vErr" x-text="vErr"></div>
                <p class="wk-sub" style="margin:6px 0 0;font-size:12px;">O vídeo também fica salvo em Biblioteca › Meus vídeos.</p>

                <template x-if="vidMatches().length">
                    <div>
                        <p class="wk-vsec">Seus vídeos deste exercício</p>
                        <template x-for="v in vidMatches()" :key="'m' + v.id">
                            <button type="button" class="wk-vrow" :class="vidEx() && vidEx().video_url === v.url && 'on'" @click="applyVideo(v)">
                                <video :src="v.url" :poster="v.poster || ''" muted playsinline preload="metadata"></video>
                                <span x-text="v.name"></span><em x-text="vidEx() && vidEx().video_url === v.url ? 'Em uso' : 'Usar'"></em>
                            </button>
                        </template>
                    </div>
                </template>

                <template x-if="gifFor(vidEx() && vidEx().name)">
                    <div>
                        <p class="wk-vsec">GIF da plataforma</p>
                        <button type="button" class="wk-vrow" :class="vidEx().video_url === gifFor(vidEx().name) && 'on'" @click="applyGif()">
                            <img :src="isVideo(gifFor(vidEx().name)) ? posterOf(gifFor(vidEx().name)) : gifFor(vidEx().name)" alt="" loading="lazy">
                            <span>Voltar para o GIF da plataforma</span><em x-text="vidEx().video_url === gifFor(vidEx().name) ? 'Em uso' : 'Usar'"></em>
                        </button>
                    </div>
                </template>

                <template x-if="myVideos.length">
                    <div>
                        <p class="wk-vsec">Todos os seus vídeos</p>
                        <input type="search" class="apx-input" x-model="vQ" placeholder="Buscar nos seus vídeos…" style="margin-bottom:8px;">
                        <template x-for="v in vidOthers()" :key="'o' + v.id">
                            <button type="button" class="wk-vrow" :class="vidEx() && vidEx().video_url === v.url && 'on'" @click="applyVideo(v)">
                                <video :src="v.url" :poster="v.poster || ''" muted playsinline preload="none"></video>
                                <span x-text="v.name"></span><em>Usar</em>
                            </button>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Copiar treino inteiro de outro aluno --}}
    <div class="wk-modal-back" x-show="copyOpen" style="display:none" @click.self="copyOpen = false">
        <div class="wk-modal">
            <div class="wk-modal-head">
                Copiar treino de outro aluno
                <button type="button" class="wk-link" @click="copyOpen = false">Fechar</button>
            </div>
            <div class="wk-modal-body">
                <p class="wk-sub" style="margin:0 0 10px;">O treino inteiro (todas as sessões, séries, cargas e vídeos) vem para cá. Depois é só ajustar e salvar para o aluno novo.</p>
                <input type="search" class="apx-input" x-model="copyQ" placeholder="Buscar por aluno ou nome do treino…" style="margin-bottom:10px;">
                <template x-for="(plan, pi) in imports.filter(p => !copyQ || p.label.toLowerCase().includes(copyQ.toLowerCase()))" :key="'c' + pi">
                    <button type="button" class="wk-copy-row" @click="copyPlan(plan)">
                        <div>
                            <strong x-text="plan.name || plan.label"></strong>
                            <span x-text="(plan.student ? plan.student + ' · ' : '') + plan.sessions.length + (plan.sessions.length === 1 ? ' sessão' : ' sessões')"></span>
                        </div>
                        <em>Copiar</em>
                    </button>
                </template>
            </div>
        </div>
    </div>

    {{-- Importar sessão de outro treino --}}
    <div class="wk-modal-back" x-show="importOpen" style="display:none" @click.self="importOpen = false">
        <div class="wk-modal">
            <div class="wk-modal-head">
                Importar sessão de outro treino
                <button type="button" class="wk-link" @click="importOpen = false">Fechar</button>
            </div>
            <div class="wk-modal-body">
                <p class="wk-sub" style="margin:0 0 4px;">A sessão escolhida é copiada para este treino. Depois é só ajustar.</p>
                <template x-for="(plan, pi) in imports" :key="'p' + pi">
                    <div>
                        <p class="wk-imp-plan" x-text="plan.label"></p>
                        <template x-for="(sess, sj) in plan.sessions" :key="'s' + pi + '-' + sj">
                            <button type="button" class="wk-imp-sess" @click="importSession(sess)">
                                <strong x-text="sess.name"></strong>
                                <span x-text="sess.exercises.length + (sess.exercises.length === 1 ? ' exercício' : ' exercícios')"></span>
                            </button>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

<script>
function workoutEditor(data) {
    let seq = 0;
    const uid = () => 'u' + (++seq) + '_' + Date.now().toString(36);
    const blankEx = () => ({ uid: uid(), name: '', video_url: '', keep_gif: 0, custom_exercise: 0, sets: '', exercise_type: 'reps', reps: '', load: '', rest: '', observation: '' });
    // Exercício novo já com séries, tipo, repetições e intervalo do anterior (carga e observação não: são de cada exercício).
    const blankLike = (prev) => Object.assign(blankEx(), prev ? { sets: prev.sets || '', exercise_type: prev.exercise_type || 'reps', reps: prev.reps || '', rest: prev.rest || '' } : {});
    const copyEx = (ex) => Object.assign(blankEx(), {
        name: ex.name || '', video_url: ex.video_url || '', keep_gif: ex.keep_gif ? 1 : 0, custom_exercise: ex.custom_exercise ? 1 : (ex.name && !ex.video_url ? 1 : 0),
        sets: ex.sets || '', exercise_type: ex.exercise_type === 'seconds' ? 'seconds' : 'reps', reps: ex.reps || '',
        load: ex.load || '', rest: String(ex.rest ?? ex.rest_time ?? '').replace(/\D/g, ''), observation: ex.observation || '',
    });
    // Exercício que já está no treino leva o id (nele ficam as cargas anotadas); cópia e importado são novos, sem id.
    const loadEx = (raw) => Object.assign(copyEx(raw), { id: raw.id || '' });
    // Lista plana -> blocos: exercícios seguidos com a mesma chave viram um conjugado.
    const toBlocks = (list) => {
        const blocks = [];
        (list || []).forEach((raw) => {
            const key = raw.group_key || '';
            const last = blocks[blocks.length - 1];
            if (key && last && last.key === key) last.items.push(loadEx(raw));
            else blocks.push({ uid: uid(), key, items: [loadEx(raw)] });
        });
        return blocks;
    };
    const toSession = (s) => ({ uid: uid(), id: s.id || '', name: s.name || '', blocks: toBlocks(s.exercises) });
    const letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    const sessions = (data.sessions || []).map(toSession);
    if (!sessions.length) sessions.push({ uid: uid(), name: 'Treino A', blocks: [] });
    // Treino que já existe: exercício com o GIF fica com o GIF (o vídeo do personal entra só nos novos ou se ele trocar)
    if (data.isEdit && Array.isArray(data.myVideos) && data.myVideos.length) {
        const ownUrls = new Set(data.myVideos.map(v => v.url));
        sessions.forEach(s => s.blocks.forEach(b => b.items.forEach(ex => { if (ex.name && !ownUrls.has(ex.video_url)) ex.keep_gif = 1; })));
    }

    return {
        sessions,
        catalog: Array.isArray(data.catalog) ? data.catalog : [],
        myVideos: Array.isArray(data.myVideos) ? data.myVideos : [],
        canVideo: Array.isArray(data.myVideos),
        vid: null, vQ: '', vBusy: false, vPct: 0, vErr: '',
        imports: Array.isArray(data.imports) ? data.imports : [],
        // Depois de salvar, a página recarrega no editor: volta para a mesma sessão e posição da tela.
        active: (() => {
            try {
                const keep = JSON.parse(sessionStorage.getItem('wk-keep') || 'null');
                sessionStorage.removeItem('wk-keep');
                if (!keep || Date.now() - keep.t > 60000) return 0;
                if (keep.y) setTimeout(() => window.scrollTo(0, keep.y), 50);
                return Math.max(0, Math.min(keep.active | 0, sessions.length - 1));
            } catch (e) { return 0; }
        })(),
        reorder: false,
        renaming: false,
        renameValue: '',
        menu: null,
        picker: null,
        query: '',
        customName: '',
        importOpen: false,
        copyOpen: false,
        copyQ: '',
        copiedFrom: '',
        mode: 'novo',
        error: '',

        current() { return this.sessions[this.active]; },
        closeAll() { if (this.vBusy) return; this.vid = null; this.picker = null; this.importOpen = false; this.copyOpen = false; this.menu = null; this.renaming = false; },
        blockLabel(b) { return ({ 1: '', 2: 'Bi-set', 3: 'Tri-set' })[b.items.length] ?? 'Circuito'; },

        // Sessões
        addSession() {
            const used = this.sessions.map(s => s.name);
            let name = 'Treino ' + letters[this.sessions.length % 26];
            for (const l of letters) { if (!used.includes('Treino ' + l)) { name = 'Treino ' + l; break; } }
            this.sessions.push({ uid: uid(), name, blocks: [] });
            this.active = this.sessions.length - 1;
            this.addBlock();
        },
        moveSession(i, dir) {
            const j = i + dir;
            if (j < 0 || j >= this.sessions.length) return;
            const [s] = this.sessions.splice(i, 1);
            this.sessions.splice(j, 0, s);
            if (this.active === i) this.active = j; else if (this.active === j) this.active = i;
        },
        startRename() {
            this.renameValue = this.current().name;
            this.renaming = true;
            this.$nextTick(() => this.$refs.renameInput && this.$refs.renameInput.select());
        },
        saveRename() {
            const v = (this.renameValue || '').trim();
            if (v) this.current().name = v.slice(0, 120);
            this.renaming = false;
        },
        duplicateSession() {
            const s = this.current();
            const copy = { uid: uid(), name: (s.name + ' (cópia)').slice(0, 120), blocks: s.blocks.map(b => ({ uid: uid(), key: '', items: b.items.map(copyEx) })) };
            this.sessions.splice(this.active + 1, 0, copy);
            this.active += 1;
        },
        removeSession() {
            if (this.sessions.length < 2) return;
            if (!confirm('Remover a sessão "' + (this.current().name || 'sem nome') + '" e todos os exercícios dela?')) return;
            this.sessions.splice(this.active, 1);
            this.active = Math.max(0, this.active - 1);
        },
        importSession(sess) {
            const s = toSession(sess);
            const cur = this.current();
            const curEmpty = cur && cur.blocks.every(b => b.items.every(e => !e.name));
            if (curEmpty) { s.name = cur.name && !/^Treino [A-Z]$/.test(cur.name) ? cur.name : s.name; this.sessions.splice(this.active, 1, s); }
            else { this.sessions.push(s); this.active = this.sessions.length - 1; }
            this.importOpen = false;
        },

        // Criar treino: copiar o treino inteiro de outro aluno / ir para IA ou Biblioteca com o aluno escolhido
        copyPlan(plan) {
            const hasWork = this.sessions.some(s => s.blocks.some(b => b.items.some(e => e.name)));
            if (hasWork && !confirm('Trocar o que você já montou aqui pelo treino "' + (plan.name || plan.label) + '"?')) return;
            const list = (plan.sessions || []).map(toSession);
            if (!list.length) return;
            this.sessions = list;
            this.active = 0;
            const nameIn = document.querySelector('#wk-form input[name=name]');
            const goalIn = document.querySelector('#wk-form input[name=goal]');
            if (nameIn && !nameIn.value.trim() && plan.name) nameIn.value = plan.name.replace(/\s+[–-]\s+[^–-]+$/, '');
            if (goalIn && !goalIn.value.trim() && plan.goal) goalIn.value = plan.goal;
            const notesIn = document.querySelector('#wk-form textarea[name=notes]');
            if (notesIn && !notesIn.value.trim() && plan.notes) notesIn.value = plan.notes;
            this.copiedFrom = (plan.name || '') + (plan.student ? ' (' + plan.student + ')' : '');
            this.mode = 'copia';
            this.copyOpen = false;
            this.$nextTick(() => document.getElementById('wk-form').scrollIntoView({ behavior: 'smooth', block: 'start' }));
        },
        goWithStudent(url, param) {
            const sel = document.querySelector('#wk-form select[name=student_id]');
            const id = sel ? sel.value : '';
            window.location.href = id ? url + (url.includes('?') ? '&' : '?') + param + '=' + encodeURIComponent(id) : url;
        },

        // Exercícios
        addBlock() {
            const last = this.current().blocks[this.current().blocks.length - 1];
            const b = { uid: uid(), key: '', items: [blankLike(last ? last.items[last.items.length - 1] : null)] };
            this.current().blocks.push(b);
            this.openPicker(this.current().blocks.length - 1, 0);
        },
        // Botão do fim da lista: adiciona igual ao do topo e, ao escolher, a tela fica no exercício novo.
        addBlockBottom() {
            this.addBlock();
            const uidNew = this.current().blocks[this.current().blocks.length - 1].uid;
            clearInterval(this._bottomWait);
            let tries = 0;
            this._bottomWait = setInterval(() => {
                if (this.picker && ++tries < 1200) return;
                clearInterval(this._bottomWait);
                this.$nextTick(() => {
                    const i = this.current().blocks.findIndex(b => b.uid === uidNew);
                    const el = i >= 0 ? this.$root.querySelectorAll('.wk-blocks > .wk-block')[i] : null;
                    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                });
            }, 150);
        },
        addConjugate(bi) {
            const b = this.current().blocks[bi];
            b.items.push(blankLike(b.items[b.items.length - 1]));
            this.openPicker(bi, b.items.length - 1);
        },
        moveBlock(i, dir) {
            const list = this.current().blocks;
            const j = i + dir;
            if (j < 0 || j >= list.length) return;
            const [b] = list.splice(i, 1);
            list.splice(j, 0, b);
        },
        duplicateExercise(bi, ei) {
            const b = this.current().blocks[bi];
            b.items.splice(ei + 1, 0, copyEx(b.items[ei]));
        },
        splitExercise(bi, ei) {
            const list = this.current().blocks;
            const [ex] = list[bi].items.splice(ei, 1);
            list.splice(bi + 1, 0, { uid: uid(), key: '', items: [ex] });
        },
        removeExercise(bi, ei) {
            const list = this.current().blocks;
            list[bi].items.splice(ei, 1);
            if (!list[bi].items.length) list.splice(bi, 1);
        },

        // Catálogo
        openPicker(bi, ei) {
            this.picker = { bi, ei };
            this.query = '';
            this.customName = '';
            this.$nextTick(() => this.$refs.pickerSearch && this.$refs.pickerSearch.focus());
        },
        pickerTarget() {
            if (!this.picker) return null;
            const b = this.current().blocks[this.picker.bi];
            return b ? b.items[this.picker.ei] : null;
        },
        filteredCatalog() {
            const norm = (t) => (t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
            const q = norm(this.query).trim();
            const list = q ? this.catalog.filter(i => norm(i.name).includes(q)) : this.catalog;
            return list.slice(0, 150);
        },
        applyCatalog(item) {
            const ex = this.pickerTarget();
            if (ex) {
                const own = this.myVideos.find(v => v.key === this.keyOf(item.name));
                ex.name = item.name; ex.video_url = own ? own.url : (item.media_url || ''); ex.custom_exercise = 0; ex.keep_gif = 0;
            }
            this.picker = null;
        },
        applyCustom() {
            const name = (this.customName || '').trim();
            if (!name) return;
            const ex = this.pickerTarget();
            if (ex) {
                const own = this.myVideos.find(v => v.key === this.keyOf(name));
                ex.name = name.slice(0, 120); ex.video_url = own ? own.url : ''; ex.custom_exercise = 1; ex.keep_gif = 0;
            }
            this.picker = null;
        },

        // Vídeo do exercício: GIF da plataforma ou vídeo do próprio personal
        isVideo(url) { return /\.(mp4|webm|mov)(\?|$)/i.test(url || ''); },
        isMine(url) { return !!url && this.myVideos.some(v => v.url === url); },
        posterOf(url) {
            const v = this.myVideos.find(x => x.url === url);
            if (v && v.poster) return v.poster;
            // vídeo 3D do catálogo: a capa fica ao lado, com o mesmo nome em .jpg
            return /\/media\/exercicios\//.test(url || '') ? String(url).replace(/\.(mp4|webm|mov)(\?.*)?$/i, '.jpg') : '';
        },
        keyOf(name) { return (name || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim(); },
        gifFor(name) { const k = this.keyOf(name); const c = k && this.catalog.find(i => this.keyOf(i.name) === k); return c ? (c.media_url || '') : ''; },
        openVideo(bi, ei) { this.vid = { bi, ei }; this.vQ = ''; this.vErr = ''; this.vPct = 0; },
        vidEx() { if (!this.vid) return null; const b = this.current().blocks[this.vid.bi]; return b ? b.items[this.vid.ei] : null; },
        vidMatches() { const ex = this.vidEx(); const k = ex ? this.keyOf(ex.name) : ''; return this.myVideos.filter(v => v.key === k); },
        vidOthers() {
            const ex = this.vidEx(); const k = ex ? this.keyOf(ex.name) : ''; const q = this.keyOf(this.vQ);
            return this.myVideos.filter(v => v.key !== k && (!q || v.key.includes(q))).slice(0, 40);
        },
        applyVideo(v) { const ex = this.vidEx(); if (ex) { ex.video_url = v.url; ex.keep_gif = 0; } this.vid = null; },
        applyGif() { const ex = this.vidEx(); if (ex) { ex.video_url = this.gifFor(ex.name); ex.keep_gif = 1; } this.vid = null; },
        async uploadForEx(file) {
            const ex = this.vidEx();
            if (!ex || !file) return;
            const c = this.catalog.find(i => this.keyOf(i.name) === this.keyOf(ex.name));
            this.vBusy = true; this.vPct = 0; this.vErr = '';
            try {
                const v = await apxVideo.upload({ file, name: ex.name, group: c && c.group ? c.group : '' }, (p) => this.vPct = p);
                this.myVideos.unshift(v);
                ex.video_url = v.url; ex.keep_gif = 0;
                this.vBusy = false;
                this.vid = null;
            } catch (e) { this.vErr = e.message; this.vBusy = false; }
        },

        // Envio
        flat(s) {
            const rows = [];
            s.blocks.forEach(b => {
                const items = b.items.filter(e => e.name);
                items.forEach(ex => rows.push({ ex, group: items.length > 1 ? b.uid : '' }));
            });
            return rows;
        },
        // Exercícios com anotações do aluno que saem do treino (removidos ou trocados). Mesma regra do servidor.
        lostLogs() {
            const rows = this.sessions.flatMap(s => this.flat(s).map(r => ({ id: String(r.ex.id || ''), key: this.keyOf(r.ex.name) })));
            const kept = (l) => rows.findIndex(r => r.id === String(l.id) && r.key === this.keyOf(l.name));
            const missing = (Array.isArray(data.logged) ? data.logged : []).filter(l => { const i = kept(l); if (i >= 0) rows.splice(i, 1); return i < 0; });
            return missing.filter(l => { const i = rows.findIndex(r => r.key === this.keyOf(l.name)); if (i >= 0) rows.splice(i, 1); return i < 0; });
        },
        summary() {
            const n = this.sessions.reduce((t, s) => t + this.flat(s).length, 0);
            return this.sessions.length + (this.sessions.length === 1 ? ' sessão' : ' sessões') + ' · ' + n + (n === 1 ? ' exercício' : ' exercícios');
        },
        checkBeforeSubmit(e) {
            this.error = '';
            for (let i = 0; i < this.sessions.length; i++) {
                const s = this.sessions[i];
                if (!(s.name || '').trim()) { this.active = i; this.error = 'Dê um nome para a sessão ' + (i + 1) + ' (botão Renomear).'; break; }
                if (!this.flat(s).length) { this.active = i; this.error = 'A sessão "' + s.name + '" está sem exercícios. Adicione pelo menos um ou remova a sessão.'; break; }
            }
            if (this.error) { e.preventDefault(); window.scrollTo({ top: 0, behavior: 'smooth' }); return; }
            @if($isEdit)
            const lost = this.lostLogs();
            if (lost.length && !confirm('ATENÇÃO: salvar agora apaga o que o aluno já anotou em:\n\n' + lost.map(l => '• ' + l.text).join('\n') + '\n\nNão dá para desfazer. Salvar mesmo assim?')) { e.preventDefault(); return; }
            this.$refs.confirmLoss.value = lost.length ? '1' : '0';
            @endif
            @if(! isset($aiReview))
            try { sessionStorage.setItem('wk-keep', JSON.stringify({ active: this.active, y: window.scrollY, t: Date.now() })); } catch (err) {}
            @endif
        },
    };
}
</script>
@if(! isset($aiReview) && auth()->user()?->role === 'personal')
    @include('personal.library._video_upload')
@endif
