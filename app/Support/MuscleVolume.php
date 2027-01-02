<?php

namespace App\Support;

use App\Models\Exercise;
use App\Services\ExerciseCatalogService;
use Illuminate\Support\Collection;

/**
 * Séries e volume do treino por grupamento muscular (cartão na tela do treino do personal).
 * Cada exercício conta uma vez, no músculo principal. O músculo sai do nome do exercício e, quando o nome
 * não diz, do grupo do catálogo. Cardio, alongamento e mobilidade ficam fora da conta.
 */
class MuscleVolume
{
    public const OTHER = 'Outros';
    public const FULL_BODY = 'Corpo todo';

    private const SKIP = '-';

    /**
     * O que aparece primeiro no nome decide ("Rosca direta com desenvolvimento" é bíceps).
     * No mesmo ponto do nome, vale a regra de cima: por isso as específicas vêm antes das gerais.
     */
    private const RULES = [
        [self::SKIP, 'along\w*|mobilidade|liberacao|rolamento|rola\w* de espuma|rolo de espuma|gato( e)? camelo|aquecimento|cardio|esteira|eliptico|bicicleta ergometrica|^bicicleta|\bbike|polichinelo|corrida|(pular )?corda naval|pular corda|marcha estacionaria|skipping|remo ergometro|simulador de escada|escada de agilidade|^caminhada(?! do fazendeiro)'],
        [self::FULL_BODY, 'burpee|caminhada do fazendeiro|levantamento turco|thruster|clean\b|snatch|arranco|arremesso'],
        ['Tríceps', 'triceps|flexao (de bracos? )?(diamante|fechada|para triceps)|paralelas?\b|mergulho|supino (com pegada )?fechad[oa]'],
        ['Panturrilhas', 'panturrilhas?|gemeos|soleo|flexao plantar'],
        ['Antebraços', 'antebracos?|punhos?\b|rosca (inversa|reversa|punho|de punho)|flexao de punho|extensao de punho'],
        ['Posterior de coxa', 'posterior(es)? de coxa|levantamento terra|\bterra\b|stiff|\brdl\b|romeno|bom dia|good morning|(cadeira|mesa) flexora|flexora|rosca femoral|femoral|isquiotibia\w*|flexao (de |dos )?joelhos?|flexao nordica|nordica'],
        ['Adutores', '(cadeira |maquina )?adutor\w*|aducao'],
        ['Glúteos', 'agachamento (\w+ )*(sumo|gluteos?)|gluteos?|rotacao (externa|interna) de quadril|elevacao (pelvica|de quadril)|hip thrust|ponte\b|(cadeira |maquina )?abdutor\w*|abducao(?! horizontal)|coice|extensao de quadril|hiperextensao reversa|elevacao lateral (de|da) pernas?|swing|kettlebell swing'],
        ['Lombar', 'hiperextensao|extensao lombar|extensao (de |da )?(tronco|coluna)|lombar|superman|super homem'],
        ['Quadríceps', 'quadriceps|agachamento|agachar|leg press|legpress|hack\b|afundo|avanco|passada|bulgaro|(cadeira )?extensora|extensao (de |dos )?joelhos?|step up|subida|sissy|sentar e levantar|elevacao de perna estendida'],
        ['Abdômen', 'abdominal|abdominais|abdomen|prancha|dead bug|perdigueiro|bird dog|escalador|mountain climber|rollout|roll out|russian twist|obliquos?|canivete|pallof|\bcore\b|vacuum|elevacao (\w+ )?(de |das )?(pernas?|joelhos?)|flexao lateral'],
        ['Trapézio', 'trapezio|encolhimento'],
        ['Ombros', '(crucifixo|voador|peck deck|pec deck|peck) (inver|rever)\w*|abducao horizontal|face pull|remada (alta|vertical)|(elevacao|levantamento) (lateral|frontal)|desenvolvimento|arnold|militar|push press|overhead press|manguito|rotacao (externa|interna)|flexao pike|ombros?|deltoides?'],
        ['Peitoral', 'supino|crucifixo|cross ?over|voador|pec deck|peck ?deck|peck|pullover|peitoral|peito\b|flexao (de )?bracos?|flexao\b(?! (de|dos|lateral))'],
        ['Costas', 'remada|puxada|puxador|pull ?down|barra fixa|serrote|dorsal|dorsais|costas|pull ?up|chin ?up'],
        ['Bíceps', 'rosca|biceps'],
    ];

    /** Grupo do catálogo => grupamento mostrado, para os nomes que as regras não conhecem. */
    private const CATALOG_GROUPS = [
        'Pernas' => 'Quadríceps',
        'Eretor Lombar' => 'Lombar',
        'Funcional' => self::FULL_BODY,
        'Calistenia' => self::FULL_BODY,
        'Lutas' => self::FULL_BODY,
        'Alongamento' => self::SKIP,
        'Mobilidade' => self::SKIP,
        'Cardio' => self::SKIP,
    ];

    /** @var array<string, string>|null */
    private static ?array $catalog = null;

