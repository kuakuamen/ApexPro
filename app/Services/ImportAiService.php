<?php

namespace App\Services;

use Gemini\Data\Blob;
use Gemini\Enums\MimeType;
use Illuminate\Support\Facades\Log;

/**
 * Importações: lê PDF ou fotos (de outro aplicativo, planilha impressa, ficha de papel) com o Gemini
 * e devolve os dados em formato fixo. O personal SEMPRE revisa antes de valer.
 */
class ImportAiService extends AiAnalysisService
{
    public const MAX_FILES = 6;

    /** Campos de avaliação física que a importação aceita (os mesmos do formulário de medidas). */
    public const ASSESSMENT_FIELDS = [
        'weight', 'height', 'body_fat', 'muscle_mass',
        'chest', 'left_arm', 'right_arm', 'waist', 'abdomen', 'hips',
        'left_thigh', 'right_thigh', 'left_calf', 'right_calf',
        'subescapular', 'tricipital', 'bicipital', 'toracica', 'abdominal_fold',
        'axilar_media', 'suprailiaca', 'coxa_fold', 'panturrilha_fold',
    ];

    /**
     * @param  string  $kind  students | workout | assessment
     * @param  array<int, array{0: string, 1: string}>  $files  [caminho, mime]
     */
    public function extract(string $kind, array $files): array
    {
        if (empty($this->apiKeys)) {
            throw new \RuntimeException('A leitura por IA não está configurada neste servidor.');
        }

        $parts = [$this->prompt($kind)];
        foreach (array_slice($files, 0, self::MAX_FILES) as [$path, $mime]) {
            $enum = MimeType::tryFrom($mime);
            if (! $enum) {
                throw new \RuntimeException('Tipo de arquivo não aceito. Use PDF, JPG, PNG ou WEBP.');
            }
            $parts[] = new Blob(mimeType: $enum, data: base64_encode((string) file_get_contents($path)));
        }

        $response = $this->callWithFallback(
            fn ($client, $model) => $client->generativeModel($model)->generateContent($parts)
        );

        $data = $this->decodeGeminiJson(\App\Support\GeminiText::of($response));
        if (! is_array($data)) {
            Log::warning('Importação IA: resposta sem JSON', ['kind' => $kind]);
            throw new \RuntimeException('Não consegui ler o arquivo. Tente uma foto mais nítida ou outro arquivo.');
        }

        return $data;
    }

    private function prompt(string $kind): string
    {
        $base = "Você está ajudando um personal trainer a trazer dados de OUTRO aplicativo ou de papel para o ApexPro.\n"
            . "Leia os arquivos (PDF ou fotos) e copie SOMENTE o que estiver escrito. Não invente nada: se não achar um dado, use null.\n"
            . "Responda APENAS com JSON válido, sem texto antes ou depois.\n\n";

        return $base . match ($kind) {
            'students' => "Os arquivos contêm uma LISTA DE ALUNOS. Formato:\n"
                . '{"students":[{"name":"Nome completo","email":"email ou null","phone":"telefone com DDD ou null",'
                . '"birth_date":"AAAA-MM-DD ou null","gender":"M, F ou null"}]}' . "\n"
                . 'Inclua todos os alunos que aparecerem. Datas brasileiras (dd/mm/aaaa) devem virar AAAA-MM-DD.',
            'workout' => "Os arquivos contêm um TREINO de musculação. Formato:\n"
                . '{"name":"nome do treino","goal":"objetivo ou null","days":[{"name":"Treino A - Peito e tríceps",'
                . '"exercises":[{"name":"nome do exercício","sets":"séries","reps":"repetições","rest_time":"descanso ou null","observation":"observação ou null"}]}]}' . "\n"
                . 'Cada dia/divisão (A, B, C...) é um item de "days", na ordem em que aparecem. Máximo de 7 dias e 20 exercícios por dia.',
            'assessment' => "Os arquivos contêm uma AVALIAÇÃO FÍSICA. Formato (números com ponto decimal; medidas em cm, peso em kg, dobras em mm, altura em cm):\n"
                . '{"date":"AAAA-MM-DD ou null",' . implode(',', array_map(fn ($f) => "\"{$f}\":null", self::ASSESSMENT_FIELDS))
                . ',"notes":"outras informações importantes ou null"}' . "\n"
                . 'Significados: weight=peso, height=altura, body_fat=% de gordura, muscle_mass=massa muscular (kg), chest=peitoral, '
                . 'left_arm/right_arm=braço esquerdo/direito, waist=cintura, abdomen=abdômen, hips=quadril, left_thigh/right_thigh=coxa, '
                . 'left_calf/right_calf=panturrilha, e as dobras cutâneas: subescapular, tricipital, bicipital, toracica (peitoral), '
                . 'abdominal_fold (abdominal), axilar_media, suprailiaca, coxa_fold (coxa), panturrilha_fold (panturrilha).',
            default => throw new \InvalidArgumentException("Tipo de importação desconhecido: {$kind}"),
        };
    }
}
