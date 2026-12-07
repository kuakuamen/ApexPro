<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Modelos que o personal salvou na Biblioteca a partir de um treino ou dieta (só ele vê os dele). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('library_templates')) {
            return;
        }
        Schema::create('library_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 10); // treino | dieta
            $table->string('name');
            $table->string('goal')->nullable();
            $table->text('description')->nullable();
            $table->json('categories')->nullable();
            $table->json('data'); // treino: {days:[...]} · dieta: {meals:[...]}
            $table->timestamps();
            $table->index(['owner_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_templates');
    }
};
