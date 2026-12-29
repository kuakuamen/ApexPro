<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\WorkoutPlan;
use App\Models\User;
use App\Models\ProfessionalStudent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\WorkoutLog;
use App\Services\ExerciseCatalogService;

class WorkoutPlanController extends Controller
{
    protected ExerciseCatalogService $exerciseCatalog;

    public function __construct(ExerciseCatalogService $exerciseCatalog)
    {
        $this->exerciseCatalog = $exerciseCatalog;
    }

    private function canViewWorkout(User $user, WorkoutPlan $workout): bool
    {
        return (int) $user->id === (int) $workout->student_id
            || (int) $user->id === (int) $workout->personal_id;
    }

    private function workoutPdfFilename(WorkoutPlan $workout): string
    {
        $sanitize = static function (string $text): string {
            $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
            $text = preg_replace('/[^a-z0-9]+/i', '-', $text) ?? $text;
            return trim(strtolower($text), '-');
        };

        $student = $sanitize((string) optional($workout->student)->name);
        $name = $sanitize((string) $workout->name);
        $base = trim("treino-{$student}-{$name}", '-');

        return ($base !== '' ? $base : 'treino') . '.pdf';
    }

    /**
     * Alterna o status de conclusão de um exercício (AJAX).
     */
    public function toggleExercise(Request $request, $exerciseId)
    {
        try {
            /** @var User $user */
            $user = Auth::user();
            
            // Validar se usuário está autenticado
            if (!$user) {
                return response()->json(['error' => 'Não autenticado'], 401);
            }
            
            // Validar se é aluno
            if ($user->role !== 'aluno') {
                return response()->json(['error' => 'Acesso negado - apenas alunos'], 403);
            }
            
            // Validar se exercício existe
            $exercise = \App\Models\Exercise::with('day')->find($exerciseId);
            if (!$exercise) {
                return response()->json(['error' => 'Exercício não encontrado'], 404);
            }

            // Só o aluno dono do treino marca o exercício
            if ((int) WorkoutPlan::whereKey($exercise->day?->workout_plan_id)->value('student_id') !== (int) $user->id) {
                return response()->json(['error' => 'Exercício não é do seu treino'], 403);
            }

            // Carga e repetições feitas em cada série (vindas da tela de treino)
            $sets = collect((array) $request->input('sets', []))
                ->take(12)
                ->map(fn ($s) => [
                    'kg' => mb_substr(trim((string) data_get($s, 'kg', '')), 0, 20),
                    'reps' => mb_substr(trim((string) data_get($s, 'reps', '')), 0, 20),
                    'done' => (bool) data_get($s, 'done', true),
                ])
                ->values()
                ->all();
            
            $date = now('America/Sao_Paulo')->toDateString();

            // Verificar se já existe log para hoje
            $log = WorkoutLog::where('student_id', $user->id)
                ->where('exercise_id', $exerciseId)
                ->where('date', $date)
                ->first();

            // Modo idempotente para a tela active-workout (não desmarca se já existir)
            if ((string) $request->input('mode', '') === 'complete') {
                if (!$log) {
                    WorkoutLog::create([
                        'student_id' => $user->id,
                        'exercise_id' => $exerciseId,
                        'date' => $date,
                        'completed_at' => now('America/Sao_Paulo'),
                        'sets_data' => $sets ?: null,
                    ]);
                } elseif ($sets) {
                    $log->update(['sets_data' => $sets]);
                }

                return response()->json(['status' => 'completed', 'message' => 'Exercício marcado']);
            }

            if ($log) {
                // Se existe, apaga (desmarca)
                $log->delete();
                return response()->json(['status' => 'uncompleted', 'message' => 'Exercício desmarcado']);
            }

            // Se não existe, cria (marca)
            WorkoutLog::create([
                'student_id' => $user->id,
                'exercise_id' => $exerciseId,
                'date' => $date,
                'completed_at' => now('America/Sao_Paulo'),
            ]);

            return response()->json(['status' => 'completed', 'message' => 'Exercício marcado']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erro ao processing: ' . $e->getMessage()], 500);
        }
    }

    public function exerciseYoutubeVideo(Request $request)
    {
        if (Auth::user()?->role !== 'aluno') {
            abort(403);
        }

        $exerciseName = $this->cleanExerciseName(trim((string) $request->query('name')));

        if ($exerciseName === '') {
            return response()->json(['message' => 'Nome do exercicio nao informado.'], 422);
        }

        $apiKey = (string) config('services.youtube.api_key');

        if (!$apiKey) {
            return response()->json(['message' => 'Busca de videos indisponivel: chave do YouTube nao configurada.'], 503);
        }

        $cacheKey = 'youtube_exercise_video_v6_' . md5(mb_strtolower($exerciseName));

        $video = Cache::get($cacheKey);

        if (!$video) {
            try {
                $video = $this->searchYoutubeExerciseVideo($apiKey, $exerciseName);

                if ($video) {
                    Cache::put($cacheKey, $video, now()->addYear());
                }
            } catch (\Throwable $e) {
                Log::warning('YouTube exercise video lookup failed', [
                    'exercise' => $exerciseName,
                    'error' => $e->getMessage(),
                ]);

                return response()->json(['message' => 'Nao foi possivel consultar o YouTube agora. Tente novamente em instantes.'], 503);
            }
        }

        if (!$video) {
            return response()->json(['message' => 'Nao encontrei um video para este exercicio.'], 404);
        }

        return response()->json($video);
    }

    private function searchYoutubeExerciseVideo(string $apiKey, string $exerciseName): ?array
    {
        $queries = $this->youtubeQueryCandidates($exerciseName);

        $item = null;

        foreach ($queries as $query) {
            $response = Http::timeout(8)->get('https://www.googleapis.com/youtube/v3/search', [
                'part' => 'snippet',
                'q' => $query,
                'key' => $apiKey,
                'type' => 'video',
                'videoEmbeddable' => 'true',
                'videoDuration' => 'short',
                'safeSearch' => 'strict',
                'maxResults' => 20,
                'relevanceLanguage' => 'pt',
            ]);

            if (!$response->successful()) {
                throw new \RuntimeException('YouTube search API returned HTTP ' . $response->status());
            }

            $items = collect($response->json('items', []))
                ->filter(fn ($video) => $this->youtubeResultMatchesExercise($exerciseName, $video))
                ->values();

            if ($items->isEmpty()) {
                continue;
            }

            $durations = $this->youtubeVideoDurations($apiKey, $items->pluck('id.videoId')->filter()->values()->all());

            $items = $items->map(function ($video) {
                $text = mb_strtolower(
                    ($video['snippet']['title'] ?? '') . ' ' . ($video['snippet']['description'] ?? '')
                );

                $bonus = 0;
                if (str_contains($text, 'gif') || str_contains($text, 'animacao') || str_contains($text, 'animação')) {
                    $bonus += 2;
                }
                if (str_contains($text, '#shorts') || str_contains($text, 'shorts')) {
                    $bonus += 1;
                }

                $video['_bonus_score'] = $bonus;
                return $video;
            })->sortByDesc('_bonus_score')->values();

            $item = $items->first(function ($video) use ($durations) {
                $videoId = $video['id']['videoId'] ?? null;
                return $videoId && isset($durations[$videoId]) && $durations[$videoId] <= 30;
            });

            if ($item) {
                break;
            }
        }

        $videoId = $item['id']['videoId'] ?? null;

        if (!$videoId) {
            return null;
        }

        return [
            'video_id' => $videoId,
            'title' => $item['snippet']['title'] ?? $exerciseName,
            'channel_title' => $item['snippet']['channelTitle'] ?? null,
        ];
    }

    private function youtubeResultMatchesExercise(string $exerciseName, array $item): bool
    {
        $text = $this->normalizeExerciseText(($item['snippet']['title'] ?? '') . ' ' . ($item['snippet']['description'] ?? ''));
        $exercise = $this->normalizeExerciseText($exerciseName);

        $tokens = collect(explode(' ', $exercise))
            ->reject(fn ($term) => mb_strlen($term) < 4 || in_array($term, ['para', 'parede', 'porta', 'polia', 'corda', 'com', 'exercicio', 'execucao', 'musculacao'], true))
            ->values();

        if ($tokens->isNotEmpty()) {
            $matched = $tokens->filter(fn ($term) => str_contains($text, $term))->count();
            $required = $tokens->count() >= 2 ? 2 : 1;
            if ($matched < $required) {
                return false;
            }
        }

        if (str_contains($exercise, 'deitada') && !str_contains($text, 'deitad')) {
            return false;
        }

        if ((str_contains($exercise, 'crucifixo') || str_contains($exercise, 'fly'))
            && (str_contains($text, 'supino') || str_contains($text, 'press'))) {
            return false;
        }

        $conflicts = [
            'reto' => ['inclinado', 'declinado'],
            'inclinado' => ['reto', 'declinado'],
            'declinado' => ['reto', 'inclinado'],
            'barra' => ['halter', 'halteres', 'dumbbell'],
            'halteres' => ['barra', 'barbell'],
            'halter' => ['barra', 'barbell'],
        ];

        foreach ($conflicts as $term => $blockedTerms) {
            if (str_contains($exercise, $term)) {
                foreach ($blockedTerms as $blockedTerm) {
                    if (str_contains($text, $blockedTerm)) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    private function youtubeQueryCandidates(string $exerciseName): array
    {
        $base = trim($exerciseName);
        $normalized = $this->normalizeExerciseText($base);

        $aliases = [
            'flexora deitada' => 'mesa flexora deitada',
            'cadeira flexora' => 'mesa flexora',
            'elevacao pelvica com barra' => 'hip thrust com barra',
            'gluteo na maquina' => 'gluteo maquina',
            'crucifixo inclinado com halteres' => 'crucifixo inclinado halteres',
            'desenvolvimento com halteres sentado' => 'desenvolvimento sentado halteres',
        ];

        $preferred = $base;
        foreach ($aliases as $pt => $replacement) {
            if (str_contains($normalized, $pt)) {
                $preferred = $replacement;
                break;
            }
        }

        return [
            $preferred . ' gif shorts execução exercício musculação',
            $preferred . ' execução exercício musculação',
            $base . ' gif shorts',
            $base . ' execução exercício musculação',
        ];
    }

    private function youtubeVideoDurations(string $apiKey, array $videoIds): array
    {
        if ($videoIds === []) {
            return [];
        }

        $response = Http::timeout(8)->get('https://www.googleapis.com/youtube/v3/videos', [
            'part' => 'contentDetails',
            'id' => implode(',', $videoIds),
            'key' => $apiKey,
        ]);

        if (!$response->successful()) {
            return [];
        }

        return collect($response->json('items', []))
            ->mapWithKeys(function ($item) {
                return [
                    $item['id'] => $this->youtubeDurationToSeconds($item['contentDetails']['duration'] ?? ''),
                ];
            })
            ->filter(fn ($seconds) => $seconds !== null)
            ->all();
    }

    private function youtubeDurationToSeconds(string $duration): ?int
    {
        if (!preg_match('/^PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/', $duration, $matches)) {
            return null;
        }

        return ((int) ($matches[1] ?? 0) * 3600)
            + ((int) ($matches[2] ?? 0) * 60)
            + (int) ($matches[3] ?? 0);
    }

    private function normalizeExerciseText(string $text): string
    {
        $text = mb_strtolower($text);
        $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
        $text = preg_replace('/[^a-z0-9]+/', ' ', $text) ?? $text;

        return trim(preg_replace('/\s+/', ' ', $text) ?? $text);
    }

    /**
     * Remove termos em inglês do nome do exercício antes de buscar no YouTube.
     * Ex: "Puxada Alta (Lat Pulldown) com Barra" → "Puxada Alta com Barra"
     */
    private function cleanExerciseName(string $name): string
    {
        // Remove conteúdo em parênteses que contém letras maiúsculas ou palavras em inglês
        $name = preg_replace('/\s*\([^)]*[A-Z][^)]*\)/', '', $name) ?? $name;

        // Remove termos técnicos em inglês comuns que a IA coloca
        $englishTerms = [
            'Lat Pulldown', 'Pull Down', 'Pulldown', 'Pull-down',
            'Deadlift', 'Squat', 'Bench Press', 'Overhead Press',
            'Romanian', 'Bulgarian', 'Goblet', 'Cable', 'Barbell',
            'Dumbbell', 'Leg Press', 'Leg Curl', 'Leg Extension',
            'Hip Thrust', 'Plank', 'Push Up', 'Push-Up', 'Pushup',
            'Pull Up', 'Pull-Up', 'Pullup', 'Chin Up', 'Chin-Up',
            'Crunch', 'Lunge', 'Row', 'Fly', 'Flye', 'Curl',
            'Press', 'Raise', 'Extension', 'Kickback', 'Shrug',
        ];

        foreach ($englishTerms as $term) {
            $name = preg_replace('/\b' . preg_quote($term, '/') . '\b/i', '', $name) ?? $name;
        }

        // Limpa espaços extras
        return trim(preg_replace('/\s+/', ' ', $name) ?? $name);
    }

    /**
     * Lista os treinos disponíveis.
     */
    public function index()
    {
        /** @var User $user */
        $user = Auth::user();
        
        if ($user->role === 'personal') {
            // Personal vê os treinos dos seus alunos (busca por nome do aluno ou do treino)
            $search = trim((string) request()->query('q', ''));
            $students = $user->students()->with(['workoutPlans.days.exercises'])->get();
            $workouts = $students
                ->flatMap(fn ($st) => $st->workoutPlans->each(fn ($w) => $w->setRelation('student', $st)))
                ->when($search !== '', fn ($c) => $c->filter(fn ($w) => str_contains(mb_strtolower($w->student->name . ' ' . $w->name), mb_strtolower($search))))
                ->sortByDesc('created_at')
                ->values();

            // Último dia em que cada aluno marcou exercício feito
            $lastTrainedAt = WorkoutLog::whereIn('student_id', $students->pluck('id'))
                ->groupBy('student_id')
                ->selectRaw('student_id, MAX(date) as last_date')
                ->pluck('last_date', 'student_id');

            // Alunos ativos sem nenhum treino ativo (atalho para criar)
            $studentsWithoutWorkout = $students
                ->filter(fn ($st) => $st->is_active && ! $st->workoutPlans->contains('is_active', true))
                ->sortBy('name')
                ->values();

            return view('workouts.index', compact('workouts', 'search', 'lastTrainedAt', 'studentsWithoutWorkout'));
        } else {
            // Aluno vê seus próprios treinos ativos
            $workouts = $user->workoutPlans()
                ->where('is_active', true)
                ->latest()
                ->get();
        }

        return view('workouts.index', compact('workouts'));
    }

    /**
     * Exibe o formulário de criação de treino (Apenas Personal).
     */
    public function create(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->role !== 'personal') {
            abort(403, 'Apenas personal trainers podem criar treinos.');
        }

        // Busca apenas os alunos vinculados a este personal
        $students = $user->students()->get();
        $catalogExercises = $this->exerciseCatalog->getCatalogItemsWithGroups();
        
        // Se vier student_id na URL, pré-seleciona
        $selectedStudentId = $request->query('student_id');

        $importSessions = $this->importableSessions($user);

        return view('workouts.create', compact('students', 'selectedStudentId', 'catalogExercises', 'importSessions'));
    }

    /**
     * Salva o treino no banco de dados.
     */
    public function store(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->role !== 'personal') {
            abort(403);
        }

        // Validar que student_id existe E pertence ao personal autenticado
        $personalId = $user->id;
        $studentId = $request->input('student_id');
        $studentBelongsToPersonal = ProfessionalStudent::where('professional_id', $personalId)
            ->where('student_id', $studentId)
            ->exists();
        
        if (!$studentBelongsToPersonal) {
            abort(403, 'Este aluno não está vinculado a você.');
        }

        $validated = $request->validate(array_merge([
            'student_id' => 'required|exists:users,id',
        ], $this->workoutRules()));

        try {
            $deactivateOthers = $request->boolean('deactivate_others');
            $plan = DB::transaction(function () use ($validated, $deactivateOthers) {
                // O aluno pode ter vários treinos ativos (ex.: "Treino de férias").
                // Só inativa os outros se o personal marcar a opção no formulário.
                if ($deactivateOthers) {
                    WorkoutPlan::where('student_id', $validated['student_id'])
                        ->where('is_active', true)
                        ->update(['is_active' => false]);
                }

                $plan = WorkoutPlan::create([
                    'student_id' => $validated['student_id'],
                    'personal_id' => Auth::id(),
                    'name' => $validated['name'],
                    'goal' => $validated['goal'] ?? null,
                    'notes' => $this->cleanNotes($validated['notes'] ?? null),
                    'start_date' => now(),
                    'is_active' => true,
                ]);

                $this->saveSessions($plan, $validated['days']);

                return $plan;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['days' => $e->getMessage()]);
        }
        // Continua no editor do treino recém-criado, para o personal seguir ajustando.
        return redirect()->route('workouts.edit', array_filter(['workout' => $plan, 'voltar' => \App\Support\BackUrl::safe($request->input('voltar'))]))->with('success', 'Treino criado com sucesso! Você pode continuar ajustando.');
    }

    /** Observações gerais: sem espaços sobrando; vazio vira null. */
    private function cleanNotes(?string $notes): ?string
    {
        $notes = trim((string) $notes);

        return $notes === '' ? null : $notes;
    }

    /** Regras do editor de treino (sessões com exercícios, no estilo Next Fit). */
    private function workoutRules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'goal' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:3000',
            'days' => 'required|array|min:1',
            'days.*.id' => 'nullable|integer',
            'days.*.name' => 'required|string|max:120',
            'days.*.exercises' => 'required|array|min:1',
            'days.*.exercises.*.id' => 'nullable|integer',
            'days.*.exercises.*.name' => 'required|string',
            'days.*.exercises.*.sets' => 'nullable|string|max:20',
            'days.*.exercises.*.reps' => 'nullable|string|max:60',
            'days.*.exercises.*.exercise_type' => 'nullable|in:reps,seconds',
            'days.*.exercises.*.load' => 'nullable|string|max:60',
            'days.*.exercises.*.group_key' => 'nullable|string|max:40',
            'days.*.exercises.*.rest_time' => 'nullable|string|max:20',
            'days.*.exercises.*.observation' => 'nullable|string|max:500',
            'days.*.exercises.*.custom_exercise' => 'nullable',
            'days.*.exercises.*.video_url' => 'nullable|string|max:500',
            'days.*.exercises.*.keep_gif' => 'nullable|boolean',
        ];
    }

    /**
     * Quais dias e exercícios do treino continuam. Quem continua mantém o registro: é nele que ficam as cargas que o aluno anotou.
     * Vale o id do formulário, só se for deste treino e o exercício for o mesmo (nome trocado = outro exercício).
     * Sem id que sirva (página aberta antes, sessão refeita), vale o nome, primeiro no mesmo dia.
     * @return array{0: array<int, \App\Models\WorkoutDay>, 1: array<string, \App\Models\Exercise>} por posição: [dia] e ["dia.exercício"]
     */
    private function matchSessions(WorkoutPlan $plan, array $sessions): array
    {
        $key = fn ($name) => \App\Support\LoadProgress::key((string) $name);
        $freeDays = $plan->days()->get()->keyBy('id');
        $free = \App\Models\Exercise::whereIn('workout_day_id', $freeDays->keys())->orderBy('order')->orderBy('id')->get()->keyBy('id');
        $days = $exercises = [];

        foreach ($sessions as $i => $s) {
            if ($d = $freeDays->get((int) ($s['id'] ?? 0))) {
                $days[$i] = $freeDays->pull($d->id);
            }
        }
        foreach ($sessions as $i => $s) {
            if (! isset($days[$i]) && $d = $freeDays->first(fn ($d) => $key($d->name) === $key($s['name']))) {
                $days[$i] = $freeDays->pull($d->id);
            }
        }

        $rows = [];
        foreach ($sessions as $i => $s) {
            foreach (array_values($s['exercises']) as $j => $e) {
                $rows["{$i}.{$j}"] = ['id' => (int) ($e['id'] ?? 0), 'key' => $key($e['name']), 'day' => $days[$i]->id ?? null];
            }
        }
        $rules = [
            fn ($r, $e) => $r['id'] === $e->id,
            fn ($r, $e) => $r['day'] === $e->workout_day_id,
            fn ($r, $e) => true,
        ];
        foreach ($rules as $rule) {
            foreach ($rows as $pos => $r) {
                if (! isset($exercises[$pos]) && $e = $free->first(fn ($e) => $key($e->name) === $r['key'] && $rule($r, $e))) {
                    $exercises[$pos] = $free->pull($e->id);
                }
            }
        }

        return [$days, $exercises];
    }

    /**
     * Exercícios do treino com algo anotado pelo aluno: em quantos dias, e em quantos com carga.
     * @return \Illuminate\Support\Collection<int, array{id: int, name: string, text: string}>
     */
    private function loggedExercises(WorkoutPlan $plan): \Illuminate\Support\Collection
    {
        $exercises = \App\Models\Exercise::whereIn('workout_day_id', $plan->days()->reorder()->select('id'))->get()->keyBy('id');
        $n = fn (int $d) => $d === 1 ? '1 dia' : "{$d} dias";

        return WorkoutLog::whereIn('exercise_id', $exercises->keys())->get()->groupBy('exercise_id')->map(function ($logs, $id) use ($exercises, $n) {
            $kg = $logs->filter(fn ($l) => collect((array) $l->sets_data)->contains(fn ($s) => \App\Support\LoadProgress::kg($s['kg'] ?? null) !== null))->count();

            return ['id' => (int) $id, 'name' => $exercises[$id]->name,
                'text' => "{$exercises[$id]->name} ({$n($logs->count())} de treino, " . ($kg ? "{$n($kg)} com carga)" : 'sem carga)')];
        })->values();
    }

    /** Grava as sessões (dias) e os exercícios do plano. O que continua no treino é atualizado, não recriado. */
    private function saveSessions(WorkoutPlan $plan, array $sessions, bool $confirmLoss = false): void
    {
        $sessions = array_values($sessions);
        [$oldDays, $oldExercises] = $this->matchSessions($plan, $sessions);
        $keepDays = $keepExercises = [];
        if (! $confirmLoss) {
            $lost = $this->loggedExercises($plan)->whereNotIn('id', array_map(fn ($e) => $e->id, $oldExercises));
            if ($lost->isNotEmpty()) {
                throw new \RuntimeException('Nada foi salvo ainda. Esta mudança apaga o que o aluno já anotou em: ' . $lost->pluck('text')->implode('; ')
                    . '. Para apagar mesmo assim, salve de novo e confirme.');
            }
        }

        // Vídeos do próprio personal (Biblioteca > Meus vídeos) que ele pôs no lugar do GIF
        $ownVideos = array_flip(\App\Models\PersonalVideo::urlsFor((int) $plan->personal_id));
        // ...e por nome de exercício: entra sozinho no lugar do GIF (a não ser que ele tenha escolhido o GIF)
        $ownByKey = \App\Models\PersonalVideo::byKeyFor((int) $plan->personal_id);

        foreach ($sessions as $dayIndex => $dayData) {
            $day = $oldDays[$dayIndex] ?? $plan->days()->make();
            $day->fill([
                'name' => trim($dayData['name']),
                'order' => $dayIndex,
            ])->save();
            $keepDays[] = $day->id;

            // Conjugado só vale com 2+ exercícios na mesma chave.
            $groupSizes = collect($dayData['exercises'])->pluck('group_key')->filter()->countBy();

            foreach (array_values($dayData['exercises']) as $exerciseIndex => $exerciseData) {
                if (! empty($exerciseData['custom_exercise'])) {
                    $customName = trim((string) ($exerciseData['name'] ?? ''));
                    if ($customName === '') {
                        throw new \RuntimeException('Exercicio personalizado sem nome.');
                    }
                    $resolvedExercise = ['name' => $customName, 'media_url' => null];
                } elseif (str_contains((string) ($exerciseData['video_url'] ?? ''), '/media/gifdotreino/')) {
                    // GIF antigo mantido (exercício sem equivalente no catálogo novo): fica como está.
                    $resolvedExercise = ['name' => trim((string) $exerciseData['name']), 'media_url' => (string) $exerciseData['video_url']];
                    $exerciseData['keep_gif'] = true;
                } else {
                    try {
                        $resolvedExercise = $this->exerciseCatalog->resolveCatalogExerciseOrFail((string) $exerciseData['name']);
                    } catch (\Throwable $e) {
                        // Exercício fora do catálogo, mas com vídeo do próprio personal: vale como personalizado.
                        if (! isset($ownVideos[$exerciseData['video_url'] ?? '']) && ! isset($ownByKey[\App\Models\PersonalVideo::keyFor((string) $exerciseData['name'])])) {
                            throw $e;
                        }
                        $resolvedExercise = ['name' => trim((string) $exerciseData['name']), 'media_url' => null];
                    }
                }

                $rest = trim((string) ($exerciseData['rest_time'] ?? ''));
                if ($rest !== '' && ctype_digit($rest)) {
                    $rest .= 's';
                }
                $group = $exerciseData['group_key'] ?? null;

                $exercise = $oldExercises["{$dayIndex}.{$exerciseIndex}"] ?? new \App\Models\Exercise();
                $exercise->fill([
                    'workout_day_id' => $day->id,
                    'name' => $resolvedExercise['name'],
                    'sets' => $exerciseData['sets'] ?? null,
                    'reps' => $exerciseData['reps'] ?? null,
                    'exercise_type' => ($exerciseData['exercise_type'] ?? 'reps') === 'seconds' ? 'seconds' : 'reps',
                    'load' => ($exerciseData['load'] ?? null) ?: null,
                    'group_key' => $group && ($groupSizes[$group] ?? 0) > 1 ? $group : null,
                    'rest_time' => $rest !== '' ? $rest : null,
                    'observation' => $exerciseData['observation'] ?? null,
                    'video_url' => isset($ownVideos[$exerciseData['video_url'] ?? ''])
                        ? $exerciseData['video_url']
                        : (! empty($exerciseData['keep_gif'])
                            ? $resolvedExercise['media_url']
                            : \App\Models\PersonalVideo::pick($ownByKey, $resolvedExercise['name'], $resolvedExercise['media_url'])),
                    'order' => $exerciseIndex,
                ])->save();
                $keepExercises[] = $exercise->id;
            }
        }

        // Só sai o que o personal tirou (o banco apaga junto as anotações desses exercícios).
        \App\Models\Exercise::whereIn('workout_day_id', $plan->days()->reorder()->pluck('id'))->whereNotIn('id', $keepExercises)->delete();
        $plan->days()->reorder()->whereNotIn('id', $keepDays)->delete();
    }

    /**
     * Sessões de treinos anteriores do personal, para o botão "Importar sessão".
     */
    private function importableSessions(User $user, ?int $exceptPlanId = null): array
    {
        return WorkoutPlan::where('personal_id', $user->id)
            ->when($exceptPlanId, fn ($q) => $q->where('id', '!=', $exceptPlanId))
            ->with(['student:id,name', 'days.exercises'])
            ->latest()
            ->take(30)
            ->get()
            ->map(fn (WorkoutPlan $plan) => [
                'label' => $plan->name . ($plan->student ? ' · ' . $plan->student->name : ''),
                'name' => $plan->name,
                'goal' => (string) $plan->goal,
                'notes' => (string) $plan->notes,
                'student' => $plan->student->name ?? '',
                'sessions' => $plan->days->sortBy('order')->values()->map(fn ($day) => [
                    'name' => $day->name,
                    'exercises' => $day->exercises->map(fn ($ex) => $ex->only([
                        'name', 'sets', 'reps', 'exercise_type', 'load', 'group_key', 'rest_time', 'observation', 'video_url',
                    ]))->values(),
                ]),
            ])
            ->filter(fn ($p) => count($p['sessions']) > 0)
            ->values()
            ->all();
    }
    /**
     * Exibe o formulário de edição.
     */
    public function edit(WorkoutPlan $workout)
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->role !== 'personal' || Auth::id() !== $workout->personal_id) {
            abort(403);
        }

        $workout->load('days.exercises');
        $students = $user->students()->get();
        $catalogExercises = $this->exerciseCatalog->getCatalogItemsWithGroups();

        $importSessions = $this->importableSessions($user, $workout->id);

        $loggedExercises = $this->loggedExercises($workout);

        return view('workouts.edit', compact('workout', 'students', 'catalogExercises', 'importSessions', 'loggedExercises'));
    }

