<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Verifica inadimplência e suspende alunos com +5 dias de atraso — roda diariamente à meia-noite
Schedule::command('financial:suspend-overdue')->dailyAt('00:00');

// Assinaturas do Apex: confere com o Asaas o que o aviso de pagamento possa ter perdido (antes do bloqueio das 6h)
Schedule::command('subscription:sync-asaas')->dailyAt('05:30')->when(fn () => (bool) config('services.asaas.api_key'));

// Verifica assinaturas de profissionais vencidas e suspende após grace period
Schedule::command('subscription:check-overdue')->dailyAt('06:00');

// Apex Pay: confere com o Asaas o que o webhook possa ter perdido
Schedule::command('apexpay:sync')->dailyAt('05:00')->when(fn () => config('apexpay.driver') === 'asaas');

// Remove usuários criados via PIX que não pagaram e o QR Code expirou
Schedule::command('subscriptions:cleanup-abandoned-pix')->everyFiveMinutes();

// Afiliados: comissão com 30 dias sem estorno passa de "a liberar" para "disponível"
Artisan::command('affiliates:release', function () {
    $this->info(\App\Support\Affiliates::releaseDue() . ' comissão(ões) liberada(s).');
})->purpose('Libera as comissões de afiliados que passaram do prazo de proteção contra estorno');
Schedule::command('affiliates:release')->dailyAt('04:30');

// Retrato diário de personais ativos e inativos (gráfico do dashboard do admin)
Artisan::command('admin:snapshot-personals', function () {
    $c = \App\Support\PersonalActivity::snapshot();
    $this->info("Personais hoje: {$c['active']} ativos, {$c['inactive']} inativos, {$c['total']} no total.");
})->purpose('Grava quantos personais estão ativos e inativos hoje');
Schedule::command('admin:snapshot-personals')->dailyAt('23:50');

// Mensagens programadas do personal para os alunos: notificação no app (quem ligou) e link pronto no recado da manhã (quem não ligou)
Artisan::command('messages:send-scheduled', function () {
    foreach (\App\Support\ScheduledMessages::due() as $m) {
        $r = \App\Support\ScheduledMessages::run($m);
        $this->info("Mensagem {$m->id}: {$r['push']} por notificação, {$r['link']} pelo link do recado.");
    }
})->purpose('Dispara as mensagens programadas que chegaram na data e hora');
Schedule::command('messages:send-scheduled')->everyFiveMinutes()->withoutOverlapping();

// Gera a chave das notificações (uma vez só, vai no .env como VAPID_PRIVATE_KEY)
Artisan::command('push:vapid', function () {
    $this->line('VAPID_PRIVATE_KEY=' . \App\Services\WebPush::generatePrivateKey());
})->purpose('Gera a chave das notificações no celular do aluno');
