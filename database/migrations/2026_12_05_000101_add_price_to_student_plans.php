<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Valor próprio do aluno no plano (ex.: desconto fixo para um aluno).
 * Vazio = usa o valor do plano.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_plans', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable()->after('financial_plan_id');
        });
    }

    public function down(): void
    {
        Schema::table('student_plans', function (Blueprint $table) {
            $table->dropColumn('price');
        });
    }
};
