<?php

namespace App\Support;

/**
 * Lê o texto da análise postural da IA e transforma em cartões:
 * gravidade, evidências, impacto, prioridade, tipo do desvio (para o boneco) e explicação.
 *
 * A IA escreve cada campo assim:
 * "Severidade: leve. Evidencias visuais: ... Impacto funcional: ... Prioridade de correcao: media."
 */
class PostureReport
{
    public const KEYS = ['lordosis', 'scoliosis', 'shoulders', 'head_position', 'knees', 'feet'];

    private const TITLES = [
        'lordosis' => 'Lordose',
        'scoliosis' => 'Escoliose',
        'shoulders' => 'Ombros',
        'head_position' => 'Cabeça',
        'knees' => 'Joelhos',
        'feet' => 'Pés',
    ];

    private const EXPLAIN = [
        'lordosis' => 'Curvatura da lombar para dentro. Quando aumentada (hiperlordose), o quadril inclina para frente e a lombar fica sobrecarregada.',
        'scoliosis' => 'Desvio lateral da coluna em forma de C ou S, visto de costas. Pode deixar um ombro ou um lado do quadril mais alto.',
        'shoulders' => 'Posição dos ombros. Os desvios mais comuns são ombros projetados para frente ou um ombro mais alto que o outro.',
        'head_position' => 'Posição da cabeça em relação ao tronco. A cabeça projetada para frente aumenta a carga no pescoço e no trapézio.',
        'knees' => 'Alinhamento dos joelhos. Valgo = joelhos para dentro; varo = joelhos para fora; hiperextensão = joelho travado para trás.',
        'feet' => 'Apoio dos pés. Pronação = tornozelo cai para dentro (pé chato); supinação = apoio na borda de fora do pé.',
    ];

    private const LEVELS = ['ausente' => 0, 'leve' => 1, 'moderada' => 2, 'acentuada' => 3];

    /** Cartões na ordem: mais grave primeiro. Só para a análise com fotos. */
    public static function cards(array $analysis): array
    {
        $posture = $analysis['posture_analysis'] ?? [];
        $cards = [];
        foreach (self::KEYS as $i => $key) {
            $text = trim((string) ($posture[$key] ?? ''));
            if ($text === '') {
                continue;
            }
            $cards[] = self::card($key, $text) + ['order' => $i];
        }

        usort($cards, fn ($a, $b) => [$b['level'], $b['priority_level'], $a['order']] <=> [$a['level'], $a['priority_level'], $b['order']]);

        return $cards;
    }

    /** A análise veio no formato de fotos (campos por região)? */
    public static function hasRegions(array $analysis): bool
    {
        $posture = $analysis['posture_analysis'] ?? [];

        return (bool) array_intersect(self::KEYS, array_keys(is_array($posture) ? $posture : []));
    }

    public static function card(string $key, string $text): array
    {
        $plain = self::plain($text);
        $inconclusive = str_contains($plain, 'inconclusivo');

        $level = null;
        if (preg_match('/severidade\s*:?\s*(ausente|leve|moderada|acentuada)/u', $plain, $m)) {
            $level = self::LEVELS[$m[1]];
        } elseif (preg_match('/\b(acentuad|grave|severa)/u', $plain)) {
            $level = 3;
        } elseif (preg_match('/\bmoderad/u', $plain)) {
            $level = 2;
        } elseif (preg_match('/\bleve\b|discret|sutil/u', $plain)) {
            $level = 1;
        } elseif (preg_match('/ausente|nao detectad|sem desvio|normal|neutr|preservad|simetric/u', $plain)) {
            $level = 0;
        }
        $level ??= $inconclusive ? 0 : 1;

        $priority = null;
        if (preg_match('/prioridade[^:]*:\s*(baixa|media|alta)/u', $plain, $m)) {
            $priority = $m[1];
        }

        [$variant, $variantLabel] = self::variant($key, $plain, $level);

        return [
            'key' => $key,
            'title' => self::TITLES[$key],
            'explain' => self::EXPLAIN[$key],
            'level' => $level,
            'severity' => array_search($level, self::LEVELS, true) ?: 'leve',
            'present' => $level > 0 && ! $inconclusive,
            'inconclusive' => $inconclusive,
            'priority' => $priority,
            'priority_level' => ['baixa' => 1, 'media' => 2, 'alta' => 3][$priority] ?? 0,
            'evidence' => self::field($text, 'Evid[eê]ncias? visua(?:is|l)'),
            'impact' => self::field($text, 'Impacto funcional'),
            'raw' => $text,
            'variant' => $variant,
            'variant_label' => $variantLabel,
        ];
    }

