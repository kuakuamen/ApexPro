@extends('admin.layout')

@section('page-title', 'Dashboard')

@php
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $change = $growth['month_change'];
@endphp

@section('admin-content')
<script>try { if (localStorage.getItem('apx-admin-hide-money') === '1') document.documentElement.classList.add('ad-money-hidden'); } catch (e) {}</script>
<style>
    .ad-bar { display: flex; justify-content: flex-end; margin: -8px 0 14px; }
    .ad-eye { display: inline-flex; align-items: center; gap: 8px; height: 36px; padding: 0 14px 0 11px; border-radius: 10px; font-size: 13px; font-weight: 500; color: #5b5b70; border: 1px solid #ececf3; background: #fafafd; cursor: pointer; transition: color .15s, border-color .15s; }
    .ad-eye:hover { color: #7c3aed; border-color: #d8ccff; }
    .ad-eye svg { width: 18px; height: 18px; }
    .ad-eye .ic-closed, .ad-eye .t-show { display: none; }
    .ad-money-hidden .ad-eye .ic-open, .ad-money-hidden .ad-eye .t-hide { display: none; }
    .ad-money-hidden .ad-eye .ic-closed, .ad-money-hidden .ad-eye .t-show { display: inline; }
    .ad-kpi .ad-m-mask, .ad-m-mask { display: none; letter-spacing: .12em; }
    .ad-kpi .ad-m-real { display: inline; }
    .ad-money-hidden .ad-m-real, .ad-money-hidden .ad-kpi .ad-m-real { display: none; }
    .ad-money-hidden .ad-m-mask, .ad-money-hidden .ad-kpi .ad-m-mask { display: inline; }
    .ad-toggle { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 500; color: #33334a; cursor: pointer; user-select: none; }
    .ad-toggle input { appearance: none; width: 34px; height: 20px; border-radius: 99px; background: #e3e3ec; position: relative; cursor: pointer; transition: background .15s; margin: 0; }
    .ad-toggle input::after { content: ''; position: absolute; top: 2px; left: 2px; width: 16px; height: 16px; border-radius: 50%; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.2); transition: transform .15s; }
    .ad-toggle input:checked { background: #94a3b8; }
    .ad-toggle input:checked::after { transform: translateX(14px); }
    .ad-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 18px; }
    .ad-kpi { position: relative; overflow: hidden; padding: 20px 22px; border-radius: 18px; background: #fff; border: 1px solid #ececf3; box-shadow: 0 1px 3px rgba(17,17,34,.05); }
    .ad-kpi.hero { background: radial-gradient(80% 120% at 0% 0%, rgba(76,29,149,.9), transparent 60%), radial-gradient(70% 100% at 100% 100%, rgba(14,116,144,.8), transparent 60%), #160b2e; border-color: rgba(139,92,246,.35); }
    .ad-kpi small { display: block; padding-right: 46px; font-size: 13px; font-weight: 500; color: #6b6b80; }
    .ad-kpi.hero small { color: #c4b5fd; }
    .ad-kpi b { display: block; margin-top: 10px; font-size: 28px; font-weight: 700; letter-spacing: -.02em; color: #0b0b12; line-height: 1.1; font-variant-numeric: tabular-nums; }
    .ad-kpi.hero b { color: #fff; }
    .ad-kpi > span { display: block; margin-top: 8px; font-size: 13px; color: #6b6b80; }
    .ad-kpi.hero > span { color: #c9c9d6; }
    .ad-kpi .up { color: #059669; font-weight: 600; } .ad-kpi .down { color: #e11d48; font-weight: 600; } .ad-kpi.hero .up { color: #4ade80; } .ad-kpi.hero .down { color: #fb7185; }
    .ad-kpi i.ic { position: absolute; right: 18px; top: 18px; width: 38px; height: 38px; border-radius: 12px; display: grid; place-items: center; font-size: 16px; color: #fff; background: var(--apx-grad); box-shadow: 0 6px 14px rgba(99,102,241,.3); }

    .ad-chart { padding: 22px 24px 18px; border-radius: 20px; background: #fff; border: 1px solid #ececf3; box-shadow: 0 1px 3px rgba(17,17,34,.05); margin-bottom: 18px; }
    .ad-chart-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 14px; }
    .ad-chart-head h2 { font-size: 18px; font-weight: 700; color: #0b0b12; margin: 0; }
    .ad-chart-head p { font-size: 13px; color: #6b6b80; margin: 4px 0 0; }
    .ad-legend { display: flex; align-items: center; flex-wrap: wrap; gap: 16px; font-size: 13px; color: #33334a; font-weight: 500; }
    .ad-legend i { display: inline-block; width: 22px; height: 3px; border-radius: 3px; margin-right: 7px; vertical-align: middle; }
    .ad-chart-box { position: relative; height: 330px; }

    .ad-mini { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 18px; }
    .ad-mini div { padding: 14px 16px; border-radius: 14px; background: #fff; border: 1px solid #ececf3; }
    .ad-mini small { display: block; font-size: 13px; color: #6b6b80; }
    .ad-mini b { font-size: 21px; font-weight: 700; color: #0b0b12; font-variant-numeric: tabular-nums; }

    @media (max-width: 1100px) { .ad-kpis, .ad-mini { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 560px) {
        .ad-kpis { grid-template-columns: 1fr; } .ad-kpi b { font-size: 26px; }
        .ad-chart { padding: 18px 14px 12px; } .ad-chart-box { height: 260px; }
    }
</style>

<div class="ad-bar">
    <button type="button" class="ad-eye" id="adEye" aria-label="Mostrar ou esconder valores"><svg class="ic-open" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/><circle cx="12" cy="12" r="3" stroke-width="2"/></svg><svg class="ic-closed" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3l18 18M10.58 10.58a2 2 0 002.83 2.83M9.88 5.09A9.77 9.77 0 0112 5c4.48 0 8.27 2.94 9.54 7a9.96 9.96 0 01-2.39 3.88M6.23 6.23A9.97 9.97 0 002.46 12c1.27 4.06 5.06 7 9.54 7 1.67 0 3.24-.41 4.62-1.13"/></svg><span class="t-hide">Esconder valores</span><span class="t-show">Mostrar valores</span></button>
</div>

<div class="ad-kpis">
    <div class="ad-kpi hero">
        <i class="ic fas fa-coins"></i>
        <small>Faturamento do mês</small>
        <b><span class="ad-m-real">{{ $brl($growth['month_revenue']) }}</span><span class="ad-m-mask">R$ •••••</span></b>
        <span>
            @if($change === null) Mês anterior: <span class="ad-m-real">{{ $brl($growth['last_month_revenue']) }}</span><span class="ad-m-mask">R$ •••••</span>
            @else <em class="{{ $change >= 0 ? 'up' : 'down' }}" style="font-style:normal">{{ $change >= 0 ? '▲' : '▼' }} {{ abs($change) }}%</em> em relação ao mês anterior
            @endif
        </span>
    </div>
    <div class="ad-kpi">
        <i class="ic fas fa-chart-line"></i>
        <small>Faturamento total</small>
        <b><span class="ad-m-real">{{ $brl($growth['total_revenue']) }}</span><span class="ad-m-mask">R$ •••••</span></b>
        <span>Assinaturas pagas desde {{ $growth['since'] }}</span>
    </div>
    <div class="ad-kpi">
        <i class="ic fas fa-dumbbell"></i>
        <small>Personais ativos</small>
        <b>{{ $stats['active_personals'] }}</b>
        <span>de {{ $stats['total_personals'] }} cadastrados · {{ $stats['inactive_personals'] }} inativos</span>
    </div>
    <div class="ad-kpi">
        <i class="ic fas fa-user-plus"></i>
        <small>Novos personais no mês</small>
        <b>{{ $growth['new_personals'] }}</b>
        <span>Cadastrados desde o dia 1º</span>
    </div>
</div>

<div class="ad-chart">
    <div class="ad-chart-head">
        <div>
            <h2>Crescimento do Apex</h2>
            <p>Faturamento de cada mês (pagamentos desde {{ $growth['since'] }}) e personais ativos no fim de cada mês.</p>
        </div>
        <div class="ad-legend">
            <span><i style="background:linear-gradient(90deg,#22d3ee,#6366f1)"></i>Faturamento</span>
            <span><i style="background:#a855f7"></i>Personais ativos</span>
            <span id="adInLegend" hidden><i style="background:#94a3b8"></i>Inativos</span>
            <label class="ad-toggle"><input type="checkbox" id="adInactive"> Mostrar inativos</label>
        </div>
    </div>
    <div class="ad-chart-box"><canvas id="adGrowth" aria-label="Gráfico de faturamento e personais por mês"></canvas></div>
</div>

<div class="ad-mini">
    <div><small>Alunos</small><b>{{ $stats['total_students'] }}</b></div>
    <div><small>Avaliações feitas</small><b>{{ $stats['total_assessments'] }}</b></div>
    <div><small>Treinos</small><b>{{ $stats['total_workouts'] }}</b></div>
    <div><small>Dietas</small><b>{{ $stats['total_diets'] }}</b></div>
</div>

<div class="card">
    <div class="card-header">
        <i class="fas fa-bolt"></i> Ações Rápidas
    </div>
    <div class="card-body">
        <div class="d-flex gap-3 flex-wrap">
            <a href="{{ route('admin.personals.create') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i> Novo Personal
            </a>
            <a href="{{ route('admin.personals.index') }}" class="btn btn-secondary">
                <i class="fas fa-list"></i> Gerenciar Personals
            </a>
            <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">
                <i class="fas fa-users"></i> Ver Usuários
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    const el = document.getElementById('adGrowth');
    if (!el || !window.Chart) return;
    Chart.defaults.font.family = 'Inter, sans-serif';
    const data = @json($growth);
    const ctx = el.getContext('2d');
    const grad = ctx.createLinearGradient(0, 0, el.clientWidth || 800, 0);
    grad.addColorStop(0, '#22d3ee'); grad.addColorStop(1, '#6366f1');
    const fill = ctx.createLinearGradient(0, 0, 0, 320);
    fill.addColorStop(0, 'rgba(34,211,238,.18)'); fill.addColorStop(1, 'rgba(99,102,241,0)');
    const hidden = () => document.documentElement.classList.contains('ad-money-hidden');
    const brl = v => hidden() ? 'R$ •••••' : 'R$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const chart = new Chart(el, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: [
                { label: 'Faturamento', data: data.revenue, yAxisID: 'y', borderColor: grad, backgroundColor: fill, fill: true, tension: .35, borderWidth: 3, pointRadius: 3, pointBackgroundColor: '#22d3ee' },
                { label: 'Personais ativos', data: data.active, yAxisID: 'y1', borderColor: '#a855f7', backgroundColor: '#a855f7', tension: .35, borderWidth: 3, pointRadius: 3 },
                { label: 'Inativos', data: data.inactive, yAxisID: 'y1', borderColor: '#94a3b8', backgroundColor: '#94a3b8', tension: .35, borderWidth: 2, pointRadius: 3, borderDash: [6, 5], hidden: true },
            ],
        },
        options: {
            responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: { backgroundColor: '#0b0b12', titleFont: { family: 'Inter' }, bodyFont: { family: 'Inter' }, borderColor: 'rgba(139,92,246,.4)', borderWidth: 1, padding: 12,
                    callbacks: { label: c => c.dataset.yAxisID === 'y' ? ' Faturamento: ' + brl(c.parsed.y) : ' ' + c.dataset.label + ': ' + c.parsed.y } },
            },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#6b6b80', font: { family: 'Inter' } } },
                y: { position: 'left', beginAtZero: true, grid: { color: '#f0f0f5' }, border: { display: false }, ticks: { color: '#0e7490', font: { family: 'Inter' }, callback: v => hidden() ? '•••' : brl(v).replace(',00', '') } },
                y1: { position: 'right', beginAtZero: true, grid: { display: false }, border: { display: false }, ticks: { color: '#7c3aed', precision: 0, font: { family: 'Inter' } } },
            },
        },
    });
    const inBox = document.getElementById('adInactive');
    inBox.addEventListener('change', () => { chart.setDatasetVisibility(2, inBox.checked); document.getElementById('adInLegend').hidden = !inBox.checked; chart.update(); });
    window.adChart = chart;
})();
document.getElementById('adEye').addEventListener('click', () => {
    const h = document.documentElement.classList.toggle('ad-money-hidden');
    try { localStorage.setItem('apx-admin-hide-money', h ? '1' : '0'); } catch (e) {}
    if (window.adChart) window.adChart.update();
});
</script>
@endsection
