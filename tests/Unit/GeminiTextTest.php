<?php

namespace Tests\Unit;

use App\Support\GeminiText;
use Gemini\Responses\GenerativeModel\GenerateContentResponse;
use PHPUnit\Framework\TestCase;

/** Resposta do Gemini em vários pedaços (com raciocínio) não pode quebrar a leitura. */
class GeminiTextTest extends TestCase
{
    private function response(array $parts): GenerateContentResponse
    {
        return GenerateContentResponse::from([
            'candidates' => [['content' => ['role' => 'model', 'parts' => $parts], 'finishReason' => 'STOP', 'index' => 0]],
            'usageMetadata' => ['promptTokenCount' => 10, 'candidatesTokenCount' => 10, 'totalTokenCount' => 20],
        ]);
    }

    public function test_junta_pedacos_e_ignora_o_raciocinio(): void
    {
        $r = $this->response([
            ['text' => 'Vou calcular pela TACO...', 'thought' => true],
            ['text' => '[{"calories": 192, '],
            ['text' => '"protein": 3.8, "carbs": 42.0, "fat": 0.3}]'],
        ]);

        $this->assertSame('[{"calories": 192, "protein": 3.8, "carbs": 42.0, "fat": 0.3}]', GeminiText::of($r));
    }

    public function test_resposta_simples_continua_igual(): void
    {
        $this->assertSame('ok', GeminiText::of($this->response([['text' => 'ok']])));
    }
}
