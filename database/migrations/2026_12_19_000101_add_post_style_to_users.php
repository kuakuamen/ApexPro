<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Identidade visual do personal na "Imagem para postar" (cores, fontes, posição da logo, @ do Instagram). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'post_style')) {
            Schema::table('users', function (Blueprint $table) {
                $table->json('post_style')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'post_style')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('post_style');
            });
        }
    }
};
