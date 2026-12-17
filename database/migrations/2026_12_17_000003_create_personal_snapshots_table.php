<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Retrato diário de quantos personais estão ativos e inativos (gráfico do dashboard do admin). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_snapshots', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->unsignedInteger('active');
            $table->unsignedInteger('inactive');
            $table->unsignedInteger('total');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_snapshots');
    }
};
