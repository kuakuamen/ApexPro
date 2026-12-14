{{-- Novidades do ApexPro (Tela Inicial do personal): banner com setinhas. Para lançar uma novidade, acrescente um item na lista.
     title + hl: o pedaço "hl" do título sai em degradê. chips: cartõezinhos que flutuam em volta do celular. --}}
@php
    $news = [
        [
            'id' => 'assessor-2026-12',
            'tag' => 'Novidade',
            'title' => 'Seu assessor',
            'hl' => 'no WhatsApp',
            'text' => 'Cadastre alunos, lance avaliações, monte treinos e dietas com IA, dê baixa em pagamentos e marque a agenda só mandando mensagem.',
            'cta' => 'Ver o que ele faz',
            'url' => route('personal.assessor'),
            'chat' => [
                ['me', 'O Rafael pagou R$ 250 no Pix, dá baixa'],
                ['apex', 'Pronto! Baixa de R$ 250,00 do Rafael ✅'],
                ['me', 'Monta um treino 3x na semana pra Bia'],
                ['apex', 'Montei o rascunho com 3 dias 💪 Quer ver antes de aprovar?'],
            ],
            'chips' => [
                ['💰', 'Pagamento lançado', 'Rafael · R$ 250,00'],
                ['⏰', 'Lembrete às 07:00', 'Avaliação da Ana às 8h'],
                ['🤖', 'Treino com IA', 'Rascunho pronto em segundos'],
            ],
        ],
        [
            'id' => 'meus-videos-2026-12',
            'tag' => 'Novidade',
            'title' => 'Seus próprios vídeos',
            'hl' => 'nos treinos dos alunos',
            'text' => 'Grave o exercício no celular (até 30 segundos) e envie em Biblioteca › Meus vídeos. Nos treinos novos, o seu vídeo entra sozinho no lugar do GIF.',
            'cta' => 'Ver Meus vídeos',
            'url' => route('personal.videos.index'),
            'img' => asset('img/novidades/meus-videos-app.jpg') . '?v=2', // print real da tela do aluno
            'chips' => [
                ['🎬', 'Seu vídeo', 'Gravado por você'],
                ['⚡', 'Entrou sozinho', 'Agachamento no Smith'],
                ['📱', 'No app do aluno', 'Toca direto no treino'],
            ],
        ],
    ];
