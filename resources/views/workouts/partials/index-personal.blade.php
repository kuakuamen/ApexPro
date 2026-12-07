{{-- Lista de treinos do personal (tema claro). Variáveis: $workouts, $search, $lastTrainedAt, $studentsWithoutWorkout --}}
@php
    $search = $search ?? '';
    $lastTrainedAt = $lastTrainedAt ?? collect();
    $studentsWithoutWorkout = $studentsWithoutWorkout ?? collect();
    $today = now()->startOfDay();
    // Dias desde o último exercício marcado pelo aluno (null = nunca marcou)
    $daysSince = function ($studentId) use ($lastTrainedAt, $today) {
        $d = $lastTrainedAt[$studentId] ?? null;
        return $d ? (int) \Carbon\Carbon::parse($d)->startOfDay()->diffInDays($today) : null;
    };
    $sinceLabel = fn (?int $n) => $n === null ? 'nunca' : ($n === 0 ? 'hoje' : ($n === 1 ? 'ontem' : "há $n dias"));
    $active = $workouts->where('is_active', true);
    $trainedWeek = $active->pluck('student_id')->unique()->filter(fn ($id) => ($n = $daysSince($id)) !== null && $n <= 7)->count();
    $stopped = $active->filter(fn ($w) => ($n = $daysSince($w->student_id)) === null || $n > 7)->count();
    $counts = ['todos' => $workouts->count(), 'ativos' => $active->count(), 'inativos' => $workouts->count() - $active->count()];
    $palette = ['#8b5cf6', '#22d3ee', '#6366f1', '#10b981', '#f59e0b', '#f43f5e'];
@endphp

