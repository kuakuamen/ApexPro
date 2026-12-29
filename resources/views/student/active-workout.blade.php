@extends('layouts.app')

@section('content')
@php use App\Support\StIcon; $totalEx = $plan->count(); @endphp
<style>
    .aw-top { display: flex; align-items: center; gap: 10px; }
    .aw-timer { margin-left: auto; font-weight: 700; font-size: 15px; color: #fff; background: var(--st-g); border-radius: 10px; padding: 5px 10px; font-variant-numeric: tabular-nums; }
    .aw-media { position: relative; border-radius: 18px; background: var(--st-soft); overflow: hidden; aspect-ratio: 4 / 3; max-height: 34vh; display: flex; align-items: center; justify-content: center; }
    .aw-media img, .aw-media video, .aw-media iframe { width: 100%; height: 100%; object-fit: contain; border: 0; background: #fff; }
    .aw-play { display: flex; flex-direction: column; align-items: center; gap: 8px; background: none; border: 0; cursor: pointer; color: var(--st-v); font-weight: 700; font-size: 14px; }
    .aw-play span { width: 58px; height: 58px; border-radius: 50%; background: var(--st-v); color: #fff; display: flex; align-items: center; justify-content: center; }
    .aw-name { font-size: 23px; font-weight: 800; line-height: 1.15; margin: 0; }
    .aw-sets { display: grid; grid-template-columns: 34px 1fr 1fr 40px; gap: 8px; align-items: center; }
    .aw-sets .hd { font-size: 12px; color: var(--st-mut); font-weight: 500; }
    .aw-n { font-weight: 800; font-size: 16px; text-align: center; }
    .aw-in { width: 100%; height: 46px; border-radius: 12px; border: 1.5px solid transparent; background: var(--st-soft); font-size: 17px; font-weight: 700; text-align: center; color: var(--st-tx); outline: none; -moz-appearance: textfield; }
    .aw-in::-webkit-outer-spin-button, .aw-in::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .aw-in:focus { border-color: var(--st-v); background: #fff; }
    .aw-in::placeholder { color: #b4b4c4; font-weight: 600; }
    .aw-row-cur .aw-in { border-color: var(--st-v); background: #fff; }
    .aw-row-done .aw-in { background: var(--st-gbg); color: var(--st-g-dk); }
    .aw-chk { width: 40px; height: 40px; border-radius: 50%; border: 0; background: none; cursor: pointer; color: #d0d0dc; display: flex; align-items: center; justify-content: center; padding: 0; }
    .aw-chk .st-i { width: 30px; height: 30px; }
    .aw-chk.on { color: var(--st-g); }
    .aw-rest { display: flex; align-items: center; gap: 12px; background: var(--st-cbg); border: 1.5px solid var(--st-cbd); border-radius: 18px; padding: 14px 16px; }
    .aw-rest-time { font-size: 34px; font-weight: 800; color: #0891b2; font-variant-numeric: tabular-nums; line-height: 1; }
    /* Botões logo abaixo das séries (não ficam por cima dos campos de carga e repetições) */
    .aw-foot { display: flex; gap: 8px; padding: 4px 0; scroll-margin-bottom: calc(84px + env(safe-area-inset-bottom)); }
    /* Bi-set / tri-set: os exercícios do grupo ficam juntos na mesma tela */
    .aw-grp-hd { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; font-size: 14px; line-height: 1.35; background: var(--st-vbg, #f3efff); border-radius: 14px; padding: 10px 12px; }
    .aw-grp { border-left: 3px solid #a78bfa; padding-left: 12px; }
    .aw-media.sm { max-height: 24vh; }
    .aw-letter { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 9px; background: var(--st-v); color: #fff; font-size: 15px; margin-right: 8px; vertical-align: 3px; }
    .aw-done { position: fixed; inset: 0; z-index: 120; background: rgba(255, 255, 255, .97); display: flex; align-items: safe center; justify-content: center; padding: 24px; overflow-y: auto; }
</style>

<div class="st" x-data="activeWorkout(@js($plan), @js($startExerciseId), '{{ csrf_token() }}')" x-init="init()">

    {{-- Topo --}}
    <div class="aw-top">
        <a href="{{ route('workouts.show', $workout) }}" class="st-back" aria-label="Voltar">{!! StIcon::svg('arrow-left') !!}</a>
        <div style="min-width:0;">
            <div style="font-size:15px;font-weight:700;" x-text="(exs().length > 1 ? ex().group : 'Exercício') + ' ' + (idx + 1) + ' de ' + steps.length"></div>
            <div class="st-mut" style="font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $day->name }}</div>
        </div>
        <div class="aw-timer" x-text="clock(elapsed)">0:00</div>
    </div>
    <div class="st-bar"><div :style="'width:' + (doneCount() / {{ max(1, $totalEx) }} * 100) + '%'"></div></div>

    <template x-if="ex()">
        <div style="display:flex;flex-direction:column;gap:12px;">

            {{-- Bi-set / tri-set: aviso de como fazer --}}
            <template x-if="exs().length > 1">
                <div class="aw-grp-hd">
                    <span class="st-pill v" x-text="ex().group"></span>
                    <span>Faça <b x-text="exs().map((e, k) => letter(k)).join(', ').replace(/, ([^,]*)$/, ' e $1')"></b> um atrás do outro e descanse só no fim da rodada.</span>
                </div>
            </template>

            {{-- Descanso --}}
            <template x-if="resting">
                <div class="aw-rest">
                    <span style="color:#0891b2;">{!! StIcon::svg('clock', 'st-i') !!}</span>
                    <div style="flex:1;">
                        <div style="font-size:13px;color:var(--st-c-dk);font-weight:600;">Descanso</div>
                        <div class="aw-rest-time" x-text="clock(restLeft)"></div>
                    </div>
                    <button type="button" class="st-btn st-btn-sm st-btn-line" @click="stopRest()">Pular</button>
                </div>
            </template>

            <template x-for="(e, k) in exs()" :key="e.id">
                <div :class="exs().length > 1 ? 'aw-grp' : ''" style="display:flex;flex-direction:column;gap:12px;">

                    {{-- Demonstração --}}
                    <template x-if="e.media_type">
                        <div class="aw-media" :class="exs().length > 1 && 'sm'">
                            <template x-if="e.media_type === 'image'"><img :src="e.media" :alt="e.name"></template>
                            {{-- Vídeo 3D do catálogo: curto e sem som, roda sozinho em loop como um GIF --}}
                            <template x-if="e.media_type === 'clip'"><video :src="e.media" :poster="e.poster || ''" autoplay loop muted playsinline preload="auto"></video></template>
                            <template x-if="e.media_type !== 'image' && e.media_type !== 'clip' && !showVideo[e.id]">
                                <button type="button" class="aw-play" @click="showVideo[e.id] = true"><span>{!! StIcon::svg('play', 'st-i') !!}</span>Ver como fazer</button>
                            </template>
                            <template x-if="e.media_type === 'video' && showVideo[e.id]"><video :src="e.media" controls playsinline autoplay></video></template>
                            <template x-if="e.media_type === 'iframe' && showVideo[e.id]"><iframe :src="e.media" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe></template>
                        </div>
                    </template>

                    {{-- Sem vídeo do personal: busca uma demonstração no YouTube pelo nome --}}
                    <template x-if="!e.media_type">
                        <div>
                            <template x-if="yt[e.id] && yt[e.id].id">
                                <div class="aw-media" :class="exs().length > 1 && 'sm'"><iframe :src="'https://www.youtube-nocookie.com/embed/' + yt[e.id].id + '?autoplay=1&rel=0'" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe></div>
                            </template>
                            <template x-if="!(yt[e.id] && yt[e.id].id)">
                                <button type="button" class="st-btn st-btn-line" @click="findVideo(e)" :disabled="yt[e.id] && yt[e.id].loading">
                                    {!! StIcon::svg('play', 'st-i') !!}
                                    <span x-text="yt[e.id] && yt[e.id].loading ? 'Procurando vídeo…' : (yt[e.id] && yt[e.id].error ? yt[e.id].error : 'Ver vídeo demonstrativo')"></span>
                                </button>
                            </template>
                        </div>
                    </template>

                    <div>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:6px;">
                            <template x-if="e.group && exs().length < 2"><span class="st-pill v" x-text="e.group + ' · faça em sequência'"></span></template>
                            <template x-if="e.rest_label && exs().length < 2"><span class="st-pill c" x-text="e.rest_label + ' de descanso'"></span></template>
                            <template x-if="e.done_today"><span class="st-pill g">Feito hoje</span></template>
                        </div>
                        <h1 class="aw-name"><template x-if="exs().length > 1"><span class="aw-letter" x-text="letter(k)"></span></template><span x-text="e.name"></span></h1>
                    </div>

                    <template x-if="e.observation">
                        <div class="st-note">{!! StIcon::svg('message', 'st-i') !!}<span><b>Recado de {{ \App\Support\StudentContext::firstName($professional) }}:</b> <span x-text="e.observation"></span></span></div>
                    </template>

                    {{-- Séries --}}
                    <div class="st-card">
                        <div class="aw-sets">
                            <span class="hd" style="text-align:center;">Série</span>
                            <span class="hd" style="text-align:center;">Carga (kg)</span>
                            <span class="hd" style="text-align:center;" x-text="e.seconds ? 'Segundos' : 'Repetições'"></span>
                            <span></span>
                            <template x-for="(r, i) in e.rows" :key="e.id + '-' + i">
                                <div style="display:contents;" :class="r.done ? 'aw-row-done' : (isCur(e, i) ? 'aw-row-cur' : '')">
                                    <span class="aw-n" :style="r.done ? 'color:var(--st-g)' : (isCur(e, i) ? 'color:var(--st-v)' : '')" x-text="r.n"></span>
                                    <input class="aw-in" inputmode="decimal" x-model="r.kg" :placeholder="r.target_load || '—'" aria-label="Carga">
                                    <input class="aw-in" inputmode="numeric" x-model="r.reps" :placeholder="r.target_reps || '—'" aria-label="Repetições">
                                    <button type="button" class="aw-chk" :class="r.done && 'on'" @click="toggleRow(e, i)" :aria-label="r.done ? 'Desmarcar série' : 'Marcar série feita'">
                                        <span x-show="r.done">{!! StIcon::svg('check-circle', 'st-i', 2.2) !!}</span>
                                        <span x-show="!r.done">{!! StIcon::svg('circle', 'st-i', 2) !!}</span>
                                    </button>
                                </div>
                            </template>
                        </div>
                        <template x-if="e.last && e.last.sets.length">
                            <div class="st-mut" style="font-size:13px;margin-top:10px;">Última vez (<span x-text="e.last.date"></span>): <span x-text="e.last.sets.join(' · ')"></span></div>
                        </template>
                    </div>
                </div>
            </template>

            <template x-if="exs().length > 1 && stepRest()">
                <div class="st-mut" style="font-size:13px;text-align:center;">Descanso de <b x-text="clock(stepRest())"></b> no fim de cada rodada</div>
            </template>

        </div>
    </template>

    {{-- Botões --}}
    <div class="aw-foot" x-ref="foot">
        <button type="button" class="st-btn st-btn-line" style="width:auto;padding:14px;" @click="go(idx - 1)" :disabled="idx === 0" aria-label="Exercício anterior">{!! StIcon::svg('arrow-left') !!}</button>
        <template x-if="cur() !== null">
            <button type="button" class="st-btn st-btn-g" @click="completeSet()">
                {!! StIcon::svg('check', 'st-i', 3) !!} <span x-text="'Concluir série ' + (cur().i + 1) + (exs().length > 1 ? ' de ' + letter(cur().k) : '')"></span>
            </button>
        </template>
        <template x-if="cur() === null">
            <button type="button" class="st-btn st-btn-v" @click="next()">
                <span x-text="idx + 1 < steps.length ? 'Próximo exercício' : 'Finalizar treino'"></span> {!! StIcon::svg('chevron-right') !!}
            </button>
        </template>
    </div>
    <button type="button" class="st-mut" style="background:none;border:0;font-size:14px;cursor:pointer;margin-top:-4px;" x-show="cur() !== null && idx + 1 < steps.length" @click="next()" x-text="exs().length > 1 ? 'Pular este ' + ex().group.toLowerCase() : 'Pular este exercício'">Pular este exercício</button>

    {{-- Fim --}}
    <div class="aw-done" x-show="finished" x-cloak>
        <div style="text-align:center;max-width:340px;width:100%;">
            <div class="st-ic g" style="width:76px;height:76px;border-radius:24px;margin:0 auto 14px;">{!! StIcon::svg('trophy', 'st-i') !!}</div>
            <div class="st-h1">Treino concluído!</div>
            <div class="st-sub" style="margin:6px 0 4px;">{{ $day->name }}</div>
            <div style="font-size:30px;font-weight:800;color:var(--st-v);margin:8px 0 14px;" x-text="clock(elapsed)"></div>
            <template x-if="score">
                <div class="st-card" style="margin:0 0 18px;text-align:center;">
                    <div x-show="score.awarded" style="font-size:22px;font-weight:800;color:var(--st-g-dk);">+<span x-text="score.points"></span> pontos 🏆</div>
                    <div x-show="!score.awarded" style="font-size:14px;font-weight:700;color:var(--st-mut, #6b6b80);">Os pontos do treino de hoje já foram contados ✅</div>
                    <div class="st-sub" style="margin-top:4px;" x-show="score.position">Você está em <b x-text="score.position + 'º'"></b> no ranking do mês, com <b x-text="score.month_points"></b> pontos.</div>
                    <a href="{{ route('student.ranking') }}" style="display:inline-block;margin-top:8px;font-size:14px;font-weight:700;color:var(--st-v);">Ver ranking →</a>
                </div>
            </template>
            <template x-if="checkinId">
                <div class="st-card" style="margin:0 0 18px;text-align:left;">
                    <div class="st-row-title" style="text-align:center;">Como foi o treino?</div>
                    <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px;margin-top:10px;">
                        @foreach(\App\Models\WorkoutCheckin::RATINGS as $rk => [$remo, $rlabel])
                            <button type="button" @click="rate('{{ $rk }}')"
                                    :style="rating === '{{ $rk }}' ? 'border-color:var(--st-v);background:var(--st-vbg)' : ''"
                                    style="display:flex;flex-direction:column;align-items:center;gap:2px;padding:9px 2px;border:1.5px solid var(--st-line);border-radius:12px;background:#fff;font-size:12px;font-weight:700;color:#0b0b12;cursor:pointer;">
                                <span style="font-size:22px;line-height:1;">{{ $remo }}</span>{{ $rlabel }}
                            </button>
                        @endforeach
                    </div>
                    <textarea x-model="note" rows="2" maxlength="500" placeholder="Recado para o personal (opcional). Ex.: senti o joelho no agachamento"
                              style="width:100%;margin-top:10px;border:1.5px solid var(--st-line);border-radius:12px;padding:10px 12px;font-size:14px;font-family:inherit;resize:none;"></textarea>
                    <button type="button" x-show="note.trim() && !noteSent" @click="sendNote()" class="st-btn st-btn-g" style="margin-top:8px;padding:11px;">Enviar recado</button>
                    <div x-show="noteSent" style="margin-top:8px;font-size:13px;font-weight:700;color:var(--st-g-dk);text-align:center;">Recado enviado ✅ Seu personal vai ver.</div>
                </div>
            </template>
            <a href="{{ route('student.dashboard') }}" class="st-btn st-btn-v">Voltar ao início</a>
        </div>
    </div>
</div>

<script>
function activeWorkout(plan, startId, csrf) {
    return {
        plan, steps: [], idx: 0, elapsed: 0, tick: null,
        resting: false, restLeft: 0, restTimer: null,
        showVideo: {}, finished: false, yt: {}, score: null, checkinId: null, rating: '', note: '', noteSent: false,

        findVideo(e) {
            this.yt[e.id] = { loading: true };
            fetch(@js(route('student.exercise.youtube')) + '?name=' + encodeURIComponent(e.name), { headers: { 'Accept': 'application/json' } })
                .then(r => r.json().then(j => ({ ok: r.ok, j })))
                .then(({ ok, j }) => { this.yt[e.id] = ok && j.video_id ? { id: j.video_id } : { error: 'Vídeo indisponível agora' }; })
                .catch(() => { this.yt[e.id] = { error: 'Vídeo indisponível agora' }; });
        },

        init() {
            // Cada passo do treino é um exercício, ou um bi-set/tri-set inteiro (exercícios seguidos do mesmo grupo).
            // O Alpine pode chamar init() duas vezes (sozinho e pelo x-init): só monta e liga o relógio uma vez.
            if (this.steps.length) return;
            this.plan.forEach((e, i) => {
                const last = this.steps[this.steps.length - 1];
                if (e.group_key && last && this.plan[last[last.length - 1]].group_key === e.group_key) last.push(i);
                else this.steps.push([i]);
            });
            const s = this.steps.findIndex(st => st.some(i => Number(this.plan[i].id) === Number(startId)));
            this.idx = s >= 0 ? s : 0;
            this.tick = setInterval(() => this.elapsed++, 1000);
        },
        exs() { return (this.steps[this.idx] || []).map(i => this.plan[i]); },
        ex() { return this.exs()[0] || null; },
        letter(k) { return String.fromCharCode(65 + k); },
        // Próxima série: no bi-set alterna A1, B1, A2, B2...
        cur() {
            const xs = this.exs(), rounds = Math.max(0, ...xs.map(e => e.rows.length));
            for (let i = 0; i < rounds; i++) for (let k = 0; k < xs.length; k++) {
                if (xs[k].rows[i] && !xs[k].rows[i].done) return { e: xs[k], k, i };
            }
            return null;
        },
        isCur(e, i) { const c = this.cur(); return !!c && c.e === e && c.i === i; },
        stepRest() { const xs = this.exs(); if (!xs.length) return 0; return xs[xs.length - 1].rest || Math.max(0, ...xs.map(e => e.rest || 0)); },
        doneCount() { return this.plan.filter(e => e.done_today).length; },

        completeSet() {
            const c = this.cur();
            if (c === null) return;
            const e = c.e, i = c.i, r = e.rows[i];
            if (r.kg === '' && r.target_load && /^\d+([.,]\d+)?$/.test(r.target_load)) r.kg = r.target_load;
            if (r.reps === '' && r.target_reps && /^\d+$/.test(r.target_reps)) r.reps = r.target_reps;
            r.done = true;
            if (!e.rows.some(x => !x.done)) this.save(e);
            const n = this.cur();
            // descansa ao fim da série (no bi-set, só no fim da rodada)
            if (n !== null && n.k <= c.k && this.stepRest()) this.startRest(this.stepRest());
            // mantém o botão da próxima série à vista (acima do menu)
            this.$nextTick(() => this.$refs.foot?.scrollIntoView({ block: 'nearest', behavior: 'smooth' }));
        },
        toggleRow(e, i) {
            e.rows[i].done = !e.rows[i].done;
            if (!e.rows.some(x => !x.done)) this.save(e);
        },
        save(e) {
            this.stopRest();
            e.done_today = true;
            if (navigator.vibrate) navigator.vibrate([80, 60, 80]);
            fetch(`/aluno/exercicio/${e.id}/toggle`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ mode: 'complete', sets: e.rows.map(r => ({ kg: r.kg, reps: r.reps, done: r.done })) }),
            }).catch(() => {});
        },
        startRest(sec) {
            this.stopRest();
            this.restLeft = sec; this.resting = true;
            this.restTimer = setInterval(() => {
                this.restLeft--;
                if (this.restLeft <= 0) { this.stopRest(); if (navigator.vibrate) navigator.vibrate([200, 100, 200]); }
            }, 1000);
        },
        stopRest() { clearInterval(this.restTimer); this.resting = false; },
        go(i) { if (i < 0 || i >= this.steps.length) return; this.stopRest(); this.showVideo = {}; this.idx = i; window.scrollTo({ top: 0, behavior: 'smooth' }); document.querySelector('main')?.scrollTo({ top: 0, behavior: 'smooth' }); },
        next() {
            if (this.idx + 1 < this.steps.length) { this.go(this.idx + 1); return; }
            this.stopRest(); clearInterval(this.tick); this.finished = true;
            // Pontos do ranking (1 vez por dia, só se marcou algum exercício)
            setTimeout(() => fetch(@js(route('student.workout.finish', [$workout, $day])), { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ duration: this.elapsed }) })
                .then(r => r.ok ? r.json() : null).then(d => { if (d && (d.awarded || d.position)) this.score = d; if (d && d.checkin_id) this.checkinId = d.checkin_id; }).catch(() => {}), 900); // espera o último exercício salvar
        },
        // "Como foi o treino?" e recado: vão para o painel do personal e o resumo no WhatsApp dele
        saveCheckin(data) {
            if (!this.checkinId) return Promise.resolve(false);
            return fetch(@js(url('/aluno/treino/checkin')) + '/' + this.checkinId, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify(data) })
                .then(r => r.ok).catch(() => false);
        },
        rate(k) { this.rating = k; this.saveCheckin({ rating: k }); },
        sendNote() { this.saveCheckin({ note: this.note }).then(ok => { if (ok) this.noteSent = true; }); },
        clock(s) { s = Math.max(0, s); const h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = String(s % 60).padStart(2, '0'); return h ? `${h}:${String(m).padStart(2, '0')}:${x}` : `${m}:${x}`; },
    };
}
</script>
@endsection
