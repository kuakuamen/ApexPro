<?php

namespace App\Http\Controllers\Assistant;

use App\Models\Exercise;
use App\Models\PersonalVideo;
use App\Models\WorkoutDay;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use App\Support\LoadProgress;
use App\Support\SetPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Mudança pontual no treino que o aluno já tem, pelo assessor (sem IA e sem criar outro treino). Tudo ou nada.
 * O exercício alterado continua sendo o mesmo registro: o que o aluno anotou nele (workout_logs) não se perde.
 * Remover ou trocar exercício apaga as anotações dele (o banco apaga junto); a prévia avisa antes do "sim".
 */
class WorkoutEditController extends AiTrainingController
{
    private const FIELDS = ['sets', 'reps', 'load', 'rest_time', 'observation', 'exercise_type'];
    private const LABELS = ['sets' => 'séries', 'reps' => 'repetições', 'load' => 'carga', 'rest_time' => 'descanso', 'observation' => 'observação', 'exercise_type' => 'tipo'];
    private const DAY_ACTIONS = 'add_exercise,rename_day,remove_day,reorder_exercises';
    private const EXERCISE_ACTIONS = 'update_exercise,swap_exercise,remove_exercise,move_exercise,unpair_exercise';

    /** @var string[] o que muda, em português */
    private array $lines = [];
    /** @var string[] o que se perde */
    private array $warnings = [];
    /** @var string[] exercícios fora do catálogo (sem vídeo) */
    private array $custom = [];
    /** @var array<int, true> dias mexidos */
    private array $touched = [];
    private ?array $ownVideos = null;

    /** PATCH workouts/{workout} */
    public function editWorkout(Request $request, int $workout)
    {
        [$w, $v] = $this->input($request, $workout);
        DB::transaction(fn () => $this->apply($w->id, $v));

        return $this->ok($this->report() + ['workout_id' => $w->id, 'workout' => $this->workoutPayload($w->fresh('days.exercises'))]);
    }

    /** POST workouts/{workout}/edit-preview: faz a mudança, monta o resumo e desfaz. Nada fica gravado. */
    public function previewEdit(Request $request, int $workout)
    {
        [$w, $v] = $this->input($request, $workout);
        DB::beginTransaction();
        try {
            $this->apply($w->id, $v);
        } finally {
            DB::rollBack();
        }

        return $this->ok($this->report() + ['workout_id' => $w->id, 'workout_name' => $w->name, 'student' => $w->student?->name]);
    }

    private function report(): array
    {
        return [
            'changes' => $this->lines,
            'warnings' => $this->warnings,
            'custom_exercises_without_video' => array_values(array_unique($this->custom)),
        ];
    }

    /** @return array{0: WorkoutPlan, 1: array} */
    private function input(Request $request, int $workout): array
    {
        // O Laravel reaproveita o controlador no mesmo processo (chat do painel): cada chamada começa do zero.
        $this->lines = $this->warnings = $this->custom = $this->touched = [];
        $this->ownVideos = null;

        $w = $this->ownWorkout($workout);
        $this->ownStudent($w->student_id); // aluno desvinculado não pode mais ser alterado

        // A IA manda número onde o sistema guarda texto ("sets": 4) e "" para apagar.
        $data = $request->only(['name', 'goal', 'notes', 'changes']);
        array_walk_recursive($data, function (&$x, $k) {
            if (is_string($x)) {
                $x = trim($x) === '' ? null : trim($x);
            } elseif ((is_int($x) || is_float($x)) && in_array($k, ['name', 'sets', 'reps', 'load', 'rest_time'], true)) {
                $x = (string) $x;
            }
        });

        $fields = fn (string $p) => [
            "{$p}.sets" => 'nullable|string|max:20',
            "{$p}.reps" => 'nullable|string|max:60',
            "{$p}.load" => 'nullable|string|max:60',
            "{$p}.rest_time" => 'nullable|string|max:20',
            "{$p}.observation" => 'nullable|string|max:500',
            "{$p}.exercise_type" => 'nullable|in:reps,seconds',
            "{$p}.with_previous" => 'nullable|boolean',
        ];
        $v = validator($data, [
            'name' => 'sometimes|required|string|max:255',
            'goal' => 'sometimes|nullable|string|max:255',
            'notes' => 'sometimes|nullable|string|max:3000',
            'changes' => 'required_without_all:name,goal,notes|array|min:1|max:40',
            'changes.*' => 'array',
            'changes.*.action' => 'required|in:add_day,pair_exercises,' . self::DAY_ACTIONS . ',' . self::EXERCISE_ACTIONS,
            'changes.*.day_id' => 'required_if:changes.*.action,' . self::DAY_ACTIONS . '|integer',
            'changes.*.exercise_id' => 'required_if:changes.*.action,' . self::EXERCISE_ACTIONS . '|integer',
            'changes.*.name' => 'required_if:changes.*.action,add_exercise,swap_exercise,add_day,rename_day|string|max:120',
            'changes.*.position' => 'nullable|integer|min:1|max:60',
            'changes.*.exercise_ids' => 'required_if:changes.*.action,reorder_exercises,pair_exercises|array|min:1|max:60',
            'changes.*.exercise_ids.*' => 'integer|distinct:strict',
            'changes.*.exercises' => 'required_if:changes.*.action,add_day|array|min:1|max:30',
            'changes.*.exercises.*.name' => 'required|string|max:120',
        ] + $fields('changes.*') + $fields('changes.*.exercises.*'))->validate();

        return [$w, $v];
    }

