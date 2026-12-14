<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Gemini\Client;
use Gemini\Data\Blob;
use Gemini\Enums\MimeType;
use Gemini\Resources\GenerativeModel;
use Illuminate\Support\Facades\Storage;
use App\Services\ExerciseCatalogService;

class AiAnalysisService
{
    protected $client;
    protected array $apiKeys = [];
    protected ExerciseCatalogService $exerciseCatalog;

    public function __construct(ExerciseCatalogService $exerciseCatalog)
    {
        $this->exerciseCatalog = $exerciseCatalog;
        // Suporte a múltiplas keys para fallback em caso de cota esgotada
        $keys = array_filter([
            config('services.gemini.api_key'),
            config('services.gemini.api_key_2'),
            config('services.gemini.api_key_3'),
        ]);

        if (empty($keys)) {
            Log::error('GEMINI_API_KEY não está configurada no arquivo .env');
            $this->client = null;
        } else {
            $this->apiKeys = array_values($keys);
            Log::info('Cliente Gemini inicializado com sucesso (' . count($this->apiKeys) . ' key(s) disponível(is))');
            $this->client = \Gemini::client($this->apiKeys[0]);
        }
    }

    /**
     * Tenta executar uma chamada Gemini com fallback entre combinações de key+modelo.
     * Ordem de tentativa:
     *   key1 + gemini-2.5-flash
     *   key2 + gemini-2.5-flash
     *   key2 + gemini-2.5-flash-lite
     *   key2 + gemini-3.1-flash-lite-preview
     */
    protected function callWithFallback(callable $fn): mixed
    {
        $combinations = [];

        // Monta combinações: todas as keys com modelo principal
        foreach ($this->apiKeys as $key) {
            $combinations[] = ['key' => $key, 'model' => 'gemini-2.5-flash'];
        }

        // Adiciona modelos alternativos com a última key disponível
        if (!empty($this->apiKeys)) {
            $lastKey = end($this->apiKeys);
            $combinations[] = ['key' => $lastKey, 'model' => 'gemini-2.5-flash-lite'];
            $combinations[] = ['key' => $lastKey, 'model' => 'gemini-3.1-flash-lite-preview'];
        }

        $lastException = null;

        foreach ($combinations as $i => $combo) {
            try {
                $client = \Gemini::client($combo['key']);
                $result = $fn($client, $combo['model']);
                if ($i > 0) {
                    Log::info("Gemini fallback bem-sucedido com combinação #{$i} (model: {$combo['model']})");
                }
                return $result;
            } catch (\Exception $e) {
                $isQuota = str_contains($e->getMessage(), 'Quota exceeded')
                        || str_contains($e->getMessage(), 'quota')
                        || str_contains($e->getMessage(), '429')
                        || str_contains($e->getMessage(), 'RESOURCE_EXHAUSTED')
                        || str_contains($e->getMessage(), 'exceeded your current quota');

                $isHighDemand = str_contains($e->getMessage(), 'high demand')
                             || str_contains($e->getMessage(), 'temporarily')
                             || str_contains($e->getMessage(), '503');

                if (($isQuota || $isHighDemand) && isset($combinations[$i + 1])) {
                    Log::warning("Gemini combo #{$i} (model: {$combo['model']}) falhou — tentando próximo...");
                    $lastException = $e;
                    continue;
                }

                throw $e;
            }
        }

        throw new \RuntimeException('Todos os modelos Gemini disponíveis atingiram o limite. Tente novamente mais tarde.');
    }

    /**
     * Calcula composição corporal com as fórmulas corretas
     * Use este método para substituir qualquer cálculo da IA incorreto
     * 
     * @param float $weight Peso em kg
     * @param int $age Idade em anos
     * @param string $gender Gênero (masculino/feminino)
     * @param array $skinfolds Array de dobras cutâneas
     * @return array com Guedes, Pollock3, Pollock7
     */
    public function calculateCorrectBodyComposition(float $weight, int $age, string $gender, array $skinfolds): array
    {
        return [
            'guedes' => BodyCompositionService::calculateGuedes($weight, $age, $skinfolds),
            'pollock3' => BodyCompositionService::calculatePollock3($weight, $age, $gender, $skinfolds),
            'pollock7' => BodyCompositionService::calculatePollock7($weight, $age, $gender, $skinfolds),
        ];
    }

