<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Limite de uso de IA por personal (painel + WhatsApp juntos).
 * Dia renova à meia-noite e semana toda segunda-feira, no horário de Brasília.
 */
class AiQuotaService
{
    private const TZ = 'America/Sao_Paulo';

    public function dailyLimit(): int
    {
        return max(1, (int) config('services.ai_quota.daily', 20));
    }

    public function weeklyLimit(): int
    {
        return max(1, (int) config('services.ai_quota.weekly', 80));
    }

    /** Admin não tem limite; o limite vale para personal e nutri. */
    public function applies(?User $user): bool
    {
        return $user !== null && in_array($user->role, ['personal', 'nutri'], true);
    }

    public function status(User $user): array
    {
        $now = CarbonImmutable::now(self::TZ);
        $dayStart = $now->startOfDay();
        $weekStart = $now->startOfWeek(CarbonImmutable::MONDAY);

        $usedWeek = $this->countSince($user, $weekStart);
        $usedDay = $this->countSince($user, $dayStart);

        $dayLeft = max(0, $this->dailyLimit() - $usedDay);
        $weekLeft = max(0, $this->weeklyLimit() - $usedWeek);
        $remaining = min($dayLeft, $weekLeft);

        $blockedBy = null;
        $resetsAt = null;
        if ($remaining === 0) {
            $blockedBy = $weekLeft === 0 ? 'week' : 'day';
            $resetsAt = $blockedBy === 'week' ? $weekStart->addWeek() : $dayStart->addDay();
        }

        return [
            'daily_limit' => $this->dailyLimit(),
            'weekly_limit' => $this->weeklyLimit(),
            'used_today' => $usedDay,
            'used_this_week' => $usedWeek,
            'remaining' => $remaining,
            'remaining_today' => $dayLeft,
            'remaining_this_week' => $weekLeft,
            'blocked_by' => $blockedBy,
            'resets_at' => $resetsAt?->toIso8601String(),
        ];
    }

    public function message(array $status): string
    {
        if ($status['blocked_by'] === 'week') {
            return 'Você usou as ' . $status['weekly_limit'] . ' análises de IA desta semana. '
                . 'O limite renova na segunda-feira à meia-noite. Cadastros, medidas e financeiro continuam liberados.';
        }

        return 'Você usou as ' . $status['daily_limit'] . ' análises de IA de hoje. '
            . 'O limite renova à meia-noite. Cadastros, medidas e financeiro continuam liberados.';
    }

    public function record(User $user, string $kind, string $channel): void
    {
        DB::table('ai_usages')->insert([
            'user_id' => $user->id,
            'kind' => mb_substr($kind, 0, 40),
            'channel' => mb_substr($channel, 0, 20),
            'created_at' => now(),
        ]);
    }

    /**
     * record() grava created_at com now(), ou seja, no fuso do app (config app.timezone).
     * Por isso a comparação precisa ser no mesmo fuso — antes era em UTC e o dia só renovava às 3h.
     */
    private function countSince(User $user, CarbonImmutable $since): int
    {
        return DB::table('ai_usages')
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $since->setTimezone(config('app.timezone'))->toDateTimeString())
            ->count();
    }
}
