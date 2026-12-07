<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Análise postural escrita pelo próprio personal (aparece no PDF "Resultado da avaliação").
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('body_measurements', 'posture_notes')) {
            Schema::table('body_measurements', function (Blueprint $table) {
                $table->text('posture_notes')->nullable()->after('notes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('body_measurements', 'posture_notes')) {
            Schema::table('body_measurements', function (Blueprint $table) {
                $table->dropColumn('posture_notes');
            });
        }
    }
};