@endphp
<style>
    .nw { position: relative; display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); min-height: 300px; border-radius: 24px; overflow: hidden; color: #fff; isolation: isolate;
          background: radial-gradient(70% 120% at 0% 0%, #4c1d95 0%, transparent 60%), radial-gradient(60% 90% at 100% 100%, #0e7490 0%, transparent 60%), linear-gradient(135deg, #1e0b3d 0%, #2e1065 45%, #120826 100%);
          box-shadow: 0 24px 60px -28px rgba(46, 16, 101, .75); }
    .nw::before { content: ''; position: absolute; inset: 0; z-index: -1; opacity: .35;
          background-image: radial-gradient(rgba(255, 255, 255, .35) 1px, transparent 1px); background-size: 22px 22px;
          -webkit-mask-image: linear-gradient(90deg, transparent 0%, #000 55%, #000 100%); mask-image: linear-gradient(90deg, transparent 0%, #000 55%, #000 100%); }
    .nw-glow { position: absolute; z-index: -1; border-radius: 50%; filter: blur(50px); }
    .nw-glow.a { width: 280px; height: 280px; right: 10%; top: -80px; background: rgba(168, 85, 247, .55); }
    .nw-glow.b { width: 240px; height: 240px; right: -40px; bottom: -90px; background: rgba(34, 211, 238, .45); }
    .nw-x { position: absolute; top: 14px; right: 14px; z-index: 5; width: 34px; height: 34px; border-radius: 11px; display: grid; place-items: center; color: rgba(255, 255, 255, .7); background: rgba(255, 255, 255, .08); }
    .nw-x:hover { background: rgba(255, 255, 255, .16); color: #fff; }

    .nw-body { position: relative; z-index: 2; padding: 34px 10px 26px 34px; display: flex; flex-direction: column; gap: 12px; }
    .nw-tag { align-self: flex-start; display: inline-flex; align-items: center; gap: 7px; font-size: 11px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; padding: 6px 12px 6px 8px; border-radius: 999px; background: rgba(255, 255, 255, .1); border: 1px solid rgba(255, 255, 255, .18); }
    .nw-tag i { width: 8px; height: 8px; border-radius: 50%; background: #22d3ee; box-shadow: 0 0 0 4px rgba(34, 211, 238, .25); }
    .nw-title { font-size: clamp(26px, 3vw, 38px); font-weight: 900; line-height: 1.04; letter-spacing: -.025em; }
    .nw-title em { font-style: normal; display: block; background: linear-gradient(90deg, #67e8f9, #a5b4fc 45%, #f0abfc); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .nw-text { font-size: 14.5px; line-height: 1.6; color: rgba(237, 233, 254, .82); max-width: 470px; }
    .nw-foot { margin-top: auto; padding-top: 8px; display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
    .nw-cta { display: inline-flex; align-items: center; gap: 10px; padding: 13px 22px; border-radius: 999px; font-size: 14.5px; font-weight: 800; color: #2e1065; background: #fff; box-shadow: 0 12px 30px -10px rgba(255, 255, 255, .45); transition: transform .15s; }
    .nw-cta:hover { transform: translateY(-1px); }
    .nw-cta b { width: 24px; height: 24px; border-radius: 50%; display: grid; place-items: center; color: #fff; background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7); font-size: 13px; }
    .nw-nav { display: flex; align-items: center; gap: 8px; }
    .nw-nav button { width: 32px; height: 32px; border-radius: 50%; display: grid; place-items: center; color: #fff; background: rgba(255, 255, 255, .1); border: 1px solid rgba(255, 255, 255, .16); }
    .nw-nav button:hover { background: rgba(255, 255, 255, .2); }
    .nw-dots { display: flex; gap: 5px; }
    .nw-dots i { width: 7px; height: 7px; border-radius: 999px; background: rgba(255, 255, 255, .3); transition: width .2s; }
    .nw-dots i.on { width: 20px; background: #fff; }

    .nw-art { position: relative; min-height: 300px; }
    .nw-phone { position: absolute; z-index: 2; left: 50%; bottom: -30px; width: 200px; margin-left: -100px; border-radius: 32px 32px 0 0; background: #0b0b12; border: 7px solid #1a1530; border-bottom: 0; overflow: hidden;
          box-shadow: 0 0 0 1px rgba(255, 255, 255, .12), 0 30px 70px rgba(0, 0, 0, .6); transform: rotate(5deg); transform-origin: bottom center; max-height: 300px; }
    .nw-phone::before { content: ''; position: absolute; top: 6px; left: 50%; width: 54px; height: 6px; margin-left: -27px; border-radius: 6px; background: #1a1530; z-index: 2; }
    .nw-phone img { display: block; width: 100%; height: auto; }
    .nw-chat { background: #efeae2; padding: 0 0 40px; display: flex; flex-direction: column; gap: 6px; }
    .nw-chat-top { display: flex; align-items: center; gap: 7px; background: #120826; color: #fff; padding: 18px 10px 9px; font-size: 11.5px; font-weight: 800; }
    .nw-chat-top i { width: 24px; height: 24px; border-radius: 50%; background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7); display: grid; place-items: center; font-style: normal; font-size: 11px; }
    .nw-chat-top small { display: block; font-weight: 600; font-size: 9.5px; color: #4ade80; }
    .nw-b { max-width: 86%; font-size: 10.5px; line-height: 1.35; padding: 6px 8px; border-radius: 9px; color: #111b21; box-shadow: 0 1px 1px rgba(0, 0, 0, .08); margin: 0 8px; }
    .nw-b.me { align-self: flex-end; background: #d9fdd3; border-top-right-radius: 2px; }
    .nw-b.apex { align-self: flex-start; background: #fff; border-top-left-radius: 2px; }

    .nw-chip { position: absolute; z-index: 3; display: flex; align-items: center; gap: 9px; padding: 9px 13px 9px 9px; border-radius: 16px; background: rgba(255, 255, 255, .96); color: #14141c; box-shadow: 0 18px 40px -12px rgba(0, 0, 0, .55); white-space: nowrap; animation: nwFloat 5s ease-in-out infinite; }
    .nw-chip span { width: 32px; height: 32px; border-radius: 11px; display: grid; place-items: center; font-size: 16px; background: #f3efff; }
    .nw-chip b { display: block; font-size: 12.5px; font-weight: 800; }
    .nw-chip small { display: block; font-size: 11px; color: #6b6b80; }
    .nw-chip.c0 { right: calc(50% + 62px); top: 20%; }
    .nw-chip.c1 { left: calc(50% + 80px); top: 46%; animation-delay: -1.7s; }
    .nw-chip.c2 { right: calc(50% + 74px); bottom: 10%; animation-delay: -3.3s; }
    @keyframes nwFloat { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-7px); } }
    @media (prefers-reduced-motion: reduce) { .nw-chip { animation: none; } }

    @media (max-width: 1500px) { .nw-chip.c1 { display: none; } }
    @media (max-width: 760px) {
        .nw { grid-template-columns: 1fr; }
        .nw-body { padding: 26px 22px 8px; }
        .nw-art { min-height: 250px; }
        .nw-phone { width: 170px; margin-left: -85px; }
        .nw-chip.c0 { right: auto; left: 4%; top: 0; } .nw-chip.c2 { display: none; }
    }
</style>
<div x-data="apxNews(@js($news))" x-show="list.length" x-cloak>
    <template x-if="cur()">
        <div class="nw">
            <span class="nw-glow a"></span><span class="nw-glow b"></span>
            <button type="button" class="nw-x" @click="hide()" title="Esconder esta novidade">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2.2" d="M6 6l12 12M18 6L6 18"/></svg></button>
            <div class="nw-body">
                <span class="nw-tag"><i></i><span x-text="cur().tag + ' no ApexPro'"></span></span>
                <h2 class="nw-title"><span x-text="cur().title"></span> <em x-text="cur().hl"></em></h2>
                <p class="nw-text" x-text="cur().text"></p>
                <div class="nw-foot">
                    <a :href="cur().url" class="nw-cta"><span x-text="cur().cta"></span> <b>→</b></a>
                    <div class="nw-nav" x-show="list.length > 1">
                        <button type="button" @click="go(-1)" aria-label="Anterior"><svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2.4" d="M15 19l-7-7 7-7"/></svg></button>
                        <span class="nw-dots"><template x-for="(n, k) in list" :key="n.id"><i :class="k === i && 'on'"></i></template></span>
                        <button type="button" @click="go(1)" aria-label="Próxima"><svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2.4" d="M9 5l7 7-7 7"/></svg></button>
                    </div>
                </div>
            </div>
            <div class="nw-art">
                <div class="nw-phone">
                    <template x-if="cur().img"><img :src="cur().img" alt="Tela do app do ApexPro" loading="lazy"></template>
                    <template x-if="cur().chat">
                        <div class="nw-chat">
                            <div class="nw-chat-top"><i>A</i><span>Assessor Apex<small>online</small></span></div>
                            <template x-for="(m, k) in cur().chat" :key="k"><div class="nw-b" :class="m[0]" x-text="m[1]"></div></template>
                        </div>
                    </template>
                </div>
                <template x-for="(c, k) in (cur().chips || [])" :key="cur().id + k">
                    <div class="nw-chip" :class="'c' + k"><span x-text="c[0]"></span><div><b x-text="c[1]"></b><small x-text="c[2]"></small></div></div>
                </template>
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
