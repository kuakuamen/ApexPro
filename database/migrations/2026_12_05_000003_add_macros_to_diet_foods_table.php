<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Macros por alimento (gramas). As kcal continuam em `calories`. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diet_foods', function (Blueprint $table) {
            $table->decimal('protein', 6, 1)->nullable()->after('calories');
            $table->decimal('carbs', 6, 1)->nullable()->after('protein');
            $table->decimal('fat', 6, 1)->nullable()->after('carbs');
        });
    }

    public function down(): void
    {
        Schema::table('diet_foods', function (Blueprint $table) {
            $table->dropColumn(['protein', 'carbs', 'fat']);
        });
    }
};
