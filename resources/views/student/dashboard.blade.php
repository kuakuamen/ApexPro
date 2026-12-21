@extends('layouts.app')

@section('content')
@php
    use App\Support\StIcon;
    use Carbon\Carbon;

    $now = Carbon::now('America/Sao_Paulo');
    $greeting = $now->hour < 12 ? 'Bom dia' : ($now->hour < 18 ? 'Boa tarde' : 'Boa noite');
    $firstName = explode(' ', trim(auth()->user()->name))[0];
    $weekdays = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
    $months = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
    $dateStr = $weekdays[$now->dayOfWeek] . ', ' . $now->day . ' ' . $months[$now->month - 1];

    $num = fn ($v, $d = 1) => $v === null || $v === '' ? '—' : number_format((float) $v, $d, ',', '.');
    $bodyFat = $lastMeasurement?->body_fat;

    $weekLabels = ['S', 'T', 'Q', 'Q', 'S', 'S', 'D'];
    $todayIso = $now->dayOfWeekIso;

    $dayExercises = $currentWorkoutDay?->exercises?->count() ?? 0;
    $minutes = $dayExercises ? max(20, (int) round($dayExercises * 9 / 5) * 5) : null;
    $access = \App\Support\StudentAccess::for(auth()->user());
    $locked = ($access['state'] ?? null) === 'locked';
    if ($locked) {
        $activeDiet = null; // dieta trava junto com o treino
    }
@endphp

