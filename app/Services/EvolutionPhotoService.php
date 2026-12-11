<?php

namespace App\Services;

use App\Models\BodyMeasurement;
use Gemini\Data\Blob;
use Gemini\Enums\MimeType;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Comparativo visual entre duas medições (fotos do mesmo ângulo, antes e depois).
 * Reaproveita o fallback de chaves/modelos Gemini do AiAnalysisService.
 */
class EvolutionPhotoService extends AiAnalysisService
{
    /** Ângulos comparáveis: coluna da body_measurements => rótulo. */
    public const ANGLES = [
        'photo_front'      => 'frente',
        'photo_side_right' => 'perfil direito',
        'photo_side_left'  => 'perfil esquerdo',
        'photo_back'       => 'costas',
    ];

    /**
     * @return array{angles_compared: string[], result: array}
     */
    public function compare(BodyMeasurement $before, BodyMeasurement $after, array $studentData): array
    {
        if (empty($this->apiKeys)) {
            throw new \RuntimeException('Chave API do Gemini não está configurada.');
        }

        $parts = [];
        $angles = [];
        $blobs = [];

        foreach (self::ANGLES as $column => $label) {
            $beforePath = $this->photoPath($before, $column);
            $afterPath  = $this->photoPath($after, $column);

            if (!$beforePath || !$afterPath) {
                continue;
            }

            $b = $this->blob($beforePath);
            $a = $this->blob($afterPath);
            if (!$b || !$a) {
                continue;
            }

            $angles[] = $label;
            $blobs[] = ["ANTES - {$label}", $b];
            $blobs[] = ["DEPOIS - {$label}", $a];
        }

        if (empty($angles)) {
            throw new \RuntimeException('As duas avaliações não têm fotos do mesmo ângulo para comparar.');
        }

        $beforeDate = optional($before->date)->format('d/m/Y');
        $afterDate  = optional($after->date)->format('d/m/Y');
        $numbers = json_encode([
            'antes'  => $this->numbers($before),
            'depois' => $this->numbers($after),
        ], JSON_UNESCAPED_UNICODE);
        $goal = (string) ($studentData['goal'] ?? 'Não informado');
        $gender = (string) ($studentData['gender'] ?? 'Não informado');
        $anglesStr = implode(', ', $angles);

        $prompt = <<<PROMPT
Voce e um Personal Trainer senior especialista em avaliacao fisica e postural.
Compare as fotos ANTES ({$beforeDate}) e DEPOIS ({$afterDate}) do mesmo aluno, nos angulos: {$anglesStr}.
Cada imagem vem precedida de um rotulo "ANTES - angulo" ou "DEPOIS - angulo".

Dados do aluno: sexo {$gender}, objetivo {$goal}.
Medidas registradas pelo personal (fonte de verdade para numeros, NAO estime numeros pelas fotos): {$numbers}

REGRAS
- Descreva somente mudancas visiveis; se a diferenca de luz, roupa, distancia ou pose impedir comparacao, diga isso.
- Cite as regioes do corpo pelo nome (ombros, bracos, peitoral, costas, abdomen, cintura, gluteos, coxas, panturrilhas) dizendo se parecem maiores, menores, mais definidas ou iguais. Ex.: "coxas com mais volume", "cintura mais fina", "gluteos mais projetados".
- Fotos de avaliacao podem ter angulo, distancia, luz, roupa ou postura diferentes: seja prudente e nao afirme mudanca que possa ser so efeito disso.
- Nao invente percentual de gordura nem peso; use os numeros fornecidos quando citar valores.
- Linguagem profissional, objetiva, em portugues, util para o personal mostrar ao aluno.

Retorne APENAS JSON valido, sem markdown:
{
  "summary": "resumo de 2 a 3 frases da evolucao",
  "by_angle": [ { "angle": "frente", "changes": ["mudanca visivel 1"] } ],
  "posture_changes": ["mudanca postural observada"],
  "body_composition_visual": "o que mudou visualmente em volume/definicao, coerente com os numeros",
  "attention_points": ["ponto que piorou ou merece atencao"],
  "photo_quality_notes": "observacoes sobre padronizacao das fotos, ou string vazia",
  "next_steps": ["sugestao objetiva para o proximo ciclo"]
}
PROMPT;

        $parts[] = $prompt;
        foreach ($blobs as [$label, $blob]) {
            $parts[] = $label;
            $parts[] = $blob;
        }

        $response = $this->callWithFallback(
            fn ($client, $model) => $client->generativeModel($model)->generateContent($parts)
        );

        $json = $this->decodeGeminiJson(\App\Support\GeminiText::of($response));
        if ($json === null) {
            Log::error('Comparativo de fotos: resposta inválida da IA', ['raw' => substr(\App\Support\GeminiText::of($response), 0, 800)]);
            throw new \RuntimeException('A IA retornou uma resposta inválida. Tente novamente.');
        }

        return ['angles_compared' => $angles, 'result' => $json];
    }

    private function photoPath(BodyMeasurement $m, string $column): ?string
    {
        $path = $m->{$column};
        if (!$path && $column === 'photo_side_right') {
            $path = $m->photo_side; // registros antigos usavam só "photo_side"
        }

        return $path && Storage::disk('private')->exists($path) ? $path : null;
    }

    private function blob(string $path): ?Blob
    {
        $mime = MimeType::tryFrom((string) Storage::disk('private')->mimeType($path));

        return $mime ? new Blob(mimeType: $mime, data: base64_encode(Storage::disk('private')->get($path))) : null;
    }

    private function numbers(BodyMeasurement $m): array
    {
        return array_filter([
            'data'          => optional($m->date)->format('d/m/Y'),
            'peso_kg'       => $m->weight,
            'gordura_pct'   => $m->body_fat,
            'massa_magra'   => $m->muscle_mass,
            'cintura_cm'    => $m->waist,
            'abdomen_cm'    => $m->abdomen,
            'quadril_cm'    => $m->hips,
        ], fn ($v) => $v !== null && $v !== '');
    }
}
