<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\BodyMeasurement;
use App\Models\ProfessionalStudent;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use App\Models\WorkoutDay;
use App\Models\DietPlan;
use Carbon\Carbon;

class StudentController extends Controller
{
    private function parseCaloriesValue(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        $normalized = str_replace(',', '.', trim((string) $value));
        if (!preg_match('/-?\d+(\.\d+)?/', $normalized, $matches)) {
            return 0.0;
        }

        $number = (float) $matches[0];
        return $number > 0 ? $number : 0.0;
    }

    private function calculateDietTotalCalories(DietPlan $diet): int
    {
        // Mesma conta da tela da dieta ("1.200 kcal" = 1200)
        return (int) round(\App\Support\Nutrition::sumMeals($diet->meals)['kcal']);
    }

    private function resolveCurrentWorkoutDay(WorkoutPlan $workout, int $studentId): array
    {
        $workout->loadMissing('days.exercises');
        $daysOrdered = $workout->days->sortBy('order')->values();

        if ($daysOrdered->isEmpty()) {
            return [null, null];
        }

        $daysWithExercises = $daysOrdered
            ->filter(fn($day) => $day->exercises->isNotEmpty())
            ->values();

        if ($daysWithExercises->isEmpty()) {
            $currentDay = $daysOrdered->first();
            return [$currentDay, $currentDay ? 1 : null];
        }

        $exerciseDayIndex = [];
        foreach ($daysWithExercises as $index => $day) {
            foreach ($day->exercises as $exercise) {
                $exerciseDayIndex[(int) $exercise->id] = $index;
            }
        }

        $exerciseIds = array_keys($exerciseDayIndex);
        $latestLog = empty($exerciseIds)
            ? null
            : WorkoutLog::where('student_id', $studentId)
                ->whereIn('exercise_id', $exerciseIds)
                ->orderByDesc('date')
                ->orderByDesc('completed_at')
                ->orderByDesc('id')
                ->first();

        if (!$latestLog) {
            $currentDay = $daysWithExercises->first();
        } else {
            $latestDayIndex = $exerciseDayIndex[(int) $latestLog->exercise_id] ?? 0;
            $latestDay = $daysWithExercises[$latestDayIndex] ?? $daysWithExercises->first();
            $latestDate = Carbon::parse((string) $latestLog->date)->toDateString();

            $latestDayExerciseIds = $latestDay->exercises
                ->pluck('id')
                ->map(fn($id) => (int) $id)
                ->values()
                ->all();

            $completedOnLatestDate = empty($latestDayExerciseIds)
                ? []
                : WorkoutLog::where('student_id', $studentId)
                    ->whereDate('date', $latestDate)
                    ->whereIn('exercise_id', $latestDayExerciseIds)
                    ->pluck('exercise_id')
                    ->map(fn($id) => (int) $id)
                    ->unique()
                    ->values()
                    ->all();

            $latestDayCompleted = !empty($latestDayExerciseIds)
                && count(array_diff($latestDayExerciseIds, $completedOnLatestDate)) === 0;

            if ($latestDayCompleted) {
                $nextDayIndex = ($latestDayIndex + 1) % max(1, $daysWithExercises->count());
                $currentDay = $daysWithExercises[$nextDayIndex] ?? $daysWithExercises->first();
            } else {
                $currentDay = $latestDay;
            }
        }

        $dayNumberIndex = $daysOrdered->search(
            fn($day) => (int) $day->id === (int) $currentDay->id
        );
        $currentDayNumber = $dayNumberIndex === false ? null : ((int) $dayNumberIndex + 1);

        return [$currentDay, $currentDayNumber];
    }

    /** Treino travado por mensalidade em aberto: mostra o que falta e o botão de pagar. */
    public function locked()
    {
        $access = \App\Support\StudentAccess::for(Auth::user());
        if (($access['state'] ?? null) !== 'locked') {
            return redirect()->route('student.dashboard');
        }

        return view('student.locked', ['access' => $access, 'professional' => $access['personal']]);
    }

