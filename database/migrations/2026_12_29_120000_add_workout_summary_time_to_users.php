<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Horário em que cada personal recebe o resumo dos treinos no WhatsApp (padrão 5h). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'workout_summary_time')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('workout_summary_time', 5)->default('05:00');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'workout_summary_time')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('workout_summary_time');
            });
        }
    }
};
