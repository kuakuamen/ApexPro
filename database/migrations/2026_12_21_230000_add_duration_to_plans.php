<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Duração do plano: quantas cobranças ele tem. Vazio = renova sozinho (como sempre foi); 1 = uma vez só (aula avulsa).
 * No aluno, charges_left conta as cobranças que ainda faltam a partir do próximo vencimento; 0 = não tem mais nenhuma.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_plans', fn (Blueprint $t) => $t->unsignedSmallInteger('duration_cycles')->nullable());
        Schema::table('student_plans', function (Blueprint $t) {
            $t->unsignedSmallInteger('duration_cycles')->nullable();
            $t->unsignedSmallInteger('charges_left')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('financial_plans', fn (Blueprint $t) => $t->dropColumn('duration_cycles'));
        Schema::table('student_plans', fn (Blueprint $t) => $t->dropColumn(['duration_cycles', 'charges_left']));
    }
};
