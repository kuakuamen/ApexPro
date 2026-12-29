{{-- Aba Comparativo (página do aluno): fotos lado a lado com zoom livre (roda do mouse, pinça no celular,
     arrastar), "Postar" (imagem pronta para story/feed) e "Analisar fotos" com IA. Espera $student e $measurements. --}}
@php
    $views = [
        'front' => ['Frente', 'photo_front'],
        'back' => ['Costas', 'photo_back'],
        'side_right' => ['Lado D', 'photo_side_right'],
        'side_left' => ['Lado E', 'photo_side_left'],
    ];
    $cmpList = $measurements->sortBy(fn ($m) => [$m->date?->format('Y-m-d'), $m->id])->values()->map(function ($m) use ($views) {
        $photos = [];
        foreach ($views as $k => [, $col]) {
            $has = $k === 'side_right' ? ($m->photo_side_right || $m->photo_side) : (bool) $m->{$col};
            $photos[$k] = $has ? route('measurement.photo', [$m->id, $k]) . '?v=' . ($m->updated_at?->timestamp ?? 0) : null;
        }
        $n = fn ($v) => $v === null || $v === '' ? null : (float) $v;

        return [
            'id' => $m->id,
            'date' => $m->date?->format('d/m/Y'),
            'weight' => $n($m->weight),
            'fat' => $n($m->body_fat),
            'waist' => $n($m->waist),
            'photos' => $photos,
            'count' => count(array_filter($photos)),
        ];
    });
    $personalName = auth()->user()?->name;
    $postStyle = auth()->user()?->post_style ?: null;
    $postLogo = \App\Http\Controllers\StudentPhotoCompareController::logoPath(auth()->user());
