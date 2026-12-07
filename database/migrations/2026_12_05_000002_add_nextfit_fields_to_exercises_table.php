<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Campos do editor de treino no estilo Next Fit:
 * - exercise_type: 'reps' (repetições) ou 'seconds' (isométrico, prancha...). O valor fica em `reps`.
 * - load: carga em kg por série, ex.: "20/22/24".
 * - group_key: exercícios com a mesma chave no mesmo dia formam um conjugado (bi-set, tri-set).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->string('exercise_type', 10)->default('reps')->after('reps');
            $table->string('load', 60)->nullable()->after('exercise_type');
            $table->string('group_key', 40)->nullable()->after('load');
        });
    }

    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->dropColumn(['exercise_type', 'load', 'group_key']);
        });
    }
};
