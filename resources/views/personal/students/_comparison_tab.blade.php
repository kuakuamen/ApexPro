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
                <div>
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
                        <label class="cmp-chk"><input type="checkbox" x-model="post.brand" @change="render()"> Seu nome no rodapé</label>
                    </div>
                    <p style="font-size:12px;color:#9a9ab0;line-height:1.5">A imagem usa o zoom e o enquadramento que estão na tela. Peça autorização ao aluno antes de postar as fotos dele.</p>
                </div>
                <div>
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
        const VIEW_NAMES = { front: 'Frente', back: 'Costas', side_right: 'Lado direito', side_left: 'Lado esquerdo' };
        const MAX = 8;
        return {
            list: LIST,
            leftId: null, rightId: null, view: 'front',
            sync: false,
            z: { L: { s: 1, x: 0, y: 0 }, R: { s: 1, x: 0, y: 0 } },
            dragging: null, pts: {}, pinch: null,
            ai: null, aiBusy: false, aiErr: '',
            post: { open: false, fmt: 'story', title: 'Evolução', dates: true, numbers: true, name: false, brand: true, url: '', blob: null, err: '' },
            canShare: false,
            init() {
                const withPhotos = this.list.filter(m => m.count > 0);
                const pool = withPhotos.length >= 2 ? withPhotos : this.list;
                this.leftId = pool[0]?.id ?? null;
                this.rightId = pool[pool.length - 1]?.id ?? null;
                this.pickView();
                this.$watch('leftId', () => this.changed());
                this.$watch('rightId', () => this.changed());
                this.loadCached();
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
            openPost() { this.post.open = true; this.post.url = ''; this.canShare = !!(navigator.canShare && navigator.share); this.$nextTick(() => this.render()); },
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
                    const [iL, iR] = await Promise.all([this.loadImg(this.L.photos[this.view]), this.loadImg(this.R.photos[this.view])]);
                    const W = 1080, H = { story: 1920, feed: 1350, square: 1080 }[this.post.fmt];
                    const cv = document.createElement('canvas'); cv.width = W; cv.height = H;
                    const ctx = cv.getContext('2d');
                    const bg = ctx.createLinearGradient(0, 0, W, H); bg.addColorStop(0, '#0b0b14'); bg.addColorStop(1, '#1a1030');
                    ctx.fillStyle = bg; ctx.fillRect(0, 0, W, H);
                    const glow = ctx.createRadialGradient(W * .85, H * .1, 10, W * .85, H * .1, W * .7); glow.addColorStop(0, 'rgba(168,85,247,.35)'); glow.addColorStop(1, 'rgba(168,85,247,0)');
                    ctx.fillStyle = glow; ctx.fillRect(0, 0, W, H);
                    const font = (w, s) => `${w} ${s}px Inter, Roboto, "Segoe UI", Arial, sans-serif`;
                    const pad = 56, gap = 20;
                    const stats = this.post.numbers ? [['Peso', this.R.weight, this.L.weight, ' kg'], ['% Gordura', this.R.fat, this.L.fat, '%'], ['Cintura', this.R.waist, this.L.waist, ' cm']].filter(s => s[1] != null && s[2] != null) : [];
                    const top = this.post.fmt === 'story' ? 150 : 56;
                    // título
                    ctx.fillStyle = '#fff'; ctx.textAlign = 'left'; ctx.textBaseline = 'alphabetic';
                    ctx.font = font(800, this.post.fmt === 'story' ? 76 : 58);
                    ctx.fillText(this.post.title || 'Evolução', pad, top + 60);
                    let y = top + 60;
                    const sub = [this.post.name ? STUDENT : null, this.post.dates && this.days() ? this.days() + ' dias de evolução' : null].filter(Boolean).join(' · ');
                    if (sub) { ctx.font = font(600, 32); ctx.fillStyle = 'rgba(255,255,255,.7)'; ctx.fillText(sub, pad, y + 50); y += 50; }
                    y += 36;
                    // fotos
                    const footer = (this.post.fmt === 'story' ? 230 : (this.post.brand ? 70 : 20)) + (stats.length ? (this.post.fmt === 'square' ? 120 : 150) : 0);
                    let fw = (W - pad * 2 - gap) / 2, fh = fw * (this.post.fmt === 'story' ? 2 : 4 / 3);
                    const avail = H - y - footer - 30;
                    if (fh > avail) { fh = avail; if (this.post.fmt !== 'story') fw = fh * 3 / 4; }
                    const x0 = (W - (fw * 2 + gap)) / 2;
                    [[iL, 'L', 'ANTES', this.L.date], [iR, 'R', 'DEPOIS', this.R.date]].forEach(([img, side, lab, date], i) => {
                        const fx = x0 + i * (fw + gap);
                        ctx.save(); this.rr(ctx, fx, y, fw, fh, 28); ctx.clip();
                        const [sx, sy, sw, sh] = this.crop(side, img, fh / fw);
                        ctx.fillStyle = '#111'; ctx.fillRect(fx, y, fw, fh);
                        ctx.drawImage(img, sx, sy, sw, sh, fx, y, fw, fh);
                        const sh2 = ctx.createLinearGradient(0, y + fh - 160, 0, y + fh); sh2.addColorStop(0, 'rgba(0,0,0,0)'); sh2.addColorStop(1, 'rgba(0,0,0,.6)');
                        ctx.fillStyle = sh2; ctx.fillRect(fx, y + fh - 160, fw, 160);
                        ctx.restore();
                        // etiqueta
                        ctx.font = font(800, 30);
                        const tw = ctx.measureText(lab).width + 40;
                        ctx.save(); this.rr(ctx, fx + 20, y + 20, tw, 54, 27);
                        if (i === 1) { const g = ctx.createLinearGradient(fx + 20, 0, fx + 20 + tw, 0); g.addColorStop(0, '#22d3ee'); g.addColorStop(1, '#a855f7'); ctx.fillStyle = g; } else { ctx.fillStyle = 'rgba(15,15,23,.75)'; }
                        ctx.fill(); ctx.restore();
                        ctx.fillStyle = '#fff'; ctx.fillText(lab, fx + 40, y + 58);
                        if (this.post.dates && date) { ctx.font = font(700, 30); ctx.fillText(date, fx + 24, y + fh - 26); }
                    });
                    y += fh + 34;
                    // números
                    if (stats.length) {
                        const cw = (W - pad * 2 - gap * (stats.length - 1)) / stats.length, ch = this.post.fmt === 'square' ? 100 : 124;
                        stats.forEach(([lab, a, b, u], i) => {
                            const cx = pad + i * (cw + gap);
                            ctx.save(); this.rr(ctx, cx, y, cw, ch, 22); ctx.fillStyle = 'rgba(255,255,255,.07)'; ctx.fill(); ctx.strokeStyle = 'rgba(255,255,255,.12)'; ctx.lineWidth = 2; ctx.stroke(); ctx.restore();
                            const d = a - b, txt = (d > 0 ? '+' : (d < 0 ? '−' : '')) + Math.abs(d).toFixed(1).replace('.', ',') + u;
                            ctx.textAlign = 'center';
                            ctx.font = font(700, 26); ctx.fillStyle = 'rgba(255,255,255,.65)'; ctx.fillText(lab, cx + cw / 2, y + (ch === 100 ? 36 : 44));
                            ctx.font = font(800, ch === 100 ? 40 : 48); ctx.fillStyle = d < 0 ? '#6ee7b7' : (d > 0 ? '#fda4af' : '#fff'); ctx.fillText(txt, cx + cw / 2, y + (ch === 100 ? 84 : 100));
                            ctx.textAlign = 'left';
                        });
                        y += ch;
                    }
                    if (this.post.brand && PERSONAL) {
                        ctx.font = font(700, 28); ctx.fillStyle = 'rgba(255,255,255,.6)'; ctx.textAlign = 'center';
                        ctx.fillText('Acompanhamento: ' + PERSONAL, W / 2, this.post.fmt === 'story' ? y + 90 : H - 36);
                    }
                    cv.toBlob(b => { if (tok !== this.post.tok || !b) return; this.post.blob = b; this.post.url = URL.createObjectURL(b); }, 'image/png');
                } catch (e) { this.post.err = 'Não consegui montar a imagem. Confira se as duas fotos abrem na tela.'; }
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