    private function apply(int $id, array $v): void
    {
        $w = WorkoutPlan::lockForUpdate()->findOrFail($id);
        $names = ['name' => 'Nome do treino', 'goal' => 'Objetivo', 'notes' => 'Observações gerais'];
        foreach ($names as $k => $label) {
            if (array_key_exists($k, $v) && $v[$k] !== $w->{$k}) {
                $this->lines[] = "{$label}: " . $this->fromTo($w->{$k}, $v[$k]);
                $w->{$k} = $v[$k];
            }
        }

        foreach ($v['changes'] ?? [] as $c) {
            match ($c['action']) {
                'add_exercise' => $this->addExercise($w, $c),
                'update_exercise' => $this->updateExercise($w, $c),
                'swap_exercise' => $this->swapExercise($w, $c),
                'remove_exercise' => $this->removeExercise($w, $c),
                'move_exercise' => $this->moveExercise($w, $c),
                'reorder_exercises' => $this->reorder($w, $c),
                'pair_exercises' => $this->pair($w, $c),
                'unpair_exercise' => $this->unpair($w, $c),
                'add_day' => $this->addDay($w, $c),
                'rename_day' => $this->renameDay($w, $c),
                'remove_day' => $this->removeDay($w, $c),
            };
        }
        if (! $this->lines) {
            abort($this->fail('nothing_to_change', 'O treino já está assim. Nada a mudar.'));
        }

        $days = $w->days()->withCount('exercises')->get();
        if ($days->isEmpty() || $days->contains('exercises_count', 0)) {
            abort($this->fail('empty_day', 'A mudança deixaria o treino ou um dia sem exercícios. Para tirar o dia inteiro, use remove_day.'));
        }
        foreach ($days->whereIn('id', array_keys($this->touched)) as $day) {
            $this->tidyGroups($day);
        }
        $w->updated_at = now();
        $w->save();
    }

    // ─── Exercícios ─────────────────────────────────────────────────────────

    private function addExercise(WorkoutPlan $w, array $c): void
    {
        $day = $this->day($w, $c['day_id']);
        $ex = $this->createExercise($day, $c);
        $this->place($day, $ex, $c['position'] ?? null);
        $pair = $this->pairWithPrevious($day, $ex, $c);
        $this->lines[] = "{$day->name}: incluir {$this->describe($ex)}{$pair}" . $this->where($day, $ex);
    }

