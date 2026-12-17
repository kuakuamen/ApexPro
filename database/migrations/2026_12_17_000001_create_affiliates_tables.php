<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Programa de afiliados: quem indica, quem foi indicado e as comissões. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            // parceiro = indicado pelo dono, pode ser isento da mensalidade | afiliado = programa aberto, continua pagando
            $table->string('type', 20)->default('afiliado');
            $table->string('code', 30)->unique(); // cupom e código do link, em maiúsculas
            $table->decimal('commission_percent', 5, 2)->default(20);
            $table->decimal('discount_percent', 5, 2)->default(10);
            $table->string('status', 20)->default('ativo'); // ativo | pausado
            $table->boolean('exempt_from_subscription')->default(false); // marcado pelo admin
            $table->string('asaas_wallet_id')->nullable(); // para o split automático no futuro (ainda não usado)
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('affiliate_referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('affiliate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('referred_user_id')->unique()->constrained('users')->cascadeOnDelete(); // um indicador por cliente
            $table->string('source', 10)->default('cupom'); // cupom | link
            $table->string('code', 30);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('full_price', 10, 2)->nullable(); // preço cheio do plano escolhido
            $table->decimal('first_charge_value', 10, 2)->nullable(); // valor com desconto da 1ª cobrança
            $table->timestamp('full_price_restored_at')->nullable(); // assinatura no cartão voltou ao preço cheio no Asaas
            $table->timestamps();
        });

        Schema::create('affiliate_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('affiliate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('affiliate_referral_id')->constrained()->cascadeOnDelete();
            $table->foreignId('referred_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('asaas_payment_id')->unique(); // um pagamento do Asaas gera no máximo uma comissão
            $table->decimal('payment_value', 10, 2);
            $table->decimal('commission_percent', 5, 2);
            $table->decimal('amount', 10, 2);
            $table->string('status', 20)->default('a_liberar'); // a_liberar | disponivel | pago | cancelado
            $table->timestamp('payment_confirmed_at')->nullable();
            $table->timestamp('release_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
            $table->index(['affiliate_id', 'status']);
        });

        // Afiliado que não é personal (ex.: influenciador): papel próprio, só vê a área de afiliados
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin','personal','nutri','aluno','affiliate') NOT NULL DEFAULT 'aluno'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_commissions');
        Schema::dropIfExists('affiliate_referrals');
        Schema::dropIfExists('affiliates');
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin','personal','nutri','aluno') NOT NULL DEFAULT 'aluno'");
        }
    }
};
