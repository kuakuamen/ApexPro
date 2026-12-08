<?php

namespace App\Support;

use App\Models\ScoreEvent;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * "Meu boneco" do app do aluno: um personagem que fica mais forte conforme o aluno treina de verdade.
 * Não tem tabela própria: tudo é calculado dos pontos do ranking (score_events), que já guardam
 * cada treino finalizado (1 por dia) e a resposta da dieta do dia. Não usa IA.
 *
 * XP: treino finalizado +20, dieta "segui tudo" +10, "em parte" +4.
 * Forma do corpo: pelo total de treinos (0, 5, 15, 35, 70).
 * Nunca perde o que conquistou: se ficar 5 dias sem treinar, o boneco só aparece "cansado".
 */
class Boneco
{
    public const XP_TREINO = 20;
    public const XP_DIETA = ['tudo' => 10, 'parte' => 4, 'nao' => 0];

    /** Treinos necessários para cada forma (índice 0 a 4). */
    public const STAGES = [
        ['min' => 0, 'name' => 'Iniciante'],
        ['min' => 5, 'name' => 'Em forma'],
        ['min' => 15, 'name' => 'Definido'],
        ['min' => 35, 'name' => 'Forte'],
        ['min' => 70, 'name' => 'Atleta'],
    ];

    /** Dias sem treinar para o boneco ficar "cansado". */
    public const TIRED_AFTER_DAYS = 5;

    /** Treinos em 30 dias que valem 100% de constância (3 por semana). */
    public const CONSTANCY_TARGET = 12;

    /** XP total para chegar ao nível $n (nível 1 = 0, 2 = 50, 3 = 150, 4 = 300...). */
    public static function xpForLevel(int $n): int
    {
        return 25 * $n * ($n - 1);
    }

    public static function levelFor(int $xp): int
    {
        $n = 1;
        while (self::xpForLevel($n + 1) <= $xp) {
            $n++;
        }

        return $n;
    }

    public static function stageFor(int $treinos): int
    {
        $s = 0;
        foreach (self::STAGES as $i => $st) {
            if ($treinos >= $st['min']) {
                $s = $i;
            }
        }

        return $s;
    }

    /** 'f', 'm' ou null (sem sexo definido no cadastro). */
    public static function genderOf(User $u): ?string
    {
        $g = mb_strtolower(trim((string) $u->gender));

        return match ($g) {
            'f', 'feminino' => 'f',
            'm', 'masculino' => 'm',
            default => null,
        };
    }

    /** Tudo o que a tela do boneco precisa. */
    public static function stats(User $u, ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $events = ScoreEvent::where('student_id', $u->id)->get(['type', 'date', 'detail']);
        $treinoDates = $events->where('type', 'treino')->pluck('date')->filter();
        $dietas = $events->where('type', 'dieta')->pluck('detail');

        $treinos = $treinoDates->count();
        $tudo = $dietas->filter(fn ($d) => $d === 'tudo')->count();
        $parte = $dietas->filter(fn ($d) => $d === 'parte')->count();
        $xp = $treinos * self::XP_TREINO + $tudo * self::XP_DIETA['tudo'] + $parte * self::XP_DIETA['parte'];

        $level = self::levelFor($xp);
        $lvStart = self::xpForLevel($level);
        $lvNext = self::xpForLevel($level + 1);

        $stage = self::stageFor($treinos);
        $next = self::STAGES[$stage + 1] ?? null;
        $cur = self::STAGES[$stage];

        $last = $treinoDates->max();
        $daysIdle = $last ? (int) Carbon::parse($last)->startOfDay()->diffInDays($now->copy()->startOfDay()) : null;
        $treinos30 = $treinoDates->filter(fn ($d) => Carbon::parse($d)->gte($now->copy()->subDays(29)->startOfDay()))->count();

        $achievements = [
            ['Primeiro treino', 'Finalize seu primeiro treino', $treinos >= 1],
            ['10 treinos', 'Finalize 10 treinos', $treinos >= 10],
            ['25 treinos', 'Finalize 25 treinos', $treinos >= 25],
            ['50 treinos', 'Finalize 50 treinos', $treinos >= 50],
            ['100 treinos', 'Finalize 100 treinos', $treinos >= 100],
            ['Dieta em dia', '7 dias seguindo a dieta toda', $tudo >= 7],
            ['Nível 5', 'Chegue ao nível 5', $level >= 5],
            ['Nível 10', 'Chegue ao nível 10', $level >= 10],
        ];

        return [
            'gender' => self::genderOf($u),
            'name' => strtok(trim($u->name), ' ') ?: 'Aluno',
            'xp' => $xp,
            'level' => $level,
            'level_pct' => $lvNext > $lvStart ? (int) floor(($xp - $lvStart) * 100 / ($lvNext - $lvStart)) : 100,
            'xp_to_next' => $lvNext - $xp,
            'treinos' => $treinos,
            'dieta_tudo' => $tudo,
            'dieta_parte' => $parte,
            'stage' => $stage,
            'stage_name' => $cur['name'],
            'next_stage_name' => $next['name'] ?? null,
            'treinos_to_next' => $next ? $next['min'] - $treinos : 0,
            'stage_pct' => $next ? (int) floor(($treinos - $cur['min']) * 100 / ($next['min'] - $cur['min'])) : 100,
            'constancy' => min(100, (int) round($treinos30 * 100 / self::CONSTANCY_TARGET)),
            'treinos_30' => $treinos30,
            'days_idle' => $daysIdle,
            'tired' => $daysIdle !== null && $daysIdle >= self::TIRED_AFTER_DAYS,
            'achievements' => $achievements,
        ];
    }