    public function dashboard(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        
        // Buscar o profissional vinculado ao aluno
        $professionalStudent = ProfessionalStudent::where('student_id', $user->id)
            ->with('professional')
            ->first();

        $professional = $professionalStudent ? $professionalStudent->professional : null;

        // O aluno pode ter vários treinos ativos (ex.: "Treino de férias") e escolhe qual fazer.
        $activeWorkouts = $user->workoutPlans()
            ->where('is_active', true)
            ->with('days.exercises')
            ->latest()
            ->get();
        $activeWorkout = $this->chosenWorkout($request, $user->id, $activeWorkouts);

        $currentWorkoutDay = null;
        $currentWorkoutDayNumber = null;
        if ($activeWorkout) {
            [$currentWorkoutDay, $currentWorkoutDayNumber] = $this->resolveCurrentWorkoutDay($activeWorkout, $user->id);
        }

        // Ultimo plano alimentar ativo
        // Dieta de hoje (com dietas por dia da semana); sem dias marcados, a mais recente, como antes.
        $activeDiets = $user->dietPlans()
            ->where('is_active', true)
            ->with('meals.foods')
            ->latest()
            ->get();
        $activeDiet = \App\Models\DietPlan::forDay($activeDiets, \App\Models\DietPlan::today()) ?? $activeDiets->first();

        $activeDietTotalCalories = $activeDiet
            ? $this->calculateDietTotalCalories($activeDiet)
            : null;

        // Histórico de peso (as 5 avaliações mais recentes, da mais antiga para a mais nova)
        $weightHistory = $user->measurements()
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->take(5)
            ->get()
            ->reverse()
            ->values();
        $lastMeasurement = $weightHistory->last();
        $prevMeasurement = $weightHistory->count() > 1 ? $weightHistory[$weightHistory->count() - 2] : null;
        $weightDelta = ($lastMeasurement?->weight && $prevMeasurement?->weight)
            ? round((float) $lastMeasurement->weight - (float) $prevMeasurement->weight, 1)
            : null;

        // Próxima refeição do dia (pelo horário); sem horário, a primeira
        $nextMeal = null;
        if ($activeDiet && $activeDiet->meals->isNotEmpty()) {
            $nowTime = now('America/Sao_Paulo')->format('H:i');
            $meals = $activeDiet->meals->sortBy(fn ($m) => [$m->order ?? 0, $m->id])->values();
            $nextMeal = $meals->filter(fn ($m) => $m->time && \Carbon\Carbon::parse($m->time)->format('H:i') >= $nowTime)
                ->sortBy(fn ($m) => \Carbon\Carbon::parse($m->time)->format('H:i'))
                ->first() ?? $meals->first();
        }

        $professional = $professional ?? \App\Support\StudentContext::professional($user);
        $whatsappUrl = \App\Support\StudentContext::whatsappUrl($professional, 'Oi ' . \App\Support\StudentContext::firstName($professional) . ', tudo bem? Tenho uma dúvida sobre o treino.');

        // Dias da semana com atividade (lun-dom da semana atual)
        $weekStart = Carbon::now()->startOfWeek(Carbon::MONDAY);
        $weekEnd   = Carbon::now()->endOfWeek(Carbon::SUNDAY);
        $logsThisWeek = WorkoutLog::where('student_id', $user->id)
            ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->pluck('date')
            ->map(fn($d) => Carbon::parse($d)->dayOfWeekIso) // 1=seg ... 7=dom
            ->unique()
            ->values()
            ->toArray();

        // Total de dias treinados na semana
        $weekDaysWorked = count($logsThisWeek);
        $totalWorkoutDays = $activeWorkout ? $activeWorkout->days->count() : 5;

        // Streak — dias consecutivos até hoje com pelo menos 1 log
        $streak = 0;
        $checkDay = Carbon::today();
        while (true) {
            $hasLog = WorkoutLog::where('student_id', $user->id)
                ->whereDate('date', $checkDay->toDateString())
                ->exists();
            if (!$hasLog) break;
            $streak++;
            $checkDay->subDay();
        }

        // Último treino concluído (dia com logs, antes de hoje)
        $lastTrainingDate = WorkoutLog::where('student_id', $user->id)
            ->whereDate('date', '<', Carbon::today()->toDateString())
            ->orderByDesc('date')
            ->value('date');

        $lastTrainingDaysAgo = $lastTrainingDate
            ? Carbon::parse($lastTrainingDate)->diffInDays(Carbon::today())
            : null;

        return view('student.dashboard', compact(
            'user', 'professional', 'activeWorkout', 'activeWorkouts', 'activeDiet', 'activeDietTotalCalories', 'weightHistory',
            'logsThisWeek', 'weekDaysWorked', 'totalWorkoutDays',
            'streak', 'lastTrainingDate', 'lastTrainingDaysAgo',
            'currentWorkoutDay', 'currentWorkoutDayNumber',
            'lastMeasurement', 'weightDelta', 'nextMeal', 'whatsappUrl'
        ));
    }

