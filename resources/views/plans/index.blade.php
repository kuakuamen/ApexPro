@php
  $mensal = $plans['plan_mensal'] ?? null;
  $anual  = $plans['plan_anual'] ?? null;
  $trialDays = (int) ($trialDays ?? 0);
  $features = $mensal['features'] ?? ($anual['features'] ?? []);
  $brl = fn ($v) => number_format((float) $v, 2, ',', '.');
  $anualMes = $anual ? $brl(floor(($anual['price'] / 12) * 100) / 100) : null;
  $ckq = $trialDays > 0 ? ["method" => "card"] : [];
  $economia = ($mensal && $anual) ? $brl($mensal['price'] * 12 - $anual['price']) : null;
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ApexPro — Melhore seus atendimentos e atenda mais alunos</title>
<meta name="description" content="Plataforma com IA para personal trainer: avaliação, treino, dieta, evolução, financeiro e um assessor no seu WhatsApp. Alunos ilimitados.">
<meta name="theme-color" content="#05030a">
<meta property="og:title" content="ApexPro — Melhore seus atendimentos e atenda mais alunos">
<meta property="og:description" content="Treino, dieta, avaliação e financeiro com IA, e um assessor no seu WhatsApp. Alunos ilimitados.">
<meta property="og:image" content="{{ asset('img/landing/painel.webp') }}">
<link rel="icon" href="{{ asset('favicon.ico') }}?v=3">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="preload" as="image" href="{{ asset('img/landing/painel.webp') }}">
<style>
  /* Paleta ApexPro (igual ao sistema): preto + degradê ciano → índigo → roxo */
  :root {
    --black: #09090d;
    --ink: #0b0b12;
    --cyan: #22d3ee;
    --indigo: #6366f1;
    --purple: #a855f7;
    --grad: linear-gradient(135deg, #22d3ee 0%, #6366f1 50%, #a855f7 100%);
    --grad-text: linear-gradient(90deg, #06b6d4 0%, #6366f1 50%, #a855f7 100%);
    --green: #25D366;
    --radius: 22px;
    /* tema claro (padrão) */
    --bg: #ffffff;
    --text: #0b0b12;
    --strong: #1c1b2b;
    --muted: #5b5a6e;
    --card: #ffffff;
    --card2: #f6f6fb;
    --line: #e7e6f0;
    --shadow: 0 1px 2px rgba(16,12,40,.04), 0 12px 32px -14px rgba(16,12,40,.14);
  }
  .dark {
    --bg: #09090d;
    --text: #f5f3ff;
    --strong: #ece9f8;
    --muted: #a5a3b8;
    --card: rgba(255,255,255,.04);
    --card2: rgba(255,255,255,.03);
    --line: rgba(255,255,255,.09);
    --shadow: none;
    --grad-text: linear-gradient(90deg, #22d3ee 0%, #818cf8 50%, #c084fc 100%);
    background: var(--bg); color: var(--text);
  }
  .soft { background: #f6f6fb; }
  * { margin: 0; padding: 0; box-sizing: border-box; }
  html { scroll-behavior: smooth; scroll-padding-top: 84px; }
  body { background: #fff; color: var(--text); font-family: 'Montserrat', system-ui, sans-serif; overflow-x: hidden; -webkit-font-smoothing: antialiased; line-height: 1.5; }
  img { display: block; max-width: 100%; }
  a { color: inherit; text-decoration: none; }
  .wrap { max-width: 1200px; margin: 0 auto; padding: 0 24px; }
  .grad { background: var(--grad-text); -webkit-background-clip: text; background-clip: text; color: transparent; }
  .eyebrow { display: inline-flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; color: var(--indigo); }
  .dark .eyebrow { color: #a5b4fc; }
  .eyebrow::before { content: ''; width: 18px; height: 2px; border-radius: 2px; background: var(--grad); }
  h2.title { font-size: clamp(30px, 4.2vw, 50px); font-weight: 900; line-height: 1.08; letter-spacing: -.02em; margin-top: 14px; color: var(--text); }
  .lead { color: var(--muted); font-size: clamp(16px, 1.6vw, 19px); margin-top: 16px; max-width: 640px; }
  .center { text-align: center; }
  .center .lead { margin-left: auto; margin-right: auto; }
  section { position: relative; padding: 110px 0; }

  /* Botões */
  .btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; border-radius: 999px; font-weight: 800; font-size: 16px; padding: 17px 30px; transition: transform .2s, box-shadow .2s, background .2s; cursor: pointer; border: 0; font-family: inherit; }
  .btn-main { background: var(--grad); color: #fff; box-shadow: 0 12px 30px -10px rgba(99,102,241,.65), inset 0 1px 0 rgba(255,255,255,.3); }
  .btn-main:hover { transform: translateY(-2px); box-shadow: 0 18px 40px -10px rgba(168,85,247,.7), inset 0 1px 0 rgba(255,255,255,.3); }
  .btn-ghost { background: #fff; color: var(--ink); border: 1px solid var(--line); box-shadow: var(--shadow); }
  .btn-ghost:hover { border-color: #c7c5dc; }
  .dark .btn-ghost { background: rgba(255,255,255,.06); color: #fff; }
  .btn svg { width: 18px; height: 18px; }

  /* Logo (igual ao sistema) */
  .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: 21px; letter-spacing: -.02em; color: var(--ink); }
  .brand .mark { width: 36px; height: 36px; border-radius: 10px; background: var(--grad); display: grid; place-items: center; box-shadow: 0 0 18px rgba(139,92,246,.35); flex: none; }
  .brand .mark img { width: 64%; height: 64%; }
  .brand .pro { background: var(--grad); -webkit-background-clip: text; background-clip: text; color: transparent; }
  .dark .brand, footer .brand { color: #fff; }

  /* Navegação */
  .nav { position: fixed; top: 0; left: 0; right: 0; z-index: 50; transition: background .25s, border-color .25s, box-shadow .25s; border-bottom: 1px solid transparent; }
  .nav.solid { background: rgba(255,255,255,.88); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); border-color: var(--line); box-shadow: 0 6px 24px -18px rgba(16,12,40,.3); }
  .nav .wrap { display: flex; align-items: center; justify-content: space-between; height: 72px; }
  .nav-links { display: flex; gap: 30px; font-size: 14px; font-weight: 600; color: var(--muted); }
  .nav-links a:hover { color: var(--ink); }
  .nav-right { display: flex; align-items: center; gap: 12px; }
  .nav-login { font-size: 14px; font-weight: 700; color: var(--ink); padding: 10px 14px; }
  .nav-login:hover { color: var(--indigo); }
  .nav .btn { padding: 11px 22px; font-size: 14px; }

  /* Topo */
  .hero { padding: 140px 0 70px; overflow: hidden; background: #fff; }
  .hero-glow { position: absolute; inset: 0; pointer-events: none;
    background:
      radial-gradient(45% 45% at 8% 10%, rgba(34,211,238,.16), transparent 70%),
      radial-gradient(45% 50% at 95% 25%, rgba(168,85,247,.16), transparent 70%),
      radial-gradient(40% 35% at 60% 100%, rgba(99,102,241,.10), transparent 70%); }
  .hero-grid { position: absolute; inset: 0; pointer-events: none;
    background-image: linear-gradient(rgba(99,102,241,.07) 1px, transparent 1px), linear-gradient(90deg, rgba(99,102,241,.07) 1px, transparent 1px);
    background-size: 64px 64px; -webkit-mask-image: radial-gradient(70% 60% at 50% 30%, #000 25%, transparent 80%); mask-image: radial-gradient(70% 60% at 50% 30%, #000 25%, transparent 80%); }
  .hero-inner { position: relative; display: grid; grid-template-columns: 1fr 1.08fr; gap: 56px; align-items: center; }
  .pill { display: inline-flex; align-items: center; gap: 10px; padding: 7px 14px 7px 8px; border-radius: 999px; background: #ecfdf3; border: 1px solid #b7efcd; font-size: 13px; font-weight: 700; color: #15803d; }
  .pill i { width: 22px; height: 22px; border-radius: 50%; background: var(--green); display: grid; place-items: center; font-style: normal; }
  .pill i svg { width: 13px; height: 13px; fill: #fff; }
  .hero h1 { font-size: clamp(34px, 4.3vw, 56px); font-weight: 900; line-height: 1.02; letter-spacing: -.03em; margin-top: 22px; }
  .hero p.sub { font-size: clamp(16px, 1.7vw, 20px); color: var(--muted); margin-top: 22px; max-width: 560px; }
  .hero p.sub strong { color: var(--ink); }
  .hero-ctas { display: flex; flex-wrap: wrap; gap: 14px; margin-top: 34px; }
  .trust { display: flex; flex-wrap: wrap; gap: 8px 22px; margin-top: 24px; font-size: 13px; color: var(--muted); font-weight: 600; }
  .trust span { display: inline-flex; align-items: center; gap: 7px; }
  .trust svg { width: 16px; height: 16px; color: #16a34a; flex: none; }

  .hero-visual { position: relative; }
  .browser { position: relative; border-radius: 16px; background: #fff; border: 1px solid #dddbe8; box-shadow: 0 40px 90px -30px rgba(76,29,149,.45), 0 0 0 6px rgba(99,102,241,.05); overflow: hidden; }
  .browser-bar { display: flex; align-items: center; gap: 7px; height: 34px; padding: 0 14px; background: #f3f2f8; border-bottom: 1px solid #e5e3ee; }
  .browser-bar i { width: 10px; height: 10px; border-radius: 50%; }
  .browser-bar i:nth-child(1) { background: #ff5f57; } .browser-bar i:nth-child(2) { background: #febc2e; } .browser-bar i:nth-child(3) { background: #28c840; }
  .browser-bar span { margin-left: 14px; flex: 1; max-width: 260px; height: 20px; border-radius: 6px; background: #fff; border: 1px solid #e5e3ee; font-size: 11px; color: #8b88a0; display: flex; align-items: center; padding: 0 10px; }
  .browser img { width: 100%; height: auto; aspect-ratio: 16/10; object-fit: cover; object-position: top left; }
  /* Moldura de iPhone (titânio) */
  .phone { position: relative; width: 100%; border-radius: 38px; padding: 8px; background: linear-gradient(145deg, #d7d6dc, #8e8d94 45%, #c9c8ce); box-shadow: 0 0 0 1px #6f6e75, inset 0 0 0 2px #1a1a1d, 0 30px 70px -24px rgba(16,12,40,.45); }
  .phone img { width: 100%; height: auto; aspect-ratio: 620/1341; object-fit: cover; object-position: top; border-radius: 31px; border: 3px solid #0b0b0d; }
  .hero-visual .phone { position: absolute; width: 27%; right: -3%; bottom: -14%; }
  .float-card { position: absolute; left: -6%; bottom: 8%; display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: 16px; background: #fff; border: 1px solid var(--line); box-shadow: 0 20px 50px -14px rgba(16,12,40,.35); font-size: 13px; animation: bob 5s ease-in-out infinite; }
  .float-card b { display: block; font-size: 15px; color: var(--ink); }
  .float-card small { color: var(--muted); font-weight: 600; }
  .float-card .ic { width: 38px; height: 38px; border-radius: 12px; display: grid; place-items: center; background: var(--grad); flex: none; }
  .float-card .ic svg { width: 20px; height: 20px; color: #fff; }
  @keyframes bob { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }

  /* Números */
  .stats { padding: 30px 0 10px; }
  .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); border: 1px solid var(--line); border-radius: var(--radius); background: var(--card); box-shadow: var(--shadow); }
  .stat { padding: 26px 22px; text-align: center; }
  .stat + .stat { border-left: 1px solid var(--line); }
  .stat b { display: block; font-size: clamp(28px, 3.2vw, 40px); font-weight: 900; letter-spacing: -.02em; }
  .stat span { color: var(--muted); font-size: 14px; font-weight: 600; }

  /* Dor */
  .pain-grid { display: grid; grid-template-columns: 1.1fr .9fr; gap: 50px; align-items: center; margin-top: 10px; }
  .pain-list { list-style: none; margin-top: 30px; display: grid; gap: 12px; }
  .pain-list li { display: flex; gap: 14px; align-items: flex-start; padding: 16px 18px; border-radius: 16px; background: #fff5f5; border: 1px solid #fde0e0; font-weight: 600; color: var(--strong); }
  .pain-list li svg { width: 20px; height: 20px; color: #ef4444; flex: none; margin-top: 2px; }
  .pain-card { border-radius: 28px; padding: 40px 36px; background: var(--black); color: #fff; box-shadow: 0 30px 70px -30px rgba(76,29,149,.6); position: relative; overflow: hidden; }
  .pain-card::before { content: ''; position: absolute; inset: 0; background: radial-gradient(60% 50% at 100% 0%, rgba(168,85,247,.28), transparent 70%), radial-gradient(50% 50% at 0% 100%, rgba(34,211,238,.16), transparent 70%); pointer-events: none; }
  .pain-card > * { position: relative; }
  .pain-card .big { font-size: clamp(64px, 8vw, 96px); font-weight: 900; line-height: 1; letter-spacing: -.04em; }
  .pain-card p { color: #c9c7d8; margin-top: 10px; font-weight: 500; }
  .pain-card hr { border: 0; height: 1px; background: rgba(255,255,255,.12); margin: 28px 0; }
  .pain-card .vs { display: flex; align-items: baseline; gap: 12px; }
  .pain-card .vs b { font-size: clamp(44px, 5vw, 64px); font-weight: 900; letter-spacing: -.03em; line-height: 1; background: linear-gradient(90deg, #22d3ee, #818cf8, #c084fc); -webkit-background-clip: text; background-clip: text; color: transparent; }

  /* Tour do produto */
  .tour-tabs { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px; margin: 40px auto 26px; padding: 6px; border-radius: 999px; background: #fff; border: 1px solid var(--line); box-shadow: var(--shadow); width: fit-content; max-width: 100%; }
  .tour-tab { border: 0; background: transparent; color: var(--muted); font-family: inherit; font-weight: 700; font-size: 14px; padding: 11px 18px; border-radius: 999px; cursor: pointer; transition: background .2s, color .2s; white-space: nowrap; }
  .tour-tab:hover { color: var(--ink); }
  .tour-tab[aria-selected="true"] { background: var(--grad); color: #fff; box-shadow: 0 8px 20px -8px rgba(99,102,241,.8); }
  .tour-body { display: grid; grid-template-columns: .78fr 1.22fr; gap: 44px; align-items: center; }
  .tour-panel[hidden] { display: none; }
  .tour-text h3 { font-size: clamp(24px, 2.6vw, 32px); font-weight: 900; letter-spacing: -.02em; line-height: 1.15; }
  .tour-text p { color: var(--muted); margin-top: 14px; font-size: 16px; }
  .checks { list-style: none; margin-top: 22px; display: grid; gap: 12px; }
  .checks li { display: flex; gap: 12px; align-items: flex-start; font-weight: 600; color: var(--strong); font-size: 15px; }
  .checks li::before { content: ''; width: 22px; height: 22px; flex: none; border-radius: 50%; margin-top: 1px; background: var(--grad); box-shadow: 0 4px 10px -4px rgba(99,102,241,.7); }
  .checks li { position: relative; }
  .checks li::after { content: ''; position: absolute; left: 0; top: 1px; width: 22px; height: 22px; background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23fff' stroke-width='3.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 12.5l4 4L18 8'/%3E%3C/svg%3E") center/13px no-repeat; }
  .tour-img { animation: fadein .35s ease; }
  @keyframes fadein { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }

  /* Assessor WhatsApp (seção preta) */
  .two { display: grid; grid-template-columns: 1fr 1fr; gap: 60px; align-items: center; }
  .wa-section::before { content: ''; position: absolute; inset: 0; pointer-events: none; background: radial-gradient(45% 55% at 78% 45%, rgba(37,211,102,.12), transparent 70%), radial-gradient(40% 50% at 10% 20%, rgba(99,102,241,.16), transparent 70%); }
  .wa-section .wrap { position: relative; }
  .wa-cta { background: var(--green); color: #052e16; box-shadow: 0 10px 40px -10px rgba(37,211,102,.6); }
  .wa-cta:hover { transform: translateY(-2px); }

  /* iPhone com WhatsApp (iOS) */
  .iphone { position: relative; width: 340px; max-width: 100%; margin: 0 auto; border-radius: 56px; padding: 11px; background: linear-gradient(145deg, #e4e3e8, #9a99a0 40%, #d6d5db 75%, #8d8c93); box-shadow: 0 0 0 1px #5d5c63, inset 0 0 0 2px #2a2a2e, 0 50px 100px -30px rgba(0,0,0,.8), 0 0 80px -20px rgba(37,211,102,.25); }
  .iphone::before, .iphone::after { content: ''; position: absolute; width: 3px; border-radius: 2px; background: #8d8c93; }
  .iphone::before { left: -3px; top: 120px; height: 60px; box-shadow: 0 74px 0 #8d8c93; }
  .iphone::after { right: -3px; top: 150px; height: 88px; }
  .ios { position: relative; border-radius: 46px; overflow: hidden; background: #efeae2; border: 4px solid #0b0b0d; display: flex; flex-direction: column; height: 660px; }
  .ios-status { position: relative; height: 50px; display: flex; align-items: center; justify-content: space-between; padding: 6px 30px 0 34px; background: #f6f6f6; color: #000; font-size: 15px; font-weight: 600; font-family: -apple-system, 'SF Pro Text', 'Helvetica Neue', Arial, sans-serif; }
  .ios-island { position: absolute; top: 11px; left: 50%; transform: translateX(-50%); width: 104px; height: 30px; border-radius: 20px; background: #000; }
  .ios-icons { display: flex; align-items: center; gap: 6px; }
  .ios-icons svg { height: 12px; width: auto; }
  .ios-head { display: flex; align-items: center; gap: 10px; padding: 6px 14px 10px 8px; background: #f6f6f6; border-bottom: 1px solid #d9d9dc; font-family: -apple-system, 'SF Pro Text', 'Helvetica Neue', Arial, sans-serif; }
  .ios-back { color: #007aff; display: flex; align-items: center; font-size: 17px; }
  .ios-back svg { width: 12px; height: 20px; }
  .ios-av { width: 36px; height: 36px; border-radius: 50%; background: var(--grad); display: grid; place-items: center; flex: none; }
  .ios-av img { width: 58%; height: 58%; }
  .ios-name { flex: 1; line-height: 1.15; }
  .ios-name { min-width: 0; }
  .ios-name b { display: block; font-size: 16px; font-weight: 600; color: #000; white-space: nowrap; }
  .ios-name small { font-size: 12px; color: #8a8a8e; }
  .ios-act { display: flex; gap: 18px; color: #007aff; }
  .ios-act svg { width: 22px; height: 22px; }
  .wa-chat { flex: 1; overflow: hidden; padding: 12px 10px; position: relative; background-color: #efeae2; background-image: radial-gradient(rgba(0,0,0,.035) 1px, transparent 1px); background-size: 14px 14px; font-family: -apple-system, 'SF Pro Text', 'Helvetica Neue', Arial, sans-serif; }
  .wa-track { display: flex; flex-direction: column; gap: 6px; animation: chat 34s linear infinite; }
  .wa-chat:hover .wa-track { animation-play-state: paused; }
  @keyframes chat { 0%, 6% { transform: translateY(0); } 94%, 100% { transform: translateY(calc(-100% + 470px)); } }
  .wa-day { align-self: center; font-size: 11.5px; font-weight: 600; color: #54656f; background: #fff; padding: 4px 10px; border-radius: 8px; box-shadow: 0 1px 1px rgba(0,0,0,.08); margin-bottom: 4px; }
  .wa-msg { position: relative; max-width: 82%; padding: 6px 9px 7px; border-radius: 12px; font-size: 14px; line-height: 1.35; color: #111b21; box-shadow: 0 1px .5px rgba(11,20,26,.13); }
  .wa-msg.me { align-self: flex-end; background: #d9fdd3; border-top-right-radius: 4px; }
  .wa-msg.bot { align-self: flex-start; background: #fff; border-top-left-radius: 4px; }
  .wa-msg .t { float: right; margin: 6px 0 -4px 10px; font-size: 10.5px; color: #667781; display: inline-flex; align-items: center; gap: 3px; }
  .wa-msg.me .t svg { width: 15px; height: 10px; color: #53bdeb; }
  .wa-file { margin-top: 6px; padding: 8px 10px; border-radius: 8px; background: #f0f2f5; font-weight: 600; font-size: 13px; display: flex; align-items: center; gap: 8px; }
  .wa-file i { width: 26px; height: 30px; border-radius: 4px; background: #e5484d; color: #fff; font-style: normal; font-size: 8px; font-weight: 800; display: grid; place-items: center; flex: none; }
  .wa-audio { display: flex; align-items: center; gap: 8px; min-width: 200px; }
  .wa-play { width: 0; height: 0; border-left: 11px solid #54656f; border-top: 7px solid transparent; border-bottom: 7px solid transparent; }
  .wa-wave { display: flex; gap: 2px; align-items: center; flex: 1; }
  .wa-wave i { width: 3px; border-radius: 2px; background: #8696a0; }
  .wa-wave i:nth-child(odd) { height: 14px; } .wa-wave i:nth-child(even) { height: 7px; } .wa-wave i:nth-child(3n) { height: 18px; }
  .wa-dur { font-size: 11px; color: #667781; }
  .ios-input { display: flex; align-items: center; gap: 10px; padding: 8px 12px 26px; background: #f6f6f6; border-top: 1px solid #d9d9dc; color: #007aff; }
  .ios-input svg { width: 22px; height: 22px; flex: none; }
  .ios-input span { flex: 1; height: 32px; border-radius: 18px; background: #fff; border: 1px solid #d9d9dc; }
  .ios-home { position: absolute; bottom: 8px; left: 50%; transform: translateX(-50%); width: 120px; height: 5px; border-radius: 3px; background: #000; }

  /* Área do aluno */
  .phones { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; align-items: end; max-width: 640px; margin: 0 auto; }
  .phones figure:nth-child(2) .phone { transform: translateY(-26px); }
  .phones figcaption { text-align: center; font-size: 13px; font-weight: 700; color: var(--muted); margin-top: 14px; }

  /* Importação */
  .import-box { display: grid; grid-template-columns: 1fr 1.1fr; gap: 48px; align-items: center; padding: 48px; border-radius: 32px; background: linear-gradient(135deg, #ecfeff, #f5f3ff); border: 1px solid #d9e9f7; }
  .chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 22px; }
  .chip { padding: 8px 14px; border-radius: 999px; background: #fff; border: 1px solid var(--line); font-size: 13px; font-weight: 700; color: var(--strong); }
  .steps { list-style: none; counter-reset: s; display: grid; gap: 14px; margin-top: 26px; }
  .steps li { counter-increment: s; display: flex; gap: 14px; align-items: center; font-weight: 600; color: var(--strong); background: #fff; border: 1px solid var(--line); border-radius: 16px; padding: 14px 16px; box-shadow: var(--shadow); }
  .steps li::before { content: counter(s); width: 30px; height: 30px; flex: none; border-radius: 50%; display: grid; place-items: center; font-weight: 900; font-size: 14px; background: var(--grad); color: #fff; }

  /* Comparação */
  .cmp { margin-top: 46px; border-radius: 26px; border: 1px solid var(--line); overflow: hidden; background: #fff; box-shadow: var(--shadow); }
  .cmp table { width: 100%; border-collapse: collapse; font-size: 15px; }
  .cmp th, .cmp td { padding: 17px 20px; text-align: center; border-bottom: 1px solid var(--line); }
  .cmp th:first-child, .cmp td:first-child { text-align: left; font-weight: 600; color: var(--strong); }
  .cmp thead th { font-size: 14px; font-weight: 800; color: var(--muted); background: #fafafd; }
  .cmp thead th.us { color: #fff; background: var(--black); }
  .cmp .us { background: #f3f0ff; }
  .cmp tbody tr:last-child td { border-bottom: 0; }
  .yes, .no, .mid { display: inline-grid; place-items: center; width: 26px; height: 26px; border-radius: 50%; }
  .yes { background: #dcfce7; color: #16a34a; }
  .us .yes { background: var(--grad); color: #fff; }
  .no { background: #fee2e2; color: #ef4444; }
  .mid { width: auto; height: auto; border-radius: 999px; padding: 3px 10px; font-size: 12px; font-weight: 700; background: #fef3c7; color: #b45309; }
  .yes svg, .no svg { width: 14px; height: 14px; }
  .cmp-note { font-size: 12px; color: #8b8aa0; margin-top: 12px; text-align: center; }
  /* Depoimentos */
  .depo-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr)); gap: 44px 26px; max-width: 1000px; margin: 46px auto 0; }
  .depo-grid > .depo:only-child { max-width: 720px; justify-self: center; }
  .depo { position: relative; display: flex; flex-direction: column; width: 100%; background: #fff; border: 1px solid #ececf3; border-radius: 22px; padding: 34px 34px 28px; box-shadow: 0 18px 50px rgba(17, 17, 34, .08); }
  .depo::before { content: '“'; position: absolute; top: -26px; left: 26px; font-size: 96px; line-height: 1; font-weight: 900; background: var(--grad); -webkit-background-clip: text; background-clip: text; color: transparent; }
  .depo-stars { color: #f5b301; font-size: 18px; letter-spacing: 3px; }
  .depo-text { margin-top: 12px; font-size: clamp(17px, 2vw, 20px); line-height: 1.6; color: #22223a; font-weight: 500; }
  .depo-who { display: flex; align-items: center; gap: 12px; margin-top: auto; padding-top: 22px; }
  .depo-av { width: 46px; height: 46px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 19px; color: #fff; background: var(--grad); flex-shrink: 0; }
  .depo-name { font-weight: 800; color: #0b0b12; }
  .depo-role { font-size: 13px; color: #77728a; }
  .depo-src { display: inline-flex; align-items: center; gap: 5px; margin-left: auto; font-size: 12px; color: #8b8aa0; }
  @media (max-width: 680px) { .depo { padding: 30px 22px 22px; } .depo-src { display: none; } }

  /* Apex Pay */
  .pay-top { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.05fr); gap: 56px; align-items: center; text-align: left; }
  .pay-top .lead { max-width: 520px; }
  .pay-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 22px; margin-top: 64px; }
  .pay-card { background: #fff; border: 1px solid var(--line); border-radius: 22px; padding: 30px 28px; box-shadow: var(--shadow); text-align: left; }
  .pay-ic { width: 50px; height: 50px; border-radius: 14px; display: flex; align-items: center; justify-content: center; background: var(--grad); color: #fff; box-shadow: 0 10px 24px -10px rgba(99,102,241,.7); }
  .pay-ic svg { width: 24px; height: 24px; }
  .pay-card h3 { margin-top: 20px; font-size: 19px; font-weight: 800; color: var(--text); letter-spacing: -.01em; }
  .pay-card p { margin-top: 8px; color: var(--muted); font-size: 15.5px; line-height: 1.6; }
  .pay-cta { margin-top: 44px; text-align: center; }
  #apex-pay + #migrar { padding-top: 110px !important; }
  /* Ilustração (mesmo desenho do banner do Apex Pay no painel) */
  .ap-stage { position: relative; height: 420px; border-radius: 28px; overflow: hidden; isolation: isolate;
    background: radial-gradient(70% 120% at 0% 0%, #4c1d95 0%, transparent 60%), radial-gradient(65% 100% at 100% 100%, #047857 0%, transparent 65%), linear-gradient(135deg, #1e0b3d 0%, #2e1065 45%, #06231c 100%);
    box-shadow: 0 30px 70px -30px rgba(46, 16, 101, .7); }
  .ap-stage::before { content: ''; position: absolute; inset: 0; z-index: -1; opacity: .3; background-image: radial-gradient(rgba(255,255,255,.35) 1px, transparent 1px); background-size: 22px 22px; }
  .ap-glow { position: absolute; z-index: -1; border-radius: 50%; filter: blur(50px); }
  .ap-glow.a { width: 260px; height: 260px; left: 30%; top: -90px; background: rgba(168, 85, 247, .55); }
  .ap-glow.b { width: 240px; height: 240px; right: -50px; bottom: -90px; background: rgba(52, 211, 153, .5); }
  .ap-phone { position: absolute; z-index: 2; left: 50%; bottom: -34px; width: 228px; margin-left: -114px; border-radius: 34px 34px 0 0; background: #0b0b12; border: 8px solid #1a1530; border-bottom: 0; overflow: hidden;
    box-shadow: 0 0 0 1px rgba(255,255,255,.12), 0 30px 70px rgba(0,0,0,.6); transform: rotate(5deg); transform-origin: bottom center; }
  .ap-phone::before { content: ''; position: absolute; top: 7px; left: 50%; width: 58px; height: 6px; margin-left: -29px; border-radius: 6px; background: #1a1530; z-index: 2; }
  .ap-pay { background: #f6f7fb; color: #14141c; padding: 22px 10px 52px; }
  .ap-pay-top { font-size: 12px; font-weight: 800; padding: 2px 2px 8px; }
  .ap-bal { border-radius: 15px; padding: 12px; color: #fff; background: linear-gradient(120deg, #111827, #312e81 55%, #6d28d9); }
  .ap-bal small { display: block; font-size: 10px; color: #c7d2fe; font-weight: 700; }
  .ap-bal b { display: block; font-size: 22px; font-weight: 900; letter-spacing: -.02em; margin: 1px 0 9px; }
  .ap-bal span { display: block; text-align: center; background: #fff; color: #4c1d95; border-radius: 10px; padding: 7px; font-size: 12px; font-weight: 900; }
  .ap-row { display: flex; align-items: center; gap: 8px; background: #fff; border-radius: 12px; padding: 8px 9px; margin-top: 7px; font-size: 11.5px; box-shadow: 0 1px 2px rgba(20,20,40,.06); }
  .ap-row i { width: 24px; height: 24px; border-radius: 50%; display: grid; place-items: center; font-style: normal; font-size: 11px; font-weight: 800; color: #6d28d9; background: #ede9fe; flex-shrink: 0; }
  .ap-row span { flex: 1; font-weight: 700; } .ap-row small { display: block; font-size: 9.5px; font-weight: 500; color: #6b6b80; }
  .ap-row b { color: #047857; font-weight: 800; white-space: nowrap; }
  .ap-money { position: absolute; inset: 0; pointer-events: none; }
  .ap-money svg { position: absolute; filter: drop-shadow(0 12px 16px rgba(0,0,0,.45)); transform: rotate(var(--r)); animation: apMoney 6s ease-in-out infinite; }
  .ap-money .n { width: 118px; height: 58px; } .ap-money .k { width: 44px; height: 44px; }
  @keyframes apMoney { 0%, 100% { transform: translateY(0) rotate(var(--r)); } 50% { transform: translateY(-11px) rotate(calc(var(--r) + 5deg)); } }
  .ap-chip { position: absolute; z-index: 3; display: flex; align-items: center; gap: 9px; padding: 9px 13px 9px 9px; border-radius: 16px; background: rgba(255,255,255,.96); color: #14141c; box-shadow: 0 18px 40px -12px rgba(0,0,0,.55); white-space: nowrap; animation: apFloat 5s ease-in-out infinite; text-align: left; }
  .ap-chip span { width: 32px; height: 32px; border-radius: 11px; display: grid; place-items: center; font-size: 16px; background: #f3efff; }
  .ap-chip b { display: block; font-size: 12.5px; font-weight: 800; }
  .ap-chip small { display: block; font-size: 11px; color: #6b6b80; }
  .ap-chip.c0 { left: 5%; top: 16%; }
  .ap-chip.c1 { right: 5%; bottom: 14%; animation-delay: -2.5s; }
  @keyframes apFloat { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-7px); } }
  @media (prefers-reduced-motion: reduce) { .ap-money svg, .ap-chip { animation: none; } }
  @media (max-width: 1020px) {
    .pay-top { grid-template-columns: 1fr; gap: 40px; text-align: center; }
    .pay-top .lead { margin-left: auto; margin-right: auto; }
    .ap-stage { max-width: 560px; width: 100%; margin: 0 auto; }
  }
  @media (max-width: 900px) { .pay-grid { grid-template-columns: 1fr; max-width: 520px; margin-left: auto; margin-right: auto; margin-top: 40px; } }
  @media (max-width: 680px) {
    .pay-card { padding: 26px 22px; } .pay-cta .btn { width: 100%; } #apex-pay + #migrar { padding-top: 70px !important; }
    .ap-stage { height: 360px; border-radius: 24px; }
    .ap-phone { width: 196px; margin-left: -98px; }
    .ap-row:nth-of-type(n+5) { display: none; }
    .ap-bal b { font-size: 18px; white-space: nowrap; }
    .ap-money .n { width: 84px; height: 41px; } .ap-money .k { width: 32px; height: 32px; }
    .ap-chip { padding: 7px 10px 7px 7px; gap: 7px; border-radius: 13px; }
    .ap-chip span { width: 26px; height: 26px; font-size: 13px; border-radius: 9px; }
    .ap-chip b { font-size: 11px; } .ap-chip small { font-size: 9.5px; }
    .ap-chip.c0 { left: 4%; top: 7%; } .ap-chip.c1 { right: 4%; bottom: 8%; }
  }

  /* Escala */
  .scale { text-align: center; overflow: hidden; padding-top: 40px; }
  .scale-box { position: relative; border-radius: 36px; padding: 80px 30px; background: var(--grad); color: #fff; box-shadow: 0 40px 100px -40px rgba(99,102,241,.8); overflow: hidden; }
  .scale-box::after { content: ''; position: absolute; inset: 0; background: radial-gradient(60% 80% at 50% 0%, rgba(255,255,255,.22), transparent 70%); pointer-events: none; }
  .scale-box h2 { font-size: clamp(26px, 3.4vw, 40px); font-weight: 900; position: relative; }
  .scale-nums { display: flex; align-items: center; justify-content: center; gap: clamp(14px, 3vw, 40px); margin: 26px 0 18px; position: relative; }
  .scale-nums .a { font-size: clamp(52px, 8vw, 100px); font-weight: 900; opacity: .5; text-decoration: line-through; text-decoration-thickness: 5px; }
  .scale-nums .arr { font-size: clamp(34px, 5vw, 60px); font-weight: 900; }
  .scale-nums .b { font-size: clamp(64px, 11vw, 140px); font-weight: 900; letter-spacing: -.04em; line-height: 1; }
  .scale-box p { font-size: clamp(16px, 1.8vw, 20px); font-weight: 600; opacity: .95; position: relative; }

  /* Planos (seção preta) */
  .plans-sec::before { content: ''; position: absolute; inset: 0; pointer-events: none; background: radial-gradient(50% 45% at 50% 60%, rgba(99,102,241,.22), transparent 70%); }
  .plans-sec .wrap { position: relative; }
  .bill { display: inline-flex; gap: 4px; padding: 5px; border-radius: 999px; background: rgba(255,255,255,.06); border: 1px solid var(--line); margin-top: 34px; }
  .bill button { border: 0; background: transparent; color: var(--muted); font-family: inherit; font-weight: 800; font-size: 15px; padding: 11px 22px; border-radius: 999px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; }
  .bill button[aria-pressed="true"] { background: #fff; color: var(--ink); }
  .bill em { font-style: normal; font-size: 11px; font-weight: 800; padding: 3px 8px; border-radius: 999px; background: #22c55e; color: #052e16; }
  .price-card { position: relative; max-width: 940px; margin: 30px auto 0; display: grid; grid-template-columns: .95fr 1.05fr; border-radius: 32px; overflow: hidden; background: #fff; color: var(--ink); box-shadow: 0 40px 120px -40px rgba(99,102,241,.8); }
  .price-left { padding: 44px 40px; background: var(--grad); color: #fff; display: flex; flex-direction: column; position: relative; }
  .price-left::after { content: ''; position: absolute; inset: 0; background: radial-gradient(70% 60% at 0% 0%, rgba(255,255,255,.22), transparent 70%); pointer-events: none; }
  .price-left > * { position: relative; z-index: 1; }
  .price-tag { display: inline-flex; width: fit-content; padding: 6px 12px; border-radius: 999px; background: rgba(255,255,255,.2); font-size: 12px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
  .price-name { font-size: 28px; font-weight: 900; margin-top: 18px; }
  .price-val { display: flex; align-items: baseline; gap: 6px; margin-top: 16px; }
  .price-val small { font-size: 20px; font-weight: 800; }
  .price-val b { font-size: clamp(52px, 6vw, 68px); font-weight: 900; letter-spacing: -.03em; line-height: 1; }
  .price-val span { font-size: 17px; font-weight: 700; opacity: .9; }
  .price-sub { margin-top: 10px; font-weight: 600; font-size: 14px; min-height: 42px; opacity: .95; }
  .price-sub strong { background: #fff; color: #15803d; padding: 1px 7px; border-radius: 6px; }
  .price-left .btn { margin-top: 26px; width: 100%; background: var(--black); color: #fff; box-shadow: 0 14px 30px -12px rgba(0,0,0,.6); }
  .price-left .btn:hover { background: #000; }
  .price-fine { margin-top: 14px; font-size: 12.5px; text-align: center; font-weight: 600; opacity: .92; }
  .price-right { padding: 44px 40px; }
  .price-right h4 { font-size: 13px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: #6b6a80; }
  .price-right .checks { margin-top: 18px; gap: 13px; }
  .price-right .checks li { color: var(--ink); }

  /* Garantia */
  .guarantee { display: flex; align-items: center; gap: 30px; max-width: 880px; margin: 0 auto; padding: 36px 40px; border-radius: 28px; background: #fff; border: 1px solid var(--line); box-shadow: var(--shadow); }
  .seal { width: 108px; height: 108px; flex: none; border-radius: 50%; display: grid; place-items: center; text-align: center; background: var(--grad); padding: 4px; }
  .seal div { width: 100%; height: 100%; border-radius: 50%; background: #fff; display: grid; place-content: center; }
  .seal b { font-size: 34px; font-weight: 900; line-height: 1; }
  .seal span { font-size: 10px; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: var(--muted); }
  .guarantee h3 { font-size: clamp(20px, 2.2vw, 26px); font-weight: 900; }
  .guarantee p { color: var(--muted); margin-top: 8px; }

  /* Dúvidas */
  .faq { max-width: 820px; margin: 44px auto 0; display: grid; gap: 10px; }
  .faq details { border-radius: 18px; background: #fff; border: 1px solid var(--line); transition: border-color .2s, box-shadow .2s; }
  .faq details[open] { border-color: #c4b5fd; box-shadow: 0 12px 30px -18px rgba(99,102,241,.6); }
  .faq summary { list-style: none; cursor: pointer; padding: 20px 22px; font-weight: 700; font-size: 16px; display: flex; justify-content: space-between; gap: 16px; align-items: center; color: var(--ink); }
  .faq summary::-webkit-details-marker { display: none; }
  .faq summary::after { content: '+'; width: 28px; height: 28px; border-radius: 50%; display: grid; place-items: center; font-size: 20px; font-weight: 600; color: #fff; background: var(--grad); transition: transform .2s; flex: none; line-height: 1; }
  .faq details[open] summary::after { transform: rotate(45deg); }
  .faq .ans { padding: 0 22px 20px; color: var(--muted); font-size: 15px; }

  /* CTA final (seção preta) */
  .final { text-align: center; padding: 120px 0 130px; overflow: hidden; }
  .final::before { content: ''; position: absolute; inset: 0; pointer-events: none; background: radial-gradient(45% 60% at 50% 50%, rgba(99,102,241,.28), transparent 75%); }
  .final .wrap { position: relative; }
  .final .pre { color: var(--muted); font-size: 18px; font-weight: 600; }
  .final h2 { font-size: clamp(34px, 5vw, 60px); font-weight: 900; line-height: 1.08; letter-spacing: -.03em; margin-top: 14px; }
  .final p.sub { color: var(--muted); margin: 18px auto 34px; max-width: 560px; font-size: 17px; }

  footer { background: var(--black); border-top: 1px solid rgba(255,255,255,.08); padding: 34px 0; color: #8b8aa0; font-size: 13px; }
  footer .wrap { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
  footer nav { display: flex; gap: 20px; }
  footer a:hover { color: #fff; }

  /* Barra fixa no celular */
  .mbar { display: none; }

  /* Entrada suave: o conteúdo nunca fica escondido se o JS falhar */
  .js .rv { opacity: 0; transform: translateY(18px); transition: opacity .6s ease, transform .6s ease; }
  .js .rv.in { opacity: 1; transform: none; }
  @media (prefers-reduced-motion: reduce) {
    .js .rv { opacity: 1; transform: none; transition: none; }
    .wa-track, .float-card { animation: none; }
    html { scroll-behavior: auto; }
  }

  @media (max-width: 1020px) {
    .nav-links { display: none; }
    .hero-inner, .two, .pain-grid, .tour-body, .import-box, .price-card { grid-template-columns: 1fr; }
    .hero { padding-top: 120px; }
    .hero-copy { text-align: center; }
    .hero-copy p.sub { margin-left: auto; margin-right: auto; }
    .hero-ctas, .trust { justify-content: center; }
    .hero-visual { max-width: 680px; margin: 10px auto 40px; }
    .tour-text { order: 2; }
    .wa-copy { text-align: center; }
    .wa-copy .lead { margin-left: auto; margin-right: auto; }
    .wa-copy .checks { text-align: left; max-width: 460px; margin-left: auto; margin-right: auto; }
    .import-box { padding: 32px 24px; }
  }
  @media (max-width: 680px) {
    section { padding: 76px 0; }
    .wrap { padding: 0 18px; }
    .nav-login { display: none; }
    .nav .btn { padding: 10px 16px; font-size: 13px; }
    .brand { font-size: 19px; }
    .brand .mark { width: 32px; height: 32px; }
    .hero h1 { font-size: 33px; }
    .hero-ctas .btn { width: 100%; }
    .hero-visual .phone { width: 31%; right: -2%; bottom: -16%; border-radius: 22px; padding: 4px; }
    .hero-visual .phone img { border-radius: 18px; border-width: 2px; }
    .float-card { display: none; }
    .stats-grid { grid-template-columns: 1fr 1fr; }
    .stat:nth-child(3) { border-left: 0; }
    .stat:nth-child(n+3) { border-top: 1px solid var(--line); }
    .tour-tabs { border-radius: 18px; }
    .tour-tab { padding: 9px 13px; font-size: 13px; }
    .phones { gap: 10px; }
    .phones .phone { border-radius: 22px; padding: 4px; }
    .phones .phone img { border-radius: 18px; border-width: 2px; }
    .phones figcaption { font-size: 11px; }
    .cmp table { font-size: 12.5px; table-layout: fixed; }
    .cmp th, .cmp td { padding: 12px 4px; }
    .cmp th:first-child, .cmp td:first-child { width: 43%; padding-left: 12px; }
    .cmp thead th { font-size: 11px; line-height: 1.25; }
    .mid { padding: 3px 6px; font-size: 10.5px; }
    .yes, .no { width: 22px; height: 22px; }
    .price-left, .price-right { padding: 32px 24px; }
    .guarantee { flex-direction: column; text-align: center; padding: 30px 22px; }
    .iphone { width: 300px; border-radius: 50px; padding: 10px; }
    .ios { height: 590px; border-radius: 41px; }
    .ios-name b { font-size: 15px; }
    .ios-act { gap: 14px; }
    @keyframes chat { 0%, 6% { transform: translateY(0); } 94%, 100% { transform: translateY(calc(-100% + 400px)); } }
    .scale-box { padding: 56px 20px; border-radius: 28px; }
    body { padding-bottom: 76px; }
    .mbar { display: flex; position: fixed; left: 0; right: 0; bottom: 0; z-index: 60; gap: 12px; align-items: center; padding: 12px 16px calc(12px + env(safe-area-inset-bottom)); background: rgba(255,255,255,.94); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); border-top: 1px solid var(--line); box-shadow: 0 -10px 30px -20px rgba(16,12,40,.35); transform: translateY(110%); transition: transform .3s; }
    .mbar.show { transform: none; }
    .mbar div { flex: 1; line-height: 1.2; }
    .mbar b { font-size: 15px; font-weight: 900; display: block; color: var(--ink); }
    .mbar small { font-size: 11.5px; color: var(--muted); font-weight: 600; }
    .mbar .btn { padding: 13px 20px; font-size: 14px; }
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
<script>document.documentElement.classList.add('js');</script>
    <link rel="stylesheet" href="{{ asset('css/ano-novo.css') }}?v=1">{{-- enfeite de Ano Novo na logo --}}
</head>
<body>

@php
  $check = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"/></svg>';
  $cross = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>';
  $waIcon = '<svg viewBox="0 0 24 24"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-.3-.1-1.3-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2.1-.2-.3 0-.5.1-.6l.4-.5c.2-.2.2-.3.3-.5.1-.2.1-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.3zM12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2z"/></svg>';
@endphp

<!-- Navegação -->
<header class="nav" id="nav">
  <div class="wrap">
    <a href="#topo" class="brand" aria-label="ApexPro">
      <span class="mark"><img src="{{ asset('img/apex-a-branco.svg') }}" alt=""></span><span>Apex<span class="pro">Pro</span></span>
    </a>
    <nav class="nav-links" aria-label="Seções">
      <a href="#como-funciona">Como funciona</a>
      <a href="#assessor">Assessor no WhatsApp</a>
      <a href="#planos">Planos</a>
      <a href="#duvidas">Dúvidas</a>
    </nav>
    <div class="nav-right">
      <a href="{{ route('login.entry') }}" class="nav-login">Entrar</a>
      <a href="#planos" class="btn btn-main">Começar agora</a>
    </div>
  </div>
</header>

<!-- Topo -->
<section class="hero" id="topo">
  <div class="hero-glow"></div>
  <div class="hero-grid"></div>
  <div class="wrap hero-inner">
    <div class="hero-copy">
      <span class="pill"><i>{!! $waIcon !!}</i> Agora também no seu WhatsApp</span>
      <h1>Melhore seus atendimentos e atenda mais alunos, <span class="grad">sem abrir mão da sua vida particular.</span></h1>
      <p class="sub">Enquanto as outras plataformas decidem pelo personal, o Apex segue as <strong>suas ordens</strong> e monta o protocolo completo do aluno <strong>muito mais rápido e assertivo</strong>, com um <strong>assessor no seu WhatsApp</strong> que faz tudo por mensagem.</p>
      <div class="hero-ctas">
        <a href="#planos" class="btn btn-main">
          {{ $trialDays > 0 ? "Testar {$trialDays} dias grátis" : 'Quero começar agora' }}
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
        <a href="#como-funciona" class="btn btn-ghost">Ver como funciona</a>
      </div>
      <div class="trust">
        <span>{!! $check !!} Alunos ilimitados</span>
        <span>{!! $check !!} Sem fidelidade</span>
        <span>{!! $check !!} Cancele quando quiser</span>
      </div>
    </div>
    <div class="hero-visual">
      <div class="browser">
        <div class="browser-bar"><i></i><i></i><i></i><span>apexproai.com.br</span></div>
        <img src="{{ asset('img/landing/painel.webp') }}" alt="Painel do personal no ApexPro" width="1600" height="1000" fetchpriority="high">
      </div>
      <div class="phone">
        <img src="{{ asset('img/landing/app-inicio.webp') . '?v=2' }}" alt="Área do aluno no celular" width="620" height="1341">
      </div>
      <div class="float-card">
        <span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg></span>
        <div><b>Protocolo pronto</b><small>treino + dieta 10x mais rápido</small></div>
      </div>
    </div>
  </div>
</section>

<!-- Números -->
<section class="stats">
  <div class="wrap">
    <div class="stats-grid rv">
      <div class="stat"><b class="grad">10x</b><span>mais rápido</span></div>
      <div class="stat"><b class="grad">∞</b><span>alunos, sem limite</span></div>
      <div class="stat"><b class="grad">24h</b><span>assessor no WhatsApp</span></div>
      <div class="stat"><b class="grad">0</b><span>instalação para o aluno</span></div>
    </div>
  </div>
</section>

<!-- Dor -->
<section id="rotina">
  <div class="wrap pain-grid">
    <div class="rv">
      <span class="eyebrow">A realidade do personal</span>
      <h2 class="title">Você reconhece <span class="grad">essa rotina?</span></h2>
      <ul class="pain-list">
        @foreach([
          'Das 6h às 23h na academia, sem tempo para almoçar',
          'Final de semana inteiro atualizando seus alunos e deixando sua vida particular de lado',
          '1 a 2 horas para montar 1 protocolo por aluno',
          'Família e amigos esperando enquanto você trabalha',
          'Renda travada porque seu tempo é limitado',
        ] as $dor)
          <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5v.5"/></svg>{{ $dor }}</li>
        @endforeach
      </ul>
    </div>
    <div class="pain-card rv">
      <div class="big">2h</div>
      <p>É quanto tempo você gasta hoje para montar 1 protocolo completo para um aluno.</p>
      <hr>
      <div class="vs"><b class="grad">10x</b><span style="font-weight:700;color:#d4d0e2">mais rápido com o ApexPro</span></div>
      <p><strong style="color:#fff">Seu método, sem o trabalho braçal.</strong> Você decide cada detalhe, o Apex só acelera. Mais tempo para os alunos e para a sua vida.</p>
    </div>
  </div>
</section>

<!-- Como funciona (prints reais) -->
<section id="como-funciona" class="soft">
  <div class="wrap">
    <div class="center rv">
      <span class="eyebrow">Por dentro do ApexPro</span>
      <h2 class="title">Você decide. A plataforma <span class="grad">faz o trabalho</span>.</h2>
      <p class="lead">Tudo o que você precisa para atender seus alunos, presencial e online, em um lugar só. Estas são telas reais do sistema.</p>
    </div>

    @php
      $tour = [
        ['id' => 'avaliacao', 'tab' => 'Avaliação e evolução', 'img' => 'aluno-evolucao.webp', 'alt' => 'Tela de evolução do aluno',
         'h' => 'Mostre a evolução do aluno com números e gráficos',
         'p' => 'Lance as medidas e o ApexPro calcula o percentual de gordura, compara as avaliações e monta o relatório para o aluno.',
         'li' => ['% de gordura por Guedes, Pollock 3 e 7 dobras', 'Avaliação postural manual e por IA', 'Comparativo de fotos lado a lado', 'PDF do resultado para entregar ao aluno']],
        ['id' => 'treinos', 'tab' => 'Treino e dieta', 'img' => 'treino-editor.webp', 'alt' => 'Editor de treino',
         'h' => 'Treino e dieta do seu jeito: manual ou com a IA',
         'p' => 'Monte do zero com a sua experiência ou peça para a IA montar treino, dieta e corretivos a partir da avaliação. Você revisa, ajusta e aprova.',
         'li' => ['Sessões A, B, C com séries, cargas e descanso', 'Duplique e reaproveite sessões', 'Biblioteca com seus modelos de treino', 'PDF de treino e dieta incluso']],
        ['id' => 'financeiro', 'tab' => 'Financeiro', 'img' => 'financeiro.webp', 'alt' => 'Tela do financeiro',
         'h' => 'Saiba quem pagou e quem está devendo',
         'p' => 'Veja quanto entrou no mês, quem está atrasado e quanto ainda vai entrar. Sem planilha.',
         'li' => ['Resumo do mês e gráfico de 12 meses', 'Lista de quem cobrar', 'Lembrete de vencimento no seu WhatsApp', 'Mensagem pronta com a sua chave Pix']],
        ['id' => 'importar', 'tab' => 'Importação', 'img' => 'importacoes.webp', 'alt' => 'Tela de importações',
         'h' => 'Traga seus alunos de outro aplicativo',
         'p' => 'Envie a planilha, o PDF ou a foto da ficha e o ApexPro monta tudo. Você confere antes de salvar.',
         'li' => ['Cadastro de alunos em lote', 'Treinos a partir de PDF ou print', 'Histórico de avaliações físicas', 'Tela de revisão antes de salvar']],
      ];
    @endphp

    <div class="tour-tabs" role="tablist" aria-label="Funções do ApexPro">
      @foreach($tour as $i => $t)
        <button class="tour-tab" role="tab" id="tab-{{ $t['id'] }}" aria-controls="panel-{{ $t['id'] }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" tabindex="{{ $i === 0 ? '0' : '-1' }}">{{ $t['tab'] }}</button>
      @endforeach
    </div>

    @foreach($tour as $i => $t)
      <div class="tour-panel" role="tabpanel" id="panel-{{ $t['id'] }}" aria-labelledby="tab-{{ $t['id'] }}" @if($i !== 0) hidden @endif>
        <div class="tour-body">
          <div class="tour-text">
            <h3>{{ $t['h'] }}</h3>
            <p>{{ $t['p'] }}</p>
            <ul class="checks">
              @foreach($t['li'] as $li)<li>{{ $li }}</li>@endforeach
            </ul>
          </div>
          <div class="browser tour-img">
            <div class="browser-bar"><i></i><i></i><i></i><span>apexproai.com.br</span></div>
            <img src="{{ asset('img/landing/' . $t['img']) }}" alt="{{ $t['alt'] }}" width="1600" height="1000" loading="lazy">
          </div>
        </div>
      </div>
    @endforeach
  </div>
</section>

<!-- Assessor no WhatsApp -->
<section id="assessor" class="dark wa-section">
  <div class="wrap two">
    <div class="wa-copy rv">
      <span class="eyebrow" style="color:#86efac">Novo</span>
      <h2 class="title">Seu assessor Apex <span class="grad">no WhatsApp</span></h2>
      <p class="lead">Sem abrir computador. Na correria, é só tirar o celular do bolso e mandar uma mensagem ou um áudio: o Apex cadastra, calcula, monta e te devolve pronto. Nada é salvo sem você aprovar.</p>
      <ul class="checks">
        <li>Cadastra alunos por mensagem</li>
        <li>Calcula o percentual de gordura a partir das medidas e dobras</li>
        <li>Faz a avaliação postural com 4 fotos</li>
        <li>Monta treino e dieta e te manda o PDF</li>
        <li>Compara fotos de antes e depois</li>
        <li>Lança pagamentos por áudio e mostra quem está devendo</li>
      </ul>
      <a href="#planos" class="btn wa-cta" style="margin-top:30px">Quero meu assessor Apex</a>
    </div>
    <div class="iphone rv" aria-label="Exemplo de conversa com o assessor Apex no WhatsApp">
      <div class="ios">
        <div class="ios-status">
          <span>9:41</span>
          <span class="ios-island"></span>
          <span class="ios-icons">
            <svg viewBox="0 0 18 12" fill="currentColor"><rect x="0" y="8" width="3" height="4" rx="1"/><rect x="5" y="5.5" width="3" height="6.5" rx="1"/><rect x="10" y="3" width="3" height="9" rx="1"/><rect x="15" y="0" width="3" height="12" rx="1"/></svg>
            <svg viewBox="0 0 16 12" fill="currentColor"><path d="M8 2.5c2.3 0 4.4.9 6 2.4l1.2-1.3A10.4 10.4 0 008 .7 10.4 10.4 0 00.8 3.6L2 4.9a8.5 8.5 0 016-2.4zm0 3.6c1.4 0 2.6.5 3.6 1.4l1.2-1.3A7 7 0 008 4.3a7 7 0 00-4.8 1.9l1.2 1.3c1-.9 2.2-1.4 3.6-1.4zm0 3.5c.5 0 1 .2 1.3.5L8 11.5 6.7 10.1c.3-.3.8-.5 1.3-.5z"/></svg>
            <svg viewBox="0 0 27 12" fill="none"><rect x=".5" y=".5" width="22" height="11" rx="3.2" stroke="currentColor" opacity=".4"/><rect x="2" y="2" width="17" height="8" rx="2" fill="currentColor"/><path d="M24.5 4v4c.8-.3 1.3-1.1 1.3-2s-.5-1.7-1.3-2z" fill="currentColor" opacity=".45"/></svg>
          </span>
        </div>
        <div class="ios-head">
          <span class="ios-back"><svg viewBox="0 0 12 20" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M10 2L2 10l8 8"/></svg></span>
          <span class="ios-av"><img src="{{ asset('img/apex-a-branco.svg') }}" alt=""></span>
          <span class="ios-name"><b>Assessor Apex</b><small>online</small></span>
          <span class="ios-act">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><rect x="2" y="6" width="14" height="12" rx="3"/><path d="M16 10.5l5-3v9l-5-3z"/></svg>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M5 3h4l2 5-2.5 1.5a11 11 0 006 6L16 13l5 2v4a2 2 0 01-2 2A16 16 0 013 5a2 2 0 012-2z"/></svg>
          </span>
        </div>
        <div class="wa-chat">
          @php
            $tick = '<svg viewBox="0 0 16 11" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1 6l3 3 6-7M6 9l1 0 6-7"/></svg>';
            $pdf = fn ($n) => '<div class="wa-file"><i>PDF</i>' . $n . '</div>';
            $chat = [
              ['me', 'Monta um treino 3x na semana pro Lucas, iniciante, foco em hipertrofia', '09:12'],
              ['bot', 'Pronto! Treino A/B/C com 6 exercícios por dia, ajustado ao nível iniciante do Lucas. 💪<br><br>Quer que eu ajuste alguma coisa ou posso registrar?', '09:12'],
              ['me', 'Tira agachamento livre, ele tem dor no joelho', '09:13'],
              ['bot', 'Troquei por leg press 45° e cadeira extensora com carga moderada. ✅', '09:13'],
              ['me', 'Aprovar', '09:13'],
              ['bot', 'Registrado no perfil do Lucas. Aqui está o PDF 👇' . $pdf('Treino-Lucas.pdf'), '09:13'],
              ['me', 'Agora monta a dieta dele: 2.200 kcal, sem lactose', '09:15'],
              ['bot', 'Dieta pronta 🥗 5 refeições, 2.200 kcal e 160 g de proteína, tudo sem lactose.<br><br>Quer trocar algum alimento ou posso registrar?', '09:15'],
              ['me', 'Troca o jantar por algo mais rápido de fazer', '09:16'],
              ['bot', 'Troquei por omelete com legumes e arroz, pronto em 10 minutos, mesmas calorias. ✅', '09:16'],
              ['me', 'Aprovar', '09:16'],
              ['bot', 'Dieta registrada e já disponível na área do Lucas 👇' . $pdf('Dieta-Lucas.pdf'), '09:16'],
              ['audio', '', '18:40'],
              ['bot', 'Entendi: <strong>João Miguel</strong> pagou <strong>R$ 400 no Pix</strong>, mensalidade de dezembro. Posso dar baixa?', '18:40'],
              ['me', 'Pode', '18:41'],
              ['bot', 'Baixa feita ✅ O João Miguel está em dia.', '18:41'],
            ];
          @endphp
          <div class="wa-track">
            <span class="wa-day">Hoje</span>
            @foreach($chat as [$who, $html, $hora])
              @if($who === 'audio')
                <div class="wa-msg me wa-audio"><span class="wa-play"></span><span class="wa-wave">@for($k = 0; $k < 16; $k++)<i></i>@endfor</span><span class="wa-dur">0:06</span><span class="t">{{ $hora }} {!! $tick !!}</span></div>
              @else
                <div class="wa-msg {{ $who }}">{!! $html !!}<span class="t">{{ $hora }} @if($who === 'me'){!! $tick !!}@endif</span></div>
              @endif
            @endforeach
          </div>
        </div>
        <div class="ios-input">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
          <span></span>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><rect x="3" y="6" width="18" height="14" rx="3"/><circle cx="12" cy="13" r="3.5"/><path d="M8 6l1.5-2h5L16 6"/></svg>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11a6.5 6.5 0 0013 0M12 17.5V21"/></svg>
        </div>
        <span class="ios-home"></span>
      </div>
    </div>
  </div>
</section>

<!-- Área do aluno -->
<section id="aluno">
  <div class="wrap">
    <div class="center rv">
      <span class="eyebrow">Para o seu aluno</span>
      <h2 class="title">Seu aluno com tudo <span class="grad">na palma da mão</span></h2>
      <p class="lead">Ele acessa pelo celular ou pelo computador, direto no navegador, sem instalar nada. E vê a sua marca de profissional organizado.</p>
    </div>
    <div class="phones rv" style="margin-top:56px">
      <figure><div class="phone"><img src="{{ asset('img/landing/app-inicio.webp') . '?v=2' }}" alt="Tela inicial do aluno" width="620" height="1341" loading="lazy"></div><figcaption>Treino e dieta do dia</figcaption></figure>
      <figure><div class="phone"><img src="{{ asset('img/landing/app-treino.webp') }}" alt="Treino do aluno com séries e descanso" width="620" height="1341" loading="lazy"></div><figcaption>Séries, cargas e descanso</figcaption></figure>
      <figure><div class="phone"><img src="{{ asset('img/landing/app-evolucao.webp') }}" alt="Evolução do aluno" width="620" height="1341" loading="lazy"></div><figcaption>Evolução com fotos e medidas</figcaption></figure>
    </div>
  </div>
</section>

<!-- Apex Pay -->
<section id="apex-pay" class="soft">
  <div class="wrap">
    <div class="pay-top">
      <div class="rv">
        <span class="eyebrow">Apex Pay</span>
        <h2 class="title">Você define a cobrança. O Apex <span class="grad">cobra por você</span>.</h2>
        <p class="lead">Seu aluno paga a mensalidade pelo app, no cartão ou no Pix, e o dinheiro cai na sua carteira. Sem ser chato e cobrar ninguém no WhatsApp, sem planilha.</p>
      </div>
      <div class="ap-stage rv" aria-label="Carteira do Apex Pay no celular, com saldo disponível e mensalidades recebidas">
        <span class="ap-glow a"></span><span class="ap-glow b"></span>
        <svg width="0" height="0" style="position:absolute" aria-hidden="true">
          <defs>
            <linearGradient id="ap-gn" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#a7f3d0"/><stop offset=".5" stop-color="#34d399"/><stop offset="1" stop-color="#059669"/></linearGradient>
            <linearGradient id="ap-gk" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fef3c7"/><stop offset=".45" stop-color="#fbbf24"/><stop offset="1" stop-color="#d97706"/></linearGradient>
            <symbol id="ap-n" viewBox="0 0 118 58">
              <rect x="1" y="1" width="116" height="56" rx="7" fill="url(#ap-gn)"/>
              <rect x="6" y="6" width="106" height="46" rx="4" fill="none" stroke="#065f46" stroke-opacity=".45" stroke-width="1.4"/>
              <path d="M12 40c14-14 26 8 40-6M66 24c14-12 26 8 40-6" fill="none" stroke="#ecfdf5" stroke-opacity=".5" stroke-width="1.2"/>
              <circle cx="59" cy="29" r="16" fill="#ecfdf5" fill-opacity=".85"/><circle cx="59" cy="29" r="16" fill="none" stroke="#065f46" stroke-opacity=".5" stroke-width="1.3"/>
              <text x="59" y="35" text-anchor="middle" font-size="16" font-weight="900" fill="#065f46" font-family="inherit">R$</text>
              <circle cx="17" cy="17" r="4" fill="#065f46" fill-opacity=".4"/><circle cx="101" cy="41" r="4" fill="#065f46" fill-opacity=".4"/>
            </symbol>
            <symbol id="ap-k" viewBox="0 0 44 44">
              <circle cx="22" cy="23.5" r="20" fill="#92400e"/><circle cx="22" cy="21.5" r="20" fill="url(#ap-gk)"/>
              <circle cx="22" cy="21.5" r="15" fill="none" stroke="#b45309" stroke-opacity=".6" stroke-width="1.5"/>
              <text x="22" y="27" text-anchor="middle" font-size="14" font-weight="900" fill="#92400e" font-family="inherit">R$</text>
            </symbol>
          </defs>
        </svg>
        <div class="ap-money" aria-hidden="true">
          @foreach([
            ['n', 'left:4%;top:58%', -18, 0], ['n', 'right:3%;top:8%', 16, -2], ['n', 'right:6%;top:48%', -14, -3.5],
            ['k', 'left:22%;top:40%', -10, -1.5], ['k', 'right:24%;top:30%', 12, -2.6], ['k', 'left:46%;top:2%', 8, -4], ['k', 'left:8%;top:84%', 14, -.8],
          ] as [$kind, $pos, $turn, $delay])
            <svg class="{{ $kind }}" viewBox="{{ $kind === 'n' ? '0 0 118 58' : '0 0 44 44' }}" style="{{ $pos }};--r:{{ $turn }}deg;animation-delay:{{ $delay }}s"><use href="#ap-{{ $kind }}"/></svg>
          @endforeach
        </div>
        <div class="ap-phone" aria-hidden="true">
          <div class="ap-pay">
            <div class="ap-pay-top">Apex Pay</div>
            <div class="ap-bal"><small>Saldo disponível</small><b>R$ 4.870,00</b><span>Sacar</span></div>
            @foreach([['B', 'Bia', 'Cartão', '250,00'], ['R', 'Rafael', 'Pix', '180,00'], ['C', 'Camila', 'Cartão', '320,00']] as [$ini, $nome, $forma, $valor])
              <div class="ap-row"><i>{{ $ini }}</i><span>{{ $nome }}<small>{{ $forma }}</small></span><b>+ R$ {{ $valor }}</b></div>
            @endforeach
          </div>
        </div>
        <div class="ap-chip c0" aria-hidden="true"><span>💳</span><div><b>Mensalidade paga</b><small>Bia · R$ 250,00</small></div></div>
        <div class="ap-chip c1" aria-hidden="true"><span>💸</span><div><b>Saque enviado</b><small>R$ 1.200,00 na sua conta</small></div></div>
      </div>
    </div>
    <div class="pay-grid rv">
      <div class="pay-card">
        <span class="pay-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="5" width="19" height="14" rx="3"/><path d="M2.5 10h19M6.5 15h4"/></svg></span>
        <h3>Recorrência no cartão ou Pix</h3>
        <p>O aluno cadastra uma vez e todo mês é cobrado sozinho, como uma assinatura. Não consome o limite inteiro do cartão.</p>
      </div>
      <div class="pay-card">
        <span class="pay-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.7 2.7L16.5 9.5"/></svg></span>
        <h3>Baixa automática</h3>
        <p>Pagou, o treino libera na hora. Atrasou, o treino trava no dia que você definiu. Você não precisa conferir comprovante.</p>
      </div>
      <div class="pay-card">
        <span class="pay-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V5.5A1.5 1.5 0 0017.5 4H5a2 2 0 00-2 2v12a2 2 0 002 2h14a2 2 0 002-2v-9a2 2 0 00-2-2H5"/><path d="M16.5 13.5h.01"/></svg></span>
        <h3>Sua carteira, suas regras</h3>
        <p>Veja o que já está disponível e o que vai entrar. Saque quando quiser, ou antecipe o cartão se precisar do dinheiro antes.</p>
      </div>
    </div>
    <div class="pay-cta rv"><a href="#planos" class="btn btn-main">Quero receber pelo Apex</a></div>
  </div>
</section>

<!-- Vem de outro app -->
<section id="migrar" style="padding-top:20px">
  <div class="wrap">
    <div class="import-box rv">
      <div>
        <span class="eyebrow" style="color:#0d9488">Já usa outro aplicativo?</span>
        <h2 class="title">Troque de app <span class="grad">sem recomeçar do zero</span></h2>
        <p class="lead">Veio do MFit, do Tecnofit, de uma planilha ou de fichas de papel? Traga seus alunos, treinos e avaliações para o ApexPro.</p>
        <div class="chips"><span class="chip">Planilha Excel</span><span class="chip">PDF</span><span class="chip">Foto da ficha</span><span class="chip">Print da tela</span></div>
      </div>
      <ol class="steps">
        <li>Exporte ou fotografe os dados do app antigo</li>
        <li>Envie em Importações, no seu painel</li>
        <li>Confira na tela de revisão e salve</li>
      </ol>
    </div>
  </div>
</section>

<!-- Comparação -->
<section id="comparar" class="soft">
  <div class="wrap">
    <div class="center rv">
      <span class="eyebrow">Compare</span>
      <h2 class="title">Por que o <span class="grad">ApexPro</span></h2>
    </div>
    <div class="cmp rv">
      <table>
        <thead>
          <tr><th></th><th>Planilha + WhatsApp</th><th>Outros apps</th><th class="us">ApexPro</th></tr>
        </thead>
        <tbody>
          @php
            $rows = [
              ['Treino e dieta manual e por IA', 'no', 'mid', 'yes'],
              ['Assessor que trabalha pelo WhatsApp', 'no', 'no', 'yes'],
              ['Avaliação postural por foto, manual e por IA', 'no', 'mid', 'yes'],
              ['% de gordura e evolução automáticas', 'no', 'yes', 'yes'],
              ['Financeiro e lembrete de cobrança', 'no', 'mid', 'yes'],
              ['Alunos ilimitados no mesmo preço', 'yes', 'mid', 'yes'],
              ['Importação de outro app por PDF ou foto', '—', 'no', 'yes'],
            ];
          @endphp
          @foreach($rows as $r)
            <tr>
              <td>{{ $r[0] }}</td>
              @foreach([1, 2, 3] as $c)
                <td class="{{ $c === 3 ? 'us' : '' }}">
                  @if($r[$c] === 'yes')<span class="yes" aria-label="Sim">{!! $check !!}</span>
                  @elseif($r[$c] === 'no')<span class="no" aria-label="Não">{!! $cross !!}</span>
                  @elseif($r[$c] === 'mid')<span class="mid">Depende</span>
                  @else <span style="color:#77728a">—</span>
                  @endif
                </td>
              @endforeach
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <p class="cmp-note">"Depende" quer dizer que alguns aplicativos oferecem, geralmente em planos mais caros ou com limite de alunos.</p>
  </div>
</section>

<!-- Depoimentos -->
<section id="depoimentos">
  <div class="wrap">
    <div class="center rv">
      <span class="eyebrow">Quem usa</span>
      <h2 class="title">O que os personais <span class="grad">estão dizendo</span></h2>
    </div>
    @php
      $depoimentos = [
        ['nome' => 'Guilherme', 'papel' => 'Personal trainer', 'texto' => 'Dei uma mexida a mais hoje e… muito top! Curti demais, tenho até que te parabenizar: muito completo e simples de mexer. Tudo bem detalhado, as partes das avaliações e do financeiro… muito top.'],
        ['nome' => 'Jardel', 'papel' => 'Personal trainer', 'texto' => 'Cara, muito prático! Uma IA inteligente que economiza muito tempo. Parabéns, muito prático em tudo. Até agora, sensacional.'],
      ];
    @endphp
    <div class="depo-grid rv">
      @foreach($depoimentos as $d)
        <figure class="depo">
          <div class="depo-stars" aria-label="5 estrelas">★★★★★</div>
          <blockquote class="depo-text">{{ $d['texto'] }}</blockquote>
          <figcaption class="depo-who">
            <span class="depo-av">{{ mb_substr($d['nome'], 0, 1) }}</span>
            <span><span class="depo-name">{{ $d['nome'] }}</span><br><span class="depo-role">{{ $d['papel'] }}</span></span>
            <span class="depo-src"><svg width="14" height="14" viewBox="0 0 24 24" fill="#25d366"><path d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2z"/></svg>Mensagem no WhatsApp</span>
          </figcaption>
        </figure>
      @endforeach
    </div>
  </div>
</section>

<!-- Escala -->
<section class="scale">
  <div class="wrap">
    <div class="scale-box rv">
      <h2>Você que atendia poucos alunos online…</h2>
      <div class="scale-nums"><span class="a">30</span><span class="arr">→</span><span class="b">1.000</span></div>
      <p>Mesmo tempo. Mais alunos. Muito mais dinheiro.<br>O ApexPro tira o limite dos seus atendimentos.</p>
    </div>
  </div>
</section>

<!-- Planos -->
<section id="planos" class="dark plans-sec">
  <div class="wrap">
    <div class="center rv">
      <span class="eyebrow">Planos</span>
      <h2 class="title">Um plano só, <span class="grad">tudo liberado</span></h2>
      <p class="lead">Todas as funções e alunos ilimitados. Escolha pagar por mês ou por ano.</p>
      @if($mensal && $anual)
        <div class="bill" role="group" aria-label="Forma de pagamento">
          <button type="button" data-bill="mensal" aria-pressed="false">Mensal</button>
          <button type="button" data-bill="anual" aria-pressed="true">Anual <em>2 meses grátis</em></button>
        </div>
      @endif
    </div>

    <div class="price-card rv">
      <div class="price-left">
        <span class="price-tag" id="pTag">{{ $anual ? 'Melhor custo-benefício' : 'Plano ApexPro' }}</span>
        <div class="price-name" id="pName">ApexPro {{ $anual ? 'Anual' : 'Mensal' }}</div>
        <div class="price-val">
          <small>R$</small>
          <b id="pVal">{{ $anual ? $anualMes : $brl($mensal['price'] ?? 0) }}</b>
          <span>/mês</span>
        </div>
        <div class="price-sub" id="pSub">
          @if($anual)
            R$ {{ $brl($anual['price']) }}/ano, em uma cobrança só. @if($economia)Você economiza <strong>R$ {{ $economia }}</strong>.@endif
          @else
            Cobrado todo mês. Cancele quando quiser.
          @endif
        </div>
        @php $firstPlan = $anual ? 'plan_anual' : 'plan_mensal'; @endphp
        <a href="{{ route('plans.checkout', [$firstPlan] + $ckq) }}" class="btn btn-main btn-plan" id="pBtn">
          {{ $trialDays > 0 ? "Começar {$trialDays} dias grátis" : 'Assinar agora' }}
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
        <div class="price-fine">
          @if($trialDays > 0)
            {{ $trialDays }} dias grátis no cartão de crédito · também aceita Pix
          @else
            Cartão de crédito ou Pix
          @endif
        </div>
      </div>
      <div class="price-right">
        <h4>Tudo incluso</h4>
        <ul class="checks">
          @foreach($features as $f)<li>{{ $f }}</li>@endforeach
        </ul>
      </div>
    </div>
  </div>
</section>

<!-- Garantia -->
<section style="padding-top:20px">
  <div class="wrap">
    <div class="guarantee rv">
      <div class="seal"><div><b>7</b><span>dias de<br>garantia</span></div></div>
      <div>
        <h3>Assine sem fidelidade e sem risco.</h3>
        <p>Se nos primeiros 7 dias você não gostar, por qualquer motivo, devolvemos seu dinheiro. Sem burocracia e sem perguntas. Depois disso, você cancela quando quiser, direto pela plataforma.</p>
      </div>
    </div>
  </div>
</section>

<!-- Dúvidas -->
<section id="duvidas" class="soft">
  <div class="wrap">
    <div class="center rv">
      <span class="eyebrow">Dúvidas</span>
      <h2 class="title">Perguntas <span class="grad">frequentes</span></h2>
    </div>
    @php
      $faq = [
        ['Preciso ser expert em tecnologia?', 'Não. O ApexPro foi feito para ser simples. Em poucos minutos você já usa todas as funções sem nenhum conhecimento técnico.'],
        ['Serve para atendimento presencial e online?', 'Sim. O ApexPro foi criado para o personal trainer que atende na academia, online ou nos dois. Treinos, avaliações, área do aluno e financeiro funcionam do mesmo jeito.'],
        ['Quantos alunos posso cadastrar?', 'Quantos quiser. Não existe limite de alunos, seja no pagamento mensal ou anual.'],
        ['Já uso outro aplicativo. Consigo trazer meus alunos?', 'Sim. Em Importações você envia a planilha, o PDF ou a foto das fichas, e o ApexPro monta os cadastros, treinos e avaliações. Antes de salvar, você confere tudo numa tela de revisão.'],
        ['Como funciona o assessor Apex no WhatsApp?', 'Depois da assinatura, você toca em "Chame seu assessor Apex no WhatsApp" e já pode conversar. Ele reconhece você pelo número cadastrado e faz pelo WhatsApp o mesmo que o painel: cadastro de alunos, medidas, avaliação postural, treino, dieta, fotos e financeiro. Tudo o que a IA monta fica como rascunho até você responder "aprovar".'],
        ['Existe limite de uso da IA?', 'Sim, um limite justo: 20 análises de IA por dia e 80 por semana, somando painel e WhatsApp. É bem mais do que um personal usa na rotina. O dia renova à meia-noite e a semana, na segunda-feira. Cadastros, medidas e financeiro não contam e são sempre liberados.'],
        ['Se eu atingir o limite da IA, posso continuar trabalhando?', 'Sim. O limite vale só para a geração com IA. Você continua montando treinos e dietas manualmente, cadastrando alunos, lançando medidas e controlando o financeiro, sem nenhuma trava.'],
        ['Posso montar treinos e dietas manualmente também?', 'Sim. Você escolhe os exercícios, séries, cargas, refeições e alimentos do seu jeito. O aluno recebe da mesma forma na área dele, com PDF incluso.'],
        ['Como funciona a IA do ApexPro?', 'Você insere a avaliação física do aluno, sobe as fotos e define como quer trabalhar. A IA analisa os dados e monta o protocolo seguindo as suas orientações, até 10x mais rápido, levando em conta as correções posturais e os objetivos do aluno. Antes de enviar, você revisa e ajusta tudo do seu jeito.'],
        ['Posso cancelar quando quiser?', 'Sim. Não há fidelidade nem multa. Você cancela a qualquer momento direto pela plataforma.'],
      ];
    @endphp
    <div class="faq">
      @foreach($faq as [$q, $a])
        <details class="rv"><summary>{{ $q }}</summary><div class="ans">{{ $a }}</div></details>
      @endforeach
    </div>
  </div>
</section>

<!-- CTA final -->
<section class="final dark">
  <div class="wrap rv">
    <p class="pre">Você não quer só ter o fim de semana livre.</p>
    <h2>Você quer faturar mais.<br><span class="grad">Atender mais alunos.</span><br>E manter a qualidade<br>em todos os atendimentos.</h2>
    <p class="sub">O ApexPro é a plataforma que torna isso possível para o personal trainer.</p>
    <a href="#planos" class="btn btn-main">Quero melhorar meus atendimentos</a>
  </div>
</section>

<footer>
  <div class="wrap">
    <div class="brand"><span class="mark"><img src="{{ asset('img/apex-a-branco.svg') }}" alt=""></span><span>Apex<span class="pro">Pro</span></span></div>
    <nav><a href="#planos">Planos</a><a href="#duvidas">Dúvidas</a><a href="{{ route('login.entry') }}">Entrar</a></nav>
    <div>&copy; {{ date('Y') }} ApexPro. Todos os direitos reservados.</div>
  </div>
</footer>

<!-- Barra fixa no celular -->
<div class="mbar" id="mbar">
  <div>
    <b>{{ $anual ? "R$ {$anualMes}/mês" : 'R$ ' . $brl($mensal['price'] ?? 0) . '/mês' }}</b>
    <small>{{ $trialDays > 0 ? "{$trialDays} dias grátis no cartão" : 'Alunos ilimitados' }}</small>
  </div>
  <a href="#planos" class="btn btn-main">Começar</a>
</div>

<script>
(function () {
  // Navegação fica sólida ao rolar; barra do celular aparece depois do topo
  var nav = document.getElementById('nav'), mbar = document.getElementById('mbar');
  var planos = document.getElementById('planos');
  function onScroll() {
    var y = window.scrollY;
    nav.classList.toggle('solid', y > 20);
    var r = planos.getBoundingClientRect();
    var noPreco = r.top < window.innerHeight && r.bottom > 0;
    mbar.classList.toggle('show', y > 600 && !noPreco);
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // Entrada suave (sem esconder nada se o navegador não suportar)
  var els = document.querySelectorAll('.rv');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0 });
    els.forEach(function (el) { io.observe(el); });
  } else {
    els.forEach(function (el) { el.classList.add('in'); });
  }

  // Abas do "Como funciona"
  var tabs = Array.prototype.slice.call(document.querySelectorAll('.tour-tab'));
  function selectTab(tab) {
    tabs.forEach(function (t) {
      var on = t === tab;
      t.setAttribute('aria-selected', on ? 'true' : 'false');
      t.tabIndex = on ? 0 : -1;
      document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
    });
  }
  tabs.forEach(function (t, i) {
    t.addEventListener('click', function () { selectTab(t); });
    t.addEventListener('keydown', function (e) {
      var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
      if (!d) return;
      var n = tabs[(i + d + tabs.length) % tabs.length]; selectTab(n); n.focus();
    });
  });

  // Mensal / Anual
  @if($mensal && $anual)
  var planData = {
    mensal: {
      tag: 'Plano ApexPro', name: 'ApexPro Mensal', val: @json($brl($mensal['price'])),
      sub: 'Cobrado todo mês. Cancele quando quiser.',
      href: @json(route('plans.checkout', ['plan_mensal'] + $ckq)),
      bar: @json('R$ ' . $brl($mensal['price']) . '/mês')
    },
    anual: {
      tag: 'Melhor custo-benefício', name: 'ApexPro Anual', val: @json($anualMes),
      sub: @json('R$ ' . $brl($anual['price']) . '/ano, em uma cobrança só. ' . ($economia ? 'Você economiza <strong>R$ ' . $economia . '</strong>.' : '')),
      href: @json(route('plans.checkout', ['plan_anual'] + $ckq)),
      bar: @json('R$ ' . $anualMes . '/mês')
    }
  };
  var billBtns = document.querySelectorAll('[data-bill]');
  billBtns.forEach(function (b) {
    b.addEventListener('click', function () {
      var p = planData[b.dataset.bill];
      billBtns.forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
      document.getElementById('pTag').textContent = p.tag;
      document.getElementById('pName').textContent = p.name;
      document.getElementById('pVal').textContent = p.val;
      document.getElementById('pSub').innerHTML = p.sub;
      document.getElementById('pBtn').href = p.href;
      mbar.querySelector('b').textContent = p.bar;
    });
  });
  @endif

  // Meta Pixel — InitiateCheckout ao clicar no botão de plano
  document.querySelectorAll('a.btn-plan').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (typeof fbq !== 'undefined') { fbq('track', 'InitiateCheckout'); }
    });
  });
})();
</script>
</body>
</html>
