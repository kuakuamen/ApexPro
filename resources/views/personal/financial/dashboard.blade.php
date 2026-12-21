@extends('layouts.app')
@section('title', 'Financeiro')
@section('theme', 'light')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
@php
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $mesNome = fn ($m) => ucfirst($m->locale('pt_BR')->translatedFormat('F'));
    $mesAtual = $mesNome($month);
    $mesKey = $month->format('Y-m');
    $nextKey = $month->copy()->addMonth()->format('Y-m');
    $inicial = fn ($n) => mb_strtoupper(mb_substr(trim($n ?? '?'), 0, 1));
    $corForma = ['Pix' => '#14b8a6', 'Cartão' => '#8b5cf6', 'Dinheiro' => '#f59e0b', 'Outro' => '#64748b', 'Não informado' => '#cbd5e1'];
@endphp
<style>
    [x-cloak] { display: none !important; }
    .fin { --line: #ececf3; --mute: #6b6b80; --soft: #f6f7fb; --vio: #8b5cf6; --grad: linear-gradient(135deg, #22d3ee, #a855f7); padding: 14px 0 30px; color: #14141c; }
    .fin-head { display: flex; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; }
    .fin-eyebrow { font-size: 11px; letter-spacing: .14em; color: var(--vio); font-weight: 700; text-transform: uppercase; }
    .fin-title { font-size: 28px; font-weight: 800; margin: 4px 0; }
    .fin-sub { color: var(--mute); font-size: 14.5px; }
    .fin-head-r { margin-left: auto; display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
    .fin-month { display: inline-flex; align-items: center; background: #fff; border: 1px solid var(--line); border-radius: 12px; padding: 3px; }
    .fin-month a, .fin-month span.off { width: 34px; height: 34px; display: flex; align-items: center; justify-content: center; border-radius: 9px; color: #4b4b63; }
    .fin-month a:hover { background: var(--soft); color: #5b21b6; }
    .fin-month span.off { color: #d4d4de; }
    .fin-month b { padding: 0 12px; font-size: 14px; min-width: 132px; text-align: center; }
    .fin-btn { display: inline-flex; align-items: center; gap: 7px; padding: 10px 15px; border-radius: 12px; font-size: 13.5px; font-weight: 700; border: 1px solid var(--line); background: #fff; color: #2a2a38; }
    .fin-btn:hover { border-color: #c4b5fd; }
    .fin-today { font-size: 12.5px; font-weight: 600; color: #6d28d9; padding: 0 6px; }

    .fin-card { background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 18px 20px; box-shadow: 0 1px 2px rgba(20, 20, 40, .03); }
    .fin-h { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; }
    .fin-h h2 { font-size: 16.5px; font-weight: 700; }
    .fin-h small { color: var(--mute); font-size: 12.5px; }
    .fin-h .ico { width: 30px; height: 30px; border-radius: 9px; display: flex; align-items: center; justify-content: center; background: #f3efff; color: #7c3aed; flex-shrink: 0; }
    .fin-h .r { margin-left: auto; }
    .fin-link { font-size: 12.5px; font-weight: 600; color: #6d28d9; white-space: nowrap; }
    .fin-link:hover { text-decoration: underline; }

    .fin-kpis { display: grid; grid-template-columns: 1.35fr 1fr 1fr 1fr; gap: 14px; margin-bottom: 14px; }
    .fin-kpi { display: block; position: relative; overflow: hidden; transition: .12s; }
    a.fin-kpi:hover { border-color: #c4b5fd; transform: translateY(-1px); }
    .fin-kpi .l { font-size: 11.5px; text-transform: uppercase; letter-spacing: .08em; color: var(--mute); font-weight: 600; display: flex; align-items: center; gap: 7px; }
    .fin-kpi .l i { width: 8px; height: 8px; border-radius: 50%; }
    .fin-kpi .v { font-size: 27px; font-weight: 800; margin: 8px 0 6px; letter-spacing: -.02em; white-space: nowrap; }
    .fin-kpi .s { font-size: 12.5px; color: var(--mute); }
    .fin-kpi.hero { background: linear-gradient(135deg, #0f172a, #312e81 60%, #6d28d9); border: 0; color: #fff; }
    .fin-kpi.hero .l { color: #c7d2fe; }
    .fin-kpi.hero .v { font-size: 33px; }
    .fin-kpi.hero .s { color: #c7d2fe; }
    .fin-kpi.hero::after { content: ""; position: absolute; right: -40px; top: -40px; width: 160px; height: 160px; border-radius: 50%; background: radial-gradient(circle, rgba(34, 211, 238, .35), transparent 70%); pointer-events: none; }
    .fin-pill { display: inline-flex; align-items: center; gap: 4px; padding: 3px 9px; border-radius: 99px; font-size: 12px; font-weight: 700; white-space: nowrap; }
    .fin-pill.good { background: rgba(52, 211, 153, .18); color: #6ee7b7; }
    .fin-pill.bad { background: rgba(251, 113, 133, .18); color: #fda4af; }
    .fin-pill.neutral { background: rgba(255, 255, 255, .12); color: #e0e7ff; }
    .fin-kpi .go { position: absolute; right: 16px; top: 16px; color: #c4c4d4; }
    .fin-kpi.alert .v { color: #be123c; }

    .fin-row { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 14px; margin-bottom: 14px; }
    .fin-stats { display: flex; gap: 22px; flex-wrap: wrap; margin-bottom: 12px; }
    .fin-stats div { font-size: 12px; color: var(--mute); }
    .fin-stats b { display: block; font-size: 17px; color: #14141c; margin-top: 2px; }

    .fin-tabs { display: inline-flex; background: var(--soft); border: 1px solid var(--line); border-radius: 11px; padding: 3px; margin-bottom: 6px; }
    .fin-tabs button { padding: 6px 11px; font-size: 12.5px; font-weight: 600; color: var(--mute); border-radius: 8px; display: inline-flex; gap: 6px; align-items: center; }
    .fin-tabs button.on { background: #fff; color: #14141c; box-shadow: 0 1px 3px rgba(20, 20, 40, .1); }
    .fin-tabs .n { font-size: 11px; padding: 1px 6px; border-radius: 99px; background: #ffe4e6; color: #be123c; }
    .fin-tabs .n.y { background: #fef3c7; color: #92400e; }

    .fin-item { display: flex; align-items: center; gap: 11px; padding: 10px 2px; border-bottom: 1px solid #f3f3f8; }
    .fin-item:last-of-type { border-bottom: 0; }
    .fin-av { width: 34px; height: 34px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; color: #fff; background: var(--grad); }
    .fin-av.red { background: linear-gradient(135deg, #fb7185, #e11d48); }
    .fin-av.amber { background: linear-gradient(135deg, #fbbf24, #f97316); }
    .fin-item .who { min-width: 0; flex: 1; }
    .fin-item .who b { display: block; font-size: 14px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .fin-item .who small { display: block; font-size: 12px; color: var(--mute); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .fin-item .amt { text-align: right; flex-shrink: 0; }
    .fin-item .amt b { display: block; font-size: 14px; font-weight: 700; }
    .fin-item .amt small { font-size: 11.5px; font-weight: 600; }
    .fin-empty { text-align: center; color: var(--mute); font-size: 13.5px; padding: 26px 10px; }
    .fin-empty svg { margin: 0 auto 8px; color: #c4b5fd; }

    .fin-bar { display: flex; height: 12px; border-radius: 99px; overflow: hidden; background: var(--soft); margin: 4px 0 16px; }
    .fin-bar span { display: block; height: 100%; }
    .fin-leg { display: flex; flex-direction: column; gap: 11px; }
    .fin-leg div { display: flex; align-items: center; gap: 9px; font-size: 13.5px; }
    .fin-leg i { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }
    .fin-leg span { color: var(--mute); font-size: 12px; }
    .fin-leg b { margin-left: auto; font-weight: 700; }

    @media (max-width: 1100px) { .fin-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } .fin-row { grid-template-columns: 1fr; } }
    @media (max-width: 560px) { .fin-kpis { grid-template-columns: 1fr; } .fin-title { font-size: 23px; } .fin-head-r { margin-left: 0; } }
</style>

<div class="fin" x-data="{ cobrar: '{{ $atrasados->isNotEmpty() || $proximosVencimentos->isEmpty() ? 'atraso' : 'breve' }}' }">
    @include('personal.financial._nav', ['activeTab' => 'dashboard', 'light' => true])

    @if(session('success'))
        <div style="background:#ecfdf5;border:1px solid #a7f3d0;color:#047857;border-radius:12px;padding:10px 14px;font-size:13.5px;margin-bottom:14px">{{ session('success') }}</div>
    @endif

    <div class="fin-head">
        <div>
            <div class="fin-eyebrow">Financeiro</div>
            <h1 class="fin-title">Seu caixa em {{ mb_strtolower($mesAtual) }}</h1>
            <p class="fin-sub">Quanto entrou, quem ainda precisa pagar e como os alunos pagaram.</p>
        </div>
        <div class="fin-head-r">
            @unless($isCurrent)
                <a href="{{ route('personal.financial.dashboard') }}" class="fin-today">Voltar para o mês atual</a>
            @endunless
            <div class="fin-month" aria-label="Escolher mês">
                <a href="{{ route('personal.financial.dashboard', ['mes' => $prevMonth->format('Y-m')]) }}" title="Mês anterior">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
                </a>
                <b>{{ $mesAtual }} {{ $month->year }}</b>
                @if($isCurrent)
                    <span class="off"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6"/></svg></span>
                @else
                    <a href="{{ route('personal.financial.dashboard', ['mes' => $nextKey]) }}" title="Próximo mês">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6"/></svg>
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Indicadores --}}
    <div class="fin-kpis">
        <a href="{{ route('personal.financial.payments', ['tab' => 'paid']) }}" class="fin-card fin-kpi hero">
            <div class="l"><i style="background:#34d399"></i>Recebido em {{ mb_strtolower($mesAtual) }}</div>
            <div class="v">{{ $brl($recebido) }}</div>
            <div class="s" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                @if($variacao !== null)
                    <span class="fin-pill {{ $variacao > 0 ? 'good' : ($variacao < 0 ? 'bad' : 'neutral') }}">{{ $variacao > 0 ? '▲ +' : ($variacao < 0 ? '▼ ' : '') }}{{ $variacao }}%</span>
                    <span>vs {{ $ateDia ? ($ateDia === 1 ? 'dia 1' : '1 a ' . $ateDia) . ' de ' : '' }}{{ mb_strtolower($mesNome($prevMonth)) }} ({{ $brl($recebidoAntes) }})</span>
                @else
                    <span>{{ $qtdRecebidos }} {{ $qtdRecebidos === 1 ? 'pagamento' : 'pagamentos' }}{{ $qtdRecebidos ? ' · média de ' . $brl($ticketMedio) : '' }}</span>
                @endif
            </div>
        </a>

        <a href="{{ route('personal.financial.payments', ['tab' => 'upcoming']) }}" class="fin-card fin-kpi">
            <svg class="go" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6"/></svg>
            <div class="l"><i style="background:#f59e0b"></i>Ainda vai entrar</div>
            <div class="v">{{ $brl($aReceber) }}</div>
            <div class="s">{{ $qtdAReceber ? $qtdAReceber . ' ' . ($qtdAReceber === 1 ? 'cobrança vence' : 'cobranças vencem') . ' até o fim do mês' : ($isCurrent ? 'Nenhuma cobrança em aberto no mês' : 'Mês já fechado') }}</div>
        </a>

        <a href="{{ route('personal.financial.payments', ['tab' => 'overdue']) }}" class="fin-card fin-kpi {{ $emAtraso > 0 ? 'alert' : '' }}">
            <svg class="go" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6"/></svg>
            <div class="l"><i style="background:#f43f5e"></i>Em atraso</div>
            <div class="v">{{ $brl($emAtraso) }}</div>
            <div class="s">{{ $alunosAtraso ? $alunosAtraso . ' ' . ($alunosAtraso === 1 ? 'aluno devendo' : 'alunos devendo') : 'Ninguém nos últimos 5 dias' }}</div>
        </a>

        <a href="{{ route('personal.students.index') }}" class="fin-card fin-kpi">
            <svg class="go" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6"/></svg>
            <div class="l"><i style="background:#8b5cf6"></i>Alunos ativos</div>
            <div class="v">{{ $alunosAtivos }}</div>
            @php
                $finPartes = array_filter([
                    $alunosBloqueados ? $alunosBloqueados . ' ' . ($alunosBloqueados === 1 ? 'bloqueado' : 'bloqueados') : null,
                    $alunosInativos ? $alunosInativos . ' ' . ($alunosInativos === 1 ? 'inativo' : 'inativos') : null,
                ]);
            @endphp
            <div class="s">{{ $finPartes ? implode(' · ', $finPartes) : 'Nenhum aluno bloqueado' }}</div>
        </a>
    </div>

    @include('personal.financial._billing-reminder')

    {{-- Gráfico + quem cobrar --}}
    <div class="fin-row">
        <div class="fin-card">
            <div class="fin-h">
                <div class="ico"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 20V10m6 10V4m6 16v-7m4 7H2"/></svg></div>
                <div><h2>Quanto entrou por mês</h2><small>Últimos 12 meses · clique numa barra para ver o mês</small></div>
            </div>
            <div class="fin-stats">
                <div>Total em {{ $month->year }}<b>{{ $brl($totalAno) }}</b></div>
                <div>Média por mês<b>{{ $brl($mediaMensal) }}</b></div>
                @if($melhorMes && $melhorMes['value'] > 0)
                    <div>Melhor mês<b>{{ $melhorMes['label'] }} · {{ $brl($melhorMes['value']) }}</b></div>
                @endif
            </div>
            <div style="height:240px"><canvas id="finChart"></canvas></div>
        </div>

        <div class="fin-card">
            <div class="fin-h">
                <div class="ico" style="background:#fff1f2;color:#e11d48"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
                <div><h2>Quem cobrar</h2><small>Atrasados e vencimentos da semana</small></div>
            </div>
            <div class="fin-tabs">
                <button type="button" :class="cobrar === 'atraso' && 'on'" @click="cobrar = 'atraso'">Atrasados @if($alunosAtraso)<span class="n">{{ $alunosAtraso }}</span>@endif</button>
                <button type="button" :class="cobrar === 'breve' && 'on'" @click="cobrar = 'breve'">Vencem em 7 dias @if($proximosVencimentos->count())<span class="n y">{{ $proximosVencimentos->count() }}</span>@endif</button>
            </div>

            <div x-show="cobrar === 'atraso'">
                @forelse($atrasados as $p)
                    @php $dias = $p->due_date ? (int) $p->due_date->diffInDays(today()) : 0; @endphp
                    <div class="fin-item">
                        <div class="fin-av red">{{ $inicial($p->student?->name) }}</div>
                        <div class="who"><b>{{ $p->student?->name ?? 'Aluno removido' }}</b><small>Venceu {{ $p->due_date?->format('d/m') }}</small></div>
                        <div class="amt"><b>{{ $brl($p->amount) }}</b><small style="color:#be123c">{{ $dias }} {{ $dias === 1 ? 'dia' : 'dias' }} de atraso</small></div>
                    </div>
                @empty
                    <div class="fin-empty">
                        <svg width="30" height="30" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Nenhum pagamento atrasado nos últimos 5 dias.
                    </div>
                @endforelse
                @if($atrasados->count() >= 6)
                    <div style="margin-top:8px"><a class="fin-link" href="{{ route('personal.financial.payments', ['tab' => 'overdue']) }}">Ver todos os atrasados →</a></div>
                @endif
            </div>

            <div x-show="cobrar === 'breve'" x-cloak>
                @forelse($proximosVencimentos as $sp)
                    @php $faltam = (int) today()->diffInDays($sp->due_date); @endphp
                    <div class="fin-item">
                        <div class="fin-av amber">{{ $inicial($sp->student?->name) }}</div>
                        <div class="who"><b>{{ $sp->student?->name }}</b><small>{{ $sp->financialPlan?->name }}</small></div>
                        <div class="amt"><b>{{ $brl($sp->amount()) }}</b><small style="color:#b45309">{{ $faltam === 0 ? 'vence hoje' : ($faltam === 1 ? 'vence amanhã' : 'vence ' . $sp->due_date->format('d/m')) }}</small></div>
                    </div>
                @empty
                    <div class="fin-empty">
                        <svg width="30" height="30" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        Nenhum vencimento nos próximos 7 dias.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Recebimentos + formas de pagamento --}}
    <div class="fin-row">
        <div class="fin-card">
            <div class="fin-h">
                <div class="ico" style="background:#ecfdf5;color:#059669"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></div>
                <div><h2>Últimos recebimentos</h2><small>Pagamentos registrados em {{ mb_strtolower($mesAtual) }}</small></div>
                <a class="fin-link r" href="{{ route('personal.financial.payments', ['tab' => 'paid']) }}">Ver todos →</a>
            </div>
            @forelse($ultimosRecebidos as $p)
                <div class="fin-item">
                    <div class="fin-av">{{ $inicial($p->student?->name) }}</div>
                    <div class="who"><b>{{ $p->student?->name ?? 'Aluno removido' }}</b><small>{{ $p->studentPlan?->financialPlan?->name ?? ($p->notes ?: 'Pagamento avulso') }}</small></div>
                    <div class="amt"><b style="color:#047857">+ {{ $brl($p->amount) }}</b><small style="color:var(--mute)">{{ $p->paid_at?->format('d/m') }} · {{ $metodoNome($p->payment_method) }}</small></div>
                </div>
            @empty
                <div class="fin-empty">
                    <svg width="30" height="30" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    Nenhum pagamento registrado em {{ mb_strtolower($mesAtual) }}.
                </div>
            @endforelse
        </div>

        <div class="fin-card">
            <div class="fin-h">
                <div class="ico"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg></div>
                <div><h2>Como pagaram</h2><small>Formas de pagamento no mês</small></div>
            </div>
            @if($formas->isEmpty())
                <div class="fin-empty">Sem pagamentos no mês.</div>
            @else
                <div class="fin-bar">
                    @foreach($formas as $f)
                        <span style="width:{{ $recebido > 0 ? round($f['valor'] / $recebido * 100, 1) : 0 }}%;background:{{ $corForma[$f['nome']] ?? '#94a3b8' }}" title="{{ $f['nome'] }}"></span>
                    @endforeach
                </div>
                <div class="fin-leg">
                    @foreach($formas as $f)
                        <div>
                            <i style="background:{{ $corForma[$f['nome']] ?? '#94a3b8' }}"></i>
                            {{ $f['nome'] }} <span>{{ $f['qtd'] }}× · {{ $recebido > 0 ? round($f['valor'] / $recebido * 100) : 0 }}%</span>
                            <b>{{ $brl($f['valor']) }}</b>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<script>
(function () {
    const rows = @json($receitaMensal);
    const sel = @json($mesKey);
    const base = @json(route('personal.financial.dashboard'));
    const el = document.getElementById('finChart');
    if (!el || !window.Chart) return;
    const ctx = el.getContext('2d');
    const g = ctx.createLinearGradient(0, 0, 0, 240);
    g.addColorStop(0, '#a855f7'); g.addColorStop(1, '#22d3ee');
    const brl = v => 'R$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: rows.map(r => r.label),
            datasets: [{
                data: rows.map(r => r.value),
                backgroundColor: rows.map(r => r.key === sel ? g : '#e4dcfd'),
                hoverBackgroundColor: rows.map(r => r.key === sel ? g : '#c4b5fd'),
                borderRadius: 8, borderSkipped: false, maxBarThickness: 38,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            onClick: (e, els) => { if (els.length) location.href = base + '?mes=' + rows[els[0].index].key; },
            onHover: (e, els) => { e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#6b6b80', font: { size: 11.5 } } },
                y: { beginAtZero: true, grid: { color: '#f1f1f6' }, border: { display: false },
                     ticks: { color: '#9a9ab0', font: { size: 11 }, maxTicksLimit: 5,
                              callback: v => v >= 1000 ? 'R$ ' + (v / 1000).toLocaleString('pt-BR') + ' mil' : 'R$ ' + v } }
            },
            plugins: {
                legend: { display: false },
                tooltip: { backgroundColor: '#14141c', padding: 10, displayColors: false,
                           callbacks: { label: c => brl(c.parsed.y) } }
            }
        }
    });
})();
</script>
@endsection
