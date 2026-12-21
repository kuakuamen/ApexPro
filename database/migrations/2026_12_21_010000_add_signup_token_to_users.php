<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Link de cadastro do personal: o aluno abre /cadastro/{token}, preenche os dados, escolhe o plano e paga. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'signup_token')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('signup_token', 32)->nullable()->unique();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'signup_token')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['signup_token']);
                $table->dropColumn('signup_token');
            });
        }
    }
};
