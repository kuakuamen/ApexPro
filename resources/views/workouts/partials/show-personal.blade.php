{{-- Treino por dentro, visão do personal (tema claro). Variáveis do WorkoutPlanController@show: $workout, $execution --}}
@php
    $execution = $execution ?? ['last' => null, 'days_30' => 0, 'total_days' => 0, 'last_by_day' => [], 'times_by_day' => []];
    $studentName = $workout->student->name ?? 'Aluno';
    $days = $workout->days->sortBy('order')->values();
    $exCount = $days->sum(fn ($d) => $d->exercises->count());
    $setsCount = $days->sum(fn ($d) => $d->exercises->sum(fn ($e) => (int) $e->sets));
    $today = now()->startOfDay();
    $ago = function ($date) use ($today) {
        if (! $date) return null;
        $n = (int) \Carbon\Carbon::parse($date)->startOfDay()->diffInDays($today);
        return $n === 0 ? 'hoje' : ($n === 1 ? 'ontem' : "há $n dias");
    };
    $lastAgo = $ago($execution['last']);
    $lastDays = $execution['last'] ? (int) \Carbon\Carbon::parse($execution['last'])->startOfDay()->diffInDays($today) : null;
    $palette = ['#8b5cf6', '#22d3ee', '#6366f1', '#10b981', '#f59e0b', '#f43f5e', '#3b82f6', '#84cc16'];
    $firstName = \Illuminate\Support\Str::of($studentName)->explode(' ')->first();
@endphp