    /**
     * Envia as imagens para a IA e retorna a análise estruturada + TREINO COMPLETO.
     *
     * @param array $imagePaths Caminhos das imagens (front, side, back)
     * @param array $studentData Dados do aluno (peso, altura, objetivo)
     * @return array
     */
    public function analyzeImages(array $imagePaths, array $studentData, bool $extended = false): array
    {
        Log::info('Iniciando análise com Gemini AI (Postura + Treino):', $imagePaths);

        if (!$this->client) {
            Log::error('GEMINI_API_KEY não está configurada!');
            throw new \RuntimeException('Chave API do Gemini não está configurada.');
        }

        try {
            $parts = [];
            
            // PROMPT ENGENHADO PARA GERAR TREINO ESTRUTURADO
            $anamnese = $studentData['anamnese'] ?? [];
            $anamneseStr = "Historico de Lesoes: " . ($anamnese['injuries'] ?? 'Nenhuma') . '. ' .
                           "Medicamentos: " . ($anamnese['medications'] ?? 'Nenhum') . '. ' .
                           "Cirurgias: " . ($anamnese['surgeries'] ?? 'Nenhuma') . '. ' .
                           "Dores Atuais: " . ($anamnese['pain_points'] ?? 'Nenhuma') . '. ' .
                           "Habitos: " . ($anamnese['habits'] ?? 'Nao informado') . '.';

            $goal = (string) ($studentData['goal'] ?? 'Geral');
            $experience = (string) ($studentData['experience'] ?? 'Iniciante');
            $gender = (string) ($studentData['gender'] ?? 'Nao informado');
            $notes = (string) ($studentData['notes'] ?? '');
            $exerciseRestriction = $this->exerciseCatalog->buildPromptRestriction();

            $prompt = <<<PROMPT
Voce e um Personal Trainer senior, especialista em biomecanica e avaliacao postural.

Analise as fotos do aluno (frontal, lateral, posterior e extras, quando houver) junto com os dados abaixo:
- Objetivo: {$goal}
- Experiencia: {$experience}
- Sexo: {$gender}
- Anamnese: {$anamneseStr}
- Observacoes do personal: {$notes}

OBJETIVO DA RESPOSTA
1) Gerar uma avaliacao postural mais detalhada dos desvios.
2) Gerar um microciclo semanal completo, com foco corretivo e objetivo principal.

CRITERIOS DA ANALISE POSTURAL (SEJA ESPECIFICO)
- Vista frontal: alinhamento de cabeca, assimetria de ombros, obliquidade pelvica, valgo/varo de joelhos, pronacao/supinacao dos pes.
- Vista lateral: anteriorizacao de cabeca, cifose toracica, lordose lombar, anteversao/retroversao pelvica, hiperextensao de joelhos.
- Vista posterior: alinhamento de escapulas, rotacao de tronco, assimetrias de ombros/quadril, possivel desvio lateral da coluna.
- Se a imagem nao permitir conclusao segura, escreva "Inconclusivo pela imagem" e explique em 1 frase curta.

FORMATO OBRIGATORIO PARA CADA CAMPO DE posture_analysis
Cada campo (lordosis, scoliosis, shoulders, head_position, knees, feet) deve vir com:
"Severidade: ausente|leve|moderada|acentuada. Evidencias visuais: ... Impacto funcional: ... Prioridade de correcao: baixa|media|alta."

REGRAS DO TREINO
1. Respeite lesoes, dores e limitacoes da anamnese.
2. Inclua exercicios corretivos especificos para os principais desvios encontrados.
3. Em cada exercicio, use "notes" com orientacao tecnica objetiva (controle, amplitude, respiracao, alinhamento).
4. Use SOMENTE nomes de exercicios em portugues, sem termos em ingles entre parenteses.
5. {$exerciseRestriction}

RISK FACTORS
- Classifique riscos em low/medium/high com frases concretas e clinicamente uteis (ex: "sobrecarga lombar em flexao repetida").
- Nao deixe medium/high vazios quando houver desvio relevante.

RETORNO
Retorne APENAS JSON valido, sem markdown, sem comentario e sem texto fora do JSON.
Use exatamente esta estrutura:
{
  "posture_analysis": {
    "lordosis": "string detalhada no formato obrigatorio",
    "scoliosis": "string detalhada no formato obrigatorio",
    "shoulders": "string detalhada no formato obrigatorio",
    "head_position": "string detalhada no formato obrigatorio",
    "knees": "string detalhada no formato obrigatorio",
    "feet": "string detalhada no formato obrigatorio"
  },
  "suggested_focus": {
    "strengthen": ["musculo ou padrao motor 1", "musculo ou padrao motor 2"],
    "stretch": ["estrutura 1", "estrutura 2"]
  },
  "workout_recommendation": {
    "type": "string",
    "priority": "string",
    "days": [
      {
        "name": "Treino A - ...",
        "exercises": [
          { "name": "Exercicio em portugues", "sets": 4, "reps": "8-10", "rest": 60, "notes": "orientacao tecnica objetiva" }
        ]
      }
    ]
  },
  "risk_factors": {
    "low": ["risco concreto 1"],
    "medium": ["risco concreto 1"],
    "high": ["risco concreto 1"]
  }
}
PROMPT;
            $prompt .= $this->trainingVolumeBlock($studentData);
            $prompt .= $this->medicalDocsBlock($studentData);
            if ($extended) {
                $prompt .= $this->extendedPostureBlock();
            }
            $promptSize = strlen($prompt);
            Log::info("Gemini diagnóstico — prompt_bytes: {$promptSize}, imagens: " . count($imagePaths) . ", caminhos: " . implode(', ', $imagePaths));

