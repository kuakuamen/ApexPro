<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Regra do personal para o treino do aluno que não pagou:
 * block_students = trava o treino; block_after_days = dias de tolerância depois do vencimento (0 = no dia seguinte).
 * student_plans.never_block = este aluno nunca é travado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('block_students')->default(true);
            $table->unsignedTinyInteger('block_after_days')->default(0);
        });
        Schema::table('student_plans', function (Blueprint $table) {
            $table->boolean('never_block')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['block_students', 'block_after_days']));
        Schema::table('student_plans', fn (Blueprint $t) => $t->dropColumn('never_block'));
    }
};
