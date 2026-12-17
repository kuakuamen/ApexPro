<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Repasse ao afiliado: junta as comissões pagas de uma vez e gera o recibo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliate_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('affiliate_id')->constrained()->cascadeOnDelete();
            $table->string('number', 20)->unique(); // número do recibo, ex.: 2026-0001
            $table->string('token', 64)->unique(); // link do recibo para o afiliado abrir sem login
            $table->decimal('total', 10, 2);
            $table->string('method', 20)->default('pix');
            $table->string('reference')->nullable(); // ID da transação Pix ou observação
            $table->timestamp('paid_at');
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('affiliate_commissions', function (Blueprint $table) {
            $table->foreignId('affiliate_payout_id')->nullable()->after('paid_by')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('affiliate_commissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('affiliate_payout_id');
        });
        Schema::dropIfExists('affiliate_payouts');
    }
};
