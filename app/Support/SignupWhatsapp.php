<?php

namespace App\Support;

use App\Models\StudentPlan;
use App\Models\User;
use Illuminate\Support\Str;

/** Link do WhatsApp com o resumo do cadastro, para o aluno avisar o personal quando termina o cadastro pelo link. */
class SignupWhatsapp
{
    private const SESSION_KEY = 'signup_whatsapp';

    /** Guarda a forma de pagamento: quem paga pelo app sai do site e volta pelo Financeiro. */
    public static function remember(?string $method): void
    {
        session([self::SESSION_KEY => ['method' => $method, 'at' => now()->timestamp]]);
    }

    /** Este aluno acabou de se cadastrar pelo link (últimas 24 horas, neste aparelho)? */
    public static function recent(): bool
    {
        return (int) session(self::SESSION_KEY . '.at', 0) > now()->subDay()->timestamp;
    }

    /** Forma de pagamento escolhida no cadastro recente (card, pix ou manual). */
    public static function method(): ?string
    {
        return self::recent() ? session(self::SESSION_KEY . '.method') : null;
    }

    /** null quando o personal não tem um WhatsApp válido no cadastro. */
    public static function link(User $student, ?User $personal, ?StudentPlan $sp, bool $payFailed = false): ?string
    {
        $phone = BrazilPhone::whatsapp($personal?->phone);

        return $phone ? 'https://wa.me/' . $phone . '?text=' . rawurlencode(self::text($student, $personal, $sp, $payFailed)) : null;
    }

    public static function text(User $student, User $personal, ?StudentPlan $sp, bool $payFailed = false): string
    {
        $method = self::method();
        $first = Str::of($personal->name)->trim()->explode(' ')->first();

        $lines = ["Olá, {$first}! Acabei de fazer meu cadastro pelo seu link" . ($sp ? ' e já escolhi meu plano.' : '.'), '', '*Nome:* ' . $student->name];
        if ($sp) {
            $lines[] = '*Plano:* ' . ($sp->financialPlan?->name ?? 'Plano');
            $lines[] = '*Valor:* R$ ' . number_format($sp->amount(), 2, ',', '.') . ' ' . $sp->periodText();
            $pay = $payFailed ? 'a combinar' : ['card' => 'cartão, pelo app', 'pix' => 'Pix, pelo app', 'manual' => 'direto com você'][$method] ?? null;
            if ($pay) {
                $lines[] = '*Pagamento:* ' . $pay;
            }
        }
        $lines[] = '';
        $lines[] = $sp && ($payFailed || $method === 'manual')
            ? 'Como faço para acertar o pagamento? E quais são os próximos passos para começar?'
            : 'Quais são os próximos passos para começar?';

        return implode("\n", $lines);
    }
}
