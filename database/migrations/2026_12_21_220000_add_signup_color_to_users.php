<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cor da página do link de cadastro (o personal escolhe de acordo com a logo dele). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'signup_color')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('signup_color', 7)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'signup_color')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('signup_color');
            });
        }
    }
};
