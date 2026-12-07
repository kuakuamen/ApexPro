{{-- App do aluno: fundo branco, fonte Outfit e cores vibrantes. CSS puro (não precisa recompilar o Tailwind). --}}
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    body.apx-student {
        --st-v: #7c3aed; --st-v2: #a78bfa; --st-vbg: #f3efff;
        --st-g: #10b981; --st-g-dk: #047857; --st-gbg: #ecfdf5; --st-gbd: #a7f3d0;
        --st-c: #06b6d4; --st-c-dk: #0e7490; --st-cbg: #ecfeff; --st-cbd: #67e8f9;
        --st-o: #f97316; --st-o-dk: #c2410c; --st-obg: #fff7ed; --st-obd: #fdba74;
        --st-p: #ec4899; --st-r: #e11d48;
        --st-tx: #0b0b12; --st-mut: #6b6b80; --st-line: #ececf2; --st-soft: #f5f5f9;
        background: #ffffff !important; color: var(--st-tx);
    }
    body.apx-student, body.apx-student button, body.apx-student input, body.apx-student select, body.apx-student textarea { font-family: 'Outfit', ui-sans-serif, system-ui, sans-serif !important; }
    body.apx-student .apx-main { margin-left: 0 !important; width: 100% !important; }
    body.apx-student main { padding-left: 16px !important; padding-right: 16px !important; }

    .st { max-width: 560px; margin: 0 auto; padding: 18px 0 8px; display: flex; flex-direction: column; gap: 12px; }
    .st-i { width: 20px; height: 20px; flex-shrink: 0; }
    .st-h1 { font-size: 24px; font-weight: 700; line-height: 1.15; margin: 0; letter-spacing: -.01em; }
    .st-sub { font-size: 14px; color: var(--st-mut); margin-top: 2px; }
    .st-mut { color: var(--st-mut); }
    .st-eyebrow { font-size: 12px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--st-v); }
    .st-card { background: #fff; border: 1px solid var(--st-line); border-radius: 18px; padding: 14px 16px; }
    .st-row { display: flex; align-items: center; gap: 12px; text-decoration: none; color: inherit; }
    a.st-row:active, a.st-card:active { transform: scale(.99); }
    .st-row-title { font-size: 15px; font-weight: 700; line-height: 1.25; }
    .st-row-sub { font-size: 13px; color: var(--st-mut); margin-top: 1px; }
    .st-ic { width: 40px; height: 40px; border-radius: 13px; display: flex; align-items: center; justify-content: center; color: #fff; flex-shrink: 0; }
    .st-ic .st-i { width: 21px; height: 21px; }
    .st-ic.v { background: var(--st-v); } .st-ic.v2 { background: var(--st-v2); } .st-ic.g { background: var(--st-g); } .st-ic.c { background: var(--st-c); }
    .st-ic.o { background: var(--st-o); } .st-ic.p { background: var(--st-p); } .st-ic.wa { background: #22c55e; } .st-ic.n { background: #d4d4de; }
    .st-chev { color: #b4b4c4; width: 18px; height: 18px; margin-left: auto; }

    .st-btn { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; border: 0; border-radius: 14px; padding: 14px 16px; font-size: 16px; font-weight: 700; text-decoration: none; cursor: pointer; transition: transform .12s, filter .12s; }
    .st-btn:active { transform: scale(.98); }
    .st-btn .st-i { width: 19px; height: 19px; }
    .st-btn-v { background: var(--st-v); color: #fff; }
    .st-btn-g { background: var(--st-g); color: #fff; }
    .st-btn-w { background: #fff; color: var(--st-v); }
    .st-btn-line { background: #fff; color: var(--st-tx); border: 1.5px solid var(--st-line); }
    .st-btn-sm { width: auto; padding: 9px 14px; font-size: 14px; border-radius: 11px; }

    .st-hero { background: var(--st-v); color: #fff; border-radius: 22px; padding: 18px; }
    .st-hero .st-eyebrow { color: #ddd6fe; }
    .st-hero-title { font-size: 20px; font-weight: 700; margin: 5px 0 3px; line-height: 1.2; }
    .st-hero-sub { color: #ede9fe; font-size: 14px; margin-bottom: 14px; }

    .st-pill { display: inline-flex; align-items: center; gap: 5px; border-radius: 999px; padding: 3px 10px; font-size: 12px; font-weight: 700; white-space: nowrap; }
    .st-pill.g { background: var(--st-gbg); color: var(--st-g-dk); } .st-pill.v { background: var(--st-vbg); color: var(--st-v); }
    .st-pill.o { background: var(--st-obg); color: var(--st-o-dk); } .st-pill.c { background: var(--st-cbg); color: var(--st-c-dk); }
    .st-pill.r { background: #fff1f2; color: var(--st-r); } .st-pill.n { background: var(--st-soft); color: var(--st-mut); }

    .st-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
    .st-stat { background: #fff; border: 1px solid var(--st-line); border-radius: 16px; padding: 12px 6px; text-align: center; }
    .st-stat b { display: block; font-size: 20px; font-weight: 700; line-height: 1.1; }
    .st-stat span { display: block; font-size: 12px; color: var(--st-mut); margin-top: 3px; }
    .st-stat.good { background: var(--st-gbg); border-color: var(--st-gbd); } .st-stat.good b { color: #059669; } .st-stat.good span { color: var(--st-g-dk); }

    .st-note { display: flex; gap: 8px; align-items: flex-start; background: var(--st-obg); border: 1px solid var(--st-obd); color: var(--st-o-dk); border-radius: 14px; padding: 11px 13px; font-size: 14px; font-weight: 500; line-height: 1.4; }
    .st-note .st-i { width: 18px; height: 18px; margin-top: 1px; }
    .st-bar { height: 7px; background: #f0f0f5; border-radius: 99px; overflow: hidden; }
    .st-bar > div { height: 100%; background: var(--st-v); border-radius: 99px; transition: width .4s; }
    .st-back { width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--st-line); color: var(--st-tx); background: #fff; flex-shrink: 0; }
    .st-section { font-size: 12px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--st-v); margin: 6px 2px -2px; }
    .st-empty { text-align: center; padding: 26px 18px; }
    .st-empty .st-ic { margin: 0 auto 10px; }

    /* Menu de baixo */
    .st-nav { position: fixed; left: 0; right: 0; bottom: 0; z-index: 50; background: #fff; border-top: 1px solid var(--st-line); padding-bottom: env(safe-area-inset-bottom); }
    .st-nav-in { max-width: 560px; margin: 0 auto; display: flex; height: 64px; }
    .st-nav a { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 3px; color: #9a9aae; font-size: 11.5px; font-weight: 500; text-decoration: none; }
    .st-nav a .st-i { width: 23px; height: 23px; }
    .st-nav a.on { color: var(--st-v); font-weight: 700; }

    /* Aviso "Instale o ApexPro" no visual claro, acima do menu */
    body.apx-student .apexpro-install-banner { background: #fff !important; color: var(--st-tx) !important; border: 1px solid var(--st-line) !important; box-shadow: 0 12px 32px rgba(17, 17, 34, .16) !important; bottom: calc(76px + env(safe-area-inset-bottom)) !important; }
    body.apx-student .apexpro-install-copy span { color: var(--st-mut) !important; }
    body.apx-student .apexpro-install-action, body.apx-student .apexpro-install-done { background: var(--st-v) !important; color: #fff !important; }
    body.apx-student .apexpro-install-dismiss, body.apx-student .apexpro-install-close { color: var(--st-mut) !important; }
    body.apx-student .apexpro-install-dialog-card { background: #fff !important; color: var(--st-tx) !important; border-color: var(--st-line) !important; }
    body.apx-student .apexpro-install-dialog-card p { color: #3a3a4a !important; }
</style>
<style>
    body.apx-student .apx-sidebar, body.apx-student .apx-backdrop, body.apx-student .apx-topbar { display: none !important; }
    body.apx-student main { padding-bottom: calc(96px + env(safe-area-inset-bottom)) !important; }
</style>