    /**
     * Estilo do boneco: "img" (imagens prontas de 4 lados, public/boneco-img), "anime" (VRoid, public/boneco-anime)
     * ou "classic" (3D anterior, public/boneco3d).
     */
    public const STYLE = 'img';

    /** Personagens prontos (estilo img), por sexo: [código, descrição]. O aluno escolhe o que mais parece com ele. */
    public const CHARACTERS = [
        'f' => [['f', 'Pele clara, cabelo castanho'], ['f2', 'Pele morena, cabelo cacheado'], ['f3', 'Pele negra, cabelo black']],
        'm' => [['m', 'Pele morena, cabelo crespo'], ['m2', 'Pele clara, cabelo liso'], ['m3', 'Pele negra, barba']],
    ];

    /** @return array<int, array{0: string, 1: string}> */
    public static function characters(string $gender): array
    {
        return self::CHARACTERS[$gender === 'f' ? 'f' : 'm'];
    }

    /** Personagem escolhido (ou o primeiro do sexo). */
    public static function character(User $u, string $gender): string
    {
        $c = $u->boneco_look['character'] ?? null;

        return in_array($c, array_column(self::characters($gender), 0), true) ? $c : self::characters($gender)[0][0];
    }

    /** Corpo das imagens (1 = seco ... 5 = obeso) pelo nível de gordura da avaliação; sem avaliação, 2. */
    public static function bodyLevel(?float $fat): int
    {
        if ($fat === null) {
            return 2;
        }
        foreach ([[0.12, 1], [0.3, 2], [0.5, 3], [0.75, 4]] as [$max, $lv]) {
            if ($fat < $max) {
                return $lv;
            }
        }

        return 5;
    }

    /** Músculo das imagens pela forma dos treinos: A (Iniciante, Em forma), B (Definido), C (Forte, Atleta). */
    public static function muscleLevel(int $stage): string
    {
        return $stage <= 1 ? 'A' : ($stage === 2 ? 'B' : 'C');
    }

    /** Cortes de cabelo de cada estilo, por sexo: [valor, nome na tela]. */
    public const HAIR_OPTIONS = [
        'anime' => [
            'f' => [['hair_ponytail', 'Rabo de cavalo'], ['hair_bob', 'Chanel'], ['hair_short', 'Curto'], ['hair_twintail', 'Maria-chiquinha'], ['none', 'Raspado']],
            'm' => [['hair_messy', 'Espetado'], ['none', 'Raspado']],
        ],
        'classic' => [
            'f' => [['hair_long', 'Longo'], ['hair_buns', 'Coques'], ['hair_simpleparted', 'Curto'], ['hair_buzzedfemale', 'Raspado'], ['none', 'Sem cabelo']],
            'm' => [['hair_simpleparted', 'Social'], ['hair_buzzed', 'Raspado'], ['hair_long', 'Longo'], ['hair_buns', 'Coque'], ['none', 'Careca']],
        ],
    ];

