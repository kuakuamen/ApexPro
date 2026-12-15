<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Apex Pay: subconta do personal no gateway, cobranças feitas pelo app e valores líquidos dos pagamentos. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gateway_accounts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique(); // vai no endereço do webhook
            $table->foreignId('personal_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('provider', 20)->default('asaas');
            $table->string('account_id')->nullable();
            $table->string('wallet_id')->nullable();
            $table->text('api_key')->nullable();       // criptografada
            $table->text('webhook_token');             // criptografado
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->timestamps();
        });

        Schema::create('app_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gateway_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('student_plan_id')->nullable()->constrained('student_plans')->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete(); // só no Pix avulso
            $table->string('method', 10); // card (recorrente) | pix (avulso)
            $table->decimal('amount', 10, 2);
            // checkout | active | past_due | paid | cancelled | expired
            $table->string('status', 20)->default('checkout');
            $table->string('checkout_id')->nullable()->index();
            $table->text('checkout_url')->nullable();
            $table->timestamp('checkout_expires_at')->nullable();
            $table->string('provider_subscription_id')->nullable()->unique();
            $table->string('card_brand', 30)->nullable();
            $table->string('card_last4', 4)->nullable();
            $table->string('cancel_reason', 20)->nullable(); // student | plan_changed | ended
            $table->text('invoice_url')->nullable(); // fatura em aberto quando o cartão é recusado
            $table->timestamps();
        });

        Schema::create('gateway_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gateway_account_id')->constrained()->cascadeOnDelete();
            $table->string('event_id')->unique();
            $table->string('event', 80);
            $table->timestamps();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('gateway_payment_id')->nullable()->unique();
            $table->decimal('gateway_fee', 10, 2)->nullable();
            $table->decimal('apex_fee', 10, 2)->nullable();
            $table->decimal('net_amount', 10, 2)->nullable();
            $table->date('available_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['gateway_payment_id']);
            $table->dropColumn(['gateway_payment_id', 'gateway_fee', 'apex_fee', 'net_amount', 'available_at']);
        });
        Schema::dropIfExists('gateway_events');
        Schema::dropIfExists('app_charges');
        Schema::dropIfExists('gateway_accounts');
    }
};
