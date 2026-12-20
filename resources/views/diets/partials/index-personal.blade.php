{{-- Lista de dietas do personal (tema claro). Variáveis: $diets, $search, $studentsWithoutDiet --}}
@php
    $kcalOf = function ($diet) {
        $total = 0;
        foreach ($diet->meals as $meal) {
            foreach ($meal->foods as $food) {
                if (preg_match('/\d[\d.,]*/', (string) $food->calories, $m)) {
                    $n = rtrim($m[0], '.,');
                    // "1.200" = mil e duzentos; "12,5" = doze e meio
                    $n = preg_match('/^\d{1,3}(\.\d{3})+$/', $n) ? str_replace('.', '', $n) : str_replace(',', '.', $n);
                    $total += (float) $n;
                }
            }
        }
        return (int) round($total);
    };
    // Cor do objetivo: emagrecer = coral, ganhar massa = roxo, manter/saúde = ciano.
    $goalTone = function (?string $goal) {
        $g = mb_strtolower((string) $goal);
        if (preg_match('/perd|emagre|gordura|defini|cut/u', $g)) return ['#f43f5e', 'rgba(244,63,94,.10)', 'Emagrecimento'];
        if (preg_match('/massa|hipertrof|ganh|bulk/u', $g)) return ['#8b5cf6', 'rgba(139,92,246,.10)', 'Ganho de massa'];
        if ($g !== '') return ['#0891b2', 'rgba(34,211,238,.12)', 'Saúde'];
        return ['#8a8aa0', '#f3f3f8', 'Sem objetivo'];
    };
    $active = $diets->where('is_active', true)->count();
    $thisMonth = $diets->filter(fn ($d) => $d->created_at && $d->created_at->isSameMonth(now()))->count();
    $counts = ['todos' => $diets->count(), 'ativos' => $active, 'inativos' => $diets->count() - $active];
@endphp