    /**
     * Qual treino ativo aparece na tela inicial do aluno:
     * 1) o que ele escolheu agora (?treino=ID), 2) o último que escolheu/começou,
     * 3) o último em que marcou exercício, 4) o mais novo.
     */
    private function chosenWorkout(Request $request, int $studentId, $activeWorkouts): ?WorkoutPlan
    {
        if ($activeWorkouts->isEmpty()) {
            return null;
        }
        $byId = $activeWorkouts->keyBy('id');

        $asked = (int) $request->query('treino', 0);
        if ($asked && $byId->has($asked)) {
            $request->session()->put('student_workout_choice', $asked);
            return $byId[$asked];
        }

        $saved = (int) $request->session()->get('student_workout_choice', 0);
        if ($saved && $byId->has($saved)) {
            return $byId[$saved];
        }

        if ($activeWorkouts->count() > 1) {
            $lastPlanId = WorkoutLog::where('workout_logs.student_id', $studentId)
                ->join('exercises', 'exercises.id', '=', 'workout_logs.exercise_id')
                ->join('workout_days', 'workout_days.id', '=', 'exercises.workout_day_id')
                ->whereIn('workout_days.workout_plan_id', $byId->keys())
                ->orderByDesc('workout_logs.date')
                ->orderByDesc('workout_logs.id')
                ->value('workout_days.workout_plan_id');
            if ($lastPlanId && $byId->has((int) $lastPlanId)) {
                return $byId[(int) $lastPlanId];
            }
        }

        return $activeWorkouts->first();
    }

    public function activeWorkout(Request $request, WorkoutPlan $workout, WorkoutDay $day)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Garante que o treino pertence ao aluno
        abort_if($workout->student_id !== $user->id, 403);
        abort_if($day->workout_plan_id !== $workout->id, 404);

        // O treino que o aluno começou passa a ser o da tela inicial
        $request->session()->put('student_workout_choice', $workout->id);

        $day->load('exercises');

        $todayDate = now('America/Sao_Paulo')->toDateString();
        $todayLogs = WorkoutLog::where('student_id', $user->id)
            ->whereDate('date', $todayDate)
            ->pluck('exercise_id')
            ->toArray();

        $requestedExerciseId = (int) $request->query('exercise_id', 0);
        $startExerciseId = null;

        if ($requestedExerciseId > 0) {
            $exerciseIds = $day->exercises->pluck('id')->map(fn($id) => (int) $id)->values();

            if ($exerciseIds->contains($requestedExerciseId)) {
                $startExerciseId = $requestedExerciseId;
            }
        }

        if (!$startExerciseId) {
            $startExerciseId = $day->exercises->first()?->id;
        }

        // O que o aluno fez da última vez em cada exercício (carga × reps), para servir de referência
        $exerciseIds = $day->exercises->pluck('id')->all();
        $lastSets = WorkoutLog::where('student_id', $user->id)
            ->whereIn('exercise_id', $exerciseIds)
            ->whereDate('date', '<', $todayDate)
            ->whereNotNull('sets_data')
            ->orderByDesc('date')->orderByDesc('id')
            ->get(['exercise_id', 'date', 'sets_data'])
            ->unique('exercise_id')
            ->keyBy('exercise_id');
        $todaySets = WorkoutLog::where('student_id', $user->id)
            ->whereIn('exercise_id', $exerciseIds)
            ->whereDate('date', $todayDate)
            ->get(['exercise_id', 'sets_data'])
            ->keyBy('exercise_id');