    /** Qual desenho mostrar: o tipo do desvio sai das palavras do texto. */
    private static function variant(string $key, string $plain, int $level): array
    {
        if ($level === 0) {
            return ['normal', 'Dentro do esperado'];
        }

        return match ($key) {
            'lordosis' => str_contains($plain, 'retificad') || str_contains($plain, 'hipolordose')
                ? ['flat', 'Lombar retificada']
                : ['hyper', 'Hiperlordose lombar'],
            'scoliosis' => preg_match('/em c\b|formato de c|curva unica|em "c"/u', $plain)
                ? ['c', 'Escoliose em C']
                : ['s', 'Escoliose em S'],
            'shoulders' => preg_match('/assimetr|desnivel|mais alto|mais baix|elevad|deprimid|inclinad/u', $plain)
                && ! preg_match('/anterioriz|protra|protus|enrolad|para frente|a frente|cifo/u', $plain)
                ? ['uneven', 'Ombros desnivelados']
                : ['forward', 'Ombros para frente'],
            'head_position' => preg_match('/inclina|lateral|rotac/u', $plain) && ! preg_match('/anterioriz|para frente|a frente|projetad|protus/u', $plain)
                ? ['tilt', 'Cabeça inclinada']
                : ['forward', 'Cabeça para frente'],
            'knees' => match (true) {
                (bool) preg_match('/hiperextens|recurvat|geno recurvado/u', $plain) => ['hyperext', 'Hiperextensão dos joelhos'],
                (bool) preg_match('/\bvaro\b|varismo|para fora|arquead/u', $plain) && ! preg_match('/valgo/u', $plain) => ['varus', 'Joelhos varos'],
                default => ['valgus', 'Joelhos valgos'],
            },
            'feet' => preg_match('/supina|cavo|borda lateral|para fora/u', $plain) && ! preg_match('/prona|plano|chato/u', $plain)
                ? ['supination', 'Pés supinados']
                : ['pronation', 'Pés pronados'],
            default => ['normal', ''],
        };
    }

    /** Pega o trecho depois de "Rótulo:" até o próximo rótulo conhecido. */
    private static function field(string $text, string $label): ?string
    {
        $next = 'Severidade|Evid[eê]ncias? visua(?:is|l)|Impacto funcional|Prioridade de corre[cç][aã]o|Prov[aá]ve(?:is|l) causas?|Exerc[ií]cios corretivos';
        if (preg_match('/(?:' . $label . ')\s*:\s*(.+?)(?=\s*(?:' . $next . ')\s*:|$)/isu', $text, $m)) {
            $value = trim(rtrim(trim($m[1]), '.'));

            return $value !== '' ? $value . '.' : null;
        }

        return null;
    }

    private static function plain(string $text): string
    {
        $t = mb_strtolower($text);

        return strtr($t, ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c']);
    }

    /** Lista simples a partir de array ou texto separado por vírgula. */
    public static function list($value): array
    {
        if (is_string($value)) {
            $value = explode(',', $value);
        }

        return array_values(array_filter(array_map(fn ($v) => trim((string) $v), is_array($value) ? $value : [])));
    }
}
