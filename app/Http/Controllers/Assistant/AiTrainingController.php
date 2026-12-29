<?php

namespace App\Http\Controllers\Assistant;

use App\Helpers\ImageHelper;
use App\Http\Controllers\Assistant\Concerns\AssistantHelpers;
use App\Http\Controllers\Controller;
use App\Http\Controllers\WorkoutPlanController;
use App\Models\Assessment;
use App\Models\AssistantDraft;
use App\Models\BodyMeasurement;
use App\Models\User;
use App\Models\WorkoutPlan;
use App\Services\AiAnalysisService;
use App\Services\ExerciseCatalogService;
use App\Support\WorkoutText;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Avaliação postural com IA, treino com IA, treino manual e gestão de treinos pelo WhatsApp.
 * Fluxo de IA: gerar → rascunho (assistant_drafts) → "ajustar: ..." (refine) → "aprovar" (approve).
 */
class AiTrainingController extends Controller
{
    use AssistantHelpers;

    public function __construct(
        private AiAnalysisService $ai,
        protected ExerciseCatalogService $catalog,
    ) {
    }

    // ─── Avaliação postural com fotos ───────────────────────────────────────

    /**
     * Fotos: envie photo_front, photo_side_right, photo_side_left, photo_back (+ photo_extra[])
     * ou measurement_id para reaproveitar as fotos de uma avaliação já registrada
     * (sem nenhum dos dois, usa a última avaliação do aluno que tenha foto de frente).
     */
    public function assess(Request $request, int $student)
    {
        $s = $this->ownStudent($student);
        $data = $request->validate($this->trainingInputRules() + [
            'measurement_id' => 'nullable|integer',
            'photo_front' => 'nullable|image|max:5120',
            'photo_side_right' => 'nullable|image|max:5120',
            'photo_side_left' => 'nullable|image|max:5120',
            'photo_back' => 'nullable|image|max:5120',
            'photo_extra' => 'nullable|array|max:5',
            'photo_extra.*' => 'nullable|image|max:5120',
        ]);

        $paths = $this->collectPhotos($request, $s, $data['measurement_id'] ?? null);
        if (empty($paths['front'])) {
            return $this->fail('missing_photos', 'Preciso pelo menos da foto de frente (ideal: frente, perfil direito, perfil esquerdo e costas).');
        }

        $missingAngles = array_keys(array_filter(
            ['side_right' => $paths['side_right'], 'side_left' => $paths['side_left'], 'back' => $paths['back']],
            fn ($p) => empty($p)
        ));

        $studentData = $this->studentData($s, $data);
        $ordered = array_values(array_filter(array_merge(
            [$paths['front'], $paths['side_right'], $paths['side_left'], $paths['back']],
            $paths['extras']
        )));

        try {
            $result = $this->ai->analyzeImages($ordered, $studentData, true);
        } catch (\RuntimeException $e) {
            return $this->fail('ai_error', $e->getMessage(), 503);
        }

        $draft = $this->newDraft($s, 'ai_assessment', $data, $result, $paths);

        return $this->ok([
            'draft_id' => $draft->id,
            'expires_at' => $draft->expires_at->toIso8601String(),
            'missing_angles' => $missingAngles,
            'analysis' => $result,
        ] + $draft->approveOptions(), 201);
    }

    // ─── Treino com IA sem fotos ────────────────────────────────────────────

    public function generateWorkout(Request $request, int $student)
    {
        $s = $this->ownStudent($student);
        $data = $request->validate($this->trainingInputRules() + [
            'description' => 'nullable|string|max:2000',
        ]);

        $studentData = $this->studentData($s, $data);
        $studentData['description'] = $data['description'] ?? 'Não informado';

        try {
            $result = $this->ai->generateWorkoutWithoutImages($studentData);
        } catch (\RuntimeException $e) {
            return $this->fail('ai_error', $e->getMessage(), 503);
        }

        $draft = $this->newDraft($s, 'ai_workout', $data, $result, null);

        return $this->ok([
            'draft_id' => $draft->id,
            'expires_at' => $draft->expires_at->toIso8601String(),
            'analysis' => $result,
        ], 201);
    }

