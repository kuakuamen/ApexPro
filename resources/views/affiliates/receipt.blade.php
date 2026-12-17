@php
    $payout->loadMissing(['affiliate.user', 'commissions.referredUser:id,name']);
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $user = $payout->affiliate?->user;
    $cpf = preg_replace('/\D+/', '', (string) $user?->cpf);
    // CPF com o começo e o fim escondidos (padrão da LGPD), já que o link pode ser encaminhado
    $cpfMasked = strlen($cpf) === 11 ? '***.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-**' : null;
    $pct = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',') . '%';
    $methods = ['pix' => 'Pix'];
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
@unless($pdf)
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Recibo {{ $payout->number }} · ApexPro</title>
@endunless
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: {{ $pdf ? 'DejaVu Sans, sans-serif' : 'Inter, -apple-system, Segoe UI, Roboto, Arial, sans-serif' }}; font-size: {{ $pdf ? '10.5px' : '14px' }}; color: #14141c; background: {{ $pdf ? '#fff' : '#f4f4f8' }}; }
    .sheet { background: #fff; {{ $pdf ? 'padding: 26px 30px;' : 'max-width: 720px; margin: 24px auto; padding: 30px 32px; border-radius: 18px; border: 1px solid #ececf3; box-shadow: 0 10px 30px rgba(17,17,34,.06);' }} }
    .bar { height: 5px; background: #8b5cf6; {{ $pdf ? 'margin: -26px -30px 20px;' : 'margin: -30px -32px 22px; border-radius: 18px 18px 0 0;' }} }
    table { width: 100%; border-collapse: collapse; }
    .head td { vertical-align: top; }
    .brand { font-size: {{ $pdf ? '17px' : '20px' }}; font-weight: bold; letter-spacing: -.3px; }
    .brand b { color: #8b5cf6; }
    .muted { color: #6b6b80; }
    .num { text-align: right; }
    h1 { font-size: {{ $pdf ? '15px' : '19px' }}; margin-top: 2px; }
    .total { margin: 18px 0 16px; background: #5b21b6; color: #fff; border-radius: 10px; padding: {{ $pdf ? '12px 16px' : '16px 20px' }}; }
    .total .l { font-size: {{ $pdf ? '9px' : '11px' }}; text-transform: uppercase; letter-spacing: .5px; color: #e9e5fb; }
    .total .v { font-size: {{ $pdf ? '22px' : '28px' }}; font-weight: bold; margin-top: 2px; }
    .info td { padding: 6px 0; border-bottom: 1px solid #f1f1f6; vertical-align: top; }
    .info td.k { color: #6b6b80; width: 34%; }
    h2 { font-size: {{ $pdf ? '11.5px' : '14px' }}; margin: 18px 0 7px; }
    .t th { text-align: left; font-size: {{ $pdf ? '8.5px' : '11px' }}; text-transform: uppercase; color: #6b6b80; padding: 6px; border-bottom: 1px solid #e2e2ea; }
    .t td { padding: 6px; border-bottom: 1px solid #f1f1f6; }
    .t tfoot td { font-weight: bold; border-bottom: 0; border-top: 1px solid #e2e2ea; }
    .decl { margin-top: 18px; padding: 12px 14px; background: #faf8ff; border: 1px solid #ede9fe; border-radius: 8px; line-height: 1.5; }
    .foot { margin-top: 18px; font-size: {{ $pdf ? '8.5px' : '11px' }}; color: #8a8aa0; line-height: 1.5; }
    .actions { display: flex; gap: 10px; flex-wrap: wrap; justify-content: center; max-width: 720px; margin: 0 auto 30px; padding: 0 16px; }
    .btn { display: inline-block; padding: 12px 20px; border-radius: 10px; background: linear-gradient(135deg, #22d3ee, #8b5cf6); color: #fff; text-decoration: none; font-weight: 700; }
    @media (max-width: 560px) { .sheet { margin: 0; border-radius: 0; padding: 22px 18px; } .bar { margin: -22px -18px 18px; border-radius: 0; } .t th:nth-child(3), .t td:nth-child(3) { display: none; } }
</style>
</head>
<body>
<div class="sheet">
    <div class="bar"></div>
    <table class="head">
        <tr>
            <td>
                <div class="brand">Apex<b>Pro</b></div>
                <div class="muted">apexproai.com.br</div>
            </td>
            <td class="num">
                <div class="muted">Recibo de repasse</div>
                <h1>Nº {{ $payout->number }}</h1>
                <div class="muted">{{ $payout->paid_at->format('d/m/Y') }}</div>
            </td>
        </tr>
    </table>

    <div class="total">
        <div class="l">Valor repassado</div>
        <div class="v">{{ $brl($payout->total) }}</div>
    </div>

    <table class="info">
        <tr><td class="k">Afiliado</td><td><b>{{ $user?->name ?? 'Afiliado' }}</b></td></tr>
        @if($cpfMasked)<tr><td class="k">CPF</td><td>{{ $cpfMasked }}</td></tr>@endif
        <tr><td class="k">Cupom</td><td>{{ $payout->affiliate?->code }}</td></tr>
        <tr><td class="k">Forma de pagamento</td><td>{{ $methods[$payout->method] ?? ucfirst($payout->method) }}</td></tr>
        <tr><td class="k">Data do pagamento</td><td>{{ $payout->paid_at->format('d/m/Y \à\s H:i') }}</td></tr>
        @if($payout->reference)<tr><td class="k">ID do Pix / observação</td><td>{{ $payout->reference }}</td></tr>@endif
    </table>

    <h2>Comissões pagas neste repasse</h2>
    <table class="t">
        <thead>
            <tr><th>Indicado</th><th>Mês</th><th class="num">Mensalidade</th><th class="num">%</th><th class="num">Comissão</th></tr>
        </thead>
        <tbody>
            @foreach($payout->commissions->sortBy('payment_confirmed_at') as $c)
                <tr>
                    <td>{{ $c->referredUser?->name ?? 'Indicado' }}</td>
                    <td>{{ $c->payment_confirmed_at?->format('m/Y') }}</td>
                    <td class="num">{{ $brl($c->payment_value) }}</td>
                    <td class="num">{{ $pct($c->commission_percent) }}</td>
                    <td class="num">{{ $brl($c->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr><td colspan="4">Total</td><td class="num">{{ $brl($payout->total) }}</td></tr>
        </tfoot>
    </table>

    <div class="decl">
        O ApexPro declara que repassou a <b>{{ $user?->name ?? 'afiliado' }}</b> o valor de <b>{{ $brl($payout->total) }}</b>,
        referente às comissões do programa de afiliados listadas acima, por {{ $methods[$payout->method] ?? $payout->method }} em {{ $payout->paid_at->format('d/m/Y') }}.
    </div>

    <p class="foot">
        Os impostos sobre o valor recebido são de responsabilidade do afiliado, conforme os termos do programa.
        Recibo gerado pelo ApexPro em {{ $payout->created_at->format('d/m/Y H:i') }}.
    </p>
</div>
@unless($pdf)
    <div class="actions">
        <a class="btn" href="{{ route('affiliates.receipt.public.pdf', $payout->token) }}">Baixar PDF</a>
    </div>
@endunless
</body>
</html>
