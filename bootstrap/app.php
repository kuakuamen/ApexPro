<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias([
        'role' => \App\Http\Middleware\RoleMiddleware::class,
        'subscription' => \App\Http\Middleware\CheckSubscription::class,
        'assistant' => \App\Http\Middleware\AssistantAuth::class,
        'assistant.service' => \App\Http\Middleware\AssistantServiceAuth::class,
        'ai.quota' => \App\Http\Middleware\AiQuota::class,
    ]);
    // Link de indicação dos afiliados (?ref=CODIGO)
    $middleware->web(append: [\App\Http\Middleware\CaptureAffiliateRef::class]);
    $middleware->validateCsrfTokens(except: [
        'webhooks/*',
    ]);
    // Confiar em todos os proxies reversos (ngrok, Cloudflare, etc.)
    $middleware->trustProxies(at: '*');
})
    ->withExceptions(function (Exceptions $exceptions): void {
        // API do assistente (WhatsApp) sempre responde JSON, inclusive em erro de validação/404/403.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, \Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();
