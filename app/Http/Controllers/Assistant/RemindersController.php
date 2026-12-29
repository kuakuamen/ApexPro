<?php

namespace App\Http\Controllers\Assistant;

use App\Http\Controllers\Controller;
use App\Models\AgendaEvent;
use App\Services\AgendaService;
use App\Support\BrazilPhone;
use Illuminate\Http\JsonResponse;

/**
 * Lembretes da agenda, consumidos pelo script apex-lembretes.mjs na VPS do robô
 * (roda a cada 5 minutos, manda no WhatsApp do personal e confirma o envio).
 * Autenticação: só o token do assistente (não há remetente).
 */
class RemindersController extends Controller
{
    public function due(AgendaService $agenda): JsonResponse
    {
        $items = $agenda->dueReminders()->map(fn (AgendaEvent $e) => [
            'id' => $e->id,
            'to' => BrazilPhone::whatsappId($e->personal->phone),
            'message' => $e->reminderText(),
            'starts_at' => $e->starts_at->format('Y-m-d H:i'),
        ])->values();

        return response()->json(['ok' => true, 'reminders' => $items]);
    }

    /** Lembrete das mensalidades: um por personal por dia, a partir das 8h. */
    public function billingDue(): JsonResponse
    {
        $items = \App\Support\BillingDigest::due()->map(fn ($r) => [
            'id' => $r['personal']->id,
            'to' => BrazilPhone::whatsappId($r['personal']->phone),
            'message' => \App\Support\BillingDigest::message($r['personal'], $r['items'], null, $r['inactive'], $r['scheduled']),
            'count' => $r['items']->count() + $r['inactive']->count() + $r['scheduled']->sum(fn ($s) => $s['students']->count()),
        ])->values();

        return response()->json(['ok' => true, 'digests' => $items]);
    }

    public function billingSent(int $personal): JsonResponse
    {
        $updated = \App\Models\User::where('id', $personal)->where('role', 'personal')
            ->update(['billing_digest_sent_on' => now()->toDateString()]);

        return response()->json(['ok' => true, 'updated' => (bool) $updated]);
    }

    /** Resumo dos treinos, no horário que cada personal escolheu (padrão 5h, com o dia anterior). */
    public function summaryDue(): JsonResponse
    {
        $items = \App\Support\WorkoutSummary::due()->map(fn ($r) => [
            'id' => $r['personal']->id,
            'to' => BrazilPhone::whatsappId($r['personal']->phone),
            'message' => \App\Support\WorkoutSummary::message($r['personal'], $r['checkins'], $r['diets'], $r['day']),
            'count' => $r['checkins']->count() + $r['diets']->count(),
        ])->values();

        return response()->json(['ok' => true, 'summaries' => $items]);
    }

    public function summarySent(int $personal): JsonResponse
    {
        $p = \App\Models\User::where('role', 'personal')->find($personal);
        $updated = $p?->forceFill(['workout_summary_sent_on' => \App\Support\WorkoutSummary::sentDay($p)->toDateString()])->save();

        return response()->json(['ok' => true, 'updated' => (bool) $updated]);
    }

    public function markSent(int $event): JsonResponse
    {
        $updated = AgendaEvent::where('id', $event)->whereNull('reminder_sent_at')
            ->update(['reminder_sent_at' => now()]);

        return response()->json(['ok' => true, 'updated' => (bool) $updated]);
    }
}