    private function updateExercise(WorkoutPlan $w, array $c): void
    {
        $ex = $this->exercise($w, $c['exercise_id']);
        if (isset($c['name']) && LoadProgress::key($c['name']) !== LoadProgress::key($ex->name)) {
            abort($this->fail('use_swap', "Para pôr outro exercício no lugar de {$ex->name}, use swap_exercise."));
        }
        $bits = [];
        foreach ($this->clean($c) as $k => $new) {
            $old = $ex->{$k};
            if ((string) $old === (string) $new) {
                continue;
            }
            $show = fn ($x) => $k === 'load' ? SetPlan::kg($x) : ($k === 'exercise_type' ? ($x === 'seconds' ? 'segundos' : 'repetições') : $x);
            $bits[] = self::LABELS[$k] . ' ' . $this->fromTo($show($old), $show($new));
            $ex->{$k} = $new;
        }
        if ($bits) {
            $ex->save();
            $this->lines[] = "{$ex->day->name}, {$ex->name}: " . implode(', ', $bits);
        }
    }

    /**
     * Outro exercício no mesmo lugar. É um registro novo: se fosse o mesmo, as cargas do antigo virariam cargas do novo.
     * Séries, repetições e descanso continuam; carga e observação eram do antigo e só ficam se vierem no pedido.
     */
    private function swapExercise(WorkoutPlan $w, array $c): void
    {
        $old = $this->exercise($w, $c['exercise_id']);
        if (LoadProgress::key($c['name']) === LoadProgress::key($old->name)) {
            abort($this->fail('same_exercise', "{$old->name} já é esse exercício. Para mudar séries ou carga, use update_exercise."));
        }
        $day = $old->day;
        $this->warnLoss([$old]);
        $new = $this->createExercise($day, $c + $old->only(['sets', 'reps', 'rest_time', 'exercise_type']));
        $new->update(['order' => $old->order, 'group_key' => $old->group_key]);
        $this->touched[$day->id] = true;
        $this->lines[] = "{$day->name}: trocar {$old->name} por {$this->describe($new)}";
        $old->delete();
    }

    private function removeExercise(WorkoutPlan $w, array $c): void
    {
        $ex = $this->exercise($w, $c['exercise_id']);
        $this->warnLoss([$ex]);
        $this->touched[$ex->workout_day_id] = true;
        $this->lines[] = "{$ex->day->name}: tirar {$ex->name}";
        $ex->delete();
    }

    private function moveExercise(WorkoutPlan $w, array $c): void
    {
        $ex = $this->exercise($w, $c['exercise_id']);
        $from = $ex->day;
        $to = isset($c['day_id']) ? $this->day($w, $c['day_id']) : $from;
        if ($to->is($from) && ! isset($c['position'])) {
            abort($this->fail('missing_position', "Informe a posição nova de {$ex->name} (position) ou o dia (day_id)."));
        }
        $this->touched[$from->id] = true;
        if (! $to->is($from)) {
            $ex->update(['workout_day_id' => $to->id, 'group_key' => null]); // mesmo registro: as cargas vão junto
            $ex->setRelation('day', $to);
        }
        $this->place($to, $ex, $c['position'] ?? null);
        $this->lines[] = "{$from->name}: mover {$ex->name}" . ($to->is($from) ? '' : " para {$to->name}") . $this->where($to, $ex);
    }

    private function reorder(WorkoutPlan $w, array $c): void
    {
        $day = $this->day($w, $c['day_id']);
        $all = $day->exercises()->get()->keyBy('id');
        if (count($c['exercise_ids']) !== $all->count() || $all->except($c['exercise_ids'])->isNotEmpty()) {
            abort($this->fail('bad_order', "Para reordenar {$day->name}, mande os ids de todos os exercícios do dia, uma vez cada."));
        }
        if ($all->keys()->all() === $c['exercise_ids']) {
            return;
        }
        $this->saveOrder(collect($c['exercise_ids'])->map(fn ($id) => $all[$id]));
        $this->touched[$day->id] = true;
        $this->lines[] = "{$day->name}, nova ordem: " . collect($c['exercise_ids'])->map(fn ($id, $i) => ($i + 1) . '. ' . $all[$id]->name)->implode(', ');
    }

    // ─── Conjugado ──────────────────────────────────────────────────────────

