<style>
    .afa-tabs { display: flex; gap: 8px; margin-bottom: 1.4rem; flex-wrap: wrap; }
    .afa-tab { padding: .55rem 1.1rem; border-radius: 10px; border: 1px solid rgba(16,185,129,.3); color: #b0b8c1; text-decoration: none; font-weight: 600; font-size: .92rem; }
    .afa-tab.on, .afa-tab:hover { background: rgba(16,185,129,.18); color: #10b981; }
    .afa-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-bottom: 1.4rem; }
    .afa-stat { background: linear-gradient(135deg, rgba(16,185,129,.07), rgba(6,182,212,.03)); border: 1px solid rgba(16,185,129,.2); border-radius: 16px; padding: 1rem 1.2rem; }
    .afa-stat small { color: #9ca3af; font-weight: 600; font-size: .82rem; }
    .afa-stat b { display: block; font-size: 1.6rem; color: #e8eaed; margin-top: 2px; }
    .afa-note { background: rgba(245,158,11,.1); border: 1px solid rgba(245,158,11,.35); color: #fcd34d; border-radius: 12px; padding: .75rem 1rem; font-size: .9rem; margin-bottom: 1.2rem; }
    .afa-card { background: linear-gradient(135deg, rgba(16,185,129,.05), rgba(6,182,212,.02)); border: 1px solid rgba(16,185,129,.18); border-radius: 16px; padding: 1.1rem 1.3rem; margin-bottom: 12px; }
    .afa-head { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .afa-head .who { flex: 1; min-width: 200px; }
    .afa-head .who b { color: #e8eaed; font-size: 1.05rem; }
    .afa-head .who small { display: block; color: #9ca3af; }
    .afa-code { font-weight: 800; letter-spacing: .05em; color: #10b981; background: rgba(16,185,129,.12); border-radius: 8px; padding: 3px 10px; }
    .afa-nums { display: flex; gap: 18px; color: #b0b8c1; font-size: .9rem; flex-wrap: wrap; }
    .afa-nums b { color: #e8eaed; }
    .afa-form { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; margin-top: 12px; align-items: end; }
    .afa-form label { font-size: .75rem; color: #9ca3af; font-weight: 600; display: block; margin-bottom: 4px; }
    .afa-form select, .afa-form input[type=number], .afa-form input[type=text] { width: 100%; background: #0d1b2a; color: #e8eaed; border: 1px solid rgba(148,163,184,.3); border-radius: 10px; padding: .5rem .6rem; font-size: .9rem; }
    .afa-btn { background: linear-gradient(135deg, #10b981, #06b6d4); color: #04111c; border: 0; border-radius: 10px; padding: .55rem 1rem; font-weight: 700; cursor: pointer; }
    .afa-pill { display: inline-block; border-radius: 99px; padding: 2px 10px; font-size: .75rem; font-weight: 700; }
    .afa-pill.a_liberar { background: rgba(245,158,11,.15); color: #fcd34d; }
    .afa-pill.disponivel { background: rgba(99,102,241,.18); color: #a5b4fc; }
    .afa-pill.pago { background: rgba(16,185,129,.18); color: #6ee7b7; }
    .afa-pill.cancelado, .afa-pill.pausado { background: rgba(239,68,68,.15); color: #fca5a5; }
    .afa-pill.parceiro { background: rgba(168,85,247,.18); color: #d8b4fe; }
    .afa-pill.afiliado { background: rgba(6,182,212,.15); color: #67e8f9; }
    .afa-table { width: 100%; border-collapse: collapse; font-size: .9rem; }
    .afa-table th { text-align: left; color: #9ca3af; font-weight: 600; font-size: .78rem; text-transform: uppercase; letter-spacing: .05em; padding: .6rem .5rem; border-bottom: 1px solid rgba(16,185,129,.2); }
    .afa-table td { padding: .65rem .5rem; border-bottom: 1px solid rgba(148,163,184,.12); color: #e8eaed; vertical-align: middle; }
    .afa-table small { color: #9ca3af; }
    .afa-filter { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 1rem; align-items: end; }
    .afa-filter select { background: #0d1b2a; color: #e8eaed; border: 1px solid rgba(148,163,184,.3); border-radius: 10px; padding: .5rem .6rem; }
    @media (max-width: 991px) { .afa-form { grid-template-columns: repeat(2, minmax(0, 1fr)); } .afa-stats { grid-template-columns: 1fr; } .afa-table-wrap { overflow-x: auto; } }
</style>
