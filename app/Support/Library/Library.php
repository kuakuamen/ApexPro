<?php

namespace App\Support\Library;

use App\Models\DietPlan;
use App\Models\LibraryTemplate;
use App\Models\User;
use App\Models\WorkoutPlan;
use App\Services\ExerciseCatalogService;
use App\Support\Nutrition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Busca na biblioteca e cria a cópia do modelo para o aluno. */
class Library
{
    /** Modelos do personal (mais novos primeiro). */
    public static function own(string $type, ?User $owner): array
    {
        if (! $owner) {
            return [];
        }

        return LibraryTemplate::where('owner_id', $owner->id)->where('type', $type)->latest('id')->get()
            ->map(fn (LibraryTemplate $t) => $t->toItem())->all();
    }

    /** Modelos do personal + modelos prontos do Apex. */
    public static function items(string $type, ?User $owner = null): array
    {
        return array_merge(self::own($type, $owner), $type === 'dieta' ? DietLibrary::all() : WorkoutLibrary::all());
    }

    public static function find(string $type, string $key, ?User $owner = null): ?array
    {
        if (preg_match('/^meu-(\d+)$/', $key, $m)) {
            $t = $owner ? LibraryTemplate::where('owner_id', $owner->id)->where('type', $type)->find((int) $m[1]) : null;

            return $t?->toItem();
        }

        return $type === 'dieta' ? DietLibrary::find($key) : WorkoutLibrary::find($key);
    }

    /** kcal e macros de um cardápio (usa as kcal do alimento; sem kcal, calcula pelos macros). */
    public static function dietTotals(array $meals): array
    {
        $kcal = 0.0;
        $p = $c = $f = 0.0;
        foreach ($meals as $m) {
            $kcal += self::mealKcal($m['foods'] ?? []);
            foreach ($m['foods'] ?? [] as $food) {
                $p += (float) ($food['protein'] ?? 0);
                $c += (float) ($food['carbs'] ?? 0);
                $f += (float) ($food['fat'] ?? 0);
            }
        }

        return ['kcal' => (int) round($kcal), 'macros' => ['protein' => (int) round($p), 'carbs' => (int) round($c), 'fat' => (int) round($f)]];
    }

    public static function mealKcal(array $foods): float
    {
        $total = 0.0;
        foreach ($foods as $food) {
            $k = Nutrition::number($food['calories'] ?? null);
            if ($k <= 0) {
                $k = Nutrition::kcalFromMacros((float) ($food['protein'] ?? 0), (float) ($food['carbs'] ?? 0), (float) ($food['fat'] ?? 0));
            }
            $total += $k;
        }

        return $total;
    }

    /** Salva um treino (de qualquer aluno do personal) como modelo na Biblioteca. */
    public static function saveWorkout(WorkoutPlan $plan, User $owner, ?string $name = null, array $categories = [], ?string $description = null): LibraryTemplate
    {
        $plan->loadMissing('days.exercises');
        $days = $plan->days->sortBy('order')->values()->map(fn ($d) => [
            'name' => $d->name,
            'exercises' => $d->exercises->sortBy('order')->values()->map(fn ($e) => [
                'name' => $e->name, 'sets' => (string) $e->sets, 'reps' => (string) $e->reps, 'rest_time' => (string) $e->rest_time,
                'observation' => $e->observation, 'load' => $e->load, 'group_key' => $e->group_key,
                'exercise_type' => $e->exercise_type ?: 'reps', 'video_url' => $e->video_url,
            ])->all(),
        ])->filter(fn ($d) => count($d['exercises']) > 0)->values()->all();

        return LibraryTemplate::create([
            'owner_id' => $owner->id, 'type' => 'treino',
            'name' => $name ?: self::withoutStudent($plan->name, $plan->student),
            'goal' => $plan->goal, 'description' => $description,
            'categories' => self::cleanCategories($categories, WorkoutLibrary::CATEGORIES),
            'data' => ['days' => $days] + (filled($plan->notes) ? ['notes' => $plan->notes] : []),
        ]);
    }

