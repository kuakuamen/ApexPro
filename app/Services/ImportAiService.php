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
     * @param  array<int, array{0: string, 1: string, 2?: string}>  $files  [caminho, mime, extensão original]
     */
    public function extract(string $kind, array $files): array
    {
        if (empty($this->apiKeys)) {
            throw new \RuntimeException('A leitura por IA não está configurada neste servidor.');
        }

        $parts = [$this->prompt($kind)];
        foreach (array_slice($files, 0, self::MAX_FILES) as $file) {
            [$path, $mime] = $file;
            $ext = strtolower((string) ($file[2] ?? ''));
            if (in_array($ext, self::SHEETS, true)) {
                // Planilha (Excel/CSV): vira texto, linha por linha, para a IA ler
                $parts[] = self::sheetToText($path, $ext);
                continue;
            }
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

    public const SHEETS = ['xlsx', 'xls', 'csv', 'txt'];

    /** Conteúdo da planilha em texto: cada aba, cada linha com as células separadas por " | ". */
    public static function sheetToText(string $path, string $ext): string
    {
        try {
            $type = match ($ext) { 'xlsx' => 'Xlsx', 'xls' => 'Xls', default => 'Csv' };
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader($type);
            if ($type === 'Csv') {
                $sample = (string) file_get_contents($path, false, null, 0, 4000);
                $reader->setDelimiter(substr_count($sample, ';') > substr_count($sample, ',') ? ';' : ',');
                $reader->setInputEncoding(mb_check_encoding($sample, 'UTF-8') ? 'UTF-8' : 'ISO-8859-1');
            }
            $book = $reader->load($path);
        } catch (\Throwable $e) {
            Log::warning('Importação: planilha não abriu', ['error' => $e->getMessage()]);
            throw new \RuntimeException('Não consegui abrir a planilha. Salve como .xlsx no Excel e tente de novo.');
        }

        $out = "PLANILHA (se houver várias avaliações/datas, use a MAIS RECENTE e cite as anteriores em notes):\n";
        foreach ($book->getAllSheets() as $sheet) {
            try {
                $rows = $sheet->toArray(null, true, true, false);
            } catch (\Throwable) {
                $rows = $sheet->toArray(null, false, true, false);
            }
            $lines = [];
            foreach ($rows as $row) {
                $cells = array_map(fn ($c) => trim((string) $c), $row);
                while ($cells && end($cells) === '') {
                    array_pop($cells);
                }
                if (implode('', $cells) !== '') {
                    $lines[] = implode(' | ', $cells);
                }
            }
            if ($lines) {
                $out .= "\n### Aba: " . $sheet->getTitle() . "\n" . implode("\n", $lines) . "\n";
            }
            if (strlen($out) > 80000) {
                break;
            }
        }
        if (! str_contains($out, '### Aba:')) {
            throw new \RuntimeException('A planilha está vazia.');
        }

        return mb_strcut($out, 0, 80000);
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
