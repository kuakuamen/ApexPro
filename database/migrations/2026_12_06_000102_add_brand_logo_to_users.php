<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Logotipo do personal: aparece no topo dos PDFs que ele entrega ao aluno. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'brand_logo_path')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('brand_logo_path')->nullable()->after('profile_photo_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'brand_logo_path')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('brand_logo_path');
            });
        }
    }
};
