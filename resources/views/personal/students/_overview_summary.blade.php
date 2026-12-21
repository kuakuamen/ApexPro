{{--
    Topo da "Visão Geral" do aluno: o que o personal precisa saber em 5 segundos.
    Treino ativo, dieta ativa, plano, financeiro (pago/atrasado) e fotos, mais a lista "Precisa de atenção".
    Espera $student, $workouts, $workoutLastDone, $diets, $currentPlan, $planOverdue, $planLastPaid, $planPayments, $measurements.
--}}
@php
    $ovToday = today();
    $ovBrl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $ovAgo = function ($date) use ($ovToday) {
        if (! $date) return null;
        $d = \Illuminate\Support\Carbon::parse($date)->startOfDay()->diffInDays($ovToday, false);
        return $d <= 0 ? 'hoje' : ($d == 1 ? 'ontem' : 'há ' . (int) $d . ' dias');
    };
    $ovDays = fn ($date) => $date ? (int) \Illuminate\Support\Carbon::parse($date)->startOfDay()->diffInDays($ovToday, false) : null;

    // Treino
    $ovWorkouts = $workouts->where('is_active', true)->values();
    $ovWorkout = $ovWorkouts->first();
    $ovLastTrain = $ovWorkouts->map(fn ($w) => $workoutLastDone[$w->id] ?? null)->filter()->max()
        ?? collect($workoutLastDone)->filter()->max();
    $ovLastTrainDays = $ovDays($ovLastTrain);
    $ovWorkoutSince = $ovWorkout ? ($ovWorkout->start_date ?? $ovWorkout->created_at) : null;
    $ovWorkoutWeeks = $ovWorkoutSince ? intdiv(max(0, $ovDays($ovWorkoutSince)), 7) : null;
    $ovWorkoutEnded = $ovWorkout?->end_date && $ovWorkout->end_date->lt($ovToday);
    $ovWorkoutEndsSoon = $ovWorkout?->end_date && ! $ovWorkoutEnded && $ovWorkout->end_date->lte($ovToday->copy()->addDays(7));

    // Dieta
    // Com dietas por dia da semana: a dieta de hoje (igual ao app do aluno).
    $ovActiveDiets = $diets->where('is_active', true)->values();
    $ovDiet = \App\Models\DietPlan::forDay($ovActiveDiets, \App\Models\DietPlan::today()) ?? $ovActiveDiets->first();
    $ovDietsWithDays = $ovActiveDiets->contains(fn ($d) => $d->hasDays());
    $ovDietSince = $ovDiet ? ($ovDiet->start_date ?? $ovDiet->created_at) : null;

    // Plano
    $ovDone = (bool) $currentPlan?->isFinished();
    $ovSt = $ovDone ? 'finished' : $currentPlan?->status;
    $ovPer = $currentPlan?->duration_cycles ? ' ' . $currentPlan->periodText() : ($currentPlan ? match ($currentPlan->periodicity) { 'monthly' => '/mês', 'quarterly' => '/trimestre', 'semiannual' => '/semestre', 'annual' => '/ano', default => ' a cada ' . ($currentPlan->custom_days ?? 30) . ' dias' } : '');

    // Financeiro
    $ovLatePays = $planPayments->filter(fn ($p) => $p->status === 'overdue' || ($p->status === 'pending' && $p->due_date && $p->due_date->lt($ovToday)));
    $ovOldestLate = $ovLatePays->sortBy('due_date')->first();
    $ovNextOpen = $planPayments->filter(fn ($p) => $p->status === 'pending' && $p->due_date && $p->due_date->gte($ovToday))->sortBy('due_date')->first();
    $ovNextDays = $ovNextOpen ? (int) $ovToday->diffInDays($ovNextOpen->due_date, false) : null;
    if ($planOverdue > 0) {
        $ovFin = ['late', 'Atrasado', 'Devendo ' . $ovBrl($planOverdue) . ($ovOldestLate ? ' desde ' . $ovOldestLate->due_date->format('d/m') : '')];
    } elseif ($ovNextOpen && $ovNextDays !== null && $ovNextDays <= 3) {
        $ovFin = ['soon', $ovNextDays === 0 ? 'Vence hoje' : 'Vence em ' . $ovNextDays . ($ovNextDays === 1 ? ' dia' : ' dias'), $ovBrl($ovNextOpen->amount) . ' em ' . $ovNextOpen->due_date->format('d/m')];
    } elseif ($planLastPaid || $ovNextOpen) {
        $ovFin = ['ok', 'Pago / em dia', $ovNextOpen ? 'Próxima: ' . $ovBrl($ovNextOpen->amount) . ' em ' . $ovNextOpen->due_date->format('d/m') : 'Nenhuma cobrança em aberto'];
    } else {
        $ovFin = ['none', 'Sem cobranças', 'Nenhum pagamento lançado ainda'];
    }

    // Fotos
    $ovPhotoBase = \App\Models\PhotoCheckin::where('student_id', $student->id)->where('personal_id', auth()->id());
    $ovPhotoLast = (clone $ovPhotoBase)->orderByDesc('taken_on')->orderByDesc('id')->first();
    $ovPhotoNew = (clone $ovPhotoBase)->where('sent_by', 'aluno')->whereNull('seen_at')->count();
    $ovPhotoTotal = (clone $ovPhotoBase)->count();
    $ovPhotoDays = $ovDays($ovPhotoLast?->taken_on);

    // Avaliação
    $ovLastAssess = $measurements->pluck('date')->filter()->max();
    $ovAssessDays = $ovDays($ovLastAssess);

    // Precisa de atenção (mais urgente primeiro)
    $ovAlerts = [];
    if ($planOverdue > 0) $ovAlerts[] = ['red', '💸', 'Mensalidade atrasada: ' . $ovBrl($planOverdue) . ($ovOldestLate ? ' (venceu ' . $ovOldestLate->due_date->format('d/m') . ')' : ''), 'finance', 'Cobrar'];
    if ($ovSt === 'suspended') $ovAlerts[] = ['red', '🔒', 'Acesso ao app bloqueado por falta de pagamento', 'plan', 'Ver plano'];
    if ($ovPhotoNew > 0) $ovAlerts[] = ['violet', '📸', $ovPhotoNew === 1 ? 'Chegou 1 envio de fotos novo para você ver' : "Chegaram {$ovPhotoNew} envios de fotos novos para você ver", 'photos', 'Ver fotos'];
    if (! $ovWorkout) $ovAlerts[] = ['amber', '🏋️', 'Aluno sem treino ativo', 'workouts', 'Montar treino'];
    elseif ($ovWorkoutEnded) $ovAlerts[] = ['amber', '🔁', 'O treino "' . $ovWorkout->name . '" venceu em ' . $ovWorkout->end_date->format('d/m') . ': hora de trocar', 'workouts', 'Ver treinos'];
    elseif ($ovWorkoutWeeks !== null && $ovWorkoutWeeks >= 8) $ovAlerts[] = ['amber', '🔁', "Mesmo treino há {$ovWorkoutWeeks} semanas: vale periodizar", 'workouts', 'Ver treinos'];
    if ($ovLastTrainDays !== null && $ovLastTrainDays >= 7) $ovAlerts[] = ['amber', '⏸️', "Não marca treino no app há {$ovLastTrainDays} dias", null, null];
    if ($ovPhotoLast && $ovPhotoDays !== null && $ovPhotoDays >= 8 && $ovPhotoNew === 0) $ovAlerts[] = ['amber', '📷', "Não manda fotos há {$ovPhotoDays} dias", 'photos', 'Pedir fotos'];
    if ($ovAssessDays !== null && $ovAssessDays >= 60) $ovAlerts[] = ['amber', '📏', "Última avaliação há {$ovAssessDays} dias", null, null];
    if ($ovFin[0] === 'soon') $ovAlerts[] = ['amber', '📅', 'Mensalidade ' . mb_strtolower($ovFin[1]) . ' (' . $ovFin[2] . ')', 'finance', 'Ver'];
