@extends('layouts.app')
@section('title', 'Evolução')
@section('theme', 'light')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<style>
    [x-cloak] { display: none !important; }
    .ev { --ev-line: #ececf3; --ev-mute: #6b6b80; --ev-soft: #f6f7fb; --ev-vio: #8b5cf6; --ev-grad: linear-gradient(135deg, #22d3ee, #a855f7); padding: 14px 0 30px; color: #14141c; }
    .ev-eyebrow { font-size: 11px; letter-spacing: .14em; color: var(--ev-vio); font-weight: 700; text-transform: uppercase; }
    .ev-title { font-size: 28px; font-weight: 800; margin: 4px 0; }
    .ev-sub { color: var(--ev-mute); font-size: 14.5px; }
    .ev-card { background: #fff; border: 1px solid var(--ev-line); border-radius: 18px; padding: 18px 20px; box-shadow: 0 1px 2px rgba(20, 20, 40, .03); }
    .ev-h { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; }
    .ev-h h2 { font-size: 16.5px; font-weight: 700; }
    .ev-h small { color: var(--ev-mute); font-size: 12.5px; }
    .ev-h .ev-ico { width: 30px; height: 30px; border-radius: 9px; display: flex; align-items: center; justify-content: center; background: #f3efff; color: #7c3aed; flex-shrink: 0; }
    .ev-h .ev-right { margin-left: auto; }

    /* seletor */
    .ev-search { position: relative; }
    .ev-search svg { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: #9a9ab0; }
    .ev-search input { width: 100%; border: 1px solid var(--ev-line); background: var(--ev-soft); border-radius: 12px; padding: 11px 14px 11px 38px; font-size: 14px; outline: none; }
    .ev-search input:focus { border-color: #c4b5fd; background: #fff; box-shadow: 0 0 0 3px rgba(139, 92, 246, .12); }
    .ev-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin-top: 12px; max-height: 236px; overflow-y: auto; padding-right: 2px; }
    .ev-stu { display: flex; align-items: center; gap: 9px; padding: 8px 10px; border: 1px solid var(--ev-line); border-radius: 12px; background: #fff; font-size: 13.5px; font-weight: 500; text-align: left; transition: .12s; min-width: 0; }
    .ev-stu:hover { border-color: #c4b5fd; background: #faf8ff; }
    .ev-stu.is-on { border-color: #8b5cf6; background: #f5f3ff; box-shadow: 0 0 0 2px rgba(139, 92, 246, .15); }
    .ev-stu span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ev-av { width: 30px; height: 30px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 12.5px; font-weight: 700; color: #fff; background: var(--ev-grad); object-fit: cover; }
    .ev-av.lg { width: 48px; height: 48px; font-size: 19px; }
    .ev-empty-list { grid-column: 1 / -1; text-align: center; color: var(--ev-mute); padding: 18px; font-size: 13.5px; }

    /* cabeçalho do aluno */
    .ev-stuhead { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
    .ev-stuhead h2 { font-size: 21px; font-weight: 800; }
    .ev-stuhead p { color: var(--ev-mute); font-size: 13px; margin-top: 1px; }
    .ev-acts { margin-left: auto; display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
    .ev-seg { display: inline-flex; background: var(--ev-soft); border: 1px solid var(--ev-line); border-radius: 11px; padding: 3px; }
    .ev-seg button { padding: 6px 12px; font-size: 12.5px; font-weight: 600; color: var(--ev-mute); border-radius: 8px; }
    .ev-seg button.is-on { background: #fff; color: #14141c; box-shadow: 0 1px 3px rgba(20, 20, 40, .1); }
    .ev-btn { display: inline-flex; align-items: center; gap: 7px; padding: 9px 15px; border-radius: 11px; font-size: 13.5px; font-weight: 700; }
    .ev-btn-grad { background: var(--ev-grad); color: #fff; box-shadow: 0 6px 16px -6px rgba(139, 92, 246, .55); }
    .ev-btn-grad:hover { filter: brightness(1.05); }
    .ev-btn-ghost { border: 1px solid var(--ev-line); color: #2a2a38; background: #fff; }
    .ev-btn-ghost:hover { border-color: #c4b5fd; }

    /* barra de comparação */
    .ev-cmpbar { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; padding: 14px 18px; }
    .ev-cmp-l { display: flex; align-items: center; gap: 10px; }
    .ev-cmp-l .ev-ico { width: 30px; height: 30px; border-radius: 9px; display: flex; align-items: center; justify-content: center; background: #f3efff; color: #7c3aed; font-weight: 700; }
    .ev-cmp-l b { display: block; font-size: 14.5px; }
    .ev-cmp-l small { font-size: 12px; color: var(--ev-mute); }
    .ev-cmp-sel { display: flex; align-items: center; gap: 8px; }
    .ev-cmp-sel label { display: flex; align-items: center; gap: 7px; font-size: 12px; color: var(--ev-mute); font-weight: 600; }
    .ev-cmp-sel select { border: 1px solid var(--ev-line); background: var(--ev-soft); border-radius: 10px; padding: 8px 30px 8px 11px; font-size: 13.5px; font-weight: 600; color: #14141c; cursor: pointer; }
    .ev-cmp-sel select:focus { outline: none; border-color: #c4b5fd; box-shadow: 0 0 0 3px rgba(139, 92, 246, .12); }
    .ev-cmp-arrow { color: #a78bfa; font-weight: 700; }
    .ev-cmp-quick { display: flex; gap: 6px; margin-left: auto; }
    .ev-cmp-quick button { padding: 6px 11px; border-radius: 99px; border: 1px solid var(--ev-line); font-size: 12px; font-weight: 600; color: var(--ev-mute); background: #fff; }
    .ev-cmp-quick button.is-on { border-color: #c4b5fd; color: #5b21b6; background: #f5f3ff; }
    .ev-cmp-wait { display: inline-flex; }
    .ev-spin.sm { width: 18px; height: 18px; border-width: 2px; }

    /* indicadores */
    .ev-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    .ev-kpi { position: relative; overflow: hidden; }
    .ev-kpi .l { font-size: 11.5px; text-transform: uppercase; letter-spacing: .08em; color: var(--ev-mute); font-weight: 600; display: flex; align-items: center; gap: 7px; }
    .ev-kpi .l i { width: 8px; height: 8px; border-radius: 50%; }
    .ev-kpi .v { font-size: 28px; font-weight: 800; margin: 6px 0 8px; letter-spacing: -.02em; }
    .ev-kpi .v small { font-size: 14px; font-weight: 500; color: var(--ev-mute); margin-left: 3px; }
    .ev-kpi svg.spark { position: absolute; right: 16px; top: 50px; width: 72px; height: 30px; }
    .ev-pill { display: inline-flex; align-items: center; gap: 4px; padding: 3px 9px; border-radius: 99px; font-size: 12px; font-weight: 700; white-space: nowrap; }
    .ev-pill.good { background: #dcfce7; color: #047857; }
    .ev-pill.bad { background: #ffe4e6; color: #be123c; }
    .ev-pill.neutral { background: #eef0f6; color: #4b4b63; }
    .ev-kpi .ref { display: block; font-size: 11.5px; color: #9a9ab0; margin-top: 6px; }

    /* destaques */
    .ev-hls { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    .ev-hl { border-radius: 14px; padding: 12px 14px; background: linear-gradient(135deg, rgba(34, 211, 238, .08), rgba(168, 85, 247, .1)); border: 1px solid #e4dcfd; }
    .ev-hl b { display: block; font-size: 20px; font-weight: 800; color: #5b21b6; }
    .ev-hl span { font-size: 12.5px; color: var(--ev-mute); }

    /* gráficos */
    .ev-charts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    .ev-canvas { position: relative; height: 250px; }
    .ev-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
    .ev-chip { padding: 5px 11px; border: 1px solid var(--ev-line); border-radius: 99px; font-size: 12.5px; font-weight: 500; color: #4b4b63; background: #fff; display: inline-flex; align-items: center; gap: 6px; }
    .ev-chip i { width: 8px; height: 8px; border-radius: 50%; background: #d4d4de; }
    .ev-chip.is-on { border-color: transparent; color: #14141c; background: var(--ev-soft); font-weight: 600; box-shadow: inset 0 0 0 1.5px var(--c); }
    .ev-chip.is-on i { background: var(--c); }

    /* mapa de medidas */
    .ev-map { display: grid; grid-template-columns: 250px 1fr; gap: 26px; align-items: start; }
    .ev-map-fig { position: sticky; top: 16px; background: linear-gradient(180deg, #faf8ff, #f5fbff); border: 1px solid var(--ev-line); border-radius: 16px; padding: 12px 5px 6px; }
    .ev-map-fig svg { width: 100%; height: auto; display: block; }
    .ev-map-fig .bm-pt { transition: opacity .15s; }
    .ev-map.has-hover .bm-pt { opacity: .25; }
    .ev-map.has-hover .bm-pt.on { opacity: 1; }
    .ev-map .bm-pt.on .bm-dot { fill: #8b5cf6; }
    .ev-map .bm-pt.on .bm-num { fill: #fff; }
    .ev-map .bm-pt.on line { stroke-opacity: 1; stroke-width: 2.4; }
    .ev-map-g + .ev-map-g { margin-top: 16px; }
    .ev-map-gh { display: flex; align-items: center; font-size: 11.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #7c3aed; padding: 0 10px 6px; border-bottom: 1px solid var(--ev-line); }
    .ev-map-sides { margin-left: auto; display: grid; grid-template-columns: 170px 170px; text-align: center; }
    .ev-map-sides.one { grid-template-columns: 170px; }
    .ev-map-sides b { font-size: 11px; color: var(--ev-mute); font-weight: 600; letter-spacing: .06em; }
    .ev-map-row { display: flex; align-items: center; gap: 10px; padding: 9px 10px; border-radius: 12px; border-bottom: 1px solid #f4f5f9; cursor: default; transition: background .12s; }
    .ev-map-row.is-on { background: #f5f3ff; }
    .ev-map-n { width: 24px; height: 24px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 11.5px; font-weight: 700; color: #6d28d9; border: 1.5px solid #8b5cf6; background: #fff; }
    .ev-map-row.is-on .ev-map-n { background: #8b5cf6; color: #fff; }
    .ev-map-l { min-width: 0; }
    .ev-map-l b { display: block; font-size: 14px; }
    .ev-map-l small { font-size: 11.5px; color: #9a9ab0; }
    .ev-map-vals { margin-left: auto; display: grid; grid-template-columns: 170px 170px; }
    .ev-map-vals.one { grid-template-columns: 170px; }
    .ev-map-v { display: flex; align-items: center; justify-content: center; gap: 6px; font-size: 13.5px; white-space: nowrap; }
    .ev-map-v .old { color: #9a9ab0; }
    .ev-map-v .ev-nm { color: #b4b6c8; font-size: 12px; font-style: italic; }
    .ev-map-v .new { font-weight: 700; }
    .ev-map-v .arr { color: #c4c6d6; }
    .ev-map-v .ev-pill { font-size: 11.5px; padding: 2px 8px; }
    /* comparativo */
    .ev-tabs { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 12px; }
    .ev-tabs button { padding: 6px 13px; border-radius: 10px; font-size: 13px; font-weight: 600; color: var(--ev-mute); border: 1px solid transparent; }
    .ev-tabs button.is-on { color: #5b21b6; background: #f5f3ff; border-color: #e4dcfd; }
    .ev-ct { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    .ev-ct th { font-size: 11px; text-transform: uppercase; letter-spacing: .07em; color: var(--ev-mute); font-weight: 600; padding: 8px 10px; text-align: center; background: var(--ev-soft); }
    .ev-ct th:first-child { text-align: left; border-radius: 10px 0 0 10px; }
    .ev-ct th:last-child { border-radius: 0 10px 10px 0; }
    .ev-ct td { padding: 9px 10px; text-align: center; border-bottom: 1px solid #f1f2f7; }
    .ev-ct td.lbl { text-align: left; font-weight: 600; }
    .ev-ct td.lbl small { color: #9a9ab0; font-weight: 400; margin-left: 3px; }
    .ev-ct tr.grp td { text-align: left; font-size: 11.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #7c3aed; padding-top: 16px; border-bottom: 0; }
    .ev-ct .old { color: #9a9ab0; }
    .ev-ct .new { font-weight: 700; }
    .ev-bar { position: relative; height: 6px; border-radius: 6px; background: #f1f2f7; width: 120px; margin: 0 auto; }
    .ev-bar i { position: absolute; top: 0; height: 6px; border-radius: 6px; }
    .ev-bar::after { content: ''; position: absolute; left: 50%; top: -3px; width: 1.5px; height: 12px; background: #d4d4de; }
    .ev-legend { display: flex; gap: 14px; flex-wrap: wrap; font-size: 12px; color: var(--ev-mute); margin-top: 12px; }
    .ev-legend span { display: inline-flex; align-items: center; gap: 6px; }

    /* histórico */
    .ev-ht { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    .ev-ht th { font-size: 11px; text-transform: uppercase; letter-spacing: .07em; color: var(--ev-mute); font-weight: 600; padding: 8px 10px; text-align: center; background: var(--ev-soft); }
    .ev-ht th:first-child { text-align: left; border-radius: 10px 0 0 10px; } .ev-ht th:last-child { border-radius: 0 10px 10px 0; }
    .ev-ht td { padding: 10px; text-align: center; border-bottom: 1px solid #f1f2f7; }
    .ev-ht td:first-child { text-align: left; font-weight: 600; }

    .ev-state { text-align: center; padding: 44px 20px; color: var(--ev-mute); }
    .ev-state b { display: block; color: #14141c; font-size: 16px; margin: 10px 0 4px; }
    .ev-spin { width: 32px; height: 32px; border-radius: 50%; border: 3px solid #ede9fe; border-top-color: #8b5cf6; animation: evspin .8s linear infinite; margin: 0 auto; }
    @keyframes evspin { to { transform: rotate(360deg); } }
    .ev-stack > * + * { margin-top: 16px; }

    @media (max-width: 1100px) { .ev-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 900px) { .ev-kpis, .ev-hls { grid-template-columns: repeat(2, minmax(0, 1fr)); } .ev-charts { grid-template-columns: 1fr; } .ev-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .ev-map { grid-template-columns: 1fr; } .ev-map-fig { position: static; max-width: 260px; margin: 0 auto; } .ev-map-sides, .ev-map-vals { grid-template-columns: 130px 130px; } .ev-map-sides.one, .ev-map-vals.one { grid-template-columns: 130px; } .ev-bar { width: 70px; } }
    @media (max-width: 560px) { .ev-grid { grid-template-columns: 1fr; } .ev-ct .hide-sm { display: none; } }
</style>

<div class="ev ev-stack" x-data="evolutionPage()" x-cloak>
    <div>
        <div class="ev-eyebrow">Acompanhamento</div>
        <h1 class="ev-title">Evolução dos alunos</h1>
        <p class="ev-sub">Gráficos, comparativo de medidas e relatório em PDF para enviar ao aluno.</p>
    </div>

    {{-- Seletor de aluno --}}
    <div class="ev-card">
        <template x-if="!selectedId || picking">
            <div>
                <div class="ev-h">
                    <span class="ev-ico"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-5-3.87M9 20H4v-2a4 4 0 015-3.87m6-4.13a4 4 0 11-8 0 4 4 0 018 0zm6 2a3 3 0 11-6 0 3 3 0 016 0z"/></svg></span>
                    <h2>Escolha o aluno</h2>
                    <small class="ev-right">{{ $students->count() }} {{ $students->count() === 1 ? 'aluno' : 'alunos' }}</small>
                </div>
                <div class="ev-search">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 105 11a6 6 0 0012 0z"/></svg>
                    <input type="text" x-model="search" x-ref="search" placeholder="Buscar aluno pelo nome…" aria-label="Buscar aluno">
                </div>
                <div class="ev-grid">
                    @forelse($students as $st)
                        <button type="button" class="ev-stu"
                                :class="selectedId === {{ $st->id }} && 'is-on'"
                                x-show="match(@js(mb_strtolower($st->name)))"
                                @click="selectStudent({{ $st->id }}, @js($st->name), @js($st->profile_photo_path ? $st->profile_photo_url : ''))">
                            @if($st->profile_photo_path)
                                <img class="ev-av" src="{{ $st->profile_photo_url }}" alt="">
                            @else
                                <span class="ev-av">{{ mb_strtoupper(mb_substr($st->name, 0, 1)) }}</span>
                            @endif
                            <span>{{ $st->name }}</span>
                        </button>
                    @empty
                        <p class="ev-empty-list">Nenhum aluno cadastrado ainda.</p>
                    @endforelse
                </div>
            </div>
        </template>

        <template x-if="selectedId && !picking">
            <div class="ev-stuhead">
                <template x-if="selectedPhoto"><img class="ev-av lg" :src="selectedPhoto" alt=""></template>
                <template x-if="!selectedPhoto"><span class="ev-av lg" x-text="selectedName.charAt(0).toUpperCase()"></span></template>
                <div>
                    <h2 x-text="selectedName"></h2>
                    <p x-text="headline()"></p>
                </div>
                <div class="ev-acts">
                    <button type="button" class="ev-btn ev-btn-ghost" @click="picking = true; $nextTick(() => $refs.search && $refs.search.focus())">Trocar aluno</button>
                    <a :href="exportPdfUrl()" target="_blank" rel="noopener" class="ev-btn ev-btn-grad" x-show="data && !noData">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m4 6H5a2 2 0 01-2-2V7a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Exportar PDF
                    </a>
                </div>
            </div>
        </template>
    </div>

    {{-- Escolha das avaliações a comparar --}}
    <div class="ev-card ev-cmpbar" x-show="selectedId && !picking && !loading && !noData && data && data.pair">
        <div class="ev-cmp-l">
            <span class="ev-ico">⇄</span>
            <div><b>Comparar avaliações</b><small x-text="(data && data.evaluations ? data.evaluations.length : 0) + ' avaliações registradas'"></small></div>
        </div>
        <div class="ev-cmp-sel">
            <label><span>De</span>
                <select x-model.number="fromSel" @change="comparePair()" aria-label="Avaliação inicial">
                    <template x-for="(e, i) in (data ? data.evaluations : [])" :key="e.id">
                        <option :value="e.id" :selected="e.id === fromSel" :disabled="e.id === toSel" x-text="e.date + (i === 0 ? ' · primeira' : '')"></option>
                    </template>
                </select>
            </label>
            <span class="ev-cmp-arrow">→</span>
            <label><span>Até</span>
                <select x-model.number="toSel" @change="comparePair()" aria-label="Avaliação final">
                    <template x-for="(e, i) in (data ? data.evaluations : [])" :key="e.id">
                        <option :value="e.id" :selected="e.id === toSel" :disabled="e.id === fromSel" x-text="e.date + (i === data.evaluations.length - 1 ? ' · última' : '')"></option>
                    </template>
                </select>
            </label>
        </div>
        <div class="ev-cmp-quick" x-show="data && data.evaluations && data.evaluations.length > 2">
            <button type="button" @click="quick('prev')" :class="isQuick('prev') && 'is-on'">Anterior → última</button>
            <button type="button" @click="quick('first')" :class="isQuick('first') && 'is-on'">Primeira → última</button>
        </div>
        <span class="ev-cmp-wait" x-show="pairLoading"><span class="ev-spin sm"></span></span>
    </div>

    <div x-show="!selectedId" class="ev-card ev-state">
        <svg width="44" height="44" fill="none" stroke="#c4b5fd" stroke-width="1.6" viewBox="0 0 24 24" style="margin:0 auto"><path stroke-linecap="round" stroke-linejoin="round" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
        <b>Selecione um aluno acima</b>
        Os gráficos e o comparativo das avaliações aparecem aqui.
    </div>

    <div x-show="loading" class="ev-card ev-state"><div class="ev-spin"></div><b>Carregando a evolução…</b></div>

    <div x-show="!loading && selectedId && noData" class="ev-card ev-state">
        <svg width="44" height="44" fill="none" stroke="#c4b5fd" stroke-width="1.6" viewBox="0 0 24 24" style="margin:0 auto"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
        <b>Ainda não dá para comparar</b>
        <span x-text="data && data.dates && data.dates.length === 1 ? 'Este aluno tem 1 avaliação. Registre a próxima para ver a evolução.' : 'Registre pelo menos 2 avaliações para ver a evolução.'"></span>
    </div>

    {{-- Painel --}}
    <div x-show="!loading && selectedId && !noData && data" class="ev-stack">

        {{-- Indicadores --}}
        <div class="ev-kpis">
            <template x-for="k in kpis()" :key="k.field">
                <div class="ev-card ev-kpi">
                    <div class="l"><i :style="'background:' + k.color"></i><span x-text="k.label"></span></div>
                    <div class="v"><span x-text="fmt(k.value)"></span><small x-text="k.unit"></small></div>
                    <span class="ev-pill" :class="k.tone" x-text="k.deltaText"></span>
                    <span class="ref" x-text="'em ' + toDate() + ' · vs. ' + fromDate()"></span>
                    <svg class="spark" viewBox="0 0 92 34" x-html="spark(k.field, k.color)"></svg>
                </div>
            </template>
        </div>

        {{-- Destaques --}}
        <template x-if="highlights().length">
            <div class="ev-card">
                <div class="ev-h">
                    <span class="ev-ico">★</span>
                    <h2>Destaques</h2>
                    <small x-text="'· ' + periodText()"></small>
                </div>
                <div class="ev-hls">
                    <template x-for="h in highlights()" :key="h.field">
                        <div class="ev-hl"><b x-text="h.value"></b><span x-text="h.text"></span></div>
                    </template>
                </div>
            </div>
        </template>

        {{-- Gráficos principais --}}
        <div class="ev-charts">
            <div class="ev-card">
                <div class="ev-h"><span class="ev-ico" style="background:#eef2ff;color:#4f46e5">⚖</span><h2>Peso e massa muscular</h2><small class="ev-right">kg</small></div>
                <div class="ev-canvas"><canvas id="evoCompositionChart"></canvas></div>
            </div>
            <div class="ev-card">
                <div class="ev-h"><span class="ev-ico" style="background:#fff7ed;color:#ea580c">%</span><h2>% de gordura corporal</h2></div>
                <div class="ev-canvas"><canvas id="evoBodyFatChart"></canvas></div>
            </div>
        </div>

        {{-- Medidas ao longo do tempo --}}
        <div class="ev-card" x-show="measureOptions().length">
            <div class="ev-h">
                <span class="ev-ico" style="background:#ecfeff;color:#0891b2">↔</span>
                <h2>Medidas ao longo do tempo</h2>
                <small class="ev-right">clique para mostrar ou esconder (até 4)</small>
            </div>
            <div class="ev-chips">
                <template x-for="o in measureOptions()" :key="o.field">
                    <button type="button" class="ev-chip" :class="picked.includes(o.field) && 'is-on'" :style="'--c:' + colorOf(o.field)" @click="togglePick(o.field)">
                        <i></i><span x-text="o.label"></span>
                    </button>
                </template>
            </div>
            <div class="ev-canvas" style="height:270px"><canvas id="evoMeasureChart"></canvas></div>
        </div>

        {{-- Mapa de medidas --}}
        <div class="ev-card">
            <div class="ev-h">
                <span class="ev-ico" style="background:#fdf2f8;color:#db2777">◎</span>
                <h2>Mapa de medidas</h2>
                <small x-text="'· ' + periodText()"></small>
                <small class="ev-right">passe o mouse para ver o ponto no corpo</small>
            </div>
            <template x-if="map()">
                <div class="ev-map" :class="hoverN && 'has-hover'" x-effect="const n = hoverN; $el.querySelectorAll('.bm-pt').forEach((g) => g.classList.toggle('on', String(n) === g.dataset.n))">
                    <div class="ev-map-fig" x-html="data.map.svg" @mouseover="const g = $event.target.closest('.bm-pt'); hoverN = g ? Number(g.dataset.n) : null" @mouseleave="hoverN = null"></div>
                    <div class="ev-map-list">
                        <template x-for="g in mapGroups()" :key="g.key">
                            <div class="ev-map-g">
                                <div class="ev-map-gh">
                                    <span x-text="g.title"></span>
                                    <template x-if="g.key !== 'tronco'"><span class="ev-map-sides"><b>Direito</b><b>Esquerdo</b></span></template>
                                    <template x-if="g.key === 'tronco'"><span class="ev-map-sides one"><b x-text="fromDate() + ' → ' + toDate()"></b></span></template>
                                </div>
                                <template x-for="p in g.points" :key="p.key">
                                    <div class="ev-map-row" :class="hoverN === p.n && 'is-on'" @mouseenter="hoverN = p.n" @mouseleave="hoverN = null">
                                        <span class="ev-map-n" x-text="p.n"></span>
                                        <span class="ev-map-l"><b x-text="p.label"></b><small x-text="p.hint"></small></span>
                                        <template x-if="!p.pair">
                                            <span class="ev-map-vals one"><span class="ev-map-v" x-html="mapVal(p.value)"></span></span>
                                        </template>
                                        <template x-if="p.pair">
                                            <span class="ev-map-vals"><span class="ev-map-v" x-html="mapVal(p.right)"></span><span class="ev-map-v" x-html="mapVal(p.left)"></span></span>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
            <template x-if="!map()">
                <p style="color:var(--ev-mute);font-size:13.5px">Ainda não há circunferências registradas nessas avaliações. Elas aparecem aqui assim que forem preenchidas na avaliação física.</p>
            </template>
        </div>

        {{-- Comparativo --}}
        <div class="ev-card" x-show="cmp()">
            <div class="ev-h">
                <span class="ev-ico">≡</span>
                <h2>Comparativo de medidas</h2>
                <small x-text="'· ' + periodText()"></small>
            </div>
            <div class="ev-tabs">
                <button type="button" :class="tab === 'all' && 'is-on'" @click="tab = 'all'">Todas</button>
                <template x-for="g in (cmp() ? cmp().groups : [])" :key="g.key">
                    <button type="button" :class="tab === g.key && 'is-on'" @click="tab = g.key" x-text="g.title"></button>
                </template>
            </div>
            <div style="overflow-x:auto">
                <table class="ev-ct">
                    <thead><tr>
                        <th>Medida</th>
                        <th x-text="fromDate()"></th>
                        <th x-text="toDate()"></th>
                        <th>Variação</th>
                        <th class="hide-sm">Mudança</th>
                    </tr></thead>
                    <tbody>
                        <template x-for="r in visibleRows()" :key="r.key">
                            <tr :class="r.grp && 'grp'">
                                <td :colspan="r.grp ? 5 : 1" :class="!r.grp && 'lbl'"><span x-text="r.grp ? r.title : r.label"></span><small x-show="!r.grp && r.unit" x-text="'(' + r.unit + ')'"></small></td>
                                <td class="old" x-show="!r.grp" x-text="r.prev_text"></td>
                                <td class="new" x-show="!r.grp" x-text="r.last_text"></td>
                                <td x-show="!r.grp"><span class="ev-pill" :class="r.tone" x-text="r.delta_text"></span></td>
                                <td class="hide-sm" x-show="!r.grp"><div class="ev-bar" :title="r.pct !== null && r.pct !== undefined ? (r.pct > 0 ? '+' : '') + String(r.pct).replace('.', ',') + '%' : ''"><i :style="barStyle(r)"></i></div></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div class="ev-legend">
                <span><span class="ev-pill good">verde</span> melhorou</span>
                <span><span class="ev-pill bad">vermelho</span> piorou</span>
                <span><span class="ev-pill neutral">cinza</span> peso e circunferências: o ideal depende do objetivo</span>
            </div>
        </div>

        {{-- Histórico --}}
        <div class="ev-card">
            <div class="ev-h"><span class="ev-ico" style="background:#f0fdf4;color:#059669">⏱</span><h2>Histórico de avaliações</h2><small class="ev-right" x-text="data ? data.history.length + ' avaliações' : ''"></small></div>
            <div style="overflow-x:auto">
                <table class="ev-ht">
                    <thead><tr><th>Data</th><th>Peso (kg)</th><th>Massa musc. (kg)</th><th>% gordura</th><th>IMC</th><th>Cintura (cm)</th><th>Quadril (cm)</th><th>Dobras (mm)</th></tr></thead>
                    <tbody>
                        <template x-for="(h, i) in (data ? data.history : [])" :key="i">
                            <tr>
                                <td><span x-text="h.date || '—'"></span> <span class="ev-pill good" x-show="i === 0" style="font-size:10.5px;padding:1px 7px">atual</span></td>
                                <td x-text="h.weight || '—'"></td><td x-text="h.muscle_mass || '—'"></td><td x-text="h.body_fat || '—'"></td>
                                <td x-text="h.imc || '—'"></td><td x-text="h.waist || '—'"></td><td x-text="h.hips || '—'"></td><td x-text="h.sum_skinfolds || '—'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function evolutionPage() {
    const COLORS = ['#06b6d4', '#a855f7', '#ec4899', '#f59e0b', '#10b981', '#6366f1', '#ef4444', '#14b8a6'];
    const COMPOSITION = ['weight', 'body_fat', 'muscle_mass', 'imc'];
    let charts = {};

    return {
        search: '',
        selectedId: null,
        selectedName: '',
        selectedPhoto: '',
        picking: false,
        loading: false,
        noData: false,
        data: null,
        fromSel: null,
        toSel: null,
        pairLoading: false,
        tab: 'all',
        picked: [],
        hoverN: null,
        exportPdfRouteTemplate: @js(route('personal.evolution.export-pdf', ['student' => '__student__'])),
        dataUrl: @js(url('personal/evolucao/dados')),

        match(name) {
            const q = this.search.trim().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
            return q === '' || name.normalize('NFD').replace(/[̀-ͯ]/g, '').includes(q);
        },
        exportPdfUrl() {
            const p = this.data && this.data.pair;
            const q = p && !p.is_default ? `?from=${p.from_id}&to=${p.to_id}` : '';
            return this.exportPdfRouteTemplate.replace('__student__', this.selectedId ?? '') + q;
        },

        selectStudent(id, name, photo) {
            this.picking = false;
            if (this.selectedId === id) return;
            this.selectedId = id;
            this.selectedName = name;
            this.selectedPhoto = photo || '';
            this.load(id);
        },

        load(id) {
            this.loading = true;
            this.noData = false;
            this.data = null;
            this.fromSel = null;
            this.toSel = null;
            this.tab = 'all';
            this.destroyCharts();
            fetch(`${this.dataUrl}/${id}`, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } })
                .then((r) => r.json())
                .then((d) => {
                    this.loading = false;
                    this.data = d;
                    if (!d.dates || d.dates.length < 2) { this.noData = true; return; }
                    this.fromSel = d.pair ? d.pair.from_id : null;
                    this.toSel = d.pair ? d.pair.to_id : null;
                    const opts = this.measureOptions().map((o) => o.field);
                    this.picked = ['waist', 'abdomen', 'hips', 'right_thigh_medial'].filter((f) => opts.includes(f)).slice(0, 3);
                    if (!this.picked.length) this.picked = opts.slice(0, 2);
                    this.$nextTick(() => this.buildCharts());
                })
                .catch(() => { this.loading = false; this.noData = true; });
        },

        /** Busca o comparativo entre as duas avaliações escolhidas (sem recarregar a página nem os gráficos). */
        comparePair() {
            if (!this.fromSel || !this.toSel || this.fromSel === this.toSel) return;
            this.pairLoading = true;
            fetch(`${this.dataUrl}/${this.selectedId}?from=${this.fromSel}&to=${this.toSel}`, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } })
                .then((r) => r.json())
                .then((d) => {
                    this.pairLoading = false;
                    if (!d.pair) return;
                    this.data.pair = d.pair;
                    this.fromSel = d.pair.from_id;
                    this.toSel = d.pair.to_id;
                    Object.values(charts).forEach((c) => c && c.update());
                })
                .catch(() => { this.pairLoading = false; });
        },
        quick(kind) {
            const ev = this.data.evaluations;
            this.toSel = ev[ev.length - 1].id;
            this.fromSel = kind === 'first' ? ev[0].id : ev[ev.length - 2].id;
            this.comparePair();
        },
        isQuick(kind) {
            const ev = this.data && this.data.evaluations;
            if (!ev || ev.length < 2) return false;
            return this.toSel === ev[ev.length - 1].id && this.fromSel === (kind === 'first' ? ev[0].id : ev[ev.length - 2].id);
        },
        cmp() { return this.data ? this.data.pair : null; },
        map() { return this.data && this.data.pair ? this.data.pair.map : null; },
        mapGroups() {
            const m = this.map();
            if (!m) return [];
            const groups = (this.data.map && this.data.map.groups) || { tronco: 'Tronco', bracos: 'Braços', pernas: 'Pernas' };
            return Object.entries(groups).map(([key, title]) => ({ key, title, points: m.filter((p) => p.group === key) })).filter((g) => g.points.length);
        },
        mapVal(r) {
            if (!r) return '<span class="ev-nm">não medido</span>';
            const esc = (t) => String(t).replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]));
            const pill = r.delta === null ? '' : `<span class="ev-pill neutral">${esc(r.delta_text)}</span>`;
            return `<span class="old">${esc(r.prev_text)}</span><span class="arr">→</span><span class="new">${esc(r.last_text)}</span>${pill}`;
        },
        fromDate() { return this.cmp() ? this.cmp().from_date : ''; },
        toDate() { return this.cmp() ? this.cmp().to_date : ''; },
        periodText() { return this.cmp() ? `${this.cmp().from_date} → ${this.cmp().to_date}` : ''; },
        headline() {
            if (!this.data || !this.data.dates) return this.loading ? 'Carregando…' : '';
            const n = this.data.dates.length;
            if (n === 0) return 'Nenhuma avaliação registrada';
            return n === 1 ? `1 avaliação · ${this.data.dates[0]}` : `${n} avaliações · de ${this.data.dates[0]} a ${this.data.dates[n - 1]}`;
        },
        visibleRows() {
            const c = this.cmp();
            if (!c) return [];
            const out = [];
            c.groups.filter((g) => this.tab === 'all' || g.key === this.tab).forEach((g) => {
                if (this.tab === 'all') out.push({ grp: true, key: 'g-' + g.key, title: g.title });
                g.rows.forEach((r) => out.push({ ...r, key: g.key + '-' + r.field }));
            });
            return out;
        },

        fmt(v, dec = 1) { return v === null || v === undefined ? '—' : Number(v).toLocaleString('pt-BR', { minimumFractionDigits: dec, maximumFractionDigits: dec }); },
        signed(d, unit) {
            if (d === null || d === undefined) return '—';
            if (Math.abs(d) < 0.05) return '= sem mudança';
            return (d > 0 ? '+' : '−') + this.fmt(Math.abs(d)) + (unit ? ' ' + unit : '');
        },
        tone(d, good) { if (d === null || d === undefined || Math.abs(d) < 0.05 || !good) return 'neutral'; return ((good === 'down') === (d < 0)) ? 'good' : 'bad'; },

        kpis() {
            const s = this.data && this.data.pair && this.data.pair.kpis;
            if (!s) return [];
            const defs = [['weight', 'Peso', 'kg', 'down', '#6366f1'], ['muscle_mass', 'Massa muscular', 'kg', 'up', '#10b981'], ['body_fat', '% de gordura', '%', 'down', '#f59e0b'], ['imc', 'IMC', '', 'down', '#a855f7']];
            return defs.map(([field, label, unit, good, color]) => {
                const k = s[field] || {};
                const d = k.diff;
                return { field, label, unit, color, value: k.value ?? null, tone: this.tone(d, good), deltaText: this.signed(d, unit === '%' ? 'p.p.' : unit) };
            });
        },

        highlights() {
            const c = this.cmp();
            if (!c) return [];
            const pick = { weight: 'de peso', body_fat: 'pontos de gordura', sum_skinfolds: 'na soma das dobras', waist: 'de cintura', abdomen: 'de abdômen', hips: 'de quadril', muscle_mass: 'de massa muscular' };
            const rows = {};
            c.groups.forEach((g) => g.rows.forEach((r) => { if (pick[r.field] && r.delta !== null && Math.abs(r.delta) >= 0.1) rows[r.field] = r; }));
            return Object.keys(pick).filter((f) => rows[f]).slice(0, 4).map((f) => ({ field: f, value: rows[f].delta_text + (f === 'body_fat' ? '' : ' ' + rows[f].unit), text: pick[f] }));
        },

        barStyle(r) {
            if (r.pct === null || r.pct === undefined) return 'display:none';
            const w = Math.min(Math.abs(r.pct), 25) / 25 * 50;
            const color = r.tone === 'good' ? '#10b981' : (r.tone === 'bad' ? '#f43f5e' : '#a5a7c4');
            return r.pct < 0 ? `right:50%;width:${w}%;background:${color}` : `left:50%;width:${w}%;background:${color}`;
        },

        spark(field, color) {
            const vals = (this.data && this.data.series && this.data.series[field]) || [];
            const pts = vals.map((v, i) => [i, v]).filter((p) => p[1] !== null);
            if (pts.length < 2) return '';
            const ys = pts.map((p) => p[1]);
            const min = Math.min(...ys), max = Math.max(...ys), span = (max - min) || 1, n = vals.length - 1 || 1;
            const xy = pts.map(([i, v]) => [4 + i / n * 84, 30 - (v - min) / span * 26]);
            const line = xy.map((p) => p.join(',')).join(' ');
            const last = xy[xy.length - 1];
            return `<polyline points="${line}" fill="none" stroke="${color}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" opacity=".75"/><circle cx="${last[0]}" cy="${last[1]}" r="3" fill="${color}"/>`;
        },

        labelOf(field) {
            const g = this.data && this.data.groups;
            if (!g) return field;
            for (const k in g) { const it = g[k].items.find((i) => i.field === field); if (it) return it.label; }
            return field;
        },
        unitOf(field) {
            const g = this.data && this.data.groups;
            for (const k in (g || {})) { const it = g[k].items.find((i) => i.field === field); if (it) return it.unit; }
            return '';
        },
        measureOptions() {
            if (!this.data || !this.data.series || !this.data.groups) return [];
            const out = [];
            Object.keys(this.data.groups).forEach((k) => {
                if (k === 'corpo') return;
                this.data.groups[k].items.forEach((it) => {
                    const s = this.data.series[it.field];
                    if (s && s.filter((v) => v !== null).length >= 2) out.push({ field: it.field, label: it.label + (it.unit === 'mm' ? ' (dobra)' : '') });
                });
            });
            return out;
        },
        colorOf(field) { const i = this.picked.indexOf(field); return i >= 0 ? COLORS[i % COLORS.length] : '#d4d4de'; },
        togglePick(field) {
            if (this.picked.includes(field)) this.picked = this.picked.filter((f) => f !== field);
            else if (this.picked.length < 4) this.picked = [...this.picked, field];
            else this.picked = [...this.picked.slice(1), field];
            this.buildMeasureChart();
        },

        destroyCharts() { Object.values(charts).forEach((c) => c && c.destroy()); charts = {}; },

        baseOptions(unit) {
            return {
                responsive: true, maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                layout: { padding: { top: 8, right: 8 } },
                scales: {
                    x: { grid: { display: false }, border: { display: false }, ticks: { color: '#8b8ba0', font: { family: 'Roboto', size: 11 }, maxRotation: 0, autoSkipPadding: 14 } },
                    y: { grid: { color: '#f0f1f6' }, border: { display: false }, ticks: { color: '#8b8ba0', font: { family: 'Roboto', size: 11 }, padding: 8, maxTicksLimit: 6 }, grace: '12%' },
                },
                plugins: {
                    legend: { position: 'top', align: 'end', labels: { color: '#4b4b63', usePointStyle: true, pointStyle: 'circle', boxWidth: 7, boxHeight: 7, padding: 14, font: { family: 'Roboto', size: 12 } } },
                    tooltip: {
                        backgroundColor: '#14141c', padding: 11, cornerRadius: 10, titleFont: { family: 'Roboto', weight: '700' }, bodyFont: { family: 'Roboto' }, boxPadding: 5, usePointStyle: true,
                        callbacks: { label: (c) => ` ${c.dataset.label}: ${c.parsed.y === null ? '—' : c.parsed.y.toLocaleString('pt-BR', { maximumFractionDigits: 2 })}${c.dataset.unit ? ' ' + c.dataset.unit : ''}` },
                    },
                },
            };
        },
        dataset(ctx, label, data, color, unit, fill) {
            let bg = 'transparent';
            if (fill) {
                const g = ctx.getContext('2d').createLinearGradient(0, 0, 0, 260);
                g.addColorStop(0, color + '33'); g.addColorStop(1, color + '00');
                bg = g;
            }
            return { label, data, unit, borderColor: color, backgroundColor: bg, fill: !!fill, tension: 0.35, borderWidth: 2.5, spanGaps: true,
                pointRadius: (c) => this.isPicked(c.dataIndex) ? 6.5 : 3.5, pointHoverRadius: 7,
                pointBackgroundColor: (c) => this.isPicked(c.dataIndex) ? color : '#fff', pointBorderColor: color, pointBorderWidth: 2 };
        },
        isPicked(i) {
            const p = this.data && this.data.pair;
            return !!p && (i === p.from_index || i === p.to_index);
        },
        buildCharts() {
            const d = this.data, s = d.series || {};
            let el = document.getElementById('evoCompositionChart');
            if (el) {
                const sets = [];
                if (s.weight) sets.push(this.dataset(el, 'Peso', s.weight, '#6366f1', 'kg', true));
                if (s.muscle_mass) sets.push(this.dataset(el, 'Massa muscular', s.muscle_mass, '#10b981', 'kg', false));
                charts.comp = new Chart(el, { type: 'line', data: { labels: d.dates, datasets: sets }, options: this.baseOptions() });
            }
            el = document.getElementById('evoBodyFatChart');
            if (el) {
                const o = this.baseOptions();
                o.plugins.legend.display = false;
                charts.fat = new Chart(el, { type: 'line', data: { labels: d.dates, datasets: s.body_fat ? [this.dataset(el, '% de gordura', s.body_fat, '#f59e0b', '%', true)] : [] }, options: o });
            }
            this.buildMeasureChart();
        },
        buildMeasureChart() {
            const el = document.getElementById('evoMeasureChart');
            if (!el || !this.data) return;
            if (charts.meas) { charts.meas.destroy(); charts.meas = null; }
            const s = this.data.series || {};
            const sets = this.picked.filter((f) => s[f]).map((f, i) => this.dataset(el, this.labelOf(f), s[f], COLORS[i % COLORS.length], this.unitOf(f), this.picked.length === 1));
            const o = this.baseOptions();
            o.plugins.legend.display = false;
            charts.meas = new Chart(el, { type: 'line', data: { labels: this.data.dates, datasets: sets }, options: o });
        },
    };
}
</script>
@endsection
