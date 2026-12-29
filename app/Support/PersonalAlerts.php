<?php

namespace App\Support;

use App\Http\Controllers\SubscriptionController;
use App\Models\Payment;
use App\Models\PhotoCheckin;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Avisos do sininho (barra do topo do personal). Nada fica gravado: cada aviso é calculado na hora
 * e some sozinho quando o personal resolve (paga, dá baixa, abre as fotos).
 */
class PersonalAlerts
{
    /** A partir de quantos dias antes do vencimento a assinatura do ApexPro vira aviso. */
    public const SUBSCRIPTION_DAYS = 7;
    /** Quantos alunos com fotos novas aparecem um a um. */
    private const MAX_PHOTO_ROWS = 5;

    /** @return array<int, array{tone:string, icon:string, title:string, text:string, url:string}> */
    public static function for(User $personal): array
    {
        return array_values(array_filter([
            self::subscription($personal),
            self::latePayments($personal),
            ...self::newPhotos($personal),
        ]));
    }

    /** Título do aviso da assinatura do próprio personal, ou null se está tudo certo. */
    public static function subscriptionTitle(User $personal): ?string
    {
        $sub = $personal->professionalSubscription;
        if (! $sub) {
            return null;
        }

        $end = self::subscriptionEnd($sub);
        $days = $end ? (int) round(now()->startOfDay()->diffInDays($end->copy()->startOfDay(), false)) : null; // dias do calendário, para bater com a data mostrada

        return match (true) {
            $sub->status === 'pending' && ! empty($sub->asaas_subscription_id) => 'Reativação pendente de pagamento',
            $sub->status === 'overdue' => 'Assinatura vencida',
            $sub->status === 'cancelled' => 'Assinatura cancelada',
            in_array($sub->status, ['active', 'trial'], true) && $days !== null && $days <= self::SUBSCRIPTION_DAYS => ($sub->status === 'trial' ? 'Teste grátis' : 'Assinatura')
                . ($days <= 0 ? ' vence hoje' : ' vence em ' . $days . ($days === 1 ? ' dia' : ' dias')),
            default => null,
        };
    }

    private static function subscriptionEnd($sub): ?Carbon
    {
        return $sub->status === 'trial' ? ($sub->trial_ends_at ?? $sub->expires_at) : $sub->expires_at;
    }

    private static function subscription(User $personal): ?array
    {
        $title = self::subscriptionTitle($personal);
        if (! $title || $personal->hasAffiliateExemption()) {
            return null;
        }

        $sub = $personal->professionalSubscription;
        $end = self::subscriptionEnd($sub)?->format('d/m/Y');
        // No cartão a renovação é automática: leva ao histórico, para ninguém pagar duas vezes.
        $autoCard = $sub->status === 'active' && $sub->last_payment_method === 'credit_card' && ! empty($sub->asaas_subscription_id);
        $canCheckout = ! $autoCard && collect(app(SubscriptionController::class)->getPlans())->contains('id', $sub->plan_id);

        return [
            'tone' => 'rose',
            'icon' => 'card',
            'title' => $title,
            'text' => match (true) {
                $autoCard => "Sua mensalidade do Apex renova sozinha no cartão em {$end}.",
                $sub->status === 'cancelled' && $end !== null => "Seu acesso vai até {$end}. Toque para reativar.",
                $end !== null => "Sua mensalidade do Apex vence em {$end}. Toque para pagar.",
                default => 'Toque para ver a sua assinatura do Apex.',
            },
            'url' => $canCheckout ? route('subscription.renew.checkout', $sub->plan_id) : route('subscription.history'),
        ];
    }

    /** Mesma conta do quadro "Pagamentos atrasados" da Tela Inicial. */
    private static function latePayments(User $personal): ?array
    {
        $late = Payment::where('personal_id', $personal->id)->recentlyLate()
            ->selectRaw('COUNT(*) as qty, SUM(amount) as total')->toBase()->first();
        $qty = (int) ($late->qty ?? 0);

        return $qty === 0 ? null : [
            'tone' => 'amber',
            'icon' => 'money',
            'title' => $qty === 1 ? '1 pagamento de aluno atrasado' : "{$qty} pagamentos de alunos atrasados",
            'text' => 'R$ ' . number_format((float) $late->total, 2, ',', '.') . ' em aberto. Toque para ver quem falta pagar.',
            'url' => route('personal.financial.payments', ['tab' => 'overdue']),
        ];
    }

    /** Uma linha por aluno que mandou fotos que o personal ainda não abriu. */
    private static function newPhotos(User $personal): array
    {
        return PhotoCheckin::with('student:id,name')
            ->where('personal_id', $personal->id)->where('sent_by', 'aluno')->whereNull('seen_at')
            ->whereIn('student_id', $personal->students()->select('users.id'))
            ->latest('id')->get()
            ->unique('student_id')->filter(fn ($c) => $c->student)->take(self::MAX_PHOTO_ROWS)
            ->map(fn ($c) => [
                'tone' => 'violet',
                'icon' => 'camera',
                'title' => $c->student->name . ' enviou fotos',
                'text' => 'Enviadas em ' . $c->created_at->format('d/m') . '. Toque para ver.',
                'url' => route('personal.students.show', ['student' => $c->student_id, 'aba' => 'fotos']),
            ])->values()->all();
    }
}