    // ─── Rascunhos (avaliação/treino) ───────────────────────────────────────

    public function refine(Request $request, AssistantDraft $draft)
    {
        // Chamado pelo DraftsController, que já validou dono, status e tipo do rascunho.
        $data = $request->validate(['feedback' => 'required|string|max:3000']);
        $images = $this->draftImageList($draft);

        try {
            $result = $this->ai->refineAnalysis($draft->result, $data['feedback'], $images, [
                'goal' => $draft->input['goal'] ?? '',
            ]);
        } catch (\RuntimeException $e) {
            return $this->fail('ai_error', $e->getMessage(), 503);
        }

        $draft->update(['result' => $result, 'expires_at' => now()->addHours((int) config('services.assistant.draft_hours', 48))]);

        return $this->ok(['draft_id' => $draft->id, 'analysis' => $result] + $draft->approveOptions());
    }

    /** Equivale ao "Aprovar treino" da tela de revisão: cria o treino ativo e grava a avaliação. */
    public function approve(Request $request, AssistantDraft $draft)
    {
        $data = $request->validate(['workout_name' => 'nullable|string|max:255', 'only_assessment' => 'nullable|boolean']);
        $student = $this->ownStudent($draft->student_id);
        if ($draft->needsChoice($request->all())) {
            return $this->fail('choose_what_to_approve', AssistantDraft::CHOOSE);
        }
        if ($request->boolean('only_assessment')) {
            return $this->approveOnlyAssessment($student, $draft);
        }
        $result = $draft->result;
        $days = $result['workout_recommendation']['days'] ?? [];

        if (empty($days)) {
            return $this->fail('empty_workout', 'O rascunho não tem treino para aprovar. Peça um ajuste ou gere novamente.');
        }

        $goal = (string) ($draft->input['goal'] ?? 'Geral');
        $name = $data['workout_name'] ?? ('Treino ' . ($result['workout_recommendation']['type'] ?? 'IA') . ' - ' . $goal);

        [$plan, $assessment] = DB::transaction(function () use ($student, $name, $goal, $days, $draft) {
            $student->workoutPlans()->where('is_active', true)->update(['is_active' => false]);

            $plan = $student->workoutPlans()->create([
                'name' => Str::limit($name, 250, ''),
                'goal' => $goal,
                'start_date' => now(),
                'end_date' => now()->addWeeks(8),
                'is_active' => true,
                'personal_id' => Auth::id(),
            ]);

            foreach (array_values($days) as $dayIndex => $dayData) {
                if (empty($dayData['name'])) {
                    continue;
                }
                $day = $plan->days()->create(['name' => $dayData['name'], 'order' => $dayIndex]);

                foreach (array_values($dayData['exercises'] ?? []) as $exIndex => $ex) {
                    if (empty($ex['name'])) {
                        continue;
                    }
                    $resolved = $this->catalogOrOwnName((string) $ex['name']);
                    $day->exercises()->create([
                        'name' => $resolved['name'],
                        'sets' => $ex['sets'] ?? 3,
                        'reps' => $ex['reps'] ?? '10-12',
                        'observation' => isset($ex['notes']) ? Str::limit((string) $ex['notes'], 500, '') : null,
                        'video_url' => \App\Models\PersonalVideo::pick($ownByKey ??= \App\Models\PersonalVideo::byKeyFor((int) $plan->personal_id), $resolved['name'], $resolved['media_url']),
                        'rest_time' => 60,
                        'order' => $exIndex,
                    ]);
                }
            }

            $assessment = $this->saveAssessment($student, $draft, $plan->id);

            $draft->update(['status' => 'approved', 'approved_record_id' => $plan->id]);

            return [$plan, $assessment];
        });

        return $this->ok([
            'workout_id' => $plan->id,
            'assessment_id' => $assessment->id,
            'workout' => $this->workoutPayload($plan->fresh('days.exercises')),
        ], 201);
    }