    /** Todos os cortes aceitos ao salvar (dos dois estilos, para trocar de estilo sem perder o visual salvo). */
    public const HAIR_STYLES = ['hair_long', 'hair_buns', 'hair_simpleparted', 'hair_buzzed', 'hair_buzzedfemale',
        'hair_ponytail', 'hair_bob', 'hair_short', 'hair_twintail', 'hair_messy', 'none'];

    /** @return array<int, array{0: string, 1: string}> */
    public static function hairOptions(string $gender): array
    {
        return (self::HAIR_OPTIONS[self::STYLE] ?? self::HAIR_OPTIONS['anime'])[$gender === 'f' ? 'f' : 'm'];
    }

    /** Script do visualizador 3D do estilo atual. */
    public static function viewerScript(): string
    {
        return match (self::STYLE) {
            'img' => 'resources/js/boneco-img.js',
            'anime' => 'resources/js/boneco-anime.js',
            default => 'resources/js/boneco3d.js',
        };
    }

    /** Boneco usado: o sexo do cadastro ou, se não tiver, o que o aluno escolheu. */
    public static function bonecoGender(User $u): ?string
    {
        $g = self::genderOf($u) ?? ($u->boneco_look["gender"] ?? null);

        return in_array($g, ["f", "m"], true) ? $g : null;
    }

    /** Aparência salva pelo aluno (sem o sexo e sem o liga/desliga). Vazio = visual padrão do boneco. */
    public static function look(User $u): array
    {
        return array_diff_key($u->boneco_look ?? [], ["gender" => 1, "on" => 1]);
    }

    /**
     * O boneco é opcional: o aluno liga ou desliga. Quem nunca escolheu começa desligado,
     * exceto quem já tinha mexido no boneco antes desta opção existir (continua ligado).
     */
    public static function enabled(User $u): bool
    {
        $saved = $u->boneco_look ?? [];

        return array_key_exists("on", $saved) ? (bool) $saved["on"] : $saved !== [];
    }

    /**
     * Quanto de gordura o boneco mostra (0 = seco, 1 = bem acima do peso), pela avaliação física.
     * Usa o % de gordura se a avaliação tiver; senão, o IMC (peso ÷ altura²).
     */
    public static function fatLevel(?float $bodyFat, ?float $bmi, string $gender): ?float
    {
        $clamp = fn (float $v) => round(max(0.0, min(1.0, $v)), 3);
        if ($bodyFat !== null && $bodyFat > 0) {
            return $gender === "f" ? $clamp(($bodyFat - 20) / 25) : $clamp(($bodyFat - 12) / 26);
        }
        if ($bmi !== null && $bmi > 0) {
            return $clamp(($bmi - 21) / 19);
        }

        return null;
    }

    /** Leitura de uma avaliação para o boneco: peso, altura, IMC, % de gordura e o nível de gordura. */
    public static function bodyFrom(\App\Models\BodyMeasurement $m, string $gender): array
    {
        $w = $m->weight ? (float) $m->weight : null;
        $h = $m->height ? (float) $m->height : null;
        if ($h !== null && $h < 3) {
            $h *= 100; // altura salva em metros
        }
        $bmi = ($w && $h) ? round($w / ((($h / 100) ** 2)), 1) : null;
        $bf = $m->body_fat ? (float) $m->body_fat : null;

        return [
            "date" => $m->date ? \Illuminate\Support\Carbon::parse($m->date)->format("d/m/Y") : null,
            "weight" => $w, "height" => $h, "bmi" => $bmi, "body_fat" => $bf,
            "fat" => self::fatLevel($bf, $bmi, $gender),
        ];
    }

    /**
     * Corpo do boneco pela avaliação: a mais recente (agora) e a primeira (para comparar a evolução).
     * Só conta avaliação com peso e altura ou com % de gordura.
     * @return array{now: ?array, first: ?array, count: int}
     */
    public static function body(User $u, string $gender): array
    {
        $list = $u->measurements()->orderBy("date")->orderBy("id")->get()
            ->map(fn ($m) => self::bodyFrom($m, $gender))
            ->filter(fn ($b) => $b["fat"] !== null)->values();

        return [
            "now" => $list->last(),
            "first" => $list->count() > 1 ? $list->first() : null,
            "count" => $list->count(),
        ];
    }
}
