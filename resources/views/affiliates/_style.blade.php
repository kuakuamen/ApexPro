<style>
    .af { --line: #ececf3; --mute: #6b6b80; padding: 14px 0 30px; color: #14141c; max-width: 1040px; }
    .af h1 { font-size: 28px; font-weight: 800; margin: 4px 0; }
    .af h2 { font-size: 16.5px; font-weight: 700; margin-bottom: 4px; }
    .af-mute { color: var(--mute); font-size: 13.5px; line-height: 1.55; }
    .af-card { background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 18px 20px; box-shadow: 0 1px 2px rgba(20, 20, 40, .03); min-width: 0; }
    .af-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin: 16px 0 14px; }
    .af-two { display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr); gap: 14px; align-items: start; }
    .af-l { font-size: 13px; font-weight: 600; color: var(--mute); }
    .af-v { font-size: 26px; font-weight: 800; letter-spacing: -.02em; margin: 6px 0 2px; }
    .af-hero { background: linear-gradient(135deg, #0f172a, #312e81 60%, #6d28d9); border: 0; color: #fff; border-radius: 20px; padding: 22px 22px; }
    .af-hero .af-mute { color: #c7d2fe; }
    .af-share { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 16px; }
    .af-box { background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.18); border-radius: 14px; padding: 12px 14px; min-width: 0; }
    .af-box small { display: block; font-size: 12px; color: #c7d2fe; font-weight: 600; }
    .af-box .code { display: flex; align-items: center; gap: 10px; margin-top: 4px; }
    .af-box .code span { flex: 1; min-width: 0; font-weight: 800; font-size: 20px; letter-spacing: .04em; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .af-box .code span.url { font-size: 13.5px; font-weight: 600; letter-spacing: 0; }
    .af-edit { margin-top: 8px; }
    .af-edit summary { cursor: pointer; font-size: 12.5px; color: #c7d2fe; font-weight: 600; list-style: none; display: inline-block; text-decoration: underline; text-underline-offset: 3px; }
    .af-edit summary::-webkit-details-marker { display: none; }
    .af-edit .row { display: flex; gap: 8px; margin-top: 8px; }
    .af-edit input { flex: 1; min-width: 0; border: 1px solid rgba(255,255,255,.35); background: rgba(255,255,255,.95); color: #1e1b4b; border-radius: 10px; padding: 8px 10px; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; font-size: 15px; }
    .af-edit .err { margin-top: 6px; font-size: 12.5px; color: #fecaca; font-weight: 700; }
    .af-edit .hint { margin-top: 6px; font-size: 12px; color: #c7d2fe; line-height: 1.4; }
    .af-copy {border: 0; border-radius: 10px; padding: 8px 14px; font-size: 13px; font-weight: 700; background: #fff; color: #4c1d95; cursor: pointer; white-space: nowrap; }
    .af-row { display: flex; align-items: center; gap: 12px; padding: 11px 0; border-top: 1px solid #f3f3f8; }
    .af-row > div:first-child { flex: 1; min-width: 0; }
    .af-row b { display: block; font-size: 14px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .af-row small { display: block; font-size: 12.5px; color: var(--mute); }
    .af-row .r { text-align: right; white-space: nowrap; }
    .af-pill { display: inline-block; border-radius: 99px; padding: 3px 10px; font-size: 12px; font-weight: 700; background: #f1f1f6; color: #4b4b5e; }
    .af-pill.ok { background: #dcfce7; color: #166534; }
    .af-pill.bad { background: #ffe4e6; color: #be123c; }
    .af-pill.wait { background: #fef3c7; color: #854d0e; }
    .af-pill.blue { background: #e0e7ff; color: #3730a3; }
    .af-rank { display: flex; align-items: center; gap: 12px; padding: 10px 0; border-top: 1px solid #f3f3f8; }
    .af-rank .pos { width: 30px; text-align: center; font-weight: 800; color: #8a8aa0; }
    .af-rank .nm { flex: 1; min-width: 0; font-weight: 600; font-size: 14px; }
    .af-rank.me { background: #f5f3ff; border-radius: 12px; padding-left: 8px; padding-right: 8px; }
    .af-btn { text-decoration: none; border: 0; border-radius: 12px; padding: 12px 22px; font-size: 15px; font-weight: 700; color: #fff; background: #7c3aed; cursor: pointer; }
    .af-btn:hover { background: #6d28d9; }
    .af-input { width: 100%; border: 1px solid #d4d4de; border-radius: 12px; padding: 12px 14px; font-size: 18px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #14141c; background: #fff; }
    .af-err { color: #be123c; font-size: 13.5px; font-weight: 600; margin-top: 8px; }
    .af-steps { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin: 16px 0; }
    .af-step { background: #faf8ff; border: 1px solid #ede9fe; border-radius: 16px; padding: 14px 16px; }
    .af-step b { display: block; font-size: 22px; color: #6d28d9; }
    .af-terms { background: #f8f8fb; border: 1px solid var(--line); border-radius: 14px; padding: 14px 16px; font-size: 13.5px; color: #3f3f50; line-height: 1.6; }
    .af-terms li { margin-left: 18px; list-style: disc; }
    .af-terms-doc { font-size: 14.5px; color: #2f2f3d; line-height: 1.65; }
    .af-terms-doc h3 { font-size: 16px; font-weight: 800; color: #14141c; margin: 22px 0 6px; }
    .af-terms-doc h3:first-child { margin-top: 0; }
    .af-terms-doc ul { margin: 0; padding-left: 20px; }
    .af-terms-doc li { list-style: disc; margin: 4px 0; }
    .af-link { font-weight: 700; color: #6d28d9; text-decoration: underline; text-underline-offset: 3px; }
    .af-sum { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-top: 12px; }
    .af-sum div { background: #faf8ff; border: 1px solid #ede9fe; border-radius: 14px; padding: 12px 14px; font-size: 13px; color: var(--mute); }
    .af-sum b { display: block; font-size: 18px; color: #4c1d95; }
    .af-consent { font-size: 13px; color: var(--mute); margin-top: 10px; }
    @media (max-width: 900px) { .af-sum { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 900px) { .af-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .af-two { grid-template-columns: 1fr; } }
    @media (max-width: 640px) { .af h1 { font-size: 23px; } .af-share, .af-steps { grid-template-columns: 1fr; } .af-v { font-size: 21px; } .af-card { padding: 16px; } }
</style>
