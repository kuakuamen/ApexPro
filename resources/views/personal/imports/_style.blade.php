<style>
    .imp { --imp-line:#ececf3; --imp-mute:#6b6b80; --imp-soft:#f4f5fa; --imp-ink:#14141c; --imp-teal:#14b8a6; --imp-grad:linear-gradient(135deg,#22d3ee,#a855f7); padding:14px 0 8px; max-width:72rem; margin:0 auto; }
    .imp [hidden] { display:none !important; }
    .imp-back { display:inline-flex; align-items:center; gap:6px; color:var(--imp-mute); font-size:13.5px; font-weight:600; margin-bottom:10px; }
    .imp-back:hover { color:var(--imp-ink); }
    .imp-eyebrow { font-size:11px; letter-spacing:.14em; color:var(--imp-teal); font-weight:700; text-transform:uppercase; }
    .imp-title { font-size:28px; font-weight:800; color:var(--imp-ink); margin:4px 0; }
    .imp-sub { color:var(--imp-mute); font-size:14.5px; max-width:46rem; }
    .imp-warn { display:flex; gap:12px; align-items:flex-start; padding:14px 16px; border-radius:14px; background:#fffbeb; border:1px solid #fcd34d; color:#78350f; font-size:14px; line-height:1.5; margin:18px 0; }
    .imp-warn svg { flex-shrink:0; margin-top:1px; }
    .imp-err { border-radius:14px; padding:13px 16px; margin:16px 0; font-size:14px; border:1px solid #fecdd3; background:#fff1f2; color:#9f1239; }
    .imp-card { background:#fff; border:1px solid var(--imp-line); border-radius:18px; padding:22px; box-shadow:0 1px 2px rgba(20,20,40,.04); }
    .imp-grid3 { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:16px; }
    .imp-opt { display:flex; flex-direction:column; gap:10px; transition:transform .15s, box-shadow .15s, border-color .15s; }
    .imp-opt:hover { transform:translateY(-2px); box-shadow:0 12px 28px rgba(20,20,40,.08); border-color:#d7d9e6; }
    .imp-ico { width:48px; height:48px; border-radius:14px; display:flex; align-items:center; justify-content:center; color:#fff; }
    .imp-opt h2 { font-size:18px; font-weight:800; color:var(--imp-ink); }
    .imp-opt p { color:var(--imp-mute); font-size:14px; line-height:1.5; flex:1; }
    .imp-tags { display:flex; flex-wrap:wrap; gap:6px; }
    .imp-tag { font-size:12px; font-weight:700; padding:4px 9px; border-radius:99px; background:var(--imp-soft); color:#3a3a4d; }
    .imp-go { display:inline-flex; align-items:center; gap:6px; font-weight:700; font-size:14px; color:var(--imp-teal); margin-top:4px; }
    .imp-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; border:0; border-radius:12px; padding:13px 22px; font-weight:800; font-size:15px; color:#fff; background:var(--imp-grad); cursor:pointer; box-shadow:0 8px 20px rgba(139,92,246,.25); }
    .imp-btn:disabled { opacity:.55; cursor:not-allowed; box-shadow:none; }
    .imp-btn2 { display:inline-flex; align-items:center; gap:8px; border:1.5px solid #e2e4ee; border-radius:12px; padding:11px 18px; font-weight:700; font-size:14px; color:#2a2a3a; background:#fff; }
    .imp-btn2:hover { border-color:#c9cbe0; }
    .imp-lbl { font-size:13px; font-weight:700; margin:0 0 8px; color:#2a2a3a; display:block; }
    .imp-lbl small { font-weight:400; color:#8b8ba0; }
    .imp-select, .imp-in { width:100%; border:1.5px solid #e2e4ee; border-radius:12px; padding:12px 14px; font:inherit; font-size:14.5px; color:var(--imp-ink); background:#fff; }
    .imp-select:focus, .imp-in:focus { outline:none; border-color:#8b5cf6; box-shadow:0 0 0 3px rgba(139,92,246,.15); }
    .imp-drop { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:8px; text-align:center; border:2px dashed #d5d8e6; border-radius:16px; padding:34px 18px; background:var(--imp-soft); cursor:pointer; transition:border-color .15s, background .15s; }
    .imp-drop:hover, .imp-drop.is-over { border-color:var(--imp-teal); background:#f0fdfa; }
    .imp-drop b { font-size:16px; color:var(--imp-ink); }
    .imp-drop span { font-size:13px; color:var(--imp-mute); }
    .imp-files { display:flex; flex-wrap:wrap; gap:8px; margin-top:12px; }
    .imp-file { display:inline-flex; align-items:center; gap:6px; font-size:13px; font-weight:600; padding:7px 11px; border-radius:10px; background:#ecfeff; color:#155e75; border:1px solid #a5f3fc; }
    .imp-two { display:grid; grid-template-columns:minmax(0,1fr) 300px; gap:20px; align-items:start; }
    .imp-tips h3 { font-size:15px; font-weight:800; color:var(--imp-ink); margin-bottom:10px; }
    .imp-tips li { font-size:13.5px; color:#3a3a4d; line-height:1.5; margin-bottom:9px; padding-left:22px; position:relative; }
    .imp-tips li::before { content:"✓"; position:absolute; left:0; color:var(--imp-teal); font-weight:800; }
    .imp-quota { font-size:12.5px; color:var(--imp-mute); margin-top:10px; }
    .imp-load { position:fixed; inset:0; z-index:80; background:rgba(255,255,255,.9); backdrop-filter:blur(3px); display:flex; align-items:center; justify-content:center; flex-direction:column; gap:14px; text-align:center; padding:20px; }
    .imp-spin { width:52px; height:52px; border-radius:50%; border:5px solid #e5e7f0; border-top-color:#8b5cf6; animation:imp-spin 1s linear infinite; }
    @keyframes imp-spin { to { transform:rotate(360deg); } }
    .imp-load b { font-size:18px; color:var(--imp-ink); }
    .imp-load span { color:var(--imp-mute); font-size:14px; }
    @media (max-width:900px) { .imp-grid3, .imp-two { grid-template-columns:1fr; } .imp-title { font-size:24px; } }
</style>