        $groupSizes = $day->exercises->pluck('group_key')->filter()->countBy();
        $plan = $day->exercises->values()->map(function ($ex) use ($lastSets, $todaySets, $groupSizes, $todayLogs) {
            $media = $ex->embed_video_url ?? $ex->video_url;
            $last = $lastSets->get($ex->id);
            $doneToday = in_array($ex->id, $todayLogs);

            return [
                'id' => $ex->id,
                'name' => $ex->name,
                'observation' => $ex->observation,
                'seconds' => $ex->isSeconds(),
                'rest' => \App\Support\SetPlan::restSeconds($ex->rest_time),
                'rest_label' => \App\Support\SetPlan::restLabel($ex->rest_time),
                'group' => $ex->group_key ? ([2 => 'Bi-set', 3 => 'Tri-set'][$groupSizes[$ex->group_key] ?? 0] ?? 'Circuito') : null,
                // Exercícios do mesmo bi-set/tri-set aparecem juntos na mesma tela do treino
                'group_key' => $ex->group_key && ($groupSizes[$ex->group_key] ?? 0) > 1 ? (string) $ex->group_key : null,
                'media' => $media,
                'media_type' => \App\Support\SetPlan::isImage($media) ? 'image' : (\App\Support\SetPlan::isCatalogVideo($media) ? 'clip' : (preg_match('/\.(mp4|webm|ogg)(\?|$)/i', (string) $media) ? 'video' : ($media ? 'iframe' : null))),
                'poster' => \App\Support\SetPlan::posterUrl($media),
                'done_today' => $doneToday,
                'rows' => collect(\App\Support\SetPlan::rows($ex))->map(function ($r, $i) use ($todaySets, $ex, $doneToday) {
                    $saved = $todaySets->get($ex->id)?->sets_data[$i] ?? null;

                    return [
                        'n' => $r['n'],
                        'target_reps' => $r['reps'],
                        'target_load' => $r['load'],
                        'kg' => $saved['kg'] ?? (preg_match('/^\d+([.,]\d+)?$/', (string) $r['load']) ? $r['load'] : ''),
                        'reps' => $saved['reps'] ?? (preg_match('/^\d+$/', (string) $r['reps']) ? $r['reps'] : ''),
                        'done' => $doneToday,
                    ];
                })->all(),
                'last' => $last ? [
                    'date' => \Carbon\Carbon::parse($last->date)->format('d/m'),
                    'sets' => collect($last->sets_data)->filter(fn ($s) => ($s['kg'] ?? '') !== '' || ($s['reps'] ?? '') !== '')
                        ->map(fn ($s) => trim(($s['kg'] !== '' ? $s['kg'] . ' kg' : '') . (($s['reps'] ?? '') !== '' ? ' × ' . $s['reps'] : ''), ' ×'))
                        ->values()->all(),
                ] : null,
            ];
        });

        $professional = \App\Support\StudentContext::professional($user);

