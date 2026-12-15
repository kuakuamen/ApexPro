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
    public function register(): void
    {
        // Apex Pay: troca de gateway por configuração (APEX_PAY_DRIVER)
        $this->app->bind(\App\Services\ApexPay\PaymentGateway::class, fn () => match (config('apexpay.driver')) {
            'fake' => new \App\Services\ApexPay\FakeGateway(),
            'asaas' => new \App\Services\ApexPay\AsaasGateway(),
        });
    }

    public function boot(): void
    {
        // Apex Pay: aluno desativado (painel ou WhatsApp) e conta apagada não podem deixar cartão sendo cobrado.
        \App\Models\User::updating(function (\App\Models\User $u) {
            if ($u->role === 'aluno' && $u->isDirty('is_active') && ! $u->is_active) {
                \App\Support\CardSubscriptions::stopStudent($u, 'ended');
            }
        });
        // O deleting roda antes da cascata do banco, que não dispara eventos dos planos.
        \App\Models\User::deleting(function (\App\Models\User $u) {
            \App\Support\CardSubscriptions::stopStudent($u, 'ended');
            \App\Support\CardSubscriptions::stopPersonal($u, 'ended');
        });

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
