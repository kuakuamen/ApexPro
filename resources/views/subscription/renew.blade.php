{{-- Assinatura vencida: escolha do plano para renovar. Tema claro do Apex (fundo branco, preto e neon). CSS próprio: não depende do Vite. --}}
@php
    $me = auth()->user();
    $firstName = $me ? explode(' ', trim($me->name))[0] : null;
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Renovar assinatura · ApexPro</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=3">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@800&display=swap" rel="stylesheet">
    <style>
        :root { --ink: #0b0b12; --muted: #6b6b80; --line: #ececf3; --grad: linear-gradient(135deg, #22d3ee 0%, #6366f1 50%, #a855f7 100%); }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Inter, "Segoe UI", system-ui, -apple-system, Roboto, Arial, sans-serif; background: #fff; color: var(--ink); -webkit-font-smoothing: antialiased; }
        a { color: inherit; text-decoration: none; }

        .rn-top { background: #000; border-bottom: 1px solid rgba(139, 92, 246, .25); }
        .rn-top-in { max-width: 1080px; margin: 0 auto; padding: 14px 24px; display: flex; align-items: center; justify-content: space-between; }
        .rn-logo { display: flex; align-items: center; gap: 10px; color: #fff; font-weight: 800; font-size: 18px; }
        .rn-logo-mark { width: 36px; height: 36px; border-radius: 10px; background: var(--grad); display: grid; place-items: center; box-shadow: 0 0 18px rgba(139, 92, 246, .40); }
        .rn-logo-mark img { width: 64%; height: 64%; display: block; }
        .rn-logo-text { font-family: "Montserrat", sans-serif; font-size: 20px; font-weight: 800; letter-spacing: -.02em; color: #fff; }
        .rn-logo-text .apx-pro { background: var(--grad); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .rn-out { background: none; border: 1px solid rgba(255, 255, 255, .18); color: #d4d4e0; font: inherit; font-size: 13px; font-weight: 600; padding: 8px 14px; border-radius: 10px; cursor: pointer; }
        .rn-out:hover { border-color: rgba(255, 255, 255, .4); color: #fff; }

        .rn-main { max-width: 1080px; margin: 0 auto; padding: 56px 24px 64px; }
        .rn-head { text-align: center; max-width: 640px; margin: 0 auto 40px; }
        .rn-icon { width: 64px; height: 64px; margin: 0 auto 20px; border-radius: 18px; display: grid; place-items: center; background: #fff7ed; color: #ea580c; border: 1px solid #fed7aa; }
        .rn-eyebrow { display: inline-block; font-size: 12px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; background: var(--grad); -webkit-background-clip: text; background-clip: text; color: transparent; margin-bottom: 10px; }
        .rn-title { font-size: clamp(28px, 4vw, 40px); font-weight: 900; letter-spacing: -.02em; line-height: 1.1; }
        .rn-sub { margin-top: 14px; font-size: 16px; line-height: 1.6; color: var(--muted); }
        .rn-alert { margin-top: 18px; display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 999px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; font-size: 13px; font-weight: 600; }
        .rn-dot { width: 8px; height: 8px; border-radius: 50%; background: #ef4444; box-shadow: 0 0 0 4px rgba(239, 68, 68, .15); }

        .rn-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; max-width: 860px; margin: 0 auto; }
        .rn-card { position: relative; display: flex; flex-direction: column; background: #fff; border: 1px solid var(--line); border-radius: 20px; padding: 28px; box-shadow: 0 10px 30px rgba(17, 17, 34, .06); transition: transform .2s, box-shadow .2s; }
        .rn-card:hover { transform: translateY(-2px); box-shadow: 0 18px 40px rgba(17, 17, 34, .10); }
        .rn-card.is-best { border: 2px solid transparent; background: linear-gradient(#fff, #fff) padding-box, var(--grad) border-box; }
        .rn-badge { position: absolute; top: -12px; left: 50%; transform: translateX(-50%); white-space: nowrap; background: var(--grad); color: #fff; font-size: 11.5px; font-weight: 800; letter-spacing: .04em; padding: 5px 12px; border-radius: 999px; box-shadow: 0 6px 16px rgba(99, 102, 241, .35); }
        .rn-name { font-size: 15px; font-weight: 800; color: var(--muted); text-transform: uppercase; letter-spacing: .08em; }
        .rn-price { margin-top: 10px; display: flex; align-items: baseline; gap: 6px; }
        .rn-price strong { font-size: 40px; font-weight: 900; letter-spacing: -.02em; }
        .rn-price span { font-size: 15px; color: var(--muted); font-weight: 600; }
        .rn-note { margin-top: 4px; font-size: 13px; color: #15803d; font-weight: 700; min-height: 18px; }
        .rn-list { list-style: none; margin: 22px 0 26px; display: grid; gap: 11px; flex: 1; }
        .rn-list li { display: flex; align-items: flex-start; gap: 10px; font-size: 14px; color: #33334a; line-height: 1.4; }
        .rn-check { flex-shrink: 0; width: 20px; height: 20px; border-radius: 50%; display: grid; place-items: center; background: #eef2ff; color: #6366f1; }
        .rn-btn { display: block; text-align: center; padding: 14px; border-radius: 12px; font-weight: 800; font-size: 15px; color: #fff; background: var(--ink); transition: opacity .2s, transform .2s; }
        .rn-card.is-best .rn-btn { background: var(--grad); box-shadow: 0 10px 24px rgba(99, 102, 241, .30); }
        .rn-btn:hover { opacity: .92; transform: translateY(-1px); }

        .rn-foot { margin-top: 36px; text-align: center; font-size: 13px; color: var(--muted); line-height: 1.7; }
        .rn-foot button { background: none; border: 0; font: inherit; color: var(--muted); text-decoration: underline; cursor: pointer; }
        @media (max-width: 520px) { .rn-main { padding-top: 36px; } .rn-card { padding: 24px 20px; } }
    </style>
    <link rel="stylesheet" href="{{ asset('css/ano-novo.css') }}?v=1">{{-- enfeite de Ano Novo na logo --}}
</head>
<body>
<header class="rn-top">
    <div class="rn-top-in">
        <span class="rn-logo"><span class="rn-logo-mark"><img src="{{ asset('img/apex-a-branco.svg') }}" alt=""></span><span class="rn-logo-text">Apex<span class="apx-pro">Pro</span></span></span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="rn-out">Sair</button>
        </form>
    </div>
</header>

<main class="rn-main">
    <div class="rn-head">
        <div class="rn-icon">
            <svg width="30" height="30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <span class="rn-eyebrow">Assinatura</span>
        <h1 class="rn-title">{{ $firstName ? "{$firstName}, sua assinatura venceu" : 'Sua assinatura venceu' }}</h1>
        <p class="rn-sub">Renove para voltar a usar o painel, o assessor no WhatsApp e tudo o que você já cadastrou. Nada foi apagado: seus alunos, treinos e avaliações estão guardados.</p>
        <div class="rn-alert"><span class="rn-dot"></span>Seus alunos também estão sem acesso até a renovação.</div>
    </div>

    <div class="rn-grid">
        @foreach($plans as $plan)
            @php
                $best = \App\Support\ApexPlans::isYearly($plan['id']);
                $features = array_values(array_unique(array_filter($plan['features'] ?? [], fn ($f) => ! str_starts_with($f, '2 meses grátis'))));
            @endphp
            <div class="rn-card {{ $best ? 'is-best' : '' }}">
                @if($best)<span class="rn-badge">MAIS VANTAJOSO · 2 MESES GRÁTIS</span>@endif
                <div class="rn-name">{{ $plan['name'] }}</div>
                <div class="rn-price"><strong>R$ {{ number_format($plan['price'], 2, ',', '.') }}</strong><span>{{ $plan['period_label'] ?? '/mês' }}</span></div>
                <div class="rn-note">{{ $best ? 'Equivale a R$ ' . number_format($plan['price'] / 12, 2, ',', '.') . ' por mês' : '' }}</div>
                <ul class="rn-list">
                    @foreach($features as $feature)
                        <li><span class="rn-check"><svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg></span>{{ $feature }}</li>
                    @endforeach
                </ul>
                <a href="{{ route('subscription.renew.checkout', $plan['id']) }}" class="rn-btn">Renovar no plano {{ mb_strtolower($plan['name']) }}</a>
            </div>
        @endforeach
    </div>

    <div class="rn-foot">
        Pagamento seguro por Pix ou cartão. O acesso volta na hora, assim que o pagamento é confirmado.<br>
        <form method="POST" action="{{ route('logout') }}" style="display:inline">@csrf<button type="submit">Sair da conta e voltar depois</button></form>
    </div>
</main>
</body>
</html>