@endphp
<style>
    .ov { color: #14141c; display: flex; flex-direction: column; gap: 16px; margin-bottom: 24px; }
    .ov-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; }
    .ov-c { position: relative; display: flex; flex-direction: column; gap: 6px; min-width: 0; text-align: left; background: #fff; border: 1px solid #ececf3; border-radius: 18px; padding: 15px 16px 14px; box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); transition: border-color .15s, box-shadow .15s, transform .15s; cursor: pointer; }
    .ov-c:hover { border-color: #c4b5fd; box-shadow: 0 14px 30px -18px rgba(109,40,217,.45); transform: translateY(-1px); }
    .ov-c.ok { border-top: 3px solid #10b981; }
    .ov-c.warn { border-top: 3px solid #f59e0b; }
    .ov-c.bad { border-top: 3px solid #f43f5e; }
    .ov-c.off { border-top: 3px solid #d4d4de; }
    .ov-c.vio { border-top: 3px solid #8b5cf6; }
    .ov-ey { display: flex; align-items: center; gap: 7px; font-size: 11.5px; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; color: #6b6b80; }
    .ov-ey i { font-style: normal; font-size: 15px; }
    .ov-t { font-size: 15.5px; font-weight: 800; line-height: 1.25; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
    .ov-s { font-size: 12.5px; color: #6b6b80; line-height: 1.4; }
    .ov-s b { color: #3b3b4f; font-weight: 700; }
    .ov-pill { align-self: flex-start; font-size: 11.5px; font-weight: 800; padding: 3px 10px; border-radius: 99px; white-space: nowrap; }
    .ov-pill.ok { background: #dcfce7; color: #047857; }
    .ov-pill.warn { background: #fef3c7; color: #92400e; }
    .ov-pill.bad { background: #ffe4e6; color: #be123c; }
    .ov-pill.off { background: #f1f1f6; color: #6b6b80; }
    .ov-pill.vio { background: #ede9fe; color: #6d28d9; }
    .ov-go { margin-top: auto; padding-top: 4px; font-size: 12.5px; font-weight: 800; color: #6d28d9; }
    .ov-badge { position: absolute; top: 12px; right: 12px; min-width: 22px; height: 22px; padding: 0 7px; border-radius: 99px; background: #8b5cf6; color: #fff; font-size: 12px; font-weight: 800; display: grid; place-items: center; }
    .ov-al { background: #fff; border: 1px solid #ececf3; border-radius: 18px; padding: 14px 16px; box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); }
    .ov-al h4 { font-size: 14px; font-weight: 800; margin-bottom: 8px; }
    .ov-al ul { display: flex; flex-direction: column; gap: 6px; }
    .ov-al li { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 12px; font-size: 13.5px; font-weight: 600; }
    .ov-al li.red { background: #fff1f2; color: #9f1239; }
    .ov-al li.amber { background: #fffbeb; color: #92400e; }
    .ov-al li.violet { background: #f5f3ff; color: #5b21b6; }
    .ov-al li span { flex: 1; min-width: 0; }
    .ov-al li button { flex-shrink: 0; font-size: 12.5px; font-weight: 800; padding: 5px 11px; border-radius: 9px; background: #fff; border: 1px solid rgba(0,0,0,.08); color: inherit; }
    .ov-al li button:hover { background: #faf8ff; }
    .ov-ok { display: flex; align-items: center; gap: 10px; font-size: 13.5px; font-weight: 700; color: #047857; background: #ecfdf5; border: 1px solid #bbf7d0; border-radius: 14px; padding: 11px 14px; }
    @media (max-width: 1280px) { .ov-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 760px) { .ov-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 480px) { .ov-grid { grid-template-columns: 1fr; } }
</style>

<div class="ov">
    <div class="ov-grid">
        {{-- Treino ativo --}}
        @php $ovWk = ! $ovWorkout ? 'off' : ($ovWorkoutEnded || ($ovLastTrainDays !== null && $ovLastTrainDays >= 7) ? 'warn' : 'ok'); @endphp
        <div role="button" tabindex="0" class="ov-c {{ $ovWk }}" @click="activeTab = 'workouts'" @keydown.enter="activeTab = 'workouts'">
            <div class="ov-ey">Treino ativo</div>
            @if($ovWorkout)
                <div class="ov-t" title="{{ $ovWorkout->name }}">{{ $ovWorkout->name }}</div>
                <div class="ov-s">
                    {{ $ovWorkout->days->count() }} {{ $ovWorkout->days->count() === 1 ? 'divisão' : 'divisões' }}@if($ovWorkout->days->count()) ({{ $ovWorkout->days->take(5)->map(fn ($d) => \Illuminate\Support\Str::limit($d->name, 14))->implode(', ') }}{{ $ovWorkout->days->count() > 5 ? '…' : '' }})@endif
                    @if($ovWorkouts->count() > 1)<br><b>+{{ $ovWorkouts->count() - 1 }} {{ $ovWorkouts->count() - 1 === 1 ? 'outro ativo' : 'outros ativos' }}</b>@endif
                </div>
                <div class="ov-s">
                    Último treino: <b>{{ $ovAgo($ovLastTrain) ?? 'ainda não marcou' }}</b>
                    @if($ovWorkout->end_date)<br>{{ $ovWorkoutEnded ? 'Venceu' : 'Vence' }} em <b>{{ $ovWorkout->end_date->format('d/m/Y') }}</b>@elseif($ovWorkoutWeeks !== null)<br>Em uso há <b>{{ $ovWorkoutWeeks < 1 ? 'menos de 1 semana' : $ovWorkoutWeeks . ($ovWorkoutWeeks === 1 ? ' semana' : ' semanas') }}</b>@endif
                </div>
                <span class="ov-go">Ver treinos →</span>
            @else
                <div class="ov-t">Nenhum treino ativo</div>
                <div class="ov-s">O aluno abre o app e não vê treino.</div>
                <a href="{{ route('workouts.create', ['student_id' => $student->id]) }}" class="ov-go" @click.stop>+ Montar treino</a>
            @endif
        </div>

        {{-- Dieta ativa --}}
        <div role="button" tabindex="0" class="ov-c {{ $ovDiet ? 'ok' : 'off' }}" @click="activeTab = 'diets'" @keydown.enter="activeTab = 'diets'">
            <div class="ov-ey">{{ $ovDietsWithDays ? 'Dieta de hoje (' . \App\Models\DietPlan::DAYS_LONG[\App\Models\DietPlan::today()] . ')' : 'Dieta ativa' }}</div>
            @if($ovDiet)
                <div class="ov-t" title="{{ $ovDiet->name }}">{{ $ovDiet->name }}</div>
                <div class="ov-s">
                    @if($ovDiet->goal)Objetivo: <b>{{ \Illuminate\Support\Str::limit($ovDiet->goal, 40) }}</b><br>@endif
                    @if($ovDietsWithDays)Dias: <b>{{ $ovDiet->daysLabel() }}</b>@if($ovActiveDiets->count() > 1) · {{ $ovActiveDiets->count() }} dietas ativas @endif<br> @endif
                    Desde <b>{{ \Illuminate\Support\Carbon::parse($ovDietSince)->format('d/m/Y') }}</b> ({{ $ovAgo($ovDietSince) }})
                </div>
                <a href="{{ route('diets.show', $ovDiet) }}" class="ov-go" @click.stop>Abrir dieta →</a>
            @else
                <div class="ov-t">Nenhuma dieta ativa</div>
                <div class="ov-s">{{ $diets->count() ? $diets->count() . ' ' . ($diets->count() === 1 ? 'dieta antiga' : 'dietas antigas') . ', nenhuma ativa.' : 'Ainda não tem dieta.' }}</div>
                <a href="{{ route('diets.create', ['student_id' => $student->id]) }}" class="ov-go" @click.stop>+ Montar dieta</a>
            @endif
        </div>

        {{-- Plano --}}
        @php $ovPl = ! $currentPlan ? 'off' : match ($ovSt) { 'active' => 'ok', 'overdue' => 'warn', 'suspended' => 'bad', default => 'off' }; @endphp
        <div role="button" tabindex="0" class="ov-c {{ $ovPl }}" @click="activeTab = 'plan'" @keydown.enter="activeTab = 'plan'">
            <div class="ov-ey">Plano</div>
            @if($currentPlan)
                <div class="ov-t">{{ $currentPlan->financialPlan?->name ?? 'Plano' }}</div>
                <span class="ov-pill {{ $ovPl }}">{{ match ($ovSt) { 'finished' => 'Terminou', 'active' => 'Ativo', 'overdue' => 'Atrasado', 'suspended' => 'Bloqueado', default => ucfirst((string) $ovSt) } }}</span>
                <div class="ov-s">
                    <b>{{ $ovBrl($currentPlan->amount()) }}</b>{{ $ovPer }}<br>
                    @if($currentPlan->due_date){{ $ovDone ? 'Terminou em' : ($currentPlan->inLastCycle() ? 'Termina em' : 'Vencimento') }}: <b>{{ $currentPlan->due_date->format('d/m/Y') }}</b>@endif
                    @if($currentPlan->start_date)<br>Cliente desde {{ $currentPlan->start_date->format('m/Y') }}@endif
                </div>
            @else
                <div class="ov-t">Sem plano</div>
                <div class="ov-s">Escolha um plano para controlar as mensalidades.</div>
                <span class="ov-go">Escolher plano →</span>
            @endif
        </div>

        {{-- Financeiro --}}
        @php $ovFc = ['late' => 'bad', 'soon' => 'warn', 'ok' => 'ok', 'none' => 'off'][$ovFin[0]]; @endphp
        <div role="button" tabindex="0" class="ov-c {{ $ovFc }}" @click="activeTab = 'finance'" @keydown.enter="activeTab = 'finance'">
            <div class="ov-ey">Financeiro</div>
            <div class="ov-t" style="color:{{ ['bad' => '#be123c', 'warn' => '#b45309', 'ok' => '#047857', 'off' => '#14141c'][$ovFc] }}">{{ $ovFin[1] }}</div>
            <div class="ov-s">{{ $ovFin[2] }}</div>
            @if($planLastPaid)
                <div class="ov-s">Último pagamento: <b>{{ $planLastPaid->paid_at?->format('d/m') }} · {{ $ovBrl($planLastPaid->amount) }}</b></div>
            @endif
            <span class="ov-go">{{ $ovFin[0] === 'late' ? 'Receber / cobrar →' : 'Ver financeiro →' }}</span>
        </div>

        {{-- Fotos --}}
        @php $ovPh = $ovPhotoNew > 0 ? 'vio' : (! $ovPhotoLast ? 'off' : ($ovPhotoDays >= 8 ? 'warn' : 'ok')); @endphp
        <div role="button" tabindex="0" class="ov-c {{ $ovPh }}" @click="activeTab = 'photos'" @keydown.enter="activeTab = 'photos'">
            @if($ovPhotoNew > 0)<span class="ov-badge">{{ $ovPhotoNew }}</span>@endif
            <div class="ov-ey">Fotos</div>
            @if($ovPhotoLast)
                <div class="ov-t">{{ $ovPhotoNew > 0 ? ($ovPhotoNew === 1 ? '1 envio novo' : $ovPhotoNew . ' envios novos') : 'Último envio ' . $ovAgo($ovPhotoLast->taken_on) }}</div>
                <div class="ov-s">{{ $ovPhotoTotal }} {{ $ovPhotoTotal === 1 ? 'envio' : 'envios' }} no total<br>Último: <b>{{ $ovPhotoLast->taken_on->format('d/m/Y') }}</b>@if($ovPhotoLast->weight) · <b>{{ rtrim(rtrim(number_format((float) $ovPhotoLast->weight, 1, ',', ''), '0'), ',') }} kg</b>@endif</div>
                <span class="ov-go">{{ $ovPhotoNew > 0 ? 'Ver e responder →' : 'Comparar fotos →' }}</span>
            @else
                <div class="ov-t">Nenhuma foto ainda</div>
                <div class="ov-s">O aluno pode mandar pelo app, toda semana.</div>
                <span class="ov-go">Configurar →</span>
            @endif
        </div>
    </div>

    @if($ovAlerts)
        <div class="ov-al">
            <h4>Precisa de atenção</h4>
            <ul>
                @foreach($ovAlerts as [$tone, $icon, $text, $tab, $cta])
                    <li class="{{ $tone }}">
                        <span>{{ $text }}</span>
                        @if($tab)<button type="button" @click="activeTab = '{{ $tab }}'">{{ $cta }}</button>@endif
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="ov-ok">Nada pendente com {{ \Illuminate\Support\Str::before(trim($student->name) . ' ', ' ') }} agora.</div>
    @endif
</div>
