<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Histórico das mudanças de plano do aluno, com o motivo anotado pelo personal. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_plan_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personal_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('action', 20); // vinculou | trocou | alterou | encerrou
            $table->string('from_plan')->nullable();
            $table->string('to_plan')->nullable();
            $table->decimal('from_price', 10, 2)->nullable();
            $table->decimal('to_price', 10, 2)->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->index(['personal_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_plan_changes');
    }
};
