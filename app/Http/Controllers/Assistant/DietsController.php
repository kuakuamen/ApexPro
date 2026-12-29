<?php

namespace App\Http\Controllers\Assistant;

use App\Http\Controllers\Assistant\Concerns\AssistantHelpers;
use App\Http\Controllers\DietPlanController;
use App\Models\AssistantDraft;
use App\Models\DietFood;
use App\Models\DietPlan;
use App\Models\Meal;
use App\Models\NutritionAnamnesisSubmission;
use App\Models\User;
use App\Services\DietAiService;
use App\Support\BrazilPhone;
use App\Support\Nutrition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

/**
 * Dieta pelo WhatsApp: anamnese nutricional (link para o aluno ou ditada pelo personal),
 * geração com IA → rascunho → aprovação, PDF e link de compartilhamento.
 * Estende o DietPlanController para usar as mesmas regras e normalização de anamnese do painel.
 */
class DietsController extends DietPlanController
{
    use AssistantHelpers;

    /** O que já se sabe da anamnese nutricional do aluno (resposta do link, última dieta ou última avaliação). */
    public function anamnesis(int $student)
    {
        $s = $this->ownStudent($student);
        $submission = NutritionAnamnesisSubmission::where('professional_id', Auth::id())
            ->where('student_id', $s->id)
            ->latest('submitted_at')
            ->first();

        return $this->ok([
            'student_id' => $s->id,
            'submitted_by_student_at' => $submission?->submitted_at?->toIso8601String(),
            'anamnesis' => $this->buildStudentAnamnesisSeed($this->me(), $s),
            'fields_options' => $this->anamnesisOptions(),
        ]);
    }

    /** Link assinado (15 dias) para o aluno responder a anamnese nutricional, igual ao botão do painel. */
    public function anamnesisLink(int $student)
    {
        $s = $this->ownStudent($student);
        $url = URL::temporarySignedRoute(
            'diets.anamnesis-link.show',
            now('America/Sao_Paulo')->addDays(15),
            ['professional' => Auth::id(), 'student' => $s->id]
        );

        $phone = BrazilPhone::whatsapp($s->phone);

        return $this->ok([
            'student_id' => $s->id,
            'url' => $url,
            'expires_in_days' => 15,
            'student_whatsapp' => $phone,
            'suggested_message' => "Oi, {$s->name}! Para eu montar seu plano alimentar, responda este questionário: {$url}",
        ]);
    }

    /**
     * Gera a dieta com IA e guarda como rascunho.
     * anamnesis: mesmos campos do formulário web (opcional; sem ela usa a anamnese já registrada).
     */
    public function generate(Request $request, int $student, DietAiService $dietAi)
    {
        $s = $this->ownStudent($student);
        $v = $request->validate(array_merge([
            'goal' => 'nullable|string|max:255',
            'initial_kcal' => 'nullable|numeric|min:600|max:10000',
            'notes' => 'nullable|string|max:2000',
            'weekdays' => 'nullable|array|max:7',
            'weekdays.*' => 'integer|between:1,7',
        ], $this->anamnesisRules()));
        $weekdays = $this->cleanWeekdays($v['weekdays'] ?? null);

        $anamnesis = $this->buildStudentAnamnesisSeed($this->me(), $s);
        if (!empty($v['anamnesis'])) {
            $given = array_filter($v['anamnesis'], fn ($x) => $x !== null && $x !== '' && $x !== []);
            $anamnesis = $this->normalizeAnamnesis(array_merge($anamnesis, $given));
        }

        try {
            $result = $this->callDietAi($dietAi, $s, $anamnesis, $v['goal'] ?? null, $v['initial_kcal'] ?? null, $v['notes'] ?? null, $weekdays);
        } catch (\RuntimeException $e) {
            return $this->fail('ai_error', $e->getMessage(), 503);
        }

        $draft = $this->newDraft($s, 'ai_diet', [
            'goal' => $v['goal'] ?? null,
            'initial_kcal' => $v['initial_kcal'] ?? null,
            'notes' => $v['notes'] ?? null,
            'anamnesis' => $anamnesis,
            'weekdays' => $weekdays,
        ], $result);

        return $this->ok([
            'draft_id' => $draft->id,
            'expires_at' => $draft->expires_at->toIso8601String(),
            'diet' => $result,
            'total_kcal' => $this->draftKcal($result), // soma real: daily_kcal_target é só a meta
            'weekdays' => $weekdays,
            'days_label' => (new DietPlan(['weekdays' => $weekdays]))->daysLabel(),
        ], 201);
    }