    private function pair(WorkoutPlan $w, array $c): void
    {
        $list = collect($c['exercise_ids'])->map(fn ($id) => $this->exercise($w, $id));
        if ($list->count() < 2 || $list->pluck('workout_day_id')->unique()->count() > 1) {
            abort($this->fail('bad_pair', 'Para conjugar, escolha dois ou mais exercícios do mesmo dia.'));
        }
        $day = $list[0]->day;
        $key = Str::lower(Str::random(10));
        $list->each(fn (Exercise $e) => $e->update(['group_key' => $key]));
        // O app mostra juntos só os que estão em sequência: os outros vêm para logo depois do primeiro.
        $rest = $day->exercises()->whereNotIn('id', $list->pluck('id'))->get();
        $before = $rest->filter(fn (Exercise $e) => $e->order < $list[0]->order || ($e->order === $list[0]->order && $e->id < $list[0]->id));
        $this->saveOrder($before->concat($list)->concat($rest->diff($before))->values());
        $this->touched[$day->id] = true;
        $this->lines[] = "{$day->name}: conjugar " . $list->pluck('name')->implode(' + ');
    }

    private function unpair(WorkoutPlan $w, array $c): void
    {
        $ex = $this->exercise($w, $c['exercise_id']);
        if ($ex->group_key) {
            $ex->update(['group_key' => null]);
            $this->touched[$ex->workout_day_id] = true;
            $this->lines[] = "{$ex->day->name}: {$ex->name} deixa de ser conjugado";
        }
    }

    private function pairWithPrevious(WorkoutDay $day, Exercise $ex, array $c): string
    {
        if (empty($c['with_previous'])) {
            return '';
        }
        $list = $day->exercises()->get();
        $i = $list->search(fn (Exercise $e) => $e->id === $ex->id);
        if (! $i) {
            abort($this->fail('bad_pair', "Não há exercício antes de {$ex->name} para conjugar."));
        }
        $prev = $list[$i - 1];
        $key = $prev->group_key ?: Str::lower(Str::random(10));
        $prev->update(['group_key' => $key]);
        $ex->update(['group_key' => $key]);
        $this->touched[$day->id] = true;

        return " (conjugado com {$prev->name})";
    }

    /** Conjugado só vale para 2+ exercícios em sequência; sobra de um grupo desfeito fica sem marca. */
    private function tidyGroups(WorkoutDay $day): void
    {
        $seen = [];
        foreach ($day->exercises()->orderBy('id')->get()->chunkWhile(fn ($e, $k, $chunk) => $e->group_key && $e->group_key === $chunk->last()->group_key) as $run) {
            $key = $run->first()->group_key;
            if (! $key) {
                continue;
            }
            $new = $run->count() < 2 ? null : (isset($seen[$key]) ? Str::lower(Str::random(10)) : $key);
            $seen[$key] = true;
            if ($new !== $key) {
                Exercise::whereKey($run->pluck('id'))->update(['group_key' => $new]);
            }
        }
    }

    // ─── Dias ───────────────────────────────────────────────────────────────

    private function addDay(WorkoutPlan $w, array $c): void
    {
        $day = $w->days()->create(['name' => $c['name'], 'order' => (int) $w->days()->max('order') + 1]);
        $items = [];
        foreach ($c['exercises'] as $i => $e) {
            $ex = $this->createExercise($day, $e);
            $ex->update(['order' => $i]);
            $items[] = $this->describe($ex) . $this->pairWithPrevious($day, $ex, $e);
        }
        $this->touched[$day->id] = true;
        $this->lines[] = "Incluir o dia {$day->name}: " . implode('; ', $items);
    }

    private function renameDay(WorkoutPlan $w, array $c): void
    {
        $day = $this->day($w, $c['day_id']);
        if ($day->name !== $c['name']) {
            $this->lines[] = "Dia {$day->name} passa a se chamar {$c['name']}";
            $day->update(['name' => $c['name']]);
        }
    }

    private function removeDay(WorkoutPlan $w, array $c): void
    {
        $day = $this->day($w, $c['day_id']);
        $list = $day->exercises()->get();
        $this->warnLoss($list->all());
        $this->lines[] = "Tirar o dia {$day->name} inteiro (" . $list->pluck('name')->implode(', ') . ')';
        $day->delete();
    }

    // ─── Auxiliares ─────────────────────────────────────────────────────────

    private function day(WorkoutPlan $w, int $id): WorkoutDay
    {
        return $w->days()->whereKey($id)->first()
            ?? abort($this->fail('day_not_found', 'Dia não encontrado neste treino. Consulte o treino de novo.', 404));
    }