            $parts[] = $prompt;

            $totalImageBytes = 0;
            foreach ($imagePaths as $path) {
                if (Storage::disk('private')->exists($path)) {
                    $imageData = Storage::disk('private')->get($path);
                    $mimeType = Storage::disk('private')->mimeType($path);
                    $totalImageBytes += strlen($imageData);
                    Log::info("Gemini imagem — path: {$path}, mime: {$mimeType}, bytes: " . strlen($imageData));
                    
                    // Tenta converter string para Enum MimeType
                    $enumMimeType = MimeType::tryFrom($mimeType);
                    
                    if (!$enumMimeType) {
                        Log::warning("MimeType não suportado pelo Gemini: $mimeType");
                        continue; 
                    }

                    $parts[] = new Blob(mimeType: $enumMimeType, data: base64_encode($imageData));
                }
            }

            if (count($parts) <= 1) {
                Log::warning('Nenhuma imagem válida foi processada para o Gemini.');
                throw new \RuntimeException('Nenhuma imagem válida foi encontrada para análise.');
            }
            $parts = array_merge($parts, $this->medicalDocParts($studentData));


            Log::info("Gemini diagnóstico — total_image_bytes: {$totalImageBytes}, total_parts: " . count($parts));
            Log::info('Enviando requisição para Gemini 2.5-flash com ' . (count($parts) - 1) . ' imagem(ns)');

            $maxAttempts = 3;
            $lastException = null;

