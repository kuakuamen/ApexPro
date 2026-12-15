<style>
    .wl { --line: #ececf3; --mute: #6b6b80; padding: 14px 0 30px; color: #14141c; }
    .wl h1 { font-size: 28px; font-weight: 800; margin: 4px 0; }
    .wl h2 { font-size: 16.5px; font-weight: 700; margin-bottom: 4px; }
    .wl-mute { color: var(--mute); font-size: 13.5px; line-height: 1.5; }
    .wl-test { background: #fffbeb; border: 1px solid #fde68a; color: #854d0e; border-radius: 12px; padding: 10px 14px; font-size: 13.5px; margin-bottom: 16px; }
    .wl-card { background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 18px 20px; box-shadow: 0 1px 2px rgba(20, 20, 40, .03); min-width: 0; }
    .wl-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin: 16px 0 14px; align-items: start; }
    .wl-l { font-size: 13px; font-weight: 600; color: var(--mute); }
    .wl-v { font-size: 31px; font-weight: 800; letter-spacing: -.02em; margin: 6px 0; }
    .wl-hero { background: linear-gradient(135deg, #0f172a, #312e81 60%, #6d28d9); border: 0; color: #fff; }
    .wl-hero .wl-l, .wl-hero .wl-mute { color: #c7d2fe; }
    .wl-row { display: flex; align-items: center; gap: 12px; padding: 11px 0; border-top: 1px solid #f3f3f8; }
    .wl-row > div:first-child { flex: 1; min-width: 0; }
    .wl-row b { display: block; font-size: 14px; font-weight: 600; }
    .wl-row small { display: block; font-size: 12.5px; color: var(--mute); }
    .wl-row .r { text-align: right; white-space: nowrap; }
    .wl-form { display: flex; gap: 10px; margin-top: 14px; flex-wrap: wrap; }
    .wl-form input { flex: 1; min-width: 150px; border: 1px solid #d4d4de; border-radius: 12px; padding: 11px 14px; font-size: 16px; color: #14141c; background: #fff; }
    .wl-form button, .wl-btn { text-decoration: none; border: 0; border-radius: 12px; padding: 11px 20px; font-size: 14.5px; font-weight: 700; color: #fff; background: #7c3aed; cursor: pointer; }
    .wl-form button:hover { background: #6d28d9; }
    .wl-err { color: #be123c; font-size: 13.5px; font-weight: 600; margin-top: 8px; }
    .wl-sum { background: #f5f3ff; border: 1px solid #ddd6fe; border-radius: 14px; padding: 14px 16px; margin: 16px 0 6px; }
    .wl-sum div { display: flex; justify-content: space-between; gap: 12px; font-size: 14px; padding: 4px 0; }
    .wl-sum .t { font-size: 18px; font-weight: 800; color: #5b21b6; border-top: 1px solid #ddd6fe; margin-top: 6px; padding-top: 10px; }
    @media (max-width: 800px) { .wl-grid { grid-template-columns: 1fr; } .wl h1 { font-size: 23px; } }
    .wl-strip { display: flex; align-items: center; gap: 14px; background: linear-gradient(135deg, #166534, #16a34a); color: #fff; border-radius: 18px; padding: 15px 20px; margin-top: 16px; }
    .wl-strip > div { flex: 1; min-width: 0; font-size: 13.5px; line-height: 1.45; }
    .wl-strip b { display: block; font-size: 16px; }
    .wl-strip a { background: #fff; color: #166534; font-weight: 700; font-size: 14px; border-radius: 12px; padding: 10px 18px; white-space: nowrap; text-decoration: none; }
    .wl-link { font-size: 13.5px; font-weight: 700; color: #6d28d9; text-decoration: none; white-space: nowrap; }
    .wl-pill { display: inline-block; border-radius: 99px; padding: 3px 10px; font-size: 12px; font-weight: 700; background: #f1f1f6; color: #4b4b5e; }
    .wl-pill.ok { background: #dcfce7; color: #166534; }
    .wl-pill.bad { background: #ffe4e6; color: #be123c; }
    .wl-pill.wait { background: #fef3c7; color: #854d0e; }
    .wl-zap { display: inline-block; background: #dcfce7; color: #166534; border-radius: 10px; padding: 8px 14px; font-size: 13.5px; font-weight: 700; text-decoration: none; }
    @media (max-width: 800px) { .wl-strip { flex-wrap: wrap; } .wl-strip > div { flex-basis: 100%; } .wl-strip a { width: 100%; text-align: center; } }
</style>
