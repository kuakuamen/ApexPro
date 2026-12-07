<?php

namespace App\Http\Controllers\Assistant;

use App\Http\Controllers\Assistant\Concerns\AssistantHelpers;
use App\Http\Controllers\DietPlanController;
use App\Models\AssistantDraft;
use App\Models\DietPlan;
use App\Models\NutritionAnamnesisSubmission;
use App\Models\User;
use App\Services\DietAiService;
use App\Support\BrazilPhone;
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
        ], $this->anamnesisRules()));

        $anamnesis = $this->buildStudentAnamnesisSeed($this->me(), $s);
        if (!empty($v['anamnesis'])) {
            $given = array_filter($v['anamnesis'], fn ($x) => $x !== null && $x !== '' && $x !== []);
            $anamnesis = $this->normalizeAnamnesis(array_merge($anamnesis, $given));
        }

        try {
            $result = $this->callDietAi($dietAi, $s, $anamnesis, $v['goal'] ?? null, $v['initial_kcal'] ?? null, $v['notes'] ?? null);
        } catch (\RuntimeException $e) {
            return $this->fail('ai_error', $e->getMessage(), 503);
        }

        $draft = $this->newDraft($s, 'ai_diet', [
            'goal' => $v['goal'] ?? null,
            'initial_kcal' => $v['initial_kcal'] ?? null,
            'notes' => $v['notes'] ?? null,
            'anamnesis' => $anamnesis,
        ], $result);

        return $this->ok([
            'draft_id' => $draft->id,
            'expires_at' => $draft->expires_at->toIso8601String(),
            'diet' => $result,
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
            $result = $this->callDietAi($dietAi, $s, $input['anamnesis'] ?? [], $input['goal'] ?? null, $input['initial_kcal'] ?? null, $notes);
        } catch (\RuntimeException $e) {
            return $this->fail('ai_error', $e->getMessage(), 503);
        }

        $draft->update(['result' => $result, 'expires_at' => now()->addHours((int) config('services.assistant.draft_hours', 48))]);

        return $this->ok(['draft_id' => $draft->id, 'diet' => $result]);
    }

    public function approveDraft(Request $request, AssistantDraft $draft)
    {
        $s = $this->ownStudent($draft->student_id);
        $r = $draft->result;
        $input = $draft->input ?? [];
        $anamnesis = $this->normalizeAnamnesis($input['anamnesis'] ?? []);
        $goal = trim((string) ($r['goal'] ?? $input['goal'] ?? ''));
        $name = trim((string) ($request->input('name') ?: ($r['name'] ?? 'Plano alimentar')));

        if (empty($r['meals'])) {
            return $this->fail('empty_diet', 'O rascunho não tem refeições. Gere novamente.');
        }

        $plan = DB::transaction(function () use ($s, $r, $anamnesis, $goal, $name, $draft) {
            $plan = DietPlan::create([
                'student_id' => $s->id,
                'nutritionist_id' => Auth::id(),
                'name' => mb_substr($name, 0, 255),
                'goal' => $goal !== '' ? $goal : null,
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
                    ], \App\Support\Nutrition::cleanFood($food)));
                }
            }

            $draft->update(['status' => 'approved', 'approved_record_id' => $plan->id]);

            return $plan;
        });

        return $this->ok(['diet_id' => $plan->id, 'diet' => $this->dietPayload($plan->load('meals.foods'))], 201);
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
                'created_at' => $d->created_at?->format('Y-m-d'),
            ]),
        ]);
    }

    public function showDiet(int $diet)
    {
        return $this->ok(['diet' => $this->dietPayload($this->ownDiet($diet)->load('meals.foods'))]);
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

    private function callDietAi(DietAiService $dietAi, User $s, array $anamnesis, ?string $goal, mixed $kcal, ?string $notes): array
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
        ]);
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
            'meals' => $d->meals->sortBy('order')->values()->map(fn ($m) => [
                'name' => $m->name,
                'time' => $m->time,
                'foods' => $m->foods->map(fn ($f) => $f->only(['name', 'quantity', 'calories', 'protein', 'carbs', 'fat', 'observation']))->values(),
            ])->values(),
        ];
    }
}