            for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
                try {
                    $response = $this->callWithFallback(
                        fn($client, $model) => $client->generativeModel($model)->generateContent($parts)
                    );
                    $textResult = \App\Support\GeminiText::of($response);

                    Log::info("Resposta Gemini recebida (tentativa {$attempt}, primeiros 500 chars): " . substr($textResult, 0, 500));

                    $jsonResult = $this->decodeGeminiJson($textResult);

                    if ($jsonResult !== null) {
                        $jsonResult = $this->exerciseCatalog->enforceWorkoutCatalog($jsonResult);
                        Log::info('Análise Gemini processada com sucesso');
                        return $jsonResult;
                    }

                    Log::error('Erro JSON Gemini: ' . $textResult);
                    throw new \RuntimeException('A IA retornou uma resposta inválida. Tente novamente.');

                } catch (\RuntimeException $e) {
                    throw $e; // Erros de JSON não fazem retry
                } catch (\Exception $e) {
                    $lastException = $e;
                    $isRetryable   = str_contains($e->getMessage(), 'high demand')
                                  || str_contains($e->getMessage(), 'temporarily')
                                  || str_contains($e->getMessage(), '503');

                    if ($isRetryable && $attempt < $maxAttempts) {
                        Log::warning("Gemini alta demanda — tentativa {$attempt}/{$maxAttempts}. Aguardando 4s...");
                        sleep(4);
                        continue;
                    }

                    if (str_contains($e->getMessage(), 'Quota exceeded') || str_contains($e->getMessage(), '429')) {
                        throw new \RuntimeException('Limite da API Gemini atingido. Aguarde alguns instantes e tente novamente.');
                    }
                    if ($isRetryable) {
                        throw new \RuntimeException('A IA está com alta demanda no momento. Aguarde alguns instantes e tente novamente.');
                    }
                    throw new \RuntimeException('Erro ao processar análise com IA: ' . $e->getMessage());
                }
            }

            throw new \RuntimeException('A IA está com alta demanda no momento. Aguarde alguns instantes e tente novamente.');

        } catch (\Exception $e) {
            Log::error('Erro API Gemini: ' . $e->getMessage());
            throw $e instanceof \RuntimeException ? $e : new \RuntimeException('Erro ao processar análise com IA: ' . $e->getMessage());
        }
    }

    /**
     * Refina a análise anterior com feedback do personal.
     */
    public function refineAnalysis(array $previousAnalysis, string $feedback, array $imagePaths, array $studentData): array
    {
        Log::info('Refinando análise com Gemini AI:', ['feedback' => $feedback]);

        if (!$this->client) {
            return $this->getMockData();
        }

        try {
            $parts = [];

            $goal = (string) ($studentData['goal'] ?? '');
            $previousAnalysisJson = json_encode($previousAnalysis, JSON_UNESCAPED_UNICODE);
            $exerciseRestriction = $this->exerciseCatalog->buildPromptRestriction();

            $prompt = <<<PROMPT
Voce e um Personal Trainer senior e especialista em biomecanica.
Voce ja analisou este aluno e gerou um treino. Agora recebeu feedback do personal responsavel.

- Objetivo original: {$goal}
- Analise anterior (JSON): {$previousAnalysisJson}
- Feedback do personal (seguir obrigatoriamente): {$feedback}

TAREFA
1. Reavalie os desvios posturais usando o feedback como fonte de verdade clinica.
2. Ajuste o treino completo (microciclo semanal) para refletir as correcoes solicitadas.
3. Mantenha as mesmas chaves JSON da resposta anterior.
4. Nos campos de posture_analysis, mantenha descricao detalhada no formato:
   "Severidade: ... Evidencias visuais: ... Impacto funcional: ... Prioridade de correcao: ..."
5. {$exerciseRestriction}
6. Se a analise anterior tiver "medical_restrictions", mantenha esse campo e continue respeitando cada restricao medica: nenhum exercicio novo pode contrariar uma delas, e todo exercicio afetado leva em "notes" o limite comecando com "RESTRIÇÃO MÉDICA:". O feedback do personal nao anula restricao medica.

Retorne APENAS o JSON valido atualizado, sem markdown.
PROMPT;

            $parts[] = $prompt;

            foreach ($imagePaths as $path) {
                if ($path && Storage::disk('private')->exists($path)) {
                    $imageData = Storage::disk('private')->get($path);
                    $mimeType = Storage::disk('private')->mimeType($path);
                    $enumMimeType = MimeType::tryFrom($mimeType);

                    if ($enumMimeType) {
                        $parts[] = new Blob(mimeType: $enumMimeType, data: base64_encode($imageData));
                    }
                }
            }

            Log::info('Enviando requisição de refinamento para Gemini');

            $response = $this->callWithFallback(
                fn($client, $model) => $client->generativeModel($model)->generateContent($parts)
            );
            $textResult = \App\Support\GeminiText::of($response);

            Log::info('Resposta de refinamento Gemini recebida (primeiros 500 chars): ' . substr($textResult, 0, 500));

            $jsonResult = $this->decodeGeminiJson($textResult);

            if ($jsonResult !== null) {
                $jsonResult = $this->exerciseCatalog->enforceWorkoutCatalog($jsonResult);
                Log::info('Análise refinada com sucesso');
                return $jsonResult;
            }

            Log::error('Erro JSON Gemini Refine: ' . substr($textResult, 0, 1000));
            throw new \RuntimeException('A IA retornou uma resposta inválida ao refinar. Tente novamente.');

        } catch (\Exception $e) {
            Log::error('Erro API Gemini Refine: ' . $e->getMessage());

            if (str_contains($e->getMessage(), 'Quota exceeded') || str_contains($e->getMessage(), '429')) {
                throw new \RuntimeException('Limite da API Gemini atingido. Aguarde alguns instantes e tente novamente.');
            }
            if (str_contains($e->getMessage(), 'high demand') || str_contains($e->getMessage(), 'temporarily')) {
                throw new \RuntimeException('A IA está com alta demanda no momento. Aguarde alguns instantes e tente novamente.');
            }
            throw new \RuntimeException('Erro ao refinar análise com IA: ' . $e->getMessage());
        }
    }

    private function getMockData(): array
    {
        return [
            'posture_analysis' => [
                'lordosis' => 'Leve hiperlordose (Simulado)',
                'scoliosis' => 'Ausente',
                'shoulders' => 'Ombro D mais baixo',
                'head_position' => 'Anteriorizada',
                'knees' => 'Valgo dinâmico',
                'feet' => 'Planos'
            ],
            'suggested_focus' => [
                'strengthen' => ['Core', 'Glúteo Médio'],
                'stretch' => ['Pitoral', 'Iliopsoas']
            ],
            'workout_recommendation' => [
                'type' => 'Adaptação Anatômica',
                'priority' => 'Estabilidade articular',
                'days' => [
                    [
                        'name' => 'Treino A - Fullbody',
                        'exercises' => [
                            ['name' => 'Agachamento Goblet', 'sets' => 3, 'reps' => '12-15', 'notes' => 'Foco na postura'],
                            ['name' => 'Remada Curvada', 'sets' => 3, 'reps' => '12', 'notes' => 'Contrair escápulas']
                        ]
                    ]
                ]
            ],
            'risk_factors' => [
                'low' => ['Impacto articular'],
                'medium' => [],
                'high' => []
            ]
        ];
    }

    /**
     * Gera treino SEM análise de imagens - apenas com dados do aluno
     */
    public function generateWorkoutWithoutImages(array $studentData): array
    {
        Log::info('Gerando treino sem imagens com Gemini AI');

        if (!$this->client) {
            Log::error('GEMINI_API_KEY não configurada!');
            throw new \RuntimeException('Chave API do Gemini não está configurada.');
        }

        try {
            $anamnese = $studentData['anamnese'] ?? [];
            $anamneseStr = "Histórico de Lesões: " . ($anamnese['injuries'] ?? 'Nenhuma') . ". " .
                           "Medicamentos: " . ($anamnese['medications'] ?? 'Nenhum') . ". " .
                           "Cirurgias: " . ($anamnese['surgeries'] ?? 'Nenhuma') . ". " .
                           "Dores Atuais: " . ($anamnese['pain_points'] ?? 'Nenhuma') . ". " .
                           "Hábitos: " . ($anamnese['habits'] ?? 'Não informado') . ".";

            $prompt = "Você é um Personal Trainer especialista em criação de planos de treino personalizados. 
            
DADOS DO ALUNO:
- Idade: {$studentData['age']} anos
- Gênero: {$studentData['gender']}
- Objetivo: {$studentData['goal']}
- Nível de Experiência: {$studentData['experience']}
- Descrição Física/Postural: {$studentData['description']}
- Contexto Médico: {$anamneseStr}
- Observações Adicionais: {$studentData['notes']}

TAREFA:
Analisando APENAS os dados fornecidos (sem imagens), gere um treino estruturado e personalizado que:
1. Respeite limitações e lesões conhecidas
2. Seja apropriado para o nível de experiência
3. Focalize no objetivo especificado
4. Inclua recomendações de postura e técnica
5. MUITO IMPORTANTE: Use SOMENTE nomes de exercícios em português. NUNCA coloque nomes em inglês entre parênteses ou qualquer termo em inglês no nome dos exercícios. Exemplo CORRETO: Puxada Alta com Barra. Exemplo ERRADO: Puxada Alta (Lat Pulldown) com Barra.
6. {$this->exerciseCatalog->buildPromptRestriction()}

RETORNE UM JSON ESTRUTURADO com:
{
    \"posture_analysis\": {
        \"general_assessment\": \"Descrição geral baseada nos dados fornecidos\",
        \"recommendations\": [\"Recomendação 1\", \"Recomendação 2\"]
    },
    \"suggested_focus\": {
        \"strengthen\": [\"Grupo muscular 1\", \"Grupo muscular 2\"],
        \"stretch\": [\"Estrutura 1\", \"Estrutura 2\"]
    },
    \"workout_recommendation\": {
        \"type\": \"Tipo de treino (ex: Fullbody, Upper/Lower)\",
        \"priority\": \"Prioridade do treino\",
        \"days\": [
            {
                \"name\": \"Treino A\",
                \"exercises\": [
                    {\"name\": \"Exercício\", \"sets\": 3, \"reps\": \"10-12\", \"rest\": 60, \"notes\": \"Notas\"}
                ]
            }
        ]
    },
    \"risk_factors\": {
        \"low\": [],
        \"medium\": [],
        \"high\": []
    }
}

