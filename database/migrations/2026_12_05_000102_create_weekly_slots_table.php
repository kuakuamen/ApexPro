<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Horários fixos da semana (a "planilha" do personal): aluno X segunda, quarta e sexta às 07:00.
 * Uma linha por dia da semana.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personal_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('person_name', 120)->nullable();
            $table->unsignedTinyInteger('weekday'); // 1 = segunda ... 7 = domingo
            $table->time('start_time');
            $table->unsignedSmallInteger('duration_min')->default(60);
            $table->string('notes', 200)->nullable();
            $table->timestamps();
            $table->index(['personal_id', 'weekday', 'start_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_slots');
    }
};
