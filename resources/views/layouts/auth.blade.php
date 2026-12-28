<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>ApexPro - @yield('title', 'Login')</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=3">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('img/favicons/icone-celular-2027-180.png') }}?v=5">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('img/favicons/favicon-32x32.png') }}?v=4">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('img/favicons/favicon-16x16.png') }}?v=4">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#09090d">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&family=Montserrat:wght@800&display=swap" rel="stylesheet">
    {{-- Telas de acesso (login, recuperar senha, nova senha). CSS puro: não depende de recompilar o Tailwind. --}}
    <style>
        :root {
            --apx-black: #09090d; --apx-ink: #0b0b12; --apx-cyan: #22d3ee; --apx-violet: #8b5cf6;
            --apx-grad: linear-gradient(135deg, #22d3ee 0%, #6366f1 50%, #a855f7 100%);
            --muted: #6b6b80; --line: #e4e4ec;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; height: 100%; }
        body { font-family: 'Roboto', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Arial, sans-serif; color: var(--apx-ink); background: #fff; -webkit-font-smoothing: antialiased; }
        a { color: inherit; }

        .auth { min-height: 100%; display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); }

        /* ── Lado da marca (preto + neon) ── */
        .auth-brand { position: relative; overflow: hidden; background: var(--apx-black); color: #fff; padding: 44px 56px; display: flex; flex-direction: column; }
        .auth-brand::before, .auth-brand::after { content: ""; position: absolute; border-radius: 50%; filter: blur(90px); pointer-events: none; }
        .auth-brand::before { width: 420px; height: 420px; top: -120px; left: -80px; background: rgba(34, 211, 238, .22); }
        .auth-brand::after { width: 460px; height: 460px; bottom: -160px; right: -120px; background: rgba(168, 85, 247, .26); }
        .auth-grid { position: absolute; inset: 0; pointer-events: none; opacity: .5;
            background-image: linear-gradient(rgba(255,255,255,.035) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.035) 1px, transparent 1px);
            background-size: 44px 44px; mask-image: radial-gradient(ellipse at 30% 40%, #000 20%, transparent 75%); -webkit-mask-image: radial-gradient(ellipse at 30% 40%, #000 20%, transparent 75%); }
        .auth-brand > * { position: relative; z-index: 1; }

        .auth-logo { display: inline-flex; align-items: center; gap: 12px; text-decoration: none; }
        .auth-logo-mark { width: 42px; height: 42px; border-radius: 12px; background: var(--apx-grad); display: flex; align-items: center; justify-content: center; box-shadow: 0 0 24px rgba(139, 92, 246, .45); }
        .auth-logo-mark img { width: 64%; height: 64%; display: block; }
        .auth-logo-text { font-family: "Montserrat", sans-serif; font-size: 25px; font-weight: 800; letter-spacing: -.02em; color: #fff; }
        .auth-logo-text .apx-pro { background: var(--apx-grad); -webkit-background-clip: text; background-clip: text; color: transparent; }

        .auth-pitch { margin: auto 0; max-width: 470px; padding: 40px 0; }
        .auth-eyebrow { display: inline-block; font-size: 12px; font-weight: 700; letter-spacing: .16em; text-transform: uppercase; background: var(--apx-grad); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .auth-pitch h1 { margin: 14px 0 14px; font-size: 40px; line-height: 1.12; font-weight: 900; letter-spacing: -.01em; }
        .auth-pitch h1 span { background: var(--apx-grad); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .auth-pitch p { margin: 0; font-size: 16px; line-height: 1.6; color: #a9a9bd; }

        .auth-feats { list-style: none; margin: 32px 0 0; padding: 0; display: grid; gap: 12px; }
        .auth-feats li { display: flex; align-items: center; gap: 14px; padding: 13px 16px; border-radius: 14px; background: rgba(255,255,255,.04); border: 1px solid rgba(139, 92, 246, .22); font-size: 14.5px; color: #e4e4f0; }
        .auth-feats svg { width: 20px; height: 20px; flex-shrink: 0; color: var(--apx-cyan); filter: drop-shadow(0 0 6px rgba(34, 211, 238, .55)); }
        .auth-feats strong { color: #fff; font-weight: 700; }

        .auth-foot { font-size: 12.5px; color: #6f6f86; }

        /* Logo grande no topo do painel escuro (o mobile-logo do formulário continua pequeno) */
        .auth-brand > .auth-logo { --lg: clamp(56px, 6.4vw, 104px); gap: calc(var(--lg) * .24); }
        .auth-brand > .auth-logo .auth-logo-mark { width: calc(var(--lg) * 1.3) !important; height: calc(var(--lg) * 1.3) !important; border-radius: calc(var(--lg) * .32) !important; box-shadow: 0 0 44px rgba(139, 92, 246, .5); }
        .auth-brand > .auth-logo .auth-logo-text { font-size: var(--lg); line-height: 1; letter-spacing: -.035em; }

        /* Cards do painel do profissional (2 colunas) */
        .auth-cards { list-style: none; margin: 26px 0 0; padding: 0; display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .auth-cards li { padding: 12px 14px; border-radius: 14px; background: rgba(255,255,255,.04); border: 1px solid rgba(139, 92, 246, .22); }
        .auth-cards .t { display: flex; align-items: center; gap: 9px; color: #fff; font-size: 14.5px; font-weight: 700; }
        .auth-cards svg { width: 19px; height: 19px; flex-shrink: 0; color: var(--apx-cyan); filter: drop-shadow(0 0 6px rgba(34, 211, 238, .55)); }
        .auth-cards .d { margin-top: 4px; font-size: 12.5px; line-height: 1.45; color: #a9a9bd; }
        .auth-pitch.wide { max-width: 560px; padding: 24px 0; }
        .auth-pitch.wide h1 { font-size: 36px; margin: 12px 0; }
        .auth-pitch.wide p { font-size: 15px; line-height: 1.55; }
        @media (max-height: 800px) {
            .auth-brand { padding-top: 32px; padding-bottom: 28px; }
            .auth-pitch.wide { padding: 16px 0; }
            .auth-pitch.wide h1 { font-size: 31px; }
            .auth-cards { margin-top: 18px; gap: 8px; }
            .auth-cards li { padding: 10px 12px; }
        }

        /* ── Lado do formulário (branco) ── */
        .auth-main { display: flex; flex-direction: column; justify-content: center; align-items: center; padding: 48px 28px; background: #fff; }
        .auth-card { width: 100%; max-width: 400px; }
        .auth-mobile-logo { display: none; margin-bottom: 28px; }
        .auth-mobile-logo .auth-logo-text { color: var(--apx-ink); } /* no celular a logo fica no fundo branco */
        .auth-card h2 { margin: 0; font-size: 28px; font-weight: 900; letter-spacing: -.01em; }
        .auth-sub { margin: 8px 0 28px; font-size: 15px; line-height: 1.5; color: var(--muted); }

        .auth-alert { display: flex; gap: 10px; align-items: flex-start; padding: 12px 14px; border-radius: 12px; font-size: 14px; line-height: 1.45; margin-bottom: 20px; }
        .auth-alert svg { width: 18px; height: 18px; flex-shrink: 0; margin-top: 1px; }
        .auth-alert.is-error { background: #fff1f2; border: 1px solid #fecdd3; color: #be123c; }
        .auth-alert.is-ok { background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; }

        .auth-field { margin-bottom: 18px; }
        .auth-label { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 7px; font-size: 14px; font-weight: 500; color: #2a2a38; }
        .auth-input-wrap { position: relative; }
        .auth-input-wrap > svg { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 19px; height: 19px; color: #9a9ab0; pointer-events: none; transition: color .15s; }
        .auth-input { width: 100%; height: 50px; padding: 0 46px 0 44px; border-radius: 12px; border: 1.5px solid var(--line); background: #f8f8fb; font: inherit; font-size: 15px; color: var(--apx-ink); outline: none; transition: border-color .15s, box-shadow .15s, background .15s; }
        .auth-input::placeholder { color: #a6a6b8; }
        .auth-input:hover { border-color: #d2d2de; }
        .auth-input:focus { background: #fff; border-color: var(--apx-violet); box-shadow: 0 0 0 4px rgba(139, 92, 246, .14); }
        .auth-input-wrap:focus-within > svg { color: var(--apx-violet); }
        .auth-input.is-invalid { border-color: #fb7185; }
        .auth-eye { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); width: 38px; height: 38px; border: 0; border-radius: 9px; background: transparent; color: #8a8aa0; cursor: pointer; display: flex; align-items: center; justify-content: center; }
        .auth-eye:hover { background: #efeff5; color: var(--apx-ink); }
        .auth-eye svg { width: 19px; height: 19px; }

        .auth-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin: 4px 0 24px; font-size: 14px; }
        .auth-check { display: inline-flex; align-items: center; gap: 9px; color: #3a3a4a; cursor: pointer; user-select: none; }
        .auth-check input { width: 18px; height: 18px; margin: 0; accent-color: var(--apx-violet); cursor: pointer; }
        .auth-link { color: #6d28d9; font-weight: 500; text-decoration: none; }
        .auth-link:hover { color: #4c1d95; text-decoration: underline; }

        .auth-btn { width: 100%; height: 52px; display: flex; align-items: center; justify-content: center; gap: 10px; border: 0; border-radius: 12px; font: inherit; font-size: 16px; font-weight: 700; cursor: pointer; text-decoration: none; transition: transform .15s, box-shadow .15s, filter .15s; }
        .auth-btn svg { width: 18px; height: 18px; }
        .auth-btn-primary { background: var(--apx-grad); color: #fff; box-shadow: 0 10px 26px rgba(99, 102, 241, .35); }
        .auth-btn-primary:hover { transform: translateY(-1px); box-shadow: 0 14px 30px rgba(99, 102, 241, .45); filter: saturate(1.1); }
        .auth-btn-primary:disabled { opacity: .7; cursor: wait; transform: none; }
        .auth-btn-ghost { background: #fff; color: var(--apx-ink); border: 1.5px solid var(--line); font-weight: 500; }
        .auth-btn-ghost:hover { border-color: #c9c9d8; background: #fafafd; }

        /* Escolha "Sou profissional / Sou aluno" no topo do login */
        .auth-switch { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; padding: 4px; margin-bottom: 26px; border-radius: 14px; background: #f1f1f6; }
        .auth-switch a { display: flex; align-items: center; justify-content: center; gap: 8px; height: 42px; border-radius: 11px; font-size: 14.5px; font-weight: 700; color: var(--muted); text-decoration: none; transition: background .15s, color .15s; }
        .auth-switch a svg { width: 17px; height: 17px; }
        .auth-switch a:hover { color: var(--apx-ink); }
        .auth-switch a.on { background: #fff; color: var(--apx-ink); box-shadow: 0 1px 2px rgba(20,20,40,.08), 0 6px 16px -8px rgba(20,20,40,.25); }
        .auth-switch a.on svg { color: var(--apx-violet); }
        .auth-note { margin-top: 22px; padding: 14px 16px; border-radius: 14px; background: #f6f5ff; border: 1px solid #e4dcfd; font-size: 13.5px; line-height: 1.5; color: #3b2a72; }
        .auth-note b { color: #4c1d95; }

        .auth-sep { display: flex; align-items: center; gap: 14px; margin: 26px 0 18px; font-size: 13px; color: #9a9ab0; }
        .auth-sep::before, .auth-sep::after { content: ""; flex: 1; height: 1px; background: var(--line); }
        .auth-back { display: block; margin-top: 22px; text-align: center; font-size: 14px; }
        .auth-copy { margin-top: 36px; text-align: center; font-size: 12.5px; color: #a0a0b4; }

        @media (max-width: 960px) {
            .auth { grid-template-columns: 1fr; }
            .auth-brand { display: none; }
            .auth-mobile-logo { display: inline-flex; }
            .auth-main { justify-content: flex-start; padding-top: 56px; }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/ano-novo.css') }}?v=1">{{-- enfeite de Ano Novo na logo --}}
</head>
<body>
    <div class="auth">
        <aside class="auth-brand" aria-hidden="true">
            <div class="auth-grid"></div>
            <a href="{{ url('/') }}" class="auth-logo" tabindex="-1">
                <span class="auth-logo-mark"><img src="{{ asset('img/apex-a-branco.svg') }}" alt=""></span>
                <span class="auth-logo-text">Apex<span class="apx-pro">Pro</span></span>
            </a>

            <div class="auth-pitch @unless(View::hasSection('pitch')) wide @endunless">
                @hasSection('pitch')
                    @yield('pitch')
                @else
                <span class="auth-eyebrow">Para personal trainers e nutricionistas</span>
                <h1>Treino, dieta e cobrança dos seus alunos <span>em um só app.</span></h1>
                <p>Você monta treinos e dietas do seu jeito, acompanha a evolução de cada aluno e recebe as mensalidades sem planilha.</p>

                <ul class="auth-cards">
                    <li>
                        <div class="t"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h2v12H4zM18 6h2v12h-2zM6 12h12M2 9v6M22 9v6"/></svg>Treinos</div>
                        <div class="d">Prescreva com vídeo de cada exercício, séries, cargas e intervalos.</div>
                    </li>
                    <li>
                        <div class="t"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21c4.5-2.5 7-6 7-10a7 7 0 10-14 0c0 4 2.5 7.5 7 10zM12 8v6M9 11h6"/></svg>Dietas</div>
                        <div class="d">Monte com kcal e macros calculados, refeições substitutas e dias da semana.</div>
                    </li>
                    <li>
                        <div class="t"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5M21 12a9 9 0 01-13.5 7.8L3 21l1.2-4.5A9 9 0 1121 12z"/></svg>Assessor no WhatsApp</div>
                        <div class="d">Cadastre alunos, monte treinos e dietas e veja a agenda e o financeiro por mensagem.</div>
                    </li>
                    <li>
                        <div class="t"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18v10H3zM3 11h18M7 15h3"/></svg>Apex Pay</div>
                        <div class="d">Mensalidade recorrente no cartão ou Pix e saque com um clique.</div>
                    </li>
                    <li>
                        <div class="t"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 15l4-4 3 3 5-6"/></svg>Avaliações</div>
                        <div class="d">Composição corporal, postura e evolução com fotos.</div>
                    </li>
                    <li>
                        <div class="t"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z"/></svg>Agenda e financeiro</div>
                        <div class="d">Horários dos alunos, mensalidades e recebimentos em dia.</div>
                    </li>
                </ul>
                @endif
            </div>

            <div class="auth-foot">&copy; {{ date('Y') }} ApexPro. Gestão de Alta Performance.</div>
        </aside>

        <main class="auth-main">
            <div class="auth-card">
                <a href="{{ url('/') }}" class="auth-logo auth-mobile-logo">
                    <span class="auth-logo-mark"><img src="{{ asset('img/apex-a-branco.svg') }}" alt=""></span>
                    <span class="auth-logo-text">Apex<span class="apx-pro">Pro</span></span>
                </a>

                @yield('content')

                <div class="auth-copy">&copy; {{ date('Y') }} ApexPro</div>
            </div>
        </main>
    </div>

    <script>
        // mostrar/ocultar senha
        document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.getAttribute('data-toggle-password'));
                if (!input) return;
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-label', show ? 'Ocultar senha' : 'Mostrar senha');
                btn.querySelector('.eye-on').style.display = show ? 'none' : '';
                btn.querySelector('.eye-off').style.display = show ? '' : 'none';
            });
        });
        // evita clique duplo no botão de enviar
        document.querySelectorAll('form[data-once]').forEach(function (form) {
            form.addEventListener('submit', function () {
                var b = form.querySelector('button[type="submit"]');
                if (b) { b.disabled = true; b.dataset.label && (b.querySelector('span').textContent = b.dataset.label); }
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
