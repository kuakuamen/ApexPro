<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function goToLogin(Request $request)
    {
        if (Auth::check()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login');
    }

    public function showLoginForm()
    {
        return view('auth.login');
    }

    /** Tela de entrada do aluno (o login é o mesmo; muda só o visual e o texto). */
    public function showStudentLoginForm()
    {
        return view('auth.login-student');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();

            // Verificar se o usuário está ativo
            if (!$user->is_active && !$user->hasAffiliateExemption()) {
                if ($user->role === 'personal') {
                    // Personal inativo: manter logado e redirecionar para renovação
                    $subscription = \App\Models\ProfessionalSubscription::where('user_id', $user->id)->first();
                    $planId = $subscription?->plan_id ?? 'basic';

                    return redirect()->route('subscription.renew.checkout', ['plan' => $planId])
                        ->with('warning', 'Sua assinatura está inativa. Renove para continuar usando o sistema.');
                }

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Sua conta está desativada. Entre em contato com seu Personal.',
                ]);
            }

            // Redirecionar por role
            if ($user->role === 'admin') {
                return redirect()->route('admin.dashboard');
            } elseif ($user->role === 'personal') {
                return redirect()->route('personal.dashboard');
            } elseif ($user->role === 'aluno') {
                return redirect()->route('student.dashboard');
            } elseif ($user->role === 'nutri') {
                return redirect()->route('diets.index');
            } elseif ($user->role === 'affiliate') {
                return redirect()->route('affiliates.index');
            }

            return redirect('/');
        }

        return back()->withErrors([
            'email' => 'E-mail ou senha incorretos. Confira e tente de novo.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        $wasStudent = Auth::user()?->role === 'aluno';
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // aluno volta para a tela de entrada dele
        return $wasStudent ? redirect()->route('login.student') : redirect('/');
    }

    public function showForgotPasswordForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        try {
            $status = Password::sendResetLink(
                $request->only('email')
            );
        } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $e) {
            // O e-mail não saiu: registra o motivo e apaga o pedido, para a pessoa poder tentar de novo logo
            report($e);
            if ($user = Password::getUser($request->only('email'))) {
                Password::deleteToken($user);
            }

            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'Não conseguimos enviar o e-mail agora. Se você é aluno, peça ao seu personal para criar uma senha nova. Se é personal, fale com o suporte do Apex.',
            ]);
        }

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }

    public function showResetPasswordForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => [__($status)]])->withInput($request->only('email'));
    }
}