    /** O personal quer só a avaliação postural: não cria treino e não mexe nos treinos do aluno. */
    private function approveOnlyAssessment(User $student, AssistantDraft $draft)
    {
        if ($draft->type !== 'ai_assessment') {
            return $this->fail('no_assessment', 'Este rascunho é só de treino, não tem avaliação postural para salvar. NADA foi salvo.');
        }

        $assessment = DB::transaction(function () use ($student, $draft) {
            $draft->update(['status' => 'approved']);

            return $this->saveAssessment($student, $draft, null);
        });

        return $this->ok([
            'assessment_id' => $assessment->id,
            'workout_id' => null,
            'message' => 'Avaliação postural salva na ficha do aluno, aba "Avaliações IA". Nenhum treino foi criado ou alterado.',
        ], 201);
    }

    private function saveAssessment(User $student, AssistantDraft $draft, ?int $planId): Assessment
    {
        $paths = $draft->image_paths ?? [];
        // Perfil esquerdo não tem coluna própria em assessments: vai junto das extras.
        $extras = array_values(array_filter(array_merge([$paths['side_left'] ?? null], $paths['extras'] ?? [])));

        return $student->assessments()->create([
            'personal_id' => Auth::id(),
            'workout_plan_id' => $planId,
            'front_image_path' => $paths['front'] ?? null,
            'side_image_path' => $paths['side_right'] ?? null,
            'back_image_path' => $paths['back'] ?? null,
            'extra_image_paths' => $extras ?: null,
            'ai_analysis_data' => $draft->result,
            'status' => 'approved',
            'goal' => (string) ($draft->input['goal'] ?? 'Geral'),
            'experience_level' => $draft->input['experience_level'] ?? null,
        ]);
    }

    // ─── Treino manual ──────────────────────────────────────────────────────

    /**
     * days: [{name, exercises: [{name, sets, reps, rest_time, observation}]}]
     * Exercício fora do catálogo é mantido como personalizado (sem vídeo) e avisado na resposta.
     */
    public function storeWorkout(Request $request, int $student)
    {
        $s = $this->ownStudent($student);
        $v = $this->workoutInput($request);
        [$plan, $custom] = DB::transaction(fn () => $this->createWorkout($s, $v));

        return $this->ok([
            'workout_id' => $plan->id,
            'custom_exercises_without_video' => $custom,
            'warnings' => $v['adjusted'],
            'workout' => $this->workoutPayload($plan->fresh('days.exercises')),
        ], 201);
    }

    /** POST students/{student}/workouts/preview: monta o treino, devolve inteiro para o personal conferir e desfaz. */
    public function previewWorkout(Request $request, int $student)
    {
        $s = $this->ownStudent($student);
        $v = $this->workoutInput($request);
        $active = $s->workoutPlans()->where('is_active', true)->pluck('name');
        DB::beginTransaction();
        try {
            [$plan, $custom] = $this->createWorkout($s, $v);
            $days = WorkoutText::days($plan->fresh('days.exercises'));
        } finally {
            DB::rollBack();
        }

        $notes = [];
        if ($active->isNotEmpty()) {
            $notes[] = ($v['deactivate_others'] ?? false)
                ? 'ATENÇÃO: estes treinos do aluno ficam INATIVOS: ' . $active->implode(', ')
                : 'Estes treinos do aluno continuam ativos: ' . $active->implode(', ');
        }

        return $this->ok([
            'student' => $s->name,
            'workout_name' => $v['name'],
            'goal' => $v['goal'] ?? null,
            'days' => $days,
            'notes' => $v['notes'] ?? null,
            'warnings' => [...$v['adjusted'], ...$notes],
            'custom_exercises_without_video' => $custom,
        ]);
    }

