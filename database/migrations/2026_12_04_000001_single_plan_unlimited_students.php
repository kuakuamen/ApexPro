<?php

use App\Support\ApexPlans;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plano único (mensal R$ 97 / anual R$ 970) com alunos ilimitados.
 * Não apaga nada: desativa os planos antigos e libera alunos ilimitados para todos os personals.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('plan_configs')) {
            DB::table('plan_configs')
                ->whereNotIn('plan_id', [ApexPlans::MONTHLY, ApexPlans::YEARLY])
                ->update(['is_active' => false, 'updated_at' => now()]);

            foreach (ApexPlans::defaults() as $plan) {
                DB::table('plan_configs')->updateOrInsert(
                    ['plan_id' => $plan['id']],
                    [
                        'name' => $plan['name'],
                        'price' => $plan['price'],
                        'max_students' => ApexPlans::UNLIMITED,
                        'features' => json_encode($plan['features'], JSON_UNESCAPED_UNICODE),
                        'is_active' => true,
                        'discount_percent' => null,
                        'discount_expires_at' => null,
                        'color' => $plan['color'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }

        DB::table('users')->where('role', 'personal')->update(['max_students' => ApexPlans::UNLIMITED]);
        DB::table('professional_subscriptions')->update(['max_students' => ApexPlans::UNLIMITED]);
    }

    public function down(): void
    {
        if (Schema::hasTable('plan_configs')) {
            DB::table('plan_configs')
                ->whereIn('plan_id', [ApexPlans::MONTHLY, ApexPlans::YEARLY])
                ->update(['is_active' => false, 'updated_at' => now()]);
        }
    }
};
