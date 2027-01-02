<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DietAiService
{
    protected array $apiKeys = [];

    public function __construct()
    {
        $keys = array_filter([
            config('services.gemini.api_key'),
            config('services.gemini.api_key_2'),
            config('services.gemini.api_key_3'),
        ]);

        if (empty($keys)) {
            Log::error('GEMINI_API_KEY nao esta configurada para DietAiService.');
            return;
        }

        $this->apiKeys = array_values($keys);
    }

    protected function callWithFallback(callable $fn): mixed
    {
        $combinations = [];

        foreach ($this->apiKeys as $key) {
            $combinations[] = ['key' => $key, 'model' => 'gemini-2.5-flash'];
        }

        if (!empty($this->apiKeys)) {
            $lastKey = end($this->apiKeys);
            $combinations[] = ['key' => $lastKey, 'model' => 'gemini-2.5-flash-lite'];
            $combinations[] = ['key' => $lastKey, 'model' => 'gemini-3.1-flash-lite-preview'];
        }

        $lastException = null;

        foreach ($combinations as $combo) {
            try {
                $client = \Gemini::client($combo['key']);
                return $fn($client, $combo['model']);
            } catch (\Throwable $e) {
                $lastException = $e;
                $isRetryable = str_contains($e->getMessage(), 'Quota exceeded')
                    || str_contains($e->getMessage(), 'quota')
                    || str_contains($e->getMessage(), '429')
                    || str_contains($e->getMessage(), 'RESOURCE_EXHAUSTED')
                    || str_contains($e->getMessage(), 'high demand')
                    || str_contains($e->getMessage(), 'temporarily')
                    || str_contains($e->getMessage(), '503');

                if (!$isRetryable) {
                    throw $e;
                }
            }
        }

        if ($lastException) {
            throw $lastException;
        }

        throw new \RuntimeException('Nao foi possivel processar a dieta com IA.');
    }

    public function generateDiet(array $studentData): array
    {
        if (empty($this->apiKeys)) {
            throw new \RuntimeException('Chave API do Gemini nao esta configurada.');
        }

        $goal = trim((string) ($studentData['goal'] ?? ''));
        $initialKcal = $studentData['initial_kcal'] ?? null;
        $studentName = trim((string) ($studentData['student_name'] ?? 'Aluno'));
        $age = $studentData['age'] ?? null;
        $gender = trim((string) ($studentData['gender'] ?? 'Nao informado'));
        $weight = $studentData['weight'] ?? null;
        $height = $studentData['height'] ?? null;
        $bodyFat = $studentData['body_fat'] ?? null;
        $anamnesis = is_array($studentData['anamnesis'] ?? null) ? $studentData['anamnesis'] : [];
        // Aluno sem avaliação (ex.: atendido à distância): usa o que ele respondeu na anamnese.
        $age = $age ?: ($anamnesis['age'] ?? null);
        $weight = $weight ?: ($anamnesis['weight_kg'] ?? null);
        $height = $height ?: ($anamnesis['height_cm'] ?? null);
        if ($gender === '' || $gender === 'Nao informado') {
            $gender = trim((string) ($anamnesis['sex'] ?? '')) ?: 'Nao informado';
        }
        $personalNotes = trim((string) ($studentData['personal_notes'] ?? ''));
        $weekdaysText = trim((string) ($studentData['weekdays_text'] ?? ''));

        $prompt = "Voce e um nutricionista esportivo e deve montar um plano alimentar inicial para um aluno.\n\n" .
            "DADOS DO ALUNO:\n" .
            "- Nome: {$studentName}\n" .
            "- Idade: " . ($age ?: 'Nao informada') . "\n" .
            "- Genero: {$gender}\n" .
            "- Peso (kg): " . ($weight ?: 'Nao informado') . "\n" .
            "- Altura (cm): " . ($height ? ($height < 3 ? $height * 100 : $height) : 'Nao informada') . "\n" .
            "- Percentual de gordura: " . ($bodyFat ?: 'Nao informado') . "\n" .
            "- Objetivo: " . ($goal !== '' ? $goal : 'Plano alimentar geral') . "\n" .
            "- Kcal dia informada pelo personal: " . ($initialKcal ?: 'Nao informado') . "\n" .
            ($weekdaysText !== '' ? "- Dias da semana: {$weekdaysText}\n" : '') . "\n" .
            "ANAMNESE NUTRICIONAL:\n" .
            $this->formatAnamnesisForPrompt($anamnesis) . "\n\n" .
            ($personalNotes !== ''
                ? "RECADO DO PERSONAL (OBRIGATORIO, vale mais que as suas preferencias e que as regras abaixo):\n" .
                  $personalNotes . "\n" .
                  "Siga tudo o que o personal escreveu acima (numero de refeicoes, horarios, alimentos que quer ou nao quer, suplementos, rotina). " .
                  "So nao siga se contrariar uma alergia, restricao ou condicao de saude da anamnese; nesse caso escolha o mais seguro e explique na observation do alimento.\n\n"
                : '') .
            "REGRAS:\n" .
            "0. Considere obrigatoriamente o objetivo, restricoes, alergias, rotina de treino e comportamento alimentar. Ajuste as calorias ao nivel de treino, dias de treino e rotina fora do treino, e os horarios das refeicoes a hora de acordar e dormir, quando informados. Se for gestante ou estiver amamentando, nao proponha deficit calorico.\n" .
            "1. Retorne somente JSON valido, sem markdown.\n" .
            "2. Monte de 4 a 6 refeicoes, a nao ser que o personal tenha pedido outro numero.\n" .
            "3. Em cada refeicao, inclua ao menos 2 alimentos.\n" .
            "4. Para CADA alimento informe calories (kcal, string numerica) e os macros em gramas: protein, carbs, fat (numeros). Use valores da Tabela TACO/IBGE para a quantidade indicada; confira que calories ~= 4*protein + 4*carbs + 9*fat.\n" .
            "5. Campo observation e obrigatorio em TODOS os alimentos, com orientacao objetiva (preparo/consumo/horario). Nao pode ser vazio, null, '-' nem 'opcional'.\n" .
            "6. O plano precisa ser pratico para rotina real.\n" .
            "7. Linguagem e nomes em portugues.\n\n" .
            "ESTRUTURA OBRIGATORIA DO JSON:\n" .
            "{\n" .
            "  \"name\": \"string\",\n" .
            "  \"goal\": \"string\",\n" .
            "  \"daily_kcal_target\": 2200,\n" .
            "  \"meals\": [\n" .
            "    {\n" .
            "      \"name\": \"Cafe da manha\",\n" .
            "      \"time\": \"07:00\",\n" .
            "      \"foods\": [\n" .
            "        {\n" .
            "          \"name\": \"Ovos mexidos\",\n" .
            "          \"quantity\": \"2 unidades\",\n" .
            "          \"calories\": \"140\",\n" .
            "          \"protein\": 12,\n" .
            "          \"carbs\": 1,\n" .
            "          \"fat\": 10,\n" .
            "          \"observation\": \"Consumir 60-90 min antes do treino para energia\"\n" .
            "        }\n" .
            "      ]\n" .
            "    }\n" .
            "  ]\n" .
            "}\n";

        try {
            $response = $this->callWithFallback(
                fn($client, $model) => $client->generativeModel($model)->generateContent($prompt)
            );

            $textResult = trim((string) \App\Support\GeminiText::of($response));
            $textResult = preg_replace('/^```json\s*|\s*```$/', '', $textResult);
            $jsonResult = json_decode($textResult, true);

            if (json_last_error() !== JSON_ERROR_NONE || !is_array($jsonResult)) {
                Log::error('Erro JSON Gemini Diet: ' . substr($textResult, 0, 1000));
                throw new \RuntimeException('A IA retornou uma resposta invalida para dieta.');
            }

            return $this->normalizePayload($jsonResult, $goal, $initialKcal, $studentName);
        } catch (\Throwable $e) {
            Log::error('Erro API Gemini Diet: ' . $e->getMessage());

            if (str_contains($e->getMessage(), 'Quota exceeded') || str_contains($e->getMessage(), '429')) {
                throw new \RuntimeException('Limite da API Gemini atingido. Aguarde alguns instantes e tente novamente.');
            }
            if (str_contains($e->getMessage(), 'high demand') || str_contains($e->getMessage(), 'temporarily')) {
                throw new \RuntimeException('A IA esta com alta demanda no momento. Aguarde alguns instantes e tente novamente.');
            }

            if ($e instanceof \RuntimeException) {
                throw $e;
            }

            throw new \RuntimeException('Nao foi possivel gerar dieta com IA no momento.');
        }
    }

    private function normalizePayload(
        array $payload,
        ?string $fallbackGoal,
        mixed $fallbackKcal,
        string $fallbackStudentName
    ): array
    {
        $goal = trim((string) ($payload['goal'] ?? $fallbackGoal ?? 'Plano alimentar personalizado'));
        if ($goal === '') {
            $goal = 'Plano alimentar personalizado';
        }

        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '' || $this->isSameText($name, $fallbackStudentName)) {
            $name = $this->buildDefaultPlanName($goal, $fallbackStudentName);
        }

        $dailyKcal = $payload['daily_kcal_target'] ?? $payload['initial_kcal'] ?? $fallbackKcal;
        if ($dailyKcal !== null && $dailyKcal !== '') {
            $dailyKcal = (int) round((float) $dailyKcal);
            if ($dailyKcal < 0) {
                $dailyKcal = null;
            }
        } else {
            $dailyKcal = null;
        }

        $rawMeals = is_array($payload['meals'] ?? null) ? $payload['meals'] : [];
        $meals = [];

        foreach ($rawMeals as $index => $meal) {
            if (!is_array($meal)) {
                continue;
            }

            $mealName = trim((string) ($meal['name'] ?? 'Refeicao ' . ($index + 1)));
            if ($mealName === '') {
                $mealName = 'Refeicao ' . ($index + 1);
            }

            $time = trim((string) ($meal['time'] ?? ''));
            if (!preg_match('/^\d{2}:\d{2}$/', $time)) {
                $time = null;
            }

            $rawFoods = is_array($meal['foods'] ?? null) ? $meal['foods'] : [];
            $foods = [];

            foreach ($rawFoods as $food) {
                if (!is_array($food)) {
                    continue;
                }

                $foodName = trim((string) ($food['name'] ?? ''));
                if ($foodName === '') {
                    continue;
                }

                $quantity = trim((string) ($food['quantity'] ?? ''));
                if ($quantity === '') {
                    $quantity = 'Porcao sugerida';
                }

                $numbers = \App\Support\Nutrition::cleanFood($food);
                $calories = (string) ($numbers['calories'] ?? '');
                $observation = trim((string) ($food['observation'] ?? ''));
                if ($observation === '') {
                    $observation = $this->defaultObservationForFood($foodName, $mealName);
                }

                $foods[] = [
                    'name' => $foodName,
                    'quantity' => $quantity,
                    'calories' => $calories,
                    'protein' => $numbers['protein'],
                    'carbs' => $numbers['carbs'],
                    'fat' => $numbers['fat'],
                    'observation' => $observation,
                ];
            }

            if (empty($foods)) {
                $foods[] = [
                    'name' => 'Alimento sugerido',
                    'quantity' => 'Porcao sugerida',
                    'calories' => '',
                    'observation' => '',
                ];
            }

            $meals[] = [
                'name' => $mealName,
                'time' => $time,
                'foods' => $foods,
            ];
        }

        if (empty($meals)) {
            $meals[] = [
                'name' => 'Refeicao 1',
                'time' => null,
                'foods' => [[
                    'name' => 'Alimento sugerido',
                    'quantity' => 'Porcao sugerida',
                    'calories' => '',
                    'observation' => '',
                ]],
            ];
        }

        return [
            'name' => $name,
            'goal' => $goal,
            'daily_kcal_target' => $dailyKcal,
            'meals' => $meals,
        ];
    }

    private function buildDefaultPlanName(string $goal, string $studentName): string
    {
        $goal = trim($goal);
        $studentName = trim($studentName);

        $goalNormalized = Str::lower(Str::ascii($goal));
        if ($goal !== '' && !str_contains($goalNormalized, 'plano alimentar')) {
            return 'Plano alimentar - ' . $goal;
        }

        if ($studentName !== '') {
            return 'Plano alimentar - ' . $studentName;
        }

        return 'Plano alimentar personalizado';
    }

    private function isSameText(string $left, string $right): bool
    {
        $left = trim($left);
        $right = trim($right);

        if ($left === '' || $right === '') {
            return false;
        }

        return Str::lower(Str::ascii($left)) === Str::lower(Str::ascii($right));
    }

    private function formatAnamnesisForPrompt(array $anamnesis): string
    {
        $line = function (string $label, mixed $value): string {
            if (is_array($value)) {
                $value = implode(', ', array_values(array_filter(
                    array_map(static fn($item) => trim((string) $item), $value),
                    static fn($item) => $item !== ''
                )));
            }

            $value = trim((string) $value);
            if ($value === '') {
                $value = 'Nao informado';
            }

            return "- {$label}: {$value}";
        };

        return implode("\n", [
            $line('Objetivo principal', $anamnesis['main_goal'] ?? ''),
            $line('Peso atual (kg)', $anamnesis['weight_kg'] ?? ''),
            $line('Altura (cm)', $anamnesis['height_cm'] ?? ''),
            $line('Peso desejado (kg)', $anamnesis['target_weight_kg'] ?? ''),
            $line('Doencas diagnosticadas', $anamnesis['diagnosed_conditions'] ?? []),
            $line('Outras doencas', $anamnesis['diagnosed_conditions_other'] ?? ''),
            $line('Medicacao continua', $anamnesis['continuous_medication'] ?? ''),
            $line('Restricoes/intolerancias', $anamnesis['food_restrictions'] ?? []),
            $line('Outras restricoes', $anamnesis['food_restrictions_other'] ?? ''),
            $line('Alergias alimentares', $anamnesis['food_allergies'] ?? []),
            $line('Outras alergias', $anamnesis['food_allergies_other'] ?? ''),
            $line('Refeicoes por dia', $anamnesis['meals_per_day'] ?? ''),
            $line('Agua por dia (litros)', $anamnesis['water_liters_per_day'] ?? ''),
            $line('Frequencia de refeicao fora', $anamnesis['eats_out_frequency'] ?? ''),
            $line('Consumo alcoolico', $anamnesis['alcohol_frequency'] ?? ''),
            $line('Alimentos que nao gosta', $anamnesis['disliked_foods'] ?? ''),
            $line('Alimentos favoritos', $anamnesis['favorite_foods'] ?? ''),
            $line('Estilo alimentar', $anamnesis['food_style'] ?? ''),
            $line('Outro estilo alimentar', $anamnesis['food_style_other'] ?? ''),
            $line('Periodo de treino', $anamnesis['training_period'] ?? ''),
            $line('Pre-treino', $anamnesis['pre_workout_meal'] ?? ''),
            $line('Pos-treino', $anamnesis['post_workout_meal'] ?? ''),
            $line('Come por ansiedade/estresse', $anamnesis['emotional_eating'] ?? ''),
            $line('Historico de dieta', $anamnesis['diet_history'] ?? ''),
            $line('Horario com mais fome', $anamnesis['most_hungry_time'] ?? ''),
            $line('Horario com menos fome', $anamnesis['least_hungry_time'] ?? ''),
            $line('Kcal dia alvo', $anamnesis['kcal_day'] ?? ''),
            $line('Medidas informadas pelo aluno', $anamnesis['body_measures'] ?? ''),
            $line('Gestante ou amamentando', $anamnesis['pregnancy'] ?? ''),
            $line('Lesoes ou dores', $anamnesis['injuries'] ?? ''),
            $line('Suplementos que usa', $anamnesis['supplements'] ?? ''),
            $line('Rotina fora do treino', $anamnesis['daily_activity'] ?? ''),
            $line('Acorda as', $anamnesis['wake_time'] ?? ''),
            $line('Dorme as', $anamnesis['sleep_time'] ?? ''),
            $line('O que come em um dia normal', $anamnesis['usual_day_meals'] ?? ''),
            $line('Treina hoje', $anamnesis['trains_now'] ?? ''),
            $line('Nivel de treino', $anamnesis['training_level'] ?? ''),
            $line('Dias de treino por semana', $anamnesis['training_days_per_week'] ?? ''),
            $line('Duracao do treino', $anamnesis['training_duration'] ?? ''),
            $line('Modalidades', $anamnesis['training_types'] ?? []),
            $line('Outra modalidade', $anamnesis['training_types_other'] ?? ''),
            $line('Onde treina', $anamnesis['training_place'] ?? ''),
            $line('Observacoes do aluno', $anamnesis['extra_notes'] ?? ''),
        ]);
    }

    private function defaultObservationForFood(string $foodName, string $mealName): string
    {
        $meal = Str::lower(Str::ascii($mealName));
        $food = trim($foodName);

        if (str_contains($meal, 'pre treino') || str_contains($meal, 'pre-treino')) {
            return "Consumir {$food} 60-90 min antes do treino.";
        }

        if (str_contains($meal, 'pos treino') || str_contains($meal, 'pos-treino')) {
            return "Consumir {$food} ate 1h apos o treino.";
        }

        return "Consumir {$food} na porcao sugerida e manter hidratacao.";
    }
    /**
     * Estima kcal e macros para alimentos informados pelo personal.
     * Entrada: [['name' => 'Arroz branco cozido', 'quantity' => '150 g'], ...]
     * Saída (mesma ordem): [['calories' => '192', 'protein' => 3.8, 'carbs' => 42.0, 'fat' => 0.3], ...]
     */
    public function estimateFoods(array $foods): array
    {
        if (empty($this->apiKeys)) {
            throw new \RuntimeException('Chave API do Gemini nao esta configurada.');
        }

        $lines = [];
        foreach (array_values($foods) as $i => $food) {
            $lines[] = ($i + 1) . '. ' . trim((string) ($food['name'] ?? '')) . ' | quantidade: ' . (trim((string) ($food['quantity'] ?? '')) ?: '1 porcao');
        }

        $prompt = "Voce e um nutricionista. Para cada alimento abaixo, calcule kcal e macros (gramas) para a QUANTIDADE indicada.\n" .
            "Use a Tabela TACO (Brasil) quando existir; senao, a tabela do IBGE ou USDA. Alimento cru x cozido faz diferenca: siga o que estiver escrito (se nao disser, considere o jeito mais comum de consumo no Brasil).\n" .
            "Confira que calories ~= 4*protein + 4*carbs + 9*fat.\n" .
            "Retorne SOMENTE JSON valido, sem markdown, uma lista na MESMA ORDEM, assim:\n" .
            "[{\"calories\": 192, \"protein\": 3.8, \"carbs\": 42.0, \"fat\": 0.3}]\n\n" .
            "ALIMENTOS:\n" . implode("\n", $lines);

        try {
            $response = $this->callWithFallback(
                fn($client, $model) => $client->generativeModel($model)->generateContent($prompt)
            );
            $text = preg_replace('/^```json\s*|\s*```$/', '', trim((string) \App\Support\GeminiText::of($response)));
            $rows = json_decode($text, true);
        } catch (\Throwable $e) {
            Log::error('Erro Gemini estimar alimentos: ' . $e->getMessage());
            throw new \RuntimeException('Nao consegui calcular agora. Tente de novo em alguns segundos.');
        }

        if (!is_array($rows)) {
            Log::error('JSON invalido ao estimar alimentos: ' . substr((string) ($text ?? ''), 0, 500));
            throw new \RuntimeException('Nao consegui calcular agora. Tente de novo em alguns segundos.');
        }

        $out = [];
        foreach (array_values($foods) as $i => $_) {
            $row = is_array($rows[$i] ?? null) ? $rows[$i] : [];
            $out[] = \App\Support\Nutrition::cleanFood($row);
        }

        return $out;
    }
}
