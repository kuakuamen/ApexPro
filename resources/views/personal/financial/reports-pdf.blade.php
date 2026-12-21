@php
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $metodo = ['pix' => 'Pix', 'cartao' => 'Cartão', 'dinheiro' => 'Dinheiro', 'outro' => 'Outro'];
    $today = now()->startOfDay();
    $plano = fn ($p) => $p->studentPlan?->financialPlan?->name ?? ($p->student_plan_id ? '—' : ($p->service_id ? 'Serviço' : 'Avulso') . ($p->notes ? ' · ' . $p->notes : ''));
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #14141c; padding: 26px 28px; }
    .bar { height: 5px; background: #8b5cf6; margin: -26px -28px 18px; }
    table.head td { vertical-align: top; }
    h1 { font-size: 18px; }
    .muted { color: #6b6b80; }
    h2 { font-size: 12.5px; margin: 18px 0 7px; color: #14141c; }
    table.kpi { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 14px -6px 0; }
    table.kpi td { border: 1px solid #ececf3; border-radius: 8px; padding: 9px 11px; width: 25%; }
    table.kpi td.hero { background: #5b21b6; color: #fff; border-color: #5b21b6; }
    .kl { font-size: 8.5px; text-transform: uppercase; letter-spacing: .5px; color: #6b6b80; }
    td.hero .kl, td.hero .ks { color: #e9e5fb; }
    .kv { font-size: 15px; font-weight: bold; margin-top: 3px; }
    .ks { font-size: 8.5px; color: #6b6b80; margin-top: 2px; }
    .red { color: #e11d48; }
    table.t { width: 100%; border-collapse: collapse; }
    table.t th { text-align: left; font-size: 8.5px; text-transform: uppercase; color: #6b6b80; padding: 5px 6px; border-bottom: 1px solid #e2e2ea; }
    table.t td { padding: 5px 6px; border-bottom: 1px solid #f1f1f6; }
    table.t .num { text-align: right; }
    table.t tfoot td { font-weight: bold; border: 0; padding-top: 7px; }
    table.cols { width: 100%; border-collapse: separate; border-spacing: 10px 0; margin: 0 -10px; }
    table.cols > tbody > tr > td { width: 50%; vertical-align: top; }
    .foot { margin-top: 22px; font-size: 8.5px; color: #9a9ab0; text-align: center; }
</style>
</head>
<body>
<div class="bar"></div>
<table class="head" width="100%"><tr>
    <td><h1>Relatório financeiro</h1><div class="muted">{{ $periodLabel }}</div></td>
    <td style="text-align:right" class="muted">{{ $personal->name }}<br>Gerado em {{ now()->format('d/m/Y H:i') }}</td>
</tr></table>

<table class="kpi"><tr>
    <td class="hero"><div class="kl">Recebido</div><div class="kv">{{ $brl($totalRecebido) }}</div>
        <div class="ks">@if($variacao !== null){{ $variacao >= 0 ? '+' : '−' }}{{ abs($variacao) }}% vs {{ $partial ? 'mesmo período de ' : '' }}{{ $prevLabel }}@endif</div></td>
    <td><div class="kl">Pagamentos</div><div class="kv">{{ $recebidos->count() }}</div><div class="ks">de {{ $qtdPagantes }} {{ $qtdPagantes === 1 ? 'aluno' : 'alunos' }}</div></td>
    <td><div class="kl">Média por aluno</div><div class="kv">{{ $brl($ticketMedio) }}</div><div class="ks">{{ $descontos > 0 ? $brl($descontos) . ' em descontos' : 'sem descontos' }}</div></td>
    <td><div class="kl">Ficou em aberto</div><div class="kv {{ $totalVencido > 0 ? 'red' : '' }}">{{ $brl($totalVencido + $totalAVencer) }}</div><div class="ks">{{ $brl($totalVencido) }} vencido</div></td>
</tr></table>

<table class="cols"><tr>
    <td>
        <h2>Por forma de pagamento</h2>
        <table class="t"><tbody>
            @forelse($porForma as $f)
                <tr><td>{{ $f['label'] }} <span class="muted">· {{ $f['qtd'] }}x</span></td><td class="num">{{ $totalRecebido > 0 ? round($f['total'] / $totalRecebido * 100) : 0 }}%</td><td class="num"><b>{{ $brl($f['total']) }}</b></td></tr>
            @empty <tr><td class="muted">Nenhum pagamento.</td></tr> @endforelse
        </tbody></table>
    </td>
    <td>
        <h2>Por plano e serviço</h2>
        <table class="t"><tbody>
            @forelse($porPlano as $f)
                <tr><td>{{ $f['label'] }} <span class="muted">· {{ $f['alunos'] }} {{ $f['alunos'] === 1 ? 'aluno' : 'alunos' }}</span></td><td class="num">{{ $totalRecebido > 0 ? round($f['total'] / $totalRecebido * 100) : 0 }}%</td><td class="num"><b>{{ $brl($f['total']) }}</b></td></tr>
            @empty <tr><td class="muted">Nenhum pagamento.</td></tr> @endforelse
        </tbody></table>
    </td>
</tr></table>

<h2>Extrato do que foi recebido</h2>
<table class="t">
    <thead><tr><th>Pago em</th><th>Aluno</th><th>Plano ou serviço</th><th>Forma</th><th class="num">Valor</th></tr></thead>
    <tbody>
        @forelse($recebidos as $p)
            <tr><td>{{ $p->paid_at?->format('d/m/Y') }}</td><td>{{ $p->student->name ?? '—' }}</td><td>{{ $plano($p) }}</td><td>{{ $metodo[$p->payment_method] ?? '—' }}</td><td class="num">{{ $brl($p->amount) }}</td></tr>
        @empty <tr><td colspan="5" class="muted">Nenhum pagamento recebido no período.</td></tr> @endforelse
    </tbody>
    @if($recebidos->isNotEmpty())<tfoot><tr><td colspan="4">Total</td><td class="num">{{ $brl($totalRecebido) }}</td></tr></tfoot>@endif
</table>

@if($abertos->isNotEmpty())
<h2>Ficou em aberto</h2>
<table class="t">
    <thead><tr><th>Vencimento</th><th>Aluno</th><th>Plano ou serviço</th><th>Situação</th><th class="num">Valor</th></tr></thead>
    <tbody>
        @foreach($abertos as $p)
            <tr><td>{{ $p->due_date->format('d/m/Y') }}</td><td>{{ $p->student->name ?? '—' }}</td><td>{{ $plano($p) }}</td><td class="{{ $p->due_date->lt($today) ? 'red' : '' }}">{{ $p->due_date->lt($today) ? 'Vencido' : 'A vencer' }}</td><td class="num">{{ $brl($p->amount) }}</td></tr>
        @endforeach
    </tbody>
    <tfoot><tr><td colspan="4">Total em aberto</td><td class="num">{{ $brl($totalVencido + $totalAVencer) }}</td></tr></tfoot>
</table>
@endif

<div class="foot">ApexPro · relatório gerado pelo painel do personal</div>
</body>
</html>
