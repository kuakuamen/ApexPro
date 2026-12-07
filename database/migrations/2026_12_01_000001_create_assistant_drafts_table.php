<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rascunhos do assistente do WhatsApp: resultado da IA (avaliação postural, treino, dieta)
 * aguardando "aprovar" ou "ajustar" do personal. No painel web isso vive na sessão;
 * no WhatsApp precisa sobreviver entre mensagens.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistant_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personal_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 30); // ai_assessment | ai_workout | ai_diet
            $table->json('input')->nullable();   // goal, experience_level, notes, days_per_week...
            $table->json('result');              // JSON devolvido pela IA (já normalizado)
            $table->json('image_paths')->nullable(); // {front, side_right, side_left, back, extras[]}
            $table->string('status', 20)->default('pending'); // pending | approved | discarded
            $table->unsignedBigInteger('approved_record_id')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['personal_id', 'status'], 'idx_assistant_drafts_personal_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assistant_drafts');
    }
};
