<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\BrazilPhone;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autenticação da API do assistente do WhatsApp.
 *
 * 1. O agente (servidor) prova quem é com Authorization: Bearer ASSISTANT_API_TOKEN.
 * 2. O personal é identificado pelo número do remetente em X-Whatsapp-From.
 * 3. Só personal ativo e com assinatura válida passa; o usuário é colocado no Auth
 *    para que as regras e helpers existentes (Auth::id(), Auth::user()) funcionem igual ao painel.
 */
class AssistantAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        // Assessor do painel (aba "Meu assessor"): a chamada nasce dentro do próprio Laravel, com o personal logado.
        // Esse atributo só é colocado pelo servidor (App\Services\Assessor\AssessorApi), nunca vem do navegador.
        $web = $request->attributes->get('apex_web_personal');
        if ($web instanceof User) {
            return $this->allowWebPersonal($request, $next, $web);
        }

        $expected = (string) config('services.assistant.token');
        $given    = (string) $request->bearerToken();

        if ($expected === '' || strlen($expected) < 32) {
            Log::error('ASSISTANT_API_TOKEN ausente ou curto demais; API do assistente bloqueada.');
            return $this->deny('assistant_not_configured', 503);
        }

        if ($given === '' || !hash_equals($expected, $given)) {
            return $this->deny('invalid_token', 401);
        }

        $from = (string) $request->header('X-Whatsapp-From', '');
        $key  = BrazilPhone::matchKey($from);

        if ($key === null) {
            return $this->deny('missing_or_invalid_sender', 400);
        }

        $personal = $this->findPersonal($key);

        if (!$personal) {
            return $this->deny('not_registered', 403, [
                'message' => 'Este número não está cadastrado como personal no Apex.',
            ]);
        }

        if (!$personal->is_active) {
            return $this->deny('inactive', 403, [
                'message'   => 'Conta de personal inativa.',
                'renew_url' => route('subscription.renew'),
            ]);
        }

        if (!$personal->hasActiveSubscription()) {
            return $this->deny('subscription_inactive', 402, [
                'message'   => 'Assinatura do Apex vencida ou suspensa.',
                'renew_url' => route('subscription.renew'),
            ]);
        }

        Auth::setUser($personal);
        $request->attributes->set('assistant_personal', $personal);

        return $next($request);
    }

    private function allowWebPersonal(Request $request, Closure $next, User $personal): Response
    {
        $personal = $personal->fresh();
        if (!$personal || $personal->role !== 'personal' || !$personal->is_active) {
            return $this->deny('inactive', 403, ['message' => 'Conta de personal inativa.', 'renew_url' => route('subscription.renew')]);
        }
        if (!$personal->hasActiveSubscription()) {
            return $this->deny('subscription_inactive', 402, [
                'message'   => 'Assinatura do Apex vencida ou suspensa.',
                'renew_url' => route('subscription.renew'),
            ]);
        }

        Auth::setUser($personal);
        $request->attributes->set('assistant_personal', $personal);

        return $next($request);
    }

    /**
     * users.phone é gravado com ou sem máscara dependendo da tela de origem;
     * pré-filtra pelos 4 últimos dígitos no banco e compara a chave normalizada em PHP.
     */
    private function findPersonal(string $key): ?User
    {
        $tail = substr($key, -4);

        $matches = User::query()
            ->where('role', 'personal')
            ->where('phone', 'like', '%' . $tail)
            ->get()
            ->filter(fn (User $u) => BrazilPhone::matchKey($u->phone) === $key)
            ->values();

        if ($matches->count() > 1) {
            // Dois personals com o mesmo número: não adivinhar.
            Log::warning('Assistente: número de WhatsApp associado a mais de um personal.', [
                'user_ids' => $matches->pluck('id')->all(),
            ]);
            return null;
        }

        return $matches->first();
    }

    private function deny(string $reason, int $status, array $extra = []): Response
    {
        return response()->json(array_merge(['ok' => false, 'error' => $reason], $extra), $status);
    }
}