    /**
     * Atualiza o treino existente.
     */
    public function update(Request $request, WorkoutPlan $workout)
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->role !== 'personal' || $user->id !== $workout->personal_id) {
            abort(403);
        }

        $validated = $request->validate($this->workoutRules());

        try {
            // Se algo falhar no meio, nada muda (antes o treino podia ficar sem dias).
            DB::transaction(function () use ($validated, $workout, $request) {
                WorkoutPlan::lockForUpdate()->find($workout->id); // dois cliques em Salvar: um de cada vez
                $workout->update([
                    'name' => $validated['name'],
                    'goal' => $validated['goal'] ?? null,
                    'notes' => $this->cleanNotes($validated['notes'] ?? null),
                ]);
                $this->saveSessions($workout, $validated['days'], $request->boolean('confirm_loss'));
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['days' => $e->getMessage()]);
        }
        // Fica na mesma tela de edição, para o personal seguir para o próximo ajuste.
        return redirect()->route('workouts.edit', array_filter(['workout' => $workout, 'voltar' => \App\Support\BackUrl::safe($request->input('voltar'))]))->with('success', 'Treino salvo!');
    }

    /**
     * Exibe um treino específico.
     */
    public function toggleActive(WorkoutPlan $workout)
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->role !== 'personal' || $workout->personal_id !== $user->id) {
            abort(403);
        }

        if (!$workout->is_active) {
            // Ativando: os outros treinos ativos continuam ativos; o aluno escolhe qual fazer.
            $workout->update(['is_active' => true]);
            $msg = 'Treino ativado. Ele já aparece para o aluno.';
        } else {
            // Inativando
            $workout->update(['is_active' => false]);
            $msg = 'Treino inativado.';
        }

        return back()->with('success', $msg);
    }

    public function destroy(WorkoutPlan $workout)
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->role !== 'personal' || $workout->personal_id !== $user->id) {
            abort(403);
        }

        $studentId = $workout->student_id;
        $workout->days()->each(fn($day) => $day->exercises()->delete());
        $workout->days()->delete();
        $workout->delete();

        return redirect()->route('personal.students.show', $studentId)
            ->with('success', 'Treino excluído com sucesso.');
    }

    public function exportPdf(WorkoutPlan $workout)
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$this->canViewWorkout($user, $workout)) {
            abort(403);
        }

        $workout->load(['student', 'personal', 'days.exercises']);
        $workout->setRelation('days', $workout->days->sortBy('order')->values());

        // Foto de cada exercício (1º quadro do GIF da execução), embutida no PDF
        $thumbs = [];
        foreach ($workout->days as $day) {
            foreach ($day->exercises as $ex) {
                if ($ex->video_url && ($uri = \App\Support\ExerciseThumb::dataUri($ex->video_url))) {
                    $thumbs[$ex->id] = $uri;
                }
            }
        }

        $pdf = Pdf::loadView('workouts.pdf', [
            'workout' => $workout,
            'thumbs' => $thumbs,
            'generatedAt' => now('America/Sao_Paulo'),
        ])->setPaper('a4');

        return $pdf->download($this->workoutPdfFilename($workout));
    }

    public function show(WorkoutPlan $workout)
    {
        /** @var User $user */
        $user = Auth::user();

        // Verificar permissão
        if (!$this->canViewWorkout($user, $workout)) {
            abort(403);
        }

        $workout->load('days.exercises');
        $workout->setRelation('days', $workout->days->sortBy('order')->values());

        $todayLogs = [];
        $completedExerciseIdsEver = [];
        $currentDayId = null;

        $isStudentViewer = Auth::id() === $workout->student_id;
        if ($isStudentViewer) {
            $todayDate = now('America/Sao_Paulo')->toDateString();

            // Logs de hoje (somente para progresso diário)
            $todayLogs = WorkoutLog::where('student_id', Auth::id())
                ->whereDate('date', $todayDate)
                ->pluck('exercise_id')
                ->map(fn($id) => (int) $id)
                ->values()
                ->all();

            $exerciseIds = $workout->days
                ->flatMap(fn($day) => $day->exercises->pluck('id'))
                ->map(fn($id) => (int) $id)
                ->unique()
                ->values();

            if ($exerciseIds->isNotEmpty()) {
                $completedExerciseIdsEver = WorkoutLog::where('student_id', Auth::id())
                    ->whereIn('exercise_id', $exerciseIds)
                    ->pluck('exercise_id')
                    ->map(fn($id) => (int) $id)
                    ->unique()
                    ->values()
                    ->all();
            }

            $daysWithExercises = $workout->days
                ->filter(fn($day) => $day->exercises->isNotEmpty())
                ->values();

            if ($daysWithExercises->isEmpty()) {
                $currentDay = $workout->days->first();
            } else {
                $exerciseDayIndex = [];
                foreach ($daysWithExercises as $index => $day) {
                    foreach ($day->exercises as $exercise) {
                        $exerciseDayIndex[(int) $exercise->id] = $index;
                    }
                }

                $exerciseIdsFlat = array_keys($exerciseDayIndex);
                $latestLog = empty($exerciseIdsFlat)
                    ? null
                    : WorkoutLog::where('student_id', Auth::id())
                        ->whereIn('exercise_id', $exerciseIdsFlat)
                        ->orderByDesc('date')
                        ->orderByDesc('completed_at')
                        ->orderByDesc('id')
                        ->first();

                if (!$latestLog) {
                    $currentDay = $daysWithExercises->first();
                } else {
                    $latestDayIndex = $exerciseDayIndex[(int) $latestLog->exercise_id] ?? 0;
                    $latestDay = $daysWithExercises[$latestDayIndex] ?? $daysWithExercises->first();
                    $latestDate = (string) $latestLog->date;

                    $latestDayExerciseIds = $latestDay->exercises
                        ->pluck('id')
                        ->map(fn($id) => (int) $id)
                        ->values()
                        ->all();

                    $completedOnLatestDate = empty($latestDayExerciseIds)
                        ? []
                        : WorkoutLog::where('student_id', Auth::id())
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
            }

            $currentDayId = $currentDay?->id;
        }

        // Visão do personal: quando o aluno fez cada dia deste treino
        $execution = null;
        if (! $isStudentViewer && $user->role === 'personal') {
            $workout->loadMissing('student');
            $dayOf = [];
            foreach ($workout->days as $day) {
                foreach ($day->exercises as $ex) {
                    $dayOf[(int) $ex->id] = $day->id;
                }
            }
            $logs = empty($dayOf) ? collect() : WorkoutLog::where('student_id', $workout->student_id)
                ->whereIn('exercise_id', array_keys($dayOf))
                ->get(['exercise_id', 'date']);
            $dates = $logs->map(fn ($l) => \Carbon\Carbon::parse($l->date)->toDateString())->unique();
            $since = now()->subDays(30)->toDateString();
            $lastByDay = [];
            $timesByDay = [];
            foreach ($logs->groupBy(fn ($l) => $dayOf[(int) $l->exercise_id]) as $dayId => $dayLogs) {
                $d = $dayLogs->map(fn ($l) => \Carbon\Carbon::parse($l->date)->toDateString())->unique();
                $lastByDay[$dayId] = $d->max();
                $timesByDay[$dayId] = $d->count();
            }
            $execution = [
                'last' => $dates->max(),
                'days_30' => $dates->filter(fn ($d) => $d >= $since)->count(),
                'total_days' => $dates->count(),
                'last_by_day' => $lastByDay,
                'times_by_day' => $timesByDay,
            ];
        }

        // Aba Cargas: evolução das cargas anotadas pelo aluno em cada exercício
        $loads = \App\Support\LoadProgress::forWorkout($workout);

        return view('workouts.show', compact(
            'workout',
            'todayLogs',
            'completedExerciseIdsEver',
            'currentDayId',
            'execution',
            'loads'
        ));
    }
}
