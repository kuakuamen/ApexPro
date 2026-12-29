<?php

namespace App\Services;

use App\Models\Exercise;
use Illuminate\Support\Str;

class ExerciseCatalogService
{
    /** Catálogo dos GIFs reais (gerado por php artisan apex:trocar-gifs), em storage/app. */
    public const CATALOG_FILE = 'exercicios_catalog.json';

    /** Pasta pública dos GIFs reais. */
    public const MEDIA_PATH = '/media/exercicios/';

    /** Nomes usados na academia que são o mesmo exercício do catálogo (imagem conferida uma a uma). */
    private const SAME_EXERCISE = [
        'cadeira adutora' => 'Adutor',
        'prancha abdominal' => 'Prancha',
        'prancha frontal' => 'Prancha',
        'elevacao frontal com anilha' => 'Levantamento frontal com anilha',
        'triceps coice no crossover' => 'Tríceps coice na polia',
        'elevacao lateral no crossover' => 'Elevação lateral polia',
    ];

    private ?array $matchIndex = null;
    private ?array $catalogNames = null;
    private ?array $normalizedMap = null;
    private ?array $mediaMap = null;
    private ?array $mediaNameMap = null;
    private ?array $dbMediaRows = null;

    public function getCatalogNames(): array
    {
        if ($this->catalogNames !== null) {
            return $this->catalogNames;
        }

        $names = [];

        // Prefer DB canonical names when available, fallback to JSON names.
        foreach ($this->getMediaNameMap() as $normalizedName => $jsonName) {
            $canonical = $this->findCanonicalFromDbByNormalizedName($normalizedName);
            $names[] = $canonical !== null ? $canonical : $jsonName;
        }

        // Also include DB entries that already have catalog media.
        foreach ($this->getDbMediaRows() as $row) {
            if (!empty($row['name'])) {
                $names[] = $row['name'];
            }
        }

        $names = array_values(array_unique(array_filter(array_map(
            static fn($n) => trim((string) $n),
            $names
        ))));

        sort($names, SORT_NATURAL | SORT_FLAG_CASE);

        $this->catalogNames = $names;
        return $this->catalogNames;
    }

    public function hasCatalog(): bool
    {
        return !empty($this->getCatalogNames());
    }

    public function buildPromptRestriction(): string
    {
        $names = $this->getCatalogNames();

        if (empty($names)) {
            return 'CATALOGO INDISPONIVEL: sem exercicios com midia valida.';
        }

        $list = implode('; ', $names);

        return 'REGRA OBRIGATORIA DE CATALOGO FECHADO: '
            . 'Voce deve escolher exercicios SOMENTE desta lista oficial. '
            . 'Copie o nome exatamente como aparece na lista oficial (mesma ordem das palavras). '
            . 'Nao invente nomes e nao use sinonimos fora da lista. '
            . "Lista oficial ({$this->count()} exercicios com midia): {$list}.";
    }

    /**
     * Nome do catálogo que é, com segurança, o MESMO exercício. Null quando há dúvida: quem chama mantém o nome
     * escrito pelo personal, sem vídeo. Nunca "o mais parecido": "Rosca direta" já virou "Afundo com rosca direta".
     */
    public function canonicalize(string $name): ?string
    {
        $map = $this->getNormalizedMap();
        $normalized = $this->normalize($name);
        if ($normalized === '' || empty($map)) {
            return null;
        }
        if (isset($map[$normalized])) {
            return $map[$normalized];
        }
        $alias = $this->normalize(self::SAME_EXERCISE[$normalized] ?? '');
        if ($alias !== '' && isset($map[$alias])) {
            return $map[$alias];
        }

        // Mesmas palavras: ignora ordem, plural, "de/com/no" e a marca de versão do catálogo ("(3D)", "(2)", "(variação)").
        $key = $this->matchKey($name);
        if ($key === '') {
            return null;
        }
        $index = $this->getMatchIndex();
        if (isset($index[$key])) {
            return $index[$key];
        }

        // Um erro de digitação em uma palavra só, e só se um único exercício servir.
        $found = [];
        foreach ($index as $candidate => $canonical) {
            if ($this->isTypo($key, (string) $candidate)) {
                $found[] = $canonical;
            }
        }

        return count($found) === 1 ? $found[0] : null;
    }

    public function canonicalizeOrFail(string $name): string
    {
        $canonical = $this->canonicalize($name);
        if ($canonical === null) {
            throw new \RuntimeException("Exercicio fora do catalogo: {$name}");
        }

        return $canonical;
    }

