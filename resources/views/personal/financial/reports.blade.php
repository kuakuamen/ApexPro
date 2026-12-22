@extends('layouts.app')
@section('title', 'Relatórios')
@section('theme', 'light')

@section('content')
@php
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $metodo = ['pix' => 'Pix', 'cartao' => 'Cartão', 'dinheiro' => 'Dinheiro', 'outro' => 'Outro'];
    $q = array_filter(['month' => $filterMonth, 'year' => $filterYear, 'student_id' => $studentId, 'plan_id' => $planFilter, 'method' => $methodFilter], fn ($v) => $v !== null && $v !== '');
    $q['month'] = $filterMonth; // 0 = ano inteiro
    $hasFilter = $studentId || $planFilter || $methodFilter;
    $planFilterName = match (true) {
        ! $planFilter => null,
        $planFilter === 'planos' => 'Todos os planos',
        $planFilter === 'servicos' => 'Todos os serviços',
        $planFilter === 'avulso' => 'Outros avulsos',
        $planFilter[0] === 's' => $services->firstWhere('id', (int) substr($planFilter, 1))?->name,
        default => $plans->firstWhere('id', (int) $planFilter)?->name,
    };
    $filterNames = implode(', ', array_filter([$studentId ? $students->firstWhere('id', $studentId)?->name : null, $planFilterName, $metodo[$methodFilter] ?? null]));
    $maxMes = max(1, collect($receitaMensal)->max('valor'));
    $formaCor = ['Pix' => '#06b6d4', 'Cartão' => '#8b5cf6', 'Dinheiro' => '#10b981', 'Outro' => '#f59e0b', 'Não informado' => '#c4c4d4'];
    $planCores = ['#8b5cf6', '#06b6d4', '#10b981', '#f59e0b', '#f43f5e', '#64748b'];
    $today = now()->startOfDay();
    $meses = collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => \Illuminate\Support\Str::ucfirst(\Illuminate\Support\Carbon::create(2000, $m, 1)->translatedFormat('F'))]);
