<?php

namespace App\Http\Middleware;

use App\Services\AiQuotaService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uso: ->middleware('ai.quota:postural').
 * Bloqueia quando o limite acabou e conta 1 uso quando a chamada de IA dá certo (resposta 200/201).
 */
class AiQuota
{
    public function __construct(private AiQuotaService $quota)
    {
    }

    public function handle(Request $request, Closure $next, string $kind = 'ia'): Response
    {
        $user = $request->user();
        if (!$request->isMethod('post') || !$this->quota->applies($user)) {
            return $next($request);
        }

        $status = $this->quota->status($user);
        if ($status['remaining'] <= 0) {
            return $this->blocked($request, $status);
        }

        $response = $next($request);

        if (in_array($response->getStatusCode(), [200, 201], true)) {
            $this->quota->record($user, $kind, $request->is('api/*') && !$request->attributes->has('apex_web_personal') ? 'whatsapp' : 'painel');
        }

        return $response;
    }

    private function blocked(Request $request, array $status): Response
    {
        $message = $this->quota->message($status);

        if ($request->is('api/*')) {
            return response()->json([
                'ok' => false,
                'error' => 'ai_limit',
                'message' => $message,
                'ai' => $status,
            ], 429);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'ai' => $status], 429);
        }

        return redirect()->back()->withInput()->with('error', $message);
    }
}