<div class="st">

    {{-- Topo: marca do personal --}}
    <div class="st-row" style="justify-content:space-between;">
        @include('student._brand', ['professional' => $professional])
        @if(auth()->user()->profile_photo_url)
            <a href="{{ route('student.profile') }}"><img src="{{ auth()->user()->profile_photo_url }}" alt="Seu perfil" style="width:40px;height:40px;border-radius:13px;object-fit:cover;"></a>
        @else
            <a href="{{ route('student.profile') }}" class="st-ic v2" style="text-decoration:none;font-weight:800;font-size:17px;" aria-label="Seu perfil">{{ mb_strtoupper(mb_substr($firstName, 0, 1)) }}</a>
        @endif
    </div>

    <div style="margin-top:4px;">
        <h1 class="st-h1">{{ $greeting }}, {{ $firstName }}</h1>
        <div class="st-sub">{{ $dateStr }}@if($weekDaysWorked > 0) · {{ $weekDaysWorked }} {{ $weekDaysWorked === 1 ? 'treino' : 'treinos' }} na semana @endif</div>
    </div>

    {{-- Notificações no celular (mensagens programadas do personal) --}}
    @include('student._push')

    {{-- Mensalidade: aviso antes de vencer --}}
    @if($access && ! $locked)
        @include('student._pay', ['access' => $access])
    @endif

    {{-- Treino de hoje --}}
    @if($locked)
        @include('student._locked-card', ['access' => $access])
    @elseif($activeWorkout)
        <div class="st-hero">
            <div class="st-row" style="justify-content:space-between;align-items:flex-start;">
                <div class="st-eyebrow">Treino de hoje</div>
                @if($currentWorkoutDayNumber)
                    <span class="st-pill" style="background:rgba(255,255,255,.18);color:#fff;">{{ $currentWorkoutDayNumber }} de {{ $totalWorkoutDays }}</span>
                @endif
            </div>
            <div class="st-hero-title">{{ $currentWorkoutDay?->name ?? $activeWorkout->name }}</div>
            <div class="st-hero-sub">
                {{ $activeWorkout->name }}
                @if($dayExercises) · {{ $dayExercises }} {{ $dayExercises === 1 ? 'exercício' : 'exercícios' }} · cerca de {{ $minutes }} min @endif
            </div>
            @if($currentWorkoutDay)
                <a href="{{ route('student.workout.active', ['workout' => $activeWorkout, 'day' => $currentWorkoutDay]) }}" class="st-btn st-btn-w">
                    {!! StIcon::svg('play') !!} Começar treino
                </a>
            @else
                <a href="{{ route('workouts.show', $activeWorkout) }}" class="st-btn st-btn-w">Ver treino</a>
            @endif
        </div>

        @if(($activeWorkouts ?? collect())->count() > 1)
            <div class="st-card">
                <div class="st-row-title" style="font-size:14px;">Você tem {{ $activeWorkouts->count() }} treinos</div>
                <div class="st-row-sub" style="margin-bottom:10px;">Toque no que você quer fazer agora.</div>
                <div style="display:flex;flex-wrap:wrap;gap:8px;">
                    @foreach($activeWorkouts as $w)
                        @php $on = $w->id === $activeWorkout->id; @endphp
                        <a href="{{ route('student.dashboard', ['treino' => $w->id]) }}" class="st-pill {{ $on ? '' : 'n' }}"
                           style="padding:8px 14px;font-size:13px;text-decoration:none;{{ $on ? 'background:var(--st-v);color:#fff;' : '' }}">
                            @if($on){!! StIcon::svg('check', 'st-i', 3) !!}@endif {{ $w->name }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    @else
        <div class="st-card st-empty">
            <div class="st-ic v">{!! StIcon::svg('barbell') !!}</div>
            <div class="st-row-title">Seu treino está a caminho</div>
            <div class="st-row-sub">Assim que {{ $professional ? \App\Support\StudentContext::firstName($professional) : 'seu personal' }} montar, ele aparece aqui.</div>
        </div>
    @endif

    {{-- Resumo do corpo --}}
    @if($lastMeasurement)
        <div class="st-stats">
            <div class="st-stat"><b>{{ $num($lastMeasurement->weight) }}</b><span>kg</span></div>
            @if($weightDelta !== null && $weightDelta != 0)
                <div class="st-stat {{ $weightDelta < 0 ? 'good' : '' }}"><b>{{ $weightDelta > 0 ? '+' : '−' }}{{ $num(abs($weightDelta)) }}</b><span>kg desde a última</span></div>
            @else
                <div class="st-stat"><b>{{ $lastMeasurement->date?->format('d/m') ?? '—' }}</b><span>última avaliação</span></div>
            @endif
            <div class="st-stat"><b>{{ $bodyFat ? $num($bodyFat, 0) . '%' : '—' }}</b><span>gordura</span></div>
        </div>
    @endif

    {{-- Dieta --}}
    @if($activeDiet)
        <a href="{{ route('diets.show', $activeDiet) }}" class="st-card st-row">
            <div class="st-ic g">{!! StIcon::svg('salad') !!}</div>
            <div style="flex:1;min-width:0;">
                <div class="st-row-title">{{ $activeDiet->hasDays() ? 'Dieta de hoje' : 'Dieta' }} @if(!empty($activeDietTotalCalories))· {{ number_format($activeDietTotalCalories, 0, ',', '.') }} kcal @endif</div>
                <div class="st-row-sub">
                    @if($activeDiet->hasDays())<b>{{ $activeDiet->name }}</b>@if($nextMeal) · @endif @endif
                    @if($nextMeal)
                        Próxima: {{ mb_strtolower($nextMeal->name) }}@if($nextMeal->time) às {{ \Carbon\Carbon::parse($nextMeal->time)->format('H:i') }}@endif
                    @elseif(!$activeDiet->hasDays())
                        {{ $activeDiet->name }}
                    @endif
                </div>
            </div>
            {!! StIcon::svg('chevron-right', 'st-chev') !!}
        </a>
    @endif

    {{-- Fotos da semana (consultoria online) --}}
    @if($professional)
        @php
            $spLast = \App\Models\PhotoCheckin::where('student_id', auth()->id())->orderByDesc('taken_on')->orderByDesc('id')->first();
            $spDays = $spLast ? (int) $spLast->taken_on->copy()->startOfDay()->diffInDays(today(), false) : null;
            $spFeedback = \App\Models\PhotoCheckin::where('student_id', auth()->id())->whereNotNull('feedback_at')->whereNull('feedback_read_at')->exists();
        @endphp
        <a href="{{ route('student.photos') }}" class="st-card st-row" @if($spFeedback || $spDays === null || $spDays >= 7) style="border-color:var(--st-v2);background:var(--st-vbg);" @endif>
            <div class="st-ic {{ $spFeedback ? 'v' : 'p' }}">{!! StIcon::svg('camera') !!}</div>
            <div style="flex:1;min-width:0;">
                <div class="st-row-title">Fotos da semana</div>
                <div class="st-row-sub">
                    @if($spFeedback)
                        {{ \App\Support\StudentContext::firstName($professional) }} respondeu suas fotos
                    @elseif($spDays === null)
                        Mande suas fotos da semana para {{ \App\Support\StudentContext::firstName($professional) }}
                    @elseif($spDays >= 7)
                        Hora de mandar as fotos desta semana
                    @else
                        Enviadas {{ $spDays === 0 ? 'hoje' : ($spDays === 1 ? 'ontem' : 'há ' . $spDays . ' dias') }}
                    @endif
                </div>
            </div>
            @if($spFeedback)<span class="st-pill v">Novo</span>@endif
            {!! StIcon::svg('chevron-right', 'st-chev') !!}
        </a>
    @endif

    {{-- Dieta do dia + ranking --}}
    @include('student._score', ['activeDiet' => $activeDiet])

    {{-- Meu boneco --}}
    @include('student._boneco')

    {{-- Semana --}}
    <div class="st-card">
        <div class="st-row" style="justify-content:space-between;margin-bottom:12px;">
            <div class="st-row-title" style="font-size:14px;">Sua semana</div>
            @if($streak > 1)
                <span class="st-pill o">{!! StIcon::svg('flame', 'st-i') !!} {{ $streak }} dias seguidos</span>
            @elseif($weekDaysWorked > 0)
                <span class="st-pill v">{{ $weekDaysWorked }} {{ $weekDaysWorked === 1 ? 'dia' : 'dias' }}</span>
            @endif
        </div>
        <div style="display:flex;justify-content:space-between;">
            @foreach($weekLabels as $idx => $label)
                @php $iso = $idx + 1; $done = in_array($iso, $logsThisWeek); $today = $iso === $todayIso; @endphp
                <div style="width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;
                    {{ $done ? 'background:var(--st-v);color:#fff;' : ($today ? 'border:2px solid var(--st-v);color:var(--st-v);' : 'background:var(--st-soft);color:#a0a0b4;') }}">
                    @if($done){!! StIcon::svg('check', 'st-i', 3) !!}@else{{ $label }}@endif
                </div>
            @endforeach
        </div>
    </div>

    {{-- Falar com o personal --}}
    @if($whatsappUrl)
        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="st-card st-row">
            <div class="st-ic wa">{!! StIcon::svg('whatsapp') !!}</div>
            <div style="flex:1;">
                <div class="st-row-title">Falar com {{ \App\Support\StudentContext::firstName($professional) }}</div>
                <div class="st-row-sub">Tirar dúvida do treino ou da dieta</div>
            </div>
            {!! StIcon::svg('chevron-right', 'st-chev') !!}
        </a>
    @endif

    <a href="{{ route('student.progress') }}" class="st-card st-row">
        <div class="st-ic v">{!! StIcon::svg('chart') !!}</div>
        <div style="flex:1;">
            <div class="st-row-title">Sua evolução</div>
            <div class="st-row-sub">Avaliações, fotos e resultados</div>
        </div>
        {!! StIcon::svg('chevron-right', 'st-chev') !!}
    </a>
</div>
@endsection
