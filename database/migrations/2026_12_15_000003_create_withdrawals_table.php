<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Apex Pay: saques pedidos pelo personal. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gateway_accounts', function (Blueprint $table) {
            $table->text('payout')->nullable(); // para onde vai o saque, criptografado
        });
        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gateway_account_id')->constrained()->cascadeOnDelete();
            $table->uuid('reference')->unique(); // um por formulário aberto: o mesmo envio nunca saca duas vezes
            $table->string('gateway_id')->nullable()->unique();
            $table->decimal('amount', 10, 2);
            $table->string('destination', 80); // só para mostrar, com os números escondidos
            // UNKNOWN (sem resposta do Asaas) | PENDING | SCHEDULED | BANK_PROCESSING | BLOCKED | DONE | FAILED | CANCELLED (nomes do Asaas)
            $table->string('status', 20)->default('UNKNOWN');
            $table->boolean('authorized')->default(true); // false = falta o dono confirmar no Asaas
            $table->text('fail_reason')->nullable();
            $table->text('receipt_url')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
        Schema::table('gateway_accounts', fn (Blueprint $table) => $table->dropColumn('payout'));
    }
};