        return view('student.active-workout', compact('workout', 'day', 'todayLogs', 'startExerciseId', 'plan', 'professional'));
    }

    public function progress()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Histórico de treinos por semana (últimas 8 semanas)
        $weeklyStats = [];
        for ($i = 7; $i >= 0; $i--) {
            $weekStart = Carbon::now()->subWeeks($i)->startOfWeek(Carbon::MONDAY);
            $weekEnd   = Carbon::now()->subWeeks($i)->endOfWeek(Carbon::SUNDAY);
            $count = WorkoutLog::where('student_id', $user->id)
                ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
                ->distinct('date')->count('date');
            $weeklyStats[] = [
                'label' => $weekStart->format('d/M'),
                'count' => $count,
            ];
        }

        // Total geral de treinos
        $totalWorkouts = WorkoutLog::where('student_id', $user->id)
            ->distinct('date')->count('date');

        // Streak atual
        $streak = 0;
        $checkDay = Carbon::today();
        while (true) {
            $hasLog = WorkoutLog::where('student_id', $user->id)
                ->whereDate('date', $checkDay->toDateString())->exists();
            if (!$hasLog) break;
            $streak++;
            $checkDay->subDay();
        }

        // Melhor streak histórico
        $allDates = WorkoutLog::where('student_id', $user->id)
            ->distinct('date')->orderBy('date')->pluck('date')
            ->map(fn($d) => Carbon::parse($d));
        $bestStreak = 0; $cur = 0; $prev = null;
        foreach ($allDates as $d) {
            if ($prev && $d->diffInDays($prev) === 1) { $cur++; } else { $cur = 1; }
            $bestStreak = max($bestStreak, $cur);
            $prev = $d;
        }

        // Treinos este mês
        $thisMonthCount = WorkoutLog::where('student_id', $user->id)
            ->whereMonth('date', Carbon::now()->month)
            ->whereYear('date', Carbon::now()->year)
            ->distinct('date')->count('date');

        // Avaliações (mais recente primeiro) e gráfico de peso (até 12 pontos, em ordem de data)
        $measurements = $user->measurements()->orderByDesc('date')->orderByDesc('id')->get();
        $latestMeasurement = $measurements->first();
        $weightPoints = $measurements->filter(fn ($m) => (float) $m->weight > 0)->take(12)->reverse()->values()
            ->map(fn ($m) => ['date' => $m->date?->format('d/m') ?? '', 'value' => (float) $m->weight]);

        // Antes e depois: avaliações com pelo menos uma das 4 fotos (frente, costas, lado D, lado E),
        // da mais antiga para a mais nova. O aluno escolhe quais comparar, como no perfil do personal.
        $photoViews = ['front' => 'photo_front', 'back' => 'photo_back', 'side_right' => 'photo_side_right', 'side_left' => 'photo_side_left'];
        $photoList = $measurements->sortBy(fn ($m) => [$m->date?->format('Y-m-d'), $m->id])->values()
            ->map(function ($m) use ($photoViews) {
                $photos = [];
                foreach ($photoViews as $k => $col) {
                    $has = $k === 'side_right' ? ($m->photo_side_right || $m->photo_side) : (bool) $m->{$col};
                    $photos[$k] = $has ? route('measurement.photo', [$m->id, $k]) . '?v=' . ($m->updated_at?->timestamp ?? 0) : null;
                }
                $n = fn ($v) => $v === null || $v === '' ? null : (float) $v;

                return [
                    'id' => $m->id,
                    'date' => $m->date?->format('d/m/Y') ?? '—',
                    'iso' => $m->date?->format('Y-m-d'),
                    'weight' => $n($m->weight),
                    'fat' => $n($m->body_fat),
                    'photos' => $photos,
                ];
            })
            ->filter(fn ($m) => count(array_filter($m['photos'])) > 0)->values();

        $professional = \App\Support\StudentContext::professional($user);

        return view('student.progress', compact(
            'user', 'weeklyStats', 'totalWorkouts', 'streak',
            'bestStreak', 'thisMonthCount', 'latestMeasurement',
            'measurements', 'weightPoints', 'photoList', 'professional'
        ));
    }

    /** O aluno baixa o resultado de uma avaliação dele (com a marca do personal). */
    public function measurementPdf(BodyMeasurement $measurement)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        abort_unless((int) $measurement->student_id === (int) $user->id, 403);

        $professional = ($measurement->professional_id ? \App\Models\User::find($measurement->professional_id) : null)
            ?? \App\Support\StudentContext::professional($user);

        $r = \App\Support\AssessmentResult::build($measurement, $professional?->id);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('personal.measurements.result-pdf', [
            'r' => $r,
            'professional' => $professional ?? $user,
            'generatedAt' => now()->timezone('America/Sao_Paulo'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('minha-avaliacao-' . ($measurement->date?->format('Y-m-d') ?? now()->format('Y-m-d')) . '.pdf');
    }

    public function profile()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $professional = \App\Support\StudentContext::professional($user);
        $whatsappUrl = \App\Support\StudentContext::whatsappUrl($professional, 'Oi ' . \App\Support\StudentContext::firstName($professional) . ', tudo bem?');
        $latestMeasurement = $user->measurements()->orderByDesc('date')->first();
        $totalWorkouts = WorkoutLog::where('student_id', $user->id)
            ->distinct('date')->count('date');

        return view('student.profile', compact('user', 'professional', 'latestMeasurement', 'totalWorkouts', 'whatsappUrl'));
    }

    public function updatePhoto(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $request->validate(['profile_photo' => ['required', 'image', 'max:5120']]);

        if (!empty($user->profile_photo_path)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($user->profile_photo_path);
        }

        $user->update([
            'profile_photo_path' => $request->file('profile_photo')->store('profile-photos', 'public'),
        ]);

        return back()->with('success', 'Foto atualizada com sucesso!');
    }

    /** A antiga tela de evolução virou a página Evolução (student.progress). */
    public function evolution()
    {
        return redirect()->route('student.progress');
    }
}
