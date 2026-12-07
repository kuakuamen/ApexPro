<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Treino finalizado pelo aluno no app ("Finalizar treino"), com a nota e o recado opcionais.
 * Aparece no painel do personal ("Treinos de hoje") e no resumo das 20h no WhatsApp dele.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workout_checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('personal_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('workout_plan_id')->nullable()->constrained('workout_plans')->nullOnDelete();
            $table->foreignId('workout_day_id')->nullable()->constrained('workout_days')->nullOnDelete();
            $table->string('day_name', 120)->nullable();
            $table->date('date');
            $table->unsignedSmallInteger('exercises_done')->default(0);
            $table->unsignedSmallInteger('exercises_total')->default(0);
            $table->unsignedInteger('duration_sec')->nullable();
            $table->string('rating', 20)->nullable();   // pesado | ok | bom | excelente
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'workout_day_id', 'date']);
            $table->index(['personal_id', 'date']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('workout_summary')->default(true);
            $table->date('workout_summary_sent_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workout_checkins');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['workout_summary', 'workout_summary_sent_on']);
        });
    }
};