    public function getMediaUrlForName(string $name): ?string
    {
        $canonical = $this->canonicalize($name);
        if ($canonical === null) {
            return null;
        }

        $normalized = $this->normalize($canonical);
        $mediaMap = $this->getMediaMap();

        if (!empty($mediaMap[$normalized])) {
            return $mediaMap[$normalized];
        }

        foreach ($this->getDbMediaRows() as $row) {
            if ($row['normalized_name'] === $normalized && !empty($row['video_url'])) {
                return $row['video_url'];
            }
        }

        return null;
    }

    public function resolveCatalogExerciseOrFail(string $name): array
    {
        $canonical = $this->canonicalizeOrFail($name);
        $mediaUrl = $this->getMediaUrlForName($canonical);

        if (!$mediaUrl) {
            throw new \RuntimeException("Exercicio sem midia mapeada no catalogo: {$canonical}");
        }

        return [
            'name' => $canonical,
            'media_url' => $mediaUrl,
        ];
    }

    /**
     * Always returns a valid catalog exercise when catalog exists.
     * If exact resolution fails, picks the best available fallback.
     */
    public function resolveCatalogExerciseGuaranteed(string $name, ?string $dayContext = null): array
    {
        if (!$this->hasCatalog()) {
            throw new \RuntimeException('Catalogo de exercicios indisponivel para validacao.');
        }

        $name = trim($name);
        if ($name !== '') {
            $canonical = $this->canonicalize($name);
            if ($canonical !== null) {
                $mediaUrl = $this->getMediaUrlForName($canonical);
                if (!empty($mediaUrl)) {
                    return [
                        'name' => $canonical,
                        'media_url' => $mediaUrl,
                    ];
                }
            }
        }

        $fallback = $this->pickBestCatalogFallback($name, (string) $dayContext);
        if ($fallback !== null) {
            return $fallback;
        }

        throw new \RuntimeException('Catalogo sem exercicios com midia valida.');
    }

    public function enforceWorkoutCatalog(array $analysis): array
    {
        if (!$this->hasCatalog()) {
            throw new \RuntimeException('Catalogo de exercicios indisponivel para validacao.');
        }

        $days = data_get($analysis, 'workout_recommendation.days', []);
        if (!is_array($days)) {
            throw new \RuntimeException('Resposta da IA invalida: days ausente.');
        }

        foreach ($days as $dayIndex => $day) {
            $exercises = $day['exercises'] ?? [];
            if (!is_array($exercises)) {
                continue;
            }

            foreach ($exercises as $exerciseIndex => $exercise) {
                $name = trim((string) ($exercise['name'] ?? ''));
                $resolved = $this->resolveCatalogExerciseGuaranteed($name, (string) ($day['name'] ?? ''));
                $analysis['workout_recommendation']['days'][$dayIndex]['exercises'][$exerciseIndex]['name'] = $resolved['name'];
                $analysis['workout_recommendation']['days'][$dayIndex]['exercises'][$exerciseIndex]['video_url'] = $resolved['media_url'];
            }
        }

        return $analysis;
    }

    public function count(): int
    {
        return count($this->getCatalogNames());
    }

    public function getCatalogItems(): array
    {
        $items = [];
        foreach ($this->getCatalogNames() as $name) {
            $mediaUrl = $this->getMediaUrlForName($name);
            if (!$mediaUrl) {
                continue;
            }
            $items[] = [
                'name' => $name,
                'media_url' => $mediaUrl,
            ];
        }

        return $items;
    }

    /**
     * Exercícios do catálogo com o grupo muscular (campo group do catálogo: Peitoral, Costas, Pernas...).
     * @return array<int, array{name:string, media_url:string, group:?string}>
     */
    public function getCatalogItemsWithGroups(): array
    {
        $groups = [];
        $jsonPath = storage_path('app/' . self::CATALOG_FILE);
        $decoded = is_file($jsonPath) ? json_decode((string) @file_get_contents($jsonPath), true) : null;
        foreach (is_array($decoded) ? $decoded : [] as $row) {
            if (! is_array($row) || empty($row['name'])) {
                continue;
            }
            if (! empty($row['group'])) {
                $groups[$this->normalize((string) $row['name'])] = (string) $row['group'];
                continue;
            }
            $parts = explode('/', str_replace('\\', '/', (string) ($row['source_path'] ?? '')));
            if (count($parts) >= 3) {
                $groups[$this->normalize((string) $row['name'])] = $parts[count($parts) - 2];
            }
        }

        return array_map(fn ($item) => $item + ['group' => $groups[$this->normalize($item['name'])] ?? null], $this->getCatalogItems());
    }

    private function getNormalizedMap(): array
    {
        if ($this->normalizedMap !== null) {
            return $this->normalizedMap;
        }

        $map = [];
        foreach ($this->getCatalogNames() as $name) {
            $map[$this->normalize($name)] = $name;
        }

        $this->normalizedMap = $map;
        return $this->normalizedMap;
    }

