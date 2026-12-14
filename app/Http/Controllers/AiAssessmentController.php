<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Exercise;
use App\Models\Assessment;
use App\Models\BodyMeasurement;
use App\Models\ProfessionalStudent;
use App\Services\AiAnalysisService;
use App\Services\ExerciseCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AiAssessmentController extends Controller
{
    protected $aiService;
    protected $exerciseCatalog;

    public function __construct(AiAnalysisService $aiService, ExerciseCatalogService $exerciseCatalog)
    {
        $this->aiService = $aiService;
        $this->exerciseCatalog = $exerciseCatalog;
    }

    /**
     * Tela inicial da avaliação com IA.
     */
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Se não for personal, redirecionar
        if ($user->role !== 'personal') {
            abort(403, 'Apenas personal trainers podem acessar essa funcionalidade.');
        }
        
        // Busca apenas alunos do personal logado
        $students = $user->students()->orderBy('name')->get();
        $studentCards = $this->studentCards($students);

        $history = \App\Models\Assessment::with('student:id,name')
            ->where('personal_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        $quotaService = app(\App\Services\AiQuotaService::class);
        $quota = $quotaService->applies($user) ? $quotaService->status($user) : null;

        return view('personal.ai-assessment.index', compact('students', 'studentCards', 'history', 'quota'));
    }

    /**
     * Resumo de cada aluno para o cartão da tela (idade, peso, altura, lesões/dores, treino atual, última avaliação IA).
     * Poucas consultas no total, mesmo com muitos alunos.
     */
    private function studentCards($students): array
    {
        $ids = $students->pluck('id')->all();
        if (empty($ids)) {
            return [];
        }

        $measures = \App\Models\BodyMeasurement::whereIn('student_id', $ids)
            ->orderByDesc('date')->orderByDesc('id')
            ->get(['student_id', 'date', 'weight', 'height', 'injuries', 'pain_points', 'surgeries'])
            ->groupBy('student_id');
        $plans = \App\Models\WorkoutPlan::whereIn('student_id', $ids)->where('is_active', true)
            ->latest()->get(['student_id', 'name'])->groupBy('student_id');
        $lastAi = \App\Models\Assessment::whereIn('student_id', $ids)
            ->latest()->get(['student_id', 'created_at', 'goal'])->groupBy('student_id');

        $filled = fn ($v) => is_string($v) && trim($v) !== '' && ! preg_match('/^(n[aã]o|nenhum|nenhuma|-)\.?$/iu', trim($v));
        $cards = [];
        foreach ($students as $s) {
            $list = $measures->get($s->id, collect());
            $withWeight = $list->first(fn ($m) => (float) $m->weight > 0);
            $withHeight = $list->first(fn ($m) => (float) $m->height > 0);
            $anamnese = $list->first(fn ($m) => $filled($m->injuries) || $filled($m->pain_points) || $filled($m->surgeries));
            $ai = $lastAi->get($s->id)?->first();

            $alerts = [];
            if ($anamnese) {
                foreach (['injuries' => 'Lesão', 'pain_points' => 'Dor', 'surgeries' => 'Cirurgia'] as $field => $label) {
                    if ($filled($anamnese->{$field})) {
                        $alerts[] = $label . ': ' . \Illuminate\Support\Str::limit(trim($anamnese->{$field}), 60);
                    }
                }
            }

            $height = $withHeight ? (float) $withHeight->height : null;
            if ($height && $height > 3) {
                $height = $height / 100; // veio em cm
            }

            $cards[$s->id] = [
                'name' => $s->name,
                'initial' => mb_strtoupper(mb_substr($s->name, 0, 1)),
                'photo' => $s->profile_photo_url,
                'age' => $s->birth_date ? $s->birth_date->age : null,
                'weight' => $withWeight ? rtrim(rtrim(number_format((float) $withWeight->weight, 1, ',', ''), '0'), ',') : null,
                'height' => $height ? number_format($height, 2, ',', '') : null,
                'alerts' => $alerts,
                'plan' => $plans->get($s->id)?->first()?->name,
                'last_ai' => $ai ? $ai->created_at->format('d/m/Y') : null,
                'last_ai_goal' => $ai?->goal,
            ];
        }

        return $cards;
    }

    /** Regras dos campos novos de rotina (dias, tempo, local), iguais nos dois modos. */
    private function routineRules(): array
    {
        return [
            'days_per_week' => 'nullable|integer|min:1|max:7',
            'session_minutes' => 'nullable|integer|min:15|max:180',
            'training_location' => 'nullable|in:academia,casa,ar_livre',
        ];
    }

    private function routineData(Request $request): array
    {
        return [
            'days_per_week' => $request->filled('days_per_week') ? (int) $request->input('days_per_week') : null,
            'session_minutes' => $request->filled('session_minutes') ? (int) $request->input('session_minutes') : null,
            'training_location' => $request->input('training_location'),
        ];
    }

    /**
     * Retorna as imagens da última avaliação/medição do aluno para reutilização.
     */
    /** GET: exames e laudos guardados no perfil do aluno, para marcar na avaliação com IA. */
    public function studentDocuments(int $student)
    {
        abort_unless(ProfessionalStudent::where('professional_id', Auth::id())->where('student_id', $student)->exists(), 403);

        return response()->json(\App\Models\StudentDocument::where('student_id', $student)->where('personal_id', Auth::id())
            ->latest('id')->limit(20)->get()
            ->map(fn ($d) => ['id' => $d->id, 'title' => $d->title, 'kind' => $d->kindLabel(), 'date' => $d->document_date?->format('d/m/Y')]));
    }

    public function getLastImages(Request $request, $studentId)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($user->role !== 'personal') {
            abort(403);
        }

        $belongs = ProfessionalStudent::where('professional_id', $user->id)
            ->where('student_id', $studentId)
            ->exists();

        if (!$belongs) {
            abort(403);
        }

        // Buscar última avaliação IA com imagens
        $lastAssessment = Assessment::where('student_id', $studentId)
            ->where('personal_id', $user->id)
            ->whereNotNull('front_image_path')
            ->latest()
            ->first();

        // Buscar última medição com fotos
        $lastMeasurement = BodyMeasurement::where('student_id', $studentId)
            ->whereNotNull('photo_front')
            ->latest('date')
            ->first();

        // Decidir a fonte mais completa / mais recente
        $source = null;
        $images = [];
        $date = null;

        if ($lastAssessment && $lastMeasurement) {
            // Medição corporal sempre tem mais fotos (4 padrão + extras vs 3 do assessment).
            // Preferir measurement a menos que o assessment seja significativamente mais recente
            // (mais de 30 dias após a última medição) e não haja extras na medição.
            $assessmentDate  = $lastAssessment->created_at;
            $measurementDate = \Carbon\Carbon::parse($lastMeasurement->date ?? $lastMeasurement->created_at);
            $hasExtras       = !empty($lastMeasurement->extra_photos);
            $daysDiff        = $measurementDate->diffInDays($assessmentDate, false); // positivo = assessment mais novo

            if ($hasExtras || $daysDiff <= 30) {
                // Measurement tem extras ou está próxima — sempre preferir measurement
                $source = 'measurement';
            } else {
                // Assessment é muito mais recente (>30 dias) e measurement não tem extras
                $source = 'assessment';
            }
        } elseif ($lastMeasurement) {
            $source = 'measurement';
        } elseif ($lastAssessment) {
            $source = 'assessment';
        }

        if (!$source) {
            return response()->json(['has_images' => false]);
        }

        $extras = [];

        if ($source === 'assessment') {
            $date = $lastAssessment->created_at->format('d/m/Y');
            $images = [
                'front'      => $lastAssessment->front_image_path ? route('photo.show', [$lastAssessment->id, 'front']) : null,
                'side_right' => $lastAssessment->side_image_path  ? route('photo.show', [$lastAssessment->id, 'side'])  : null,
                'side_left'  => null,
                'back'       => $lastAssessment->back_image_path  ? route('photo.show', [$lastAssessment->id, 'back'])  : null,
            ];
            // Avaliação IA não persiste extras no banco — nenhuma extra disponível
        } else {
            $date = $lastMeasurement->date ? $lastMeasurement->date->format('d/m/Y') : ($lastMeasurement->created_at->format('d/m/Y'));
            $images = [
                'front'      => $lastMeasurement->photo_front       ? route('measurement.photo', [$lastMeasurement->id, 'front'])      : null,
                'side_right' => $lastMeasurement->photo_side_right  ? route('measurement.photo', [$lastMeasurement->id, 'side_right']) : null,
                'side_left'  => $lastMeasurement->photo_side_left   ? route('measurement.photo', [$lastMeasurement->id, 'side_left'])  : null,
                'back'       => $lastMeasurement->photo_back        ? route('measurement.photo', [$lastMeasurement->id, 'back'])       : null,
            ];
            // Incluir TODAS as fotos extras sem limite fixo
            $extraPhotos = is_array($lastMeasurement->extra_photos) ? $lastMeasurement->extra_photos : [];
            foreach ($extraPhotos as $index => $path) {
                if ($path) {
                    $extras[] = route('measurement.photo.extra', [$lastMeasurement->id, $index]);
                }
            }
        }

        return response()->json([
            'has_images'  => true,
            'source'      => $source,
            'source_id'   => $source === 'assessment' ? $lastAssessment->id : $lastMeasurement->id,
            'date'        => $date,
            'images'      => $images,
            'extras'      => $extras,
        ]);
    }

    /**
     * Resolve o caminho de uma imagem reutilizada (assessment ou measurement).
     * Valida que o personal tem acesso antes de retornar o path.
     */
    private function resolveReusePath(string $sourceType, int $sourceId, string $slot, int $personalId): ?string
    {
        if ($sourceType === 'assessment') {
            $record = Assessment::where('id', $sourceId)->where('personal_id', $personalId)->first();
            if (!$record) return null;
            return match($slot) {
                'front'      => $record->front_image_path,
                'side_right' => $record->side_image_path,
                'side_left'  => null,
                'back'       => $record->back_image_path,
                default      => null,
            };
        }

        if ($sourceType === 'measurement') {
            $record = BodyMeasurement::where('id', $sourceId)->first();
            if (!$record) return null;
            $belongs = ProfessionalStudent::where('professional_id', $personalId)
                ->where('student_id', $record->student_id)
                ->exists();
            if (!$belongs) return null;
            return match($slot) {
                'front'      => $record->photo_front,
                'side_right' => $record->photo_side_right ?: $record->photo_side,
                'side_left'  => $record->photo_side_left,
                'back'       => $record->photo_back,
                default      => null,
            };
        }

        return null;
    }

    /**
     * Processa as imagens e gera a análise + sugestão de treino.
     */
    public function analyze(Request $request)
    {
        if ($request->isMethod('get')) {
            return redirect()
                ->route('personal.ai-assessment.index')
                ->with('error', 'Fluxo de análise reiniciado. Envie os dados novamente.');
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($user->role !== 'personal') {
            abort(403, 'Apenas personal trainers podem fazer an\u00e1lises.');
        }

        // Validar que student_id existe E pertence ao personal autenticado
        $personalId = $user->id;
        $studentId = $request->input('student_id');
        $studentBelongsToPersonal = ProfessionalStudent::where('professional_id', $personalId)
            ->where('student_id', $studentId)
            ->exists();
        
        if (!$studentBelongsToPersonal) {
            abort(403, 'Este aluno n\u00e3o est\u00e1 vinculado a voc\u00ea.');
        }

        $reuseSourceType = $request->input('reuse_source_type');
        $reuseSourceId   = (int) $request->input('reuse_source_id', 0);
        $isReusing       = $reuseSourceType && $reuseSourceId;

        $request->validate([
            'student_id'       => 'required|exists:users,id',
            'goal'             => 'required|string',
            'experience_level' => 'required|string',
            'additional_notes' => 'nullable|string',
            'photo_front'      => ($isReusing && $request->input('reuse_front'))      ? 'nullable|image|max:5120' : 'required|image|max:5120',
            'photo_side_right' => ($isReusing && $request->input('reuse_side_right')) ? 'nullable|image|max:5120' : 'required|image|max:5120',
            'photo_side_left'  => ($isReusing && $request->input('reuse_side_left'))  ? 'nullable|image|max:5120' : 'required|image|max:5120',
            'photo_back'       => ($isReusing && $request->input('reuse_back'))       ? 'nullable|image|max:5120' : 'required|image|max:5120',
            'photo_extra'      => 'nullable|array',
            'photo_extra.*'    => 'nullable|image|max:5120',
        ] + $this->routineRules() + [
            'reuse_extra_indices' => 'nullable|array',
            'reuse_extra_indices.*' => 'nullable|integer|min:0',
        ] + $this->medicalDocRules());

        $student = User::find($request->student_id);

        // Resolver imagens: arquivo novo ou reutilizar path existente
        $resolveImage = function(string $slot, string $inputName) use ($request, $isReusing, $reuseSourceType, $reuseSourceId, $personalId): string {
            if ($request->hasFile($inputName)) {
                return \App\Helpers\ImageHelper::compressAndStore($request->file($inputName), 'assessments', 'private');
            }
            if ($isReusing && $request->input('reuse_' . $slot)) {
                $existing = $this->resolveReusePath($reuseSourceType, $reuseSourceId, $slot, $personalId);
                if ($existing && Storage::disk('private')->exists($existing)) {
                    return $existing;
                }
            }
            abort(422, "Imagem '{$slot}' não encontrada.");
        };

        $frontPath     = $resolveImage('front',      'photo_front');
        $sideRightPath = $resolveImage('side_right', 'photo_side_right');
        $sideLeftPath  = $resolveImage('side_left',  'photo_side_left');
        $backPath      = $resolveImage('back',       'photo_back');
        $extraPaths = [];

        // Extras reutilizadas: todos os índices enviados via reuse_extra_indices[]
        if ($isReusing && $request->input('reuse_extras')) {
            $reuseExtraIndices = array_filter(
                array_map('intval', (array) $request->input('reuse_extra_indices', [])),
                fn($i) => $i >= 0
            );

            if ($reuseSourceType === 'measurement') {
                $measurementRecord = BodyMeasurement::where('id', $reuseSourceId)->first();
                if ($measurementRecord) {
                    $belongs = ProfessionalStudent::where('professional_id', $personalId)
                        ->where('student_id', $measurementRecord->student_id)
                        ->exists();
                    if ($belongs) {
                        $storedExtras = is_array($measurementRecord->extra_photos) ? $measurementRecord->extra_photos : [];
                        // Se nenhum índice específico enviado, reusa todos; senão só os selecionados
                        $indicesToUse = empty($reuseExtraIndices) ? array_keys($storedExtras) : $reuseExtraIndices;
                        foreach ($indicesToUse as $idx) {
                            $path = $storedExtras[$idx] ?? null;
                            if ($path && Storage::disk('private')->exists($path)) {
                                $extraPaths[] = $path;
                            }
                        }
                    }
                }
            }
        }

        // Novos uploads extras são adicionados além das reutilizadas (sem limite fixo no merge)
        if ($request->hasFile('photo_extra')) {
            foreach ($request->file('photo_extra') as $extraPhoto) {
                $extraPaths[] = \App\Helpers\ImageHelper::compressAndStore($extraPhoto, 'assessments', 'private');
            }
        }

        // BUSCA INTELIGENTE DE ANAMNESE (Última válida)
        // Procura a avaliação mais recente que tenha algum dado de anamnese preenchido
        $lastAnamnese = $student->measurements()
            ->where(function($q) {
                $q->whereNotNull('injuries')
                  ->orWhereNotNull('medications')
                  ->orWhereNotNull('surgeries');
            })
            ->latest('date')
            ->first();

        // Preparar dados para IA
        $studentData = [
            'age' => $student->birth_date ? $student->birth_date->age : 25, 
            'gender' => $student->gender ?? 'Masculino', 
            // 'profession' => $student->profession ?? 'Não informada', // Removido
            'goal' => $request->goal,
            'experience' => $request->experience_level,
            'anamnese' => [
                'injuries' => $lastAnamnese->injuries ?? 'Nenhuma registrada',
                'medications' => $lastAnamnese->medications ?? 'Nenhum registrado',
                'surgeries' => $lastAnamnese->surgeries ?? 'Nenhuma registrada',
                'pain_points' => $lastAnamnese->pain_points ?? 'Nenhuma dor relatada',
                'habits' => $lastAnamnese->habits ?? 'Não informado'
            ],
            'notes' => "Objetivo: {$request->goal}. Nível: {$request->experience_level}. " . 
                       // "Profissão: " . ($student->profession ?? 'Não inf.') . ". " . // Removido
                       "Observações do Personal: {$request->additional_notes}"
        ] + $this->routineData($request) + ['medical_documents' => $this->medicalDocuments($request, $student)];

        // Chamar o serviço de IA
        try {
            $analysisResult = $this->aiService->analyzeImages(
                array_merge([$frontPath, $sideRightPath, $sideLeftPath, $backPath], $extraPaths),
                $studentData
            );
        } catch (\RuntimeException $e) {
            return redirect()
                ->route('personal.ai-assessment.index')
                ->withErrors(['ai' => $e->getMessage()])
                ->withInput();
        }

        // Retornar a view de revisão com os dados preenchidos
        // Buscamos todos os exercícios para o select de edição
        $allExercises = Exercise::orderBy('name')->get();
        $catalogExercises = $this->exerciseCatalog->getCatalogItems();

        // SALVAR NA SESSÃO PARA O PDF E PARA O STORE FINAL
        session([
            'last_analysis_result' => $analysisResult,
            'last_front_path' => $frontPath,
            'last_side_path' => $sideRightPath,
            'last_side_left_path' => $sideLeftPath,
            'last_back_path' => $backPath,
            'last_extra_paths' => $extraPaths,
            // 'last_anamnese' => $studentData['anamnese'] // Removido
        ]);

        return view('personal.ai-assessment.review', compact(
            'student', 
            'analysisResult', 
            'allExercises',
            'catalogExercises',
            'frontPath', 'backPath',
            'request' // Passar dados do request original (goal, etc)
        ) + ['sidePath' => $sideRightPath]);
    }

    /**
     * Salva o treino aprovado pelo personal.
     */
    public function generatePdf(Request $request)
    {
        // Recupera os dados que foram enviados no form (igual ao store, mas renderiza view de impressão)
        $student = User::find($request->student_id);
        
        // Precisamos reconstruir o array analysisResult parcialmente ou passar os dados brutos
        // Como o PDF precisa dos dados de análise (postura, etc), e eles NÃO estão no form de aprovação (apenas visualmente),
        // o ideal seria ter persistido isso ou enviar via hidden input.
        // Para simplificar agora, vamos pegar o que der do request, mas a análise postural vai faltar se não passarmos.
        
        // SOLUÇÃO RÁPIDA: Vamos assumir que a análise postural foi salva na sessão ou passaremos como hidden fields no futuro.
        // Por enquanto, vou recriar um objeto simples para o PDF não quebrar, mas o ideal é persistir a análise.
        
        // Mas espere! A rota 'analyze' gerou o view 'review'. O 'review' tem os dados.
        // Quando damos submit no form 'review', enviamos apenas os inputs.
        // A melhor forma é salvar o resultado da análise em cache/sessão temporária.
        
        $analysisResult = session('last_analysis_result', []);
        
        // Se não tiver na sessão (ex: expirou), tenta pegar do request se implementarmos hidden fields, 
        // ou mostra aviso.
        
        // Vamos buscar os caminhos das imagens que devem estar no request ou sessão
        $frontPath = session('last_front_path');
        $sidePath = session('last_side_path');
        $backPath = session('last_back_path');
        $extraPaths = session('last_extra_paths', []);

        return view('personal.ai-assessment.pdf', compact(
            'student',
            'request',
            'analysisResult',
            'frontPath', 'sidePath', 'backPath'
        ));
    }

    /**
     * Exporta uma avaliação IA salva como PDF (via impressão do browser).
     */
    public function exportSavedPdf(\App\Models\Assessment $assessment)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($assessment->personal_id !== $user->id) {
            abort(403);
        }

        $student     = \App\Models\User::findOrFail($assessment->student_id);
        $workoutPlan = $assessment->workoutPlan?->load('days.exercises');

        return view('personal.ai-assessment.saved-pdf', compact('assessment', 'student', 'workoutPlan'));
    }

    /**
     * Refina a análise com base no feedback do personal.
     */
    public function refine(Request $request)
    {
        if ($request->isMethod('get')) {
            return redirect()
                ->route('personal.ai-assessment.index')
                ->with('error', 'Fluxo de refinamento reiniciado. Abra a análise novamente.');
        }

        $request->validate([
            'student_id' => 'required|exists:users,id',
            'feedback' => 'required|string',
            'goal' => 'required|string',
        ]);

        $student = User::find($request->student_id);

        // Recuperar dados da sessão
        $previousAnalysis = session('last_analysis_result', []);
        $frontPath = session('last_front_path');
        $sidePath = session('last_side_path');
        $sideLeftPath = session('last_side_left_path');
        $backPath = session('last_back_path');
        $extraPaths = session('last_extra_paths', []);

        if (!$previousAnalysis || !$frontPath) {
            return redirect()->route('personal.ai-assessment.index')->with('error', 'Sessão expirada. Por favor, refaça o upload das imagens.');
        }

        // Preparar dados para IA
        $studentData = [
            'age' => 25, 
            'gender' => 'Masculino',
            'goal' => $request->goal,
            'feedback' => $request->feedback
        ];

        // Chamar o serviço de IA para refinamento
        try {
            $analysisResult = $this->aiService->refineAnalysis(
                $previousAnalysis,
                $request->feedback,
                array_merge(array_filter([$frontPath, $sidePath, $sideLeftPath, $backPath]), is_array($extraPaths) ? $extraPaths : []),
                $studentData
            );
        } catch (\RuntimeException $e) {
            return redirect()
                ->route('personal.ai-assessment.index')
                ->withErrors(['ai' => $e->getMessage()])
                ->withInput();
        }

        // Ajuste pelo personal não pode perder as restrições médicas da análise original
        if (empty($analysisResult['medical_restrictions']) && ! empty($previousAnalysis['medical_restrictions'])) {
            $analysisResult['medical_restrictions'] = $previousAnalysis['medical_restrictions'];
        }

        // Atualizar sessão
        session(['last_analysis_result' => $analysisResult]);

        // Retornar a view de revisão com os novos dados
        $allExercises = Exercise::orderBy('name')->get();
        $catalogExercises = $this->exerciseCatalog->getCatalogItems();

        return view('personal.ai-assessment.review', compact(
            'student', 
            'analysisResult', 
            'allExercises',
            'catalogExercises',
            'frontPath', 'sidePath', 'backPath',
            'request'
        ));
    }

    /**
     * Salva o treino aprovado pelo personal.
     */
    public function store(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($user->role !== 'personal') {
            abort(403, 'Apenas personal trainers podem salvar treinos.');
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

        // Validação básica
        $request->validate([
            'student_id' => 'required|exists:users,id',
            'workout_name' => 'required|string',
            'goal' => 'required|string',
            // Validação dos dias e exercícios seria mais complexa, vamos confiar no form por enquanto
        ]);

        DB::transaction(function () use ($request, $user) {
            $student = User::find($request->student_id);

            // Resolver dados da IA — prioriza hidden field (mais confiável que sessão)
            $aiData = null;
            if ($request->filled('ai_analysis_data')) {
                $decoded = json_decode(htmlspecialchars_decode($request->input('ai_analysis_data')), true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $aiData = $decoded;
                }
            }
            $aiData = $aiData ?? session('last_analysis_result', []);

            // Resolver caminhos das imagens — prioriza hidden fields
            $frontPath = $request->input('front_path') ?: session('last_front_path');
            $sidePath  = $request->input('side_path')  ?: session('last_side_path');
            $backPath  = $request->input('back_path')  ?: session('last_back_path');
            $extraPaths = session('last_extra_paths', []);

            // 1. Inativar treinos anteriores antes de aprovar o novo
            $student->workoutPlans()->where('is_active', true)->update(['is_active' => false]);

            // 2. Criar o Plano de Treino ativo (este é o momento da aprovação)
            $plan = $student->workoutPlans()->create([
                'name' => $request->workout_name,
                'goal' => $request->goal,
                'start_date' => now(),
                'end_date' => now()->addWeeks(8),
                'is_active' => true,
                'personal_id' => $user->id,
            ]);

            // 2. Criar os Dias e Exercícios
            if ($request->has('days')) {
                foreach (array_values((array) $request->days) as $dayIndex => $dayData) {
                    if (empty($dayData['name'])) continue;

                    $workoutDay = $plan->days()->create([
                        'name' => $dayData['name'],
                        'day_of_week' => null,
                        'order' => $dayIndex,
                    ]);

                    if (isset($dayData['exercises'])) {
                        // Conjugado (bi-set) só vale com 2+ exercícios na mesma chave
                        $groupSizes = collect($dayData['exercises'])->pluck('group_key')->filter()->countBy();
                        foreach (array_values($dayData['exercises']) as $exIndex => $exData) {
                            if (empty($exData['name'])) continue;
                            $isCustomExercise = !empty($exData['custom_exercise']);
                            if ($isCustomExercise) {
                                $customName = trim((string) ($exData['name'] ?? ''));
                                if ($customName === '') {
                                    throw new \RuntimeException('Exercicio personalizado sem nome.');
                                }
                                $resolvedExercise = [
                                    'name' => $customName,
                                    'media_url' => null,
                                ];
                            } else {
                                $resolvedExercise = $this->exerciseCatalog->resolveCatalogExerciseGuaranteed(
                                    (string) ($exData['name'] ?? ''),
                                    (string) ($dayData['name'] ?? '')
                                );
                            }

                            $rest = trim((string) ($exData['rest_time'] ?? ''));
                            if ($rest === '') {
                                $rest = '60s';
                            } elseif (ctype_digit($rest)) {
                                $rest .= 's';
                            }
                            $group = $exData['group_key'] ?? null;

                            $workoutDay->exercises()->create([
                                'name' => $resolvedExercise['name'],
                                'sets' => ($exData['sets'] ?? '') !== '' ? $exData['sets'] : 3,
                                'reps' => ($exData['reps'] ?? '') !== '' ? $exData['reps'] : '10-12',
                                'exercise_type' => ($exData['exercise_type'] ?? 'reps') === 'seconds' ? 'seconds' : 'reps',
                                'load' => ($exData['load'] ?? null) ?: null,
                                'group_key' => $group && ($groupSizes[$group] ?? 0) > 1 ? $group : null,
                                'observation' => ($exData['observation'] ?? null) ?: ($exData['notes'] ?? null),
                                'video_url' => \App\Models\PersonalVideo::pick($ownByKey ??= \App\Models\PersonalVideo::byKeyFor((int) $plan->personal_id), $resolvedExercise['name'], $resolvedExercise['media_url']),
                                'rest_time' => $rest,
                                'order' => $exIndex
                            ]);
                        }
                    }
                }
            }

            // 3. Salvar Avaliação completa com workout_plan_id vinculado
            $student->assessments()->create([
                'personal_id'       => $user->id,
                'workout_plan_id'   => $plan->id,
                'front_image_path'  => $frontPath,
                'side_image_path'   => $sidePath,
                'back_image_path'   => $backPath,
                'extra_image_paths' => $extraPaths ?: null,
                'ai_analysis_data'  => $aiData,
                'status'            => 'approved',
                'goal'              => $request->goal,
                'experience_level'  => $request->input('experience_level'),
            ]);
        });

        return redirect()->route('workouts.index')
            ->with('success', 'Treino gerado pela IA e aprovado com sucesso!');
    }

    /**
     * Gera treino SEM análise de imagens - apenas com dados do aluno
     */
    /** Exames e laudos na avaliação: os já guardados que o personal marcou e os novos enviados agora. */
    private function medicalDocRules(): array
    {
        return [
            'doc_ids' => 'nullable|array|max:6',
            'doc_ids.*' => 'integer',
            'exam_files' => 'nullable|array|max:4',
            'exam_files.*' => 'file|max:20480|mimes:pdf,jpg,jpeg,png,webp,heic,heif',
        ];
    }

    /** Guarda os exames novos no perfil do aluno e devolve os documentos que vão para a IA. */
    private function medicalDocuments(Request $request, User $student): array
    {
        $docs = \App\Models\StudentDocument::where('student_id', $student->id)->where('personal_id', Auth::id())
            ->whereIn('id', array_map('intval', (array) $request->input('doc_ids', [])))->get();

        foreach ((array) $request->file('exam_files', []) as $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
            $docs->push(\App\Models\StudentDocument::create([
                'personal_id' => Auth::id(),
                'student_id' => $student->id,
                'kind' => 'exame',
                'title' => mb_substr(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'Exame', 0, 150),
                'path' => $file->storeAs('student-documents/' . Auth::id() . '/' . $student->id, \Illuminate\Support\Str::random(32) . '.' . $ext, \App\Models\StudentDocument::DISK),
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 250),
                'mime' => $file->getMimeType(),
                'size_bytes' => (int) $file->getSize(),
            ]));
        }

        return $docs->map(fn ($d) => [
            'path' => $d->path,
            'mime' => $d->mime,
            'title' => $d->title,
            'kind' => $d->kindLabel(),
            'date' => $d->document_date?->format('d/m/Y'),
            'notes' => $d->notes,
        ])->values()->all();
    }

    public function analyzeNoImages(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($user->role !== 'personal') {
            abort(403, 'Apenas personal trainers podem acessar essa funcionalidade.');
        }
        // Se for GET, redireciona para o formulário
        if ($request->isMethod('get')) {
            return redirect()->route('personal.ai-assessment.index');
        }

        $request->validate([
            'student_id' => 'required|exists:users,id',
            'goal' => 'required|string',
            'experience_level' => 'required|string',
            'description' => 'nullable|string',
            'additional_notes' => 'nullable|string',
        ] + $this->routineRules() + $this->medicalDocRules());

        // Validar que student_id pertence ao personal autenticado
        $personalId = $user->id;
        $studentId = $request->input('student_id');
        $studentBelongsToPersonal = ProfessionalStudent::where('professional_id', $personalId)
            ->where('student_id', $studentId)
            ->exists();
        
        if (!$studentBelongsToPersonal) {
            abort(403, 'Este aluno n\u00e3o est\u00e1 vinculado a voc\u00ea.');
        }

        $student = User::find($request->student_id);

        // BUSCA INTELIGENTE DE ANAMNESE
        $lastAnamnese = $student->measurements()
            ->where(function($q) {
                $q->whereNotNull('injuries')
                  ->orWhereNotNull('medications')
                  ->orWhereNotNull('surgeries');
            })
            ->latest('date')
            ->first();

        // Preparar dados para IA (SEM IMAGENS)
        $studentData = [
            'age' => $student->birth_date ? $student->birth_date->age : 25, 
            'gender' => $student->gender ?? 'Masculino', 
            'goal' => $request->goal,
            'experience' => $request->experience_level,
            'description' => $request->description ?? 'Não informado',
            'anamnese' => [
                'injuries' => $lastAnamnese->injuries ?? 'Nenhuma registrada',
                'medications' => $lastAnamnese->medications ?? 'Nenhum registrado',
                'surgeries' => $lastAnamnese->surgeries ?? 'Nenhuma registrada',
                'pain_points' => $lastAnamnese->pain_points ?? 'Nenhuma dor relatada',
                'habits' => $lastAnamnese->habits ?? 'Não informado'
            ],
            'notes' => "Objetivo: {$request->goal}. Nível: {$request->experience_level}. " . 
                       "Observações: {$request->additional_notes}"
        ] + $this->routineData($request) + ['medical_documents' => $this->medicalDocuments($request, $student)];

        // Chamar o serviço de IA (sem imagens)
        try {
            $analysisResult = $this->aiService->generateWorkoutWithoutImages($studentData);
        } catch (\RuntimeException $e) {
            return redirect()
                ->route('personal.ai-assessment.index')
                ->withErrors(['ai' => $e->getMessage()])
                ->withInput();
        }

        // Buscamos todos os exercícios para o select de edição
        $allExercises = Exercise::orderBy('name')->get();
        $catalogExercises = $this->exerciseCatalog->getCatalogItems();

        // Salvar na sessão
        session([
            'last_analysis_result' => $analysisResult,
            'last_front_path' => null,
            'last_side_path' => null,
            'last_side_left_path' => null,
            'last_back_path' => null,
            'last_extra_paths' => [],
        ]);

        return view('personal.ai-assessment.review', array_merge(
            compact('student', 'allExercises', 'catalogExercises', 'analysisResult'),
            [
                'frontPath'    => null,
                'sidePath'     => null,
                'sideLeftPath' => null,
                'backPath'     => null,
                'extraPaths'   => [],
                'images'       => [
                    'front' => null,
                    'side'  => null,
                    'back'  => null,
                ],
            ],
            ['request' => $request]
        ));
    }
}
