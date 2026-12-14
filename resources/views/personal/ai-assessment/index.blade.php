@extends('layouts.app')
@section('title', 'Avaliação com IA')
@section('theme', 'light')

@php
    $goals = [
        'Hipertrofia' => ['💪', 'Hipertrofia', 'ganho de massa'],
        'Emagrecimento' => ['🔥', 'Emagrecimento', 'perda de gordura'],
        'Resistência' => ['🏃', 'Resistência', 'muscular'],
        'Força' => ['🏋️', 'Força', 'carga máxima'],
        'Correção Postural' => ['🧍', 'Postura', 'correção postural'],
    ];
    $levels = ['Iniciante' => 'nunca treinou ou parou há tempo', 'Intermediário' => 'treina há 6 meses ou mais', 'Avançado' => 'treina sério há anos'];
    $locations = ['academia' => '🏢 Academia completa', 'casa' => '🏠 Em casa (halter/elástico)', 'ar_livre' => '🌳 Ao ar livre / peso do corpo'];
    $chips = [
        'Priorizar glúteos e posterior de coxa', 'Foco em membros superiores', 'Evitar impacto — dor no joelho',
        'Reabilitação pós-lesão no ombro', 'Treino funcional com mobilidade', 'Aeróbico + musculação',
        'Alta intensidade — aluno bem condicionado', 'Aluno cansado — treino mais leve',
        'Terceira idade — baixo impacto', 'Gestante — treino adaptado', 'Condicionamento cardiovascular',
    ];
    $mode = old('mode', 'fotos') === 'sem_fotos' ? 'sem_fotos' : 'fotos';
    $quotaLeft = $quota['remaining'] ?? null;
    $poses = [
        'front' => ['photo_front', 'Frente', 'de frente, braços soltos', '<circle cx="20" cy="9" r="7"/><path d="M20 16v30M20 46l-7 30M20 46l7 30M20 23l-11 19M20 23l11 19"/>'],
        'side_right' => ['photo_side_right', 'Lado direito', 'perfil, olhando à direita', '<circle cx="21" cy="9" r="7"/><path d="M20 16v30M20 46l-2 30M20 46l3 30M20 24l2 20"/><path d="M27 8l3 1"/>'],
        'side_left' => ['photo_side_left', 'Lado esquerdo', 'perfil, olhando à esquerda', '<circle cx="19" cy="9" r="7"/><path d="M20 16v30M20 46l2 30M20 46l-3 30M20 24l-2 20"/><path d="M13 8l-3 1"/>'],
        'back' => ['photo_back', 'Costas', 'de costas, braços soltos', '<circle cx="20" cy="9" r="7"/><path d="M20 16v30M20 46l-7 30M20 46l7 30M20 23l-11 19M20 23l11 19M14 24h12"/>'],
    ];
@endphp

