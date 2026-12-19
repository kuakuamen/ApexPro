<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aba "Fotos" (consultoria online): cada envio de fotos do aluno (ou que o personal guardou)
 * vira um check-in com data, peso do dia, recado do aluno e o retorno do personal.
 * As fotos ficam no disco privado (sem link público).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photo_checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personal_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->date('taken_on');
            $table->decimal('weight', 5, 2)->nullable();
            $table->text('student_note')->nullable();
            $table->string('sent_by', 10)->default('aluno'); // aluno | personal
            $table->timestamp('seen_at')->nullable();        // quando o personal viu
            $table->text('feedback')->nullable();            // retorno do personal
            $table->timestamp('feedback_at')->nullable();
            $table->timestamp('feedback_read_at')->nullable(); // quando o aluno leu o retorno
            $table->timestamps();
            $table->index(['student_id', 'personal_id', 'taken_on']);
            $table->index(['personal_id', 'seen_at']);
        });

        Schema::create('checkin_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('photo_checkin_id')->constrained('photo_checkins')->cascadeOnDelete();
            $table->string('pose', 10)->default('outra'); // frente | lado | costas | outra
            $table->string('path');
            $table->string('mime', 100)->nullable();
            $table->unsignedInteger('size_bytes')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkin_photos');
        Schema::dropIfExists('photo_checkins');
    }
};