    private function getMediaMap(): array
    {
        if ($this->mediaMap !== null) {
            return $this->mediaMap;
        }

        $map = [];
        $nameMap = [];
        $jsonPath = storage_path('app/' . self::CATALOG_FILE);

        if (is_file($jsonPath)) {
            $raw = @file_get_contents($jsonPath);
            if ($raw !== false) {
                $decoded = json_decode($raw, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $this->extractMediaMapFromArray($decoded, $map, $nameMap);
                }
            }
        }

        $this->mediaMap = $map;
        $this->mediaNameMap = $nameMap;
        return $this->mediaMap;
    }

    private function getMediaNameMap(): array
    {
        if ($this->mediaNameMap !== null) {
            return $this->mediaNameMap;
        }

        // Ensures both mediaMap and mediaNameMap are initialized.
        $this->getMediaMap();

        return $this->mediaNameMap ?? [];
    }

    private function extractMediaMapFromArray(array $data, array &$map, array &$nameMap): void
    {
        $walker = function ($value) use (&$walker, &$map, &$nameMap) {
            if (!is_array($value)) {
                return;
            }

            $possibleNameKeys = ['name', 'nome', 'title', 'exercise', 'exercise_name', 'slug'];
            $possibleUrlKeys = [
                'gif_url',
                'gifUrl',
                'gif',
                'url',
                'media_url',
                'video_url',
                'local_url',
                'localUrl',
                'local_path',
                'localPath',
                'path',
                'file',
                'media',
            ];

            $candidateName = null;
            foreach ($possibleNameKeys as $key) {
                if (isset($value[$key]) && is_string($value[$key]) && trim($value[$key]) !== '') {
                    $candidateName = trim($value[$key]);
                    break;
                }
            }

            $candidateUrl = null;
            foreach ($possibleUrlKeys as $key) {
                if (isset($value[$key]) && is_string($value[$key]) && trim($value[$key]) !== '') {
                    $candidateUrl = trim($value[$key]);
                    break;
                }
            }

            if ($candidateName && $candidateUrl) {
                $normalizedName = $this->normalize($candidateName);
                $normalizedUrl = $this->normalizeMediaUrl($candidateUrl);
                if ($normalizedName !== '' && $normalizedUrl !== '') {
                    $map[$normalizedName] = $normalizedUrl;
                    if (!isset($nameMap[$normalizedName])) {
                        $nameMap[$normalizedName] = $candidateName;
                    }
                }
            }

            foreach ($value as $item) {
                $walker($item);
            }
        };

        $walker($data);
    }

    private function normalizeMediaUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        if (str_starts_with($url, '//')) {
            return 'https:' . $url;
        }

        if (str_starts_with($url, '/')) {
            $appUrl = rtrim((string) config('app.url'), '/');
            return $appUrl !== '' ? $appUrl . $url : $url;
        }

