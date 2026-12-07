{{-- Aba Treinos do perfil do aluno (visão do personal). Variáveis: $student, $workouts (com days.exercises), $workoutLastDone --}}
@php
    $workoutLastDone = $workoutLastDone ?? collect();
    $firstName = \Illuminate\Support\Str::of($student->name)->explode(' ')->first();
    $activeCount = $workouts->where('is_active', true)->count();
    $today = now()->startOfDay();
    $ago = function ($date) use ($today) {
        if (! $date) return null;
        $n = (int) \Carbon\Carbon::parse($date)->startOfDay()->diffInDays($today);
        return $n === 0 ? 'hoje' : ($n === 1 ? 'ontem' : "há $n dias");
    };
@endphp

<style>
    .swt { display: flex; flex-direction: column; gap: 14px; }
    .swt-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
    .swt-title { font-size: 17px; font-weight: 800; color: #0b0b12; }
    .swt-sub { margin-top: 2px; font-size: 13px; color: #6b6b80; }
    .swt-new { display: inline-flex; align-items: center; gap: 6px; padding: 9px 14px; border-radius: 10px; font-size: 13px; font-weight: 700; color: #fff; background: linear-gradient(135deg, #22d3ee, #a855f7); box-shadow: 0 6px 18px rgba(139, 92, 246, .25); }
    .swt-new svg { width: 15px; height: 15px; }
    .swt-list { display: flex; flex-direction: column; gap: 10px; }
    .swt-item { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 14px; align-items: center; padding: 14px 16px 14px 18px; border-radius: 14px; background: #fff; border: 1px solid #ececf3; box-shadow: 0 4px 14px rgba(17, 17, 34, .035); transition: border-color .15s, box-shadow .15s; position: relative; }
    .swt-item:hover { border-color: #d9d3fb; box-shadow: 0 10px 26px rgba(99, 102, 241, .10); }
    .swt-item::before { content: ""; position: absolute; left: 0; top: 12px; bottom: 12px; width: 4px; border-radius: 0 4px 4px 0; background: #e4e4ee; }
    .swt-item.on::before { background: linear-gradient(180deg, #22d3ee, #a855f7); }
    .swt-item.off { background: #fbfbfd; }
    .swt-name { font-size: 15px; font-weight: 700; color: #0b0b12; line-height: 1.3; }
    .swt-name:hover { color: #6d28d9; }
    .swt-item.off .swt-name { color: #55556a; }
    .swt-meta { display: flex; flex-wrap: wrap; gap: 6px 14px; margin-top: 6px; font-size: 12.5px; color: #8a8aa0; }
    .swt-meta b { color: #33334a; font-weight: 700; }
    .swt-goal { display: inline-flex; align-items: center; font-size: 11.5px; font-weight: 700; color: #6d28d9; background: rgba(139, 92, 246, .10); border-radius: 999px; padding: 2px 9px; }
    .swt-done { color: #059669; font-weight: 600; }
    .swt-right { display: flex; align-items: center; gap: 6px; }
    .swt-act { width: 34px; height: 34px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; color: #6b6b80; }
    .swt-act:hover { background: #f0f0f5; color: #0b0b12; }
    .swt-act svg { width: 18px; height: 18px; }
    .swt-toggle { display: inline-flex; align-items: center; gap: 8px; padding: 6px 10px 6px 6px; border-radius: 999px; font-size: 12.5px; font-weight: 700; border: 1px solid #ececf3; background: #fff; color: #8a8aa0; cursor: pointer; margin-left: 4px; }
    .swt-toggle:hover { border-color: #c4b5fd; }
    .swt-switch { width: 34px; height: 20px; border-radius: 999px; background: #d9d9e3; position: relative; transition: background .15s; flex-shrink: 0; }
    .swt-switch::after { content: ""; position: absolute; top: 2px; left: 2px; width: 16px; height: 16px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .2); transition: left .15s; }
    .swt-toggle.is-on { color: #059669; border-color: rgba(16, 185, 129, .35); background: rgba(16, 185, 129, .06); }
    .swt-toggle.is-on .swt-switch { background: #10b981; }
    .swt-toggle.is-on .swt-switch::after { left: 16px; }
    .swt-tip { font-size: 12.5px; color: #6b6b80; padding: 10px 14px; border-radius: 12px; background: linear-gradient(135deg, rgba(34,211,238,.07), rgba(168,85,247,.07)); border: 1px solid #e9e5ff; }
    .swt-empty { text-align: center; padding: 40px 20px; border: 1.5px dashed #d9d3fb; border-radius: 16px; color: #6b6b80; background: #fff; }
    @media (max-width: 640px) {
        .swt-item { grid-template-columns: 1fr; }
        .swt-right { justify-content: flex-end; }
    }
</style>

<div class="swt">
    <div class="swt-head">
        <div>
            <p class="swt-title">Treinos de {{ $firstName }}</p>
            <p class="swt-sub">{{ $workouts->count() }} {{ $workouts->count() === 1 ? 'treino' : 'treinos' }} · <b style="color:#059669;">{{ $activeCount }} {{ $activeCount === 1 ? 'ativo' : 'ativos' }}</b></p>
        </div>
        <a href="{{ route('workouts.create', ['student_id' => $student->id]) }}" class="swt-new">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2.6" d="M12 5v14m7-7H5"/></svg>
            Criar treino
        </a>
    </div>

    @if($workouts->isNotEmpty())
        <p class="swt-tip">Os treinos <b style="color:#059669;">ativos</b> aparecem para {{ $firstName }} no app, e ele escolhe qual fazer. Use a chave para ativar ou desativar.</p>
    @endif

    <div class="swt-list">
        @forelse($workouts as $workout)
            @php
                $days = $workout->days->sortBy('order');
                $exCount = $days->sum(fn ($d) => $d->exercises->count());
                $last = $ago($workoutLastDone[$workout->id] ?? null);
            @endphp
            <div class="swt-item {{ $workout->is_active ? 'on' : 'off' }}">
                <div style="min-width:0;">
                    <a href="{{ route('workouts.show', $workout) }}" class="swt-name">{{ $workout->name }}</a>
                    <div class="swt-meta">
                        @if($workout->goal)<span class="swt-goal">{{ \Illuminate\Support\Str::limit($workout->goal, 40) }}</span>@endif
                        <span><b>{{ $days->count() }}</b> {{ $days->count() === 1 ? 'dia' : 'dias' }} · <b>{{ $exCount }}</b> exercícios</span>
                        <span>Criado em {{ $workout->created_at?->format('d/m/Y') }}</span>
                        @if($last)
                            <span class="swt-done">✓ Último treino {{ $last }}</span>
                        @elseif($workout->is_active)
                            <span>Ainda não treinou</span>
                        @endif
                    </div>
                </div>
                <div class="swt-right">
                    <a href="{{ route('workouts.show', $workout) }}" class="swt-act" title="Ver treino">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    </a>
                    <a href="{{ route('workouts.edit', $workout) }}" class="swt-act" title="Editar treino">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </a>
                    <a href="{{ route('workouts.pdf', $workout) }}" target="_blank" rel="noopener noreferrer" class="swt-act" title="Baixar PDF">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M6 20h12a2 2 0 002-2V8l-6-6H6a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    </a>
                    <form method="POST" action="{{ route('workouts.toggle-active', $workout) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="swt-toggle {{ $workout->is_active ? 'is-on' : '' }}"
                                title="{{ $workout->is_active ? 'Clique para desativar (some do app do aluno)' : 'Clique para ativar (aparece no app do aluno)' }}">
                            <span class="swt-switch"></span>
                            {{ $workout->is_active ? 'Ativo' : 'Inativo' }}
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="swt-empty">
                <p style="font-weight:700;color:#33334a;">{{ $firstName }} ainda não tem treino</p>
                <a href="{{ route('workouts.create', ['student_id' => $student->id]) }}" class="swt-new" style="margin-top:14px;">Montar o primeiro treino</a>
            </div>
        @endforelse
    </div>
</div>