@section('content')
<style>
    .ia [hidden], .ia-load [hidden] { display: none !important; }
    .ia { --ia-line: #ececf3; --ia-mute: #6b6b80; --ia-soft: #f4f5fa; --ia-vio: #8b5cf6; --ia-grad: linear-gradient(135deg, #22d3ee, #a855f7); padding: 14px 0 8px; }
    .ia-top { display: flex; justify-content: space-between; align-items: flex-end; gap: 18px; flex-wrap: wrap; margin-bottom: 20px; }
    .ia-eyebrow { font-size: 11px; letter-spacing: .14em; color: var(--ia-vio); font-weight: 700; text-transform: uppercase; }
    .ia-title { font-size: 28px; font-weight: 800; color: #14141c; margin: 4px 0 4px; }
    .ia-sub { color: var(--ia-mute); font-size: 14.5px; }
    .ia-quota { background: #fff; border: 1px solid var(--ia-line); border-radius: 14px; padding: 11px 16px; min-width: 240px; }
    .ia-quota small { color: var(--ia-mute); font-size: 12px; }
    .ia-quota b { display: block; font-size: 15px; margin-top: 2px; color: #14141c; }
    .ia-qbar { height: 7px; border-radius: 9px; background: #eef0f6; margin-top: 8px; overflow: hidden; }
    .ia-qbar i { display: block; height: 100%; background: var(--ia-grad); }
    .ia-alert { border-radius: 14px; padding: 13px 16px; margin-bottom: 16px; font-size: 14px; border: 1px solid #fecdd3; background: #fff1f2; color: #9f1239; }
    .ia-alert b { display: block; margin-bottom: 2px; }
    .ia-grid { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 20px; align-items: start; }
    .ia-card { background: #fff; border: 1px solid var(--ia-line); border-radius: 18px; padding: 20px 22px; margin-bottom: 16px; box-shadow: 0 1px 2px rgba(20, 20, 40, .04); }
    .ia-step { display: flex; align-items: center; gap: 12px; margin-bottom: 14px; }
    .ia-step > span { width: 28px; height: 28px; border-radius: 9px; background: var(--ia-grad); color: #fff; font-weight: 800; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }
    .ia-step h2 { font-size: 17px; font-weight: 700; color: #14141c; }
    .ia-docs { display: flex; flex-direction: column; gap: 8px; margin-bottom: 12px; }
    .ia-doc { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border: 1.5px solid #e2e4ee; border-radius: 12px; cursor: pointer; font-size: 13.5px; }
    .ia-doc:has(input:checked) { border-color: var(--ia-vio); background: #faf8ff; }
    .ia-doc input { width: 18px; height: 18px; accent-color: #7c3aed; flex-shrink: 0; }
    .ia-doc b { font-weight: 700; color: #14141c; } .ia-doc small { color: #77728a; margin-left: auto; white-space: nowrap; }
    .ia-docs-empty { font-size: 13px; color: #77728a; }
    .ia-docup { display: flex; align-items: center; gap: 10px; padding: 12px 14px; border: 2px dashed #ddd6fe; border-radius: 12px; background: #faf8ff; cursor: pointer; font-size: 13.5px; font-weight: 600; color: #4c1d95; }
    .ia-step em { font-style: normal; color: #8b8ba0; font-size: 12.5px; margin-left: auto; text-align: right; }
    .ia-lbl { font-size: 13px; font-weight: 700; margin: 16px 0 8px; color: #2a2a3a; }
    .ia-lbl small { font-weight: 400; color: #8b8ba0; }

    /* aluno */
    .ia-combo { position: relative; }
    .ia-input { width: 100%; border: 1.5px solid #e2e4ee; border-radius: 12px; padding: 12px 44px 12px 14px; font: inherit; font-size: 14.5px; color: #14141c; background: #fff; }
    .ia-input:focus, .ia-text:focus { outline: none; border-color: var(--ia-vio); box-shadow: 0 0 0 3px rgba(139, 92, 246, .15); }
    .ia-combo-tg { position: absolute; top: 0; right: 0; bottom: 0; width: 42px; display: flex; align-items: center; justify-content: center; color: #8b8ba0; }
    .ia-combo-menu { position: absolute; z-index: 40; left: 0; right: 0; margin-top: 6px; background: #fff; border: 1px solid #e2e4ee; border-radius: 12px; box-shadow: 0 14px 32px rgba(20, 20, 40, .14); max-height: 280px; overflow-y: auto; padding: 5px; }
    .ia-combo-item { display: flex; align-items: center; gap: 10px; width: 100%; text-align: left; padding: 8px 10px; border-radius: 9px; font-size: 14px; color: #2a2a3a; }
    .ia-combo-item:hover, .ia-combo-item.is-hl { background: #f3efff; color: #5b21b6; }
    .ia-combo-item i { width: 26px; height: 26px; border-radius: 50%; background: var(--ia-grad); color: #fff; font-style: normal; font-weight: 700; font-size: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .ia-combo-empty { padding: 10px; font-size: 13px; color: #8b8ba0; }
    .ia-stu { display: flex; align-items: flex-start; gap: 14px; padding: 14px; border: 1.5px solid var(--ia-vio); border-radius: 14px; background: rgba(139, 92, 246, .04); }
    .ia-av { width: 46px; height: 46px; border-radius: 50%; background: var(--ia-grad); color: #fff; font-weight: 800; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; object-fit: cover; }
    .ia-stu b { font-size: 15.5px; color: #14141c; }
    .ia-stu p { font-size: 12.5px; color: var(--ia-mute); margin-top: 2px; }
    .ia-tags { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 9px; }
    .ia-tag { font-size: 12px; padding: 4px 10px; border-radius: 20px; background: #f1f2f8; color: #3b3b52; }
    .ia-tag.is-warn { background: #fff1f2; color: #be123c; }
    .ia-tag.is-ok { background: #ecfdf5; color: #047857; }
    .ia-stu-hint { font-size: 11.5px; color: #8b8ba0; margin-top: 8px; }
    .ia-link { font-size: 13px; color: var(--ia-vio); font-weight: 700; white-space: nowrap; }

    /* opções */
    .ia-opts { display: grid; gap: 10px; grid-template-columns: repeat(5, minmax(0, 1fr)); }
    .ia-opt input, .ia-pill input, .ia-seg input { position: absolute; opacity: 0; pointer-events: none; }
    .ia-opt span { display: block; height: 100%; border: 1.5px solid #e6e7ef; border-radius: 13px; padding: 12px 8px; text-align: center; font-size: 13px; font-weight: 600; color: #3b3b52; background: #fff; cursor: pointer; transition: .15s; }
    .ia-opt span i { font-style: normal; font-size: 21px; display: block; margin-bottom: 4px; }
    .ia-opt span small { display: block; font-weight: 400; color: #8b8ba0; font-size: 11.5px; margin-top: 2px; }
    .ia-opt input:checked + span { border-color: var(--ia-vio); background: linear-gradient(135deg, rgba(34, 211, 238, .07), rgba(168, 85, 247, .1)); color: #5b21b6; box-shadow: 0 0 0 3px rgba(139, 92, 246, .12); }
    .ia-opt input:focus-visible + span, .ia-pill input:focus-visible + span, .ia-seg input:focus-visible + span { outline: 2px solid var(--ia-vio); outline-offset: 2px; }
    .ia-row { display: flex; flex-wrap: wrap; gap: 0 30px; }
    .ia-pills { display: flex; gap: 6px; flex-wrap: wrap; }
    .ia-pill { position: relative; }
    .ia-pill span { display: inline-block; padding: 8px 13px; border-radius: 10px; border: 1.5px solid #e6e7ef; font-size: 13px; font-weight: 600; color: #3b3b52; background: #fff; cursor: pointer; transition: .15s; }
    .ia-pill input:checked + span { background: #14141c; color: #fff; border-color: #14141c; }
    .ia-pill span:hover { border-color: #c9cbe0; }

    /* modo */
    .ia-seg { display: flex; background: var(--ia-soft); border-radius: 13px; padding: 4px; gap: 4px; margin-bottom: 16px; }
    .ia-seg label { flex: 1; position: relative; }
    .ia-seg span { display: block; text-align: center; padding: 10px; border-radius: 10px; font-size: 14px; font-weight: 700; color: var(--ia-mute); cursor: pointer; }
    .ia-seg span small { display: block; font-weight: 400; font-size: 11.5px; color: #8b8ba0; }
    .ia-seg input:checked + span { background: #fff; color: #14141c; box-shadow: 0 1px 4px rgba(20, 20, 40, .12); }
    .ia[data-mode="fotos"] .ia-only-noimg, .ia[data-mode="sem_fotos"] .ia-only-photos { display: none !important; }

    /* fotos */
    .ia-reuse { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; background: #ecfeff; border: 1px solid #a5f3fc; border-radius: 13px; padding: 11px 14px; margin-bottom: 14px; font-size: 13.5px; color: #155e75; }
    .ia-reuse b { color: #0e7490; }
    .ia-reuse-thumbs { display: flex; gap: 6px; }
    .ia-reuse-thumbs img { width: 38px; height: 50px; object-fit: cover; border-radius: 7px; border: 1px solid #a5f3fc; }
    .ia-reuse-acts { margin-left: auto; display: flex; gap: 8px; }
    .ia-btn-cyan { background: #0e7490; color: #fff; padding: 8px 13px; border-radius: 9px; font-weight: 700; font-size: 12.5px; }
    .ia-btn-ghost { padding: 8px 12px; border-radius: 9px; font-size: 12.5px; color: #155e75; border: 1px solid #a5f3fc; background: #fff; }
    .ia-photos { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    .ia-ph { position: relative; border: 2px dashed #d9dbe7; border-radius: 14px; height: 230px; overflow: hidden; background: #fafbfd; transition: .15s; }
    .ia-ph.is-over { border-color: var(--ia-vio); background: #f5f0ff; }
    .ia-ph.is-missing { border-color: #f43f5e; background: #fff5f6; }
    .ia-ph-empty { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; text-align: center; padding: 10px 10px 92px; font-size: 12px; color: #8b8ba0; }
    .ia-ph-empty svg { width: 44px; height: 44px; margin-bottom: 4px; }
    .ia-ph-empty b { color: #14141c; font-size: 13.5px; }
    .ia-ph-acts { position: absolute; left: 10px; right: 10px; bottom: 10px; display: flex; flex-direction: column; gap: 6px; }
    .ia-ph-acts button { display: flex; align-items: center; justify-content: center; gap: 6px; padding: 8px; border-radius: 9px; font-size: 12.5px; font-weight: 700; }
    .ia-ph-cam { background: #14141c; color: #fff; }
    .ia-ph-gal { background: #fff; color: #3b3b52; border: 1.5px solid #e2e4ee; }
    .ia-ph-img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .ia-ph-done { display: none; position: absolute; left: 0; right: 0; bottom: 0; padding: 26px 10px 9px; background: linear-gradient(180deg, transparent, rgba(0, 0, 0, .72)); color: #fff; font-size: 12.5px; font-weight: 700; align-items: center; gap: 6px; }
    .ia-ph-done button { margin-left: auto; font-size: 11.5px; font-weight: 600; padding: 4px 9px; border-radius: 7px; background: rgba(255, 255, 255, .2); color: #fff; }
    .ia-ph-ok { display: none; position: absolute; top: 8px; right: 8px; width: 24px; height: 24px; border-radius: 50%; background: #10b981; color: #fff; font-size: 13px; font-weight: 900; align-items: center; justify-content: center; box-shadow: 0 0 0 3px #fff; }
    .ia-ph.is-done, .ia-ph.is-reused { border-style: solid; border-color: #10b981; }
    .ia-ph.is-reused { border-color: #22d3ee; }
    .ia-ph.is-done .ia-ph-empty, .ia-ph.is-done .ia-ph-acts, .ia-ph.is-reused .ia-ph-empty, .ia-ph.is-reused .ia-ph-acts { display: none; }
    .ia-ph.is-done .ia-ph-done, .ia-ph.is-reused .ia-ph-done, .ia-ph.is-done .ia-ph-ok, .ia-ph.is-reused .ia-ph-ok { display: flex; }
    .ia-ph.is-reused .ia-ph-ok { background: #0891b2; }
    .ia-drop { margin-top: 12px; border: 1.5px dashed #c4b5fd; border-radius: 13px; padding: 13px; text-align: center; font-size: 13px; color: #6d28d9; background: rgba(139, 92, 246, .04); cursor: pointer; transition: .15s; }
    .ia-drop.is-over { background: rgba(139, 92, 246, .12); border-color: var(--ia-vio); }
    .ia-drop small { display: block; color: #8b8ba0; margin-top: 2px; font-size: 11.5px; }
    .ia-xbox { margin-top: 12px; border: 1px solid var(--ia-line); border-radius: 13px; padding: 12px 14px; background: #fff; transition: .15s; }
    .ia-xbox.is-over { border-color: var(--ia-vio); background: rgba(139, 92, 246, .05); }
    .ia-xhead { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .ia-xhead b { font-size: 14px; color: #14141c; }
    .ia-xcount { font-size: 12px; color: var(--ia-mute); margin-left: 4px; }
    .ia-xhead small { display: block; font-size: 12px; color: #8b8ba0; margin-top: 2px; max-width: 520px; }
    .ia-xbtn { border: 1.5px solid #c4b5fd; color: #6d28d9; background: rgba(139, 92, 246, .06); border-radius: 10px; padding: 8px 14px; font-size: 13px; font-weight: 600; white-space: nowrap; }
    .ia-xbtn:hover { background: rgba(139, 92, 246, .14); }
    .ia-xbtn:disabled { opacity: .45; cursor: not-allowed; }
    .ia-extras { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 8px; margin-top: 10px; }
    .ia-extra { position: relative; border-radius: 10px; overflow: hidden; aspect-ratio: 3 / 4; border: 1px solid #e2e4ee; }
    .ia-extra img { width: 100%; height: 100%; object-fit: cover; }
    .ia-extra span { position: absolute; left: 4px; top: 4px; font-size: 10px; background: rgba(0, 0, 0, .6); color: #fff; padding: 1px 6px; border-radius: 6px; }
    .ia-extra button { position: absolute; right: 4px; top: 4px; width: 20px; height: 20px; border-radius: 50%; background: rgba(0, 0, 0, .6); color: #fff; font-size: 12px; line-height: 20px; }
    .ia-tip { font-size: 12px; color: #8b8ba0; margin-top: 10px; }

    /* recado */
    .ia-chips { display: flex; gap: 7px; flex-wrap: wrap; margin-bottom: 10px; }
    .ia-chip { padding: 7px 12px; border-radius: 20px; border: 1.5px solid #e6e7ef; font-size: 12.5px; color: #3b3b52; background: #fff; transition: .15s; }
    .ia-chip:hover { border-color: #a5f3fc; }
    .ia-chip.is-on { border-color: #22d3ee; background: #ecfeff; color: #0e7490; font-weight: 600; }
    .ia-chip.is-on::before { content: "✓ "; }
    .ia-textwrap { position: relative; }
    .ia-text { width: 100%; border: 1.5px solid #e2e4ee; border-radius: 13px; padding: 12px 52px 12px 14px; font: inherit; font-size: 13.5px; min-height: 84px; resize: vertical; color: #14141c; background: #fff; }
    .ia-mic { position: absolute; right: 10px; bottom: 12px; width: 34px; height: 34px; border-radius: 50%; background: #14141c; color: #fff; display: flex; align-items: center; justify-content: center; }
    .ia-mic.is-rec { background: #ef4444; box-shadow: 0 0 0 5px rgba(239, 68, 68, .2); animation: ia-pulse 1.2s infinite; }
    @keyframes ia-pulse { 50% { box-shadow: 0 0 0 9px rgba(239, 68, 68, .08); } }
    .ia-mic-hint { font-size: 12px; color: #ef4444; margin-top: 6px; }

    /* lateral */
    .ia-aside { position: sticky; top: 16px; }
    .ia-aside .ia-card { padding: 18px; }
    .ia-aside h3 { font-size: 14.5px; font-weight: 700; margin-bottom: 10px; color: #14141c; }
    .ia-sum { font-size: 13px; display: flex; justify-content: space-between; gap: 10px; padding: 7px 0; border-bottom: 1px solid #f1f2f8; color: #14141c; }
    .ia-sum span { color: var(--ia-mute); }
    .ia-sum b { font-weight: 600; text-align: right; }
    .ia-note { font-size: 12px; color: #8b8ba0; margin-top: 10px; }
    .ia-hist { display: flex; gap: 10px; align-items: center; padding: 8px 0; border-bottom: 1px solid #f1f2f8; font-size: 13px; }
    .ia-hist:last-child { border-bottom: 0; }
    .ia-hist > i { width: 34px; height: 34px; border-radius: 9px; background: var(--ia-soft); display: flex; align-items: center; justify-content: center; font-style: normal; flex-shrink: 0; }
    .ia-hist button { text-align: left; color: #14141c; font-weight: 600; }
    .ia-hist button:hover { color: var(--ia-vio); }
    .ia-hist small { display: block; color: #8b8ba0; font-size: 11.5px; font-weight: 400; }
    .ia-hist a { margin-left: auto; font-size: 11.5px; font-weight: 700; color: var(--ia-vio); padding: 4px 8px; border-radius: 7px; border: 1px solid #e9e3ff; }
    .ia-empty { font-size: 12.5px; color: #8b8ba0; }

    /* barra */
    .ia-bar { position: sticky; bottom: 12px; z-index: 20; display: flex; flex-wrap: wrap; align-items: center; gap: 12px 18px; padding: 12px 14px 12px 20px; border-radius: 18px; background: #0b0b10; color: #fff; box-shadow: 0 18px 40px rgba(17, 17, 34, .28); border: 1px solid rgba(139, 92, 246, .35); }
    .ia-checks { display: flex; gap: 14px; flex-wrap: wrap; font-size: 13px; color: #a1a1b5; }
    .ia-checks span::before { content: "○ "; color: #6b6b80; }
    .ia-checks span.is-ok { color: #e5e7eb; }
    .ia-checks span.is-ok::before { content: "✓ "; color: #34d399; font-weight: 900; }
    .ia-checks span.is-warn { color: #fbbf24; }
    .ia-go { margin-left: auto; display: flex; align-items: center; gap: 10px; background: var(--ia-grad); padding: 11px 20px; border-radius: 13px; font-weight: 800; font-size: 15px; color: #fff; text-align: left; }
    .ia-go small { display: block; font-weight: 400; font-size: 11px; opacity: .9; }
    .ia-go:disabled { background: #3b3b4a; color: #a1a1b5; cursor: not-allowed; }

    /* carregando */
    .ia-load { position: fixed; inset: 0; z-index: 80; display: none; align-items: center; justify-content: center; background: rgba(11, 11, 16, .82); backdrop-filter: blur(4px); }
    .ia-load.is-on { display: flex; }
    .ia-load-box { background: #fff; border-radius: 22px; padding: 30px 28px; width: min(420px, 92vw); text-align: center; }
    .ia-spin { width: 64px; height: 64px; margin: 0 auto 18px; border-radius: 50%; border: 5px solid #ede9fe; border-top-color: #8b5cf6; border-right-color: #22d3ee; animation: ia-rot 1s linear infinite; }
    @keyframes ia-rot { to { transform: rotate(360deg); } }
    .ia-load-box h3 { font-size: 19px; font-weight: 800; color: #14141c; }
    .ia-load-steps { text-align: left; margin: 16px 0 6px; display: flex; flex-direction: column; gap: 8px; font-size: 13.5px; color: #8b8ba0; }
    .ia-load-steps li { list-style: none; display: flex; gap: 8px; align-items: center; }
    .ia-load-steps li::before { content: ""; width: 16px; height: 16px; border-radius: 50%; border: 2px solid #e2e4ee; flex-shrink: 0; }
    .ia-load-steps li.is-now { color: #14141c; font-weight: 600; }
    .ia-load-steps li.is-now::before { border-color: #8b5cf6; border-top-color: transparent; animation: ia-rot .8s linear infinite; }
    .ia-load-steps li.is-done { color: #047857; }
    .ia-load-steps li.is-done::before { background: #10b981; border-color: #10b981; }
    .ia-load-box p { font-size: 12px; color: #8b8ba0; margin-top: 12px; }

    @media (max-width: 1180px) { .ia-grid { grid-template-columns: 1fr; } .ia-aside { position: static; display: grid; grid-template-columns: 1fr 1fr; gap: 16px; } .ia-aside .ia-card { margin-bottom: 0; } }
    @media (max-width: 860px) { .ia-opts { grid-template-columns: repeat(3, minmax(0, 1fr)); } .ia-photos { grid-template-columns: repeat(2, minmax(0, 1fr)); } .ia-extras { grid-template-columns: repeat(3, minmax(0, 1fr)); } .ia-aside { grid-template-columns: 1fr; } }
    @media (max-width: 520px) { .ia-opts { grid-template-columns: repeat(2, minmax(0, 1fr)); } .ia-card { padding: 16px; } .ia-go { width: 100%; justify-content: center; } }
</style>

<div class="ia" id="ia" data-mode="{{ $mode }}">
    <div class="ia-top">
        <div>
            <div class="ia-eyebrow">Inteligência artificial</div>
            <h1 class="ia-title">Avaliação com IA</h1>
            <p class="ia-sub">Escolha o aluno, diga o que ele precisa e a IA monta o treino. Com fotos ela também analisa a postura.</p>
        </div>
        @if($quota)
            <div class="ia-quota">
                <small>Uso de IA hoje</small>
                <b>{{ $quota['used_today'] }} de {{ $quota['daily_limit'] }} análises</b>
                <div class="ia-qbar"><i style="width: {{ min(100, round($quota['used_today'] / max(1, $quota['daily_limit']) * 100)) }}%"></i></div>
            </div>
        @endif
    </div>

    @if ($errors->has('ai'))
        <div class="ia-alert"><b>A IA não conseguiu terminar</b>{{ $errors->first('ai') }}</div>
    @elseif ($errors->any())
        <div class="ia-alert"><b>Confira os campos</b>{{ $errors->first() }}</div>
    @endif

    <form id="ia-form" method="POST" enctype="multipart/form-data" novalidate
          action="{{ $mode === 'fotos' ? route('personal.ai-assessment.analyze') : route('personal.ai-assessment.analyze-no-images') }}"
          data-url-photos="{{ route('personal.ai-assessment.analyze') }}"
          data-url-noimg="{{ route('personal.ai-assessment.analyze-no-images') }}">
        @csrf
        <input type="hidden" name="reuse_source_type" id="reuse_source_type" value="">
        <input type="hidden" name="reuse_source_id" id="reuse_source_id" value="">
        <input type="hidden" name="reuse_front" id="reuse_front" value="">
        <input type="hidden" name="reuse_side_right" id="reuse_side_right" value="">
        <input type="hidden" name="reuse_side_left" id="reuse_side_left" value="">
        <input type="hidden" name="reuse_back" id="reuse_back" value="">
        <input type="hidden" name="reuse_extras" id="reuse_extras" value="">
        <div id="reuse_extra_indices_container"></div>

        <div class="ia-grid">
            <div>
                {{-- 1. Aluno --}}
                <div class="ia-card">
                    <div class="ia-step"><span>1</span><h2>Aluno</h2><em>os dados dele entram sozinhos na análise</em></div>
                    <select id="student_id" name="student_id" class="sr-only" tabindex="-1" aria-hidden="true">
                        <option value="">Selecione...</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}" @selected((string) old('student_id', request('student_id')) === (string) $student->id)>{{ $student->name }}</option>
                        @endforeach
                    </select>
                    <div id="ia-combo" class="ia-combo">
                        <label for="ia-combo-input" class="sr-only">Buscar aluno</label>
                        <input id="ia-combo-input" type="text" class="ia-input" autocomplete="off" placeholder="{{ $students->isEmpty() ? 'Você ainda não tem alunos cadastrados' : 'Digite o nome do aluno...' }}" @disabled($students->isEmpty())>
                        <button type="button" id="ia-combo-toggle" class="ia-combo-tg" aria-label="Abrir lista de alunos">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div id="ia-combo-menu" class="ia-combo-menu" hidden></div>
                    </div>
                    <div id="ia-stu" class="ia-stu" hidden></div>
                </div>

                {{-- 2. Objetivo e rotina --}}
                <div class="ia-card">
                    <div class="ia-step"><span>2</span><h2>Objetivo e rotina</h2></div>
                    <div class="ia-lbl" style="margin-top:0">Objetivo</div>
                    <div class="ia-opts">
                        @foreach($goals as $value => [$emoji, $label, $hint])
                            <label class="ia-opt"><input type="radio" name="goal" value="{{ $value }}" data-label="{{ $label }}" @checked(old('goal', 'Hipertrofia') === $value)><span><i>{{ $emoji }}</i>{{ $label }}<small>{{ $hint }}</small></span></label>
                        @endforeach
                    </div>
                    <div class="ia-row">
                        <div>
                            <div class="ia-lbl">Nível</div>
                            <div class="ia-pills">
                                @foreach($levels as $value => $hint)
                                    <label class="ia-pill" title="{{ $hint }}"><input type="radio" name="experience_level" value="{{ $value }}" @checked(old('experience_level', 'Iniciante') === $value)><span>{{ $value }}</span></label>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <div class="ia-lbl">Dias por semana</div>
                            <div class="ia-pills">
                                <label class="ia-pill" title="A IA escolhe"><input type="radio" name="days_per_week" value="" @checked(old('days_per_week', '') === '')><span>IA</span></label>
                                @foreach([2, 3, 4, 5, 6] as $d)
                                    <label class="ia-pill"><input type="radio" name="days_per_week" value="{{ $d }}" @checked((string) old('days_per_week') === (string) $d)><span>{{ $d }}</span></label>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <div class="ia-lbl">Tempo por treino</div>
                            <div class="ia-pills">
                                <label class="ia-pill" title="A IA escolhe"><input type="radio" name="session_minutes" value="" @checked(old('session_minutes', '') === '')><span>IA</span></label>
                                @foreach([30, 45, 60, 90] as $m)
                                    <label class="ia-pill"><input type="radio" name="session_minutes" value="{{ $m }}" @checked((string) old('session_minutes') === (string) $m)><span>{{ $m }}m</span></label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="ia-lbl">Onde treina</div>
                    <div class="ia-pills">
                        @foreach($locations as $value => $label)
                            <label class="ia-pill"><input type="radio" name="training_location" value="{{ $value }}" @checked(old('training_location', 'academia') === $value)><span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                </div>

                {{-- 3. Com ou sem fotos --}}
                <div class="ia-card">
                    <div class="ia-step"><span>3</span><h2>Como a IA vai avaliar</h2></div>
                    <input type="hidden" name="mode" id="ia-mode-field" value="{{ $mode }}">
                    <div class="ia-seg" role="radiogroup" aria-label="Com ou sem fotos">
                        <label><input type="radio" name="ia_mode" value="fotos" @checked($mode === 'fotos')><span>📸 Com fotos<small>analisa a postura + gera o treino</small></span></label>
                        <label><input type="radio" name="ia_mode" value="sem_fotos" @checked($mode === 'sem_fotos')><span>⚡ Sem fotos<small>só gera o treino, mais rápido</small></span></label>
                    </div>

                    <div class="ia-only-photos">
                        <div id="ia-reuse" class="ia-reuse" hidden>
                            <span>🔁</span>
                            <span><b id="ia-reuse-title">Fotos anteriores encontradas.</b> Quer usar as mesmas?</span>
                            <span id="ia-reuse-thumbs" class="ia-reuse-thumbs"></span>
                            <span class="ia-reuse-acts">
                                <button type="button" id="ia-reuse-apply" class="ia-btn-cyan">Utilizar fotos da última avaliação</button>
                                <button type="button" id="ia-reuse-dismiss" class="ia-btn-ghost">Tirar novas</button>
                            </span>
                        </div>

                        <div class="ia-photos">
                            @foreach($poses as $slot => [$inputId, $label, $hint, $svg])
                                <div class="ia-ph" id="{{ $inputId }}_container" data-slot="{{ $slot }}" data-input="{{ $inputId }}" data-label="{{ $label }}">
                                    <img id="{{ $inputId }}_preview" class="ia-ph-img" alt="Foto {{ $label }}" hidden>
                                    <div class="ia-ph-empty">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="#b4b6c8" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        <b>{{ $label }}</b>{{ $hint }}
                                    </div>
                                    <div class="ia-ph-acts">
                                        <button type="button" class="ia-ph-cam" data-camera="{{ $inputId }}"><svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.66-.89l.82-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.66.89l.82 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><circle cx="12" cy="13" r="3" stroke-width="2"/></svg> Câmera</button>
                                        <button type="button" class="ia-ph-gal" data-gallery="{{ $inputId }}"><svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.59-4.59a2 2 0 012.82 0L16 16m-2-2l1.59-1.59a2 2 0 012.82 0L20 14M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg> Galeria</button>
                                    </div>
                                    <span class="ia-ph-ok">✓</span>
                                    <div class="ia-ph-done"><span class="ia-ph-state">{{ $label }}</span><button type="button" data-clear="{{ $slot }}">Trocar</button></div>
                                    <input id="{{ $inputId }}" name="{{ $inputId }}" type="file" class="sr-only" accept="image/*" tabindex="-1">
                                </div>
                            @endforeach
                        </div>

                        <div id="ia-drop" class="ia-drop" role="button" tabindex="0">
                            Arraste as fotos aqui ou <b>clique para escolher várias de uma vez</b>
                            <small>Preenche Frente, Lado direito, Lado esquerdo e Costas nessa ordem; o que sobrar vai para as fotos extras.</small>
                        </div>
                        <input id="ia-multi" type="file" class="sr-only" accept="image/*" multiple tabindex="-1">
                        <input id="photo_extra" name="photo_extra[]" type="file" class="sr-only" accept="image/*" multiple tabindex="-1">
                        <div id="ia-xbox" class="ia-xbox">
                            <div class="ia-xhead">
                                <div>
                                    <b>Fotos extras</b> <span class="ia-xcount" id="ia-xcount">opcional · até 6</span>
                                    <small>Ex.: agachamento, braços erguidos, avanço, flexão de tronco. Mostram o aluno em movimento e deixam a análise mais completa.</small>
                                </div>
                                <button type="button" id="ia-extra-add" class="ia-xbtn">+ Adicionar fotos extras</button>
                            </div>
                            <input id="ia-extra-pick" type="file" class="sr-only" accept="image/*" multiple tabindex="-1">
                            <div id="ia-extras" class="ia-extras" hidden></div>
                        </div>
                        <p class="ia-tip">Dica: fotos com boa luz, corpo inteiro aparecendo e roupa justa deixam a análise da postura mais precisa.</p>
                    </div>

                    <div class="ia-only-noimg">
                        <label for="description" class="ia-lbl" style="display:block;margin-top:0">Descreva o aluno <small>(físico, postura, condicionamento)</small></label>
                        <textarea id="description" name="description" class="ia-text" rows="3" placeholder="Ex.: ectomorfo, postura curvada, pouca mobilidade na lombar, bom condicionamento...">{{ old('description') }}</textarea>
                    </div>
                </div>

                {{-- 4. Recado --}}
                <div class="ia-card">
                    <div class="ia-step"><span>4</span><h2>Recado para a IA</h2><em>opcional · clique para marcar ou desmarcar</em></div>
                    <div class="ia-chips">
                        @foreach($chips as $chip)
                            <button type="button" class="ia-chip" data-chip="{{ $chip }}">{{ $chip }}</button>
                        @endforeach
                    </div>
                    <div class="ia-textwrap">
                        <label for="additional_notes" class="sr-only">Recado para a IA</label>
                        <textarea id="additional_notes" name="additional_notes" class="ia-text" rows="3" placeholder="Ex.: focar em glúteos hoje; aluno reclamou de cansaço...">{{ old('additional_notes') }}</textarea>
                        <button type="button" id="ia-mic" class="ia-mic" title="Ditar por voz" aria-label="Ditar recado por voz" hidden>
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14a3 3 0 003-3V5a3 3 0 10-6 0v6a3 3 0 003 3zm7-3a7 7 0 01-14 0m7 7v3"/></svg>
                        </button>
                    </div>
                    <p id="ia-mic-hint" class="ia-mic-hint" hidden>Ouvindo... fale o recado e clique no microfone de novo para parar.</p>
                </div>

                {{-- 5. Exames e laudos --}}
                <div class="ia-card">
                    <div class="ia-step"><span>5</span><h2>Exames e laudos</h2><em>opcional · a IA lê e respeita as restrições do médico</em></div>
                    <div id="ia-docs" class="ia-docs"><p class="ia-docs-empty">Escolha o aluno para ver os exames guardados no perfil dele.</p></div>
                    <label class="ia-docup">
                        <span style="font-size:20px;">📎</span>
                        <span id="ia-docup-label">Enviar exame ou laudo novo (PDF ou foto)</span>
                        <input type="file" id="exam_files" name="exam_files[]" accept="application/pdf,image/*" multiple class="sr-only">
                    </label>
                    @error('exam_files.*') <p class="ia-docs-empty" style="color:#be123c;margin-top:6px;">{{ $message }}</p> @enderror
                    <p class="ia-docs-empty" style="margin-top:8px;">Os novos ficam guardados no perfil do aluno, na aba Exames e laudos.</p>
                </div>
            </div>

            <aside class="ia-aside">
                <div class="ia-card">
                    <h3>O que a IA vai gerar</h3>
                    <div class="ia-sum"><span>Aluno</span><b id="sum-student">—</b></div>
                    <div class="ia-sum"><span>Objetivo</span><b id="sum-goal">—</b></div>
                    <div class="ia-sum"><span>Nível</span><b id="sum-level">—</b></div>
                    <div class="ia-sum"><span>Divisão</span><b id="sum-days">—</b></div>
                    <div class="ia-sum"><span>Duração</span><b id="sum-time">—</b></div>
                    <div class="ia-sum"><span>Local</span><b id="sum-place">—</b></div>
                    <div class="ia-sum" style="border:0"><span>Análise da postura</span><b id="sum-posture">—</b></div>
                    <p class="ia-note">Você revisa e ajusta tudo antes de salvar e enviar ao aluno.</p>
                </div>
                <div class="ia-card">
                    <h3>Últimas avaliações com IA</h3>
                    @forelse($history as $h)
                        <div class="ia-hist">
                            <i>{{ $h->front_image_path ? '📸' : '⚡' }}</i>
                            <div style="min-width:0">
                                <button type="button" data-pick-student="{{ $h->student_id }}" title="Fazer nova avaliação deste aluno">{{ $h->student->name ?? 'Aluno removido' }}</button>
                                <small>{{ $h->created_at->format('d/m') }}{{ $h->goal ? ' · ' . $h->goal : '' }} · {{ $h->front_image_path ? 'com fotos' : 'sem fotos' }}</small>
                            </div>
                            <a href="{{ route('personal.ai-assessment.saved-pdf', $h) }}" target="_blank" rel="noopener">PDF</a>
                        </div>
                    @empty
                        <p class="ia-empty">As avaliações que você salvar aparecem aqui.</p>
                    @endforelse
                </div>
            </aside>
        </div>

        <div class="ia-bar">
            <div class="ia-checks">
                <span id="chk-student">Aluno</span>
                <span id="chk-goal" class="is-ok">Objetivo</span>
                <span id="chk-photos" class="ia-only-photos">0 de 4 fotos</span>
                <span id="chk-notes">Recado (opcional)</span>
            </div>
            <button type="submit" id="ia-go" class="ia-go" @disabled($quotaLeft === 0 || $students->isEmpty())>
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                <span><span id="ia-go-label">{{ $mode === 'fotos' ? 'Analisar e gerar treino' : 'Gerar treino com IA' }}</span>
                    <small>
                        @if($quotaLeft === 0)
                            Limite de IA atingido · libera {{ ($quota['blocked_by'] ?? 'day') === 'week' ? 'na segunda-feira' : 'amanhã' }}
                        @elseif($quotaLeft !== null)
                            usa 1 das suas {{ $quotaLeft }} análises restantes
                        @else
                            leva cerca de 30 segundos
                        @endif
                    </small>
                </span>
            </button>
        </div>
    </form>
</div>

<div id="ia-load" class="ia-load" role="alert" aria-live="polite">
    <div class="ia-load-box">
        <div class="ia-spin"></div>
        <h3>A IA está trabalhando...</h3>
        <ul id="ia-load-steps" class="ia-load-steps"></ul>
        <p>Pode levar até 1 minuto. Não feche esta janela.</p>
    </div>
</div>

<script type="application/json" id="ia-students">@json($studentCards)</script>
<script>
(function () {
    const root = document.getElementById('ia');
    const form = document.getElementById('ia-form');
    const select = document.getElementById('student_id');
    const cards = JSON.parse(document.getElementById('ia-students').textContent || '{}');
    const LAST_IMAGES_URL = @json(route('personal.ai-assessment.last-images', ['student' => '__ID__']));
    const SLOTS = ['front', 'side_right', 'side_left', 'back'];
    const INPUT_OF = { front: 'photo_front', side_right: 'photo_side_right', side_left: 'photo_side_left', back: 'photo_back' };
    const $ = (id) => document.getElementById(id);
    const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const norm = (t) => String(t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
    const radio = (name) => form.querySelector(`input[name="${name}"]:checked`);

    /* ---------- Exames e laudos do aluno ---------- */
    const DOCS_URL = @json(route('personal.ai-assessment.documents', ['student' => '__ID__']));
    const OLD_DOC_IDS = @json(array_map('intval', (array) old('doc_ids', [])));
    async function loadDocs(id) {
        const box = $('ia-docs');
        box.innerHTML = '<p class="ia-docs-empty">Carregando exames...</p>';
        try {
            const r = await fetch(DOCS_URL.replace('__ID__', id), { headers: { Accept: 'application/json' } });
            const list = r.ok ? await r.json() : [];
            box.innerHTML = list.length ? '' : '<p class="ia-docs-empty">Nenhum exame guardado para este aluno. Se tiver, envie abaixo.</p>';
            list.forEach((d, i) => {
                const l = document.createElement('label');
                l.className = 'ia-doc';
                l.innerHTML = `<input type="checkbox" name="doc_ids[]" value="${d.id}" ${OLD_DOC_IDS.length ? (OLD_DOC_IDS.includes(d.id) ? 'checked' : '') : (i < 6 ? 'checked' : '')}><span>${esc(d.kind)}: <b>${esc(d.title)}</b></span><small>${esc(d.date || '')}</small>`;
                box.appendChild(l);
            });
        } catch (e) { box.innerHTML = '<p class="ia-docs-empty">Não foi possível carregar os exames agora.</p>'; }
    }
    $('exam_files').addEventListener('change', (e) => {
        if (Array.from(e.target.files).reduce((t, f) => t + f.size, 0) > 15 * 1024 * 1024) {
            alert('Os exames passam de 15 MB juntos. Envie menos arquivos aqui e o resto pela aba Exames e laudos do aluno.');
            e.target.value = '';
        }
        const n = e.target.files.length;
        $('ia-docup-label').textContent = n ? (n === 1 ? e.target.files[0].name : n + ' arquivos escolhidos') : 'Enviar exame ou laudo novo (PDF ou foto)';
    });

    /* ---------- Modo com/sem fotos ---------- */
    function mode() { return radio('ia_mode')?.value || 'fotos'; }
    function applyMode() {
        const m = mode();
        root.dataset.mode = m;
        $('ia-mode-field').value = m;
        form.action = m === 'fotos' ? form.dataset.urlPhotos : form.dataset.urlNoimg;
        $('ia-go-label').textContent = m === 'fotos' ? 'Analisar e gerar treino' : 'Gerar treino com IA';
        // Sem fotos: não envia arquivos nem reaproveitamento; com fotos: não envia a descrição
        form.querySelectorAll('.ia-ph input[type=file], #photo_extra, #reuse_extra_indices_container input, input[id^="reuse_"]').forEach((el) => { el.disabled = m !== 'fotos'; });
        $('description').disabled = m === 'fotos';
        refresh();
    }
    form.querySelectorAll('input[name="ia_mode"]').forEach((r) => r.addEventListener('change', applyMode));

    /* ---------- Busca de aluno ---------- */
    const comboWrap = $('ia-combo'), comboInput = $('ia-combo-input'), menu = $('ia-combo-menu');
    const options = Array.from(select.options).filter((o) => o.value).map((o) => ({ value: o.value, text: o.textContent.trim() }));
    let filtered = options, hl = -1;

    function renderMenu() {
        menu.innerHTML = filtered.length ? '' : '<div class="ia-combo-empty">Nenhum aluno encontrado</div>';
        filtered.forEach((o, i) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'ia-combo-item' + (i === hl ? ' is-hl' : '');
            b.innerHTML = `<i>${esc((cards[o.value] || {}).initial || o.text[0])}</i>${esc(o.text)}`;
            b.addEventListener('mousedown', (e) => e.preventDefault());
            b.addEventListener('click', () => pickStudent(o.value));
            menu.appendChild(b);
        });
    }
    function openMenu() { filtered = options.filter((o) => norm(o.text).includes(norm(comboInput.value))); hl = filtered.length ? 0 : -1; renderMenu(); menu.hidden = false; }
    function closeMenu() { menu.hidden = true; }
    comboInput.addEventListener('focus', openMenu);
    comboInput.addEventListener('input', openMenu);
    $('ia-combo-toggle').addEventListener('click', () => { if (menu.hidden) { comboInput.focus(); openMenu(); } else closeMenu(); });
    comboInput.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); if (menu.hidden) openMenu(); hl = Math.max(0, Math.min(filtered.length - 1, hl + (e.key === 'ArrowDown' ? 1 : -1))); renderMenu(); }
        else if (e.key === 'Enter') { e.preventDefault(); if (filtered[hl]) pickStudent(filtered[hl].value); }
        else if (e.key === 'Escape') closeMenu();
    });
    document.addEventListener('click', (e) => { if (!comboWrap.contains(e.target)) closeMenu(); });

    function pickStudent(id) {
        select.value = id;
        closeMenu();
        loadDocs(id);
        comboInput.value = '';
        renderStudent();
        loadReuse();
        refresh();
    }
    function renderStudent() {
        const box = $('ia-stu');
        const c = cards[select.value];
        if (!select.value || !c) { box.hidden = true; comboWrap.hidden = false; return; }
        const facts = [c.age ? c.age + ' anos' : null, c.weight ? c.weight + ' kg' : null, c.height ? c.height + ' m' : null,
            c.last_ai ? 'última avaliação com IA em ' + c.last_ai : 'primeira avaliação com IA'].filter(Boolean).join(' · ');
        const tags = (c.alerts || []).map((a) => `<span class="ia-tag is-warn">⚠ ${esc(a)}</span>`).join('')
            + (c.plan ? `<span class="ia-tag is-ok">Treino atual: ${esc(c.plan)}</span>` : '<span class="ia-tag">Sem treino ativo</span>');
        const av = c.photo ? `<img class="ia-av" src="${esc(c.photo)}" alt="">` : `<div class="ia-av">${esc(c.initial)}</div>`;
        box.innerHTML = `${av}<div style="flex:1;min-width:0"><b>${esc(c.name)}</b><p>${esc(facts)}</p><div class="ia-tags">${tags}</div>`
            + ((c.alerts || []).length ? '<p class="ia-stu-hint">Lesões e dores da anamnese já vão junto para a IA.</p>' : '')
            + `</div><button type="button" class="ia-link" id="ia-stu-change">Trocar</button>`;
        box.hidden = false;
        comboWrap.hidden = true;
        $('ia-stu-change').addEventListener('click', () => { select.value = ''; clearReuse(); $('ia-reuse').hidden = true; renderStudent(); refresh(); comboInput.focus(); });
    }
    document.querySelectorAll('[data-pick-student]').forEach((b) => b.addEventListener('click', () => {
        if (!options.some((o) => o.value === b.dataset.pickStudent)) return;
        pickStudent(b.dataset.pickStudent);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }));

    /* ---------- Fotos ---------- */
    const slotEl = (slot) => document.querySelector(`.ia-ph[data-slot="${slot}"]`);
    function hasPhoto(slot) {
        const input = $(INPUT_OF[slot]);
        return (input.files && input.files.length > 0) || $('reuse_' + slot).value === '1';
    }
    function showSlot(slot, url, reused) {
        const el = slotEl(slot), img = $(INPUT_OF[slot] + '_preview');
        el.classList.remove('is-done', 'is-reused', 'is-missing');
        if (url) { img.src = url; img.hidden = false; el.classList.add(reused ? 'is-reused' : 'is-done'); }
        else { img.hidden = true; img.removeAttribute('src'); }
        el.querySelector('.ia-ph-state').textContent = el.dataset.label + (reused ? ' · foto anterior' : '');
    }
    function setSlotFile(slot, file) {
        const input = $(INPUT_OF[slot]);
        const dt = new DataTransfer();
        if (file) dt.items.add(file);
        input.files = dt.files;
        $('reuse_' + slot).value = '';
        showSlot(slot, file ? URL.createObjectURL(file) : null, false);
        refresh();
    }
    SLOTS.forEach((slot) => {
        const input = $(INPUT_OF[slot]);
        input.addEventListener('change', () => {
            const f = input.files && input.files[0];
            $('reuse_' + slot).value = '';
            showSlot(slot, f && f.type.startsWith('image/') ? URL.createObjectURL(f) : null, false);
            refresh();
        });
        const el = slotEl(slot);
        el.addEventListener('dragover', (e) => { e.preventDefault(); el.classList.add('is-over'); });
        el.addEventListener('dragleave', () => el.classList.remove('is-over'));
        el.addEventListener('drop', (e) => {
            e.preventDefault(); e.stopPropagation(); el.classList.remove('is-over');
            const f = Array.from(e.dataTransfer.files || []).find((x) => x.type.startsWith('image/'));
            if (f) setSlotFile(slot, f);
        });
    });
    document.querySelectorAll('[data-camera]').forEach((b) => b.addEventListener('click', () => { const i = $(b.dataset.camera); i.setAttribute('capture', 'environment'); i.click(); }));
    document.querySelectorAll('[data-gallery]').forEach((b) => b.addEventListener('click', () => { const i = $(b.dataset.gallery); i.removeAttribute('capture'); i.click(); }));
    document.querySelectorAll('[data-clear]').forEach((b) => b.addEventListener('click', () => setSlotFile(b.dataset.clear, null)));

    // Fotos extras (novas) e várias de uma vez
    let extraFiles = [];
    function syncExtras() {
        const dt = new DataTransfer();
        extraFiles.forEach((f) => dt.items.add(f));
        $('photo_extra').files = dt.files;
        renderExtras();
    }
    function renderExtras() {
        const box = $('ia-extras');
        const reused = Array.from($('reuse_extra_indices_container').querySelectorAll('input')).map((i) => ({ url: i.dataset.url, idx: i.value }));
        box.innerHTML = '';
        let n = 0;
        reused.forEach((r) => {
            n++;
            const d = document.createElement('div');
            d.className = 'ia-extra';
            d.innerHTML = `<img src="${esc(r.url)}" alt=""><span>Extra ${n} · anterior</span><button type="button" aria-label="Remover">×</button>`;
            d.querySelector('button').addEventListener('click', () => {
                $('reuse_extra_indices_container').querySelector(`input[value="${r.idx}"]`)?.remove();
                if (!$('reuse_extra_indices_container').children.length) $('reuse_extras').value = '';
                renderExtras();
            });
            box.appendChild(d);
        });
        extraFiles.forEach((f, i) => {
            n++;
            const d = document.createElement('div');
            d.className = 'ia-extra';
            d.innerHTML = `<img src="${URL.createObjectURL(f)}" alt=""><span>Extra ${n}</span><button type="button" aria-label="Remover">×</button>`;
            d.querySelector('button').addEventListener('click', () => { extraFiles.splice(i, 1); syncExtras(); });
            box.appendChild(d);
        });
        box.hidden = n === 0;
        $('ia-xcount').textContent = n ? `${n} de 6` : 'opcional · até 6';
        $('ia-extra-add').disabled = n >= 6;
    }
    function extraCount() { return extraFiles.length + $('reuse_extra_indices_container').children.length; }
    function addExtras(list) {
        const files = Array.from(list || []).filter((f) => f.type.startsWith('image/'));
        let lost = 0;
        files.forEach((f) => { if (extraCount() < 6) extraFiles.push(f); else lost++; });
        syncExtras();
        refresh();
        if (lost) alert(`${lost} foto(s) ficaram de fora: o limite é 6 fotos extras.`);
    }
    $('ia-extra-add').addEventListener('click', () => $('ia-extra-pick').click());
    $('ia-extra-pick').addEventListener('change', (e) => { addExtras(e.target.files); e.target.value = ''; });
    const xbox = $('ia-xbox');
    xbox.addEventListener('dragover', (e) => { e.preventDefault(); xbox.classList.add('is-over'); });
    xbox.addEventListener('dragleave', () => xbox.classList.remove('is-over'));
    xbox.addEventListener('drop', (e) => { e.preventDefault(); xbox.classList.remove('is-over'); addExtras(e.dataTransfer.files); });
    function takeFiles(list) {
        const files = Array.from(list || []).filter((f) => f.type.startsWith('image/'));
        let lost = 0;
        files.forEach((f) => {
            const free = SLOTS.find((s) => !hasPhoto(s));
            if (free) setSlotFile(free, f);
            else if (extraCount() < 6) extraFiles.push(f);
            else lost++;
        });
        syncExtras();
        refresh();
        if (lost) alert(`${lost} foto(s) ficaram de fora: o limite é 4 principais + 6 extras.`);
    }
    const drop = $('ia-drop');
    drop.addEventListener('click', () => $('ia-multi').click());
    drop.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $('ia-multi').click(); } });
    drop.addEventListener('dragover', (e) => { e.preventDefault(); drop.classList.add('is-over'); });
    drop.addEventListener('dragleave', () => drop.classList.remove('is-over'));
    drop.addEventListener('drop', (e) => { e.preventDefault(); drop.classList.remove('is-over'); takeFiles(e.dataTransfer.files); });
    $('ia-multi').addEventListener('change', (e) => { takeFiles(e.target.files); e.target.value = ''; });

    /* ---------- Reaproveitar fotos da última avaliação ---------- */
    let reuseData = null;
    function clearReuse() {
        ['reuse_source_type', 'reuse_source_id', 'reuse_extras'].forEach((id) => { $(id).value = ''; });
        SLOTS.forEach((s) => { if ($('reuse_' + s).value === '1') { $('reuse_' + s).value = ''; showSlot(s, null, false); } });
        $('reuse_extra_indices_container').innerHTML = '';
        renderExtras();
        refresh();
    }
    function loadReuse() {
        const banner = $('ia-reuse');
        banner.hidden = true;
        reuseData = null;
        clearReuse();
        if (!select.value) return;
        fetch(LAST_IMAGES_URL.replace('__ID__', select.value), { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } })
            .then((r) => r.json())
            .then((data) => {
                if (!data || !data.has_images) return;
                reuseData = data;
                $('ia-reuse-title').textContent = `Fotos ${data.source === 'assessment' ? 'da avaliação com IA' : 'da medição'} de ${data.date} encontradas.`;
                $('ia-reuse-thumbs').innerHTML = SLOTS.map((s) => data.images[s] ? `<img src="${esc(data.images[s])}" alt="">` : '').join('');
                banner.hidden = false;
            })
            .catch(() => {});
    }
    $('ia-reuse-apply').addEventListener('click', () => {
        if (!reuseData) return;
        $('reuse_source_type').value = reuseData.source;
        $('reuse_source_id').value = reuseData.source_id;
        SLOTS.forEach((s) => {
            const url = reuseData.images[s];
            if (!url) return;
            const input = $(INPUT_OF[s]);
            input.value = '';
            $('reuse_' + s).value = '1';
            showSlot(s, url, true);
        });
        const box = $('reuse_extra_indices_container');
        box.innerHTML = '';
        (reuseData.extras || []).forEach((url, i) => {
            const inp = document.createElement('input');
            inp.type = 'hidden'; inp.name = 'reuse_extra_indices[]'; inp.value = i; inp.dataset.url = url;
            box.appendChild(inp);
        });
        $('reuse_extras').value = (reuseData.extras || []).length ? '1' : '';
        renderExtras();
        $('ia-reuse').hidden = true;
        refresh();
    });
    $('ia-reuse-dismiss').addEventListener('click', () => { $('ia-reuse').hidden = true; clearReuse(); });

    /* ---------- Recado: sugestões que marcam/desmarcam ---------- */
    const notes = $('additional_notes');
    const parts = () => notes.value.split(/\s*[.;\n]\s*/).map((p) => p.trim()).filter(Boolean);
    function syncChips() { const ps = parts().map(norm); document.querySelectorAll('.ia-chip').forEach((c) => c.classList.toggle('is-on', ps.includes(norm(c.dataset.chip)))); }
    document.querySelectorAll('.ia-chip').forEach((c) => c.addEventListener('click', () => {
        const ps = parts();
        const i = ps.findIndex((p) => norm(p) === norm(c.dataset.chip));
        if (i >= 0) ps.splice(i, 1); else ps.push(c.dataset.chip);
        notes.value = ps.length ? ps.join('. ') + '.' : '';
        syncChips(); refresh();
    }));
    notes.addEventListener('input', () => { syncChips(); refresh(); });

    // Ditar por voz (Chrome, Edge e Safari)
    const Rec = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (Rec) {
        const mic = $('ia-mic');
        mic.hidden = false;
        let rec = null;
        mic.addEventListener('click', () => {
            if (rec) { rec.stop(); return; }
            rec = new Rec();
            // Texto aparece enquanto a pessoa fala (resultados parciais), e é corrigido quando a frase fecha.
            rec.lang = 'pt-BR'; rec.interimResults = true; rec.continuous = true;
            const cap = (s) => s.charAt(0).toUpperCase() + s.slice(1);
            const join = (a, b) => (a.trim() ? a.trim().replace(/[.!?]?$/, (m) => (m || '.') + ' ') : '') + cap(b);
            let base = notes.value;
            rec.onresult = (e) => {
                let live = '';
                for (let i = e.resultIndex; i < e.results.length; i++) {
                    const t = e.results[i][0].transcript.trim();
                    if (!t) continue;
                    if (e.results[i].isFinal) base = join(base, t);
                    else live += (live ? ' ' : '') + t;
                }
                notes.value = live ? join(base, live) : base;
                notes.scrollTop = notes.scrollHeight;
                syncChips(); refresh();
            };
            rec.onend = () => { rec = null; syncChips(); refresh(); mic.classList.remove('is-rec'); $('ia-mic-hint').hidden = true; };
            rec.onerror = () => rec && rec.stop();
            rec.start();
            mic.classList.add('is-rec');
            $('ia-mic-hint').hidden = false;
        });
    }

    /* ---------- Resumo e barra ---------- */
    form.addEventListener('change', (e) => { if (e.target.type === 'radio') refresh(); });
    function refresh() {
        const c = cards[select.value];
        const photos = SLOTS.filter(hasPhoto).length;
        const days = radio('days_per_week')?.value;
        const minutes = radio('session_minutes')?.value;
        const place = radio('training_location');
        $('sum-student').textContent = c ? c.name : '—';
        $('sum-goal').textContent = radio('goal')?.dataset.label || '—';
        $('sum-level').textContent = radio('experience_level')?.value || '—';
        $('sum-days').textContent = days ? `${days} treinos (${'ABCDEFG'.slice(0, +days).split('').join('/')})` : 'a IA escolhe';
        $('sum-time').textContent = minutes ? `~${minutes} min cada` : 'a IA escolhe';
        $('sum-place').textContent = place ? place.nextElementSibling.textContent.replace(/^\S+\s/, '').replace(/\s*\(.*\)$/, '') : '—';
        $('sum-posture').textContent = mode() === 'fotos' ? `Sim (${photos} de 4 fotos)` : 'Não (sem fotos)';
        $('chk-student').className = select.value ? 'is-ok' : '';
        $('chk-photos').className = 'ia-only-photos ' + (photos === 4 ? 'is-ok' : (photos ? 'is-warn' : ''));
        $('chk-photos').textContent = photos === 4 ? '4 fotos' : `${photos} de 4 fotos`;
        $('chk-notes').className = notes.value.trim() ? 'is-ok' : '';
        $('chk-notes').textContent = notes.value.trim() ? 'Recado' : 'Recado (opcional)';
    }

    /* ---------- Enviar ---------- */
    form.addEventListener('submit', (e) => {
        if (!select.value) {
            e.preventDefault();
            renderStudent();
            comboInput.focus();
            comboInput.setCustomValidity('Escolha um aluno da lista.');
            comboInput.reportValidity();
            setTimeout(() => comboInput.setCustomValidity(''), 2500);
            return;
        }
        if (mode() === 'fotos') {
            const missing = SLOTS.filter((s) => !hasPhoto(s));
            if (missing.length) {
                e.preventDefault();
                missing.forEach((s) => slotEl(s).classList.add('is-missing'));
                slotEl(missing[0]).scrollIntoView({ behavior: 'smooth', block: 'center' });
                alert('Faltam fotos: ' + missing.map((s) => slotEl(s).dataset.label).join(', ') + '. Ou escolha "Sem fotos".');
                return;
            }
        }
        $('ia-go').disabled = true;
        const steps = mode() === 'fotos'
            ? ['Enviando as fotos', 'Analisando a postura', 'Montando os treinos', 'Conferindo exercícios e cargas']
            : ['Lendo os dados do aluno', 'Montando os treinos', 'Conferindo exercícios e cargas'];
        const ul = $('ia-load-steps');
        ul.innerHTML = steps.map((s) => `<li>${s}</li>`).join('');
        $('ia-load').classList.add('is-on');
        let i = 0;
        const tick = () => { ul.querySelectorAll('li').forEach((li, k) => { li.className = k < i ? 'is-done' : (k === i ? 'is-now' : ''); }); if (i < steps.length - 1) { i++; setTimeout(tick, 9000); } };
        tick();
    });
    // Voltou pelo botão "voltar" do navegador: some com a tela de carregando
    window.addEventListener('pageshow', () => { $('ia-load').classList.remove('is-on'); $('ia-go').disabled = {{ ($quotaLeft === 0 || $students->isEmpty()) ? 'true' : 'false' }}; });

    /* ---------- Início ---------- */
    applyMode();
    if (select.value) loadDocs(select.value);
    syncChips();
    if (select.value) { renderStudent(); loadReuse(); }
    refresh();
})();
</script>
@endsection
