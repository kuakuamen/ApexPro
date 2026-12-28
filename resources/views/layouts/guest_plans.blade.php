<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>ApexPro - Planos</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=3">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('img/favicons/icone-celular-2027-180.png') }}?v=5">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('img/favicons/favicon-32x32.png') }}?v=4">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('img/favicons/favicon-16x16.png') }}?v=4">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#ffffff">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Visual ApexPro (igual à página /planos): fundo claro, preto + degradê ciano → índigo → roxo. CSS próprio, não depende do build. --}}
    <style>
        [hidden] { display: none !important; }
        body.ck .apexpro-install-banner { display: none !important; }
        :root { --ck-grad: linear-gradient(135deg, #22d3ee 0%, #6366f1 50%, #a855f7 100%); --ck-ink: #0b0b12; --ck-muted: #5b5a6e; --ck-line: #e7e6f0; --ck-soft: #f6f6fb; }
        body.ck { background: var(--ck-soft); color: var(--ck-ink); font-family: 'Montserrat', system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
        .ck-glow { position: fixed; inset: 0; pointer-events: none; z-index: -1;
            background: radial-gradient(40% 40% at 5% 0%, rgba(34,211,238,.12), transparent 70%), radial-gradient(40% 45% at 100% 10%, rgba(168,85,247,.12), transparent 70%); }
        .ck-nav { position: sticky; top: 0; z-index: 40; background: rgba(255,255,255,.88); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); border-bottom: 1px solid var(--ck-line); }
        .ck-nav-in { max-width: 1160px; margin: 0 auto; padding: 0 24px; height: 68px; display: flex; align-items: center; justify-content: space-between; }
        .ck-brand { display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: 20px; letter-spacing: -.02em; color: var(--ck-ink); text-decoration: none; }
        .ck-brand .mark { width: 34px; height: 34px; border-radius: 10px; background: var(--ck-grad); display: grid; place-items: center; box-shadow: 0 0 18px rgba(139,92,246,.35); }
        .ck-brand .mark img { width: 64%; height: 64%; }
        .ck-brand .pro { background: var(--ck-grad); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .ck-login { font-size: 14px; font-weight: 700; color: var(--ck-ink); padding: 9px 16px; border-radius: 999px; border: 1px solid var(--ck-line); background: #fff; text-decoration: none; }
        .ck-login:hover { border-color: #c7c5dc; }
        .ck-main { flex: 1; }
        .ck-foot { border-top: 1px solid var(--ck-line); background: #fff; padding: 26px 16px; text-align: center; font-size: 13px; color: var(--ck-muted); }

        /* Peças usadas nas telas de assinatura */
        .ck-wrap { max-width: 1160px; margin: 0 auto; padding: 40px 24px 64px; }
        .ck-narrow { max-width: 520px; margin: 0 auto; padding: 56px 20px 72px; }
        .ck-crumbs { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: var(--ck-muted); }
        .ck-crumbs a { color: var(--ck-muted); text-decoration: none; } .ck-crumbs a:hover { color: var(--ck-ink); }
        .ck-crumbs b { color: #6366f1; }
        .ck-h1 { margin-top: 10px; font-size: clamp(28px, 3.6vw, 40px); font-weight: 900; letter-spacing: -.03em; line-height: 1.1; }
        .ck-grad-text { background: linear-gradient(90deg, #06b6d4, #6366f1 50%, #a855f7); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .ck-card { background: #fff; border: 1px solid var(--ck-line); border-radius: 22px; padding: 28px; box-shadow: 0 1px 2px rgba(16,12,40,.04), 0 12px 32px -14px rgba(16,12,40,.14); }
        .ck-card + .ck-card { margin-top: 20px; }
        .ck-card h2 { font-size: 18px; font-weight: 800; letter-spacing: -.01em; }
        .ck-step { display: inline-grid; place-items: center; width: 26px; height: 26px; border-radius: 8px; background: var(--ck-grad); color: #fff; font-size: 13px; font-weight: 800; margin-right: 10px; vertical-align: 2px; }
        .ck-sub { margin-top: 4px; font-size: 13.5px; color: var(--ck-muted); }
        .ck-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px 18px; margin-top: 22px; }
        .ck-full { grid-column: 1 / -1; }
        .ck-label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 700; color: #2b2a3a; }
        .ck-label i { color: #a855f7; font-style: normal; }
        .ck-in { width: 100%; height: 48px; border-radius: 12px; border: 1.5px solid #e2e2ea; background: #fff; padding: 0 14px; font-family: inherit; font-size: 15px; font-weight: 500; color: var(--ck-ink); outline: none; transition: border-color .15s, box-shadow .15s; }
        select.ck-in { padding-right: 30px; }
        .ck-in::placeholder { color: #a8a7b8; }
        .ck-in:focus { border-color: #8b5cf6; box-shadow: 0 0 0 4px rgba(139,92,246,.12); }
        .ck-in.bad { border-color: #f43f5e; }
        .ck-help { margin-top: 6px; font-size: 12px; color: var(--ck-muted); }
        .ck-err { margin-top: 6px; font-size: 12.5px; font-weight: 600; color: #e11d48; }
        .ck-birth { display: grid; grid-template-columns: 1fr 1.4fr 1.1fr; gap: 8px; }
        .ck-birth .ck-in { padding: 0 6px 0 10px; font-size: 14px; }
        .ck-spin { position: absolute; right: 14px; top: 50%; width: 16px; height: 16px; margin-top: -8px; border-radius: 50%; border: 2px solid #ddd; border-top-color: #8b5cf6; animation: ck-rot .8s linear infinite; }
        @keyframes ck-rot { to { transform: rotate(360deg); } }

        .ck-btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; width: 100%; border: 0; border-radius: 999px; padding: 17px 26px; font-family: inherit; font-size: 16px; font-weight: 800; color: #fff; background: var(--ck-grad); box-shadow: 0 12px 30px -10px rgba(99,102,241,.65), inset 0 1px 0 rgba(255,255,255,.3); cursor: pointer; text-decoration: none; transition: transform .2s, box-shadow .2s; }
        .ck-btn:hover { transform: translateY(-1px); box-shadow: 0 18px 40px -10px rgba(168,85,247,.7), inset 0 1px 0 rgba(255,255,255,.3); }
        .ck-btn.auto { width: auto; }
        .ck-btn-ghost { display: inline-flex; align-items: center; justify-content: center; gap: 8px; border-radius: 999px; padding: 11px 20px; font-family: inherit; font-size: 14px; font-weight: 700; color: var(--ck-ink); background: #fff; border: 1.5px solid var(--ck-line); cursor: pointer; text-decoration: none; }
        .ck-btn-ghost:hover { border-color: #c7c5dc; }
        .ck-btn svg, .ck-btn-ghost svg { width: 18px; height: 18px; flex: none; }
        .ck-link { font-size: 14px; font-weight: 600; color: var(--ck-muted); text-decoration: none; } .ck-link:hover { color: var(--ck-ink); }

        .ck-alert { display: flex; gap: 12px; align-items: flex-start; border-radius: 16px; padding: 14px 16px; font-size: 13.5px; line-height: 1.5; border: 1px solid; }
        .ck-alert svg { width: 20px; height: 20px; flex: none; margin-top: 1px; }
        .ck-alert b { display: block; font-size: 14px; }
        .ck-alert.ok { background: #ecfdf3; border-color: #b7efcd; color: #14532d; } .ck-alert.ok svg { color: #16a34a; }
        .ck-alert.info { background: #f5f3ff; border-color: #e4dcfd; color: #3b2a72; } .ck-alert.info svg { color: #7c3aed; }
        .ck-alert.warn { background: #fffbeb; border-color: #fde68a; color: #78350f; } .ck-alert.warn svg { color: #d97706; }
        .ck-alert.bad { background: #fff1f2; border-color: #fecdd3; color: #881337; } .ck-alert.bad svg { color: #e11d48; }

        .ck-badge { display: inline-flex; align-items: center; border-radius: 999px; padding: 5px 12px; font-size: 12px; font-weight: 800; white-space: nowrap; border: 1px solid; }
        .ck-badge.pend { background: #fffbeb; border-color: #fde68a; color: #b45309; }
        .ck-badge.okb { background: #ecfdf3; border-color: #b7efcd; color: #15803d; }

        .ck-icon-circle { width: 68px; height: 68px; border-radius: 50%; display: grid; place-items: center; margin: 0 auto 20px; }
        .ck-icon-circle svg { width: 32px; height: 32px; }
        .ck-icon-circle.okc { background: #ecfdf3; color: #16a34a; box-shadow: 0 0 0 8px rgba(22,163,74,.06); }
        .ck-icon-circle.gradc { background: var(--ck-grad); color: #fff; box-shadow: 0 12px 30px -10px rgba(99,102,241,.6); }
        .ck-icon-circle.badc { background: #fff1f2; color: #e11d48; }
        .ck-icon-circle.waitc { background: #fffbeb; color: #d97706; }
        .ck-icon-circle.neutral { background: var(--ck-soft); color: var(--ck-muted); }
        .ck-center { text-align: center; }
        .ck-center h1 { font-size: 26px; font-weight: 900; letter-spacing: -.02em; }
        .ck-center p.lead { margin-top: 8px; font-size: 14.5px; color: var(--ck-muted); }

        @media (max-width: 640px) {
            .ck-wrap { padding: 28px 16px 48px; }
            .ck-card { padding: 22px 18px; border-radius: 20px; }
            .ck-grid { grid-template-columns: 1fr; }
            .ck-nav-in { padding: 0 16px; }
        }
    </style>

    <!-- Meta Pixel -->
    <script>
    !function(f,b,e,v,n,t,s)
    {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
    n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];
    s.parentNode.insertBefore(t,s)}(window, document,'script',
    'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '1464277952144097');
    fbq('track', 'PageView');
    </script>
    <noscript><img height="1" width="1" style="display:none"
    src="https://www.facebook.com/tr?id=1464277952144097&ev=PageView&noscript=1"
    /></noscript>
    <!-- End Meta Pixel -->
    <link rel="stylesheet" href="{{ asset('css/ano-novo.css') }}?v=1">{{-- enfeite de Ano Novo na logo --}}
</head>
<body class="ck antialiased min-h-screen flex flex-col">
    <div class="ck-glow" aria-hidden="true"></div>

    <header class="ck-nav">
        <div class="ck-nav-in">
            <a href="{{ route('plans.index') }}" class="ck-brand" aria-label="ApexPro">
                <span class="mark"><img src="{{ asset('img/apex-a-branco.svg') }}" alt=""></span>
                <span>Apex<span class="pro">Pro</span></span>
            </a>
            <a href="{{ route('login.entry') }}" class="ck-login">Entrar</a>
        </div>
    </header>

    <main class="ck-main">
        @yield('content')
    </main>

    <footer class="ck-foot">
        &copy; {{ date('Y') }} ApexPro. Todos os direitos reservados.
    </footer>
</body>
</html>