<style>
    .dt { padding: 24px 0 48px; display: flex; flex-direction: column; gap: 22px; }
    .dt-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; }
    .dt-title { margin-top: 6px; font-size: 28px; font-weight: 800; color: #0b0b12; }
    .dt-sub { margin-top: 4px; font-size: 14px; color: #6b6b80; }
    .dt-tools { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
    .dt-grid { display: grid; gap: 16px; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); }
    .dt-card { position: relative; display: flex; flex-direction: column; background: #fff; border: 1px solid #ececf3; border-radius: 16px; overflow: hidden; box-shadow: 0 6px 20px rgba(17, 17, 34, .04); transition: transform .15s, box-shadow .15s, border-color .15s; }
    .dt-card:hover { transform: translateY(-2px); border-color: #d9d3fb; box-shadow: 0 14px 34px rgba(99, 102, 241, .12); }
    .dt-card.is-off { opacity: .7; }
    .dt-strip { height: 4px; background: var(--tone); }
    .dt-body { padding: 16px 18px 14px; display: flex; flex-direction: column; gap: 12px; flex: 1; }
    .dt-who { display: flex; align-items: center; gap: 12px; }
    .dt-avatar { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #fff; background: var(--apx-grad); flex-shrink: 0; }
    .dt-student { font-size: 15px; font-weight: 700; color: #0b0b12; }
    .dt-plan { font-size: 13px; color: #6b6b80; display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden; }
    .dt-days { display: inline-flex; align-items: center; font-size: 12px; font-weight: 700; color: #6d28d9; background: #f3efff; border-radius: 999px; padding: 4px 10px; }
    .dt-goal { align-self: flex-start; display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 700; color: var(--tone); background: var(--tone-bg); border-radius: 999px; padding: 4px 10px; }
    .dt-goal::before { content: ""; width: 6px; height: 6px; border-radius: 99px; background: var(--tone); }
    .dt-metrics { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
    .dt-metric { background: #f7f7fb; border-radius: 10px; padding: 8px 10px; }
    .dt-metric b { display: block; font-size: 16px; font-weight: 700; color: #0b0b12; }
    .dt-metric span { font-size: 11px; color: #8a8aa0; }
    .dt-foot { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 18px; border-top: 1px solid #f0f0f5; background: #fcfcfe; }
    .dt-open { font-size: 13px; font-weight: 700; color: #7c3aed; }
    .dt-pdf { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 600; color: #6b6b80; padding: 5px 8px; border-radius: 8px; }
    .dt-pdf:hover { background: #f0f0f5; color: #0b0b12; }
    .dt-pill { position: absolute; top: 16px; right: 16px; }
    .dt-missing { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 14px 18px; border-radius: 14px; background: linear-gradient(135deg, rgba(34,211,238,.08), rgba(168,85,247,.08)); border: 1px solid #e9e5ff; }
    .dt-missing strong { font-size: 14px; color: #33334a; margin-right: 4px; }
    .dt-chipbtn { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: #5b21b6; background: #fff; border: 1px solid #ddd6fe; border-radius: 999px; padding: 5px 12px; }
    .dt-chipbtn:hover { border-color: #8b5cf6; }
    .dt-empty { text-align: center; padding: 48px 20px; border: 1.5px dashed #d9d3fb; border-radius: 16px; color: #6b6b80; }
</style>

<div class="dt" x-data="{ tab: 'todos' }">
    <div class="dt-head">
        <div>
            <span class="apx-eyebrow">Dietas</span>
            <h1 class="dt-title">Planos alimentares</h1>
            <p class="dt-sub">Todas as dietas dos seus alunos. Clique num card para ver ou editar.</p>
        </div>
        <a href="{{ route('diets.create') }}" class="apx-btn apx-btn-primary">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2.5" d="M12 5v14m7-7H5"/></svg>
            Nova dieta
        </a>
    </div>

    <div class="apx-stats">
        <div class="apx-stat">
            <div class="apx-stat-top">
                <p class="apx-stat-label">Total de dietas</p>
                <span class="apx-chip c-violet"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 0a2 2 0 110 4m0-4a2 2 0 100 4M6 20h12a2 2 0 002-2V9a2 2 0 00-2-2H6a2 2 0 00-2 2v9a2 2 0 002 2zm2-7h8m-8 4h5"/></svg></span>
            </div>
            <p class="apx-stat-value v-violet">{{ $counts['todos'] }}</p>
        </div>
        <div class="apx-stat">
            <div class="apx-stat-top">
                <p class="apx-stat-label">Ativas</p>
                <span class="apx-chip c-cyan"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg></span>
            </div>
            <p class="apx-stat-value " style="color:#0891b2">{{ $counts['ativos'] }}</p>
        </div>
        <div class="apx-stat">
            <div class="apx-stat-top">
                <p class="apx-stat-label">Criadas este mês</p>
                <span class="apx-chip c-blue"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></span>
            </div>
            <p class="apx-stat-value " style="color:#2563eb">{{ $thisMonth }}</p>
        </div>
        <div class="apx-stat">
            <div class="apx-stat-top">
                <p class="apx-stat-label">Alunos sem dieta</p>
                <span class="apx-chip c-amber"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/></svg></span>
            </div>
            <p class="apx-stat-value v-amber">{{ $studentsWithoutDiet->count() }}</p>
        </div>
    </div>

    @if($studentsWithoutDiet->isNotEmpty())
        <div class="dt-missing">
            <strong>Sem dieta ativa:</strong>
            @foreach($studentsWithoutDiet->take(8) as $st)
                <a href="{{ route('diets.create', ['student_id' => $st->id]) }}" class="dt-chipbtn" title="Criar dieta para {{ $st->name }}">+ {{ \Illuminate\Support\Str::of($st->name)->explode(' ')->first() }}</a>
            @endforeach
            @if($studentsWithoutDiet->count() > 8)
                <span class="dt-sub" style="margin:0;">e mais {{ $studentsWithoutDiet->count() - 8 }}</span>
            @endif
        </div>
    @endif

    <div class="dt-tools">
        <div class="apx-tabs">
            <button type="button" class="apx-tab" :class="tab === 'todos' && 'is-on'" @click="tab = 'todos'">Todas <span class="apx-count">{{ $counts['todos'] }}</span></button>
            <button type="button" class="apx-tab t-ativo" :class="tab === 'ativos' && 'is-on'" @click="tab = 'ativos'">Ativas <span class="apx-count">{{ $counts['ativos'] }}</span></button>
            <button type="button" class="apx-tab t-inativo" :class="tab === 'inativos' && 'is-on'" @click="tab = 'inativos'">Inativas <span class="apx-count">{{ $counts['inativos'] }}</span></button>
        </div>
        <form method="GET" action="{{ route('diets.index') }}" class="apx-search">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-4.35-4.35m1.1-4.4a7.5 7.5 0 11-15 0 7.5 7.5 0 0115 0z"/></svg>
            <input type="text" name="q" value="{{ $search ?? '' }}" placeholder="Buscar pelo nome do aluno...">
            @if(!empty($search))
                <a href="{{ route('diets.index') }}" class="dt-pdf" style="position:absolute;right:6px;top:50%;transform:translateY(-50%);">Limpar</a>
            @endif
        </form>
    </div>

    @if($diets->isEmpty())
        <div class="dt-empty">
            <p style="font-weight:700;color:#33334a;">{{ !empty($search) ? 'Nenhuma dieta encontrada para "' . $search . '"' : 'Você ainda não criou nenhuma dieta' }}</p>
            <a href="{{ route('diets.create') }}" class="apx-btn apx-btn-primary" style="margin-top:14px;">Criar dieta</a>
        </div>
    @else
        <div class="dt-grid">
            @foreach($diets as $diet)
                @php
                    [$tone, $toneBg, $toneLabel] = $goalTone($diet->goal);
                    $kcal = $kcalOf($diet);
                    $studentName = $diet->student->name ?? 'Aluno removido';
                @endphp
                <a href="{{ route('diets.show', $diet) }}" class="dt-card {{ $diet->is_active ? '' : 'is-off' }}" style="--tone: {{ $tone }}; --tone-bg: {{ $toneBg }};"
                   x-show="tab === 'todos' || (tab === 'ativos') === {{ $diet->is_active ? 'true' : 'false' }}">
                    <div class="dt-strip"></div>
                    <span class="apx-pill {{ $diet->is_active ? 'apx-pill-ativo' : 'apx-pill-inativo' }} dt-pill">{{ $diet->is_active ? 'Ativa' : 'Inativa' }}</span>
                    <div class="dt-body">
                        <div class="dt-who">
                            <div class="dt-avatar">{{ mb_strtoupper(mb_substr($studentName, 0, 1)) }}</div>
                            <div style="min-width:0;padding-right:56px;">
                                <p class="dt-student">{{ $studentName }}</p>
                                <p class="dt-plan">{{ $diet->name }}</p>
                            </div>
                        </div>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;">
                            <span class="dt-goal" title="{{ $diet->goal }}">{{ $diet->goal ? \Illuminate\Support\Str::limit($diet->goal, 34) : $toneLabel }}</span>
                            @if($diet->hasDays())<span class="dt-days">{{ $diet->daysLabel() }}</span>@endif
                        </div>
                        <div class="dt-metrics">
                            <div class="dt-metric"><b>{{ $diet->meals->count() }}</b><span>refeições</span></div>
                            <div class="dt-metric"><b>{{ $kcal > 0 ? number_format($kcal, 0, ',', '.') : '—' }}</b><span>kcal/dia</span></div>
                            <div class="dt-metric"><b>{{ $diet->created_at?->format('d/m') }}</b><span>criada em</span></div>
                        </div>
                    </div>
                    <div class="dt-foot">
                        <span class="dt-open">Ver dieta →</span>
                        <span class="dt-pdf" onclick="event.preventDefault();event.stopPropagation();window.open('{{ route('diets.pdf', $diet) }}','_blank')">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M6 20h12a2 2 0 002-2V8l-6-6H6a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            PDF
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