    private function workoutInput(Request $request): array
    {
        // A IA manda número onde o sistema guarda texto ("sets": 4) e "" para o que não foi informado.
        $data = $request->only(['name', 'goal', 'notes', 'days', 'deactivate_others']);
        array_walk_recursive($data, function (&$x, $k) {
            if (is_string($x)) {
                $x = trim($x) === '' ? null : trim($x);
            } elseif ((is_int($x) || is_float($x)) && in_array($k, ['name', 'sets', 'reps', 'load', 'rest_time'], true)) {
                $x = (string) $x;
            }
        });

        [$data, $adjusted] = WorkoutText::tidy($data);

        return ['adjusted' => $adjusted] + validator($data, [
            'name' => 'required|string|max:255',
            'goal' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:3000',
            'deactivate_others' => 'nullable|boolean',
            'days' => 'required|array|min:1|max:7',
            'days.*.name' => 'required|string|max:255',
            'days.*.exercises' => 'required|array|min:1|max:30',
            'days.*.exercises.*.name' => 'required|string|max:120',
            'days.*.exercises.*.sets' => 'nullable|string|max:20',
            'days.*.exercises.*.reps' => 'nullable|string|max:60',
            'days.*.exercises.*.load' => 'nullable|string|max:60',
            'days.*.exercises.*.rest_time' => 'nullable|string|max:20',
            'days.*.exercises.*.exercise_type' => 'nullable|in:reps,seconds',
            'days.*.exercises.*.observation' => 'nullable|string|max:500',
            'days.*.exercises.*.with_previous' => 'nullable|boolean',
        ], ['days.*.exercises.*.name.required' => 'Há exercício sem nome (:attribute). Confira o nome com o personal; não invente.'])
            ->after(function ($val) use ($data) {
                foreach (is_array($data['days'] ?? null) ? $data['days'] : [] as $i => $d) {
                    $first = is_array($d['exercises'] ?? null) ? reset($d['exercises']) : null;
                    if (is_array($first) && filter_var($first['with_previous'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                        $val->errors()->add("days.{$i}.exercises.0.with_previous", 'O primeiro exercício do dia não tem anterior para fazer junto.');
                    }
                }
            })->validate();
    }

    /** @return array{0: WorkoutPlan, 1: string[]} treino e exercícios sem vídeo */
    private function createWorkout(User $s, array $v): array
    {
        if ($v['deactivate_others'] ?? false) {
            WorkoutPlan::where('student_id', $s->id)->where('is_active', true)->update(['is_active' => false]);
        }

        $plan = WorkoutPlan::create([
            'student_id' => $s->id,
            'personal_id' => Auth::id(),
            'name' => $v['name'],
            'goal' => $v['goal'] ?? null,
            'notes' => $v['notes'] ?? null,
            'start_date' => now(),
            'is_active' => true,
        ]);
        $own = \App\Models\PersonalVideo::byKeyFor((int) Auth::id());
        $custom = [];

        foreach (array_values($v['days']) as $dayIndex => $dayData) {
            $day = $plan->days()->create(['name' => $dayData['name'], 'order' => $dayIndex]);
            $previous = null;
            foreach (array_values($dayData['exercises']) as $exIndex => $ex) {
                $resolved = $this->catalogOrOwnName((string) $ex['name']);
                $video = \App\Models\PersonalVideo::pick($own, $resolved['name'], $resolved['media_url']);
                if (! $video) {
                    $custom[] = $resolved['name'];
                }
                $group = null;
                if ($previous && ($ex['with_previous'] ?? false)) {
                    $group = $previous->group_key ?? 'g' . Str::lower(Str::random(8));
                    $previous->group_key === null && $previous->update(['group_key' => $group]);
                }
                $rest = $ex['rest_time'] ?? null;
                $load = trim((string) preg_replace('/\s*kg\b/iu', '', (string) ($ex['load'] ?? '')));
                $previous = $day->exercises()->create([
                    'name' => $resolved['name'],
                    'sets' => $ex['sets'] ?? null,
                    'reps' => $ex['reps'] ?? null,
                    'exercise_type' => $ex['exercise_type'] ?? 'reps',
                    'load' => $load === '' ? null : $load,
                    'group_key' => $group,
                    'rest_time' => $rest !== null && ctype_digit($rest) ? "{$rest}s" : $rest,
                    'observation' => $ex['observation'] ?? null,
                    'video_url' => $video,
                    'order' => $exIndex,
                ]);
            }
        }

        return [$plan, array_values(array_unique($custom))];
    }

    /** Exercício do catálogo só quando é com certeza o mesmo; senão, o nome que o personal usou, sem vídeo. */
    private function catalogOrOwnName(string $name): array
    {
        try {
            return $this->catalog->resolveCatalogExerciseOrFail($name);
        } catch (\RuntimeException) {
            return ['name' => trim($name), 'media_url' => null];
        }
    }

    public function listWorkouts(int $student)
    {
        $s = $this->ownStudent($student);

        return $this->ok([
            'workouts' => $s->workoutPlans()->where('personal_id', Auth::id())->latest()->limit(20)->get()
                ->map(fn (WorkoutPlan $w) => [
                    'id' => $w->id,
                    'name' => $w->name,
                    'goal' => $w->goal,
                    'is_active' => (bool) $w->is_active,
                    'start_date' => $w->start_date?->format('Y-m-d'),
                ]),
        ]);
    }

    public function showWorkout(int $workout)
    {
        return $this->ok(['workout' => $this->workoutPayload($this->ownWorkout($workout)->load('days.exercises'))]);
    }

    public function setWorkoutActive(Request $request, int $workout)
    {
        $w = $this->ownWorkout($workout);
        $active = (bool) $request->validate(['active' => 'required|boolean'])['active'];

        // O aluno pode ter vários treinos ativos; ativar um não mexe nos outros.
        $w->update(['is_active' => $active]);

        return $this->ok(['workout_id' => $w->id, 'is_active' => $active]);
    }

    public function destroyWorkout(int $workout)
    {
        $w = $this->ownWorkout($workout);
        app(WorkoutPlanController::class)->destroy($w);

        return $this->ok(['deleted_workout_id' => $workout]);
    }

    public function workoutPdf(int $workout)
    {
        return $this->passThroughPdf(app(WorkoutPlanController::class)->exportPdf($this->ownWorkout($workout)));
    }

    /** PDF da avaliação postural aprovada (análise, causas, corretivos e treino). */
    public function assessmentPdf(int $assessment)
    {
        $a = Assessment::where('id', $assessment)->where('personal_id', Auth::id())->first();
        if (!$a) {
            return $this->fail('assessment_not_found', 'Avaliação não encontrada.', 404);
        }
        $student = $this->ownStudent($a->student_id);

        $pdf = Pdf::loadView('assistant.assessment-pdf', [
            'assessment' => $a,
            'analysis' => $a->ai_analysis_data ?? [],
            'student' => $student,
            'personal' => $this->me(),
            'workout' => $a->workoutPlan?->load('days.exercises'),
            'generatedAt' => now('America/Sao_Paulo'),
        ])->setPaper('a4');

        $file = 'avaliacao-postural-' . (Str::slug($student->name) ?: 'aluno') . '-' . $a->created_at->format('Y-m-d') . '.pdf';

        return $this->passThroughPdf($pdf->download($file));
    }

    // ─── Auxiliares ─────────────────────────────────────────────────────────

    private function trainingInputRules(): array
    {
        return [
            'goal' => 'required|string|max:255',
            'experience_level' => 'required|string|max:100',
            'notes' => 'nullable|string|max:3000',
            'days_per_week' => 'nullable|integer|min:1|max:7',
            'exercises_per_day' => 'nullable|integer|min:1|max:20',
        ];
    }

    /** Mesma "busca inteligente de anamnese" do painel: última avaliação com lesões/remédios/cirurgias. */
    private function studentData(User $s, array $data): array
    {
        $last = $s->measurements()
            ->where(fn ($q) => $q->whereNotNull('injuries')->orWhereNotNull('medications')->orWhereNotNull('surgeries'))
            ->latest('date')
            ->first();

        $volume = '';
        if (!empty($data['days_per_week'])) {
            $volume .= " Frequência: {$data['days_per_week']}x por semana.";
        }
        if (!empty($data['exercises_per_day'])) {
            $volume .= " {$data['exercises_per_day']} exercícios por dia.";
        }

        return [
            'age' => $s->birth_date ? $s->birth_date->age : 25,
            'gender' => $s->gender ?? 'Não informado',
            'goal' => $data['goal'],
            'experience' => $data['experience_level'],
            'days_per_week' => $data['days_per_week'] ?? null,
            'exercises_per_day' => $data['exercises_per_day'] ?? null,
            'anamnese' => [
                'injuries' => $last->injuries ?? 'Nenhuma registrada',
                'medications' => $last->medications ?? 'Nenhum registrado',
                'surgeries' => $last->surgeries ?? 'Nenhuma registrada',
                'pain_points' => $last->pain_points ?? 'Nenhuma dor relatada',
                'habits' => $last->habits ?? 'Não informado',
            ],
            'notes' => "Objetivo: {$data['goal']}. Nível: {$data['experience_level']}.{$volume} Observações do Personal: " . ($data['notes'] ?? ''),
        ];
    }

    /** @return array{front:?string, side_right:?string, side_left:?string, back:?string, extras:string[], source:string} */
    private function collectPhotos(Request $request, User $s, ?int $measurementId): array
    {
        $slots = ['front' => 'photo_front', 'side_right' => 'photo_side_right', 'side_left' => 'photo_side_left', 'back' => 'photo_back'];
        $paths = ['front' => null, 'side_right' => null, 'side_left' => null, 'back' => null, 'extras' => [], 'source' => 'upload'];

        $uploaded = false;
        foreach ($slots as $key => $input) {
            if ($request->hasFile($input)) {
                $paths[$key] = ImageHelper::compressAndStore($request->file($input), 'assessments', 'private');
                $uploaded = true;
            }
        }
        foreach ((array) $request->file('photo_extra', []) as $f) {
            $paths['extras'][] = ImageHelper::compressAndStore($f, 'assessments', 'private');
            $uploaded = true;
        }
        if ($uploaded) {
            return $paths;
        }

        $query = BodyMeasurement::where('student_id', $s->id);
        $m = $measurementId
            ? $query->where('id', $measurementId)->first()
            : $query->whereNotNull('photo_front')->latest('date')->latest('id')->first();

        if (!$m) {
            return $paths;
        }

        $exists = fn (?string $p) => $p && Storage::disk('private')->exists($p) ? $p : null;

        return [
            'front' => $exists($m->photo_front),
            'side_right' => $exists($m->photo_side_right ?: $m->photo_side),
            'side_left' => $exists($m->photo_side_left),
            'back' => $exists($m->photo_back),
            'extras' => array_values(array_filter(array_map($exists, is_array($m->extra_photos) ? $m->extra_photos : []))),
            'source' => 'measurement:' . $m->id,
        ];
    }

    private function draftImageList(AssistantDraft $draft): array
    {
        $p = $draft->image_paths ?? [];

        return array_values(array_filter(array_merge(
            [$p['front'] ?? null, $p['side_right'] ?? null, $p['side_left'] ?? null, $p['back'] ?? null],
            $p['extras'] ?? []
        )));
    }

    protected function ownWorkout(int $id): WorkoutPlan
    {
        $w = WorkoutPlan::where('id', $id)->where('personal_id', Auth::id())->first();
        if (!$w) {
            abort(response()->json(['ok' => false, 'error' => 'workout_not_found', 'message' => 'Treino não encontrado.'], 404));
        }

        return $w;
    }

    protected function workoutPayload(WorkoutPlan $w): array
    {
        return [
            'id' => $w->id,
            'student_id' => $w->student_id,
            'name' => $w->name,
            'goal' => $w->goal,
            'notes' => $w->notes,
            'is_active' => (bool) $w->is_active,
            'days' => $w->days->sortBy('order')->values()->map(fn ($d) => [
                'day_id' => $d->id,
                'name' => $d->name,
                'exercises' => $d->exercises->map(fn ($e) => [
                    'id' => $e->id,
                    'name' => $e->name,
                    'sets' => $e->sets,
                    'reps' => $e->reps,
                    'exercise_type' => $e->exercise_type ?? 'reps',
                    'load' => $e->load,
                    'conjugado' => (bool) $e->group_key,
                    'group' => $e->group_key, // mesma marca = feitos juntos
                    'rest_time' => $e->rest_time,
                    'observation' => $e->observation,
                    'has_video' => !empty($e->video_url),
                ])->values(),
            ])->values(),
        ];
    }
}