@endphp
<style>
    .rp { color: #14141c; display: flex; flex-direction: column; gap: 18px; padding-bottom: 30px; }
    .rp-top { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; }
    .rp-top h1 { font-size: 26px; font-weight: 800; letter-spacing: -.02em; }
    .rp-top p { font-size: 14px; color: #6b6b80; margin-top: 2px; }
    .rp-exp { display: flex; gap: 8px; margin-left: auto; }
    .rp-btn { display: inline-flex; align-items: center; gap: 7px; padding: 10px 15px; border-radius: 12px; font-size: 14px; font-weight: 700; border: 1px solid #ececf3; color: #3b3b4f; background: #fff; white-space: nowrap; transition: .12s; }
    .rp-btn:hover { border-color: #c4b5fd; background: #faf8ff; }
    .rp-btn svg { width: 16px; height: 16px; }
    .rp-card { background: #fff; border: 1px solid #ececf3; border-radius: 20px; padding: 20px 22px; box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); min-width: 0; }
    .rp-filters { display: flex; flex-wrap: wrap; gap: 10px; align-items: end; padding: 14px 16px; }
    .rp-filters label { display: flex; flex-direction: column; gap: 5px; font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; color: #6b6b80; }
    .rp-filters select { border: 1px solid #ececf3; background: #f7f7fb; border-radius: 11px; padding: 9px 32px 9px 11px; font-size: 13.5px; font-weight: 600; color: #14141c; min-width: 120px; text-transform: none; letter-spacing: 0; }
    .rp-filters select:focus { outline: none; border-color: #c4b5fd; box-shadow: 0 0 0 3px rgba(139,92,246,.12); }
    .rp-go { padding: 10px 22px; border: 0; border-radius: 11px; font-size: 13.5px; font-weight: 800; color: #fff; background: linear-gradient(135deg, #0e7490, #6d28d9); cursor: pointer; transition: .12s; }
    .rp-go:hover { filter: brightness(1.1); }
    .rp-go:focus-visible { outline: 3px solid #c4b5fd; outline-offset: 2px; }
    .rp-clear { font-size: 13px; font-weight: 700; color: #6d28d9; padding: 10px 4px; }
    .rp-kpis { display: grid; grid-template-columns: 1.4fr repeat(3, minmax(0, 1fr)); gap: 14px; }
    .rp-kpi small { display: block; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: #6b6b80; }
    .rp-kpi b { display: block; font-size: 26px; font-weight: 800; letter-spacing: -.02em; margin-top: 6px; }
    .rp-kpi span { font-size: 13px; color: #6b6b80; }
    .rp-kpi.hero { background: linear-gradient(135deg, #0e7490, #6d28d9); border: 0; color: #fff; }
    .rp-kpi.hero small, .rp-kpi.hero span { color: rgba(255,255,255,.8); }
    .rp-kpi.hero b { font-size: 32px; }
    .rp-var { display: inline-block; margin-top: 6px; padding: 3px 9px; border-radius: 99px; font-size: 12px; font-weight: 800; background: rgba(255,255,255,.18); color: #fff; }
    .rp-kpi .red { color: #e11d48; }
    .rp-h { display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; margin-bottom: 14px; }
    .rp-h h2 { font-size: 16px; font-weight: 800; }
    .rp-h span { font-size: 12.5px; color: #6b6b80; }
    .rp-h .r { margin-left: auto; }
    .rp-bars { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 8px; align-items: end; height: 190px; }
    .rp-bar { display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; gap: 6px; text-decoration: none; }
    .rp-bar i { display: block; width: 100%; max-width: 38px; border-radius: 9px 9px 4px 4px; background: #e9e5fb; min-height: 4px; transition: .12s; }
    .rp-bar:hover i { background: #c4b5fd; }
    .rp-bar.on i { background: linear-gradient(180deg, #22d3ee, #a855f7); }
    .rp-bar.fut i { background: repeating-linear-gradient(45deg, #f3f3f8, #f3f3f8 4px, #fff 4px, #fff 8px); border: 1px dashed #e2e2ea; }
    .rp-bar em { font-style: normal; font-size: 11.5px; font-weight: 700; color: #6b6b80; }
    .rp-bar.on em { color: #5b21b6; }
    .rp-bar u { text-decoration: none; font-size: 10.5px; font-weight: 700; color: #9a9ab0; white-space: nowrap; }
    .rp-bar.on u { color: #14141c; }
    .rp-two { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
    .rp-split { display: flex; height: 12px; border-radius: 99px; overflow: hidden; background: #f3f3f8; margin-bottom: 14px; }
    .rp-split i { display: block; height: 100%; }
    .rp-li { display: grid; grid-template-columns: 12px 1fr auto auto; gap: 10px; align-items: center; padding: 9px 0; border-top: 1px solid #f1f1f6; font-size: 13.5px; }
    .rp-li:first-of-type { border-top: 0; }
    .rp-li .dot { width: 10px; height: 10px; border-radius: 3px; }
    .rp-li .n { color: #6b6b80; font-size: 12.5px; }
    .rp-li b { font-weight: 800; text-align: right; min-width: 92px; }
    .rp-li .pct { font-size: 12px; color: #9a9ab0; font-weight: 700; }
    .rp-tbl { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    .rp-tbl th { text-align: left; font-size: 11.5px; font-weight: 800; color: #9a9ab0; text-transform: uppercase; letter-spacing: .05em; padding: 8px 10px; border-bottom: 1px solid #f1f1f6; }
    .rp-tbl td { padding: 10px; border-bottom: 1px solid #f6f6fa; color: #3b3b4f; white-space: nowrap; }
    .rp-tbl td.name { color: #14141c; font-weight: 700; white-space: normal; }
    .rp-tbl td.name a:hover { color: #6d28d9; }
    .rp-tbl .num { text-align: right; }
    .rp-tbl td.num { font-weight: 800; color: #14141c; }
    .rp-tbl tfoot td { border: 0; padding-top: 12px; font-weight: 800; color: #14141c; }
    .rp-tbl s { color: #9a9ab0; font-weight: 600; font-size: 12px; margin-right: 4px; }
    .rp-scroll { overflow-x: auto; }
    .rp-pill { display: inline-block; padding: 2px 9px; border-radius: 99px; font-size: 12px; font-weight: 700; background: #f1f1f6; color: #4b4b63; }
    .rp-pill.pix { background: #ecfeff; color: #0e7490; }
    .rp-pill.cartao { background: #f5f3ff; color: #6d28d9; }
    .rp-pill.dinheiro { background: #f0fdf4; color: #047857; }
    .rp-pill.late { background: #ffe4e6; color: #be123c; }
    .rp-pill.soon { background: #fef3c7; color: #92400e; }
    .rp-empty { color: #9a9ab0; font-size: 13.5px; padding: 18px 0; text-align: center; }
    .rp-link { font-size: 13px; font-weight: 700; color: #6d28d9; }
    @media (max-width: 1100px) { .rp-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } .rp-two { grid-template-columns: 1fr; } }
    @media (max-width: 640px) { .rp-kpis { grid-template-columns: 1fr; } .rp-bars { gap: 3px; } .rp-bar u { display: none; } }
</style>

<div class="rp">
    @include('personal.financial._nav', ['activeTab' => 'reports', 'light' => true])

    <div class="rp-top">
        <div>
            <h1>Relatórios</h1>
            <p>{{ $periodLabel }}{{ $hasFilter ? ' · ' . ($filterNames ?: 'com filtro') : '' }} — o que entrou, como entrou e o que ficou em aberto.</p>
        </div>
        <div class="rp-exp">
            <a class="rp-btn" href="{{ route('personal.financial.reports.export-pdf', $q) }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M6 20h12a2 2 0 002-2V8l-6-6H6a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>PDF
            </a>
            <a class="rp-btn" href="{{ route('personal.financial.reports.export-excel', $q) }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18M10 3v18M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"/></svg>Excel
            </a>
        </div>
    </div>

    {{-- Filtros: valem ao clicar em Filtrar --}}
    <form method="GET" action="{{ route('personal.financial.reports') }}" class="rp-card rp-filters">
        <label>Período
            <select name="month">
                <option value="0" @selected($filterMonth === 0)>Ano inteiro</option>
                @foreach($meses as $m => $nome)<option value="{{ $m }}" @selected($filterMonth === $m)>{{ $nome }}</option>@endforeach
            </select>
        </label>
        <label>Ano
            <select name="year">@foreach($anos as $a)<option value="{{ $a }}" @selected($filterYear === $a)>{{ $a }}</option>@endforeach</select>
        </label>
        <label>Aluno
            <select name="student_id">
                <option value="">Todos</option>
                @foreach($students as $s)<option value="{{ $s->id }}" @selected((int) $studentId === $s->id)>{{ $s->name }}</option>@endforeach
            </select>
        </label>
        <label>Plano ou serviço
            <select name="plan_id">
                <option value="">Todos</option>
                <optgroup label="Planos">
                    <option value="planos" @selected($planFilter === 'planos')>Todos os planos</option>
                    @foreach($plans as $pl)<option value="{{ $pl->id }}" @selected((string) $planFilter === (string) $pl->id)>{{ $pl->name }}</option>@endforeach
                </optgroup>
                <optgroup label="Serviços">
                    <option value="servicos" @selected($planFilter === 'servicos')>Todos os serviços</option>
                    @foreach($services as $sv)<option value="s{{ $sv->id }}" @selected($planFilter === 's' . $sv->id)>{{ $sv->name }}</option>@endforeach
                </optgroup>
                <option value="avulso" @selected($planFilter === 'avulso')>Outros avulsos</option>
            </select>
        </label>
        <label>Forma
            <select name="method">
                <option value="">Todas</option>
                @foreach($metodo as $k => $v)<option value="{{ $k }}" @selected($methodFilter === $k)>{{ $v }}</option>@endforeach
            </select>
        </label>
        <button type="submit" class="rp-go">Filtrar</button>
        @if($hasFilter)<a class="rp-clear" href="{{ route('personal.financial.reports', ['month' => $filterMonth, 'year' => $filterYear]) }}">Limpar filtros</a>@endif
    </form>

    {{-- Números do período --}}
    <div class="rp-kpis">
        <div class="rp-card rp-kpi hero">
            <small>Recebido · {{ $periodLabel }}</small>
            <b>{{ $brl($totalRecebido) }}</b>
            @if($variacao !== null)
                <span class="rp-var">{{ $variacao >= 0 ? '▲' : '▼' }} {{ abs($variacao) }}% vs {{ $partial ? 'mesmo período de ' : '' }}{{ $prevLabel }}</span>
            @elseif($totalAnterior == 0 && $totalRecebido > 0)
                <span>Nada recebido em {{ $prevLabel }}</span>
            @endif
        </div>
        <div class="rp-card rp-kpi">
            <small>Pagamentos</small>
            <b>{{ $recebidos->count() }}</b>
            <span>de {{ $qtdPagantes }} {{ $qtdPagantes === 1 ? 'aluno' : 'alunos' }}</span>
        </div>
        <div class="rp-card rp-kpi">
            <small>Média por aluno</small>
            <b>{{ $brl($ticketMedio) }}</b>
            <span>{{ $descontos > 0 ? $brl($descontos) . ' em descontos' : 'sem descontos no período' }}</span>
        </div>
        <div class="rp-card rp-kpi">
            <small>Ficou em aberto</small>
            <b class="{{ $totalVencido > 0 ? 'red' : '' }}">{{ $brl($totalVencido + $totalAVencer) }}</b>
            <span>{{ $totalVencido > 0 ? $brl($totalVencido) . ' vencido' : 'nada vencido' }}{{ $totalAVencer > 0 ? ' · ' . $brl($totalAVencer) . ' a vencer' : '' }}</span>
        </div>
    </div>

    {{-- Recebido mês a mês --}}
    <div class="rp-card">
        <div class="rp-h">
            <h2>Recebido mês a mês</h2><span>{{ $filterYear }} · clique num mês para ver o relatório dele</span>
            <span class="r">Total no ano: <b style="color:#14141c">{{ $brl(collect($receitaMensal)->sum('valor')) }}</b></span>
        </div>
        <div class="rp-bars">
            @foreach($receitaMensal as $m)
                <a class="rp-bar {{ $filterMonth === $m['m'] ? 'on' : '' }} {{ $m['futuro'] ? 'fut' : '' }}" href="{{ route('personal.financial.reports', array_merge($q, ['month' => $m['m']])) }}" title="{{ $m['label'] }}: {{ $brl($m['valor']) }}">
                    <u>{{ $m['valor'] > 0 ? ($m['valor'] >= 1000 ? number_format($m['valor'] / 1000, 1, ',', '.') . 'k' : number_format($m['valor'], 0, ',', '.')) : '' }}</u>
                    <i style="height: {{ $m['futuro'] ? 8 : max(2, round($m['valor'] / $maxMes * 100)) }}%"></i>
                    <em>{{ $m['label'] }}</em>
                </a>
            @endforeach
        </div>
    </div>

    <div class="rp-two">
        {{-- Por forma de pagamento --}}
        <div class="rp-card">
            <div class="rp-h"><h2>Como os alunos pagaram</h2></div>
            @if($porForma->isEmpty())
                <p class="rp-empty">Nenhum pagamento no período.</p>
            @else
                <div class="rp-split">@foreach($porForma as $f)<i style="width:{{ $totalRecebido > 0 ? $f['total'] / $totalRecebido * 100 : 0 }}%;background:{{ $formaCor[$f['label']] ?? '#c4c4d4' }}"></i>@endforeach</div>
                @foreach($porForma as $f)
                    <div class="rp-li">
                        <i class="dot" style="background:{{ $formaCor[$f['label']] ?? '#c4c4d4' }}"></i>
                        <span>{{ $f['label'] }} <span class="n">· {{ $f['qtd'] }}x</span></span>
                        <span class="pct">{{ $totalRecebido > 0 ? round($f['total'] / $totalRecebido * 100) : 0 }}%</span>
                        <b>{{ $brl($f['total']) }}</b>
                    </div>
                @endforeach
            @endif
        </div>

        {{-- Por plano --}}
        <div class="rp-card">
            <div class="rp-h"><h2>Por plano e serviço</h2></div>
            @if($porPlano->isEmpty())
                <p class="rp-empty">Nenhum pagamento no período.</p>
            @else
                <div class="rp-split">@foreach($porPlano as $i => $f)<i style="width:{{ $totalRecebido > 0 ? $f['total'] / $totalRecebido * 100 : 0 }}%;background:{{ $planCores[$i % 6] }}"></i>@endforeach</div>
                @foreach($porPlano as $i => $f)
                    <div class="rp-li">
                        <i class="dot" style="background:{{ $planCores[$i % 6] }}"></i>
                        <span>{{ $f['label'] }} <span class="n">· {{ $f['servico'] ? 'serviço · ' : '' }}{{ $f['alunos'] }} {{ $f['alunos'] === 1 ? 'aluno' : 'alunos' }}</span></span>
                        <span class="pct">{{ $totalRecebido > 0 ? round($f['total'] / $totalRecebido * 100) : 0 }}%</span>
                        <b>{{ $brl($f['total']) }}</b>
                    </div>
                @endforeach
            @endif
        </div>
    </div>

    {{-- Extrato --}}
    <div class="rp-card">
        <div class="rp-h"><h2>Extrato do que foi recebido</h2><span>{{ $recebidos->count() }} {{ $recebidos->count() === 1 ? 'pagamento' : 'pagamentos' }} · {{ $periodLabel }}</span></div>
        @if($recebidos->isEmpty())
            <p class="rp-empty">Nenhum pagamento recebido no período{{ $hasFilter ? ' com esses filtros' : '' }}.</p>
        @else
            <div class="rp-scroll">
                <table class="rp-tbl">
                    <thead><tr><th>Pago em</th><th>Aluno</th><th>Plano ou serviço</th><th>Forma</th><th class="num">Valor</th></tr></thead>
                    <tbody>
                        @foreach($recebidos as $p)
                            <tr>
                                <td>{{ $p->paid_at?->format('d/m/Y') }}</td>
                                <td class="name">@if($p->student)<a href="{{ route('personal.students.show', ['student' => $p->student_id, 'aba' => 'plano']) }}">{{ $p->student->name }}</a>@else — @endif</td>
                                <td>{{ $p->studentPlan?->financialPlan?->name ?? ($p->student_plan_id ? '—' : ($p->service_id ? 'Serviço' : 'Avulso') . ($p->notes ? ' · ' . $p->notes : '')) }}</td>
                                <td>@if($p->payment_method)<span class="rp-pill {{ $p->payment_method }}">{{ $metodo[$p->payment_method] ?? $p->payment_method }}</span>@else — @endif</td>
                                <td class="num">@if($p->original_amount && (float) $p->original_amount > (float) $p->amount)<s>{{ $brl($p->original_amount) }}</s>@endif{{ $brl($p->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><td colspan="4">Total</td><td class="num">{{ $brl($totalRecebido) }}</td></tr></tfoot>
                </table>
            </div>
        @endif
    </div>

    {{-- Em aberto --}}
    <div class="rp-card">
        <div class="rp-h">
            <h2>Ficou em aberto</h2><span>vencimentos de {{ \Illuminate\Support\Str::lower($periodLabel) }} que ainda não foram pagos</span>
            @if($abertos->isNotEmpty())<a class="rp-link r" href="{{ route('personal.financial.payments', ['tab' => 'overdue']) }}">Ir para Pagamentos →</a>@endif
        </div>
        @if($abertos->isEmpty())
            <p class="rp-empty">Tudo pago. Nenhum vencimento em aberto no período.</p>
        @else
            <div class="rp-scroll">
                <table class="rp-tbl">
                    <thead><tr><th>Vencimento</th><th>Aluno</th><th>Plano ou serviço</th><th>Situação</th><th class="num">Valor</th></tr></thead>
                    <tbody>
                        @foreach($abertos as $p)
                            @php $late = $p->due_date->lt($today); @endphp
                            <tr>
                                <td>{{ $p->due_date->format('d/m/Y') }}</td>
                                <td class="name">@if($p->student)<a href="{{ route('personal.students.show', ['student' => $p->student_id, 'aba' => 'plano']) }}">{{ $p->student->name }}</a>@else — @endif</td>
                                <td>{{ $p->studentPlan?->financialPlan?->name ?? ($p->student_plan_id ? '—' : ($p->service_id ? 'Serviço' : 'Avulso') . ($p->notes ? ' · ' . $p->notes : '')) }}</td>
                                <td><span class="rp-pill {{ $late ? 'late' : 'soon' }}">{{ $late ? 'Vencido' : 'A vencer' }}</span></td>
                                <td class="num">{{ $brl($p->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><td colspan="4">Total em aberto</td><td class="num">{{ $brl($totalVencido + $totalAVencer) }}</td></tr></tfoot>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
