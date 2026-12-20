<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Refeições substitutas: 0 = alimento da refeição; 1, 2, 3... = alimento da substituta 1, 2, 3 (não entram no total do dia). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diet_foods', function (Blueprint $table) {
            $table->unsignedTinyInteger('substitute')->default(0)->after('observation');
        });
    }

    public function down(): void
    {
        Schema::table('diet_foods', function (Blueprint $table) {
            $table->dropColumn('substitute');
        });
    }
};
