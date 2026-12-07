<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lembrete diário das mensalidades no WhatsApp do personal.
 * pix_key: vai no texto pronto que o personal manda ao aluno.
 * billing_digest: liga/desliga o lembrete. billing_digest_sent_on: dia do último envio (não repete no mesmo dia).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('pix_key', 140)->nullable();
            $table->boolean('billing_digest')->default(true);
            $table->date('billing_digest_sent_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['pix_key', 'billing_digest', 'billing_digest_sent_on']);
        });
    }
};