@endphp
<style>
    .cmp { color: #14141c; }
    .cmp-card { background: #fff; border: 1px solid #ececf3; border-radius: 20px; padding: 20px; box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); margin-bottom: 18px; }
    .cmp-top { display: grid; grid-template-columns: 1fr 1fr auto; gap: 12px; align-items: end; }
    @media (max-width: 760px) { .cmp-top { grid-template-columns: 1fr 1fr; } .cmp-top .cmp-acts { grid-column: 1 / -1; } }
    .cmp-lbl { display: block; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: #6b6b80; margin-bottom: 6px; }
    .cmp-sel { width: 100%; border: 1px solid #e2e2ea; border-radius: 12px; padding: 10px 12px; font-size: 14px; font-weight: 600; background: #fff; color: #14141c; }
    .cmp-sel:focus { outline: none; border-color: #8b5cf6; box-shadow: 0 0 0 3px rgba(139,92,246,.15); }
    .cmp-acts { display: flex; gap: 8px; flex-wrap: wrap; }
    .cmp-btn { display: inline-flex; align-items: center; gap: 7px; padding: 10px 14px; border-radius: 12px; font-size: 13.5px; font-weight: 700; border: 1px solid #ececf3; background: #fff; color: #3b3b4f; transition: .12s; white-space: nowrap; }
    .cmp-btn:hover:not(:disabled) { border-color: #c4b5fd; background: #faf8ff; }
    .cmp-btn:disabled { opacity: .5; cursor: not-allowed; }
    .cmp-btn.pri { border: 0; color: #fff; background: linear-gradient(135deg, #22d3ee, #a855f7); box-shadow: 0 8px 20px -10px rgba(139,92,246,.6); }
    .cmp-btn.pri:hover:not(:disabled) { filter: brightness(1.05); }
    .cmp-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin: 16px 0 12px; }
    .cmp-views { display: inline-flex; background: #f4f4f8; border-radius: 12px; padding: 4px; gap: 2px; }
    .cmp-views button { padding: 7px 14px; border-radius: 9px; font-size: 13px; font-weight: 700; color: #6b6b80; }
    .cmp-views button.on { background: #fff; color: #6d28d9; box-shadow: 0 1px 3px rgba(20,20,40,.12); }
    .cmp-views button:disabled { opacity: .4; cursor: not-allowed; }
    .cmp-zoom { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; color: #6b6b80; }
    .cmp-zoom input[type=range] { width: 140px; accent-color: #8b5cf6; }
    .cmp-zoom b { min-width: 44px; text-align: right; color: #14141c; }
    .cmp-zoom-side { display: flex; justify-content: center; margin-top: 10px; }
    .cmp-zoom-side input[type=range] { flex: 1; max-width: 220px; }
    .cmp-ib { width: 32px; height: 32px; display: grid; place-items: center; border-radius: 10px; border: 1px solid #ececf3; background: #fff; color: #3b3b4f; font-weight: 800; }
    .cmp-ib:hover { border-color: #c4b5fd; }
    .cmp-sync { display: inline-flex; align-items: center; gap: 6px; font-weight: 700; color: #3b3b4f; cursor: pointer; user-select: none; }
    .cmp-sync input { accent-color: #8b5cf6; width: 16px; height: 16px; }
    .cmp-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; max-width: 760px; margin: 0 auto; }
    .cmp-grid > * { min-width: 0; }
    /* Celular em pé: as duas fotos lado a lado; zoom de cada foto vira só − e + (pinça e arrastar continuam) */
    @media (max-width: 640px) {
        .cmp-grid { gap: 8px; }
        .cmp-zoom-side { gap: 6px; }
        .cmp-zoom-side input[type=range], .cmp-zoom-side b { display: none; }
        .cmp-zoom-side .cmp-ib { width: 30px; height: 30px; }
        .cmp-pane { border-radius: 12px; }
        .cmp-tag { left: 6px; top: 6px; padding: 3px 7px; font-size: 10.5px; }
    }
    .cmp-stats { max-width: 760px; margin-left: auto; margin-right: auto; }
    .cmp-pane { position: relative; aspect-ratio: 3 / 4; border-radius: 16px; overflow: hidden; background: #0f0f17; touch-action: none; cursor: grab; user-select: none; }
    .cmp-pane.drag { cursor: grabbing; }
    .cmp-pane img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transform-origin: 0 0; will-change: transform; pointer-events: none; }
    .cmp-tag { position: absolute; left: 10px; top: 10px; padding: 5px 10px; border-radius: 99px; font-size: 12px; font-weight: 800; color: #fff; background: rgba(15,15,23,.65); backdrop-filter: blur(6px); }
    .cmp-tag.after { background: linear-gradient(135deg, rgba(34,211,238,.9), rgba(168,85,247,.9)); }
    .cmp-empty { position: absolute; inset: 0; display: grid; place-items: center; text-align: center; color: #9a9ab0; font-size: 13px; background: #f7f7fb; border: 1.5px dashed #e2e2ea; border-radius: 16px; }
    .cmp-hint { font-size: 12px; color: #9a9ab0; margin-top: 8px; text-align: center; }
    .cmp-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-top: 14px; }
    @media (max-width: 640px) { .cmp-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .cmp-st { border: 1px solid #ececf3; border-radius: 14px; padding: 10px 12px; }
    .cmp-st span { display: block; font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; color: #9a9ab0; }
    .cmp-st b { font-size: 18px; font-weight: 800; }
    .cmp-st small { font-size: 12px; font-weight: 800; margin-left: 4px; }
    .cmp-st small.good { color: #059669; } .cmp-st small.bad { color: #e11d48; } .cmp-st small.neu { color: #9a9ab0; }

    .cmp-ai h4 { font-size: 16px; font-weight: 800; display: flex; align-items: center; gap: 8px; }
    .cmp-ai .cmp-warn { margin: 10px 0 14px; padding: 10px 14px; border-radius: 12px; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; font-size: 13px; line-height: 1.5; }
    .cmp-ai .cmp-sum { font-size: 15px; line-height: 1.6; color: #14141c; }
    .cmp-ai-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 12px; margin-top: 14px; }
    .cmp-ai-box { border: 1px solid #ececf3; border-radius: 14px; padding: 12px 14px; }
    .cmp-ai-box b { display: block; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; color: #6d28d9; margin-bottom: 6px; }
    .cmp-ai-box ul { margin: 0; padding-left: 18px; font-size: 13.5px; line-height: 1.55; color: #3b3b4f; list-style: disc; }
    .cmp-ai-box p { font-size: 13.5px; line-height: 1.55; color: #3b3b4f; }
    .cmp-ai-meta { font-size: 12px; color: #9a9ab0; margin-top: 12px; }
    .cmp-spin { width: 16px; height: 16px; border-radius: 99px; border: 2px solid rgba(255,255,255,.5); border-top-color: #fff; animation: cmpspin .8s linear infinite; }
    @keyframes cmpspin { to { transform: rotate(360deg); } }
    .cmp-err { margin-top: 10px; padding: 10px 14px; border-radius: 12px; background: #fff1f2; border: 1px solid #fecdd3; color: #be123c; font-size: 13px; }

    .cmp-modal { position: fixed; inset: 0; z-index: 9000; background: rgba(20,20,40,.45); display: flex; align-items: center; justify-content: center; padding: 16px; }
    .cmp-dlg { background: #fff; border-radius: 22px; width: 100%; max-width: 900px; max-height: 94vh; overflow: auto; padding: 20px; box-shadow: 0 30px 80px -20px rgba(20,20,40,.4); }
    .cmp-dlg-h { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; }
    .cmp-dlg-h h3 { font-size: 18px; font-weight: 800; }
    .cmp-x { width: 36px; height: 36px; border-radius: 99px; display: grid; place-items: center; background: #f4f4f8; color: #6b6b80; font-size: 20px; }
    .cmp-post { display: grid; grid-template-columns: 280px minmax(0, 1fr); gap: 20px; }
    @media (max-width: 720px) { .cmp-post { grid-template-columns: 1fr; } }
    .cmp-opt { margin-bottom: 14px; }
    .cmp-fmts { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
    .cmp-fmts button { border: 1.5px solid #ececf3; border-radius: 12px; padding: 10px 6px; text-align: center; font-size: 12.5px; font-weight: 800; color: #3b3b4f; }
    .cmp-fmts button i { display: block; margin: 0 auto 6px; border: 2px solid currentColor; border-radius: 4px; opacity: .6; }
    .cmp-fmts button small { display: block; font-weight: 600; color: #9a9ab0; font-size: 11px; }
    .cmp-fmts button.on { border-color: #8b5cf6; background: #faf8ff; color: #6d28d9; }
    .cmp-chk { display: flex; align-items: center; gap: 8px; font-size: 13.5px; font-weight: 600; color: #3b3b4f; padding: 5px 0; cursor: pointer; }
    .cmp-chk input { accent-color: #8b5cf6; width: 16px; height: 16px; }
    .cmp-inp { width: 100%; border: 1px solid #e2e2ea; border-radius: 10px; padding: 8px 10px; font-size: 14px; }
    .cmp-prev { background: #f4f4f8; border-radius: 16px; display: grid; place-items: center; padding: 14px; min-height: 360px; }
    .cmp-prev img { max-width: 100%; max-height: 62vh; border-radius: 10px; box-shadow: 0 14px 40px -16px rgba(20,20,40,.5); }
    /* Imagem para postar: abas e identidade visual do personal */
    .cmp-dlg { max-width: 960px; }
    .cmp-post { grid-template-columns: 320px minmax(0, 1fr); }
    .cmp-side { max-height: calc(94vh - 90px); overflow-y: auto; padding-right: 6px; }
    .cmp-prevcol { position: sticky; top: 0; align-self: start; }
    @media (max-width: 720px) {
        .cmp-post { grid-template-columns: 1fr; }
        .cmp-side { max-height: none; overflow: visible; padding-right: 0; }
        .cmp-prevcol { order: -1; position: static; }
        .cmp-prev { min-height: 220px; }
        .cmp-prev img { max-height: 42vh; }
    }
    .cmp-tabs { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; background: #f4f4f8; border-radius: 12px; padding: 4px; margin-bottom: 14px; }
    .cmp-tabs button { border-radius: 9px; padding: 8px; font-size: 13px; font-weight: 800; color: #6b6b80; }
    .cmp-tabs button.on { background: #fff; color: #6d28d9; box-shadow: 0 2px 8px -4px rgba(20,20,40,.25); }
    .cmp-presets { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
    .cmp-presets button { border: 1.5px solid #ececf3; border-radius: 12px; padding: 6px; font-size: 11px; font-weight: 700; color: #3b3b4f; text-align: center; line-height: 1.2; }
    .cmp-presets button.on { border-color: #8b5cf6; background: #faf8ff; color: #6d28d9; }
    .cmp-presets span { display: block; height: 30px; border-radius: 8px; margin-bottom: 5px; position: relative; overflow: hidden; }
    .cmp-presets span b { position: absolute; right: 5px; bottom: 5px; width: 12px; height: 12px; border-radius: 99px; }
    .cmp-colors { display: grid; gap: 6px; }
    .cmp-color { display: grid; grid-template-columns: 34px minmax(0, 1fr) 86px; gap: 8px; align-items: center; font-size: 13px; font-weight: 600; color: #3b3b4f; }
    .cmp-color input[type=color] { width: 34px; height: 30px; padding: 0; border: 1px solid #e2e2ea; border-radius: 8px; background: #fff; cursor: pointer; }
    .cmp-color input[type=text] { box-sizing: border-box; width: 100%; border: 1px solid #e2e2ea; border-radius: 8px; padding: 5px 7px; font-size: 12.5px; font-family: ui-monospace, Menlo, Consolas, monospace; text-transform: uppercase; }
    .cmp-seg { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: 6px; }
    .cmp-seg button { border: 1.5px solid #ececf3; border-radius: 10px; padding: 7px 4px; font-size: 12px; font-weight: 700; color: #3b3b4f; }
    .cmp-seg button.on { border-color: #8b5cf6; background: #faf8ff; color: #6d28d9; }
    .cmp-logo { display: flex; align-items: center; gap: 10px; }
    .cmp-logo-box { width: 64px; height: 64px; border-radius: 12px; border: 1px dashed #d4d4e0; background: repeating-conic-gradient(#f4f4f8 0 25%, #fff 0 50%) 0 0 / 12px 12px; display: grid; place-items: center; overflow: hidden; flex: none; }
    .cmp-logo-box img { max-width: 56px; max-height: 56px; object-fit: contain; }
    .cmp-hint { font-size: 12px; color: #9a9ab0; line-height: 1.5; margin-top: 4px; }
    .cmp-link { font-size: 12.5px; font-weight: 700; color: #6d28d9; }
    .cmp-saved { font-size: 12px; font-weight: 700; color: #059669; }
</style>

<div class="cmp" x-data="cmpTab()">
    @if($cmpList->isEmpty())
        <div class="cmp-card" style="text-align:center;color:#6b6b80">Nenhuma avaliação encontrada para comparação.</div>
    @else
    <div class="cmp-card">
        <div class="cmp-top">
            <div>
                <label class="cmp-lbl">Antes</label>
                <select class="cmp-sel" x-model.number="leftId">
                    <template x-for="m in list" :key="m.id"><option :value="m.id" :selected="m.id === leftId" x-text="optLabel(m)"></option></template>
                </select>
            </div>
            <div>
                <label class="cmp-lbl">Depois</label>
                <select class="cmp-sel" x-model.number="rightId">
                    <template x-for="m in list" :key="m.id"><option :value="m.id" :selected="m.id === rightId" x-text="optLabel(m)"></option></template>
                </select>
            </div>
            <div class="cmp-acts">
                <button type="button" class="cmp-btn" @click="openPost()" :disabled="!L.photos[view] || !R.photos[view]" title="Gerar imagem para o Instagram">
                    <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg>
                    Postar
                </button>
                <button type="button" class="cmp-btn pri" @click="analyze()" :disabled="aiBusy || leftId === rightId">
                    <template x-if="aiBusy"><span class="cmp-spin"></span></template>
                    <template x-if="!aiBusy"><svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/></svg></template>
                    <span x-text="aiBusy ? 'Analisando…' : 'Analisar fotos'"></span>
                </button>
            </div>
        </div>

        <div class="cmp-bar">
            <div class="cmp-views">
                @foreach($views as $k => [$label])
                    <button type="button" :class="{ on: view === '{{ $k }}' }" @click="setView('{{ $k }}')"
                            :disabled="!L.photos['{{ $k }}'] && !R.photos['{{ $k }}']">{{ $label }}</button>
                @endforeach
            </div>
            <div class="cmp-zoom">
                <label class="cmp-sync" title="Quando marcado, o zoom e o arrasto de uma foto também mexem na outra"><input type="checkbox" x-model="sync" @change="if (sync) z.R = clamp('R', { ...z.L })"> Mexer nas duas juntas</label>
            </div>
        </div>

        <div class="cmp-grid">
            <template x-for="side in ['L', 'R']" :key="side">
                <div>
                    <div class="cmp-pane" :class="{ drag: dragging === side }"
                         @wheel.prevent="wheel($event, side)" @pointerdown="down($event, side)" @pointermove="move($event, side)"
                         @pointerup="up($event, side)" @pointercancel="up($event, side)" @dblclick="resetSide(side)">
                        <template x-if="M(side).photos[view]">
                            <img :src="M(side).photos[view]" :style="tf(side)" alt="" draggable="false">
                        </template>
                        <template x-if="!M(side).photos[view]">
                            <div class="cmp-empty"><div>Sem foto deste ângulo<br><small x-text="M(side).date"></small></div></div>
                        </template>
                        <span class="cmp-tag" :class="{ after: side === 'R' }" x-text="(side === 'L' ? 'Antes · ' : 'Depois · ') + M(side).date"></span>
                    </div>
                    <div class="cmp-zoom cmp-zoom-side">
                        <button type="button" class="cmp-ib" @click="stepSide(side, -1)" title="Diminuir">−</button>
                        <input type="range" min="1" max="8" step="0.01" :value="z[side].s" @input="zoomSide(side, +$event.target.value)" :aria-label="'Zoom da foto ' + (side === 'L' ? 'antes' : 'depois')">
                        <button type="button" class="cmp-ib" @click="stepSide(side, 1)" title="Aumentar">+</button>
                        <b x-text="Math.round(z[side].s * 100) + '%'"></b>
                        <button type="button" class="cmp-ib" @click="resetSide(side)" title="Voltar ao normal">⟲</button>
                    </div>
                </div>
            </template>
        </div>
        <p class="cmp-hint">Role o mouse ou faça pinça com dois dedos para aproximar, arraste para mover e dê dois cliques para voltar.</p>

        <div class="cmp-stats">
            <div class="cmp-st"><span>Intervalo</span><b x-text="daysTxt()"></b></div>
            <div class="cmp-st"><span>Peso</span><b x-text="fmt(R.weight, 1, ' kg')"></b><small :class="tone(R.weight, L.weight, -1)" x-text="diff(R.weight, L.weight, 1)"></small></div>
            <div class="cmp-st"><span>% Gordura</span><b x-text="fmt(R.fat, 1, '%')"></b><small :class="tone(R.fat, L.fat, -1)" x-text="diff(R.fat, L.fat, 1)"></small></div>
            <div class="cmp-st"><span>Cintura</span><b x-text="fmt(R.waist, 1, ' cm')"></b><small :class="tone(R.waist, L.waist, -1)" x-text="diff(R.waist, L.waist, 1)"></small></div>
        </div>
    </div>

    {{-- Análise da IA --}}
    <div class="cmp-card cmp-ai" x-show="ai || aiErr" x-cloak>
        <h4><svg width="18" height="18" fill="none" stroke="#8b5cf6" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/></svg>
            O que a IA notou nas fotos</h4>
        <div class="cmp-err" x-show="aiErr" x-text="aiErr"></div>
        <template x-if="ai">
            <div>
                <div class="cmp-warn"><b>Atenção:</b> as fotos podem ter sido tiradas com ângulo, distância, luz, roupa ou postura diferentes, e isso muda a aparência do corpo. Use esta análise como apoio, junto com as medidas — não como medida exata.</div>
                <p class="cmp-sum" x-text="ai.result.summary"></p>
                <div class="cmp-ai-grid">
                    <template x-for="a in (ai.result.by_angle || [])" :key="a.angle">
                        <div class="cmp-ai-box" x-show="(a.changes || []).length"><b x-text="a.angle"></b><ul><template x-for="c in a.changes"><li x-text="c"></li></template></ul></div>
                    </template>
                    <div class="cmp-ai-box" x-show="ai.result.body_composition_visual"><b>Volume e definição</b><p x-text="ai.result.body_composition_visual"></p></div>
                    <div class="cmp-ai-box" x-show="(ai.result.posture_changes || []).length"><b>Postura</b><ul><template x-for="c in ai.result.posture_changes"><li x-text="c"></li></template></ul></div>
                    <div class="cmp-ai-box" x-show="(ai.result.attention_points || []).length"><b>Pontos de atenção</b><ul><template x-for="c in ai.result.attention_points"><li x-text="c"></li></template></ul></div>
                    <div class="cmp-ai-box" x-show="(ai.result.next_steps || []).length"><b>Próximos passos</b><ul><template x-for="c in ai.result.next_steps"><li x-text="c"></li></template></ul></div>
                    <div class="cmp-ai-box" x-show="ai.result.photo_quality_notes"><b>Sobre as fotos</b><p x-text="ai.result.photo_quality_notes"></p></div>
                </div>
                <p class="cmp-ai-meta">Comparou <span x-text="ai.before"></span> com <span x-text="ai.after"></span> (<span x-text="(ai.angles || []).join(', ')"></span>) · análise de <span x-text="ai.created_at"></span>. Analisar de novo usa 1 análise do seu limite de IA.</p>
            </div>
        </template>
    </div>

    {{-- Postar: gera a imagem para o Instagram (vai para o <body> para ficar por cima de tudo) --}}
    <template x-teleport="body">
    <div class="cmp-modal cmp" x-show="post.open" x-cloak @keydown.escape.window="post.open = false" @click.self="post.open = false">
        <div class="cmp-dlg">
            <div class="cmp-dlg-h"><h3>Imagem para postar</h3><button type="button" class="cmp-x" @click="post.open = false">×</button></div>
            <div class="cmp-post">
                <div class="cmp-side">
                    <div class="cmp-tabs">
                        <button type="button" :class="{ on: post.tab === 'content' }" @click="post.tab = 'content'">Conteúdo</button>
                        <button type="button" :class="{ on: post.tab === 'brand' }" @click="post.tab = 'brand'">Sua marca</button>
                    </div>

                    {{-- Conteúdo --}}
                    <div x-show="post.tab === 'content'">
                        <div class="cmp-opt">
                            <label class="cmp-lbl">Formato</label>
                            <div class="cmp-fmts">
                                <button type="button" :class="{ on: post.fmt === 'story' }" @click="post.fmt = 'story'; render()"><i style="width:14px;height:24px"></i>Story<small>1080×1920</small></button>
                                <button type="button" :class="{ on: post.fmt === 'feed' }" @click="post.fmt = 'feed'; render()"><i style="width:19px;height:24px"></i>Feed<small>1080×1350</small></button>
                                <button type="button" :class="{ on: post.fmt === 'square' }" @click="post.fmt = 'square'; render()"><i style="width:22px;height:22px"></i>Quadrado<small>1080×1080</small></button>
                            </div>
                        </div>
                        <div class="cmp-opt">
                            <label class="cmp-lbl">Título</label>
                            <input class="cmp-inp" x-model="post.title" @input.debounce.300ms="render()" maxlength="40">
                        </div>
                        <div class="cmp-opt">
                            <label class="cmp-lbl">Mostrar</label>
                            <label class="cmp-chk"><input type="checkbox" x-model="post.dates" @change="render()"> Datas e intervalo</label>
                            <label class="cmp-chk"><input type="checkbox" x-model="post.numbers" @change="render()"> Peso, % gordura e cintura</label>
                            <label class="cmp-chk"><input type="checkbox" x-model="post.name" @change="render()"> Nome do aluno</label>
                            <label class="cmp-chk"><input type="checkbox" x-model="st.logo" :disabled="!logoUrl"> Sua logo</label>
                            <label class="cmp-chk"><input type="checkbox" x-model="post.brand" @change="render()"> Rodapé com seu nome e @</label>
                        </div>
                        <button type="button" class="cmp-link" @click="post.tab = 'brand'">Personalizar cores, fontes e logo →</button>
                        <p class="cmp-hint" style="margin-top:12px">A imagem usa o zoom e o enquadramento que estão na tela. Peça autorização ao aluno antes de postar as fotos dele.</p>
                    </div>

                    {{-- Sua marca: fica salva para todos os alunos --}}
                    <div x-show="post.tab === 'brand'" x-cloak>
                        <div class="cmp-opt">
                            <label class="cmp-lbl">Sua logo</label>
                            <div class="cmp-logo">
                                <div class="cmp-logo-box">
                                    <template x-if="logoUrl"><img :src="logoUrl" alt="Sua logo"></template>
                                    <template x-if="!logoUrl"><span style="font-size:11px;color:#9a9ab0">sem logo</span></template>
                                </div>
                                <div style="min-width:0">
                                    <label class="cmp-btn" style="cursor:pointer;padding:8px 12px">
                                        <span x-text="logoBusy ? 'Enviando…' : (logoUrl ? 'Trocar logo' : 'Enviar logo')"></span>
                                        <input type="file" accept="image/png,image/jpeg,image/webp" class="hidden" style="display:none" @change="uploadLogo($event)" :disabled="logoBusy">
                                    </label>
                                    <label class="cmp-chk" x-show="logoUrl"><input type="checkbox" x-model="st.logo"> Mostrar na imagem</label>
                                </div>
                            </div>
                            <p class="cmp-hint" x-show="logoErr" style="color:#be123c" x-text="logoErr"></p>
                            <p class="cmp-hint">Use PNG com fundo transparente para ficar melhor. É a mesma logo do seu Perfil e dos PDFs.</p>
                        </div>
                        <div class="cmp-opt" x-show="logoUrl && st.logo">
                            <label class="cmp-lbl">Posição da logo</label>
                            <div class="cmp-seg">
                                <button type="button" :class="{ on: st.logoPos === 'tr' }" @click="st.logoPos = 'tr'">Topo direita</button>
                                <button type="button" :class="{ on: st.logoPos === 'tc' }" @click="st.logoPos = 'tc'">Topo centro</button>
                                <button type="button" :class="{ on: st.logoPos === 'bc' }" @click="st.logoPos = 'bc'">Rodapé</button>
                            </div>
                            <div class="cmp-seg" style="margin-top:6px">
                                <button type="button" :class="{ on: st.logoSize === 's' }" @click="st.logoSize = 's'">Pequena</button>
                                <button type="button" :class="{ on: st.logoSize === 'm' }" @click="st.logoSize = 'm'">Média</button>
                                <button type="button" :class="{ on: st.logoSize === 'l' }" @click="st.logoSize = 'l'">Grande</button>
                            </div>
                        </div>

                        <div class="cmp-opt">
                            <label class="cmp-lbl">Modelos de cores</label>
                            <div class="cmp-presets">
                                <template x-for="p in PRESETS" :key="p.id">
                                    <button type="button" :class="{ on: st.preset === p.id }" @click="usePreset(p)">
                                        <span :style="`background:linear-gradient(135deg, ${p.bg}, ${p.bg2})`"><b :style="`background:linear-gradient(135deg, ${p.accent}, ${p.accent2})`"></b></span>
                                        <span style="display:inline;height:auto;margin:0" x-text="p.name"></span>
                                    </button>
                                </template>
                            </div>
                            <button type="button" class="cmp-btn" style="width:100%;justify-content:center;margin-top:8px" x-show="logoUrl" @click="colorsFromLogo()">Usar as cores da minha logo</button>
                        </div>

                        <div class="cmp-opt">
                            <label class="cmp-lbl">Suas cores</label>
                            <div class="cmp-colors">
                                <template x-for="c in COLOR_FIELDS" :key="c[0]">
                                    <label class="cmp-color" x-show="c[0] !== 'bg2' || st.bgMode === 'gradient'">
                                        <input type="color" :value="st[c[0]]" @input="st[c[0]] = $event.target.value; st.preset = 'custom'">
                                        <span x-text="c[1]"></span>
                                        <input type="text" maxlength="7" :value="st[c[0]]" @change="setHex(c[0], $event.target.value); $event.target.value = st[c[0]]">
                                    </label>
                                </template>
                            </div>
                            <div class="cmp-seg" style="margin-top:8px">
                                <button type="button" :class="{ on: st.bgMode === 'solid' }" @click="st.bgMode = 'solid'">Fundo liso</button>
                                <button type="button" :class="{ on: st.bgMode === 'gradient' }" @click="st.bgMode = 'gradient'">Degradê</button>
                            </div>
                            <label class="cmp-chk" style="margin-top:4px"><input type="checkbox" x-model="st.glow"> Brilho no canto (cor de destaque)</label>
                        </div>

                        <div class="cmp-opt">
                            <label class="cmp-lbl">Cor dos resultados</label>
                            <div class="cmp-seg">
                                <button type="button" :class="{ on: st.numColor === 'traffic' }" @click="st.numColor = 'traffic'">Verde / vermelho</button>
                                <button type="button" :class="{ on: st.numColor === 'brand' }" @click="st.numColor = 'brand'">Cor da marca</button>
                            </div>
                        </div>

                        <div class="cmp-opt">
                            <label class="cmp-lbl">Fonte dos títulos</label>
                            <select class="cmp-inp" x-model="st.titleFont" :style="`font-family:'${st.titleFont}', sans-serif`">
                                <template x-for="f in FONTS" :key="f.name"><option :value="f.name" :selected="f.name === st.titleFont" x-text="f.name + ' — ' + f.hint"></option></template>
                            </select>
                            <label class="cmp-chk"><input type="checkbox" x-model="st.upper"> Título em letras maiúsculas</label>
                            <label class="cmp-lbl" style="margin-top:8px">Fonte dos textos</label>
                            <select class="cmp-inp" x-model="st.bodyFont" :style="`font-family:'${st.bodyFont}', sans-serif`">
                                <template x-for="f in FONTS" :key="f.name"><option :value="f.name" :selected="f.name === st.bodyFont" x-text="f.name + ' — ' + f.hint"></option></template>
                            </select>
                        </div>

                        <div class="cmp-opt">
                            <label class="cmp-lbl">Rodapé</label>
                            <input class="cmp-inp" x-model.debounce.400ms="st.footer" maxlength="60" :placeholder="'Acompanhamento: ' + (PERSONAL || 'seu nome')">
                            <input class="cmp-inp" style="margin-top:6px" x-model.debounce.400ms="st.handle" maxlength="40" placeholder="@seuinstagram">
                            <p class="cmp-hint">Aparece embaixo da imagem quando "Rodapé com seu nome e @" está marcado.</p>
                        </div>

                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
                            <button type="button" class="cmp-link" style="color:#6b6b80" @click="usePreset(PRESETS[0], true)">Voltar ao padrão Apex</button>
                            <span class="cmp-saved" x-show="styleSaved" x-transition.opacity>Salvo ✓</span>
                            <span class="cmp-hint" style="margin:0;color:#be123c" x-show="styleErr" x-text="styleErr"></span>
                        </div>
                        <p class="cmp-hint">Suas escolhas ficam salvas e valem para as imagens de todos os alunos.</p>
                    </div>
                </div>
                <div class="cmp-prevcol">
                    <div class="cmp-prev">
                        <template x-if="post.url"><img :src="post.url" alt="Prévia da imagem"></template>
                        <template x-if="!post.url"><span style="color:#9a9ab0;font-size:13px" x-text="post.err || 'Gerando…'"></span></template>
                    </div>
                    <div class="cmp-acts" style="justify-content:flex-end;margin-top:12px">
                        <button type="button" class="cmp-btn" x-show="canShare" @click="share()">Compartilhar</button>
                        <a class="cmp-btn pri" :href="post.url" :download="fileName()" :class="{ 'pointer-events-none opacity-50': !post.url }">Baixar imagem</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </template>
    @endif
</div>

<script>
    function cmpTab() {
        const LIST = @js($cmpList);
        const STUDENT = @js($student->name);
        const PERSONAL = @js($personalName);
        const URL_CACHED = @js(route('personal.students.compare.cached', $student));
        const URL_ANALYZE = @js(route('personal.students.compare.analyze', $student));
        const URL_STYLE = @js(route('personal.compare.style', [], false));
        const URL_LOGO = @js(route('personal.compare.logo', [], false));
        const SAVED_STYLE = @js($postStyle);
        const LOGO = @js($postLogo);
        // Fontes do Google Fonts (single: só tem um peso; max: peso mais forte disponível)
        const FONTS = [
            { name: 'Inter', hint: 'moderna', q: 'Inter:wght@600;700;800' },
            { name: 'Montserrat', hint: 'geométrica', q: 'Montserrat:wght@600;700;800' },
            { name: 'Poppins', hint: 'arredondada', q: 'Poppins:wght@600;700;800' },
            { name: 'Raleway', hint: 'elegante', q: 'Raleway:wght@600;700;800' },
            { name: 'Oswald', hint: 'condensada', q: 'Oswald:wght@500;600;700', max: 700 },
            { name: 'Bebas Neue', hint: 'impacto', q: 'Bebas+Neue', single: true },
            { name: 'Anton', hint: 'forte', q: 'Anton', single: true },
            { name: 'Barlow Condensed', hint: 'esportiva', q: 'Barlow+Condensed:wght@600;700;800' },
            { name: 'Archivo Black', hint: 'pesada', q: 'Archivo+Black', single: true },
            { name: 'Playfair Display', hint: 'sofisticada', q: 'Playfair+Display:wght@600;700;800' },
        ];
        const PRESETS = [
            { id: 'apex', name: 'Apex', bg: '#0b0b14', bg2: '#1a1030', accent: '#22d3ee', accent2: '#a855f7', text: '#ffffff' },
            { id: 'gold', name: 'Dourado', bg: '#0a0a0a', bg2: '#1f1a0c', accent: '#d4af37', accent2: '#f5d77a', text: '#ffffff' },
            { id: 'clean', name: 'Branco', bg: '#ffffff', bg2: '#eef1f6', accent: '#111827', accent2: '#4b5563', text: '#111827' },
            { id: 'nude', name: 'Nude', bg: '#f6eee5', bg2: '#e7d5c1', accent: '#8b5e3c', accent2: '#c08a5b', text: '#3b2a1e' },
            { id: 'blue', name: 'Azul', bg: '#071633', bg2: '#0f3d91', accent: '#38bdf8', accent2: '#3b82f6', text: '#ffffff' },
            { id: 'green', name: 'Verde', bg: '#04210f', bg2: '#0b5132', accent: '#22c55e', accent2: '#a3e635', text: '#ffffff' },
            { id: 'pink', name: 'Rosa', bg: '#2a0a1f', bg2: '#5b1040', accent: '#f472b6', accent2: '#fb7185', text: '#ffffff' },
            { id: 'fire', name: 'Vermelho', bg: '#140404', bg2: '#450a0a', accent: '#ef4444', accent2: '#f97316', text: '#ffffff' },
        ];
        const COLOR_FIELDS = [['bg', 'Fundo'], ['bg2', 'Fundo 2 (degradê)'], ['accent', 'Destaque'], ['accent2', 'Destaque 2'], ['text', 'Textos']];
        const DEFAULT_STYLE = { preset: 'apex', bg: '#0b0b14', bg2: '#1a1030', accent: '#22d3ee', accent2: '#a855f7', text: '#ffffff', bgMode: 'gradient', glow: true,
            numColor: 'traffic', titleFont: 'Inter', bodyFont: 'Inter', upper: false, logo: true, logoPos: 'tr', logoSize: 'm', footer: '', handle: '' };
        const VIEW_NAMES = { front: 'Frente', back: 'Costas', side_right: 'Lado direito', side_left: 'Lado esquerdo' };
        const MAX = 8;
        return {
            list: LIST,
            leftId: null, rightId: null, view: 'front',
            sync: false,
            z: { L: { s: 1, x: 0, y: 0 }, R: { s: 1, x: 0, y: 0 } },
            dragging: null, pts: {}, pinch: null,
            ai: null, aiBusy: false, aiErr: '',
            post: { open: false, tab: 'content', fmt: 'story', title: 'Evolução', dates: true, numbers: true, name: false, brand: true, url: '', blob: null, err: '' },
            canShare: false,
            PRESETS, FONTS, COLOR_FIELDS, PERSONAL,
            st: { ...DEFAULT_STYLE, ...(SAVED_STYLE || {}) },
            logoUrl: LOGO, logoBusy: false, logoErr: '', logoImg: null,
            styleSaved: false, styleErr: '', fontsReady: false,
            init() {
                const withPhotos = this.list.filter(m => m.count > 0);
                const pool = withPhotos.length >= 2 ? withPhotos : this.list;
                this.leftId = pool[0]?.id ?? null;
                this.rightId = pool[pool.length - 1]?.id ?? null;
                this.pickView();
                this.$watch('leftId', () => this.changed());
                this.$watch('rightId', () => this.changed());
                this.loadCached();
                if (FONTS.every(f => f.name !== this.st.titleFont)) this.st.titleFont = 'Inter';
                if (FONTS.every(f => f.name !== this.st.bodyFont)) this.st.bodyFont = 'Inter';
                // qualquer mudança na marca: refaz a prévia e salva (com espera, para não salvar a cada tecla)
                let saveT = null, renT = null;
                this.$watch('st', () => {
                    if (!this.post.open) return;
                    clearTimeout(renT); renT = setTimeout(() => this.render(), 120);
                    clearTimeout(saveT); saveT = setTimeout(() => this.saveStyle(), 900);
                });
            },
            M(side) { return (side === 'L' ? this.L : this.R); },
            get L() { return this.list.find(m => m.id === this.leftId) || { photos: {} }; },
            get R() { return this.list.find(m => m.id === this.rightId) || { photos: {} }; },
            optLabel(m) { return m.date + (m.weight ? ' · ' + String(m.weight).replace('.', ',') + ' kg' : '') + (m.count ? ' · ' + m.count + ' foto' + (m.count > 1 ? 's' : '') : ' · sem fotos'); },
            changed() { this.pickView(); this.reset(); this.ai = null; this.aiErr = ''; this.loadCached(); },
            pickView() {
                const has = v => this.L.photos?.[v] && this.R.photos?.[v];
                if (!has(this.view)) this.view = ['front', 'back', 'side_right', 'side_left'].find(has) || this.view;
            },
            setView(v) { this.view = v; this.reset(); },

            // ── zoom livre ──
            tf(side) { const t = this.z[side]; return `transform: translate(${t.x}px, ${t.y}px) scale(${t.s})`; },
            box(side) { const el = document.querySelectorAll('.cmp-pane')[side === 'L' ? 0 : 1]; return el ? el.getBoundingClientRect() : { width: 1, height: 1, left: 0, top: 0 }; },
            clamp(side, t) {
                const b = this.box(side);
                t.s = Math.min(MAX, Math.max(1, t.s));
                t.x = Math.min(0, Math.max(b.width - b.width * t.s, t.x));
                t.y = Math.min(0, Math.max(b.height - b.height * t.s, t.y));
                return t;
            },
            apply(side, t) {
                this.z[side] = this.clamp(side, t);
                if (this.sync) { const o = side === 'L' ? 'R' : 'L'; this.z[o] = this.clamp(o, { ...this.z[side] }); }
            },
            zoomAt(side, ns, px, py) {
                const t = this.z[side]; ns = Math.min(MAX, Math.max(1, ns));
                const k = ns / t.s;
                this.apply(side, { s: ns, x: px - (px - t.x) * k, y: py - (py - t.y) * k });
            },
            // Cada foto tem o próprio zoom; com "Mexer nas duas juntas" marcado, apply() espelha na outra.
            zoomSide(side, ns) { const b = this.box(side); this.zoomAt(side, ns, b.width / 2, b.height / 2); },
            stepSide(side, d) { this.zoomSide(side, this.z[side].s * (d > 0 ? 1.25 : 0.8)); },
            resetSide(side) { if (this.sync) { this.reset(); return; } this.z[side] = { s: 1, x: 0, y: 0 }; },
            reset() { this.z = { L: { s: 1, x: 0, y: 0 }, R: { s: 1, x: 0, y: 0 } }; },
            wheel(e, side) {
                const b = this.box(side);
                this.zoomAt(side, this.z[side].s * Math.exp(-e.deltaY * 0.0015), e.clientX - b.left, e.clientY - b.top);
            },
            down(e, side) {
                e.currentTarget.setPointerCapture?.(e.pointerId);
                this.pts[e.pointerId] = { x: e.clientX, y: e.clientY };
                const ids = Object.keys(this.pts);
                if (ids.length === 2) {
                    const [a, c] = ids.map(i => this.pts[i]);
                    this.pinch = { d: Math.hypot(a.x - c.x, a.y - c.y), s: this.z[side].s };
                    this.dragging = null;
                } else { this.dragging = side; }
            },
            move(e, side) {
                const p = this.pts[e.pointerId]; if (!p) return;
                const dx = e.clientX - p.x, dy = e.clientY - p.y;
                this.pts[e.pointerId] = { x: e.clientX, y: e.clientY };
                const ids = Object.keys(this.pts);
                if (ids.length === 2 && this.pinch) {
                    const [a, c] = ids.map(i => this.pts[i]);
                    const b = this.box(side);
                    this.zoomAt(side, this.pinch.s * Math.hypot(a.x - c.x, a.y - c.y) / this.pinch.d, (a.x + c.x) / 2 - b.left, (a.y + c.y) / 2 - b.top);
                } else if (this.dragging === side) {
                    const t = this.z[side];
                    this.apply(side, { s: t.s, x: t.x + dx, y: t.y + dy });
                }
            },
            up(e, side) { delete this.pts[e.pointerId]; if (Object.keys(this.pts).length < 2) this.pinch = null; if (!Object.keys(this.pts).length) this.dragging = null; },

            // ── números ──
            fmt(v, d, u) { return v === null || v === undefined ? '—' : Number(v).toFixed(d).replace('.', ',') + u; },
            diff(a, b, d) { if (a == null || b == null || this.leftId === this.rightId) return ''; const x = a - b; return (x > 0 ? '+' : (x < 0 ? '−' : '')) + Math.abs(x).toFixed(d).replace('.', ','); },
            tone(a, b, good) { if (a == null || b == null) return 'neu'; const x = (a - b) * good; return x > 0 ? 'good' : (x < 0 ? 'bad' : 'neu'); },
            days() { const p = s => { const [d, m, y] = s.split('/'); return new Date(+y, m - 1, +d); }; return (this.L.date && this.R.date) ? Math.round((p(this.R.date) - p(this.L.date)) / 864e5) : null; },
            daysTxt() { const d = this.days(); return d === null ? '—' : (d === 0 ? 'mesmo dia' : d + ' dias'); },

            // ── IA ──
            async loadCached() {
                if (!this.leftId || !this.rightId || this.leftId === this.rightId) return;
                try {
                    const r = await fetch(URL_CACHED + '?left=' + this.leftId + '&right=' + this.rightId, { headers: { Accept: 'application/json' } });
                    if (r.ok) { const j = await r.json(); if (j.analysis) this.ai = j.analysis; }
                } catch (e) {}
            },
            async analyze() {
                this.aiBusy = true; this.aiErr = '';
                try {
                    const r = await fetch(URL_ANALYZE, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' },
                        body: JSON.stringify({ left: this.leftId, right: this.rightId }) });
                    const j = await r.json().catch(() => ({}));
                    if (!r.ok) throw new Error(j.message || 'Não foi possível analisar agora. Tente de novo.');
                    this.ai = j.analysis;
                    this.$nextTick(() => document.querySelector('.cmp-ai')?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
                } catch (e) { this.aiErr = e.message; this.ai = null; }
                this.aiBusy = false;
            },

            // ── Postar ──
            openPost() { this.post.open = true; this.post.url = ''; this.canShare = !!(navigator.canShare && navigator.share); this.loadFonts(); this.$nextTick(() => this.render()); },

            // ── Sua marca ──
            loadFonts() {
                if (document.getElementById('cmp-post-fonts')) return;
                const l = document.createElement('link');
                l.id = 'cmp-post-fonts'; l.rel = 'stylesheet';
                l.href = 'https://fonts.googleapis.com/css2?' + FONTS.map(f => 'family=' + f.q).join('&') + '&display=swap';
                l.onload = () => { this.fontsReady = true; this.render(); };
                document.head.appendChild(l);
            },
            fontInfo(name) { return FONTS.find(f => f.name === name) || FONTS[0]; },
            // texto do canvas na fonte escolhida (com reserva caso a fonte não carregue)
            cf(name, w, s) {
                const f = this.fontInfo(name);
                const ww = f.single ? 400 : Math.min(w, f.max || 900);
                return `${ww} ${s}px "${f.name}", Inter, Roboto, "Segoe UI", Arial, sans-serif`;
            },
            async ensureFonts() {
                if (!document.fonts?.load) return;
                const jobs = [];
                [[this.st.titleFont, 800, 60], [this.st.bodyFont, 800, 30], [this.st.bodyFont, 700, 30], [this.st.bodyFont, 600, 30]].forEach(([n, w, sz]) => jobs.push(document.fonts.load(this.cf(n, w, sz), 'Evolução 0123')));
                try { await Promise.race([Promise.all(jobs), new Promise(r => setTimeout(r, 2500))]); } catch (e) {}
            },
            usePreset(p, all) {
                const keep = all ? { ...DEFAULT_STYLE, footer: this.st.footer, handle: this.st.handle } : this.st;
                this.st = { ...keep, preset: p.id, bg: p.bg, bg2: p.bg2, accent: p.accent, accent2: p.accent2, text: p.text };
            },
            setHex(k, v) {
                v = String(v || '').trim(); if (!v.startsWith('#')) v = '#' + v;
                if (/^#[0-9a-fA-F]{3}$/.test(v)) v = '#' + v.slice(1).split('').map(c => c + c).join('');
                if (/^#[0-9a-fA-F]{6}$/.test(v)) { this.st[k] = v.toLowerCase(); this.st.preset = 'custom'; }
            },
            rgb(hex) { const n = parseInt(hex.slice(1), 16); return [n >> 16 & 255, n >> 8 & 255, n & 255]; },
            rgba(hex, a) { const [r, g, b] = this.rgb(hex); return `rgba(${r},${g},${b},${a})`; },
            lum(hex) { const c = this.rgb(hex).map(v => { v /= 255; return v <= .03928 ? v / 12.92 : Math.pow((v + .055) / 1.055, 2.4); }); return .2126 * c[0] + .7152 * c[1] + .0722 * c[2]; },
            toHex(r, g, b) { return '#' + [r, g, b].map(v => Math.round(v).toString(16).padStart(2, '0')).join(''); },
            // pega as 2 cores mais marcantes da logo (ignora transparente, branco, preto e cinzas)
            async colorsFromLogo() {
                try {
                    const img = this.logoImg || await this.loadImg(this.logoUrl);
                    const c = document.createElement('canvas'); c.width = c.height = 64;
                    const x = c.getContext('2d'); x.drawImage(img, 0, 0, 64, 64);
                    const d = x.getImageData(0, 0, 64, 64).data, buckets = {};
                    for (let i = 0; i < d.length; i += 4) {
                        if (d[i + 3] < 128) continue;
                        const r = d[i], g = d[i + 1], b = d[i + 2], mx = Math.max(r, g, b), mn = Math.min(r, g, b);
                        if (mx - mn < 28 || mx < 30 || mn > 235) continue; // cinza, preto ou branco
                        const k = (r >> 5) + ',' + (g >> 5) + ',' + (b >> 5);
                        const o = buckets[k] || (buckets[k] = { n: 0, r: 0, g: 0, b: 0 });
                        o.n++; o.r += r; o.g += g; o.b += b;
                    }
                    const list = Object.values(buckets).sort((a, b) => b.n - a.n).map(o => [o.r / o.n, o.g / o.n, o.b / o.n]);
                    if (!list.length) { this.logoErr = 'Sua logo é preto e branco: escolha a cor de destaque abaixo.'; return; }
                    const far = (a, b) => Math.hypot(a[0] - b[0], a[1] - b[1], a[2] - b[2]) > 70;
                    const c1 = list[0], c2 = list.find(c => far(c, c1)) || c1;
                    this.logoErr = '';
                    this.st = { ...this.st, preset: 'custom', accent: this.toHex(...c1), accent2: this.toHex(...c2) };
                } catch (e) { this.logoErr = 'Não consegui ler as cores da logo.'; }
            },
            async uploadLogo(ev) {
                const file = ev.target.files?.[0]; ev.target.value = '';
                if (!file) return;
                if (file.size > 4 * 1024 * 1024) { this.logoErr = 'A logo pode ter no máximo 4 MB.'; return; }
                this.logoBusy = true; this.logoErr = '';
                try {
                    const fd = new FormData(); fd.append('logo', file);
                    const r = await fetch(URL_LOGO, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' } });
                    const j = await r.json().catch(() => ({}));
                    if (!r.ok) throw new Error(j.errors?.logo?.[0] || j.message || 'Não consegui enviar a logo.');
                    this.logoUrl = j.url; this.logoImg = null; this.st.logo = true;
                    this.render();
                } catch (e) { this.logoErr = e.message; }
                this.logoBusy = false;
            },
            async saveStyle() {
                this.styleErr = '';
                try {
                    const r = await fetch(URL_STYLE, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' }, body: JSON.stringify(this.st) });
                    if (!r.ok) throw new Error();
                    this.styleSaved = true; clearTimeout(this._savedT); this._savedT = setTimeout(() => this.styleSaved = false, 1800);
                } catch (e) { this.styleErr = 'Não salvou agora. Suas mudanças valem para esta imagem.'; }
            },
            fileName() { return 'evolucao-' + (this.post.fmt) + '.png'; },
            loadImg(src) { return new Promise((ok, no) => { const i = new Image(); i.onload = () => ok(i); i.onerror = no; i.src = src; }); },
            // recorte que está visível na tela (mesmo zoom/posição), no tamanho da imagem original
            crop(side, img, ratio) {
                const b = this.box(side), t = this.z[side];
                const c = Math.max(b.width / img.naturalWidth, b.height / img.naturalHeight);
                const ox = (b.width - img.naturalWidth * c) / 2, oy = (b.height - img.naturalHeight * c) / 2;
                const toN = (px, py) => [((px - t.x) / t.s - ox) / c, ((py - t.y) / t.s - oy) / c];
                const [x0, y0] = toN(0, 0), [x1, y1] = toN(b.width, b.height);
                let w = x1 - x0, h = y1 - y0, cx = x0 + w / 2, cy = y0 + h / 2;
                // ajusta para a proporção do quadro (altura/largura) sem sair da foto
                if (ratio && Math.abs(h / w - ratio) > 0.01) {
                    w = h / ratio; // mantém a altura (o zoom) e estreita a largura
                }
                let sx = Math.min(Math.max(0, cx - w / 2), img.naturalWidth - w), sy = Math.min(Math.max(0, cy - h / 2), img.naturalHeight - h);
                return [Math.max(0, sx), Math.max(0, sy), Math.min(w, img.naturalWidth), Math.min(h, img.naturalHeight)];
            },
            rr(ctx, x, y, w, h, r) { ctx.beginPath(); ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r); ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath(); },
            async render() {
                const tok = this.post.tok = (this.post.tok || 0) + 1;
                this.post.url = ''; this.post.err = '';
                try {
                    const st = this.st;
                    const wantLogo = !!(st.logo && this.logoUrl);
                    const [iL, iR, logo] = await Promise.all([
                        this.loadImg(this.L.photos[this.view]), this.loadImg(this.R.photos[this.view]),
                        wantLogo ? (this.logoImg ? Promise.resolve(this.logoImg) : this.loadImg(this.logoUrl).then(i => (this.logoImg = i)).catch(() => null)) : Promise.resolve(null),
                        this.ensureFonts(),
                    ]);
                    if (tok !== this.post.tok) return;
                    const W = 1080, H = { story: 1920, feed: 1350, square: 1080 }[this.post.fmt];
                    const story = this.post.fmt === 'story';
                    const cv = document.createElement('canvas'); cv.width = W; cv.height = H;
                    const ctx = cv.getContext('2d');
                    // fundo
                    if (st.bgMode === 'gradient') { const bg = ctx.createLinearGradient(0, 0, W, H); bg.addColorStop(0, st.bg); bg.addColorStop(1, st.bg2); ctx.fillStyle = bg; } else { ctx.fillStyle = st.bg; }
                    ctx.fillRect(0, 0, W, H);
                    const light = (this.lum(st.bg) + this.lum(st.bgMode === 'gradient' ? st.bg2 : st.bg)) / 2 > .45;
                    if (st.glow) {
                        const glow = ctx.createRadialGradient(W * .85, H * .1, 10, W * .85, H * .1, W * .7); glow.addColorStop(0, this.rgba(st.accent2, light ? .22 : .35)); glow.addColorStop(1, this.rgba(st.accent2, 0));
                        ctx.fillStyle = glow; ctx.fillRect(0, 0, W, H);
                    }
                    const tf = (w, s) => this.cf(st.titleFont, w, s), bf = (w, s) => this.cf(st.bodyFont, w, s);
                    const pad = 56, gap = 20;
                    const stats = this.post.numbers ? [['Peso', this.R.weight, this.L.weight, ' kg'], ['% Gordura', this.R.fat, this.L.fat, '%'], ['Cintura', this.R.waist, this.L.waist, ' cm']].filter(s => s[1] != null && s[2] != null) : [];
                    // logo: tamanho dentro de uma caixa (mantém a proporção)
                    const lh = { s: 70, m: 104, l: 150 }[st.logoSize] * (story ? 1.15 : (this.post.fmt === 'square' ? .8 : 1)), lwMax = { s: 240, m: 340, l: 460 }[st.logoSize];
                    let lw = 0, lH = 0;
                    if (logo) { const k = Math.min(lwMax / logo.naturalWidth, lh / logo.naturalHeight); lw = logo.naturalWidth * k; lH = logo.naturalHeight * k; }
                    const logoAt = logo ? st.logoPos : null;
                    // rodapé
                    const handle = (st.handle || '').trim() ? '@' + st.handle.trim().replace(/^@+/, '') : '';
                    const footTxt = this.post.brand ? [(st.footer || '').trim() || (PERSONAL ? 'Acompanhamento: ' + PERSONAL : ''), handle].filter(Boolean) : [];
                    const footH = (logoAt === 'bc' ? lH + (footTxt.length ? 18 : 0) : 0) + footTxt.length * 40;
                    let y = story ? 150 : (this.post.fmt === 'square' ? 40 : 56);
                    // cabeçalho
                    const center = logoAt === 'tc';
                    if (logoAt === 'tc') { ctx.drawImage(logo, (W - lw) / 2, y, lw, lH); y += lH + 28; }
                    const titleSize = story ? 76 : (this.post.fmt === 'square' ? 50 : 58);
                    const title = (this.post.title || 'Evolução');
                    ctx.fillStyle = st.text; ctx.textBaseline = 'alphabetic'; ctx.textAlign = center ? 'center' : 'left';
                    ctx.font = tf(800, titleSize);
                    const tx = center ? W / 2 : pad, tMax = W - pad * 2 - (logoAt === 'tr' ? lw + 24 : 0);
                    const lt = Math.max(28, y + 38 - lH / 2); if (logoAt === 'tr') ctx.drawImage(logo, W - pad - lw, lt, lw, lH);
                    ctx.fillText(st.upper ? title.toLocaleUpperCase('pt-BR') : title, tx, y + 60, tMax);
                    y += 60;
                    const sub = [this.post.name ? STUDENT : null, this.post.dates && this.days() ? this.days() + ' dias de evolução' : null].filter(Boolean).join(' · ');
                    if (sub) { const sq2 = this.post.fmt === 'square'; ctx.font = bf(600, sq2 ? 28 : 32); ctx.fillStyle = this.rgba(st.text, .7); ctx.fillText(sub, tx, y + (sq2 ? 42 : 50), tMax); y += sq2 ? 42 : 50; }
                    if (logoAt === 'tr') y = Math.max(y, lt + lH - 10);
                    y += this.post.fmt === 'square' ? 24 : 36;
                    ctx.textAlign = 'left';
                    // fotos (maiores) com "ANTES/DEPOIS" e a data embaixo, fora da foto
                    const sq = this.post.fmt === 'square', labH = sq ? 62 : 78, pillH = sq ? 46 : 54, lf = sq ? 26 : 30;
                    const footer = (story ? Math.max(160, footH + 70) : (footH ? footH + 50 : 20)) + (stats.length ? (this.post.fmt === 'square' ? 120 : 150) : 0);
                    const pgap = 18;
                    let fw = (W - 40 * 2 - pgap) / 2, fh = fw * (story ? 2.05 : 4 / 3);
                    const avail = H - y - footer - labH - (sq ? 6 : 20);
                    if (fh > avail) { fh = avail; if (!story) fw = Math.min(fw, fh * 3 / 4); }
                    const x0 = (W - (fw * 2 + pgap)) / 2;
                    const onAccent = this.lum(st.accent) > .55 ? '#111111' : '#ffffff';
                    [[iL, 'L', 'ANTES', this.L.date], [iR, 'R', 'DEPOIS', this.R.date]].forEach(([img, side, lab, date], i) => {
                        const fx = x0 + i * (fw + pgap);
                        ctx.save(); this.rr(ctx, fx, y, fw, fh, 26); ctx.clip();
                        const [sx, sy, sw, sh] = this.crop(side, img, fh / fw);
                        ctx.fillStyle = '#111'; ctx.fillRect(fx, y, fw, fh);
                        ctx.drawImage(img, sx, sy, sw, sh, fx, y, fw, fh);
                        ctx.restore();
                        // etiqueta + data embaixo da foto, centralizadas
                        ctx.font = bf(800, lf);
                        const tw = ctx.measureText(lab).width + 44;
                        const dTxt = this.post.dates && date ? date : '';
                        ctx.font = bf(700, lf);
                        const dw = dTxt ? ctx.measureText(dTxt).width + 16 : 0;
                        const gx = fx + (fw - tw - dw) / 2, ly = y + fh + (sq ? 12 : 18);
                        ctx.save(); this.rr(ctx, gx, ly, tw, pillH, pillH / 2);
                        if (i === 1) { const g = ctx.createLinearGradient(gx, 0, gx + tw, 0); g.addColorStop(0, st.accent); g.addColorStop(1, st.accent2); ctx.fillStyle = g; ctx.fill(); }
                        else { ctx.fillStyle = this.rgba(st.text, light ? .08 : .1); ctx.fill(); ctx.strokeStyle = this.rgba(st.text, .25); ctx.lineWidth = 2; ctx.stroke(); }
                        ctx.restore();
                        ctx.font = bf(800, lf); ctx.fillStyle = i === 1 ? onAccent : st.text; ctx.fillText(lab, gx + 22, ly + pillH * .7);
                        if (dTxt) { ctx.font = bf(700, lf); ctx.fillStyle = this.rgba(st.text, .75); ctx.fillText(dTxt, gx + tw + 16, ly + pillH * .7); }
                    });
                    y += fh + labH + (sq ? 4 : 14);
                    // números
                    if (stats.length) {
                        const cw = (W - pad * 2 - gap * (stats.length - 1)) / stats.length, ch = this.post.fmt === 'square' ? 100 : 124;
                        const good = light ? '#059669' : '#6ee7b7', bad = light ? '#e11d48' : '#fda4af';
                        stats.forEach(([lab, a, b, u], i) => {
                            const cx = pad + i * (cw + gap);
                            ctx.save(); this.rr(ctx, cx, y, cw, ch, 22); ctx.fillStyle = this.rgba(st.text, light ? .05 : .07); ctx.fill(); ctx.strokeStyle = st.numColor === 'brand' ? this.rgba(st.accent, .45) : this.rgba(st.text, .12); ctx.lineWidth = 2; ctx.stroke(); ctx.restore();
                            const d = a - b, txt = (d > 0 ? '+' : (d < 0 ? '−' : '')) + Math.abs(d).toFixed(1).replace('.', ',') + u;
                            ctx.textAlign = 'center';
                            ctx.font = bf(700, 26); ctx.fillStyle = this.rgba(st.text, .65); ctx.fillText(lab, cx + cw / 2, y + (ch === 100 ? 36 : 44));
                            ctx.font = tf(800, ch === 100 ? 40 : 48);
                            ctx.fillStyle = st.numColor === 'brand' ? (this.lum(st.accent) > .85 && light ? st.text : st.accent) : (d < 0 ? good : (d > 0 ? bad : st.text));
                            ctx.fillText(txt, cx + cw / 2, y + (ch === 100 ? 84 : 100));
                            ctx.textAlign = 'left';
                        });
                        y += ch;
                    }
                    // rodapé (logo embaixo e/ou nome e @)
                    if (footH) {
                        let fy = story ? y + 60 : H - 30 - footH;
                        if (logoAt === 'bc') { ctx.drawImage(logo, (W - lw) / 2, fy, lw, lH); fy += lH + (footTxt.length ? 18 : 0); }
                        ctx.textAlign = 'center'; ctx.textBaseline = 'top';
                        footTxt.forEach((t, i) => { ctx.font = bf(i === 0 && footTxt.length > 1 ? 700 : 700, 28); ctx.fillStyle = this.rgba(st.text, i === footTxt.length - 1 && handle ? .85 : .6); ctx.fillText(t, W / 2, fy + i * 40, W - pad * 2); });
                        ctx.textBaseline = 'alphabetic'; ctx.textAlign = 'left';
                    }
                    cv.toBlob(b => { if (tok !== this.post.tok || !b) return; this.post.blob = b; this.post.url = URL.createObjectURL(b); }, 'image/png');
                } catch (e) { if (tok === this.post.tok) this.post.err = 'Não consegui montar a imagem. Confira se as duas fotos abrem na tela.'; }
            },
            async share() {
                if (!this.post.blob) return;
                const file = new File([this.post.blob], this.fileName(), { type: 'image/png' });
                if (navigator.canShare && navigator.canShare({ files: [file] })) {
                    try { await navigator.share({ files: [file], title: this.post.title }); } catch (e) {}
                } else { window.open(this.post.url, '_blank'); }
            },
        };
    }
</script>
