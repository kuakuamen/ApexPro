<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Meus vídeos" (Biblioteca): vídeos que o personal grava dos exercícios.
 * No treino do aluno ele pode trocar o GIF da plataforma por um destes vídeos, exercício por exercício.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_videos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 120);            // nome do exercício
            $table->string('name_key', 140)->index(); // nome normalizado, para achar o vídeo do exercício
            $table->string('muscle_group', 40)->nullable();
            $table->string('path');                 // disco "public": personal-videos/{user}/xxx.mp4
            $table->string('poster_path')->nullable(); // 1º quadro em JPG (lista, PDF)
            $table->unsignedSmallInteger('duration_seconds')->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->timestamps();
            $table->index(['user_id', 'name_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_videos');
    }
};
