<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** O que o aluno fez em cada série (carga e repetições), salvo ao concluir o exercício no app. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('workout_logs', 'sets_data')) {
            Schema::table('workout_logs', function (Blueprint $table) {
                $table->json('sets_data')->nullable()->after('completed_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('workout_logs', 'sets_data')) {
            Schema::table('workout_logs', function (Blueprint $table) {
                $table->dropColumn('sets_data');
            });
        }
    }
};