    /** Salva uma dieta como modelo na Biblioteca. */
    public static function saveDiet(DietPlan $diet, User $owner, ?string $name = null, array $categories = [], ?string $description = null): LibraryTemplate
    {
        $diet->loadMissing('meals.foods');
        $meals = $diet->meals->sortBy('order')->values()->map(fn ($m) => [
            'name' => $m->name,
            'time' => $m->time?->format('H:i'),
            'foods' => $m->foods->values()->map(fn ($f) => [
                'name' => $f->name, 'quantity' => $f->quantity, 'calories' => $f->calories,
                'protein' => $f->protein, 'carbs' => $f->carbs, 'fat' => $f->fat, 'observation' => $f->observation,
            ])->all(),
        ])->all();

        return LibraryTemplate::create([
            'owner_id' => $owner->id, 'type' => 'dieta',
            'name' => $name ?: self::withoutStudent($diet->name, $diet->student),
            'goal' => $diet->goal, 'description' => $description ?: $diet->description,
            'categories' => self::cleanCategories($categories, DietLibrary::CATEGORIES),
            'data' => ['meals' => $meals],
        ]);
    }

    /** "07:30" ou null. Modelos salvos até 23/12/2026 guardaram "2026-" no lugar da hora, e o MySQL recusa. */
    public static function cleanTime(mixed $time): ?string
    {
        return preg_match('/^([01]?\d|2[0-3]):[0-5]\d/', trim((string) $time), $m) ? str_pad($m[0], 5, '0', STR_PAD_LEFT) : null;
    }

    private static function cleanCategories(array $cats, array $allowed): array
    {
        return array_values(array_intersect(array_unique(array_map('strval', $cats)), array_keys($allowed)));
    }

    /** "Hipertrofia – João" → "Hipertrofia" (o modelo não leva o nome do aluno). */
    private static function withoutStudent(string $name, ?User $student): string
    {
        if (! $student || ! preg_match('/^(.+?)\s*[-–—]\s*([^-–—]+)$/u', $name, $m)) {
            return $name;
        }
        $tail = Str::lower(Str::ascii(trim($m[2])));
        $full = Str::lower(Str::ascii((string) $student->name));
        $first = explode(' ', $full)[0] ?? '';

        return ($tail !== '' && ($tail === $first || str_contains($full, $tail))) ? trim($m[1]) : $name;
    }

    private static function norm(string $s): string
    {
        return trim(preg_replace('/[^a-z0-9 ]+/', ' ', Str::lower(Str::ascii($s))));
    }

    /**
     * Procura pelo que o personal falou ("treino A iniciante", "dieta zero lactose").
     * Devolve os modelos em ordem de semelhança (melhor primeiro), com 'score'.
     */
    public static function search(string $type, string $query, int $limit = 5, ?User $owner = null): array
    {
        $stop = ['de', 'da', 'do', 'para', 'a', 'o', 'e', 'treino', 'treinos', 'dieta', 'dietas', 'biblioteca', 'use', 'usar', 'com', 'na', 'no', 'em', 'modelo', 'plano'];
        $words = array_values(array_filter(explode(' ', self::norm($query)), fn ($w) => $w !== '' && ! in_array($w, $stop, true)));
        $q = implode(' ', $words);

        $scored = [];
        foreach (self::items($type, $owner) as $item) {
            $cats = $type === 'dieta' ? DietLibrary::CATEGORIES : WorkoutLibrary::CATEGORIES;
            $hay = self::norm(implode(' ', array_merge(
                [$item['name'], $item['key'], $item['goal'] ?? ''],
                $item['aliases'] ?? [],
                array_map(fn ($c) => $cats[$c] ?? $c, $item['categories'] ?? [])
            )));
            $score = 0;
            if ($q !== '') {
                foreach ($item['aliases'] ?? [] as $alias) {
                    $a = self::norm($alias);
                    if ($a !== '' && str_contains(' ' . $q . ' ', ' ' . $a . ' ')) {
                        $score += 3 + substr_count($a, ' ');
                    }
                }
                foreach ($words as $w) {
                    if (strlen($w) >= 3 && str_contains($hay, $w)) {
                        $score += 2;
                    } elseif (strlen($w) >= 4 && str_contains($hay, substr($w, 0, -1))) {
                        $score += 1; // plural/variação: "gluteo" x "gluteos"
                    }
                }
            }
            if ($q === '' || $score > 0) {
                $scored[] = $item + ['score' => $score];
            }
        }
        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_slice($scored, 0, $limit);
    }