    private function exercise(WorkoutPlan $w, int $id): Exercise
    {
        return Exercise::with('day')->whereKey($id)->whereIn('workout_day_id', $w->days()->reorder()->select('id'))->first()
            ?? abort($this->fail('exercise_not_found', 'Exercício não encontrado neste treino. Consulte o treino de novo.', 404));
    }

    private function createExercise(WorkoutDay $day, array $c): Exercise
    {
        try {
            $r = $this->catalog->resolveCatalogExerciseOrFail($c['name']);
        } catch (\RuntimeException) {
            $r = ['name' => $c['name'], 'media_url' => null];
        }
        $this->ownVideos ??= PersonalVideo::byKeyFor((int) $this->me()->id);
        $video = PersonalVideo::pick($this->ownVideos, $r['name'], $r['media_url']);
        if (! $video) {
            $this->custom[] = $r['name'];
        }

        return $day->exercises()->create($this->clean($c) + [
            'name' => $r['name'],
            'exercise_type' => 'reps',
            'video_url' => $video,
            'order' => (int) $day->exercises()->max('order') + 1,
        ]);
    }

    /** Só os campos que vieram, do jeito que o editor do painel guarda (descanso "60s", carga sem "kg"). */
    private function clean(array $c): array
    {
        $out = array_intersect_key($c, array_flip(self::FIELDS));
        if (isset($out['rest_time']) && ctype_digit($out['rest_time'])) {
            $out['rest_time'] .= 's';
        }
        if (isset($out['load'])) {
            $out['load'] = trim((string) preg_replace('/\s*kg\b/iu', '', $out['load'])) ?: null;
        }
        if (array_key_exists('exercise_type', $out)) {
            $out['exercise_type'] ??= 'reps';
        }

        return $out;
    }

    private function place(WorkoutDay $day, Exercise $ex, ?int $position): void
    {
        $list = $day->exercises()->whereKeyNot($ex->id)->orderBy('id')->get()->values();
        $list->splice($position ? min($position - 1, $list->count()) : $list->count(), 0, [$ex]);
        $this->saveOrder($list);
        $this->touched[$day->id] = true;
    }

    private function saveOrder(iterable $list): void
    {
        foreach ($list as $i => $e) {
            $e->update(['order' => $i]);
        }
    }

    private function where(WorkoutDay $day, Exercise $ex): string
    {
        $list = $day->exercises()->get();
        $i = $list->search(fn (Exercise $e) => $e->id === $ex->id);

        return $i === $list->count() - 1 ? ', no fim' : ', na posição ' . ($i + 1);
    }

    private function describe(Exercise $ex): string
    {
        $bits = SetPlan::summary($ex);
        if ($rest = SetPlan::restLabel($ex->rest_time)) {
            $bits[] = "descanso {$rest}";
        }
        if ($ex->observation) {
            $bits[] = "obs.: {$ex->observation}";
        }

        return $ex->name . ($bits ? ' (' . implode(', ', $bits) . ')' : '');
    }

    private function fromTo(?string $old, ?string $new): string
    {
        return ($old === null || $old === '' ? 'vazio' : $old) . ' → ' . ($new === null || $new === '' ? 'vazio' : $new);
    }

    /** @param Exercise[] $list */
    private function warnLoss(array $list): void
    {
        foreach ($list as $ex) {
            $logs = WorkoutLog::where('exercise_id', $ex->id)->get();
            if ($logs->isEmpty()) {
                continue;
            }
            $days = fn ($c) => $c->map(fn ($l) => $l->date->toDateString())->unique()->count();
            $total = $days($logs);
            $kg = $days($logs->filter(fn ($l) => collect((array) $l->sets_data)->contains(fn ($s) => LoadProgress::kg($s['kg'] ?? null) !== null)));
            $n = fn (int $d) => $d === 1 ? '1 dia' : "{$d} dias";
            $this->warnings[] = "ATENÇÃO: apaga o que o aluno já anotou em {$ex->name} ({$n($total)} de treino" . ($kg ? ", {$n($kg)} com carga" : ', sem carga') . '). Não dá para desfazer.';
        }
    }
}
