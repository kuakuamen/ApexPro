<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mensagens programadas do personal para os alunos:
 * - push_subscriptions: celulares dos alunos que ligaram as notificações do app;
 * - scheduled_messages: o texto, para quem vai, de quantos em quantos dias e a hora;
 * - scheduled_message_sends: cada envio (por notificação ou pelo link pronto no WhatsApp do personal).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('push_subscriptions')) {
            Schema::create('push_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->text('endpoint');
                $table->char('endpoint_hash', 64)->unique();
                $table->string('p256dh', 200);
                $table->string('auth', 100);
                $table->string('user_agent', 255)->nullable();
                $table->timestamp('last_success_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('scheduled_messages')) {
            Schema::create('scheduled_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('personal_id')->constrained('users')->cascadeOnDelete();
                $table->text('body');
                $table->string('audience', 10)->default('all'); // all | selected
                $table->json('student_ids')->nullable();
                $table->unsignedSmallInteger('every_days')->default(7);
                $table->string('send_time', 5)->default('08:00');
                $table->date('next_run_on');
                $table->date('last_run_on')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->index(['is_active', 'next_run_on']);
            });
        }

        if (! Schema::hasTable('scheduled_message_sends')) {
            Schema::create('scheduled_message_sends', function (Blueprint $table) {
                $table->id();
                $table->foreignId('scheduled_message_id')->constrained('scheduled_messages')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->date('run_on');
                $table->string('channel', 10); // push | link
                $table->timestamps();
                $table->unique(['scheduled_message_id', 'student_id', 'run_on'], 'sms_msg_student_day');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_message_sends');
        Schema::dropIfExists('scheduled_messages');
        Schema::dropIfExists('push_subscriptions');
    }
};
