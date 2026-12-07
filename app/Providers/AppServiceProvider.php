<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Assistente WhatsApp: limites por personal (número do remetente), para conter loop do agente e custo da IA.
        RateLimiter::for('assistant', fn (Request $request) => Limit::perMinute(90)->by(
            'assistant:' . (Auth::id() ?? $request->ip())
        ));
        RateLimiter::for('assistant-ai', fn (Request $request) => [
            Limit::perMinute(4)->by('assistant-ai-min:' . (Auth::id() ?? $request->ip())),
            Limit::perDay(60)->by('assistant-ai-day:' . (Auth::id() ?? $request->ip())),
        ]);

        // Converte datas UTC do banco para exibição em horário de Brasília (UTC-3)
        Blade::directive('brdate', function ($expression) {
            return "<?php
                \$_d = $expression;
                if (\$_d) {
                    echo (\$_d instanceof \Carbon\Carbon ? \$_d : \Carbon\Carbon::parse(\$_d))
                        ->setTimezone('America/Sao_Paulo')
                        ->format('d/m/Y');
                } else {
                    echo '—';
                }
            ?>";
        });

        Blade::directive('brdatetime', function ($expression) {
            return "<?php
                \$_d = $expression;
                if (\$_d) {
                    echo (\$_d instanceof \Carbon\Carbon ? \$_d : \Carbon\Carbon::parse(\$_d))
                        ->setTimezone('America/Sao_Paulo')
                        ->format('d/m/Y H:i');
                } else {
                    echo '—';
                }
            ?>";
        });
    }
}
