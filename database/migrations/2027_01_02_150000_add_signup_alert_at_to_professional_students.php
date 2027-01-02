<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Aviso do sininho: quando o aluno se cadastrou pelo link e o personal ainda não abriu a página dele. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('professional_students', 'signup_alert_at')) {
            Schema::table('professional_students', function (Blueprint $table) {
                $table->timestamp('signup_alert_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('professional_students', 'signup_alert_at')) {
            Schema::table('professional_students', function (Blueprint $table) {
                $table->dropColumn('signup_alert_at');
            });
        }
    }
};
