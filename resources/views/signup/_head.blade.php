@php $brand = \App\Support\SignupBrand::for($personal ?? null); @endphp
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<meta name="theme-color" content="{{ $brand['color'] }}">
<script src="https://cdn.tailwindcss.com"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    :root { --brand: {{ $brand['color'] }}; --brand-ink: {{ $brand['ink'] }}; --brand-soft: {{ $brand['soft'] }}; --brand-deep: {{ $brand['deep'] }}; }
    body { font-family: 'Montserrat', system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
    .apx-hero { background: var(--brand); color: var(--brand-ink); }
    /* Fundo da página inteira na cor do personal; os quadros de preencher continuam brancos */
    .apx-page { background: var(--brand); }
    .apx-foot { color: var(--brand-ink); opacity: .7; }
    .apx-logo-box { background: #fff; border-radius: 22px; box-shadow: 0 18px 40px -18px rgba(16,12,40,.45); }
    .apx-btn { background: var(--brand); color: var(--brand-ink); border-radius: 999px; box-shadow: 0 14px 30px -12px color-mix(in srgb, var(--brand) 70%, transparent); transition: filter .15s; }
    .apx-btn:hover { filter: brightness(1.06); }
    .apx-btn:disabled { opacity: .7; }
    .apx-card { background: #fff; border: 1px solid #e7e6f0; border-radius: 24px; box-shadow: 0 12px 32px -14px rgba(16,12,40,.18); }
    .apx-label { display: block; font-size: 13px; font-weight: 600; color: #3b3b4f; margin-bottom: 6px; }
    .apx-input { width: 100%; border: 1px solid #dcdbe7; border-radius: 12px; padding: 11px 13px; font-size: 15px; background: #fff; }
    .apx-err { display: block; color: #e11d48; font-size: 12px; margin-top: 5px; }
    .apx-step { display: inline-grid; place-items: center; width: 26px; height: 26px; border-radius: 999px; background: var(--brand); color: var(--brand-ink); font-size: 13px; font-weight: 800; }
    .apx-price { color: var(--brand-deep); }
    .apx-link { color: var(--brand-deep); }
    .apx-opt { display: flex; gap: 12px; align-items: flex-start; border: 1.5px solid #e7e6f0; border-radius: 16px; padding: 14px 15px; cursor: pointer; transition: border-color .15s, background .15s; }
    .apx-opt:hover { border-color: color-mix(in srgb, var(--brand) 45%, #e7e6f0); }
    .apx-opt input { margin-top: 3px; accent-color: var(--brand); width: 18px; height: 18px; flex: none; }
    .apx-opt:has(input:checked) { border-color: var(--brand); background: var(--brand-soft); }
    .apx-opt.is-off { opacity: .45; cursor: not-allowed; }
    input:focus, select:focus, textarea:focus { outline: none; border-color: var(--brand) !important; box-shadow: 0 0 0 4px color-mix(in srgb, var(--brand) 16%, transparent); }
</style>
