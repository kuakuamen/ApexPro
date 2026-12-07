<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pagamento avulso: aluno pagou algo fora de um plano (aula extra, avaliação, consultoria pontual).
 * student_plan_id passa a aceitar vazio; o motivo fica em notes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('student_plan_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Só volta a ser obrigatório se não houver pagamentos avulsos gravados.
        if (\Illuminate\Support\Facades\DB::table('payments')->whereNull('student_plan_id')->exists()) {
            return;
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('student_plan_id')->nullable(false)->change();
        });
    }
};
