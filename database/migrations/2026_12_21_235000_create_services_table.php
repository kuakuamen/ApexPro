<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Serviços avulsos do personal (aula avulsa, avaliação...): paga uma vez, sem plano e sem renovação. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personal_id')->constrained('users')->cascadeOnDelete();
            $t->string('name', 120);
            $t->string('description', 255)->nullable();
            $t->decimal('price', 10, 2);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::table('payments', fn (Blueprint $t) => $t->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $t) => $t->dropConstrainedForeignId('service_id'));
        Schema::dropIfExists('services');
    }
};
