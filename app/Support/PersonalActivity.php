<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Quantos personais estão ativos e inativos.
 *
 * Hoje: ativo = conta ligada (is_active) e com acesso à plataforma (assinatura válida ou parceiro isento),
 * a mesma regra que libera o login. Inativo = os demais cadastrados.
 *
 * Meses passados (o Apex não guardava esse histórico): usa o retrato diário (personal_snapshots) quando
 * existe; senão reconstrói pela assinatura: ativo no fim do mês se a assinatura já tinha começado
 * (starts_at, ou o cadastro) e ainda valia (expires_at ou grace_until no fim do mês ou depois).
 */
class PersonalActivity
{
    /** @return array{active:int, inactive:int, total:int} */
    public static function now(): array
    {
        $personals = User::where('role', 'personal')->with(['professionalSubscription', 'affiliate'])->get();
        $active = $personals->filter(fn (User $u) => $u->is_active && $u->hasActiveSubscription())->count();

        return ['active' => $active, 'inactive' => $personals->count() - $active, 'total' => $personals->count()];
    }

    /** Conta reconstruída para um momento do passado. */
    public static function at(Carbon $point, ?Collection $personals = null): array
    {
        $personals ??= User::where('role', 'personal')->with(['professionalSubscription', 'affiliate'])->get();
        $existing = $personals->filter(fn (User $u) => $u->created_at && $u->created_at->lte($point));
        $active = $existing->filter(fn (User $u) => self::wasActive($u, $point))->count();

        return ['active' => $active, 'inactive' => $existing->count() - $active, 'total' => $existing->count()];
    }

    public static function wasActive(User $u, Carbon $point): bool
    {
        if ($u->affiliate && $u->affiliate->exempt_from_subscription && $u->affiliate->created_at?->lte($point)) {
            return true;
        }
        $sub = $u->professionalSubscription;
        if (! $sub) {
            return false;
        }
        $start = $sub->starts_at ?? $u->created_at;
        $end = collect([$sub->expires_at, $sub->grace_until])->filter()->max();

        return $start && $end && $start->lte($point) && Carbon::parse($end)->gte($point);
    }

    /** Grava (ou atualiza) o retrato do dia. */
    public static function snapshot(?Carbon $day = null): array
    {
        $c = self::now();
        DB::table('personal_snapshots')->updateOrInsert(
            ['date' => ($day ?? now())->toDateString()],
            $c + ['updated_at' => now(), 'created_at' => now()]
        );

        return $c;
    }

    /** Último retrato gravado dentro do mês, se houver. */
    public static function snapshotForMonth(Carbon $month): ?array
    {
        $row = DB::table('personal_snapshots')
            ->whereBetween('date', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->orderByDesc('date')->first();

        return $row ? ['active' => (int) $row->active, 'inactive' => (int) $row->inactive, 'total' => (int) $row->total] : null;
    }
}
