<?php

namespace App\Support;

use Gemini\Responses\GenerativeModel\GenerateContentResponse;

/**
 * Lê o texto da resposta do Gemini.
 * O atalho $response->text() da biblioteca quebra quando a resposta vem em mais de um pedaço
 * (ex.: modelos que "pensam" e mandam o raciocínio separado). Aqui juntamos só os pedaços de texto
 * da resposta final, ignorando o raciocínio.
 */
class GeminiText
{
    public static function of(GenerateContentResponse $response): string
    {
        $parts = $response->candidates[0]->content->parts ?? [];
        $text = '';
        foreach ($parts as $part) {
            if ($part->text !== null && $part->thought !== true) {
                $text .= $part->text;
            }
        }

        // nada aproveitável: usa o atalho da biblioteca, que explica o motivo no erro
        return $text !== '' ? $text : $response->text();
    }
}
