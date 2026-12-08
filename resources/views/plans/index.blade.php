<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ApexPro — Escale sua consultoria online</title>
<link rel="icon" href="{{ asset('favicon.ico') }}?v=2">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
  :root {
    --black: #000000;
    --purple: #7B2FBE;
    --blue: #1A73E8;
    --neon: #00E5FF;
    --card: #111111;
    --white: #FFFFFF;
    --gray: #AAAAAA;
    --gradient: linear-gradient(135deg, #7B2FBE, #1A73E8);
    --gradient-h: linear-gradient(90deg, #7B2FBE, #1A73E8);
  }

  * { margin: 0; padding: 0; box-sizing: border-box; }
  html { scroll-behavior: smooth; }

  body {
    background: var(--black);
    color: var(--white);
    font-family: 'Montserrat', sans-serif;
    overflow-x: hidden;
  }

  body::before {
    content: '';
    position: fixed;
    inset: 0;
    background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.04'/%3E%3C/svg%3E");
    pointer-events: none;
    z-index: 1000;
    opacity: 0.4;
  }

  /* ── NAVBAR ── */
  nav {
    position: fixed;
    top: 0; left: 0; right: 0;
    z-index: 999;
    padding: 20px 60px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: rgba(0,0,0,0.7);
    backdrop-filter: blur(20px);
    border-bottom: 1px solid rgba(123,47,190,0.2);
  }

  .logo { display: flex; align-items: center; gap: 10px; }
  .logo img { width: 40px; height: 40px; border-radius: 10px; }
  .logo span {
    font-family: 'Montserrat', sans-serif;
    font-size: 22px;
    font-weight: 900;
    background: var(--gradient-h);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    letter-spacing: 2px;
  }

  .nav-cta {
    background: var(--gradient-h);
    color: white;
    border: none;
    padding: 12px 28px;
    border-radius: 50px;
    font-family: 'Montserrat', sans-serif;
    font-weight: 700;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.3s;
    box-shadow: 0 0 20px rgba(123,47,190,0.4);
    text-decoration: none;
    display: inline-block;
  }
  .nav-cta:hover {
    transform: translateY(-2px);
    box-shadow: 0 0 40px rgba(123,47,190,0.7);
    color: white;
  }

  /* ── HERO ── */
  #hero {
    position: relative;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    overflow: hidden;
    padding: 120px 40px 80px;
  }

  .hero-bg {
    position: absolute;
    inset: 0;
    background:
      radial-gradient(ellipse at 20% 50%, rgba(123,47,190,0.3) 0%, transparent 60%),
      radial-gradient(ellipse at 80% 50%, rgba(26,115,232,0.3) 0%, transparent 60%),
      radial-gradient(ellipse at 50% 100%, rgba(0,229,255,0.1) 0%, transparent 50%),
      linear-gradient(180deg, #000 0%, #0a0010 50%, #000 100%);
  }

  .hero-grid {
    position: absolute;
    inset: 0;
    background-image:
      linear-gradient(rgba(123,47,190,0.08) 1px, transparent 1px),
      linear-gradient(90deg, rgba(123,47,190,0.08) 1px, transparent 1px);
    background-size: 60px 60px;
    mask-image: radial-gradient(ellipse at center, black 30%, transparent 80%);
  }

  .hero-content { position: relative; z-index: 2; max-width: 900px; }

  .hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(123,47,190,0.15);
    border: 1px solid rgba(123,47,190,0.4);
    border-radius: 50px;
    padding: 8px 20px;
    font-size: 13px;
    font-weight: 600;
    color: var(--neon);
    margin-bottom: 32px;
    letter-spacing: 1px;
    text-transform: uppercase;
  }

  .hero-badge::before {
    content: '';
    width: 8px; height: 8px;
    background: var(--neon);
    border-radius: 50%;
    animation: pulse 2s infinite;
  }

  @keyframes pulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.5; transform: scale(1.3); }
  }

  .hero-title {
    font-size: clamp(42px, 6vw, 72px);
    font-weight: 900;
    line-height: 1.1;
    margin-bottom: 24px;
    letter-spacing: -1px;
  }

  .hero-title span {
    background: var(--gradient-h);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
  }

  .hero-sub {
    font-size: clamp(16px, 2vw, 22px);
    font-weight: 400;
    color: var(--gray);
    line-height: 1.7;
    margin-bottom: 48px;
    max-width: 650px;
    margin-left: auto;
    margin-right: auto;
  }

  .hero-sub strong { color: var(--neon); font-weight: 700; }

  .btn-primary {
    background: var(--gradient-h);
    color: white;
    border: none;
    padding: 20px 48px;
    border-radius: 50px;
    font-family: 'Montserrat', sans-serif;
    font-weight: 800;
    font-size: 17px;
    cursor: pointer;
    transition: all 0.3s;
    box-shadow: 0 0 40px rgba(123,47,190,0.5), 0 0 80px rgba(123,47,190,0.2);
    text-decoration: none;
    display: inline-block;
    letter-spacing: 0.5px;
  }

  .btn-primary:hover {
    transform: translateY(-3px) scale(1.02);
    box-shadow: 0 0 60px rgba(123,47,190,0.8), 0 0 120px rgba(123,47,190,0.3);
    color: white;
  }

  .hero-stats {
    display: flex;
    justify-content: center;
    gap: 60px;
    margin-top: 72px;
    padding-top: 48px;
    border-top: 1px solid rgba(255,255,255,0.07);
  }

  .stat-item { text-align: center; }

  .stat-number {
    font-size: 36px;
    font-weight: 900;
    background: var(--gradient-h);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    display: block;
  }

  .stat-label {
    font-size: 13px;
    color: var(--gray);
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 1px;
  }

  /* ── SECTIONS COMMON ── */
  section { padding: 100px 60px; position: relative; }

  .section-label {
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 3px;
    text-transform: uppercase;
    color: var(--neon);
    margin-bottom: 16px;
    display: block;
  }

  .section-title {
    font-size: clamp(32px, 4vw, 52px);
    font-weight: 800;
    line-height: 1.15;
    margin-bottom: 20px;
  }

  .section-title span {
    background: var(--gradient-h);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
  }

  .container { max-width: 1100px; margin: 0 auto; }

  /* ── PAIN ── */
  #pain {
    background: var(--black);
    border-top: 1px solid rgba(255,255,255,0.05);
  }

  .pain-inner {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 80px;
    align-items: center;
  }

  .pain-text .section-title { margin-bottom: 32px; }

  .pain-list { list-style: none; display: flex; flex-direction: column; gap: 20px; }

  .pain-list li {
    display: flex;
    align-items: flex-start;
    gap: 16px;
    font-size: 16px;
    color: var(--gray);
    line-height: 1.6;
  }

  .pain-list li::before {
    content: '✗';
    color: var(--purple);
    font-weight: 900;
    font-size: 18px;
    flex-shrink: 0;
    margin-top: 1px;
  }

  .pain-card {
    background: var(--card);
    border: 1px solid rgba(123,47,190,0.3);
    border-radius: 20px;
    padding: 40px;
    position: relative;
    overflow: hidden;
  }

  .pain-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 2px;
    background: var(--gradient-h);
  }

  .pain-highlight {
    display: inline-block;
    font-size: clamp(48px, 6vw, 80px);
    font-weight: 900;
    line-height: 1;
    color: white;
    margin-bottom: 8px;
  }

  .pain-card-text {
    font-size: 16px;
    color: var(--gray);
    line-height: 1.6;
    margin-bottom: 24px;
  }

  .pain-divider { height: 1px; background: rgba(255,255,255,0.07); margin: 24px 0; }

  /* ── FEATURES ── */
  #features { background: #050505; }

  .features-header { text-align: center; margin-bottom: 64px; }

  .features-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
  }

  .feature-card {
    background: var(--card);
    border-radius: 16px;
    padding: 36px 28px;
    position: relative;
    overflow: hidden;
    transition: all 0.3s;
    border: 1px solid rgba(255,255,255,0.05);
  }

  .feature-card::before {
    content: '';
    position: absolute;
    inset: 0;
    border-radius: 16px;
    padding: 1px;
    background: var(--gradient);
    -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
    -webkit-mask-composite: xor;
    mask-composite: exclude;
    opacity: 0;
    transition: opacity 0.3s;
  }

  .feature-card:hover::before { opacity: 1; }
  .feature-card:hover { transform: translateY(-4px); }

  .feature-icon { font-size: 36px; margin-bottom: 20px; display: block; }
  .feature-title { font-size: 17px; font-weight: 700; margin-bottom: 10px; color: white; }
  .feature-desc { font-size: 14px; color: var(--gray); line-height: 1.6; }

  /* ── SCALE ── */
  #scale {
    background: var(--gradient);
    text-align: center;
    position: relative;
    overflow: hidden;
  }

  #scale::before {
    content: '';
    position: absolute;
    inset: 0;
    background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Ccircle cx='30' cy='30' r='1'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
  }

  .scale-content { position: relative; z-index: 2; }

  .scale-numbers {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 40px;
    margin: 48px 0;
  }

  .scale-num {
    font-size: clamp(60px, 10vw, 120px);
    line-height: 1;
    color: white;
    font-weight: 900;
    text-shadow: 0 0 40px rgba(0,0,0,0.3);
  }

  .scale-num.before { opacity: 0.5; }
  .scale-arrow { font-size: clamp(40px, 6vw, 80px); color: white; opacity: 0.7; }

  .scale-label {
    font-size: clamp(16px, 2vw, 22px);
    font-weight: 400;
    color: rgba(255,255,255,0.85);
    line-height: 1.7;
    max-width: 600px;
    margin: 0 auto;
  }

  /* ── PRICING ── */
  #pricing { background: var(--black); }

  .pricing-header { text-align: center; margin-bottom: 64px; }

  .pricing-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 360px));
    justify-content: center;
    gap: 28px;
    align-items: start;
  }

  .pricing-card {
    background: var(--card);
    border-radius: 20px;
    padding: 40px 32px;
    position: relative;
    border: 1px solid rgba(255,255,255,0.07);
    transition: all 0.3s;
  }

  .pricing-card:hover { transform: translateY(-4px); }

  .pricing-card.featured {
    background: #130820;
    border: 1px solid rgba(123,47,190,0.5);
    transform: scale(1.05);
    box-shadow: 0 0 60px rgba(123,47,190,0.3), 0 0 120px rgba(123,47,190,0.1);
  }

  .pricing-card.featured:hover { transform: scale(1.05) translateY(-4px); }

  .featured-badge {
    position: absolute;
    top: -14px;
    left: 50%;
    transform: translateX(-50%);
    background: var(--gradient-h);
    color: white;
    font-size: 12px;
    font-weight: 800;
    padding: 6px 20px;
    border-radius: 50px;
    white-space: nowrap;
    letter-spacing: 0.5px;
  }

  .plan-icon { font-size: 32px; margin-bottom: 16px; display: block; }
  .plan-name { font-size: 22px; font-weight: 800; margin-bottom: 8px; }

  .plan-desc {
    font-size: 13px;
    color: var(--gray);
    margin-bottom: 28px;
    line-height: 1.5;
  }

  .plan-price { margin-bottom: 32px; }

  .price-from { font-size: 13px; color: var(--gray); display: block; margin-bottom: 4px; }

  .price-value {
    font-size: 48px;
    font-weight: 900;
    line-height: 1;
    background: var(--gradient-h);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
  }

  .price-period { font-size: 14px; color: var(--gray); }

  .plan-features {
    list-style: none;
    margin-bottom: 36px;
    display: flex;
    flex-direction: column;
    gap: 12px;
  }

  .plan-features li {
    font-size: 14px;
    color: var(--gray);
    display: flex;
    align-items: center;
    gap: 10px;
    line-height: 1.4;
  }

  .plan-features li::before {
    content: '✓';
    color: var(--neon);
    font-weight: 900;
    flex-shrink: 0;
  }

  .btn-plan {
    width: 100%;
    padding: 16px;
    border-radius: 12px;
    font-family: 'Montserrat', sans-serif;
    font-weight: 700;
    font-size: 15px;
    cursor: pointer;
    transition: all 0.3s;
    text-decoration: none;
    display: block;
    text-align: center;
    letter-spacing: 0.3px;
  }

  .btn-plan-outline {
    background: transparent;
    border: 1px solid rgba(123,47,190,0.5);
    color: white;
  }

  .btn-plan-outline:hover {
    background: rgba(123,47,190,0.15);
    border-color: var(--purple);
    transform: translateY(-2px);
    color: white;
  }

  .btn-plan-gradient {
    background: var(--gradient-h);
    border: none;
    color: white;
    box-shadow: 0 0 30px rgba(123,47,190,0.4);
  }

  .btn-plan-gradient:hover {
    transform: translateY(-2px);
    box-shadow: 0 0 50px rgba(123,47,190,0.7);
    color: white;
  }

  /* ── GUARANTEE ── */
  #guarantee {
    background: #050505;
    border-top: 1px solid rgba(255,255,255,0.05);
    border-bottom: 1px solid rgba(255,255,255,0.05);
    text-align: center;
  }

  .guarantee-inner { max-width: 700px; margin: 0 auto; }

  .guarantee-icon { font-size: 64px; margin-bottom: 24px; display: block; }

  .guarantee-title {
    font-size: clamp(24px, 3vw, 36px);
    font-weight: 800;
    line-height: 1.3;
    margin-bottom: 16px;
  }

  .guarantee-title span {
    background: var(--gradient-h);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
  }

  .guarantee-text { font-size: 17px; color: var(--gray); line-height: 1.7; }

  /* ── FAQ ── */
  #faq { background: var(--black); }

  .faq-header { text-align: center; margin-bottom: 64px; }

  .faq-list { max-width: 780px; margin: 0 auto; display: flex; flex-direction: column; gap: 12px; }

  .faq-item {
    background: var(--card);
    border-radius: 12px;
    overflow: hidden;
    border: 1px solid rgba(255,255,255,0.05);
    border-left: 3px solid var(--purple);
    transition: border-color 0.3s;
  }

  .faq-item:hover { border-left-color: var(--neon); }

  .faq-question {
    width: 100%;
    background: none;
    border: none;
    padding: 24px 28px;
    text-align: left;
    font-family: 'Montserrat', sans-serif;
    font-size: 16px;
    font-weight: 700;
    color: white;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
  }

  .faq-question::after {
    content: '+';
    font-size: 24px;
    color: var(--purple);
    flex-shrink: 0;
    transition: transform 0.3s;
  }

  .faq-item.open .faq-question::after { transform: rotate(45deg); color: var(--neon); }

  .faq-answer { max-height: 0; overflow: hidden; transition: max-height 0.3s ease; }
  .faq-item.open .faq-answer { max-height: 200px; }

  .faq-answer-inner { padding: 0 28px 24px; font-size: 15px; color: var(--gray); line-height: 1.7; }

  /* ── FINAL CTA ── */
  #cta-final {
    background: var(--gradient);
    text-align: center;
    position: relative;
    overflow: hidden;
    padding: 120px 60px;
  }

  #cta-final::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(ellipse at center bottom, rgba(0,0,0,0.4) 0%, transparent 70%);
  }

  .cta-content { position: relative; z-index: 2; max-width: 800px; margin: 0 auto; }
  .cta-pre { font-size: 18px; font-weight: 400; color: rgba(255,255,255,0.8); margin-bottom: 24px; line-height: 1.7; }

  .cta-title {
    font-size: clamp(32px, 5vw, 60px);
    font-weight: 900;
    line-height: 1.1;
    margin-bottom: 20px;
    letter-spacing: -1px;
  }

  .cta-sub { font-size: 18px; color: rgba(255,255,255,0.85); margin-bottom: 48px; line-height: 1.6; }

  .btn-white {
    background: white;
    color: var(--purple);
    border: none;
    padding: 20px 56px;
    border-radius: 50px;
    font-family: 'Montserrat', sans-serif;
    font-weight: 800;
    font-size: 17px;
    cursor: pointer;
    transition: all 0.3s;
    box-shadow: 0 0 40px rgba(0,0,0,0.2);
    text-decoration: none;
    display: inline-block;
  }

  .btn-white:hover {
    transform: translateY(-3px) scale(1.02);
    box-shadow: 0 0 60px rgba(0,0,0,0.3);
    color: var(--purple);
  }

  /* ── FOOTER ── */
  footer {
    background: #050505;
    padding: 40px 60px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-top: 1px solid rgba(255,255,255,0.05);
  }

  .footer-logo {
    font-size: 20px;
    font-weight: 900;
    background: var(--gradient-h);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    letter-spacing: 2px;
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .footer-logo img { width: 32px; height: 32px; border-radius: 8px; }
  .footer-text { font-size: 13px; color: var(--gray); }

  /* ── ANIMATIONS ── */
  .fade-up {
    opacity: 0;
    transform: translateY(30px);
    transition: opacity 0.7s ease, transform 0.7s ease;
  }

  .fade-up.visible { opacity: 1; transform: translateY(0); }

  /* ── ASSESSOR WHATSAPP ── */
  #assessor { background: #050505; border-top: 1px solid rgba(37,211,102,0.15); }
  .assessor-inner { display: grid; grid-template-columns: 1.1fr 0.9fr; gap: 64px; align-items: center; }
  #assessor .assessor-inner { align-items: start; }
  #assessor .assessor-text { position: sticky; top: 110px; }
  .assessor-lead { color: var(--gray); font-size: 18px; line-height: 1.7; margin: 20px 0 24px; }
  .assessor-list { list-style: none; display: grid; gap: 14px; }
  .assessor-list li { padding-left: 34px; position: relative; color: #ddd; font-size: 16px; line-height: 1.5; }
  .assessor-list li::before { content: '✓'; position: absolute; left: 0; top: -1px; width: 24px; height: 24px; border-radius: 50%; background: rgba(37,211,102,0.15); color: #25D366; font-weight: 800; font-size: 13px; display: flex; align-items: center; justify-content: center; }
  .assessor-list strong { color: #fff; }
  .wa-phone { background: #0b141a; border: 1px solid rgba(255,255,255,0.08); border-radius: 28px; overflow: hidden; box-shadow: 0 30px 80px rgba(37,211,102,0.12); max-width: 400px; justify-self: center; width: 100%; }
  .wa-head { display: flex; align-items: center; gap: 12px; background: #1f2c34; padding: 16px 18px; }
  .wa-avatar { width: 40px; height: 40px; border-radius: 50%; background: var(--gradient); display: flex; align-items: center; justify-content: center; font-weight: 800; }
  .wa-name { font-weight: 700; font-size: 15px; }
  .wa-status { font-size: 12px; color: #25D366; }
  .wa-chat { padding: 18px 14px 22px; display: flex; flex-direction: column; gap: 10px; }
  .wa-msg { max-width: 85%; padding: 10px 13px; border-radius: 12px; font-size: 14px; line-height: 1.5; }
  .wa-msg.me { align-self: flex-end; background: #005c4b; border-top-right-radius: 3px; }
  .wa-msg.bot { align-self: flex-start; background: #1f2c34; border-top-left-radius: 3px; }
  .wa-file { margin-top: 8px; background: rgba(255,255,255,0.06); border-radius: 8px; padding: 10px 12px; font-weight: 600; }

  .wa-audio { display: flex; align-items: center; gap: 10px; min-width: 210px; }
  .wa-play { font-size: 14px; }
  .wa-wave { display: flex; align-items: center; gap: 3px; flex: 1; height: 22px; }
  .wa-wave i { display: block; width: 3px; border-radius: 2px; background: rgba(255,255,255,0.75); }
  .wa-wave i:nth-child(3n+1) { height: 8px; } .wa-wave i:nth-child(3n+2) { height: 18px; } .wa-wave i:nth-child(3n) { height: 12px; }
  .wa-dur { font-size: 12px; opacity: 0.8; }

  /* ── AREA DO ALUNO ── */
  #aluno { background: #000; }
  .aluno-inner { grid-template-columns: 0.9fr 1.1fr; }
  .aluno-list li::before { background: rgba(0,229,255,0.12); color: var(--neon); }
  .st-phone { background: #0d0d12; border: 1px solid rgba(123,47,190,0.35); border-radius: 28px; padding: 22px 18px; max-width: 380px; width: 100%; justify-self: center; display: grid; gap: 12px; box-shadow: 0 30px 80px rgba(123,47,190,0.18); }
  .st-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px; }
  .st-hello { font-weight: 800; font-size: 18px; }
  .st-sub { color: var(--gray); font-size: 13px; margin-top: 2px; }
  .st-streak { background: rgba(255,140,0,0.12); color: #ffa94d; font-weight: 700; font-size: 13px; padding: 6px 12px; border-radius: 100px; }
  .st-card { background: #16161e; border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 14px 16px; }
  .st-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
  .st-ex-name { font-weight: 700; font-size: 15px; }
  .st-ex-meta { color: var(--gray); font-size: 13px; margin-top: 3px; }
  .st-video { margin-top: 10px; font-size: 13px; color: var(--neon); font-weight: 600; }
  .st-sets { display: flex; gap: 8px; margin-top: 12px; }
  .st-sets span { width: 34px; height: 34px; border-radius: 10px; background: rgba(255,255,255,0.06); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px; color: var(--gray); }
  .st-sets .done { background: rgba(37,211,102,0.15); color: #25D366; }
  .st-sets .now { background: var(--gradient); color: #fff; }
  .st-rest { text-align: center; background: var(--gradient); border-radius: 16px; padding: 14px; }
  .st-rest-time { font-family: monospace; font-size: 34px; font-weight: 900; line-height: 1; }
  .st-rest-label { font-size: 12px; opacity: 0.85; margin-top: 4px; }
  .st-bar { width: 90px; height: 8px; border-radius: 8px; background: rgba(255,255,255,0.08); overflow: hidden; flex-shrink: 0; }
  .st-bar span { display: block; height: 100%; background: #25D366; }
  .st-down { color: #25D366; font-weight: 800; font-size: 18px; }

  /* ── RESPONSIVE ── */
  @media (max-width: 768px) {
    .assessor-inner { grid-template-columns: 1fr; gap: 40px; }
    #assessor .assessor-text { position: static; }
    nav { padding: 16px 24px; }
    section { padding: 80px 24px; }
    .pain-inner { grid-template-columns: 1fr; gap: 40px; }
    .features-grid { grid-template-columns: 1fr; }
    .pricing-grid { grid-template-columns: 1fr; }
    .pricing-card.featured { transform: scale(1); }
    .scale-numbers { gap: 20px; }
    footer { flex-direction: column; gap: 16px; text-align: center; }
    .hero-stats { gap: 30px; flex-wrap: wrap; }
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
</head>
<body>

<!-- NAVBAR -->
<nav>
  <div class="logo">
    <img src="{{ asset('img/favicons/apple-touch-icon.png') }}?v=2" alt="ApexPro">
  </div>
  <a href="{{ route('login.entry') }}" class="nav-cta">LOGIN</a>
</nav>

<!-- HERO -->
<section id="hero">
  <div class="hero-bg"></div>
  <div class="hero-grid"></div>
  <div class="hero-content">
    <div class="hero-badge">Agora também no seu WhatsApp</div>
    <h1 class="hero-title">
      Escale sua consultoria online<br>
      <span>sem abrir mão da sua vida.</span>
    </h1>
    <p class="hero-sub">
      A plataforma com IA que monta o protocolo completo do seu aluno em <strong>40 segundos</strong>, com um <strong>assessor no seu WhatsApp</strong> que faz tudo por mensagem.
    </p>
    <a href="#pricing" class="btn-primary">Quero começar agora</a>
    <div class="hero-stats">
      <div class="stat-item">
        <span class="stat-number">40s</span>
        <span class="stat-label">Por protocolo</span>
      </div>
      <div class="stat-item">
        <span class="stat-number">∞</span>
        <span class="stat-label">Alunos ilimitados</span>
      </div>
      <div class="stat-item">
        <span class="stat-number">24h</span>
        <span class="stat-label">Assessor no WhatsApp</span>
      </div>
    </div>
  </div>
</section>

<!-- PAIN -->
<section id="pain">
  <div class="container">
    <div class="pain-inner">
      <div class="pain-text fade-up">
        <span class="section-label">A realidade do personal</span>
        <h2 class="section-title">Você reconhece <span>essa rotina?</span></h2>
        <ul class="pain-list">
          <li>Das 6h às 23h na academia, sem tempo para almoçar</li>
          <li>Final de semana perdido atualizando alunos de consultoria</li>
          <li>1 a 2 horas para montar 1 protocolo por aluno</li>
          <li>Família e amigos esperando enquanto você trabalha</li>
          <li>Renda travada porque seu tempo é limitado</li>
        </ul>
      </div>
      <div class="pain-card fade-up">
        <div class="pain-highlight">2h</div>
        <p class="pain-card-text">É quanto tempo você gasta hoje para montar 1 protocolo completo de consultoria.</p>
        <div class="pain-divider"></div>
        <div class="pain-highlight" style="font-size: clamp(32px,4vw,56px); color: #00E5FF;">10 alunos =</div>
        <p class="pain-card-text" style="margin-top: 8px;">fim de semana inteiro perdido. Toda semana. Todo mês.</p>
      </div>
    </div>
  </div>
</section>

<!-- ASSESSOR NO WHATSAPP -->
<section id="assessor">
  <div class="container">
    <div class="assessor-inner">
      <div class="assessor-text fade-up">
        <span class="section-label" style="color:#25D366;">Novo</span>
        <h2 class="section-title">Seu assessor Apex <span>no WhatsApp</span></h2>
        <p class="assessor-lead">Sem abrir computador. Na correria, é só tirar o celular do bolso e mandar uma mensagem ou um áudio: o Apex cadastra, calcula, monta e te devolve pronto. Nada é salvo sem você aprovar.</p>
        <ul class="assessor-list">
          <li><strong>Cadastra alunos</strong> por mensagem</li>
          <li><strong>Calcula o percentual de gordura</strong> a partir das medidas e dobras</li>
          <li><strong>Faz a avaliação postural</strong> com 4 fotos</li>
          <li><strong>Monta treino e dieta</strong> e te manda o PDF</li>
          <li><strong>Compara fotos</strong> de antes e depois</li>
          <li><strong>Lança pagamentos por áudio</strong> e mostra quem está devendo</li>
        </ul>
        <a href="#pricing" class="btn-primary" style="margin-top:32px;">Quero meu assessor Apex</a>
      </div>
      <div class="wa-phone fade-up" aria-label="Exemplo de conversa com o assessor Apex">
        <div class="wa-head">
          <div class="wa-avatar">A</div>
          <div><div class="wa-name">Assessor Apex</div><div class="wa-status">online</div></div>
        </div>
        <div class="wa-chat">
          <div class="wa-msg me">Monta um treino 3x na semana pro Lucas, iniciante, foco em hipertrofia</div>
          <div class="wa-msg bot">Pronto! Treino A/B/C com 6 exercícios por dia, ajustado ao nível iniciante do Lucas. 💪<br><br>Quer que eu ajuste alguma coisa ou posso registrar?</div>
          <div class="wa-msg me">Tira agachamento livre, ele tem dor no joelho</div>
          <div class="wa-msg bot">Troquei por leg press 45° e cadeira extensora com carga moderada. ✅</div>
          <div class="wa-msg me">Aprovar</div>
          <div class="wa-msg bot">Registrado no perfil do Lucas. Aqui está o PDF 👇<div class="wa-file">📄 Treino-Lucas.pdf</div></div>
          <div class="wa-msg me">Agora monta a dieta dele: 2.200 kcal, sem lactose</div>
          <div class="wa-msg bot">Dieta pronta 🥗 5 refeições, 2.200 kcal e 160 g de proteína, tudo sem lactose.<br><br>Quer trocar algum alimento ou posso registrar?</div>
          <div class="wa-msg me">Troca o jantar por algo mais rápido de fazer</div>
          <div class="wa-msg bot">Troquei por omelete com legumes e arroz, pronto em 10 minutos, mesmas calorias. ✅</div>
          <div class="wa-msg me">Aprovar</div>
          <div class="wa-msg bot">Dieta registrada e já disponível na área do Lucas 👇<div class="wa-file">📄 Dieta-Lucas.pdf</div></div>
          <div class="wa-msg me wa-audio"><span class="wa-play">▶</span><span class="wa-wave"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span><span class="wa-dur">0:06</span></div>
          <div class="wa-msg bot">Entendi: <strong>João Miguel</strong> pagou <strong>R$ 400 no Pix</strong>, mensalidade de dezembro. Posso dar baixa?</div>
          <div class="wa-msg me">Pode</div>
          <div class="wa-msg bot">Baixa feita ✅ O João Miguel está em dia.</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- FEATURES -->
<section id="features">
  <div class="container">
    <div class="features-header fade-up">
      <span class="section-label">Funcionalidades</span>
      <h2 class="section-title">A plataforma que <span>trabalha por você</span></h2>
      <p style="color: var(--gray); font-size: 18px; margin-top: 12px;">Tudo que você precisa para sua consultoria online em 1 lugar.</p>
    </div>
    <div class="features-grid">
      <div class="feature-card fade-up">
        <span class="feature-icon">🤖</span>
        <div class="feature-title">Treino e dieta prontos pela IA</div>
        <div class="feature-desc">Com a avaliação e as fotos, a IA monta o treino, a dieta e os corretivos posturais do aluno. Você revisa, ajusta o que quiser e aprova.</div>
      </div>
      <div class="feature-card fade-up">
        <span class="feature-icon">🧠</span>
        <div class="feature-title">Avaliação física e correção postural</div>
        <div class="feature-desc">Identifica músculos encurtados, alongados e correções posturais com precisão para cada aluno.</div>
      </div>
      <div class="feature-card fade-up">
        <span class="feature-icon">📸</span>
        <div class="feature-title">Comparativo antes e depois</div>
        <div class="feature-desc">Visualize a evolução do aluno com comparativos visuais, percentual de gordura e ganho muscular.</div>
      </div>
      <div class="feature-card fade-up">
        <span class="feature-icon">💰</span>
        <div class="feature-title">Gestão financeira completa</div>
        <div class="feature-desc">Controle quantos alunos estão pagando, previsão de faturamento e métricas do seu negócio.</div>
      </div>
      <div class="feature-card fade-up">
        <span class="feature-icon">📈</span>
        <div class="feature-title">Perfil e evolução de cada aluno</div>
        <div class="feature-desc">Histórico, anamnese, treinos e financeiro em um só lugar, com a evolução real de massa muscular, gordura e medidas.</div>
      </div>
      <div class="feature-card fade-up">
        <span class="feature-icon">💬</span>
        <div class="feature-title">Assessor Apex no WhatsApp</div>
        <div class="feature-desc">Peça treino, dieta, avaliação ou cobrança por mensagem. O Apex monta, você aprova e recebe o PDF na conversa.</div>
      </div>
    </div>
  </div>
</section>

<!-- AREA DO ALUNO -->
<section id="aluno">
  <div class="container">
    <div class="assessor-inner aluno-inner">
      <div class="st-phone fade-up" aria-label="Exemplo da área do aluno">
        <div class="st-top">
          <div>
            <div class="st-hello">Olá, Lucas 👋</div>
            <div class="st-sub">Treino do dia · Treino B</div>
          </div>
          <div class="st-streak">🔥 12 dias</div>
        </div>
        <div class="st-card">
          <div class="st-ex">
            <div class="st-ex-name">Leg press 45°</div>
            <div class="st-ex-meta">4 × 12 · 120 kg</div>
            <div class="st-video">▶ Ver vídeo demonstrativo</div>
          </div>
          <div class="st-sets">
            <span class="done">✓</span><span class="done">✓</span><span class="now">3</span><span>4</span>
          </div>
        </div>
        <div class="st-rest">
          <div class="st-rest-time">01:00</div>
          <div class="st-rest-label">Descanso · próxima série</div>
        </div>
        <div class="st-card st-row">
          <div><div class="st-ex-name">Dieta de hoje</div><div class="st-ex-meta">1.420 de 1.700 kcal</div></div>
          <div class="st-bar"><span style="width:84%"></span></div>
        </div>
        <div class="st-card st-row">
          <div><div class="st-ex-name">Sua evolução</div><div class="st-ex-meta">Gordura 18,4% → 15,1%</div></div>
          <div class="st-down">-3,3%</div>
        </div>
      </div>
      <div class="assessor-text fade-up">
        <span class="section-label">Para o seu aluno</span>
        <h2 class="section-title">Seu aluno com tudo <span>na palma da mão</span></h2>
        <p class="assessor-lead">Ele acessa pelo celular ou pelo computador, direto no navegador, sem precisar instalar nada. E vê a sua marca de profissional organizado.</p>
        <ul class="assessor-list aluno-list">
          <li><strong>Treino do dia</strong> com séries, cargas e vídeo de cada exercício</li>
          <li><strong>Cronômetro de descanso</strong> automático entre as séries</li>
          <li><strong>Dieta do dia</strong> sempre à mão</li>
          <li><strong>Sequência de treinos</strong> que motiva a não faltar</li>
          <li><strong>Evolução com fotos lado a lado</strong>, gordura e medidas</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<!-- SCALE -->
<section id="scale">
  <div class="scale-content fade-up">
    <span class="section-label" style="color: rgba(255,255,255,0.7);">O poder da escala</span>
    <h2 class="section-title" style="color: white;">Você que atendia <br>poucos alunos online…</h2>
    <div class="scale-numbers">
      <span class="scale-num before">30</span>
      <span class="scale-arrow">→</span>
      <span class="scale-num">1.000</span>
    </div>
    <p class="scale-label">Mesmo tempo. Mais alunos. Muito mais dinheiro.<br>A Apex elimina o limite da sua consultoria.</p>
  </div>
</section>

<!-- PRICING -->
<section id="pricing">
  <div class="container">
    <div class="pricing-header fade-up">
      <span class="section-label">Planos</span>
      <h2 class="section-title">Escolha seu <span>plano</span></h2>
      <p style="color: var(--gray); font-size: 18px; margin-top: 12px;">Um plano só, com todas as funções e alunos ilimitados. Pague por mês ou por ano.</p>
    </div>
    <div class="pricing-grid">
      @php
        $planIcons = ['🌱', '⚡', '🚀'];
        $planIndex = 0;
        $planKeys = array_keys($plans);
        $featuredKey = 'plan_anual';
      @endphp

      @foreach($plans as $planId => $plan)
        @php
          $isFeatured = $planId === $featuredKey;
          $icon = $planIcons[$planIndex] ?? '⭐';
          $planIndex++;
        @endphp

        <div class="pricing-card {{ $isFeatured ? 'featured' : '' }} fade-up">
          @if($isFeatured)
            <div class="featured-badge">⭐ Melhor custo-benefício</div>
          @endif

          <span class="plan-icon">{{ $icon }}</span>
          <div class="plan-name">{{ $plan['name'] }}</div>
          <div class="plan-desc">
            Para gerenciar <strong style="color: white;">{{ mb_strtolower($plan['students_label'] ?? 'alunos ilimitados') }}</strong> de consultoria.
          </div>

          <div class="plan-price">
            @if(!empty($plan['discount_percent']))
              <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px;">
                <span style="font-size:13px; color:rgba(255,255,255,0.4); text-decoration:line-through;">R$ {{ number_format($plan['original_price'], 2, ',', '.') }}</span>
                <span style="background:#ef4444; color:white; font-size:11px; font-weight:700; padding:2px 8px; border-radius:100px;">-{{ $plan['discount_percent'] }}%</span>
              </div>
            @else
              <span class="price-from">Tudo liberado</span>
            @endif
            <span class="price-value">R$ {{ number_format($plan['price'], 2, ',', '.') }}</span>
            <span class="price-period">{{ $plan['period_label'] ?? '/mês' }}</span>
          </div>

          <ul class="plan-features">
            @foreach($plan['features'] as $feature)
              <li>{{ $feature }}</li>
            @endforeach
          </ul>

          <a href="{{ route('plans.checkout', $planId) }}" class="btn-plan {{ $isFeatured ? 'btn-plan-gradient' : 'btn-plan-outline' }}">
            {{ $isFeatured ? 'Quero o ' . $plan['name'] : 'Começar agora' }}
          </a>
        </div>
      @endforeach
    </div>
  </div>
</section>

<!-- GUARANTEE -->
<section id="guarantee">
  <div class="guarantee-inner fade-up">
    <span class="guarantee-icon">🛡️</span>
    <h2 class="guarantee-title">Assine a <span>ApexPro</span> sem <span>fidelidade</span>.</h2>
    <p class="guarantee-text">Se não gostar por qualquer motivo, devolvemos seu dinheiro. Sem burocracia. Sem perguntas.</p>
  </div>
</section>

<!-- FAQ -->
<section id="faq">
  <div class="container">
    <div class="faq-header fade-up">
      <span class="section-label">Dúvidas</span>
      <h2 class="section-title">Perguntas <span>frequentes</span></h2>
    </div>
    <div class="faq-list">
      <div class="faq-item fade-up">
        <button class="faq-question" onclick="toggleFaq(this)">Preciso ser expert em tecnologia?</button>
        <div class="faq-answer"><div class="faq-answer-inner">Não. A Apex foi desenvolvida para ser simples e intuitiva. Em poucos minutos você já consegue usar todas as funcionalidades sem nenhum conhecimento técnico.</div></div>
      </div>
      <div class="faq-item fade-up">
        <button class="faq-question" onclick="toggleFaq(this)">Funciona para consultoria online?</button>
        <div class="faq-answer"><div class="faq-answer-inner">Sim! A Apex foi criada especificamente para personal trainers que trabalham com consultoria online. Todas as funcionalidades são pensadas para esse modelo de negócio.</div></div>
      </div>
      <div class="faq-item fade-up">
        <button class="faq-question" onclick="toggleFaq(this)">Quantos alunos posso cadastrar?</button>
        <div class="faq-answer"><div class="faq-answer-inner">Quantos quiser. Não existe limite de alunos, seja no pagamento mensal ou anual.</div></div>
      </div>
      <div class="faq-item fade-up">
        <button class="faq-question" onclick="toggleFaq(this)">Como funciona o assessor Apex no WhatsApp?</button>
        <div class="faq-answer"><div class="faq-answer-inner">Depois da assinatura, você toca em "Chame seu assessor Apex no WhatsApp" e já pode conversar. Ele reconhece você pelo número cadastrado e faz pelo WhatsApp o mesmo que o painel: cadastro de alunos, medidas, avaliação postural, treino, dieta, fotos e financeiro. Tudo o que a IA monta fica como rascunho até você responder "aprovar".</div></div>
      </div>
      <div class="faq-item fade-up">
        <button class="faq-question" onclick="toggleFaq(this)">Existe limite de uso da IA?</button>
        <div class="faq-answer"><div class="faq-answer-inner">Sim, um limite justo: 20 análises de IA por dia e 80 por semana, somando painel e WhatsApp. É bem mais do que um personal usa na rotina. O dia renova à meia-noite e a semana, na segunda-feira. Cadastros, medidas e financeiro não contam e são sempre liberados.</div></div>
      </div>
      <div class="faq-item fade-up">
        <button class="faq-question" onclick="toggleFaq(this)">Posso montar treinos e dietas manualmente também?</button>
        <div class="faq-answer"><div class="faq-answer-inner">Sim. Além da IA, a plataforma tem a opção de montar o treino e a dieta do seu jeito: você escolhe os exercícios, séries, cargas, refeições e alimentos. O aluno recebe da mesma forma na área dele, com PDF incluso.</div></div>
      </div>
      <div class="faq-item fade-up">
        <button class="faq-question" onclick="toggleFaq(this)">Se eu atingir o limite da IA, posso continuar trabalhando?</button>
        <div class="faq-answer"><div class="faq-answer-inner">Sim. O limite vale só para a geração com IA. Você continua usando normalmente a plataforma pelo navegador: monta treinos e dietas manualmente, cadastra alunos, lança medidas e controla o financeiro, sem nenhuma trava. A IA volta a ficar disponível quando o limite renovar.</div></div>
      </div>
      <div class="faq-item fade-up">
        <button class="faq-question" onclick="toggleFaq(this)">Como funciona a IA da Apex?</button>
        <div class="faq-answer"><div class="faq-answer-inner">Você insere a avaliação física do aluno e sobe as fotos. Nossa IA analisa os dados e monta o protocolo de treino completo em menos de 40 segundos, levando em conta as correções posturais e objetivos do aluno.</div></div>
      </div>
      <div class="faq-item fade-up">
        <button class="faq-question" onclick="toggleFaq(this)">Posso cancelar quando quiser?</button>
        <div class="faq-answer"><div class="faq-answer-inner">Sim. Não há fidelidade ou multa. Você pode cancelar a qualquer momento diretamente pela plataforma.</div></div>
      </div>
    </div>
  </div>
</section>

<!-- FINAL CTA -->
<section id="cta-final">
  <div class="cta-content fade-up">
    <p class="cta-pre">Você não quer só ter o fim de semana livre.</p>
    <h2 class="cta-title">Você quer faturar mais.<br>Atender mais alunos.<br>Trabalhar menos.</h2>
    <p class="cta-sub">A Apex é a única plataforma que torna isso possível para o personal trainer.</p>
    <a href="#pricing" class="btn-white">Quero escalar minha consultoria agora</a>
  </div>
</section>

<!-- FOOTER -->
<footer>
  <div class="footer-logo">
    <img src="{{ asset('img/favicons/apple-touch-icon.png') }}?v=2" alt="ApexPro">
    ApexPro
  </div>
  <div class="footer-text">&copy; {{ date('Y') }} ApexPro. Todos os direitos reservados.</div>
</footer>

<script>
  function toggleFaq(btn) {
    const item = btn.closest('.faq-item');
    const isOpen = item.classList.contains('open');
    document.querySelectorAll('.faq-item').forEach(i => i.classList.remove('open'));
    if (!isOpen) item.classList.add('open');
  }

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, i) => {
      if (entry.isIntersecting) {
        setTimeout(() => entry.target.classList.add('visible'), i * 80);
      }
    });
  }, { threshold: 0.1 });

  document.querySelectorAll('.fade-up').forEach(el => observer.observe(el));

  // Meta Pixel — InitiateCheckout ao clicar no botão de plano
  document.querySelectorAll('a.btn-plan, a.btn-plan-gradient, a.btn-plan-outline').forEach(function(btn) {
    btn.addEventListener('click', function() {
      if (typeof fbq !== 'undefined') {
        fbq('track', 'InitiateCheckout');
      }
    });
  });
</script>
</body>
</html>

