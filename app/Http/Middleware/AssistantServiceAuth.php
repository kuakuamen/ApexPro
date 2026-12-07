<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rotas de serviço do robô (sem remetente), ex.: lembretes da agenda.
 * Exige só Authorization: Bearer ASSISTANT_API_TOKEN.
 */
class AssistantServiceAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.assistant.token');
        $given = (string) $request->bearerToken();

        if ($expected === '' || strlen($expected) < 32) {
            return response()->json(['ok' => false, 'error' => 'assistant_not_configured'], 503);
        }

        if ($given === '' || ! hash_equals($expected, $given)) {
            return response()->json(['ok' => false, 'error' => 'invalid_token'], 401);
        }

        return $next($request);
    }
}
