{{-- Tela inicial do personal: alunos que finalizaram o treino hoje. Parâmetro: $todayWorkouts (WorkoutSummary::today) --}}
@php $me = auth()->user(); $sumOn = (bool) ($me->workout_summary ?? true); $sumTime = \App\Support\WorkoutSummary::timeOf($me); $sumLabel = \App\Support\WorkoutSummary::label($sumTime); @endphp
<section class="apx-card">
    <div class="apx-card-head">
        <h2 class="apx-card-title">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Treinos de hoje
            @if($todayWorkouts->isNotEmpty())
                <span style="font-size:12px;font-weight:800;color:#15803d;background:#f0fdf4;border-radius:99px;padding:2px 9px;">{{ $todayWorkouts->pluck('student_id')->unique()->count() }}</span>
            @endif
        </h2>
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
        @if($sumOn)
        <form method="POST" action="{{ route('personal.workout-summary') }}" style="display:flex;align-items:center;gap:6px;">
            @csrf
            <input type="time" name="time" value="{{ $sumTime }}" step="300" max="23:30" required aria-label="Horário do resumo no WhatsApp"
                   style="font-size:12px;font-weight:700;border:1px solid #e4e4ee;border-radius:10px;padding:4px 8px;background:#fff;color:#1a1a2e;">
            <button type="submit" style="font-size:12px;font-weight:700;border-radius:99px;padding:5px 11px;border:1px solid #e4e4ee;background:#fafafd;color:#6b6b80;">Mudar horário</button>
        </form>
        @endif
        <form method="POST" action="{{ route('personal.workout-summary') }}">
            @csrf
            <input type="hidden" name="on" value="{{ $sumOn ? 0 : 1 }}">
            <button type="submit" title="No seu WhatsApp: {{ \App\Support\WorkoutSummary::describe($me) }}. Clique para {{ $sumOn ? 'desligar' : 'ligar' }}."
                    style="font-size:12px;font-weight:700;border-radius:99px;padding:5px 11px;border:1px solid {{ $sumOn ? '#bbf7d0' : '#e4e4ee' }};background:{{ $sumOn ? '#f0fdf4' : '#fafafd' }};color:{{ $sumOn ? '#15803d' : '#6b6b80' }};">
                {{ $sumOn ? "✅ Resumo às {$sumLabel} ligado" : '🔕 Resumo desligado' }}
            </button>
        </form>
        </div>
    </div>
    <div>
        @forelse($todayWorkouts->take(8) as $c)
            @php $warn = $c->needsAttention(); @endphp
            <div style="display:flex;align-items:flex-start;gap:12px;padding:12px 22px;border-bottom:1px solid #f5f5f9;{{ $warn ? 'background:#fff7ed;' : '' }}">
                <div style="width:34px;height:34px;border-radius:50%;flex-shrink:0;display:grid;place-items:center;font-weight:800;font-size:14px;background:{{ $warn ? '#ffedd5' : '#f3efff' }};color:{{ $warn ? '#c2410c' : '#7c3aed' }};">
                    {{ mb_strtoupper(mb_substr($c->student->name, 0, 1)) }}
                </div>
                <div style="min-width:0;flex:1;">
                    <p class="apx-row-name" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $c->student->name }}</p>
                    <p class="apx-row-sub">
                        {{ $c->day_name }} · {{ $c->exercises_done }}/{{ $c->exercises_total }} exercícios
                        @if($c->minutes()) · {{ $c->minutes() }} min @endif
                        · {{ $c->updated_at->format('H:i') }}
                    </p>
                    @if($c->note)
                        <p style="margin-top:4px;font-size:13px;color:#9a3412;">💬 "{{ $c->note }}"</p>
                    @endif
                </div>
                @if($c->rating)
                    <span style="white-space:nowrap;font-size:12.5px;font-weight:700;color:{{ $c->rating === 'pesado' ? '#c2410c' : '#33334a' }};">{{ $c->ratingLabel() }}</span>
                @endif
            </div>
        @empty
            <div style="padding:24px 22px;text-align:center;">
                <p style="font-size:14px;font-weight:700;color:#0b0b12;">Ninguém finalizou treino hoje ainda</p>
                <p style="margin-top:6px;font-size:13px;color:#8a8aa0;">Quando um aluno tocar "Finalizar treino" no app, ele aparece aqui com a nota e o recado.</p>
            </div>
        @endforelse
        @if($todayWorkouts->count() > 8)
            <p style="padding:10px 22px;font-size:13px;color:#6b6b80;">e mais {{ $todayWorkouts->count() - 8 }} treino(s) hoje.</p>
        @endif
    </div>
</section>
