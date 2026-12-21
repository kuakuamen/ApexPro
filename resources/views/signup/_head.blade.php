<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<script src="https://cdn.tailwindcss.com"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    body { font-family: 'Montserrat', system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
    .apx-bar { height: 5px; background: linear-gradient(90deg, #22d3ee, #6366f1 50%, #a855f7); }
    .apx-brand { display: inline-flex; align-items: center; gap: 9px; font-weight: 800; font-size: 18px; letter-spacing: -.02em; color: #0b0b12; }
    .apx-brand i { width: 30px; height: 30px; border-radius: 9px; background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7); display: grid; place-items: center; }
    .apx-brand i img { width: 64%; height: 64%; }
    .apx-brand b { background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .apx-btn { background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7); color: #fff; border-radius: 999px; box-shadow: 0 12px 30px -10px rgba(99,102,241,.65); }
    .apx-card { background: #fff; border: 1px solid #e7e6f0; border-radius: 24px; box-shadow: 0 12px 32px -14px rgba(16,12,40,.18); }
    .apx-label { display: block; font-size: 13px; font-weight: 600; color: #3b3b4f; margin-bottom: 6px; }
    .apx-input { width: 100%; border: 1px solid #dcdbe7; border-radius: 12px; padding: 11px 13px; font-size: 15px; background: #fff; }
    .apx-err { display: block; color: #e11d48; font-size: 12px; margin-top: 5px; }
    .apx-step { display: inline-grid; place-items: center; width: 26px; height: 26px; border-radius: 999px; background: #0b0b12; color: #fff; font-size: 13px; font-weight: 800; }
    .apx-opt { display: flex; gap: 12px; align-items: flex-start; border: 1.5px solid #e7e6f0; border-radius: 16px; padding: 14px 15px; cursor: pointer; transition: border-color .15s, background .15s; }
    .apx-opt:hover { border-color: #c4b5fd; }
    .apx-opt input { margin-top: 3px; accent-color: #7c3aed; width: 18px; height: 18px; flex: none; }
    .apx-opt:has(input:checked) { border-color: #7c3aed; background: #faf7ff; }
    .apx-opt.is-off { opacity: .45; cursor: not-allowed; }
    input:focus, select:focus, textarea:focus { outline: none; border-color: #8b5cf6 !important; box-shadow: 0 0 0 4px rgba(139,92,246,.12); }
</style>
