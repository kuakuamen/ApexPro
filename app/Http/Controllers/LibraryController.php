<?php

namespace App\Http\Controllers;

use App\Models\DietPlan;
use App\Models\LibraryTemplate;
use App\Models\User;
use App\Models\WorkoutPlan;
use App\Support\Library\DietLibrary;
use App\Support\Library\Library;
use App\Support\Library\WorkoutLibrary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Biblioteca de treinos e dietas prontos (menu "Biblioteca" do personal), com os modelos salvos por ele. */
class LibraryController extends Controller
{
    private function type(string $section): string
    {
        return $section === 'dietas' ? 'dieta' : 'treino';
    }

    private function me(): User
    {
        /** @var User $me */
        $me = Auth::user();

        return $me;
    }

    private function students()
    {
        return $this->me()->students()->where('users.is_active', true)->orderBy('users.name')->get(['users.id', 'users.name']);
    }

    public function index(Request $request, string $section)
    {
        $type = $this->type($section);
        $q = trim((string) $request->query('q', ''));
        $cat = (string) $request->query('categoria', '');
        $cats = $type === 'dieta' ? DietLibrary::CATEGORIES : WorkoutLibrary::CATEGORIES;
        $me = $this->me();

        $items = $q !== '' ? Library::search($type, $q, 60, $me) : Library::items($type, $me);
        if ($cat === 'meus') {
            $items = array_values(array_filter($items, fn ($i) => ! empty($i['own'])));
        } elseif ($cat !== '' && isset($cats[$cat])) {
            $items = array_values(array_filter($items, fn ($i) => in_array($cat, $i['categories'] ?? [], true)));
        }
        $ownCount = LibraryTemplate::where('owner_id', $me->id)->where('type', $type)->count();

        return view('personal.library.index', [
            'section' => $section, 'type' => $type, 'items' => $items, 'categories' => $cats,
            'q' => $q, 'cat' => $cat, 'ownCount' => $ownCount,
            'counts' => [
                'treinos' => count(WorkoutLibrary::all()) + LibraryTemplate::where('owner_id', $me->id)->where('type', 'treino')->count(),
                'dietas' => count(DietLibrary::all()) + LibraryTemplate::where('owner_id', $me->id)->where('type', 'dieta')->count(),
            ],
        ]);
    }

    public function show(string $section, string $key)
    {
        $type = $this->type($section);
        $item = Library::find($type, $key, $this->me()) ?? abort(404);

        return view('personal.library.show', [
            'section' => $section, 'type' => $type, 'item' => $item,
            'categories' => $type === 'dieta' ? DietLibrary::CATEGORIES : WorkoutLibrary::CATEGORIES,
            'students' => $this->students(),
            'preselect' => (int) request()->query('aluno', 0),
        ]);
    }

    public function apply(Request $request, string $section, string $key)
    {
        $type = $this->type($section);
        $me = $this->me();
        $item = Library::find($type, $key, $me) ?? abort(404);

        $v = $request->validate([
            'student_id' => 'required|integer',
            'name' => 'nullable|string|max:255',
            'replace_active' => 'nullable|boolean',
        ]);
        $student = $me->students()->where('users.id', $v['student_id'])->first();
        if (! $student) {
            return back()->withErrors(['student_id' => 'Escolha um dos seus alunos.'])->withInput();
        }
        $replace = $request->boolean('replace_active');

        if ($type === 'dieta') {
            $diet = Library::applyDiet($item, $student, $me, $replace, $v['name'] ?? null);

            return redirect()->route('diets.show', $diet)->with('success', 'Dieta "' . $diet->name . '" criada para ' . $student->name . '. Ajuste as porções se precisar.');
        }

        $plan = Library::applyWorkout($item, $student, $me, $replace, $v['name'] ?? null);

        return redirect()->route('workouts.show', $plan)->with('success', 'Treino "' . $plan->name . '" criado para ' . $student->name . '. Você pode editar quando quiser.');
    }

    private function saveRules(): array
    {
        return [
            'name' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'categories' => 'nullable|array',
            'categories.*' => 'string|max:40',
        ];
    }

    /** "Salvar na biblioteca" a partir de um treino que o personal montou (à mão ou com IA). */
    public function saveWorkout(Request $request, WorkoutPlan $workout)
    {
        abort_unless((int) $workout->personal_id === (int) $this->me()->id, 403);
        $v = $request->validate($this->saveRules());
        if (! $workout->days()->whereHas('exercises')->exists()) {
            return back()->with('error', 'Este treino não tem exercícios para salvar.');
        }
        $t = Library::saveWorkout($workout, $this->me(), $v['name'] ?? null, $v['categories'] ?? [], $v['description'] ?? null);

        return back()->with('success', 'Salvo na Biblioteca como "' . $t->name . '". Agora dá para usar com outros alunos.');
    }

    public function saveDiet(Request $request, DietPlan $diet)
    {
        abort_unless((int) $diet->nutritionist_id === (int) $this->me()->id, 403);
        $v = $request->validate($this->saveRules());
        if (! $diet->meals()->exists()) {
            return back()->with('error', 'Esta dieta não tem refeições para salvar.');
        }
        $t = Library::saveDiet($diet, $this->me(), $v['name'] ?? null, $v['categories'] ?? [], $v['description'] ?? null);

        return back()->with('success', 'Salva na Biblioteca como "' . $t->name . '". Agora dá para usar com outros alunos.');
    }

    /** Excluir um modelo salvo pelo personal (os modelos prontos do Apex não podem ser excluídos). */
    public function destroy(string $section, string $key)
    {
        $type = $this->type($section);
        abort_unless(preg_match('/^meu-(\d+)$/', $key, $m), 404);
        $t = LibraryTemplate::where('owner_id', $this->me()->id)->where('type', $type)->findOrFail((int) $m[1]);
        $t->delete();

        return redirect()->route('personal.library.index', [$section, 'categoria' => 'meus'])->with('success', 'Modelo "' . $t->name . '" excluído da Biblioteca.');
    }
}