    /** "ajustar: troca o jantar por algo sem carne" — gera de novo levando o pedido em conta. */
    public function refineDraft(Request $request, AssistantDraft $draft, DietAiService $dietAi)
    {
        $feedback = $request->validate(['feedback' => 'required|string|max:3000'])['feedback'];
        $s = $this->ownStudent($draft->student_id);
        $input = $draft->input ?? [];

        $notes = trim(($input['notes'] ?? '') . "\nPlano anterior (ajustar, nao recomecar do zero): "
            . json_encode($draft->result, JSON_UNESCAPED_UNICODE)
            . "\nAjustes pedidos pelo personal (obrigatorio seguir): {$feedback}");

        try {
            $result = $this->callDietAi($dietAi, $s, $input['anamnesis'] ?? [], $input['goal'] ?? null, $input['initial_kcal'] ?? null, $notes, $input['weekdays'] ?? null);
        } catch (\RuntimeException $e) {
            return $this->fail('ai_error', $e->getMessage(), 503);
        }

        $draft->update(['result' => $result, 'expires_at' => now()->addHours((int) config('services.assistant.draft_hours', 48))]);

        return $this->ok(['draft_id' => $draft->id, 'diet' => $result, 'total_kcal' => $this->draftKcal($result)]);
    }

    public function approveDraft(Request $request, AssistantDraft $draft)
    {
        $s = $this->ownStudent($draft->student_id);
        $v = $request->validate([
            'name' => 'nullable|string|max:255',
            'keep_others' => 'nullable|boolean',
            'weekdays' => 'nullable|array|max:7',
            'weekdays.*' => 'integer|between:1,7',
        ]);
        $keepOthers = (bool) ($v['keep_others'] ?? false);
        $r = $draft->result;
        $input = $draft->input ?? [];
        // Dias da semana: os da aprovação, senão os pedidos ao gerar; nenhum = todos os dias.
        $weekdays = $request->has('weekdays') ? $this->cleanWeekdays($v['weekdays'] ?? null) : $this->cleanWeekdays($input['weekdays'] ?? null);
        $anamnesis = $this->normalizeAnamnesis($input['anamnesis'] ?? []);
        $goal = trim((string) ($r['goal'] ?? $input['goal'] ?? ''));
        $name = trim((string) ($request->input('name') ?: ($r['name'] ?? 'Plano alimentar')));

        if (empty($r['meals'])) {
            return $this->fail('empty_diet', 'O rascunho não tem refeições. Gere novamente.');
        }

        $plan = DB::transaction(function () use ($s, $r, $anamnesis, $goal, $name, $draft, $keepOthers, $weekdays) {
            // A dieta nova substitui a atual (fica inativa, não é apagada), como no treino da IA e na biblioteca,
            // a não ser que o personal peça para manter as duas (ex.: dia de inferiores e dia de superiores).
            // Dieta com dias marcados (ex.: ciclo de carbo) só substitui as que têm algum desses dias marcado;
            // as de outros dias e a de "todos os dias" (que vira a dieta dos dias livres) continuam ativas.
            if (!$keepOthers) {
                $active = DietPlan::where('student_id', $s->id)->where('nutritionist_id', Auth::id())
                    ->where('is_active', true)->get();
                foreach ($active as $old) {
                    $replace = $weekdays === null || ($old->hasDays() && array_intersect($old->days(), $weekdays));
                    if ($replace) {
                        $old->update(['is_active' => false]);
                    }
                }
            }

            $plan = DietPlan::create([
                'student_id' => $s->id,
                'nutritionist_id' => Auth::id(),
                'name' => mb_substr($name, 0, 255),
                'goal' => $goal !== '' ? $goal : null,
                'weekdays' => $weekdays,
                'anamnesis' => $this->hasMeaningfulAnamnesis($anamnesis) ? $anamnesis : null,
                'start_date' => now(),
                'is_active' => true,
            ]);

            foreach (array_values($r['meals']) as $i => $meal) {
                $m = $plan->meals()->create([
                    'name' => $meal['name'] ?? ('Refeição ' . ($i + 1)),
                    'time' => $meal['time'] ?? null,
                    'order' => $i,
                ]);
                foreach ($meal['foods'] ?? [] as $food) {
                    $m->foods()->create(array_merge([
                        'name' => $food['name'] ?? 'Alimento',
                        'quantity' => $food['quantity'] ?? '-',
                        'observation' => $food['observation'] ?? null,
                    ], Nutrition::cleanFood($food)));
                }
            }

            $draft->update(['status' => 'approved', 'approved_record_id' => $plan->id]);

            return $plan;
        });

        $activeNow = DietPlan::where('student_id', $s->id)->where('is_active', true)->where('id', '!=', $plan->id)->get()
            ->map(fn (DietPlan $d) => ['id' => $d->id, 'name' => $d->name, 'days_label' => $d->daysLabel()])->values();

        return $this->ok([
            'diet_id' => $plan->id,
            'kept_others' => $keepOthers,
            'other_active_diets' => $activeNow,
            'overlap_warning' => $this->weekdaysOverlapWarning($plan),
            'diet' => $this->dietPayload($plan->load('meals.foods')),
        ], 201);
    }