Retorne SOMENTE o JSON, sem markdown ou explicações adicionais.";
            $prompt .= $this->trainingVolumeBlock($studentData);
            $prompt .= $this->medicalDocsBlock($studentData);
            $docParts = $this->medicalDocParts($studentData);

            Log::info('Enviando requisição para Gemini 2.5-flash (sem imagens)');

            $response = $this->callWithFallback(
                fn($client, $model) => $client->generativeModel($model)->generateContent(...array_merge([$prompt], $docParts))
            );
            $textResult = \App\Support\GeminiText::of($response);
            
            Log::info('Resposta Gemini recebida (primeiros 500 chars): ' . substr($textResult, 0, 500));
            
            $jsonResult = $this->decodeGeminiJson($textResult);

            if ($jsonResult !== null) {
                $jsonResult = $this->exerciseCatalog->enforceWorkoutCatalog($jsonResult);
                Log::info('Treino gerado com sucesso pela IA');
                // Normalizar campos que devem ser arrays mas podem vir como string
                foreach (['strengthen', 'stretch'] as $field) {
                    if (isset($jsonResult['suggested_focus'][$field]) && is_string($jsonResult['suggested_focus'][$field])) {
                        $jsonResult['suggested_focus'][$field] = array_map('trim', explode(',', $jsonResult['suggested_focus'][$field]));
                    }
                }
                foreach (['low', 'medium', 'high'] as $level) {
                    if (isset($jsonResult['risk_factors'][$level]) && is_string($jsonResult['risk_factors'][$level])) {
                        $jsonResult['risk_factors'][$level] = array_map('trim', explode(',', $jsonResult['risk_factors'][$level]));
                    }
                }
                return $jsonResult;
            } else {
                Log::error('Erro JSON Gemini (no images): ' . substr($textResult, 0, 1000));
                throw new \RuntimeException('A IA retornou uma resposta inválida. Tente novamente.');
            }

        } catch (\Exception $e) {
            Log::error('Erro API Gemini (no images): ' . $e->getMessage());
            
            if (str_contains($e->getMessage(), 'Quota exceeded') || str_contains($e->getMessage(), '429')) {
                throw new \RuntimeException('Limite da API Gemini atingido. Aguarde alguns instantes e tente novamente.');
            }
            if (str_contains($e->getMessage(), 'high demand') || str_contains($e->getMessage(), 'temporarily')) {
                throw new \RuntimeException('A IA está com alta demanda no momento. Aguarde alguns instantes e tente novamente.');
            }
            throw new \RuntimeException('Erro ao processar análise com IA: ' . $e->getMessage());
        }
    }
    /**
     * Rotina pedida pelo personal: dias por semana, exercícios por dia (WhatsApp),
     * tempo por treino e local (painel). Sem esses campos o prompt fica como antes.
     */
    /** Máximo de exames/laudos enviados à IA e de bytes somados (o pedido ao Gemini tem limite). */
    private const MED_DOCS_MAX = 6;
    private const MED_DOCS_MAX_BYTES = 14 * 1024 * 1024;

    /** Documentos médicos aceitos: os que existem no disco privado, dentro dos limites. */
    private function medicalDocs(array $studentData): array
    {
        $out = [];
        $total = 0;
        foreach (array_slice($studentData['medical_documents'] ?? [], 0, self::MED_DOCS_MAX) as $d) {
            $mime = (string) ($d['mime'] ?? '');
            if (! MimeType::tryFrom($mime) || ! Storage::disk('private')->exists($d['path'] ?? '')) {
                continue;
            }
            $size = (int) Storage::disk('private')->size($d['path']);
            if ($total + $size > self::MED_DOCS_MAX_BYTES) {
                continue;
            }
            $total += $size;
            $out[] = $d;
        }

        return $out;
    }

    /** Texto do prompt que explica os exames e laudos anexados. */
    private function medicalDocsBlock(array $studentData): string
    {
        $docs = $this->medicalDocs($studentData);
        if (! $docs) {
            return '';
        }
        $lines = [];
        foreach ($docs as $i => $d) {
            $lines[] = '- Documento ' . ($i + 1) . ': ' . ($d['kind'] ?? 'Exame') . ' "' . ($d['title'] ?? '') . '"'
                . (! empty($d['date']) ? ' de ' . $d['date'] : '')
                . (! empty($d['notes']) ? '. Anotação do personal: ' . $d['notes'] : '');
        }

        return "\n\nEXAMES, LAUDOS E INDICAÇÕES MÉDICAS DO ALUNO (anexados depois das fotos, na mesma ordem):\n" . implode("\n", $lines) . "\n"
            . "Leia cada documento. Use o que for relevante para o treino: diagnósticos, lesões, limitações, liberações ou restrições médicas, "
            . "pressão, glicemia, colesterol, cardiopatias, gestação etc. O treino DEVE respeitar as restrições do médico. "
            . "Cite nos riscos (risk_factors) e na análise o que veio dos exames, de forma objetiva. "
            . "Não faça diagnóstico médico novo: se algo no exame preocupar, recomende procurar o médico. "
            . "Se um documento estiver ilegível ou não for médico, ignore-o.\n\n"
            . "RESTRIÇÕES MÉDICAS (OBRIGATÓRIO):\n"
            . "1. Inclua no JSON o campo extra \"medical_restrictions\": lista de objetos {\"restriction\": \"a restrição em uma frase curta, fiel ao documento\", \"source\": \"nome do documento\"}. "
            . "Ex.: {\"restriction\": \"Agachamento com no máximo 90° de flexão do joelho\", \"source\": \"Laudo do ortopedista\"}. Sem restrição nos documentos: \"medical_restrictions\": [].\n"
            . "2. Nunca prescreva movimento, carga, amplitude ou intensidade que contrarie uma restrição.\n"
            . "3. Para CADA exercício afetado por uma restrição: troque por um exercício seguro OU mantenha e escreva em \"notes\" o limite exato, "
            . "começando com \"RESTRIÇÃO MÉDICA:\" (ex.: \"RESTRIÇÃO MÉDICA: descer no máximo até 90° de joelho\"). Não deixe exercício afetado sem essa observação.\n";
    }

    /** Lista limpa das restrições médicas que a IA encontrou (para o quadro da revisão). */
    public static function medicalRestrictions(array $analysis): array
    {
        $out = [];
        foreach ((array) ($analysis['medical_restrictions'] ?? []) as $r) {
            $text = trim((string) (is_array($r) ? ($r['restriction'] ?? '') : $r));
            if ($text !== '') {
                $out[] = ['restriction' => mb_substr($text, 0, 300), 'source' => is_array($r) ? mb_substr(trim((string) ($r['source'] ?? '')), 0, 150) : ''];
            }
        }

        return array_slice($out, 0, 15);
    }

    /** Arquivos dos exames para mandar junto ao Gemini (PDF ou imagem). */
    private function medicalDocParts(array $studentData): array
    {
        $parts = [];
        foreach ($this->medicalDocs($studentData) as $d) {
            $parts[] = new Blob(mimeType: MimeType::from($d['mime']), data: base64_encode(Storage::disk('private')->get($d['path'])));
        }

        return $parts;
    }

    private function trainingVolumeBlock(array $studentData): string
    {
        $lines = [];
        $days = (int) ($studentData['days_per_week'] ?? 0);
        $perDay = (int) ($studentData['exercises_per_day'] ?? 0);
        $minutes = (int) ($studentData['session_minutes'] ?? 0);
        $location = (string) ($studentData['training_location'] ?? '');

        if ($days >= 1 && $days <= 7) {
            $lines[] = "- O microciclo deve ter EXATAMENTE {$days} dia(s) de treino em workout_recommendation.days.";
        }
        if ($perDay >= 1 && $perDay <= 20) {
            $lines[] = "- Cada dia deve ter {$perDay} exercicio(s), contando os corretivos.";
        }
        if ($minutes >= 15 && $minutes <= 180) {
            $lines[] = "- Cada treino deve caber em cerca de {$minutes} minutos (aquecimento, series e descansos incluidos); ajuste a quantidade de exercicios e series a esse tempo.";
        }
        $locationRule = match ($location) {
            'academia' => '- Local: academia completa (maquinas, polias, barras e halteres disponiveis).',
            'casa' => '- Local: em casa, apenas halteres, elasticos, caneleiras e peso do corpo. NAO use maquinas, polias nem barras de academia.',
            'ar_livre' => '- Local: ao ar livre, apenas peso do corpo e implementos portateis (elastico, corda). NAO use maquinas, polias, barras nem halteres pesados.',
            default => null,
        };
        if ($locationRule) {
            $lines[] = $locationRule;
        }

        if (empty($lines)) {
            return '';
        }

        return "\n\nROTINA DEFINIDA PELO PERSONAL (OBRIGATORIO)\n" . implode("\n", $lines) . "\n";
    }

    /**
     * Campos extras da avaliação postural pedidos pelo assistente do WhatsApp:
     * prováveis causas de cada desvio e exercícios corretivos com dosagem.
     */
    private function extendedPostureBlock(): string
    {
        return <<<'BLOCK'


CAMPOS ADICIONAIS OBRIGATORIOS (incluir no MESMO objeto JSON, alem das chaves acima)
"deviation_causes": [
  { "deviation": "nome do desvio encontrado", "probable_causes": ["causa provavel 1 (habito, encurtamento, fraqueza, postura no trabalho...)"] }
],
"corrective_exercises": [
  { "name": "Exercicio corretivo em portugues", "target": "desvio ou musculo alvo", "dosage": "ex: 3x15 ou 3x30s", "tips": "dica tecnica objetiva" }
]
- Liste causas somente para desvios com severidade leve ou maior; sao hipoteses, nao diagnostico.
- Entre 4 e 8 exercicios corretivos, priorizando os desvios de prioridade alta.
BLOCK;
    }

    /**
     * Gemini can return JSON wrapped in markdown or with extra text.
     * Try safe fallbacks before failing the request.
     */
    protected function decodeGeminiJson(string $rawText): ?array
    {
        $candidates = [];

        $trimmed = trim($rawText);
        if ($trimmed !== '') {
            $candidates[] = $trimmed;
        }

        // Remove fenced code blocks like ```json ... ```
        $withoutFences = preg_replace('/```(?:json)?/i', '', $trimmed);
        $withoutFences = trim((string) $withoutFences);
        if ($withoutFences !== '' && $withoutFences !== $trimmed) {
            $candidates[] = $withoutFences;
        }

        // Extract first balanced JSON object from the response text.
        $firstObject = $this->extractFirstJsonObject($withoutFences !== '' ? $withoutFences : $trimmed);
        if ($firstObject !== null) {
            $candidates[] = $firstObject;
        }

        foreach ($candidates as $candidate) {
            $decoded = json_decode($candidate, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * Return first balanced {...} block found in text.
     */
    private function extractFirstJsonObject(string $text): ?string
    {
        $start = strpos($text, '{');
        if ($start === false) {
            return null;
        }

        $depth = 0;
        $inString = false;
        $escaped = false;
        $length = strlen($text);

        for ($i = $start; $i < $length; $i++) {
            $char = $text[$i];

            if ($inString) {
                if ($escaped) {
                    $escaped = false;
                    continue;
                }

                if ($char === '\\') {
                    $escaped = true;
                    continue;
                }

                if ($char === '"') {
                    $inString = false;
                }

                continue;
            }

            if ($char === '"') {
                $inString = true;
                continue;
            }

            if ($char === '{') {
                $depth++;
                continue;
            }

            if ($char === '}') {
                $depth--;

                if ($depth === 0) {
                    return substr($text, $start, $i - $start + 1);
                }
            }
        }

        return null;
    }
}


