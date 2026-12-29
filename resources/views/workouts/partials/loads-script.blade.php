{{-- Chart.js e o componente da aba Cargas: incluir uma vez na página, fora de <template> --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    function workoutLoads(series) {
        // Barras: uma por treino (os últimos 12), com o peso escrito em cima; a última em roxo forte
        const MAX = 12;
        const FONT = 'Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif';
        const fmt = v => String(v).replace('.', ',');
        const topLabels = {
            id: 'apxTopLabels',
            afterDatasetsDraw(chart) {
                const { ctx } = chart;
                const data = chart.data.datasets[0].data;
                ctx.save();
                ctx.font = '700 11px ' + FONT;
                ctx.textAlign = 'center';
                chart.getDatasetMeta(0).data.forEach((bar, i) => {
                    ctx.fillStyle = i === data.length - 1 ? '#6d28d9' : '#64748b';
                    ctx.fillText(fmt(data[i]), bar.x, bar.y - 6);
                });
                ctx.restore();
            },
        };
        return {
            drawn: false,
            init() { if (this.tab === 'cargas') this.$nextTick(() => this.draw()); },
            draw() {
                if (this.drawn || typeof Chart === 'undefined') return;
                this.drawn = true;
                this.$nextTick(() => series.forEach(s => {
                    const el = document.getElementById(s.id);
                    if (!el) return;
                    const from = Math.max(0, s.top.length - MAX);
                    const labels = s.labels.slice(from), top = s.top.slice(from), reps = s.reps.slice(from), volume = s.volume.slice(from);
                    const min = Math.min(...top);
                    new Chart(el, {
                        type: 'bar',
                        plugins: [topLabels],
                        data: { labels, datasets: [{ data: top, borderRadius: 8, borderSkipped: false, maxBarThickness: 34,
                            backgroundColor: c => {
                                if (c.dataIndex !== top.length - 1) return '#ddd6fe';
                                const a = c.chart.chartArea;
                                if (!a) return '#7c3aed';
                                const g = c.chart.ctx.createLinearGradient(0, a.bottom, 0, a.top);
                                g.addColorStop(0, '#22d3ee'); g.addColorStop(1, '#7c3aed');
                                return g;
                            },
                            hoverBackgroundColor: top.map((v, i) => i === top.length - 1 ? '#6d28d9' : '#c4b5fd') }] },
                        options: {
                            responsive: true, maintainAspectRatio: false, animation: { duration: 400 },
                            layout: { padding: { top: 20 } },
                            plugins: { legend: { display: false }, tooltip: { displayColors: false, callbacks: {
                                title: c => 'Treino de ' + c[0].label,
                                label: c => {
                                    const r = reps[c.dataIndex], v = volume[c.dataIndex];
                                    return [fmt(c.parsed.y) + ' kg' + (r ? ' × ' + r + ' reps' : '')].concat(v ? ['Volume do dia: ' + v.toLocaleString('pt-BR') + ' kg'] : []);
                                } } } },
                            scales: {
                                x: { grid: { display: false }, border: { display: false }, ticks: { color: '#94a3b8', font: { size: 10.5, family: FONT }, maxRotation: 0, autoSkip: true } },
                                y: { display: false, beginAtZero: false, min: Math.max(0, Math.floor(min * 0.8)) },
                            },
                        },
                    });
                }));
            },
        };
    }
</script>
