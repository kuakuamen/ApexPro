{{-- Novidades do ApexPro (Tela Inicial do personal). Para lançar uma novidade: acrescente um item na lista. --}}
@php
    $news = [
        [
            'id' => 'assessor-2026-12',
            'tag' => 'Novidade',
            'title' => 'Seu assessor Apex no WhatsApp',
            'text' => 'Cadastre alunos, lance avaliações, monte treinos e dietas com IA, dê baixa em pagamentos e marque a agenda só mandando mensagem. Ele ainda te lembra dos compromissos 1 hora antes.',
            'cta' => 'Ver o que ele faz',
            'url' => route('personal.assessor'),
            'chat' => [
                ['me', 'O Rafael pagou R$ 250 no Pix, dá baixa'],
                ['apex', 'Pronto! Baixa de R$ 250,00 do Rafael ✅ Acesso liberado.'],
                ['me', 'Monta um treino 3x na semana pra Bia'],
                ['apex', 'Montei o rascunho com 3 dias 💪 Quer ver antes de aprovar?'],
            ],
        ],
        [
            'id' => 'meus-videos-2026-12',
            'tag' => 'Novidade',
            'title' => 'Seus próprios vídeos nos treinos dos alunos',
            'text' => 'Grave o exercício no celular (até 30 segundos) e envie em Biblioteca › Meus vídeos. Nos treinos novos, o seu vídeo entra sozinho no lugar do GIF.',
            'cta' => 'Ver Meus vídeos',
            'url' => route('personal.videos.index'),
            'img' => asset('img/novidades/meus-videos-app.jpg') . '?v=2', // print real da tela do aluno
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
    .nw-phone { position: absolute; z-index: 1; left: 50%; top: 34px; width: 190px; margin-left: -95px; border-radius: 30px 30px 0 0; background: #0b0b12; border: 6px solid #22203a; border-bottom: 0; padding: 0; overflow: hidden; box-shadow: 0 24px 60px rgba(0, 0, 0, .5); transform: rotate(-4deg); transform-origin: bottom center; }
    .nw-phone img { display: block; width: 100%; height: auto; }
    .nw-chat { background: #efeae2; padding: 0 0 14px; min-height: 260px; display: flex; flex-direction: column; gap: 6px; }
    .nw-chat-top { display: flex; align-items: center; gap: 7px; background: #0b0b12; color: #fff; padding: 9px 10px; font-size: 11.5px; font-weight: 800; }
    .nw-chat-top i { width: 22px; height: 22px; border-radius: 50%; background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7); display: grid; place-items: center; font-style: normal; font-size: 11px; }
    .nw-chat-top small { display: block; font-weight: 600; font-size: 9.5px; color: #22c55e; }
    .nw-b { max-width: 84%; font-size: 10.5px; line-height: 1.35; padding: 6px 8px; border-radius: 9px; color: #111b21; box-shadow: 0 1px 1px rgba(0, 0, 0, .08); margin: 0 8px; }
    .nw-b.me { align-self: flex-end; background: #d9fdd3; border-top-right-radius: 2px; }
    .nw-b.apex { align-self: flex-start; background: #fff; border-top-left-radius: 2px; }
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
                    <template x-if="cur().img"><img :src="cur().img" alt="Tela do app do ApexPro" loading="lazy"></template>
                    <template x-if="cur().chat">
                        <div class="nw-chat">
                            <div class="nw-chat-top"><i>A</i><span>Assessor Apex<small>online</small></span></div>
                            <template x-for="(m, k) in cur().chat" :key="k"><div class="nw-b" :class="m[0]" x-text="m[1]"></div></template>
                        </div>
                    </template>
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
