<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Apex Pay: antecipações do cartão pedidas pelo personal. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anticipations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personal_id')->constrained('users')->cascadeOnDelete();
            $table->string('gateway_id')->unique();
            $table->string('gateway_payment_id')->index(); // o pagamento antecipado
            $table->decimal('amount', 10, 2); // líquido do personal antes da taxa de antecipação
            $table->decimal('fee', 10, 2)->default(0);
            // PENDING | SCHEDULED | CREDITED | DEBITED | OVERDUE | DENIED | CANCELLED (nomes do Asaas)
            $table->string('status', 20);
            $table->text('denial')->nullable();
            $table->timestamp('credited_at')->nullable(); // a taxa já foi descontada do pagamento
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anticipations');
    }
};
