@extends('admin.layout')

@section('page-title', 'Dashboard')

@php
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $change = $growth['month_change'];
@endphp

@section('admin-content')
<style>
    .ad-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 18px; }
    .ad-kpi { position: relative; overflow: hidden; padding: 20px 22px; border-radius: 18px; background: #111118; border: 1px solid rgba(255,255,255,.07); }
    .ad-kpi.hero { background: radial-gradient(80% 120% at 0% 0%, rgba(76,29,149,.9), transparent 60%), radial-gradient(70% 100% at 100% 100%, rgba(14,116,144,.8), transparent 60%), #160b2e; border-color: rgba(139,92,246,.35); }
    .ad-kpi small { display: block; padding-right: 46px; font-size: 12px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #9a9ab0; }
    .ad-kpi.hero small { color: #c4b5fd; }
    .ad-kpi b { display: block; margin-top: 8px; font-size: 30px; font-weight: 800; letter-spacing: -.02em; color: #fff; line-height: 1.1; }
    .ad-kpi span { display: block; margin-top: 6px; font-size: 13px; color: #8b8ba0; }
    .ad-kpi .up { color: #4ade80; } .ad-kpi .down { color: #fb7185; }
    .ad-kpi i.ic { position: absolute; right: 18px; top: 18px; width: 38px; height: 38px; border-radius: 12px; display: grid; place-items: center; font-size: 16px; color: #fff; background: var(--apx-grad); box-shadow: 0 0 18px rgba(139,92,246,.4); }

    .ad-chart { padding: 22px 24px 18px; border-radius: 20px; background: #111118; border: 1px solid rgba(255,255,255,.07); margin-bottom: 18px; }
    .ad-chart-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 14px; }
    .ad-chart-head h2 { font-size: 19px; font-weight: 800; color: #fff; margin: 0; }
    .ad-chart-head p { font-size: 13px; color: #8b8ba0; margin: 4px 0 0; }
    .ad-legend { display: flex; gap: 16px; font-size: 13px; color: #c9c9d6; }
    .ad-legend i { display: inline-block; width: 22px; height: 3px; border-radius: 3px; margin-right: 7px; vertical-align: middle; }
    .ad-chart-box { position: relative; height: 330px; }

    .ad-mini { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 18px; }
    .ad-mini div { padding: 14px 16px; border-radius: 14px; background: #111118; border: 1px solid rgba(255,255,255,.06); }
    .ad-mini small { display: block; font-size: 12px; color: #8b8ba0; }
    .ad-mini b { font-size: 21px; font-weight: 800; color: #fff; }

    @media (max-width: 1100px) { .ad-kpis, .ad-mini { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 560px) {
        .ad-kpis { grid-template-columns: 1fr; } .ad-kpi b { font-size: 26px; }
        .ad-chart { padding: 18px 14px 12px; } .ad-chart-box { height: 260px; }
    }
</style>

<div class="ad-kpis">
    <div class="ad-kpi hero">
        <i class="ic fas fa-coins"></i>
        <small>Faturamento do mês</small>
        <b>{{ $brl($growth['month_revenue']) }}</b>
        <span>
            @if($change === null) Mês anterior: {{ $brl($growth['last_month_revenue']) }}
            @else <em class="{{ $change >= 0 ? 'up' : 'down' }}" style="font-style:normal">{{ $change >= 0 ? '▲' : '▼' }} {{ abs($change) }}%</em> em relação ao mês anterior
            @endif
        </span>
    </div>
    <div class="ad-kpi">
        <i class="ic fas fa-chart-line"></i>
        <small>Faturamento total</small>
        <b>{{ $brl($growth['total_revenue']) }}</b>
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
            <p>Faturamento de cada mês (pagamentos desde {{ $growth['since'] }}) e total de personais cadastrados até o fim do mês.</p>
        </div>
        <div class="ad-legend">
            <span><i style="background:linear-gradient(90deg,#22d3ee,#6366f1)"></i>Faturamento</span>
            <span><i style="background:#a855f7"></i>Personais</span>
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
    const data = @json($growth);
    const ctx = el.getContext('2d');
    const grad = ctx.createLinearGradient(0, 0, el.clientWidth || 800, 0);
    grad.addColorStop(0, '#22d3ee'); grad.addColorStop(1, '#6366f1');
    const fill = ctx.createLinearGradient(0, 0, 0, 320);
    fill.addColorStop(0, 'rgba(34,211,238,.28)'); fill.addColorStop(1, 'rgba(99,102,241,0)');
    const brl = v => 'R$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    new Chart(el, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: [
                { label: 'Faturamento', data: data.revenue, yAxisID: 'y', borderColor: grad, backgroundColor: fill, fill: true, tension: .35, borderWidth: 3, pointRadius: 3, pointBackgroundColor: '#22d3ee' },
                { label: 'Personais', data: data.personals, yAxisID: 'y1', borderColor: '#a855f7', backgroundColor: '#a855f7', tension: .35, borderWidth: 3, pointRadius: 3, borderDash: [] },
            ],
        },
        options: {
            responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: { backgroundColor: '#000', borderColor: 'rgba(139,92,246,.4)', borderWidth: 1, padding: 12,
                    callbacks: { label: c => c.dataset.yAxisID === 'y' ? ' Faturamento: ' + brl(c.parsed.y) : ' Personais: ' + c.parsed.y } },
            },
            scales: {
                x: { grid: { color: 'rgba(255,255,255,.04)' }, ticks: { color: '#8b8ba0' } },
                y: { position: 'left', beginAtZero: true, grid: { color: 'rgba(255,255,255,.06)' }, ticks: { color: '#67e8f9', callback: v => brl(v).replace(',00', '') } },
                y1: { position: 'right', beginAtZero: true, grid: { display: false }, ticks: { color: '#c4b5fd', precision: 0 } },
            },
        },
    });
})();
</script>
@endsection
