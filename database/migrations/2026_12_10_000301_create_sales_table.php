<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Vendas do aluno (como no Next Fit): cada contrato novo é uma venda — aluno novo, aluno inativo que
 * voltou, troca de plano. Renovar (receber a mensalidade) não gera venda.
 * Excluir a venda não mexe no que já foi recebido: o caixa só muda com estorno.
 * Os planos que já existem ganham a 1ª venda, com a data de início do plano.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personal_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_plan_id')->nullable()->constrained('student_plans')->nullOnDelete();
            $table->foreignId('financial_plan_id')->nullable()->constrained('financial_plans')->nullOnDelete();
            $table->string('plan_name');
            $table->decimal('amount', 10, 2);
            $table->date('sold_at');
            $table->date('ended_at')->nullable();
            $table->string('end_reason', 160)->nullable();
            $table->timestamps();
            $table->index(['personal_id', 'student_id']);
        });

        $plans = DB::table('student_plans as sp')
            ->leftJoin('financial_plans as fp', 'fp.id', '=', 'sp.financial_plan_id')
            ->get(['sp.id', 'sp.personal_id', 'sp.student_id', 'sp.financial_plan_id', 'sp.price', 'sp.start_date', 'sp.created_at', 'fp.name', 'fp.price as plan_price']);

        foreach ($plans as $sp) {
            DB::table('sales')->insert([
                'personal_id'       => $sp->personal_id,
                'student_id'        => $sp->student_id,
                'student_plan_id'   => $sp->id,
                'financial_plan_id' => $sp->financial_plan_id,
                'plan_name'         => $sp->name ?? 'Plano',
                'amount'            => $sp->price ?? $sp->plan_price ?? 0,
                'sold_at'           => $sp->start_date ?? substr((string) $sp->created_at, 0, 10),
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