    /** Grupamento do exercício; null quando ele não conta séries (cardio, alongamento, mobilidade). */
    public static function muscle(string $name): ?string
    {
        $key = LoadProgress::key($name);
        $best = null;
        $bestPos = PHP_INT_MAX;
        foreach (self::RULES as [$muscle, $pattern]) {
            if (preg_match('/\b(?:' . $pattern . ')/', $key, $m, PREG_OFFSET_CAPTURE) && $m[0][1] < $bestPos) {
                $best = $muscle;
                $bestPos = $m[0][1];
            }
        }
        if ($best === null) {
            $group = self::catalog()[$key] ?? null;
            $best = $group === null ? self::OTHER : (self::CATALOG_GROUPS[$group] ?? $group);
        }

        return $best === self::SKIP ? null : $best;
    }

    /**
     * Soma todos os dias do treino, cada dia feito uma vez.
     *
     * @param Collection<int, \App\Models\WorkoutDay> $days
     * @return array{sets:int, reps:int, kg:int, kg_partial:bool, groups:list<array{name:string, sets:int, reps:int, kg:int, pct:int}>, skipped:list<string>}
     */
    public static function forDays(Collection $days): array
    {
        $groups = [];
        $skipped = [];
        $withoutKg = false;
        foreach ($days->flatMap(fn ($day) => $day->exercises) as $ex) {
            $muscle = self::muscle((string) $ex->name);
            if ($muscle === null) {
                $skipped[] = (string) $ex->name;
                continue;
            }
            $sets = (int) $ex->sets;
            if ($sets <= 0) {
                continue;
            }
            [$reps, $kg] = self::repsAndKg($ex);
            $withoutKg = $withoutKg || $kg <= 0;
            $groups[$muscle] ??= ['name' => $muscle, 'sets' => 0, 'reps' => 0.0, 'kg' => 0.0];
            $groups[$muscle]['sets'] += $sets;
            $groups[$muscle]['reps'] += $reps;
            $groups[$muscle]['kg'] += $kg;
        }

        $total = array_sum(array_column($groups, 'sets'));
        // Mais séries primeiro; "Outros" sempre no fim
        uasort($groups, fn ($a, $b) => [$a['name'] === self::OTHER, $b['sets'], $a['name']] <=> [$b['name'] === self::OTHER, $a['sets'], $b['name']]);

        return [
            'sets' => $total,
            'reps' => (int) round(array_sum(array_column($groups, 'reps'))),
            'kg' => (int) round(array_sum(array_column($groups, 'kg'))),
            'kg_partial' => $withoutKg,
            'groups' => array_values(array_map(fn ($g) => [
                'name' => $g['name'],
                'sets' => $g['sets'],
                'reps' => (int) round($g['reps']),
                'kg' => (int) round($g['kg']),
                'pct' => (int) round($g['sets'] / $total * 100),
            ], $groups)),
            'skipped' => array_values(array_unique($skipped)),
        ];
    }

    /** Repetições e kg somados série a série. Tempo ("30 seg", "10 min") e "máx" não viram repetição. */
    private static function repsAndKg(Exercise $ex): array
    {
        $reps = $kg = 0.0;
        if ($ex->isSeconds()) {
            return [$reps, $kg];
        }
        foreach (SetPlan::rows($ex) as $row) {
            $r = self::reps($row['reps']);
            $reps += $r;
            $kg += $r * self::kg($row['load']);
        }

        return [$reps, $kg];
    }

    /** "10" -> 10; faixa "8-10" ou "8 a 10" -> o meio (9); "12 por perna" conta como 12; o resto -> 0. */
    private static function reps(?string $v): float
    {
        $v = trim((string) preg_replace('/\s*((reps?|repeticoes|repetições)\.?)?\s*(((por|em|de|p\/)\s*)?(cada\s*)?(perna|lado|braço|braco)s?|cada|unilateral)?$/iu', '', trim((string) $v)));
        if (! preg_match('/^\d+(\s*(-|–|a|à|até)\s*\d+)*$/iu', $v)) {
            return 0;
        }
        preg_match_all('/\d+/', $v, $m);

        return array_sum($m[0]) / count($m[0]);
    }

    /** Só peso em kg ("30", "30kg", "22,5 kg"). "5 placas" ou "elástico" não entram. */
    private static function kg(?string $v): float
    {
        return preg_match('/^(\d+(?:[.,]\d+)?)\s*(kgs?|quilos?)?$/i', trim((string) $v), $m) ? (float) str_replace(',', '.', $m[1]) : 0;
    }

    /** @return array<string, string> nome do exercício => grupo do catálogo */
    private static function catalog(): array
    {
        if (self::$catalog === null) {
            $file = storage_path('app/' . ExerciseCatalogService::CATALOG_FILE);
            $rows = is_file($file) ? json_decode((string) @file_get_contents($file), true) : null;
            self::$catalog = [];
            foreach (is_array($rows) ? $rows : [] as $row) {
                if (! empty($row['name']) && ! empty($row['group'])) {
                    self::$catalog[LoadProgress::key((string) $row['name'])] = (string) $row['group'];
                }
            }
        }

        return self::$catalog;
    }
}