        return $url;
    }

    private function findCanonicalFromDbByNormalizedName(string $normalizedName): ?string
    {
        foreach ($this->getDbMediaRows() as $row) {
            if ($row['normalized_name'] === $normalizedName) {
                return $row['name'];
            }
        }

        return null;
    }

    private function getDbMediaRows(): array
    {
        if ($this->dbMediaRows !== null) {
            return $this->dbMediaRows;
        }

        $rows = Exercise::query()
            ->whereNotNull('name')
            ->whereNotNull('video_url')
            ->where('video_url', 'like', '%' . self::MEDIA_PATH . '%')
            ->orderByDesc('id')
            ->get(['name', 'video_url']);

        $result = [];
        foreach ($rows as $row) {
            $name = trim((string) $row->name);
            $videoUrl = trim((string) $row->video_url);
            if ($name === '' || $videoUrl === '') {
                continue;
            }
            $result[] = [
                'name' => $name,
                'normalized_name' => $this->normalize($name),
                'video_url' => $videoUrl,
            ];
        }

        $this->dbMediaRows = $result;
        return $this->dbMediaRows;
    }

    /** @return array<string, string> palavras do nome => nome do catálogo (o sem marca de versão ganha) */
    private function getMatchIndex(): array
    {
        if ($this->matchIndex !== null) {
            return $this->matchIndex;
        }

        $names = $this->getCatalogNames();
        usort($names, fn ($a, $b) => [strlen($a), $a] <=> [strlen($b), $b]);
        $this->matchIndex = [];
        foreach ($names as $name) {
            $key = $this->matchKey($name);
            if ($key !== '') {
                $this->matchIndex[$key] ??= $name;
            }
        }

        return $this->matchIndex;
    }

    private function matchKey(string $name): string
    {
        $name = preg_replace('/\((?:3d|\d+|varia[cç][aã]o|v[ií]deo)\)/iu', ' ', $name) ?? $name;
        $tokens = $this->tokenizeForMatch(str_replace('cross over', 'crossover', $this->normalize($name)));
        sort($tokens, SORT_STRING);

        return implode(' ', $tokens);
    }

    /** Diferem em uma letra de uma palavra comprida. Abdução e adução são exercícios opostos: nunca se confundem. */
    private function isTypo(string $a, string $b): bool
    {
        if (abs(strlen($a) - strlen($b)) > 1) {
            return false;
        }
        [$x, $y] = [explode(' ', $a), explode(' ', $b)];
        $onlyA = array_values(array_diff($x, $y));
        $onlyB = array_values(array_diff($y, $x));

        return count($onlyA) === 1 && count($onlyB) === 1 && min(strlen($onlyA[0]), strlen($onlyB[0])) >= 5
            && ctype_alpha($onlyA[0] . $onlyB[0]) && levenshtein($onlyA[0], $onlyB[0]) === 1
            && ! preg_match('/^abdu|^adu/', $onlyA[0]) && ! preg_match('/^abdu|^adu/', $onlyB[0]);
    }

    private function tokenizeForMatch(string $normalized): array
    {
        $stopWords = [
            'a', 'ao', 'aos', 'as',
            'com',
            'da', 'das', 'de', 'do', 'dos',
            'e', 'em',
            'na', 'nas', 'no', 'nos',
            'o', 'os',
            'para', 'por',
            'um', 'uma',
        ];

        $synonyms = [
            'abdutora' => 'abducao',
            'abdutor' => 'abducao',
            'adutora' => 'aducao',
            'adutor' => 'aducao',
            'halteres' => 'halter',
        ];

        $tokens = preg_split('/\s+/', trim($normalized)) ?: [];
        $normalizedTokens = [];

        foreach ($tokens as $token) {
            if ($token === '' || in_array($token, $stopWords, true)) {
                continue;
            }

            if (isset($synonyms[$token])) {
                $token = $synonyms[$token];
            }

            if (strlen($token) > 4 && str_ends_with($token, 's')) {
                $token = substr($token, 0, -1);
            }

            $normalizedTokens[$token] = true;
        }

        return array_keys($normalizedTokens);
    }

    private function normalize(string $text): string
    {
        $text = Str::of($text)->ascii()->lower()->toString();
        $text = preg_replace('/[^a-z0-9]+/i', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;
        return trim($text);
    }

    private function pickBestCatalogFallback(string $rawName, string $dayContext): ?array
    {
        $items = $this->getCatalogItems();
        if (empty($items)) {
            return null;
        }

        $normalizedInput = $this->normalize($rawName);
        $normalizedDay = $this->normalize($dayContext);
        $inputTokens = $this->tokenizeForMatch($normalizedInput);
        $dayTokens = $this->tokenizeForMatch($normalizedDay);

        $bestIndex = null;
        $bestScore = -1.0;
        $bestDistance = PHP_INT_MAX;

        foreach ($items as $index => $item) {
            $candidateNorm = $this->normalize((string) ($item['name'] ?? ''));
            if ($candidateNorm === '') {
                continue;
            }

            $candidateTokens = $this->tokenizeForMatch($candidateNorm);
            $inputOverlap = count(array_intersect($inputTokens, $candidateTokens));
            $dayOverlap = count(array_intersect($dayTokens, $candidateTokens));
            $containsBonus = ($normalizedInput !== '' && (str_contains($candidateNorm, $normalizedInput) || str_contains($normalizedInput, $candidateNorm)))
                ? 1.2
                : 0.0;

            $score = ($inputOverlap * 2.5) + ($dayOverlap * 1.6) + $containsBonus;
            $distance = $normalizedInput !== '' ? levenshtein($normalizedInput, $candidateNorm) : 9999;

            if ($score > $bestScore || ($score === $bestScore && $distance < $bestDistance)) {
                $bestScore = $score;
                $bestDistance = $distance;
                $bestIndex = $index;
            }
        }

        if ($bestIndex !== null && $bestScore > 0) {
            return [
                'name' => (string) $items[$bestIndex]['name'],
                'media_url' => (string) $items[$bestIndex]['media_url'],
            ];
        }

        $seed = $normalizedInput !== '' ? $normalizedInput : ($normalizedDay !== '' ? $normalizedDay : 'catalog');
        $hash = abs((int) crc32($seed));
        $fallbackIndex = $hash % count($items);

        return [
            'name' => (string) $items[$fallbackIndex]['name'],
            'media_url' => (string) $items[$fallbackIndex]['media_url'],
        ];
    }
}