<style>
    .ws { padding: 24px 0 48px; display: flex; flex-direction: column; gap: 20px; }
    .ws-back { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: #6b6b80; }
    .ws-back:hover { color: #7c3aed; }
    .ws-hero-top { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 16px; }
    .ws-who { display: flex; align-items: center; gap: 14px; }
    .ws-avatar { width: 54px; height: 54px; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 22px; font-weight: 800; color: #fff; background: var(--apx-grad); box-shadow: 0 0 24px rgba(139, 92, 246, .45); }
    .ws-name { font-size: 26px; font-weight: 800; color: #fff; line-height: 1.15; }
    .ws-plan { margin-top: 4px; font-size: 14px; color: rgba(255, 255, 255, .7); }
    .ws-notes { margin-top: 14px; padding: 12px 14px; border-radius: 12px; background: rgba(255, 255, 255, .06); border: 1px solid rgba(255, 255, 255, .14); color: #e4e4ee; font-size: 13.5px; line-height: 1.55; white-space: pre-line; }
    .ws-notes b { display: block; margin-bottom: 3px; font-size: 11.5px; letter-spacing: .04em; text-transform: uppercase; color: #a5f3fc; white-space: normal; }
    .ws-tags { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
    .ws-tag { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 700; color: #a5f3fc; background: rgba(34, 211, 238, .12); border: 1px solid rgba(34, 211, 238, .3); border-radius: 999px; padding: 4px 10px; }
    .ws-tag.v { color: #ddd6fe; background: rgba(139, 92, 246, .16); border-color: rgba(139, 92, 246, .35); }
    .ws-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; }
    .ws-actions form { display: contents; }
    .ws-ghost-dark { display: inline-flex; align-items: center; gap: 8px; border-radius: 10px; padding: 9px 16px; font-size: 13px; font-weight: 700; color: #fff; background: rgba(255, 255, 255, .08); border: 1px solid rgba(255, 255, 255, .16); }
    .ws-ghost-dark:hover { background: rgba(255, 255, 255, .14); }
    .ws-ghost-dark svg { width: 16px; height: 16px; }
    .ws-del { color: #fecdd3; border-color: rgba(244, 63, 94, .35); }
    .ws-del:hover { background: rgba(244, 63, 94, .18); }
    .ws-nav { display: flex; flex-wrap: wrap; gap: 8px; }
    .ws-nav a { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: #33334a; background: #fff; border: 1px solid #ececf3; border-radius: 999px; padding: 6px 14px 6px 6px; }
    .ws-nav a:hover { border-color: #c4b5fd; color: #6d28d9; }
    .ws-nav i { width: 22px; height: 22px; border-radius: 99px; display: inline-flex; align-items: center; justify-content: center; font-style: normal; font-size: 11px; font-weight: 800; color: #fff; background: var(--dc); }
    .ws-layout { display: grid; gap: 20px; grid-template-columns: 1fr; }
    @media (min-width: 1100px) { .ws-layout { grid-template-columns: minmax(0, 1fr) 320px; align-items: start; } .ws-side { position: sticky; top: var(--ws-top, 20px); } }
    .ws-daylist { display: flex; flex-direction: column; gap: 16px; }
    .ws-day { background: #fff; border: 1px solid #ececf3; border-radius: 16px; overflow: hidden; box-shadow: 0 6px 20px rgba(17, 17, 34, .04); scroll-margin-top: 20px; }
    .ws-day-head { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; padding: 14px 18px; border-bottom: 1px solid #f0f0f5; }
    .ws-num { width: 34px; height: 34px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 800; color: #fff; background: var(--dc); flex-shrink: 0; }
    .ws-day-name { font-size: 16px; font-weight: 700; color: #0b0b12; }
    .ws-day-sub { font-size: 12.5px; color: #8a8aa0; }
    .ws-day-meta { margin-left: auto; display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .ws-badge { display: inline-flex; align-items: center; gap: 5px; font-size: 12.5px; font-weight: 600; color: #55556a; background: #f3f3f8; border-radius: 8px; padding: 4px 9px; }
    .ws-badge.ok { color: #047857; background: rgba(16, 185, 129, .1); }
    .ws-badge.never { color: #9a3412; background: #fff7ed; }
    .ws-cols { display: grid; grid-template-columns: 34px minmax(0, 1fr) 120px 110px 76px; gap: 12px; padding: 8px 18px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #a0a0b4; background: #fafafd; border-bottom: 1px solid #f0f0f5; }
    .ws-ex { display: grid; grid-template-columns: 34px minmax(0, 1fr) 120px 110px 76px; gap: 12px; align-items: center; padding: 12px 18px; border-bottom: 1px solid #f5f5f9; }
    .ws-ex:last-child { border-bottom: 0; }
    .ws-ex.in-group { background: linear-gradient(90deg, rgba(139, 92, 246, .06), transparent 40%); box-shadow: inset 3px 0 0 #a78bfa; }
    .ws-order { width: 26px; height: 26px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; color: #6b6b80; background: #f3f3f8; }
    .ws-ex-main { display: flex; align-items: flex-start; gap: 12px; min-width: 0; }
    .ws-thumb { width: 52px; height: 52px; border-radius: 10px; object-fit: cover; background: #fff; border: 1px solid #ececf3; flex-shrink: 0; }
    .ws-ex-name { font-size: 14.5px; font-weight: 600; color: #0b0b12; }
    .ws-ex-obs { margin-top: 3px; font-size: 12.5px; color: #8a8aa0; }
    .ws-conj { display: inline-block; margin-left: 6px; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; color: #6d28d9; background: rgba(139, 92, 246, .12); border-radius: 999px; padding: 2px 8px; vertical-align: 2px; }
    .ws-video { display: inline-flex; align-items: center; gap: 4px; margin-top: 4px; font-size: 12px; font-weight: 600; color: #0891b2; }
    .ws-video:hover { text-decoration: underline; }
    .ws-cell { font-size: 13.5px; color: #33334a; }
    .ws-cell b { font-size: 15px; color: #0b0b12; }
    .ws-cell small { display: block; font-size: 11px; color: #a0a0b4; }
    .ws-empty { padding: 18px; font-size: 13.5px; color: #8a8aa0; }
    .ws-side-card { background: #fff; border: 1px solid #ececf3; border-radius: 16px; padding: 18px; box-shadow: 0 6px 20px rgba(17, 17, 34, .04); }
    .ws-side-title { font-size: 14px; font-weight: 700; color: #0b0b12; margin-bottom: 14px; }
    .ws-big { font-size: 26px; font-weight: 800; color: #0b0b12; line-height: 1.1; }
    .ws-big.warn { color: #c2410c; }
    .ws-big.ok { color: #059669; }
    .ws-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 9px 0; border-top: 1px solid #f3f3f8; font-size: 13px; color: #55556a; }
    .ws-row b { color: #0b0b12; font-weight: 700; }
    .ws-dot { width: 9px; height: 9px; border-radius: 3px; display: inline-block; margin-right: 6px; background: var(--dc); }
    .ws-hint { margin-top: 10px; font-size: 12px; line-height: 1.5; color: #8a8aa0; }
    @media (max-width: 640px) {
        .ws-cols { display: none; }
        .ws-ex { grid-template-columns: 30px minmax(0, 1fr); row-gap: 6px; }
        .ws-ex .ws-cell { grid-column: 2; display: inline; }
        .ws-cell small { display: inline; margin-left: 4px; }
    }
</style>

@php $wsBack = \App\Support\BackUrl::resolve(route('workouts.index', [], false), ['/treinos/' . $workout->id]); @endphp
<div class="ws" x-data="{ tab: @js(request('aba') === 'cargas' ? 'cargas' : 'treino') }" x-init="$watch('tab', v => { const u = new URL(location.href); v === 'cargas' ? u.searchParams.set('aba', 'cargas') : u.searchParams.delete('aba'); history.replaceState(null, '', u); })">
    <a href="{{ $wsBack }}" class="ws-back">
        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M15 19l-7-7 7-7"/></svg>
        {{ \App\Support\BackUrl::label($wsBack, '/treinos', 'Voltar para treinos') }}
    </a>

    <div class="apx-hero">
        <div class="ws-hero-top">
            <div class="ws-who">
                <div class="ws-avatar">{{ mb_strtoupper(mb_substr($studentName, 0, 1)) }}</div>
                <div>
                    <span class="apx-eyebrow">Treino</span>
                    <h1 class="ws-name">{{ $studentName }}</h1>
                    <p class="ws-plan">{{ $workout->name }}</p>
                </div>
            </div>
            <span class="apx-pill {{ $workout->is_active ? 'apx-pill-ativo' : 'apx-pill-inativo' }}">{{ $workout->is_active ? 'Ativo' : 'Inativo' }}</span>
        </div>
        <div class="ws-tags">
            @if($workout->goal)<span class="ws-tag">🎯 {{ $workout->goal }}</span>@endif
            @if($workout->start_date || $workout->end_date)
                <span class="ws-tag v">📅 {{ $workout->start_date?->format('d/m/Y') ?? '—' }} até {{ $workout->end_date?->format('d/m/Y') ?? 'sem data' }}</span>
            @endif
            <span class="ws-tag v">Criado em {{ $workout->created_at?->format('d/m/Y') }}</span>
        </div>
        @if(filled($workout->notes))
            <div class="ws-notes"><b>Observações gerais</b>{{ $workout->notes }}</div>
        @endif

        @if((int) $workout->personal_id === (int) auth()->id())
            <div class="ws-actions">
                <a href="{{ route('workouts.edit', ['workout' => $workout, 'voltar' => $wsBack]) }}" class="apx-btn apx-btn-primary">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    Editar treino
                </a>
                <a href="{{ route('workouts.pdf', $workout) }}" class="ws-ghost-dark" target="_blank">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 16v-8m0 8l-3-3m3 3l3-3M5 20h14"/></svg>
                    Baixar PDF
                </a>
                @include('personal.library._save', ['action' => route('personal.library.save-workout', $workout), 'defaultName' => $workout->name, 'type' => 'treino', 'btnClass' => 'ws-ghost-dark'])
                @if($workout->student)
                    <a href="{{ route('personal.students.show', $workout->student_id) }}" class="ws-ghost-dark">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        Ver {{ $firstName }}
                    </a>
                @endif
                <form method="POST" action="{{ route('workouts.toggle-active', $workout) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="ws-ghost-dark">
                        @if($workout->is_active)
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Inativar
                        @else
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            Ativar treino
                        @endif
                    </button>
                </form>
                <form method="POST" action="{{ route('workouts.destroy', $workout) }}" onsubmit="return confirm('Excluir este treino de vez? Não dá para desfazer.')">
                    @csrf @method('DELETE')
                    <button type="submit" class="ws-ghost-dark ws-del">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        Excluir
                    </button>
                </form>
            </div>
        @endif
    </div>

    <div class="apx-stats">
        <div class="apx-stat">
            <div class="apx-stat-top"><p class="apx-stat-label">Dias de treino</p><span class="apx-chip c-violet"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></span></div>
            <p class="apx-stat-value v-violet">{{ $days->count() }}</p>
            <p class="apx-stat-sub">{{ $days->pluck('name')->map(fn ($n) => \Illuminate\Support\Str::limit($n, 14))->take(4)->join(' · ') }}</p>
        </div>
        <div class="apx-stat">
            <div class="apx-stat-top"><p class="apx-stat-label">Exercícios</p><span class="apx-chip c-cyan"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg></span></div>
            <p class="apx-stat-value" style="color:#0891b2">{{ $exCount }}</p>
            <p class="apx-stat-sub">{{ $setsCount }} séries no total</p>
        </div>
        <div class="apx-stat">
            <div class="apx-stat-top"><p class="apx-stat-label">Último treino do aluno</p><span class="apx-chip c-amber"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></span></div>
            <p class="apx-stat-value {{ $lastDays !== null && $lastDays <= 7 ? '' : 'v-amber' }}" style="{{ $lastDays !== null && $lastDays <= 7 ? 'color:#059669;' : '' }}font-size:26px;">{{ $lastAgo ? ucfirst($lastAgo) : 'Ainda não' }}</p>
            <p class="apx-stat-sub">{{ $execution['last'] ? \Carbon\Carbon::parse($execution['last'])->format('d/m/Y') : 'não marcou nenhum exercício deste treino' }}</p>
        </div>
        <div class="apx-stat">
            <div class="apx-stat-top"><p class="apx-stat-label">Treinos nos últimos 30 dias</p><span class="apx-chip c-blue"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg></span></div>
            <p class="apx-stat-value" style="color:#2563eb">{{ $execution['days_30'] }}</p>
            <p class="apx-stat-sub">dias com exercício marcado · {{ $execution['total_days'] }} desde o início</p>
        </div>
    </div>

    @include('workouts.partials.loads-tabs')

    <div x-show="tab === 'treino'">
    @if($days->count() > 1)
        <nav class="ws-nav" aria-label="Dias do treino">
            @foreach($days as $day)
                <a href="#dia-{{ $day->id }}" style="--dc: {{ $palette[$loop->index % count($palette)] }};"><i>{{ $loop->iteration }}</i>{{ $day->name }}</a>
            @endforeach
        </nav>
    @endif

    <div class="ws-layout">
        <div class="ws-daylist">
            @forelse($days as $day)
                @php
                    $dc = $palette[$loop->index % count($palette)];
                    $groupSizes = $day->exercises->pluck('group_key')->filter()->countBy();
                    $daySets = $day->exercises->sum(fn ($e) => (int) $e->sets);
                    $dayLast = $execution['last_by_day'][$day->id] ?? null;
                    $dayTimes = $execution['times_by_day'][$day->id] ?? 0;
                @endphp
                <section class="ws-day" id="dia-{{ $day->id }}" style="--dc: {{ $dc }};">
                    <div class="ws-day-head">
                        <span class="ws-num">{{ $loop->iteration }}</span>
                        <div>
                            <h2 class="ws-day-name">{{ $day->name }}</h2>
                            <p class="ws-day-sub">{{ $day->exercises->count() }} {{ $day->exercises->count() === 1 ? 'exercício' : 'exercícios' }} · {{ $daySets }} séries</p>
                        </div>
                        <div class="ws-day-meta">
                            @if($dayLast)
                                <span class="ws-badge ok" title="Última vez que {{ $firstName }} fez este dia">✓ Feito {{ $ago($dayLast) }} · {{ $dayTimes }}x</span>
                            @else
                                <span class="ws-badge never">Ainda não feito</span>
                            @endif
                        </div>
                    </div>
                    @if($day->exercises->isNotEmpty())
                        <div class="ws-cols"><span>#</span><span>Exercício</span><span>Séries × Reps</span><span>Carga</span><span>Descanso</span></div>
                        @foreach($day->exercises as $ex)
                            @php $conj = $ex->group_key ? ([2 => 'Bi-set', 3 => 'Tri-set'][$groupSizes[$ex->group_key] ?? 0] ?? 'Circuito') : null; @endphp
                            <div class="ws-ex {{ $conj ? 'in-group' : '' }}">
                                <span class="ws-order">{{ $loop->iteration }}</span>
                                <div class="ws-ex-main">
                                    @if($ex->video_url)<a href="{{ $ex->video_url }}" target="_blank" rel="noopener noreferrer" title="Ver execução">@if(\App\Support\SetPlan::isVideo($ex->video_url))<video src="{{ $ex->video_url }}" poster="{{ \App\Support\SetPlan::posterUrl($ex->video_url) }}" class="ws-thumb" muted playsinline preload="metadata" style="object-fit:cover;"></video>@else<img src="{{ $ex->video_url }}" alt="" class="ws-thumb" loading="lazy">@endif</a>@endif
                                    <div style="min-width:0;">
                                    <p class="ws-ex-name">{{ $ex->name }}@if($conj)<span class="ws-conj">{{ $conj }}</span>@endif</p>
                                    @if($ex->observation)<p class="ws-ex-obs">{{ $ex->observation }}</p>@endif
                                    @if($ex->video_url)
                                        <a href="{{ $ex->video_url }}" target="_blank" rel="noopener noreferrer" class="ws-video">
                                            <svg width="13" height="13" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>Ver execução
                                        </a>
                                    @endif
                                    </div>
                                </div>
                                <span class="ws-cell"><b>{{ $ex->sets ?: '—' }}</b> × <b>{{ $ex->reps ?: '—' }}</b><small>{{ $ex->isSeconds() ? 'segundos' : 'repetições' }}</small></span>
                                <span class="ws-cell">{{ $ex->load ?: '—' }}<small>carga</small></span>
                                <span class="ws-cell">{{ $ex->rest_time ?: '—' }}<small>descanso</small></span>
                            </div>
                        @endforeach
                    @else
                        <p class="ws-empty">Este dia ainda não tem exercícios.</p>
                    @endif
                </section>
            @empty
                <div class="ws-day"><p class="ws-empty" style="text-align:center;padding:36px;">Este treino ainda não tem dias. Clique em <strong>Editar treino</strong> para montar.</p></div>
            @endforelse
        </div>

        {{-- Coluna mais alta que a tela: gruda pelo fim, para dar para ler tudo sem rolar o treino inteiro --}}
        <aside class="ws-side" style="display:flex;flex-direction:column;gap:16px;" x-init="const fit = () => $el.style.setProperty('--ws-top', Math.min(20, ($el.closest('main')?.clientHeight ?? innerHeight) - $el.offsetHeight - 20) + 'px'); new ResizeObserver(fit).observe($el); addEventListener('resize', fit)">
            <div class="ws-side-card">
                <p class="ws-side-title">Como {{ $firstName }} está seguindo</p>
                <p class="ws-big {{ $lastDays === null || $lastDays > 7 ? 'warn' : 'ok' }}">{{ $lastAgo ? ucfirst($lastAgo) : 'Ainda não treinou' }}</p>
                <p class="ws-hint" style="margin-top:4px;">último exercício marcado neste treino</p>
                <div style="margin-top:12px;">
                    @foreach($days as $day)
                        @php $dl = $execution['last_by_day'][$day->id] ?? null; @endphp
                        <div class="ws-row" style="--dc: {{ $palette[$loop->index % count($palette)] }};">
                            <span><i class="ws-dot"></i>{{ \Illuminate\Support\Str::limit($day->name, 22) }}</span>
                            <b>{{ $dl ? $ago($dl) : '—' }}</b>
                        </div>
                    @endforeach
                </div>
                <p class="ws-hint">Conta quando o aluno marca exercício como feito no app.</p>
            </div>
            @include('workouts.partials.muscle-volume', ['days' => $days])
        </aside>
    </div>
    </div>

    <div x-show="tab === 'cargas'" x-cloak>
        @include('workouts.partials.loads-script')
        @include('workouts.partials.loads', ['loads' => $loads ?? collect(), 'isStudent' => false])
    </div>
</div>
