<?php

namespace App\Http\Controllers\Assistant;

use App\Http\Controllers\Assistant\Concerns\AssistantHelpers;
use App\Http\Controllers\Controller;
use App\Support\Library\Library;
use Illuminate\Http\Request;

/**
 * Biblioteca de treinos e dietas prontos pelo WhatsApp.
 * Ex.: "use o treino A iniciante da biblioteca para o Marcos Luiz" → busca o aluno (GET students?q=),
 * depois POST students/{id}/library/apply com type=treino e query="treino A iniciante".
 */
class LibraryController extends Controller
{
    use AssistantHelpers;

    private function type(?string $t): ?string
    {
        $t = mb_strtolower(trim((string) $t));

        return match (true) {
            in_array($t, ['treino', 'treinos', 'workout', 'workouts'], true) => 'treino',
            in_array($t, ['dieta', 'dietas', 'diet', 'diets'], true) => 'dieta',
            default => null,
        };
    }

    /** GET library?type=treino|dieta&q=... */
    public function index(Request $request)
    {
        $type = $this->type($request->query('type'));
        if (! $type) {
            return $this->fail('invalid_type', 'Informe type=treino ou type=dieta.');
        }
        $q = trim((string) $request->query('q', ''));
        $items = $q !== '' ? Library::search($type, $q, 10, $this->me()) : Library::items($type, $this->me());

        return $this->ok(['type' => $type, 'items' => array_map(fn ($i) => Library::summary($i) + (isset($i['score']) ? ['score' => $i['score']] : []), $items)]);
    }

    /** GET library/{type}/{key}: modelo completo (dias e exercícios, ou refeições e alimentos). */
    public function show(string $type, string $key)
    {
        $t = $this->type($type);
        $item = $t ? Library::find($t, $key, $this->me()) : null;
        if (! $item) {
            return $this->fail('not_found', 'Modelo não encontrado na biblioteca.', 404);
        }
        unset($item['aliases']);

        return $this->ok(['item' => $item]);
    }

    /**
     * POST students/{student}/library/apply
     * { type: treino|dieta, key?: "iniciante-adaptacao-ab", query?: "treino A iniciante", name?: "...", keep_others?: false }
     * Com "query" e sem "key": aplica o melhor resultado só se ele for claramente o melhor; senão devolve as opções.
     */
    public function apply(Request $request, int $student)
    {
        $s = $this->ownStudent($student);
        $v = $request->validate([
            'type' => 'required|string',
            'key' => 'nullable|string|max:100',
            'query' => 'nullable|string|max:255',
            'name' => 'nullable|string|max:255',
            'keep_others' => 'nullable|boolean',
        ]);
        $type = $this->type($v['type']);
        if (! $type) {
            return $this->fail('invalid_type', 'Informe type=treino ou type=dieta.');
        }

        $item = null;
        if (! empty($v['key'])) {
            $item = Library::find($type, $v['key'], $this->me());
            if (! $item) {
                return $this->fail('not_found', 'Modelo não encontrado na biblioteca.', 404);
            }
        } else {
            $found = Library::search($type, (string) ($v['query'] ?? ''), 5, $this->me());
            $top = $found[0] ?? null;
            $second = $found[1] ?? null;
            $clear = $top && $top['score'] > 0 && (! $second || $top['score'] >= $second['score'] + 2);
            if (! $clear) {
                return $this->fail('ambiguous', 'Não consegui ter certeza de qual modelo usar. Pergunte ao personal qual destes.', 409, [
                    'options' => array_map(fn ($i) => ['key' => $i['key'], 'name' => $i['name']], $found ?: Library::items($type, $this->me())),
                ]);
            }
            $item = $top;
        }

        $replace = ! $request->boolean('keep_others');
        if ($type === 'dieta') {
            $diet = Library::applyDiet($item, $s, $this->me(), $replace, $v['name'] ?? null);

            return $this->ok([
                'type' => 'dieta', 'template' => $item['key'], 'diet_id' => $diet->id, 'name' => $diet->name,
                'student' => $s->name, 'kcal' => $item['kcal'], 'replaced_active' => $replace,
            ], 201);
        }

        $plan = Library::applyWorkout($item, $s, $this->me(), $replace, $v['name'] ?? null);

        return $this->ok([
            'type' => 'treino', 'template' => $item['key'], 'workout_id' => $plan->id, 'name' => $plan->name,
            'student' => $s->name, 'days' => array_map(fn ($d) => $d['name'], $item['days']), 'replaced_active' => $replace,
        ], 201);
    }
    /** POST workouts/{workout}/library { name?, categories?[], description? }: salva o treino como modelo do personal. */
    public function saveWorkout(Request $request, int $workout)
    {
        $plan = \App\Models\WorkoutPlan::where('personal_id', $this->me()->id)->find($workout);
        if (! $plan) {
            return $this->fail('not_found', 'Treino não encontrado entre os seus.', 404);
        }
        $v = $request->validate(['name' => 'nullable|string|max:255', 'categories' => 'nullable|array', 'description' => 'nullable|string|max:1000']);
        if (! $plan->days()->whereHas('exercises')->exists()) {
            return $this->fail('empty', 'Este treino não tem exercícios para salvar.');
        }
        $t = Library::saveWorkout($plan, $this->me(), $v['name'] ?? null, $v['categories'] ?? [], $v['description'] ?? null);

        return $this->ok(['type' => 'treino', 'key' => 'meu-' . $t->id, 'name' => $t->name], 201);
    }

    /** POST diets/{diet}/library { name?, categories?[], description? }: salva a dieta como modelo do personal. */
    public function saveDiet(Request $request, int $diet)
    {
        $d = \App\Models\DietPlan::where('nutritionist_id', $this->me()->id)->find($diet);
        if (! $d) {
            return $this->fail('not_found', 'Dieta não encontrada entre as suas.', 404);
        }
        $v = $request->validate(['name' => 'nullable|string|max:255', 'categories' => 'nullable|array', 'description' => 'nullable|string|max:1000']);
        if (! $d->meals()->exists()) {
            return $this->fail('empty', 'Esta dieta não tem refeições para salvar.');
        }
        $t = Library::saveDiet($d, $this->me(), $v['name'] ?? null, $v['categories'] ?? [], $v['description'] ?? null);

        return $this->ok(['type' => 'dieta', 'key' => 'meu-' . $t->id, 'name' => $t->name], 201);
    }
}