    public function index(Request $request)
    {
        $studentId = (int) $request->query('student_id', 0);
        $query = DietPlan::where('nutritionist_id', Auth::id())->with('student:id,name')->latest();
        if ($studentId > 0) {
            $this->ownStudent($studentId);
            $query->where('student_id', $studentId);
        }

        return $this->ok([
            'diets' => $query->limit(30)->get()->map(fn (DietPlan $d) => [
                'id' => $d->id,
                'student_id' => $d->student_id,
                'student' => $d->student?->name,
                'name' => $d->name,
                'goal' => $d->goal,
                'is_active' => (bool) $d->is_active,
                'weekdays' => $d->days() ?: null,
                'days_label' => $d->daysLabel(),
                'created_at' => $d->created_at?->format('Y-m-d'),
            ]),
        ]);
    }

    public function showDiet(int $diet)
    {
        return $this->ok(['diet' => $this->dietPayload($this->ownDiet($diet)->load('meals.foods'))]);
    }

    /**
     * Mudança pontual na dieta que já existe, sem gerar outra e sem usar a IA. Tudo ou nada.
     * changes: lista de {action: add_food|update_food|remove_food|add_meal|update_meal|remove_meal, ...}
     */
    public function editDiet(Request $request, int $diet)
    {
        $d = $this->ownDiet($diet);
        $this->ownStudent($d->student_id); // aluno desvinculado não pode mais ser alterado

        $v = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'goal' => 'sometimes|nullable|string|max:255',
            'is_active' => 'sometimes|required|boolean',
            'weekdays' => 'sometimes|nullable|array|max:7',
            'weekdays.*' => 'integer|between:1,7',
            'changes' => 'required_without_all:name,goal,is_active,weekdays|array|min:1|max:40',
            'changes.*.action' => 'required|in:add_food,update_food,remove_food,add_meal,update_meal,remove_meal',
            'changes.*.meal_id' => 'required_if:changes.*.action,add_food,update_meal,remove_meal|integer',
            'changes.*.food_id' => 'required_if:changes.*.action,update_food,remove_food|integer',
            'changes.*.name' => 'required_if:changes.*.action,add_food,add_meal|string|max:120',
            'changes.*.quantity' => 'required_if:changes.*.action,add_food|string|max:80',
            'changes.*.calories' => 'required_if:changes.*.action,add_food|numeric|min:0|max:5000',
            'changes.*.protein' => 'nullable|numeric|min:0|max:1000',
            'changes.*.carbs' => 'nullable|numeric|min:0|max:1000',
            'changes.*.fat' => 'nullable|numeric|min:0|max:1000',
            'changes.*.observation' => 'nullable|string|max:1000',
            'changes.*.time' => 'nullable|date_format:H:i',
            'changes.*.foods' => 'required_if:changes.*.action,add_meal|array|min:1|max:30',
            'changes.*.foods.*.name' => 'required|string|max:160',
            'changes.*.foods.*.quantity' => 'required|string|max:80',
            'changes.*.foods.*.calories' => 'required|numeric|min:0|max:5000',
            'changes.*.foods.*.protein' => 'nullable|numeric|min:0|max:1000',
            'changes.*.foods.*.carbs' => 'nullable|numeric|min:0|max:1000',
            'changes.*.foods.*.fat' => 'nullable|numeric|min:0|max:1000',
            'changes.*.foods.*.observation' => 'nullable|string|max:1000',
        ]);

        $before = (int) round(Nutrition::sumMeals($d->load('meals.foods')->meals)['kcal']);

        DB::transaction(function () use ($d, $v) {
            $d = DietPlan::lockForUpdate()->findOrFail($d->id);
            $d->fill(array_intersect_key($v, array_flip(['name', 'goal', 'is_active'])));
            if (array_key_exists('weekdays', $v)) {
                $d->weekdays = $this->cleanWeekdays($v['weekdays']);
            }

            foreach ($v['changes'] ?? [] as $c) {
                match ($c['action']) {
                    'add_food' => $this->createFood($this->dietMeal($d, $c['meal_id']), $c),
                    'update_food' => $this->changeFood($this->dietFood($d, $c['food_id']), $c),
                    'remove_food' => $this->dietFood($d, $c['food_id'])->delete(),
                    'add_meal' => $this->createMeal($d, $c),
                    'update_meal' => $this->dietMeal($d, $c['meal_id'])->update(array_intersect_key($c, array_flip(['name', 'time']))),
                    'remove_meal' => $this->dietMeal($d, $c['meal_id'])->delete(),
                };
            }

            $meals = $d->meals()->withCount('foods')->get();
            if ($meals->isEmpty() || $meals->contains('foods_count', 0)) {
                abort($this->fail('empty_meal', 'A mudança deixaria a dieta ou uma refeição sem alimentos. Para tirar a refeição inteira, use remove_meal.'));
            }
            $d->updated_at = now();
            $d->save();
        });

        $d = $d->fresh('meals.foods');

        return $this->ok([
            'diet_id' => $d->id,
            'total_kcal_before' => $before,
            'total_kcal' => (int) round(Nutrition::sumMeals($d->meals)['kcal']),
            'overlap_warning' => $this->weekdaysOverlapWarning($d),
            'diet' => $this->dietPayload($d),
        ]);
    }

    private function dietMeal(DietPlan $d, int $id): Meal
    {
        return $d->meals()->whereKey($id)->first()
            ?? abort($this->fail('meal_not_found', 'Refeição não encontrada nesta dieta. Consulte a dieta de novo.', 404));
    }

    private function dietFood(DietPlan $d, int $id): DietFood
    {
        return DietFood::whereKey($id)->whereIn('meal_id', $d->meals()->reorder()->select('id'))->first()
            ?? abort($this->fail('food_not_found', 'Alimento não encontrado nesta dieta. Consulte a dieta de novo.', 404));
    }

    private function createFood(Meal $meal, array $f): void
    {
        $meal->foods()->create(array_merge([
            'name' => $f['name'],
            'quantity' => $f['quantity'],
            'observation' => $f['observation'] ?? null,
        ], Nutrition::cleanFood($f)));
    }

    private function createMeal(DietPlan $d, array $c): void
    {
        $meal = $d->meals()->create([
            'name' => $c['name'],
            'time' => $c['time'] ?? null,
            'order' => (int) $d->meals()->max('order') + 1,
        ]);
        foreach ($c['foods'] as $f) {
            $this->createFood($meal, $f);
        }
    }

    /** Muda só os campos enviados. Trocar alimento ou quantidade exige as kcal novas, senão o total ficaria errado. */
    private function changeFood(DietFood $food, array $c): void
    {
        $changed = (isset($c['name']) && $c['name'] !== $food->name) || (isset($c['quantity']) && $c['quantity'] !== $food->quantity);
        if ($changed && !isset($c['calories'])) {
            abort($this->fail('missing_calories', "Informe as calorias novas de {$food->name} para a mudança pedida."));
        }

        $new = array_intersect_key($c, array_flip(['name', 'quantity', 'observation']));
        if (isset($c['calories'])) {
            $macros = array_intersect_key($c, array_flip(['protein', 'carbs', 'fat']));
            // Alimento mudou e as macros não vieram: ficam vazias, em vez de guardar as do alimento antigo.
            $base = $changed ? [] : $food->only(['protein', 'carbs', 'fat']);
            $new += Nutrition::cleanFood(array_merge($base, $macros, ['calories' => $c['calories']]));
        } else {
            foreach (['protein', 'carbs', 'fat'] as $k) {
                if (isset($c[$k])) {
                    $new[$k] = Nutrition::nullableNumber($c[$k]);
                }
            }
        }
        $food->update($new);
    }

    private function draftKcal(array $result): int
    {
        return (int) round(array_sum(array_map(
            fn ($m) => Nutrition::sumFoods($m['foods'] ?? [])['kcal'],
            $result['meals'] ?? []
        )));
    }

    public function pdf(int $diet)
    {
        return $this->passThroughPdf($this->exportPdf($this->ownDiet($diet)));
    }

    /** Link público assinado do PDF (30 dias) para o personal mandar ao aluno. */
    public function shareLink(int $diet)
    {
        $d = $this->ownDiet($diet);

        return $this->ok([
            'diet_id' => $d->id,
            'url' => URL::temporarySignedRoute('diets.pdf.share', now()->addDays(30), ['diet' => $d->id]),
            'expires_in_days' => 30,
        ]);
    }

    private function callDietAi(DietAiService $dietAi, User $s, array $anamnesis, ?string $goal, mixed $kcal, ?string $notes, ?array $weekdays = null): array
    {
        $anamnesis = $this->normalizeAnamnesis($anamnesis);
        $goal = trim((string) $goal) !== '' ? trim((string) $goal) : ($anamnesis['main_goal'] ?: null);
        if ($kcal === null && is_numeric($anamnesis['kcal_day'] ?? null)) {
            $kcal = (float) $anamnesis['kcal_day'];
        }
        $latest = $s->measurements()->latest('date')->latest('id')->first();

        return $dietAi->generateDiet([
            'student_name' => $s->name,
            'age' => $s->birth_date?->age,
            'gender' => $s->gender,
            'goal' => $goal !== null ? $goal . ($notes ? "\nObservacoes do personal: {$notes}" : '') : ($notes ?: null),
            'initial_kcal' => $kcal,
            'weight' => $latest?->weight,
            'height' => $latest?->height,
            'body_fat' => $latest?->body_fat,
            'anamnesis' => $this->hasMeaningfulAnamnesis($anamnesis) ? $anamnesis : null,
            'weekdays_text' => DietPlan::weekdaysPromptText($weekdays),
        ]);
    }

    /** O que o aluno perde se a dieta for excluída. Não grava. */
    public function previewDelete(int $diet)
    {
        $d = $this->deletableDiet($diet)->load('meals.foods', 'student');
        $others = DietPlan::where('student_id', $d->student_id)->whereNotNull('student_id')->where('is_active', true)->where('id', '!=', $d->id)->get();
        $foods = $d->meals->sum(fn ($m) => $m->foods->count());
        $lost = $d->meals->count() . ' ' . ($d->meals->count() === 1 ? 'refeição' : 'refeições') . " e {$foods} " . ($foods === 1 ? 'alimento' : 'alimentos')
            . ', cerca de ' . (int) round(Nutrition::sumMeals($d->meals)['kcal']) . ' kcal, ' . mb_strtolower($d->daysLabel());

        $warnings = ['NÃO dá para desfazer'];
        if ($d->is_active) {
            $empty = array_filter(array_keys(DietPlan::DAYS), fn ($day) => $d->appliesOn($day) && ! DietPlan::forDay($others, $day));
            $warnings[] = 'A dieta está ativa: ela some do app do aluno na hora' . match (true) {
                $others->isEmpty() => ', e ele fica SEM dieta',
                $empty !== [] => ', e ele fica sem dieta em: ' . implode(', ', array_map(fn ($day) => DietPlan::DAYS_LONG[$day], $empty)),
                default => '. Continua ativa: ' . $others->map(fn ($o) => (int) $o->nutritionist_id === (int) Auth::id() ? "\"{$o->name}\"" : 'a de outro profissional')->implode(', '),
            };
        }
        if (array_filter((array) $d->anamnesis) && ! NutritionAnamnesisSubmission::where('professional_id', Auth::id())->where('student_id', $d->student_id)->exists()) {
            $warnings[] = 'As respostas da anamnese guardadas nesta dieta também se perdem';
        }
        $warnings[] = $d->is_active
            ? 'Para só tirar do aluno e poder reativar depois, prefira INATIVAR em vez de excluir'
            : 'Ela já está inativa e o aluno não a vê: pode ficar guardada assim';

        return $this->ok(['title' => "\"{$d->name}\"" . ($d->student ? ", de {$d->student->name}" : ''), 'changes' => ["Apaga a dieta inteira: {$lost}"], 'warnings' => $warnings]);
    }

    public function destroyDiet(int $diet)
    {
        $d = $this->deletableDiet($diet);
        $this->destroy($d); // mesma rotina do painel (alimentos, refeições e dieta)

        return $this->ok(['deleted_diet_id' => $diet, 'name' => $d->name]);
    }

    private function deletableDiet(int $id): DietPlan
    {
        $d = $this->ownDiet($id);
        if ($d->student_id) {
            $this->ownStudent($d->student_id); // aluno desvinculado não pode mais ser alterado
        }

        return $d;
    }

    private function ownDiet(int $id): DietPlan
    {
        $d = DietPlan::where('id', $id)->where('nutritionist_id', Auth::id())->first();
        if (!$d) {
            abort(response()->json(['ok' => false, 'error' => 'diet_not_found', 'message' => 'Dieta não encontrada.'], 404));
        }

        return $d;
    }

    private function dietPayload(DietPlan $d): array
    {
        return [
            'id' => $d->id,
            'student_id' => $d->student_id,
            'name' => $d->name,
            'goal' => $d->goal,
            'is_active' => (bool) $d->is_active,
            'weekdays' => $d->days() ?: null,
            'days_label' => $d->daysLabel(),
            'total_kcal' => (int) round(Nutrition::sumMeals($d->meals)['kcal']),
            'meals' => $d->meals->sortBy('order')->values()->map(fn ($m) => [
                'meal_id' => $m->id,
                'name' => $m->name,
                'time' => $m->time?->format('H:i'), // sem isto o JSON sai em UTC, 3 h adiantado
                'foods' => $m->foods->map(fn ($f) => $f->only(['id', 'name', 'quantity', 'calories', 'protein', 'carbs', 'fat', 'observation']))->values(),
            ])->values(),
        ];
    }
}
