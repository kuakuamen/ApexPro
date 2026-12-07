<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agenda do personal: avaliações, aulas, reposições etc.
 * Pode ser preenchida pelo painel ou pelo assessor Apex no WhatsApp,
 * e o personal recebe um lembrete no WhatsApp 1 hora antes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agenda_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personal_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('person_name', 120)->nullable(); // quando a pessoa não é aluno cadastrado
            $table->string('type', 20)->default('outro');  // avaliacao | aula | reposicao | consulta | outro
            $table->string('title', 160);
            $table->dateTime('starts_at');
            $table->text('notes')->nullable();
            $table->string('status', 12)->default('scheduled'); // scheduled | done | cancelled
            $table->string('source', 12)->default('painel');    // painel | whatsapp
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamps();

            $table->index(['personal_id', 'starts_at'], 'idx_agenda_personal_starts');
            $table->index(['status', 'reminder_sent_at', 'starts_at'], 'idx_agenda_reminders');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agenda_events');
    }
};
