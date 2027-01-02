<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\DietFood;
use App\Models\DietPlan;
use App\Models\Meal;
use App\Models\NutritionAnamnesisSubmission;
use App\Models\ProfessionalStudent;
use App\Models\User;
use App\Services\DietAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Support\Nutrition;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class DietPlanController extends Controller
{
    protected const NEVER_TRAINED = 'Nunca treinei';

    private function canViewDiet(User $user, DietPlan $diet): bool
    {
        if ((int) $user->id === (int) $diet->student_id) {
            return true;
        }

        return $this->canManageDiets($user) && (int) $user->id === (int) $diet->nutritionist_id;
    }

    private function normalizeWhatsappPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '55') && strlen($digits) >= 12) {
            return $digits;
        }

        if (strlen($digits) === 10 || strlen($digits) === 11) {
            return '55' . $digits;
        }

        return strlen($digits) >= 12 ? $digits : '';
    }

    private function buildDietPdf(DietPlan $diet): \Barryvdh\DomPDF\PDF
    {
        return Pdf::loadView('diets.pdf', [
            'diet' => $diet,
            'generatedAt' => now('America/Sao_Paulo'),
        ])->setPaper('a4');
    }

    private function dietPdfFilename(DietPlan $diet): string
    {
        $studentSlug = Str::slug((string) optional($diet->student)->name, '-');
        $dietSlug = Str::slug((string) $diet->name, '-');
        $base = trim('plano-alimentar-' . $studentSlug . '-' . $dietSlug, '-');

        return ($base !== '' ? $base : 'plano-alimentar') . '.pdf';
    }

    private function canManageDiets(User $user): bool
    {
        return in_array($user->role, ['personal', 'nutri'], true);
    }

    private function studentBelongsToProfessional(int $professionalId, int $studentId): bool
    {
        return ProfessionalStudent::where('professional_id', $professionalId)
            ->where('student_id', $studentId)
            ->exists();
    }

    protected function defaultAnamnesis(): array
    {
        return [
            'main_goal' => '',
            'weight_kg' => '',
            'height_cm' => '',
            'target_weight_kg' => '',
            'diagnosed_conditions' => [],
            'diagnosed_conditions_other' => '',
            'continuous_medication' => '',
            'food_restrictions' => [],
            'food_restrictions_other' => '',
            'food_allergies' => [],
            'food_allergies_other' => '',
            'meals_per_day' => '',
            'water_liters_per_day' => '',
            'eats_out_frequency' => '',
            'alcohol_frequency' => '',
            'disliked_foods' => '',
            'favorite_foods' => '',
            'food_style' => '',
            'food_style_other' => '',
            'training_period' => '',
            'pre_workout_meal' => '',
            'post_workout_meal' => '',
            'emotional_eating' => '',
            'diet_history' => '',
            'most_hungry_time' => '',
            'least_hungry_time' => '',
            'kcal_day' => '',
            'sex' => '',
            'age' => '',
            'body_measures' => '',
            'pregnancy' => '',
            'injuries' => '',
            'supplements' => '',
            'daily_activity' => '',
            'wake_time' => '',
            'sleep_time' => '',
            'usual_day_meals' => '',
            'trains_now' => '',
            'training_level' => '',
            'training_days_per_week' => '',
            'training_duration' => '',
            'training_types' => [],
            'training_types_other' => '',
            'training_place' => '',
            'extra_notes' => '',
        ];
    }

    protected function anamnesisOptions(): array
    {
        return [
            'goalOptions' => [
                'Perder gordura',
                'Ganhar massa',
                'Saude geral',
                'Definicao',
                'Performance esportiva',
            ],
            'diseaseOptions' => ['Diabetes', 'Hipertensao', 'Colesterol alto', 'Tireoide', 'Nenhuma', 'Outra'],
            'restrictionOptions' => ['Lactose', 'Gluten', 'Frutose', 'Nenhuma', 'Outra'],
            'allergyOptions' => ['Amendoim', 'Frutos do mar', 'Ovos', 'Nozes', 'Soja', 'Nenhuma', 'Outra'],
            'eatsOutOptions' => ['Todos os dias', '3-4x por semana', '1-2x por semana', 'Raramente'],
            'alcoholOptions' => ['Nao', 'Socialmente', '1-2x por semana', 'Frequentemente'],
            'foodStyleOptions' => ['Sem restricao', 'Vegetariano', 'Vegano', 'Low carb', 'Cetogenico', 'Outro'],
            'trainingPeriodOptions' => ['Manha', 'Tarde', 'Noite', 'Varia'],
            'preWorkoutOptions' => ['Sim, sempre', 'As vezes', 'Nao, treino em jejum'],
            'postWorkoutOptions' => ['Sim, sempre', 'As vezes', 'Nao costumo'],
            'emotionalEatingOptions' => ['Nunca', 'Raramente', 'As vezes', 'Frequentemente'],
            'dietHistoryOptions' => ['Nunca tentei', 'Tentei e mantive', 'Tentei mas nao consegui manter'],
            'sexOptions' => ['Feminino', 'Masculino'],
            'pregnancyOptions' => ['Não', 'Grávida', 'Amamentando'],
            'dailyActivityOptions' => ['Sentado(a) a maior parte do dia', 'Em pé ou andando bastante', 'Trabalho pesado, com esforço físico'],
            'trainsNowOptions' => ['Sim, treino atualmente', 'Já treinei, mas estou parado(a)', self::NEVER_TRAINED],
            'trainingLevelOptions' => ['Iniciante', 'Intermediário', 'Avançado'],
            'trainingDurationOptions' => ['Até 30 min', 'De 30 a 60 min', 'Mais de 60 min'],
            'trainingTypeOptions' => ['Musculação', 'Corrida', 'Caminhada', 'Crossfit', 'Luta', 'Bike', 'Natação', 'Dança', 'Outra'],
            'trainingPlaceOptions' => ['Academia', 'Em casa', 'Ao ar livre', 'Estúdio ou box'],
        ];
    }

    protected function anamnesisRules(): array
    {
        return [
            'anamnesis' => 'nullable|array',
            'anamnesis.main_goal' => 'nullable|string|max:255',
            'anamnesis.weight_kg' => 'nullable|numeric|min:20|max:400',
            'anamnesis.height_cm' => 'nullable|numeric|min:80|max:260',
            'anamnesis.target_weight_kg' => 'nullable|numeric|min:20|max:400',
            'anamnesis.diagnosed_conditions' => 'nullable|array',
            'anamnesis.diagnosed_conditions.*' => 'string|max:100',
            'anamnesis.diagnosed_conditions_other' => 'nullable|string|max:500',
            'anamnesis.continuous_medication' => 'nullable|string|max:1000',
            'anamnesis.food_restrictions' => 'nullable|array',
            'anamnesis.food_restrictions.*' => 'string|max:100',
            'anamnesis.food_restrictions_other' => 'nullable|string|max:500',
            'anamnesis.food_allergies' => 'nullable|array',
            'anamnesis.food_allergies.*' => 'string|max:100',
            'anamnesis.food_allergies_other' => 'nullable|string|max:500',
            'anamnesis.meals_per_day' => 'nullable|numeric|min:1|max:15',
            'anamnesis.water_liters_per_day' => 'nullable|numeric|min:0|max:20',
            'anamnesis.eats_out_frequency' => 'nullable|string|max:255',
            'anamnesis.alcohol_frequency' => 'nullable|string|max:255',
            'anamnesis.disliked_foods' => 'nullable|string|max:1000',
            'anamnesis.favorite_foods' => 'nullable|string|max:1000',
            'anamnesis.food_style' => 'nullable|string|max:255',
            'anamnesis.food_style_other' => 'nullable|string|max:255',
            'anamnesis.training_period' => 'nullable|string|max:255',
            'anamnesis.pre_workout_meal' => 'nullable|string|max:255',
            'anamnesis.post_workout_meal' => 'nullable|string|max:255',
            'anamnesis.emotional_eating' => 'nullable|string|max:255',
            'anamnesis.diet_history' => 'nullable|string|max:255',
            'anamnesis.most_hungry_time' => 'nullable|date_format:H:i',
            'anamnesis.least_hungry_time' => 'nullable|date_format:H:i',
            'anamnesis.kcal_day' => 'nullable|numeric|min:600|max:10000',
            'anamnesis.sex' => 'nullable|string|max:50',
            'anamnesis.age' => 'nullable|integer|min:5|max:110',
            'anamnesis.body_measures' => 'nullable|string|max:1000',
            'anamnesis.pregnancy' => 'nullable|string|max:50',
            'anamnesis.injuries' => 'nullable|string|max:1000',
            'anamnesis.supplements' => 'nullable|string|max:1000',
            'anamnesis.daily_activity' => 'nullable|string|max:255',
            'anamnesis.wake_time' => 'nullable|date_format:H:i',
            'anamnesis.sleep_time' => 'nullable|date_format:H:i',
            'anamnesis.usual_day_meals' => 'nullable|string|max:2000',
            'anamnesis.trains_now' => 'nullable|string|max:255',
            'anamnesis.training_level' => 'nullable|string|max:100',
            'anamnesis.training_days_per_week' => 'nullable|integer|min:0|max:7',
            'anamnesis.training_duration' => 'nullable|string|max:100',
            'anamnesis.training_types' => 'nullable|array',
            'anamnesis.training_types.*' => 'string|max:100',
            'anamnesis.training_types_other' => 'nullable|string|max:255',
            'anamnesis.training_place' => 'nullable|string|max:100',
            'anamnesis.extra_notes' => 'nullable|string|max:2000',
        ];
    }

    /** No link do aluno, o básico para montar o protocolo é obrigatório. */
    private function anamnesisLinkRules(): array
    {
        $rules = $this->anamnesisRules();
        foreach (['main_goal', 'weight_kg', 'height_cm', 'trains_now'] as $field) {
            $rules["anamnesis.$field"] = str_replace('nullable|', 'required|', $rules["anamnesis.$field"]);
        }

        return $rules;
    }

    /** Ajusta o que o aluno digita no celular: "72,5 kg" -> 72.5, altura 1,72 -> 172, texto em "Outra" sem marcar a opção. */
    private function prepareAnamnesisLinkInput(mixed $input): array
    {
        $input = is_array($input) ? $input : [];

        foreach (['weight_kg', 'height_cm', 'target_weight_kg', 'water_liters_per_day'] as $field) {
            $value = $input[$field] ?? null;
            if (is_string($value) && preg_match('/^\s*(\d+(?:[.,]\d+)?)\s*(?:kg|cm|m|l|litros?)?\s*$/iu', $value, $m)) {
                // Uma casa decimal, como os campos da tela do profissional (a altura em metros precisa das duas).
                $number = (float) str_replace(',', '.', $m[1]);
                $input[$field] = (string) ($field === 'height_cm' ? $number : round($number, 1));
            }
        }
        if (is_numeric($input['height_cm'] ?? null)) {
            $input['height_cm'] = $this->normalizeHeightToCm($input['height_cm']);
        }

        foreach (['diagnosed_conditions', 'food_restrictions', 'food_allergies', 'training_types'] as $field) {
            $other = $input[$field . '_other'] ?? null;
            if (is_string($other) && trim($other) !== '') {
                $input[$field] = array_values(array_unique(array_merge((array) ($input[$field] ?? []), ['Outra']), SORT_REGULAR));
            }
        }

        if (($input['trains_now'] ?? null) === self::NEVER_TRAINED) {
            foreach (['training_days_per_week', 'training_duration', 'training_types', 'training_types_other', 'pre_workout_meal', 'post_workout_meal'] as $field) {
                unset($input[$field]);
            }
            $input['training_level'] = 'Iniciante';
        }
        if (($input['sex'] ?? null) === 'Masculino') {
            unset($input['pregnancy']);
        }

        return $input;
    }

    private function anamnesisLinkMessages(): array
    {
        return [
            'required' => 'Preencha: :attribute.',
            'numeric' => 'Use só números em: :attribute.',
            'integer' => 'Use um número inteiro em: :attribute.',
            'min' => 'Confira o valor de: :attribute.',
            'max' => 'Confira o valor de: :attribute (passou do limite).',
            'date_format' => 'Confira o horário em: :attribute.',
        ];
    }

    private function anamnesisLinkAttributes(): array
    {
        $names = [
            'main_goal' => 'objetivo principal',
            'weight_kg' => 'peso atual',
            'height_cm' => 'altura',
            'target_weight_kg' => 'peso desejado',
            'age' => 'idade',
            'body_measures' => 'medidas',
            'trains_now' => 'você treina hoje?',
            'training_days_per_week' => 'dias de treino por semana',
            'meals_per_day' => 'refeições por dia',
            'water_liters_per_day' => 'água por dia',
            'kcal_day' => 'kcal por dia',
            'wake_time' => 'horário em que acorda',
            'sleep_time' => 'horário em que dorme',
            'most_hungry_time' => 'horário com mais fome',
            'least_hungry_time' => 'horário com menos fome',
            'continuous_medication' => 'medicamento contínuo',
            'injuries' => 'lesão ou dor',
            'supplements' => 'suplementos',
            'usual_day_meals' => 'o que come em um dia normal',
            'disliked_foods' => 'alimentos que não consegue comer',
            'favorite_foods' => 'alimentos favoritos',
            'extra_notes' => 'observações',
        ];

        return array_combine(array_map(fn ($key) => "anamnesis.$key", array_keys($names)), $names);
    }

    protected function normalizeNumericValue(mixed $value, int $decimals = 2): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (!is_numeric($value)) {
            return '';
        }

        $formatted = number_format((float) $value, $decimals, '.', '');
        // Só tira zeros depois da vírgula (80.50 -> 80.5). Sem casas decimais não mexe:
        // antes 1500 virava "15" e 10 refeições viravam "1".
        if ($decimals <= 0 || !str_contains($formatted, '.')) {
            return $formatted;
        }

        return rtrim(rtrim($formatted, '0'), '.');
    }

    protected function normalizeHeightToCm(mixed $height): string
    {
        if ($height === null || $height === '' || !is_numeric($height)) {
            return '';
        }

        $heightValue = (float) $height;
        if ($heightValue <= 0) {
            return '';
        }

        $heightCm = $heightValue < 3.5 ? ($heightValue * 100) : $heightValue;
        return $this->normalizeNumericValue($heightCm, 1);
    }

    protected function normalizeAnamnesis(array $anamnesis): array
    {
        $normalized = $this->defaultAnamnesis();

        $stringFields = [
            'main_goal',
            'diagnosed_conditions_other',
            'continuous_medication',
            'food_restrictions_other',
            'food_allergies_other',
            'eats_out_frequency',
            'alcohol_frequency',
            'disliked_foods',
            'favorite_foods',
            'food_style',
            'food_style_other',
            'training_period',
            'pre_workout_meal',
            'post_workout_meal',
            'emotional_eating',
            'diet_history',
            'most_hungry_time',
            'least_hungry_time',
            'sex',
            'body_measures',
            'pregnancy',
            'injuries',
            'supplements',
            'daily_activity',
            'wake_time',
            'sleep_time',
            'usual_day_meals',
            'trains_now',
            'training_level',
            'training_duration',
            'training_types_other',
            'training_place',
            'extra_notes',
        ];

        foreach ($stringFields as $field) {
            $normalized[$field] = trim((string) ($anamnesis[$field] ?? ''));
        }

        $normalized['weight_kg'] = $this->normalizeNumericValue($anamnesis['weight_kg'] ?? null, 2);
        $normalized['height_cm'] = $this->normalizeNumericValue($anamnesis['height_cm'] ?? null, 1);
        $normalized['target_weight_kg'] = $this->normalizeNumericValue($anamnesis['target_weight_kg'] ?? null, 2);
        $normalized['water_liters_per_day'] = $this->normalizeNumericValue($anamnesis['water_liters_per_day'] ?? null, 2);
        $normalized['kcal_day'] = $this->normalizeNumericValue($anamnesis['kcal_day'] ?? null, 0);
        $normalized['meals_per_day'] = $this->normalizeNumericValue($anamnesis['meals_per_day'] ?? null, 0);
        $normalized['age'] = $this->normalizeNumericValue($anamnesis['age'] ?? null, 0);
        $normalized['training_days_per_week'] = $this->normalizeNumericValue($anamnesis['training_days_per_week'] ?? null, 0);

        $arrayFields = [
            'diagnosed_conditions' => 'diagnosed_conditions_other',
            'food_restrictions' => 'food_restrictions_other',
            'food_allergies' => 'food_allergies_other',
            'training_types' => 'training_types_other',
        ];

        foreach ($arrayFields as $field => $otherField) {
            $rawItems = $anamnesis[$field] ?? [];
            if (!is_array($rawItems)) {
                $rawItems = [];
            }

            $items = array_values(array_unique(array_filter(
                array_map(static fn($item) => trim((string) $item), $rawItems),
                static fn($item) => $item !== ''
            )));

            if (count($items) > 1 && in_array('Nenhuma', $items, true)) {
                $items = array_values(array_filter($items, static fn($item) => $item !== 'Nenhuma'));
            }

            $normalized[$field] = $items;
            if (!in_array('Outra', $items, true)) {
                $normalized[$otherField] = '';
            }
        }

        if ($normalized['food_style'] !== 'Outro') {
            $normalized['food_style_other'] = '';
        }

        return $normalized;
    }

    protected function hasMeaningfulAnamnesis(array $anamnesis): bool
    {
        foreach ($anamnesis as $value) {
            if (is_array($value) && !empty($value)) {
                return true;
            }

            if (!is_array($value) && trim((string) $value) !== '') {
                return true;
            }
        }

        return false;
    }

    protected function buildStudentAnamnesisSeed(User $professional, User $student): array
    {
        $seed = $this->defaultAnamnesis();

        $latestSubmission = NutritionAnamnesisSubmission::query()
            ->where('professional_id', $professional->id)
            ->where('student_id', $student->id)
            ->whereNotNull('payload')
            ->orderByDesc('submitted_at')
            ->latest('id')
            ->first();

        if (is_array($latestSubmission?->payload)) {
            $seed = $this->normalizeAnamnesis($latestSubmission->payload);
        } else {
            $lastDietPlan = DietPlan::query()
                ->where('nutritionist_id', $professional->id)
                ->where('student_id', $student->id)
                ->whereNotNull('anamnesis')
                ->latest('id')
                ->first();

            if (is_array($lastDietPlan?->anamnesis)) {
                $seed = $this->normalizeAnamnesis($lastDietPlan->anamnesis);
            }
        }

        $latestMeasurement = $student->measurements()->latest('date')->latest('id')->first();

        if ($latestMeasurement) {
            if ($seed['weight_kg'] === '' && $latestMeasurement->weight !== null) {
                $seed['weight_kg'] = $this->normalizeNumericValue($latestMeasurement->weight, 2);
            }

            if ($seed['height_cm'] === '') {
                $heightCm = $this->normalizeHeightToCm($latestMeasurement->height);
                if ($heightCm !== '') {
                    $seed['height_cm'] = $heightCm;
                }
            }

            if ($seed['main_goal'] === '' && !empty($latestMeasurement->goal)) {
                $seed['main_goal'] = trim((string) $latestMeasurement->goal);
            }

            if ($seed['continuous_medication'] === '' && !empty($latestMeasurement->medications)) {
                $seed['continuous_medication'] = trim((string) $latestMeasurement->medications);
            }
        }

        if ($seed['continuous_medication'] === '') {
            $userMedication = trim((string) ($student->getAttribute('medications') ?? ''));
            if ($userMedication !== '') {
                $seed['continuous_medication'] = $userMedication;
            }
        }

        // Idade e sexo do cadastro valem mais que a resposta antiga (a idade muda).
        $age = $student->birth_date?->age;
        if ($age >= 5 && $age <= 110) {
            $seed['age'] = (string) $age;
        }
        $sex = match (Str::lower(Str::substr(trim((string) $student->gender), 0, 1))) {
            'f' => 'Feminino',
            'm' => 'Masculino',
            default => '',
        };
        if ($sex !== '') {
            $seed['sex'] = $sex;
        }

        return $this->normalizeAnamnesis($seed);
    }

    /**
     * Lista os planos alimentares.
     */
    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        $search = trim((string) $request->query('q', ''));

        if ($this->canManageDiets($user)) {
            $dietsQuery = DietPlan::with(['student', 'nutritionist', 'meals.foods'])
                ->where('nutritionist_id', $user->id);

            if ($search !== '') {
                $dietsQuery->where(function ($query) use ($search) {
                    $query->whereHas('student', function ($studentQuery) use ($search) {
                        $studentQuery->where('name', 'like', '%' . $search . '%');
                    });
                });
            }

            $diets = $dietsQuery->latest()->get();
        } else {
            $diets = $user->dietPlans()
                ->with('nutritionist')
                ->where('is_active', true)
                ->latest()
                ->get();
        }

        // Aluno com dietas por dia da semana: faixa da semana e "dieta de hoje".
        $week = $user->role === 'aluno' ? DietPlan::week($diets) : null;
        $today = DietPlan::today();

        // Alunos do personal que ainda não têm dieta ativa (atalho para criar).
        $studentsWithoutDiet = collect();
        if ($user->role === 'personal') {
            $withActive = DietPlan::where('nutritionist_id', $user->id)->where('is_active', true)->pluck('student_id');
            $studentsWithoutDiet = $user->students()->where('users.is_active', true)
                ->whereNotIn('users.id', $withActive)->orderBy('name')->get(['users.id', 'users.name']);
        }

        return view('diets.index', compact('diets', 'search', 'studentsWithoutDiet', 'week', 'today'));
    }

    /**
     * Exibe o formulario de criacao de dieta (profissionais).
     */
    public function create()
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$this->canManageDiets($user)) {
            abort(403, 'Apenas profissionais podem criar dietas.');
        }

        return view('diets.create', $this->dietFormData($user));
    }

    /** Dados do formulário de dieta (criar e editar). */
    private function dietFormData(User $user, ?DietPlan $diet = null): array
    {
        $students = $user->students()->orderBy('name')->get();
        $canUseDietAi = $user->role === 'personal';
        $studentContactMap = $students
            ->mapWithKeys(fn(User $student) => [
                (string) $student->id => [
                    'name' => (string) $student->name,
                    'phone' => (string) ($student->phone ?? ''),
                ],
            ])
            ->all();
        $anamnesisShareLinkMap = $students
            ->mapWithKeys(fn(User $student) => [
                (string) $student->id => URL::temporarySignedRoute(
                    'diets.anamnesis-link.show',
                    now('America/Sao_Paulo')->addDays(15),
                    ['professional' => $user->id, 'student' => $student->id]
                ),
            ])
            ->all();

        $studentAnamnesisSeed = [];
        foreach ($students as $student) {
            $studentAnamnesisSeed[(string) $student->id] = $this->buildStudentAnamnesisSeed($user, $student);
        }

        $selectedStudentId = (string) old('student_id', $diet ? $diet->student_id : request()->query('student_id', ''));
        $initialAnamnesis = old('anamnesis');

        if (!is_array($initialAnamnesis)) {
            if ($diet && is_array($diet->anamnesis)) {
                $initialAnamnesis = array_merge($this->defaultAnamnesis(), $diet->anamnesis);
            } elseif ($selectedStudentId !== '' && isset($studentAnamnesisSeed[$selectedStudentId])) {
                $initialAnamnesis = $studentAnamnesisSeed[$selectedStudentId];
            } else {
                $initialAnamnesis = $this->defaultAnamnesis();
            }
        }

        $editMeals = null;
        if ($diet) {
            $diet->loadMissing('meals.foods', 'meals.substituteFoods');
            $foodRow = fn ($food) => [
                'name' => $food->name,
                'quantity' => $food->quantity,
                'calories' => $food->calories,
                'protein' => $food->protein,
                'carbs' => $food->carbs,
                'fat' => $food->fat,
                'observation' => $food->observation,
            ];
            $editMeals = $diet->meals->sortBy('order')->values()->map(fn ($meal) => [
                'name' => $meal->name,
                'time' => $meal->time ? \Carbon\Carbon::parse($meal->time)->format('H:i') : '',
                'foods' => $meal->foods->map($foodRow)->values()->all(),
                'subs' => $meal->substitutes()->map(fn ($foods) => ['foods' => $foods->map($foodRow)->values()->all()])->all(),
            ])->all();
        }

        $anamnesisOptions = $this->anamnesisOptions();

        return compact(
            'students',
            'anamnesisOptions',
            'canUseDietAi',
            'studentContactMap',
            'anamnesisShareLinkMap',
            'studentAnamnesisSeed',
            'initialAnamnesis',
            'diet',
            'editMeals'
        );
    }

    /** Dias da semana marcados (1 a 7), sem repetir; nenhum ou todos = null (vale todos os dias). */
    protected function cleanWeekdays($days): ?array
    {
        return DietPlan::cleanDays($days);
    }

    /**
     * Aviso (sem bloquear) quando outra dieta ativa do mesmo aluno cai em algum dos mesmos dias.
     * Ex.: "A dieta "Base" também vale em Seg, Qua. Nesses dias o aluno vê esta (a que tem o dia marcado ou a mais nova)."
     */
    protected function weekdaysOverlapWarning(?DietPlan $diet): ?string
    {
        if (! $diet || ! $diet->is_active || ! $diet->student_id) {
            return null;
        }
        $others = DietPlan::where('student_id', $diet->student_id)->where('is_active', true)->where('id', '!=', $diet->id)->get();
        $mine = $diet->hasDays() ? $diet->days() : range(1, 7);
        $clash = [];
        foreach ($others as $other) {
            $theirs = $other->hasDays() ? $other->days() : range(1, 7);
            // Uma dieta "todos os dias" junto com dietas de dias marcados é o caso normal (vira a dieta dos dias livres).
            if ($diet->hasDays() !== $other->hasDays()) {
                continue;
            }
            $common = array_values(array_intersect($mine, $theirs));
            if ($common) {
                $clash[] = '"' . $other->name . '" (' . implode(', ', array_map(fn ($d) => DietPlan::DAYS[$d], $common)) . ')';
            }
        }

        return $clash
            ? 'Atenção: o aluno já tem outra dieta ativa nos mesmos dias: ' . implode('; ', $clash) . '. Nesses dias ele vê a mais nova. Marque dias diferentes ou desative a outra.'
            : null;
    }

    /** Regras das refeições/alimentos (criar e editar). */
    private function mealRules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'goal' => 'nullable|string|max:255',
            'weekdays' => 'nullable|array|max:7',
            'weekdays.*' => 'integer|between:1,7',
            'initial_kcal' => 'nullable|numeric|min:600|max:10000',
            'meals' => 'required|array|min:1',
            'meals.*.name' => 'required|string|max:120',
            'meals.*.time' => 'nullable',
            'meals.*.foods' => 'required|array|min:1',
            'meals.*.foods.*.name' => 'required|string|max:160',
            'meals.*.foods.*.quantity' => 'required|string|max:80',
            'meals.*.foods.*.calories' => 'nullable|string|max:20',
            'meals.*.foods.*.protein' => 'nullable|string|max:20',
            'meals.*.foods.*.carbs' => 'nullable|string|max:20',
            'meals.*.foods.*.fat' => 'nullable|string|max:20',
            'meals.*.foods.*.observation' => 'nullable|string',
            // Refeição substituta (opcional): mesmos campos dos alimentos.
            'meals.*.subs' => 'nullable|array|max:10',
            'meals.*.subs.*.foods' => 'required|array|min:1|max:40',
            'meals.*.subs.*.foods.*.name' => 'required|string|max:160',
            'meals.*.subs.*.foods.*.quantity' => 'required|string|max:80',
            'meals.*.subs.*.foods.*.calories' => 'nullable|string|max:20',
            'meals.*.subs.*.foods.*.protein' => 'nullable|string|max:20',
            'meals.*.subs.*.foods.*.carbs' => 'nullable|string|max:20',
            'meals.*.subs.*.foods.*.fat' => 'nullable|string|max:20',
            'meals.*.subs.*.foods.*.observation' => 'nullable|string',
        ];
    }

    /** Grava refeições e alimentos (com kcal e macros). */
    private function saveMeals(DietPlan $plan, array $meals): void
    {
        foreach (array_values($meals) as $mealIndex => $mealData) {
            $time = trim((string) ($mealData['time'] ?? ''));
            $meal = $plan->meals()->create([
                'name' => $mealData['name'],
                'time' => $time !== '' ? $time : null,
                'order' => $mealIndex,
            ]);

            foreach (array_values($mealData['foods']) as $foodData) {
                $meal->foods()->create(array_merge([
                    'name' => $foodData['name'],
                    'quantity' => $foodData['quantity'],
                    'observation' => $foodData['observation'] ?? null,
                ], Nutrition::cleanFood($foodData)));
            }

            // Refeições substitutas: substitute = 1, 2, 3... (na ordem da tela).
            foreach (array_values($mealData['subs'] ?? []) as $subIndex => $sub) {
                foreach (array_values($sub['foods'] ?? []) as $foodData) {
                    $meal->substituteFoods()->create(array_merge([
                        'name' => $foodData['name'],
                        'quantity' => $foodData['quantity'],
                        'observation' => $foodData['observation'] ?? null,
                        'substitute' => $subIndex + 1,
                    ], Nutrition::cleanFood($foodData)));
                }
            }
        }
    }

    /** Monta goal/anamnese a partir do formulário (mesma regra do cadastro). */
    private function goalAndAnamnesis(array $validated): array
    {
        $anamnesis = $this->normalizeAnamnesis($validated['anamnesis'] ?? []);

        $goal = trim((string) ($validated['goal'] ?? ''));
        if ($goal === '' && $anamnesis['main_goal'] !== '') {
            $goal = $anamnesis['main_goal'];
        }
        if (($validated['initial_kcal'] ?? null) !== null && $anamnesis['kcal_day'] === '') {
            $anamnesis['kcal_day'] = $this->normalizeNumericValue($validated['initial_kcal'], 0);
        }
        if ($goal !== '') {
            $anamnesis['main_goal'] = $goal;
        }

        return [$goal, $anamnesis];
    }

    /** Guarda a anamnese do aluno para este profissional (vira o ponto de partida da próxima dieta). */
    private function rememberAnamnesis(int $professionalId, int $studentId, array $anamnesis, string $source = 'professional'): void
    {
        NutritionAnamnesisSubmission::updateOrCreate(
            [
                'professional_id' => $professionalId,
                'student_id' => $studentId,
            ],
            [
                'payload' => $anamnesis,
                'submitted_by' => $source,
                'submitted_at' => now('America/Sao_Paulo'),
            ]
        );
    }

    /**
     * Botão "Salvar anamnese": salva só a anamnese, sem precisar gerar com IA nem salvar a dieta.
     * Na edição de uma dieta, grava também na própria dieta.
     */
    public function saveAnamnesis(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$this->canManageDiets($user)) {
            return response()->json(['message' => 'Apenas profissionais podem salvar anamnese.'], 403);
        }

        $validated = $request->validate(array_merge([
            'student_id' => 'required|integer|exists:users,id',
            'diet_id' => 'nullable|integer',
            'goal' => 'nullable|string|max:255',
            'initial_kcal' => 'nullable|numeric|min:600|max:10000',
        ], $this->anamnesisRules()));

        $studentId = (int) $validated['student_id'];
        if (!$this->studentBelongsToProfessional($user->id, $studentId)) {
            return response()->json(['message' => 'Este aluno nao esta vinculado a voce.'], 403);
        }

        [, $anamnesis] = $this->goalAndAnamnesis($validated);

        if (!$this->hasMeaningfulAnamnesis($anamnesis)) {
            return response()->json(['message' => 'Preencha pelo menos um campo da anamnese antes de salvar.'], 422);
        }

        DB::transaction(function () use ($user, $studentId, $anamnesis, $validated) {
            $this->rememberAnamnesis($user->id, $studentId, $anamnesis);

            if (!empty($validated['diet_id'])) {
                DietPlan::query()
                    ->whereKey((int) $validated['diet_id'])
                    ->where('nutritionist_id', $user->id)
                    ->where('student_id', $studentId)
                    ->first()
                    ?->update(['anamnesis' => $anamnesis]);
            }
        });

        return response()->json([
            'message' => 'Anamnese salva.',
            'anamnesis' => $anamnesis,
        ]);
    }

    public function edit(DietPlan $diet)
    {
        /** @var User $user */
        $user = Auth::user();
        if (!$this->canManageDiets($user) || (int) $user->id !== (int) $diet->nutritionist_id) {
            abort(403);
        }

        return view('diets.create', $this->dietFormData($user, $diet));
    }

    public function update(Request $request, DietPlan $diet)
    {
        /** @var User $user */
        $user = Auth::user();
        if (!$this->canManageDiets($user) || (int) $user->id !== (int) $diet->nutritionist_id) {
            abort(403);
        }

        $validated = $request->validate(array_merge($this->mealRules(), $this->anamnesisRules()));
        [$goal, $anamnesis] = $this->goalAndAnamnesis($validated);

        DB::transaction(function () use ($diet, $validated, $goal, $anamnesis) {
            $diet->update([
                'name' => $validated['name'],
                'goal' => $goal !== '' ? $goal : null,
                'weekdays' => $this->cleanWeekdays($validated['weekdays'] ?? null),
                'anamnesis' => $this->hasMeaningfulAnamnesis($anamnesis) ? $anamnesis : $diet->anamnesis,
            ]);
            $diet->meals()->each(fn ($meal) => $meal->delete()); // apaga os alimentos junto (cascade)
            $this->saveMeals($diet, $validated['meals']);
            if ($this->hasMeaningfulAnamnesis($anamnesis)) {
                $this->rememberAnamnesis($diet->nutritionist_id, $diet->student_id, $anamnesis);
            }
        });

        $voltar = \App\Support\BackUrl::safe($request->input('voltar'));

        return redirect()->route('diets.show', array_filter(['diet' => $diet, 'voltar' => $voltar]))->with('success', 'Dieta atualizada!')
            ->with('warning', $this->weekdaysOverlapWarning($diet->fresh()));
    }

    /**
     * Calcula kcal e macros de alimentos que o personal digitou (botão "Calcular" na edição).
     * Não conta no limite diário de IA: é uma consulta pequena, com limite por minuto na rota.
     */
    /** PATCH /dietas/{diet}/ativar — ativa ou desativa a dieta (só o profissional dono). */
    public function toggleActive(DietPlan $diet)
    {
        /** @var User $user */
        $user = Auth::user();
        if (!$this->canManageDiets($user) || (int) $user->id !== (int) $diet->nutritionist_id) {
            abort(403);
        }

        $diet->update(['is_active' => !$diet->is_active]);

        return $this->backToStudentDiets($diet, $diet->is_active
            ? 'Dieta "' . $diet->name . '" ativada. Ela já aparece para o aluno.'
            : 'Dieta "' . $diet->name . '" desativada. O aluno não vê mais esta dieta.');
    }

    /** DELETE /dietas/{diet} — apaga a dieta com refeições e alimentos (só o profissional dono). */
    public function destroy(DietPlan $diet)
    {
        /** @var User $user */
        $user = Auth::user();
        if (!$this->canManageDiets($user) || (int) $user->id !== (int) $diet->nutritionist_id) {
            abort(403);
        }

        $name = $diet->name;
        DB::transaction(function () use ($diet) {
            $mealIds = $diet->meals()->pluck('id');
            DietFood::whereIn('meal_id', $mealIds)->delete();
            Meal::whereIn('id', $mealIds)->delete();
            $diet->delete();
        });

        return $this->backToStudentDiets($diet, 'Dieta "' . $name . '" apagada.');
    }

    /** Volta para a aba Dietas do aluno (ou para a lista de dietas, se não houver aluno). */
    private function backToStudentDiets(DietPlan $diet, string $msg)
    {
        $to = $diet->student_id
            ? route('personal.students.show', ['student' => $diet->student_id, 'aba' => 'dietas'])
            : route('diets.index');

        return redirect()->to($to)->with('success', $msg);
    }

    public function estimateFoods(Request $request, DietAiService $dietAiService): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        if (!$this->canManageDiets($user)) {
            return response()->json(['message' => 'Sem permissao.'], 403);
        }

        $validated = $request->validate([
            'foods' => 'required|array|min:1|max:40',
            'foods.*.name' => 'required|string|max:160',
            'foods.*.quantity' => 'nullable|string|max:80',
        ]);

        try {
            return response()->json(['foods' => $dietAiService->estimateFoods($validated['foods'])]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }
    }
    /**
     * Exibe formulario publico (link assinado) para aluno preencher anamnese.
     */
    public function showAnamnesisLinkForm(Request $request, User $professional, User $student)
    {
        if (!$this->canManageDiets($professional)) {
            abort(403, 'Profissional invalido para este formulario.');
        }

        if (!$this->studentBelongsToProfessional($professional->id, $student->id)) {
            abort(403, 'Aluno nao vinculado a este profissional.');
        }

        // Reaproveita o seed completo (submission mais recente > historico de dieta > medidas/cadastro).
        $anamnesis = $this->buildStudentAnamnesisSeed($professional, $student);

        $options = $this->anamnesisOptions();

        return view('diets.anamnesis-link-form', compact(
            'professional',
            'student',
            'anamnesis',
            'options'
        ));
    }

    /**
     * Salva anamnese preenchida pelo aluno via link assinado.
     */
    public function submitAnamnesisLinkForm(Request $request, User $professional, User $student)
    {
        if (!$this->canManageDiets($professional)) {
            abort(403, 'Profissional invalido para este formulario.');
        }

        if (!$this->studentBelongsToProfessional($professional->id, $student->id)) {
            abort(403, 'Aluno nao vinculado a este profissional.');
        }

        $request->merge(['anamnesis' => $this->prepareAnamnesisLinkInput($request->input('anamnesis'))]);
        $validated = $request->validate($this->anamnesisLinkRules(), $this->anamnesisLinkMessages(), $this->anamnesisLinkAttributes());
        $anamnesis = $this->normalizeAnamnesis($validated['anamnesis'] ?? []);

        NutritionAnamnesisSubmission::updateOrCreate(
            [
                'professional_id' => $professional->id,
                'student_id' => $student->id,
            ],
            [
                'payload' => $anamnesis,
                'submitted_by' => 'student_link',
                'submitted_at' => now('America/Sao_Paulo'),
            ]
        );

        return view('diets.anamnesis-link-success', compact('professional', 'student'));
    }

    /**
     * Gera PDF de questionario de anamnese nutricional para envio ao aluno.
     */
    public function anamnesisQuestionnairePdf(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$this->canManageDiets($user)) {
            abort(403, 'Apenas profissionais podem gerar este PDF.');
        }

        $validated = $request->validate([
            'student_id' => 'required|exists:users,id',
        ]);

        $studentId = (int) $validated['student_id'];

        if (!$this->studentBelongsToProfessional($user->id, $studentId)) {
            abort(403, 'Este aluno nao esta vinculado a voce.');
        }

        $student = User::query()->findOrFail($studentId);

        $pdf = Pdf::loadView('diets.anamnesis-questionnaire-pdf', [
            'professional' => $user,
            'student' => $student,
            'generatedAt' => now('America/Sao_Paulo'),
        ])->setPaper('a4');

        $studentSlug = Str::slug((string) $student->name, '-');
        $filename = 'anamnese-nutricional-' . ($studentSlug !== '' ? $studentSlug : 'aluno') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Salva a dieta no banco.
     */
    public function store(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$this->canManageDiets($user)) {
            abort(403);
        }

        $professionalId = $user->id;
        $studentId = (int) $request->input('student_id');
        $studentBelongsToProfessional = $this->studentBelongsToProfessional($professionalId, $studentId);

        if (!$studentBelongsToProfessional) {
            abort(403, 'Este aluno nao esta vinculado a voce.');
        }

        $validated = $request->validate(array_merge(
            ['student_id' => 'required|exists:users,id'],
            $this->mealRules(),
            $this->anamnesisRules()
        ));
        [$goal, $anamnesis] = $this->goalAndAnamnesis($validated);

        $plan = DB::transaction(function () use ($validated, $user, $goal, $anamnesis) {
            $plan = DietPlan::create([
                'student_id' => $validated['student_id'],
                'nutritionist_id' => $user->id,
                'name' => $validated['name'],
                'goal' => $goal !== '' ? $goal : null,
                'weekdays' => $this->cleanWeekdays($validated['weekdays'] ?? null),
                'anamnesis' => $this->hasMeaningfulAnamnesis($anamnesis) ? $anamnesis : null,
                'start_date' => now(),
                'is_active' => true,
            ]);
            $this->saveMeals($plan, $validated['meals']);

            if ($this->hasMeaningfulAnamnesis($anamnesis)) {
                $this->rememberAnamnesis($user->id, (int) $validated['student_id'], $anamnesis);
            }

            return $plan;
        });
        $voltar = \App\Support\BackUrl::safe($request->input('voltar'));

        return ($voltar ? redirect($voltar) : redirect()->route('diets.index'))->with('success', 'Plano alimentar criado com sucesso!')
            ->with('warning', $this->weekdaysOverlapWarning($plan));
    }

    /**
     * Exibe uma dieta especifica.
     */
    public function show(DietPlan $diet)
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$this->canViewDiet($user, $diet)) {
            abort(403);
        }

        $diet->load(['meals.foods', 'meals.substituteFoods', 'student', 'nutritionist']);

        $canManageDiet = $this->canManageDiets($user) && (int) $user->id === (int) $diet->nutritionist_id;

        // Anamnese só para o profissional (o aluno não vê).
        $dietAnamnesis = null;
        if ($canManageDiet) {
            if (is_array($diet->anamnesis) && $this->hasMeaningfulAnamnesis($this->normalizeAnamnesis($diet->anamnesis))) {
                $dietAnamnesis = $this->normalizeAnamnesis($diet->anamnesis);
            } else {
                $payload = NutritionAnamnesisSubmission::query()
                    ->where('professional_id', $diet->nutritionist_id)
                    ->where('student_id', $diet->student_id)
                    ->latest('id')
                    ->value('payload');
                $payload = is_string($payload) ? json_decode($payload, true) : $payload;
                if (is_array($payload) && $this->hasMeaningfulAnamnesis($this->normalizeAnamnesis($payload))) {
                    $dietAnamnesis = $this->normalizeAnamnesis($payload);
                }
            }
        }
        // Aluno: faixa da semana quando há dietas por dia (dia escolhido por ?dia=1..7, senão hoje).
        $week = null;
        $weekDay = null;
        if (! $canManageDiet && $diet->is_active && $diet->student_id) {
            $week = DietPlan::week(DietPlan::where('student_id', $diet->student_id)->where('is_active', true)->get());
            if ($week) {
                $asked = (int) request()->query('dia', 0);
                $today = DietPlan::today();
                $weekDay = ($asked >= 1 && $asked <= 7 && $diet->appliesOn($asked)) ? $asked
                    : (($week[$today]?->id === $diet->id) ? $today : collect($week)->search(fn ($d) => $d?->id === $diet->id));
            }
        }
        $dietPdfDownloadUrl = $canManageDiet ? route('diets.pdf', $diet) : null;
        $dietPdfShareUrl = null;
        $dietWhatsappShareUrl = null;

        if ($canManageDiet && $diet->student) {
            $dietPdfShareUrl = URL::temporarySignedRoute(
                'diets.pdf.share',
                now('America/Sao_Paulo')->addDays(15),
                ['diet' => $diet->id]
            );

            $phone = $this->normalizeWhatsappPhone((string) ($diet->student->phone ?? ''));
            if ($phone !== '') {
                $studentName = trim((string) $diet->student->name);
                $message = 'Oi ' . ($studentName !== '' ? $studentName : 'aluno') . ', segue seu plano alimentar em PDF: ' . $dietPdfShareUrl;
                $dietWhatsappShareUrl = 'https://wa.me/' . $phone . '?text=' . urlencode($message);
            }
        }

        return view('diets.show', compact(
            'diet',
            'canManageDiet',
            'dietAnamnesis',
            'dietPdfDownloadUrl',
            'dietPdfShareUrl',
            'dietWhatsappShareUrl',
            'week',
            'weekDay'
        ));
    }

    public function exportPdf(DietPlan $diet)
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$this->canViewDiet($user, $diet)) {
            abort(403);
        }

        $diet->load(['meals.foods', 'meals.substituteFoods', 'student', 'nutritionist']);

        return $this->buildDietPdf($diet)->download($this->dietPdfFilename($diet));
    }

    public function exportPdfShare(Request $request, DietPlan $diet)
    {
        if (!$request->hasValidSignature()) {
            abort(403, 'Link expirado ou invalido.');
        }

        $diet->load(['meals.foods', 'meals.substituteFoods', 'student', 'nutritionist']);

        return $this->buildDietPdf($diet)->stream($this->dietPdfFilename($diet));
    }

    public function generateWithAi(Request $request, DietAiService $dietAiService): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->role !== 'personal') {
            return response()->json([
                'message' => 'Geracao de dieta com IA disponivel apenas para personal.',
            ], 403);
        }

        $validated = $request->validate(array_merge([
            'student_id' => 'required|exists:users,id',
            'goal' => 'nullable|string|max:255',
            'initial_kcal' => 'nullable|numeric|min:600|max:10000',
            'notes' => 'nullable|string|max:2000',
            'weekdays' => 'nullable|array|max:7',
            'weekdays.*' => 'integer|between:1,7',
        ], $this->anamnesisRules()));

        $studentId = (int) $validated['student_id'];
        if (!$this->studentBelongsToProfessional($user->id, $studentId)) {
            return response()->json([
                'message' => 'Este aluno nao esta vinculado a voce.',
            ], 403);
        }

        $anamnesis = $this->normalizeAnamnesis($validated['anamnesis'] ?? []);

        $goal = trim((string) ($validated['goal'] ?? ''));
        if ($goal === '' && $anamnesis['main_goal'] !== '') {
            $goal = $anamnesis['main_goal'];
        }

        $initialKcal = $validated['initial_kcal'] ?? null;
        if ($initialKcal === null && $anamnesis['kcal_day'] !== '' && is_numeric($anamnesis['kcal_day'])) {
            $initialKcal = (float) $anamnesis['kcal_day'];
        }

        if ($initialKcal !== null) {
            $anamnesis['kcal_day'] = $this->normalizeNumericValue($initialKcal, 0);
        }

        if ($goal !== '') {
            $anamnesis['main_goal'] = $goal;
        }

        $student = User::query()->findOrFail($studentId);
        $latestMeasurement = $student->measurements()->latest('date')->latest('id')->first();

        $studentData = [
            'student_name' => $student->name,
            'age' => $student->birth_date?->age,
            'gender' => $student->gender,
            'goal' => $goal !== '' ? $goal : null,
            'initial_kcal' => $initialKcal,
            'weight' => $latestMeasurement?->weight,
            'height' => $latestMeasurement?->height,
            'body_fat' => $latestMeasurement?->body_fat,
            'anamnesis' => $this->hasMeaningfulAnamnesis($anamnesis) ? $anamnesis : null,
            'personal_notes' => trim((string) ($validated['notes'] ?? '')),
            'weekdays_text' => DietPlan::weekdaysPromptText($validated['weekdays'] ?? null),
        ];

        if ($this->hasMeaningfulAnamnesis($anamnesis)) {
            $this->rememberAnamnesis($user->id, $studentId, $anamnesis);
        }

        try {
            $generatedDiet = $dietAiService->generateDiet($studentData);
            return response()->json($generatedDiet);
        } catch (\Throwable $e) {
            Log::error('Erro ao gerar dieta com IA', [
                'user_id' => $user->id,
                'student_id' => $studentId,
                'error' => $e->getMessage(),
            ]);

            $message = $e instanceof \RuntimeException
                ? $e->getMessage()
                : 'Nao foi possivel gerar a dieta com IA no momento.';

            return response()->json(['message' => $message], 422);
        }
    }
}
