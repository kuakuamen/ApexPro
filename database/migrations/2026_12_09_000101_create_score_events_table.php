<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pontos do ranking dos alunos. Uma linha por aluno, tipo e dia:
 *  - treino: ao finalizar o treino (1 por dia);
 *  - dieta:  resposta do "Como foi sua dieta hoje?" (1 por dia, pode trocar a resposta no mesmo dia).
 * O ranking soma os pontos do mês atual (zera todo mês; o histórico fica guardado).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('score_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 20);            // treino | dieta
            $table->date('date');
            $table->unsignedSmallInteger('points')->default(0);
            $table->string('detail', 120)->nullable(); // nome da sessão ou resposta da dieta (tudo|parte|nao)
            $table->timestamps();
            $table->unique(['student_id', 'type', 'date']);
            $table->index(['date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('score_events');
    }
};
