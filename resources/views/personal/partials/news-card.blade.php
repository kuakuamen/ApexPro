{{-- Novidades do ApexPro (Tela Inicial do personal). Para lançar uma novidade: acrescente um item na lista. --}}
@php
    $news = [
        [
            'id' => 'meus-videos-2026-12',
            'tag' => 'Novidade',
            'title' => 'Seus próprios vídeos nos treinos dos alunos',
            'text' => 'Grave o exercício no celular (até 30 segundos) e envie em Biblioteca › Meus vídeos. Nos treinos novos, o seu vídeo entra sozinho no lugar do GIF.',
            'cta' => 'Ver Meus vídeos',
            'url' => route('personal.videos.index'),
            'art' => 'video',
        ],
    ];
@endphp
<style>
    .nw { position: relative; display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); background: #fff; border: 1px solid #ececf3; border-radius: 22px; overflow: hidden; box-shadow: 0 10px 30px rgba(17, 17, 34, .05); }
    .nw-head { position: absolute; top: 14px; right: 14px; z-index: 2; }
    .nw-x { width: 32px; height: 32px; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #8a8aa0; }
    .nw-x:hover { background: #f3f3f8; color: #33334a; }
    .nw-art { position: relative; min-height: 260px; background: radial-gradient(120% 90% at 20% 10%, #3b2a8a 0%, #14112a 55%, #0b0b12 100%); display: flex; align-items: center; justify-content: center; overflow: hidden; }
    .nw-art::after { content: ''; position: absolute; width: 320px; height: 320px; border-radius: 50%; right: -90px; bottom: -140px; background: radial-gradient(circle, rgba(34, 211, 238, .35), transparent 65%); }
    .nw-tag { position: absolute; top: 18px; left: 18px; z-index: 1; font-size: 11px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #fff; padding: 6px 12px; border-radius: 999px; background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7); }
    .nw-phone { position: relative; z-index: 1; width: 150px; height: 226px; margin-top: 22px; border-radius: 26px; background: #0b0b12; border: 4px solid #2a2740; padding: 10px 9px; display: flex; flex-direction: column; gap: 7px; box-shadow: 0 24px 60px rgba(0, 0, 0, .45); transform: rotate(-4deg); }
    .nw-notch { width: 46px; height: 7px; border-radius: 6px; background: #2a2740; align-self: center; }
    .nw-vid { flex: 1; border-radius: 14px; background: linear-gradient(135deg, #22d3ee, #6366f1 55%, #a855f7); display: flex; align-items: center; justify-content: center; position: relative; }
    .nw-play { width: 40px; height: 40px; border-radius: 50%; background: #fff; display: flex; align-items: center; justify-content: center; color: #6366f1; }
    .nw-mine { position: absolute; left: 7px; bottom: 7px; font-size: 10px; font-weight: 800; color: #4c1d95; background: #fff; padding: 2px 8px; border-radius: 999px; }
    .nw-ex { font-size: 12px; font-weight: 800; color: #fff; }
    .nw-sub { font-size: 11px; color: #9a9ab0; }
    .nw-body { padding: 30px 30px 24px; display: flex; flex-direction: column; gap: 10px; }
    .nw-eyebrow { font-size: 11px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; color: #6366f1; }
    .nw-title { font-size: clamp(20px, 2.2vw, 26px); font-weight: 900; line-height: 1.15; color: #0b0b12; letter-spacing: -.01em; }
    .nw-text { font-size: 14.5px; line-height: 1.6; color: #55556a; }
    .nw-foot { margin-top: auto; padding-top: 10px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .nw-nav { display: flex; align-items: center; gap: 10px; color: #8a8aa0; }
    .nw-nav button { width: 30px; height: 30px; border-radius: 9px; display: flex; align-items: center; justify-content: center; }
    .nw-nav button:hover { background: #f3f3f8; color: #33334a; }
    .nw-dots { display: flex; gap: 5px; }
    .nw-dots i { width: 7px; height: 7px; border-radius: 999px; background: #d9d3fb; transition: width .2s; }
    .nw-dots i.on { width: 18px; background: linear-gradient(90deg, #6366f1, #a855f7); }
    @media (max-width: 760px) { .nw { grid-template-columns: 1fr; } .nw-art { min-height: 220px; } .nw-body { padding: 22px 20px 20px; } }
</style>
<div x-data="apxNews(@js($news))" x-show="list.length" x-cloak>
    <template x-if="cur()">
        <div class="nw">
            <div class="nw-head"><button type="button" class="nw-x" @click="hide()" title="Esconder esta novidade">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2.2" d="M6 6l12 12M18 6L6 18"/></svg></button></div>
            <div class="nw-art">
                <span class="nw-tag" x-text="cur().tag"></span>
                <div class="nw-phone">
                    <span class="nw-notch"></span>
                    <div class="nw-vid"><span class="nw-play"><svg width="18" height="18" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg></span><span class="nw-mine">Seu vídeo</span></div>
                    <span class="nw-ex">Supino reto</span>
                    <span class="nw-sub">4 × 10 · descanso 60s</span>
                </div>
            </div>
            <div class="nw-body">
                <span class="nw-eyebrow">Novidades do ApexPro</span>
                <h2 class="nw-title" x-text="cur().title"></h2>
                <p class="nw-text" x-text="cur().text"></p>
                <div class="nw-foot">
                    <a :href="cur().url" class="apx-btn apx-btn-primary"><span x-text="cur().cta"></span> →</a>
                    <div class="nw-nav" x-show="list.length > 1">
                        <button type="button" @click="go(-1)" aria-label="Anterior"><svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2.2" d="M15 19l-7-7 7-7"/></svg></button>
                        <span class="nw-dots"><template x-for="(n, k) in list" :key="n.id"><i :class="k === i && 'on'"></i></template></span>
                        <button type="button" @click="go(1)" aria-label="Próxima"><svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2.2" d="M9 5l7 7-7 7"/></svg></button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
<script>
function apxNews(all) {
    const KEY = 'apx-news-hidden';
    const hidden = () => { try { return JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) { return []; } };
    return {
        list: all.filter(n => !hidden().includes(n.id)), i: 0,
        cur() { return this.list[this.i] || null; },
        go(d) { this.i = (this.i + d + this.list.length) % this.list.length; },
        hide() {
            const n = this.cur(); if (!n) return;
            localStorage.setItem(KEY, JSON.stringify(hidden().concat(n.id)));
            this.list = this.list.filter(x => x.id !== n.id); this.i = 0;
        },
    };
}
</script>