    /** Resumo curto (lista na tela e no assistente). */
    public static function summary(array $item): array
    {
        $base = [
            'type' => $item['type'], 'key' => $item['key'], 'name' => $item['name'],
            'goal' => $item['goal'] ?? null, 'description' => $item['description'] ?? null,
            'categories' => $item['categories'] ?? [], 'own' => ! empty($item['own']),
        ];
        if ($item['type'] === 'dieta') {
            return $base + ['kcal' => $item['kcal'], 'macros' => $item['macros'], 'meals' => count($item['meals'])];
        }

        return $base + [
            'level' => $item['level'] ?? null, 'frequency' => $item['frequency'] ?? null,
            'days' => array_map(fn ($d) => $d['name'] . ' (' . count($d['exercises']) . ' exercícios)', $item['days']),
        ];
    }

    /** Cria o treino do aluno a partir do modelo. Exercícios do catálogo ganham o GIF/vídeo. */
    public static function applyWorkout(array $tpl, User $student, User $personal, bool $replaceActive = true, ?string $name = null): WorkoutPlan
    {
        $catalog = app(ExerciseCatalogService::class);

        return DB::transaction(function () use ($tpl, $student, $personal, $replaceActive, $name, $catalog) {
            if ($replaceActive) {
                WorkoutPlan::where('student_id', $student->id)->where('is_active', true)->update(['is_active' => false]);
            }
            $plan = WorkoutPlan::create([
                'student_id' => $student->id,
                'personal_id' => $personal->id,
                'name' => $name ?: $tpl['name'],
                'goal' => $tpl['goal'] ?? null,
                'notes' => $tpl['notes'] ?? null,
                'start_date' => now(),
                'is_active' => true,
            ]);
            foreach (array_values($tpl['days']) as $i => $d) {
                $day = $plan->days()->create(['name' => $d['name'], 'order' => $i]);
                foreach (array_values($d['exercises']) as $j => $ex) {
                    $media = $ex['video_url'] ?? null; // modelo salvo pelo personal guarda o vídeo dele
                    if (! $media) {
                        try {
                            $media = $catalog->resolveCatalogExerciseOrFail($ex['name'])['media_url'] ?? null;
                        } catch (\Throwable) {
                            // fora do catálogo: fica sem GIF (o aluno ainda pode ver um vídeo pelo nome)
                        }
                    }
                    $day->exercises()->create([
                        'name' => $ex['name'],
                        'sets' => $ex['sets'],
                        'reps' => $ex['reps'],
                        'exercise_type' => $ex['exercise_type'] ?? 'reps',
                        'load' => $ex['load'] ?? null,
                        'group_key' => $ex['group_key'] ?? null,
                        'rest_time' => $ex['rest_time'],
                        'observation' => $ex['observation'] ?? null,
                        'video_url' => \App\Models\PersonalVideo::pick($ownByKey ??= \App\Models\PersonalVideo::byKeyFor((int) $personal->id), $ex['name'], $media),
                        'order' => $j,
                    ]);
                }
            }

            return $plan;
        });
    }

    /** Cria a dieta do aluno a partir do modelo. */
    public static function applyDiet(array $tpl, User $student, User $professional, bool $replaceActive = true, ?string $name = null): DietPlan
    {
        return DB::transaction(function () use ($tpl, $student, $professional, $replaceActive, $name) {
            if ($replaceActive) {
                DietPlan::where('student_id', $student->id)->where('is_active', true)->update(['is_active' => false]);
            }
            $diet = DietPlan::create([
                'student_id' => $student->id,
                'nutritionist_id' => $professional->id,
                'name' => $name ?: $tpl['name'],
                'goal' => $tpl['goal'] ?? null,
                'description' => $tpl['description'] ?? null,
                'start_date' => now(),
                'is_active' => true,
            ]);
            foreach (array_values($tpl['meals']) as $i => $m) {
                $meal = $diet->meals()->create(['name' => $m['name'], 'time' => self::cleanTime($m['time'] ?? null), 'order' => $i]);
                foreach ($m['foods'] as $f) {
                    $meal->foods()->create(array_merge([
                        'name' => $f['name'],
                        'quantity' => $f['quantity'],
                        'observation' => $f['observation'] ?? null,
                    ], Nutrition::cleanFood($f)));
                }
            }

            return $diet;
        });
    }
}
