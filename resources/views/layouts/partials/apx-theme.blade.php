{{-- Paleta ApexPro: preto + neon (ciano / azul / roxo). CSS puro: funciona sem recompilar o Tailwind. --}}
<style>
    :root {
        --apx-black: #09090d;
        --apx-ink: #0b0b12;
        --apx-cyan: #22d3ee;
        --apx-blue: #3b82f6;
        --apx-violet: #8b5cf6;
        --apx-purple: #a855f7;
        --apx-grad: linear-gradient(135deg, #22d3ee 0%, #6366f1 50%, #a855f7 100%);
    }

    /* ── Menu lateral ─────────────────────────────────────────── */
    .apx-sidebar { background: var(--apx-black) !important; border-right: 1px solid rgba(139, 92, 246, .18) !important; }
    .apx-logo { height: 54px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border-bottom: 1px solid rgba(255, 255, 255, .06); }
    /* Logo: "A" em facetas (public/img/apex-a-branco.svg) + nome em Montserrat ("Apex" branco, "Pro" degradê) */
    .apx-logo-mark { width: 36px; height: 36px; border-radius: 10px; background: var(--apx-grad); display: flex; align-items: center; justify-content: center; box-shadow: 0 0 18px rgba(139, 92, 246, .40); }
    .apx-logo-mark img { width: 64%; height: 64%; display: block; }
    .apx-logo-text { font-family: 'Montserrat', sans-serif; font-size: 21px; font-weight: 800; letter-spacing: -.02em; color: #fff; }
    .apx-logo-text .apx-pro { background: var(--apx-grad); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .apx-nav { flex: 1; overflow-y: auto; padding: 6px 10px 8px; }
    .apx-nav::-webkit-scrollbar { width: 4px; }
    .apx-nav::-webkit-scrollbar-thumb { background: rgba(139, 92, 246, .35); border-radius: 4px; }
    .apx-sec { padding: 14px 10px 6px; font-size: 10px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: #5d5d72; }
    .apx-link { position: relative; display: flex; align-items: center; gap: 12px; width: 100%; height: 36px; margin-bottom: 3px; padding: 0 8px; border-radius: 9px; font-size: 13.5px; font-weight: 500; color: #b4b4c6; text-align: left; transition: background .15s, color .15s; }
    .apx-link svg { width: 18px; height: 18px; flex-shrink: 0; color: #6b6b82; transition: color .15s; }
    .apx-link:hover { background: rgba(255, 255, 255, .05); color: #fff; }
    .apx-link:hover svg { color: var(--apx-cyan); }
    .apx-link.is-active { background: linear-gradient(90deg, rgba(34, 211, 238, .14), rgba(168, 85, 247, .10)); color: #fff; box-shadow: inset 0 0 0 1px rgba(139, 92, 246, .28); }
    .apx-link.is-active::before { content: ""; position: absolute; left: -10px; top: 8px; bottom: 8px; width: 3px; border-radius: 0 3px 3px 0; background: var(--apx-grad); box-shadow: 0 0 10px rgba(139, 92, 246, .8); }
    .apx-link.is-active svg { color: var(--apx-cyan); filter: drop-shadow(0 0 6px rgba(34, 211, 238, .6)); }
    .apx-link .apx-chev { margin-left: auto; width: 14px; height: 14px; transition: transform .2s; }
    .apx-sub { margin: 2px 0 2px 19px; padding-left: 9px; border-left: 1px solid rgba(255, 255, 255, .08); }
    .apx-sub .apx-link { height: 32px; font-size: 13px; }
    .apx-sub .apx-link.is-active::before { left: -10px; }

    /* Assinatura + usuário (rodapé do menu) */
    .apx-account { position: relative; flex-shrink: 0; border-top: 1px solid rgba(255, 255, 255, .06); padding: 8px 10px; }
    .apx-plan { display: flex; align-items: center; gap: 10px; width: 100%; padding: 7px 10px; margin-bottom: 7px; border-radius: 11px; text-align: left; background: linear-gradient(135deg, rgba(34, 211, 238, .08), rgba(168, 85, 247, .12)); border: 1px solid rgba(139, 92, 246, .25); transition: border-color .15s; }
    .apx-plan:hover { border-color: rgba(139, 92, 246, .6); }
    .apx-plan-name { font-size: 13px; font-weight: 700; color: #fff; line-height: 1.2; }
    .apx-plan-status { font-size: 11px; color: #9a9ab0; line-height: 1.3; }
    .apx-dot { display: inline-block; width: 6px; height: 6px; border-radius: 50%; margin-right: 4px; vertical-align: middle; }
    .apx-menu { position: absolute; left: 10px; right: 10px; bottom: calc(100% - 6px); z-index: 60; padding: 6px; border-radius: 12px; background: #15151d; border: 1px solid rgba(139, 92, 246, .3); box-shadow: 0 -12px 32px rgba(0, 0, 0, .55); }
    .apx-menu-item { display: flex; align-items: center; gap: 9px; width: 100%; padding: 8px 10px; border-radius: 8px; font-size: 13px; font-weight: 500; color: #d4d4e0; text-align: left; }
    .apx-menu-item:hover { background: rgba(255, 255, 255, .06); color: #fff; }
    .apx-menu-item svg { width: 16px; height: 16px; color: #8b8ba0; }
    .apx-menu-item.is-danger { color: #fb7185; }
    .apx-menu-item.is-danger svg { color: #fb7185; }
    .apx-user-btn { position: relative; flex-shrink: 0; border-radius: 50%; padding: 0; }
    .apx-notif-dot { position: absolute; top: -2px; right: -2px; width: 11px; height: 11px; border-radius: 50%; background: #ef4444; border: 2px solid #0b0b10; box-shadow: 0 0 8px rgba(239, 68, 68, .8); }
    .apx-menu-sub { display: flex; flex-direction: column; gap: 3px; padding: 9px 10px 10px; margin-bottom: 4px; border-radius: 9px; background: linear-gradient(135deg, rgba(34, 211, 238, .08), rgba(168, 85, 247, .12)); border: 1px solid rgba(139, 92, 246, .25); }
    .apx-menu-sub-title { font-size: 12.5px; font-weight: 700; color: #fff; }
    .apx-menu-sub-status { font-size: 11px; color: #9a9ab0; }
    .apx-menu-sub-alert { font-size: 11px; font-weight: 600; color: #f87171; }
    .apx-user { display: flex; align-items: center; gap: 10px; padding: 0 4px; }
    .apx-user-avatar { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; flex-shrink: 0; border: 1px solid rgba(139, 92, 246, .45); }
    .apx-user-initial { width: 32px; height: 32px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; background: var(--apx-grad); color: #fff; font-weight: 700; }

    /* Personal: menu sempre aberto no computador */
    @media (min-width: 1024px) {
        .apx-personal .apx-sidebar { transform: none !important; translate: none !important; pointer-events: auto !important; }
        .apx-personal .apx-sidebar[x-cloak] { display: flex !important; } /* aparece já no carregamento */
        .apx-personal .apx-main { margin-left: 16rem !important; width: calc(100% - 16rem) !important; }
        .apx-personal .apx-topbar,
        .apx-personal .apx-backdrop { display: none !important; }
    }

    /* ── Tema claro (páginas já convertidas) ─────────────────── */
    body.apx-light { background: #ffffff !important; color: var(--apx-ink); }
    .apx-light .apx-topbar { background: var(--apx-black) !important; }

    .apx-hero { position: relative; overflow: hidden; border-radius: 20px; padding: 28px 32px; background: var(--apx-ink); color: #fff; border: 1px solid rgba(139, 92, 246, .3); box-shadow: 0 18px 40px rgba(17, 17, 34, .18); }
    .apx-hero::before { content: ""; position: absolute; inset: 0; pointer-events: none; background: radial-gradient(420px 220px at 100% 0%, rgba(34, 211, 238, .22), transparent 70%), radial-gradient(420px 240px at 0% 100%, rgba(168, 85, 247, .25), transparent 70%); }
    .apx-hero > * { position: relative; }

    /* Fundo preto sólido no topo da tela inicial e no menu lateral (sem os brilhos). */
    .apx-sidebar { background: #000 !important; backdrop-filter: none !important; }
    .apx-hero { background: #000; }
    .apx-hero::before { display: none; }
    .apx-eyebrow { display: inline-block; font-size: 11px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; background: var(--apx-grad); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .apx-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; border-radius: 12px; padding: 12px 20px; font-size: 14px; font-weight: 700; white-space: nowrap; transition: transform .15s, box-shadow .15s, background .15s; }
    .apx-btn:hover { transform: translateY(-1px); }
    .apx-btn svg { width: 18px; height: 18px; }
    .apx-btn-primary { background: var(--apx-grad); color: #fff; box-shadow: 0 8px 24px rgba(99, 102, 241, .35); }
    .apx-btn-primary:hover { box-shadow: 0 10px 30px rgba(139, 92, 246, .5); }
    .apx-btn-ghost { color: #fff; background: rgba(255, 255, 255, .05); border: 1px solid rgba(255, 255, 255, .18); }
    .apx-btn-ghost:hover { border-color: rgba(34, 211, 238, .6); }

    .apx-stats { display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); }
    .apx-stat { display: block; border-radius: 18px; padding: 18px 20px; background: #fff; border: 1px solid #ececf3; box-shadow: 0 1px 2px rgba(16, 16, 32, .04), 0 8px 24px rgba(16, 16, 32, .04); transition: border-color .15s, transform .15s, box-shadow .15s; }
    a.apx-stat:hover { border-color: rgba(139, 92, 246, .45); transform: translateY(-2px); box-shadow: 0 12px 28px rgba(99, 102, 241, .12); }
    .apx-stat-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
    .apx-stat-label { font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #6b6b80; }
    .apx-stat-value { margin-top: 14px; font-size: 32px; font-weight: 800; line-height: 1; color: var(--apx-ink); }
    .apx-stat-sub { margin-top: 8px; font-size: 12px; color: #8a8aa0; }
    .apx-chip { width: 36px; height: 36px; border-radius: 10px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; }
    .apx-chip svg { width: 18px; height: 18px; }
    .c-cyan { background: rgba(34, 211, 238, .12); color: #0891b2; }
    .c-blue { background: rgba(59, 130, 246, .12); color: #2563eb; }
    .c-violet { background: rgba(139, 92, 246, .12); color: #7c3aed; }
    .c-amber { background: rgba(245, 158, 11, .13); color: #d97706; }
    .c-rose { background: rgba(244, 63, 94, .11); color: #e11d48; }
    .v-amber { color: #d97706; } .v-rose { color: #e11d48; } .v-violet { color: #7c3aed; }

    .apx-card { border-radius: 18px; background: #fff; border: 1px solid #ececf3; box-shadow: 0 1px 2px rgba(16, 16, 32, .04), 0 8px 24px rgba(16, 16, 32, .04); overflow: hidden; }
    .apx-card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 22px; border-bottom: 1px solid #f0f0f5; }
    .apx-card-title { display: flex; align-items: center; gap: 8px; font-size: 16px; font-weight: 800; color: var(--apx-ink); }
    .apx-card-title svg { width: 20px; height: 20px; color: var(--apx-violet); }
    .apx-more { font-size: 13px; font-weight: 700; color: #7c3aed; }
    .apx-more:hover { color: #0891b2; }
    .apx-row { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 13px 22px; border-bottom: 1px solid #f3f3f7; transition: background .15s; }
    .apx-row:last-child { border-bottom: 0; }
    .apx-row:hover { background: #fafaff; }
    .apx-row-name { font-size: 14px; font-weight: 700; color: var(--apx-ink); }
    .apx-row:hover .apx-row-name { color: #7c3aed; }
    .apx-row-sub { font-size: 12px; color: #8a8aa0; }
    .apx-pill { display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
    .apx-pill-on { background: rgba(16, 185, 129, .1); color: #059669; }
    .apx-pill-off { background: rgba(244, 63, 94, .1); color: #e11d48; }

    /* Janelas (modais) da assinatura em tema claro */
    .apx-modal { width: 100%; border-radius: 18px; background: #fff; padding: 24px; box-shadow: 0 30px 60px rgba(0, 0, 0, .3); color: var(--apx-ink); }
    .apx-modal h3 { font-size: 18px; font-weight: 800; }
    .apx-plan-opt { border-radius: 14px; border: 1px solid #ececf3; padding: 18px; display: flex; flex-direction: column; gap: 14px; }
    .apx-plan-opt.is-current { border-color: rgba(139, 92, 246, .55); background: rgba(139, 92, 246, .04); }
    .apx-btn-soft { display: inline-flex; align-items: center; justify-content: center; gap: 6px; border-radius: 10px; padding: 9px 14px; font-size: 13px; font-weight: 700; border: 1px solid #e4e4ee; color: #33334a; background: #fff; }
    .apx-btn-soft:hover { border-color: rgba(139, 92, 246, .55); color: #7c3aed; }
    .apx-btn-danger { display: inline-flex; align-items: center; justify-content: center; border-radius: 10px; padding: 9px 16px; font-size: 13px; font-weight: 700; background: #e11d48; color: #fff; }
</style>
<style>
    /* Agenda */
    .apx-agenda-grid { display: grid; gap: 24px; align-items: start; }
    @media (min-width: 1100px) { .apx-agenda-grid { grid-template-columns: 360px 1fr; } }
    .apx-home-grid { display: grid; gap: 24px; align-items: start; }
    @media (min-width: 1100px) { .apx-home-grid { grid-template-columns: 1fr 1fr; } }
</style>
<style>
    /* Situação do aluno: ativo (em dia) / bloqueado / inativo */
    .apx-pill-ativo { background: rgba(16, 185, 129, .1); color: #059669; }
    .apx-pill-bloqueado { background: #e11d48; color: #fff; box-shadow: 0 0 12px rgba(225, 29, 72, .35); }
    .apx-pill-inativo { background: #f1f1f5; color: #6b6b80; }
    .apx-tabs { display: inline-flex; flex-wrap: wrap; gap: 6px; padding: 5px; border-radius: 14px; background: #f4f4f8; border: 1px solid #ececf3; }
    .apx-tab { display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 10px; font-size: 13.5px; font-weight: 700; color: #6b6b80; }
    .apx-tab:hover { color: #0b0b12; }
    .apx-tab .apx-count { min-width: 22px; padding: 1px 7px; border-radius: 999px; font-size: 11.5px; text-align: center; background: #e6e6ef; color: #55556a; }
    .apx-tab.is-on { background: #fff; color: #0b0b12; box-shadow: 0 1px 3px rgba(16, 16, 32, .08); }
    .apx-tab.is-on.t-ativo .apx-count { background: rgba(16, 185, 129, .14); color: #059669; }
    .apx-tab.is-on.t-bloqueado .apx-count { background: #e11d48; color: #fff; }
    .apx-tab.is-on.t-inativo .apx-count { background: #0b0b12; color: #fff; }
    .apx-search { position: relative; width: 100%; max-width: 360px; }
    .apx-search input { width: 100%; padding: 10px 12px 10px 38px; border-radius: 12px; border: 1px solid #e4e4ee; background: #fff; font-size: 14px; color: #0b0b12; }
    .apx-search input:focus { outline: none; border-color: #8b5cf6; box-shadow: 0 0 0 3px rgba(139, 92, 246, .15); }
    .apx-search svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 18px; height: 18px; color: #8a8aa0; }
    .apx-students { display: grid; gap: 16px; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); }
    .apx-student { display: flex; flex-direction: column; border-radius: 18px; background: #fff; border: 1px solid #ececf3; box-shadow: 0 1px 2px rgba(16, 16, 32, .04), 0 8px 24px rgba(16, 16, 32, .04); overflow: hidden; transition: border-color .15s, transform .15s, box-shadow .15s; }
    .apx-student:hover { border-color: rgba(139, 92, 246, .45); transform: translateY(-2px); box-shadow: 0 12px 28px rgba(99, 102, 241, .12); }
    .apx-student.is-bloqueado { border-color: rgba(225, 29, 72, .55); box-shadow: 0 0 0 1px rgba(225, 29, 72, .25), 0 10px 26px rgba(225, 29, 72, .12); }
    .apx-student.is-inativo { opacity: .75; }
    .apx-student-body { padding: 18px; flex: 1; }
    .apx-student-foot { display: flex; align-items: center; justify-content: space-between; padding: 10px 14px 10px 18px; border-top: 1px solid #f0f0f5; background: #fbfbfd; }
    .apx-student-info { display: flex; align-items: center; gap: 8px; margin-top: 14px; padding: 8px 10px; border-radius: 10px; background: #f7f7fb; font-size: 12.5px; color: #55556a; }
    .apx-student-info svg { width: 15px; height: 15px; flex-shrink: 0; color: #8b5cf6; }
    .apx-student.is-bloqueado .apx-student-info.pay { background: rgba(225, 29, 72, .08); color: #be123c; }
    .apx-student.is-bloqueado .apx-student-info.pay svg { color: #e11d48; }
</style>
<style>
    /* Marcador de uso da IA (usadas/limite) */
    .apx-ai-meters { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 14px; }
    .apx-ai-meter { width: 190px; padding: 10px 12px; border-radius: 12px; background: rgba(255, 255, 255, .05); border: 1px solid rgba(255, 255, 255, .1); }
    .apx-ai-label { display: inline-flex; align-items: center; gap: 5px; font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #a5a5bd; }
    .apx-ai-label svg { color: #22d3ee; }
    .apx-ai-count { font-size: 13px; color: #8f8fa6; white-space: nowrap; }
    .apx-ai-count strong { font-size: 18px; font-weight: 800; color: #fff; }
    .apx-ai-track { margin-top: 8px; height: 6px; border-radius: 999px; background: rgba(255, 255, 255, .1); overflow: hidden; }
    .apx-ai-fill { height: 100%; border-radius: 999px; background: var(--apx-grad); box-shadow: 0 0 10px rgba(139, 92, 246, .7); }
    .apx-ai-meter.is-high .apx-ai-fill { background: linear-gradient(90deg, #f59e0b, #f97316); box-shadow: 0 0 10px rgba(245, 158, 11, .6); }
    .apx-ai-meter.is-full { border-color: rgba(244, 63, 94, .5); }
    .apx-ai-meter.is-full .apx-ai-fill { background: #f43f5e; box-shadow: 0 0 10px rgba(244, 63, 94, .7); }
    .apx-ai-meter.is-full .apx-ai-count strong { color: #fb7185; }
</style>
<style>
    /* Fonte do painel: Roboto (mesma família dos sistemas de academia), mais sóbria */
    :root { --font-sans: 'Roboto', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Arial, sans-serif; }
    html body, body button, body input, body select, body textarea { font-family: var(--font-sans); }
    body.apx-personal h1, body.apx-personal h2, body.apx-personal h3 { letter-spacing: 0 !important; }
    .apx-stat-value { font-weight: 700; }
    .apx-row-name, .apx-card-title, .apx-btn { font-weight: 500; }
    .apx-row-name, .apx-card-title { font-weight: 700; }
    .apx-link { font-size: 14px; font-weight: 400; }
    .apx-link.is-active { font-weight: 500; }

    /* Ícones coloridos no menu (um desenho por função) */
    .apx-ico { width: 25px; height: 25px; flex-shrink: 0; border-radius: 8px; display: flex; align-items: center; justify-content: center; background: color-mix(in srgb, var(--ic) 16%, transparent); }
    .apx-link .apx-ico svg { width: 16px; height: 16px; color: var(--ic) !important; filter: none !important; }
    .apx-link:hover .apx-ico { background: color-mix(in srgb, var(--ic) 26%, transparent); }
    .apx-link.is-active .apx-ico { background: var(--ic); box-shadow: 0 0 12px color-mix(in srgb, var(--ic) 60%, transparent); }
    .apx-link.is-active .apx-ico svg { color: #fff !important; }
</style>
<style>
    /* Formulários no tema claro (cadastro de aluno e próximos) */
    .apx-light .apx-form-card { background: #fff; border: 1px solid #ececf3; border-radius: 18px; box-shadow: 0 10px 30px rgba(17, 17, 34, .06); overflow: hidden; }
    .apx-light .apx-form-head { padding: 22px 26px; border-bottom: 1px solid #f0f0f5; }
    .apx-light .apx-form-title { margin-top: 6px; font-size: 24px; font-weight: 800; color: #0b0b12; }
    .apx-light .apx-form-sub { margin-top: 4px; font-size: 14px; color: #6b6b80; }
    .apx-light .apx-form-foot { display: flex; justify-content: flex-end; gap: 12px; padding-top: 22px; border-top: 1px solid #f0f0f5; }
    .apx-light .apx-label { display: block; font-size: 13px; font-weight: 500; color: #33334a; margin-bottom: 7px; }
    .apx-light .apx-label .req { color: #e11d48; }
    .apx-light .apx-input { display: block; width: 100%; background: #fff; border: 1px solid #dedee8; border-radius: 10px; padding: 11px 14px; font-size: 14px; color: #0b0b12; transition: border-color .15s, box-shadow .15s; }
    .apx-light .apx-input::placeholder { color: #a0a0b4; }
    .apx-light .apx-input:hover { border-color: #c8c8d8; }
    .apx-light .apx-input:focus { outline: none; border-color: #8b5cf6; box-shadow: 0 0 0 3px rgba(139, 92, 246, .18); }
    .apx-light .apx-hint { font-size: 12px; color: #8a8aa0; margin-top: 5px; }
    .apx-light .apx-err { display: block; font-size: 12px; color: #e11d48; margin-top: 5px; }
    .apx-light .apx-err.hidden { display: none; }
    .apx-light .apx-seg { display: inline-flex; gap: 4px; padding: 4px; border-radius: 12px; background: #f3f3f8; border: 1px solid #ececf3; }
    .apx-light .apx-seg-btn { padding: 8px 18px; border-radius: 9px; font-size: 14px; font-weight: 500; color: #6b6b80; transition: background .15s, color .15s; }
    .apx-light .apx-seg-btn:hover { color: #0b0b12; }
    .apx-light .apx-seg-btn.is-on { background: #fff; color: #0b0b12; font-weight: 700; box-shadow: 0 2px 8px rgba(17, 17, 34, .08); }
    .apx-light .apx-btn-line { color: #33334a; background: #fff; border: 1px solid #dedee8; }
    .apx-light .apx-btn-line:hover { border-color: #8b5cf6; color: #0b0b12; }
</style>