<style>
    .wk { padding: 24px 0 48px; display: flex; flex-direction: column; gap: 22px; }
    .wk-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; }
    .wk-title { margin-top: 6px; font-size: 28px; font-weight: 800; color: #0b0b12; }
    .wk-sub { margin-top: 4px; font-size: 14px; color: #6b6b80; }
    .wk-tools { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
    .wk-grid { display: grid; gap: 16px; grid-template-columns: repeat(auto-fill, minmax(310px, 1fr)); }
    .wk-card { position: relative; display: flex; flex-direction: column; background: #fff; border: 1px solid #ececf3; border-radius: 16px; overflow: hidden; box-shadow: 0 6px 20px rgba(17, 17, 34, .04); transition: transform .15s, box-shadow .15s, border-color .15s; }
    .wk-card:hover { transform: translateY(-2px); border-color: #d9d3fb; box-shadow: 0 14px 34px rgba(99, 102, 241, .12); }
    .wk-card.is-off { opacity: .7; }
    .wk-strip { height: 4px; background: var(--tone); }
    .wk-body { padding: 16px 18px 14px; display: flex; flex-direction: column; gap: 12px; flex: 1; color: inherit; }
    .wk-who { display: flex; align-items: center; gap: 12px; }
    .wk-avatar { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #fff; background: var(--apx-grad); flex-shrink: 0; }
    .wk-student { font-size: 15px; font-weight: 700; color: #0b0b12; }
    .wk-plan { font-size: 13px; color: #6b6b80; display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden; }
    .wk-goal { align-self: flex-start; display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 700; color: #6d28d9; background: rgba(139, 92, 246, .10); border-radius: 999px; padding: 4px 10px; max-width: 100%; }
    .wk-days { display: flex; flex-wrap: wrap; gap: 6px; }
    .wk-day { font-size: 12px; font-weight: 600; color: #33334a; background: #f3f3f8; border-radius: 8px; padding: 3px 8px; }
    .wk-day b { color: var(--tone); margin-right: 3px; }
    .wk-metrics { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
    .wk-metric { background: #f7f7fb; border-radius: 10px; padding: 8px 10px; }
    .wk-metric b { display: block; font-size: 16px; font-weight: 700; color: #0b0b12; }
    .wk-metric span { font-size: 11px; color: #8a8aa0; }
    .wk-metric.warn { background: #fff7ed; }
    .wk-metric.warn b { color: #c2410c; }
    .wk-metric.good b { color: #059669; }
    .wk-foot { display: flex; align-items: center; gap: 4px; padding: 10px 14px 10px 18px; border-top: 1px solid #f0f0f5; background: #fcfcfe; }
    .wk-open { font-size: 13px; font-weight: 700; color: #7c3aed; margin-right: auto; }
    .wk-act { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 600; color: #6b6b80; padding: 5px 8px; border-radius: 8px; }
    .wk-act:hover { background: #f0f0f5; color: #0b0b12; }
    .wk-pill { position: absolute; top: 16px; right: 16px; }
    .wk-missing { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 14px 18px; border-radius: 14px; background: linear-gradient(135deg, rgba(34,211,238,.08), rgba(168,85,247,.08)); border: 1px solid #e9e5ff; }
    .wk-missing strong { font-size: 14px; color: #33334a; margin-right: 4px; }
    .wk-chipbtn { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: #5b21b6; background: #fff; border: 1px solid #ddd6fe; border-radius: 999px; padding: 5px 12px; }
    .wk-chipbtn:hover { border-color: #8b5cf6; }
    .wk-empty { text-align: center; padding: 48px 20px; border: 1.5px dashed #d9d3fb; border-radius: 16px; color: #6b6b80; }
</style>

<div class="wk" x-data="{ tab: 'todos' }">
    <div class="wk-head">
        <div>
            <span class="apx-eyebrow">Treinos</span>
            <h1 class="wk-title">Treinos dos alunos</h1>
            <p class="wk-sub">Todos os treinos que você montou. Clique num card para ver o treino completo.</p>
        </div>
        <a href="{{ route('workouts.create') }}" class="apx-btn apx-btn-primary">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2.5" d="M12 5v14m7-7H5"/></svg>
            Novo treino
        </a>
    </div>

    <div class="apx-stats">
        <div class="apx-stat">
            <div class="apx-stat-top">
                <p class="apx-stat-label">Treinos ativos</p>
                <span class="apx-chip c-violet"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg></span>
            </div>
            <p class="apx-stat-value v-violet">{{ $counts['ativos'] }}</p>
            <p class="apx-stat-sub">{{ $counts['todos'] }} no total</p>
        </div>
        <div class="apx-stat">
            <div class="apx-stat-top">
                <p class="apx-stat-label">Treinaram na semana</p>
                <span class="apx-chip c-cyan"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg></span>
            </div>
            <p class="apx-stat-value" style="color:#0891b2">{{ $trainedWeek }}</p>
            <p class="apx-stat-sub">alunos marcaram exercício nos últimos 7 dias</p>
        </div>
        <div class="apx-stat">
            <div class="apx-stat-top">
                <p class="apx-stat-label">Parados há mais de 7 dias</p>
                <span class="apx-chip c-amber"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></span>
            </div>
            <p class="apx-stat-value v-amber">{{ $stopped }}</p>
            <p class="apx-stat-sub">com treino ativo, mas sem marcar exercício</p>
        </div>
        <div class="apx-stat">
            <div class="apx-stat-top">
                <p class="apx-stat-label">Alunos sem treino</p>
                <span class="apx-chip c-blue"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg></span>
            </div>
            <p class="apx-stat-value" style="color:#2563eb">{{ $studentsWithoutWorkout->count() }}</p>
            <p class="apx-stat-sub">alunos ativos sem treino ativo</p>
        </div>
    </div>

    @if($studentsWithoutWorkout->isNotEmpty())
        <div class="wk-missing">
            <strong>Sem treino ativo:</strong>
            @foreach($studentsWithoutWorkout->take(8) as $st)
                <a href="{{ route('workouts.create', ['student_id' => $st->id]) }}" class="wk-chipbtn" title="Montar treino para {{ $st->name }}">+ {{ \Illuminate\Support\Str::of($st->name)->explode(' ')->first() }}</a>
            @endforeach
            @if($studentsWithoutWorkout->count() > 8)
                <span class="wk-sub" style="margin:0;">e mais {{ $studentsWithoutWorkout->count() - 8 }}</span>
            @endif
        </div>
    @endif

    <div class="wk-tools">
        <div class="apx-tabs">
            <button type="button" class="apx-tab" :class="tab === 'todos' && 'is-on'" @click="tab = 'todos'">Todos <span class="apx-count">{{ $counts['todos'] }}</span></button>
            <button type="button" class="apx-tab t-ativo" :class="tab === 'ativos' && 'is-on'" @click="tab = 'ativos'">Ativos <span class="apx-count">{{ $counts['ativos'] }}</span></button>
            <button type="button" class="apx-tab t-inativo" :class="tab === 'inativos' && 'is-on'" @click="tab = 'inativos'">Inativos <span class="apx-count">{{ $counts['inativos'] }}</span></button>
        </div>
        <form method="GET" action="{{ route('workouts.index') }}" class="apx-search">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-4.35-4.35m1.1-4.4a7.5 7.5 0 11-15 0 7.5 7.5 0 0115 0z"/></svg>
            <input type="text" name="q" value="{{ $search }}" placeholder="Buscar pelo aluno ou nome do treino...">
            @if($search !== '')
                <a href="{{ route('workouts.index') }}" class="wk-act" style="position:absolute;right:6px;top:50%;transform:translateY(-50%);">Limpar</a>
            @endif
        </form>
    </div>

    @if($workouts->isEmpty())
        <div class="wk-empty">
            <p style="font-weight:700;color:#33334a;">{{ $search !== '' ? 'Nenhum treino encontrado para "' . $search . '"' : 'Você ainda não montou nenhum treino' }}</p>
            <a href="{{ route('workouts.create') }}" class="apx-btn apx-btn-primary" style="margin-top:14px;">Montar treino</a>
        </div>
    @else
        <div class="wk-grid">
            @foreach($workouts as $workout)
                @php
                    $tone = $palette[$workout->student_id % count($palette)];
                    $studentName = $workout->student->name ?? 'Aluno removido';
                    $exCount = $workout->days->sum(fn ($d) => $d->exercises->count());
                    $since = $daysSince($workout->student_id);
                    $late = $workout->is_active && ($since === null || $since > 7);
                @endphp
                <div class="wk-card {{ $workout->is_active ? '' : 'is-off' }}" style="--tone: {{ $tone }};"
                     x-show="tab === 'todos' || (tab === 'ativos') === {{ $workout->is_active ? 'true' : 'false' }}">
                    <div class="wk-strip"></div>
                    <span class="apx-pill {{ $workout->is_active ? 'apx-pill-ativo' : 'apx-pill-inativo' }} wk-pill">{{ $workout->is_active ? 'Ativo' : 'Inativo' }}</span>
                    <a href="{{ route('workouts.show', $workout) }}" class="wk-body">
                        <div class="wk-who">
                            <div class="wk-avatar">{{ mb_strtoupper(mb_substr($studentName, 0, 1)) }}</div>
                            <div style="min-width:0;padding-right:56px;">
                                <p class="wk-student">{{ $studentName }}</p>
                                <p class="wk-plan">{{ $workout->name }}</p>
                            </div>
                        </div>
                        @if($workout->goal)
                            <span class="wk-goal" title="{{ $workout->goal }}">🎯 {{ \Illuminate\Support\Str::limit($workout->goal, 34) }}</span>
                        @endif
                        @if($workout->days->isNotEmpty())
                            <div class="wk-days">
                                @foreach($workout->days->sortBy('order')->take(6) as $day)
                                    <span class="wk-day"><b>{{ $loop->iteration }}</b>{{ \Illuminate\Support\Str::limit($day->name, 18) }}</span>
                                @endforeach
                            </div>
                        @endif
                        <div class="wk-metrics">
                            <div class="wk-metric"><b>{{ $workout->days->count() }}</b><span>{{ $workout->days->count() === 1 ? 'dia' : 'dias' }}</span></div>
                            <div class="wk-metric"><b>{{ $exCount }}</b><span>exercícios</span></div>
                            @if($workout->is_active)
                                <div class="wk-metric {{ $late ? 'warn' : 'good' }}" title="Última vez que o aluno marcou exercício feito">
                                    <b>{{ $sinceLabel($since) }}</b><span>último treino</span>
                                </div>
                            @else
                                <div class="wk-metric"><b>{{ $workout->created_at?->format('d/m/y') }}</b><span>criado em</span></div>
                            @endif
                        </div>
                    </a>
                    <div class="wk-foot">
                        <a href="{{ route('workouts.show', $workout) }}" class="wk-open">Ver treino →</a>
                        <a href="{{ route('workouts.edit', $workout) }}" class="wk-act">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            Editar
                        </a>
                        <a href="{{ route('workouts.pdf', $workout) }}" class="wk-act" target="_blank">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M6 20h12a2 2 0 002-2V8l-6-6H6a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            PDF
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
