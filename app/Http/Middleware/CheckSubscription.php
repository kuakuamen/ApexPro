<?php

namespace App\Http\Middleware;

use App\Models\ProfessionalStudent;
use App\Models\StudentPlan;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscription
{
    protected array $allowedRoutes = [
        'subscription.renew',
        'subscription.renew.checkout',
        'subscription.renew.process',
        'subscription.pix-waiting',
        'subscription.payment-result',
        'subscription.status',
        'subscription.history',
        'plans.*',
        'logout',
        'webhook.*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if (!$user) {
            return $next($request);
        }

        if ($user->role === 'admin') {
            return $next($request);
        }

        if ($user->role === 'personal') {
            foreach ($this->allowedRoutes as $pattern) {
                if ($request->routeIs($pattern)) {
                    return $next($request);
                }
            }

            // Parceiro do programa de afiliados com isenção marcada pelo admin: usa o Apex sem mensalidade
            if ($user->hasAffiliateExemption()) {
                return $next($request);
            }

            if (!$user->is_active) {
                return redirect()->to($this->renewRedirectUrl($user));
            }

            $subscription = $user->professionalSubscription;

            if (!$subscription || $subscription->status === 'suspended') {
                return redirect()->to($this->renewRedirectUrl($user));
            }

            if ($subscription->canAccessPlatform()) {
                return $next($request);
            }

            return redirect()->to($this->renewRedirectUrl($user));
        }

        if ($user->role === 'aluno') {
            // Travado desde o dia do bloqueio (calculado pela data, não espera a rotina da meia-noite).
            $isSuspended = StudentPlan::studentLocked($user->id);

            // Mensalidade em aberto e bloqueada: o aluno continua entrando no app (vê evolução
            // e perfil), mas o treino e a dieta ficam trancados até o personal dar baixa no pagamento.
            if ($isSuspended && $request->routeIs('workouts.*', 'student.workout.*', 'student.exercise.*', 'diets.*', 'student.diet.*')) {
                if ($request->expectsJson() || (! $request->isMethod('GET') && ! $request->routeIs('student.diet.*'))) {
                    return response()->json(['ok' => false, 'locked' => true, 'message' => 'Seu treino e sua dieta estão travados até a mensalidade ser paga.'], 423);
                }

                return redirect()->route('student.locked');
            }

            $link = ProfessionalStudent::where('student_id', $user->id)
                ->where('type', 'personal')
                ->with('professional')
                ->first();

            if ($link && $link->professional) {
                $personal = $link->professional;
                $personalSubscription = $personal->professionalSubscription;

                $personalHasAccess = $personalSubscription
                    ? $personalSubscription->canAccessPlatform()
                    : !($personal->subscription_expires_at && $personal->subscription_expires_at->isPast());

                if (!$personalHasAccess) {
                    if (!$request->routeIs('logout') && !$request->routeIs('login')) {
                        Auth::logout();

                        return redirect()->route('login')->withErrors([
                            'email' => 'O acesso ao sistema foi suspenso temporariamente. O plano do seu Personal Trainer expirou.',
                        ]);
                    }
                }
            }
        }

        return $next($request);
    }

    protected function renewRedirectUrl(User $user): string
    {
        $planId = $user->professionalSubscription?->plan_id;

        if (!empty($planId)) {
            return route('subscription.renew.checkout', [
                'plan' => $planId,
                'method' => 'credit_card',
            ]);
        }

        return route('subscription.renew');
    }
}
