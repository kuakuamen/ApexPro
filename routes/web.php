<?php

use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PhotoController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\WorkoutPlanController;
use App\Http\Controllers\DietPlanController;

use App\Http\Controllers\PersonalController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\AiAssessmentController; // Importar o novo controller
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\FinancialController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\AsaasWebhookController;
use Illuminate\Support\Facades\Auth;


// Webhook Mercado Pago (sem CSRF, sem auth)
Route::post('/webhooks/mercadopago', [WebhookController::class, 'handle'])->name('webhook.mercadopago');

// Apex Pay: avisos das cobranças dos alunos (token próprio de cada personal)
Route::post('/webhooks/apex-pay/{uuid}', [\App\Http\Controllers\ApexPayWebhookController::class, 'handle'])->whereUuid('uuid')->name('webhook.apexpay');

// Webhook Asaas (sem CSRF, sem auth)
Route::post('/webhooks/asaas', [AsaasWebhookController::class, 'handle'])->name('webhook.asaas');

// Rotas de Assinatura (PÃƒÂºblicas)
Route::get('/planos', [SubscriptionController::class, 'index'])->name('plans.index');
// Link do lembrete das mensalidades (vai no WhatsApp do personal): abre a conversa com o aluno e o texto pronto
Route::get('/cobrar/{kind}/{id}/{sig}', [\App\Http\Controllers\BillingReminderController::class, 'message'])
    ->whereIn('kind', ['s', 'p', 'a'])->whereNumber('id')->where('sig', '[a-f0-9]{12}')->middleware('throttle:60,1')->name('billing.message');
// Link da mensagem programada (vai no recado da manhã do personal): abre a conversa com o aluno e o texto pronto
Route::get('/mensagem/{message}/{student}/{sig}', [\App\Http\Controllers\ScheduledMessageController::class, 'whatsapp'])
    ->whereNumber('message')->whereNumber('student')->where('sig', '[a-f0-9]{12}')->middleware('throttle:60,1')->name('scheduled-message.whatsapp');
Route::get('/planos/{plan}/checkout', [SubscriptionController::class, 'checkout'])->name('plans.checkout');
Route::post('/planos/{plan}/process', [SubscriptionController::class, 'processPayment'])->name('plans.process');
Route::get('/cupom/{code}', [SubscriptionController::class, 'checkCoupon'])->where('code', '[A-Za-z0-9]{1,30}')->middleware('throttle:30,1')->name('coupon.check');
Route::post('/planos/{plan}/card-test', [SubscriptionController::class, 'processCardTest'])->name('plans.card-test');
Route::get('/assinatura/cadastro', [SubscriptionController::class, 'showRegisterForm'])->name('subscription.register');
Route::post('/assinatura/cadastro', [SubscriptionController::class, 'storePersonal'])->name('subscription.store');
Route::get('/assinatura/status/{ref}', [SubscriptionController::class, 'checkStatus'])->name('subscription.status');
Route::get('/assinatura/pix/{ref}', [SubscriptionController::class, 'pixWaiting'])->name('subscription.pix-waiting');
Route::get('/assinatura/resultado/{ref}', [SubscriptionController::class, 'paymentResult'])->name('subscription.payment-result');

// Link de cadastro do personal: o aluno preenche dados, endereço, plano e paga (sem login)
Route::get('/cadastro/{token}', [\App\Http\Controllers\StudentSignupController::class, 'show'])->where('token', '[a-z0-9]{6,32}')->middleware('throttle:60,1')->name('student-signup.show');
Route::post('/cadastro/{token}', [\App\Http\Controllers\StudentSignupController::class, 'store'])->where('token', '[a-z0-9]{6,32}')->middleware('throttle:10,1')->name('student-signup.store');
Route::get('/cadastro-concluido', [\App\Http\Controllers\StudentSignupController::class, 'done'])->middleware('auth')->name('student-signup.done');

// Link assinado para aluno responder anamnese nutricional (sem login)
Route::middleware('signed')->group(function () {
    Route::get('/anamnese/nutricional/{professional}/{student}', [DietPlanController::class, 'showAnamnesisLinkForm'])->name('diets.anamnesis-link.show');
    Route::post('/anamnese/nutricional/{professional}/{student}', [DietPlanController::class, 'submitAnamnesisLinkForm'])->name('diets.anamnesis-link.submit');
    Route::get('/dietas/{diet}/pdf-compartilhado', [DietPlanController::class, 'exportPdfShare'])->name('diets.pdf.share');
});

// Rotas de RenovaÃƒÂ§ÃƒÂ£o (Autenticadas, mas acessÃƒÂ­veis mesmo expirado)
Route::middleware('auth')->group(function () {
    Route::get('/assinatura/renovar', [SubscriptionController::class, 'showRenew'])->name('subscription.renew');
    Route::get('/assinatura/renovar/{plan}/checkout', [SubscriptionController::class, 'renewCheckout'])->name('subscription.renew.checkout');
    Route::post('/assinatura/renovar/{plan}', [SubscriptionController::class, 'processRenew'])->name('subscription.renew.process');
    Route::get('/assinatura/historico', [SubscriptionController::class, 'history'])->name('subscription.history');
    Route::post('/assinatura/cancelar', [SubscriptionController::class, 'cancelSubscription'])->name('subscription.cancel');
});

Route::get('/acessar', [AuthController::class, 'goToLogin'])->name('login.entry');

// Rotas de AutenticaÃƒÂ§ÃƒÂ£o
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    // Entrada do aluno (mesmo login; tela feita para o aluno, link para mandar no WhatsApp)
    Route::get('/aluno/entrar', [AuthController::class, 'showStudentLoginForm'])->name('login.student');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/esqueci-a-senha', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/esqueci-a-senha', [AuthController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('/redefinir-senha/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
    Route::post('/redefinir-senha', [AuthController::class, 'resetPassword'])->name('password.update');
    Route::get('/register', function () {
        return redirect()->route('plans.index');
    })->name('register');
});

Route::middleware('auth')->post('/logout', [AuthController::class, 'logout'])->name('logout');

// Rota de SeguranÃƒÂ§a: Servir Fotos com ValidaÃƒÂ§ÃƒÂ£o de PermissÃƒÂ£o
Route::middleware('auth')->get('/photo/{assessmentId}/{type}', [PhotoController::class, 'show'])->name('photo.show');
Route::middleware('auth')->get('/measurement/{measurementId}/{type}', [PhotoController::class, 'showMeasurement'])->name('measurement.photo');
Route::middleware('auth')->get('/measurement/{measurementId}/extra/{index}', [PhotoController::class, 'showMeasurementExtra'])->whereNumber('index')->name('measurement.photo.extra');
Route::middleware('auth')->get('/fotos-checkin/{photo}', [\App\Http\Controllers\PhotoCheckinController::class, 'file'])->whereNumber('photo')->name('checkin-photos.file');

// Rotas do Personal (ÃƒÂrea Administrativa)
Route::middleware(['auth', 'role:personal', 'subscription'])->prefix('personal')->name('personal.')->group(function () {
    Route::get('/dashboard', [PersonalController::class, 'dashboard'])->name('dashboard');
    Route::get('/perfil',    [PersonalController::class, 'showProfile'])->name('profile');
    Route::put('/perfil',    [PersonalController::class, 'updateProfile'])->name('profile.update');
    Route::get('/meu-assessor', [\App\Http\Controllers\AssessorChatController::class, 'index'])->name('assessor');
    // Mensagens programadas para os alunos (notificação no app + link pronto no recado da manhã)
    Route::get('/mensagens', [\App\Http\Controllers\ScheduledMessageController::class, 'index'])->name('messages.index');
    Route::post('/mensagens', [\App\Http\Controllers\ScheduledMessageController::class, 'store'])->middleware('throttle:30,1')->name('messages.store');
    Route::put('/mensagens/{message}', [\App\Http\Controllers\ScheduledMessageController::class, 'update'])->whereNumber('message')->name('messages.update');
    Route::patch('/mensagens/{message}/ligar', [\App\Http\Controllers\ScheduledMessageController::class, 'toggle'])->whereNumber('message')->name('messages.toggle');
    Route::delete('/mensagens/{message}', [\App\Http\Controllers\ScheduledMessageController::class, 'destroy'])->whereNumber('message')->name('messages.destroy');
    // Conversa com o assessor dentro do painel (mesmas ações do assessor do WhatsApp)
    Route::post('/meu-assessor/mensagem', [\App\Http\Controllers\AssessorChatController::class, 'send'])->name('assessor.send')->middleware('throttle:20,1');
    Route::post('/meu-assessor/confirmar/{pending}', [\App\Http\Controllers\AssessorChatController::class, 'confirm'])->where('pending', '[a-z0-9]{12}')->name('assessor.confirm')->middleware('throttle:20,1');
    Route::post('/meu-assessor/cancelar/{pending}', [\App\Http\Controllers\AssessorChatController::class, 'cancel'])->where('pending', '[a-z0-9]{12}')->name('assessor.cancel');
    Route::post('/meu-assessor/nova-conversa', [\App\Http\Controllers\AssessorChatController::class, 'reset'])->name('assessor.reset');
    Route::get('/meu-assessor/arquivo/{file}', [\App\Http\Controllers\AssessorChatController::class, 'file'])->where('file', '[a-z0-9]{16}')->name('assessor.file');
    
    // Alunos
    Route::get('/alunos', [PersonalController::class, 'studentsIndex'])->name('students.index');
    Route::get('/alunos/novo', [PersonalController::class, 'createStudent'])->name('students.create');
    Route::post('/alunos/link-cadastro/novo', [\App\Http\Controllers\StudentSignupController::class, 'regenerate'])->middleware('throttle:10,1')->name('students.signup-link.regenerate');
    Route::post('/alunos/link-cadastro/aparencia', [\App\Http\Controllers\StudentSignupController::class, 'saveLook'])->middleware('throttle:20,1')->name('students.signup-link.look');

    // Importações (alunos, treinos e avaliações de outros apps, PDF, fotos ou planilha)
    Route::get('/importacoes', [ImportController::class, 'index'])->name('imports.index');
    Route::get('/importacoes/alunos', [ImportController::class, 'studentsForm'])->name('imports.students');
    Route::get('/importacoes/alunos/modelo', [ImportController::class, 'studentsTemplate'])->name('imports.students.template');
    Route::post('/importacoes/alunos/ler', [ImportController::class, 'studentsRead'])->middleware('throttle:10,1')->name('imports.students.read');
    Route::get('/importacoes/alunos/revisar', [ImportController::class, 'studentsReview'])->name('imports.students.review');
    Route::post('/importacoes/alunos/salvar', [ImportController::class, 'studentsSave'])->name('imports.students.save');
    Route::get('/importacoes/alunos/concluido', [ImportController::class, 'studentsDone'])->name('imports.students.done');
    Route::get('/importacoes/treinos', [ImportController::class, 'workoutForm'])->name('imports.workout');
    Route::post('/importacoes/treinos', [ImportController::class, 'workoutRead'])->middleware('throttle:10,1')->name('imports.workout.read');
    Route::get('/importacoes/avaliacoes', [ImportController::class, 'assessmentForm'])->name('imports.assessment');
    Route::post('/importacoes/avaliacoes', [ImportController::class, 'assessmentRead'])->middleware('throttle:10,1')->name('imports.assessment.read');
    Route::post('/alunos', [PersonalController::class, 'storeStudent'])->name('students.store');
Route::get('/alunos/{student}', [PersonalController::class, 'showStudent'])->name('students.show');
Route::put('/alunos/{student}/plano', [PersonalController::class, 'updateStudentPlan'])->name('students.plan.update');
Route::patch('/alunos/{student}/nunca-travar', [PersonalController::class, 'toggleNeverBlock'])->name('students.never-block');
Route::post('/alunos/{student}/vendas', [PersonalController::class, 'storeSale'])->name('students.sales.store');
Route::post('/alunos/{student}/servicos', [\App\Http\Controllers\ServiceController::class, 'launch'])->name('students.services.store');
Route::delete('/alunos/{student}/servicos/{payment}', [\App\Http\Controllers\ServiceController::class, 'cancel'])->name('students.services.destroy');
Route::delete('/alunos/{student}/vendas/{sale}', [PersonalController::class, 'destroySale'])->name('students.sales.destroy');
Route::post('/alunos/{student}/exames', [\App\Http\Controllers\StudentDocumentController::class, 'store'])->middleware('throttle:30,1')->name('students.documents.store');
Route::get('/alunos/{student}/exames/{document}', [\App\Http\Controllers\StudentDocumentController::class, 'show'])->whereNumber('document')->name('students.documents.show');
Route::delete('/alunos/{student}/exames/{document}', [\App\Http\Controllers\StudentDocumentController::class, 'destroy'])->whereNumber('document')->name('students.documents.destroy');
// Aba "Fotos" do aluno (consultoria online: envios semanais, comparar e responder)
Route::post('/alunos/{student}/fotos', [\App\Http\Controllers\PhotoCheckinController::class, 'store'])->middleware('throttle:30,1')->name('students.photos.store');
Route::post('/alunos/{student}/fotos/visto', [\App\Http\Controllers\PhotoCheckinController::class, 'seen'])->name('students.photos.seen');
Route::patch('/alunos/{student}/fotos/{checkin}/retorno', [\App\Http\Controllers\PhotoCheckinController::class, 'feedback'])->whereNumber('checkin')->name('students.photos.feedback');
Route::delete('/alunos/{student}/fotos/{checkin}', [\App\Http\Controllers\PhotoCheckinController::class, 'destroy'])->whereNumber('checkin')->name('students.photos.destroy');
    // Imagem para postar: identidade visual do personal (cores, fontes, logo)
    Route::post('/comparativo/estilo', [\App\Http\Controllers\StudentPhotoCompareController::class, 'saveStyle'])->middleware('throttle:60,1')->name('compare.style');
    Route::post('/comparativo/logo', [\App\Http\Controllers\StudentPhotoCompareController::class, 'uploadLogo'])->middleware('throttle:10,1')->name('compare.logo');
    Route::get('/alunos/{student}/comparativo/analise', [\App\Http\Controllers\StudentPhotoCompareController::class, 'cached'])->name('students.compare.cached');
    Route::post('/alunos/{student}/comparativo/analisar', [\App\Http\Controllers\StudentPhotoCompareController::class, 'analyze'])->name('students.compare.analyze')->middleware(['throttle:10,1', 'ai.quota:evolucao']);
Route::get('/alunos/{student}/editar', [PersonalController::class, 'editStudent'])->name('students.edit'); // Nova rota de ediÃƒÂ§ÃƒÂ£o
Route::put('/alunos/{student}', [PersonalController::class, 'updateStudent'])->name('students.update'); // Nova rota de atualizaÃƒÂ§ÃƒÂ£o
Route::patch('/alunos/{student}/foto', [PersonalController::class, 'updateStudentPhoto'])->name('students.photo');
Route::delete('/alunos/{student}', [PersonalController::class, 'destroyStudent'])->name('students.destroy');
Route::patch('/alunos/{student}/toggle-status', [PersonalController::class, 'toggleStatus'])->name('students.toggle-status');
Route::patch('/alunos/{student}/reset-password', [PersonalController::class, 'resetStudentPassword'])->name('students.reset-password');
    
    // Medidas
    Route::get('/alunos/{student}/medidas/nova', [PersonalController::class, 'createMeasurement'])->name('measurements.create');
    Route::post('/alunos/{student}/medidas', [PersonalController::class, 'storeMeasurement'])->name('measurements.store');
    Route::get('/medidas/{measurement}/editar', [PersonalController::class, 'editMeasurement'])->name('measurements.edit');
    Route::put('/medidas/{measurement}', [PersonalController::class, 'updateMeasurement'])->name('measurements.update');
    Route::delete('/medidas/{measurement}', [PersonalController::class, 'destroyMeasurement'])->name('measurements.destroy');
    Route::get('/medidas/{measurement}/resultado-pdf', [PersonalController::class, 'measurementResultPdf'])->name('measurements.result-pdf');

    // NOVA ROTA: AvaliaÃƒÂ§ÃƒÂ£o com IA
    // Biblioteca de treinos e dietas prontos
    Route::redirect('/biblioteca', '/personal/biblioteca/treinos')->name('library');
    // Biblioteca > Meus vídeos (vídeos do personal para trocar o GIF dos exercícios)
    Route::get('/biblioteca/videos', [\App\Http\Controllers\PersonalVideoController::class, 'index'])->name('videos.index');
    Route::post('/biblioteca/videos', [\App\Http\Controllers\PersonalVideoController::class, 'store'])->middleware('throttle:30,1')->name('videos.store');
    Route::delete('/biblioteca/videos/{video}', [\App\Http\Controllers\PersonalVideoController::class, 'destroy'])->name('videos.destroy');
    Route::get('/biblioteca/{section}', [\App\Http\Controllers\LibraryController::class, 'index'])->whereIn('section', ['treinos', 'dietas'])->name('library.index');
    Route::get('/biblioteca/{section}/{key}', [\App\Http\Controllers\LibraryController::class, 'show'])->whereIn('section', ['treinos', 'dietas'])->name('library.show');
    Route::post('/biblioteca/{section}/{key}/usar', [\App\Http\Controllers\LibraryController::class, 'apply'])->whereIn('section', ['treinos', 'dietas'])->name('library.apply');
    Route::delete('/biblioteca/{section}/{key}', [\App\Http\Controllers\LibraryController::class, 'destroy'])->whereIn('section', ['treinos', 'dietas'])->name('library.destroy');
    Route::post('/biblioteca/salvar-treino/{workout}', [\App\Http\Controllers\LibraryController::class, 'saveWorkout'])->name('library.save-workout');
    Route::post('/biblioteca/salvar-dieta/{diet}', [\App\Http\Controllers\LibraryController::class, 'saveDiet'])->name('library.save-diet');
    Route::get('/avaliacao-ia', [AiAssessmentController::class, 'index'])->name('ai-assessment.index');
    Route::get('/avaliacao-ia/ultimas-imagens/{student}', [AiAssessmentController::class, 'getLastImages'])->name('ai-assessment.last-images');
    Route::get('/avaliacao-ia/exames/{student}', [AiAssessmentController::class, 'studentDocuments'])->whereNumber('student')->name('ai-assessment.documents');
    Route::match(['get', 'post'], '/avaliacao-ia/analisar', [AiAssessmentController::class, 'analyze'])->name('ai-assessment.analyze')->middleware('ai.quota:postural');
    Route::match(['get', 'post'], '/avaliacao-ia/analisar-sem-imagens', [AiAssessmentController::class, 'analyzeNoImages'])->name('ai-assessment.analyze-no-images')->middleware('ai.quota:treino');
    Route::post('/avaliacao-ia/salvar', [AiAssessmentController::class, 'store'])->name('ai-assessment.store');
    Route::post('/avaliacao-ia/pdf', [AiAssessmentController::class, 'generatePdf'])->name('ai-assessment.pdf');
    Route::match(['get', 'post'], '/avaliacao-ia/refinar', [AiAssessmentController::class, 'refine'])->name('ai-assessment.refine')->middleware('ai.quota:ajuste');
    Route::get('/avaliacao-ia/historico/{assessment}/pdf', [AiAssessmentController::class, 'exportSavedPdf'])->name('ai-assessment.saved-pdf');
    
    // EvoluÃƒÂ§ÃƒÂ£o de Alunos
    Route::get('/evolucao', [PersonalController::class, 'evolutionIndex'])->name('evolution.index');
    Route::get('/evolucao/dados/{student}', [PersonalController::class, 'evolutionData'])->name('evolution.data');
    Route::get('/evolucao/{student}/exportar-pdf', [PersonalController::class, 'evolutionExportPdf'])->name('evolution.export-pdf');

    // NOVA ROTA: AvaliaÃƒÂ§ÃƒÂµes Pendentes (Atrasadas / Sem AvaliaÃƒÂ§ÃƒÂ£o)
    Route::get('/avaliacoes/pendentes', [PersonalController::class, 'pendingAssessments'])->name('assessments.pending');

    // Agenda do personal (também alimentada pelo assessor no WhatsApp)
    Route::get('/agenda', [AgendaController::class, 'index'])->name('agenda.index');
    Route::post('/agenda', [AgendaController::class, 'store'])->name('agenda.store');
    Route::patch('/agenda/{event}/concluir', [AgendaController::class, 'toggleDone'])->whereNumber('event')->name('agenda.toggle');
    Route::delete('/agenda/{event}', [AgendaController::class, 'destroy'])->whereNumber('event')->name('agenda.destroy');
    Route::post('/agenda/horarios', [AgendaController::class, 'storeSlot'])->name('agenda.slots.store');
    Route::put('/agenda/horarios/{slot}', [AgendaController::class, 'updateSlot'])->whereNumber('slot')->name('agenda.slots.update');
    Route::delete('/agenda/horarios/{slot}', [AgendaController::class, 'destroySlot'])->whereNumber('slot')->name('agenda.slots.destroy');

    // MÃƒÂ³dulo Financeiro
    Route::prefix('financeiro')->name('financial.')->group(function () {
        Route::get('/',                              [FinancialController::class, 'dashboard'])             ->name('dashboard');
        Route::post('/lembrete', [\App\Http\Controllers\BillingReminderController::class, 'settings'])->name('billing-settings');
        Route::post('/treino-travado', [\App\Http\Controllers\BillingReminderController::class, 'blockSettings'])->name('block-settings');
    });
    // Apex Pay: recorrência, carteira e antecipação
    Route::prefix('apex-pay')->name('apexpay.')->group(function () {
        Route::get('/', [\App\Http\Controllers\WalletController::class, 'index'])->name('index');
        Route::get('/recorrencias', [\App\Http\Controllers\WalletController::class, 'recurring'])->name('recurring');
        Route::get('/antecipacoes', [\App\Http\Controllers\WalletController::class, 'anticipation'])->name('anticipation');
        Route::post('/antecipacoes', [\App\Http\Controllers\WalletController::class, 'anticipate'])->middleware('throttle:6,1')->name('anticipate');
        Route::get('/saques', [\App\Http\Controllers\WithdrawalController::class, 'index'])->name('withdrawals');
        Route::post('/saques/destino', [\App\Http\Controllers\WithdrawalController::class, 'destination'])->middleware('throttle:6,1')->name('withdrawals.destination');
        Route::post('/saques', [\App\Http\Controllers\WithdrawalController::class, 'store'])->middleware('throttle:5,1')->name('withdrawals.store');
        Route::get('/conta', [\App\Http\Controllers\ReceivingController::class, 'show'])->name('receiving');
        Route::post('/conta', [\App\Http\Controllers\ReceivingController::class, 'store'])->middleware('throttle:6,1')->name('receiving.store');
        Route::post('/conta/atualizar', [\App\Http\Controllers\ReceivingController::class, 'refresh'])->middleware('throttle:6,1')->name('receiving.refresh');
    });
    // Endereços antigos do Apex Pay
    Route::redirect('/financeiro/carteira', '/personal/apex-pay');
    Route::redirect('/financeiro/receber', '/personal/apex-pay/conta');
    Route::get('/ranking', [\App\Http\Controllers\RankingController::class, 'personal'])->name('ranking');
    Route::post('/resumo-treinos', [\App\Http\Controllers\BillingReminderController::class, 'workoutSummary'])->name('workout-summary');
    Route::post('/aviso-sem-treinar', [\App\Http\Controllers\BillingReminderController::class, 'inactivityAlert'])->name('inactivity-alert');
    Route::prefix('financeiro')->name('financial.')->group(function () {
        Route::get('/planos',                        [FinancialController::class, 'plans'])                 ->name('plans');
        Route::get('/planos/novo',                   [FinancialController::class, 'createPlan'])            ->name('plans.create');
        Route::post('/planos',                       [FinancialController::class, 'storePlan'])             ->name('plans.store');
        Route::get('/planos/{plan}/editar',          [FinancialController::class, 'editPlan'])              ->name('plans.edit');
        Route::put('/planos/{plan}',                 [FinancialController::class, 'updatePlan'])            ->name('plans.update');
        Route::delete('/planos/{plan}',              [FinancialController::class, 'destroyPlan'])           ->name('plans.destroy');
        Route::patch('/planos/{plan}/ativo',         [FinancialController::class, 'togglePlan'])            ->name('plans.toggle');
        Route::get('/vinculos',                     [FinancialController::class, 'studentPlans'])          ->name('student-plans');
        Route::get('/vinculos/novo',                 [FinancialController::class, 'assignPlan'])            ->name('student-plans.create');
        Route::post('/vinculos',                     [FinancialController::class, 'storePlanAssignment'])   ->name('student-plans.store');
        Route::get('/vinculos/{sp}/editar',          [FinancialController::class, 'editAssignment'])        ->name('student-plans.edit');
        Route::put('/vinculos/{sp}',                 [FinancialController::class, 'updateAssignment'])      ->name('student-plans.update');
        Route::patch('/vinculos/{sp}/toggle-acesso', [FinancialController::class, 'toggleStudentAccess'])   ->name('student-plans.toggle');
        Route::delete('/vinculos/{sp}',              [FinancialController::class, 'destroyAssignment'])     ->name('student-plans.destroy');
        Route::post('/verificar-inadimplencia',      [FinancialController::class, 'runSuspendCheck'])        ->name('run-suspend-check');
        Route::get('/servicos', [\App\Http\Controllers\ServiceController::class, 'index'])->name('services');
        Route::post('/servicos', [\App\Http\Controllers\ServiceController::class, 'store'])->name('services.store');
        Route::put('/servicos/{service}', [\App\Http\Controllers\ServiceController::class, 'update'])->name('services.update');
        Route::patch('/servicos/{service}/ativo', [\App\Http\Controllers\ServiceController::class, 'toggle'])->name('services.toggle');
        Route::delete('/servicos/{service}', [\App\Http\Controllers\ServiceController::class, 'destroy'])->name('services.destroy');
        Route::get('/pagamentos',                    [FinancialController::class, 'payments'])              ->name('payments');
        Route::post('/pagamentos',                   [FinancialController::class, 'storePayment'])          ->name('payments.store');
        Route::patch('/pagamentos/{p}/pago',         [FinancialController::class, 'markPaid'])              ->name('payments.mark-paid');
        Route::patch('/pagamentos/{p}/estornar',     [FinancialController::class, 'reversePayment'])        ->name('payments.reverse');
        Route::post('/gerar-cobrancas',              [FinancialController::class, 'generateMonthlyPayments'])->name('generate');
        Route::get('/relatorios',                    [FinancialController::class, 'reports'])               ->name('reports');
        Route::get('/relatorios/exportar-pdf',       [FinancialController::class, 'exportPdf'])            ->name('reports.export-pdf');
        Route::get('/relatorios/exportar-excel',     [FinancialController::class, 'exportExcel'])          ->name('reports.export-excel');
    });

    // Rota de Teste Gemini (CURL DIRETO)
    Route::get('/test-gemini', function() {
        $apiKey = env('GEMINI_API_KEY');
        $url = "https://generativelanguage.googleapis.com/v1beta/models?key={$apiKey}";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);
        
        $data = json_decode($response, true);
        dd($data);
    });
});

// Programa de afiliados: aba do personal (no piloto, só para quem está na lista) e área do afiliado que não é personal
Route::middleware(['auth', 'role:personal,affiliate', 'subscription'])->prefix('afiliados')->name('affiliates.')->group(function () {
    Route::get('/', [\App\Http\Controllers\AffiliateController::class, 'index'])->name('index');
    Route::get('/termos', [\App\Http\Controllers\AffiliateController::class, 'terms'])->name('terms');
    Route::post('/', [\App\Http\Controllers\AffiliateController::class, 'store'])->middleware('throttle:10,1')->name('store');
    Route::patch('/cupom', [\App\Http\Controllers\AffiliateController::class, 'updateCode'])->middleware('throttle:10,1')->name('code.update');
    Route::get('/recibos/{payout}', [\App\Http\Controllers\AffiliateReceiptController::class, 'download'])->name('receipt');
});

// Recibo do repasse pelo link enviado no WhatsApp (token longo, sem login)
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/recibo-afiliado/{token}', [\App\Http\Controllers\AffiliateReceiptController::class, 'show'])->name('affiliates.receipt.public');
    Route::get('/recibo-afiliado/{token}/pdf', [\App\Http\Controllers\AffiliateReceiptController::class, 'publicPdf'])->name('affiliates.receipt.public.pdf');
});

// Rotas do Administrador
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    
    // Gerenciamento de Personals
    Route::get('/personals', [AdminController::class, 'listPersonals'])->name('personals.index');
    Route::get('/personals/novo', [AdminController::class, 'createPersonal'])->name('personals.create');
    Route::post('/personals', [AdminController::class, 'storePersonal'])->name('personals.store');
    Route::get('/personals/{user}', [AdminController::class, 'showPersonal'])->name('personals.show');
    Route::get('/personals/{user}/editar', [AdminController::class, 'editPersonal'])->name('personals.edit');
    Route::put('/personals/{user}', [AdminController::class, 'updatePersonal'])->name('personals.update');
    Route::patch('/personals/{user}/status', [AdminController::class, 'togglePersonalStatus'])->name('personals.toggle');
    Route::patch('/personals/{user}/licenca', [AdminController::class, 'updateLicenseStatus'])->name('personals.license');
    Route::delete('/personals/{user}', [AdminController::class, 'deletePersonal'])->name('personals.delete');
    Route::get('/personals/{user}/alunos', [AdminController::class, 'personalStudents'])->name('personals.students');
    
    // Gestão de Planos
    Route::get('/planos', [AdminController::class, 'plansIndex'])->name('plans.index');
    Route::get('/planos/{planId}/editar', [AdminController::class, 'plansEdit'])->name('plans.edit');
    Route::put('/planos/{planId}', [AdminController::class, 'plansUpdate'])->name('plans.update');
    Route::patch('/planos/{planId}/desconto', [AdminController::class, 'plansDiscount'])->name('plans.discount');
    Route::patch('/planos/{planId}/remover-desconto', [AdminController::class, 'plansRemoveDiscount'])->name('plans.remove-discount');
    Route::patch('/planos/{planId}/toggle', [AdminController::class, 'plansToggle'])->name('plans.toggle');

    // Gerenciamento Geral de UsuÃƒÂ¡rios
    Route::get('/usuarios', [AdminController::class, 'allUsers'])->name('users.index');
    Route::get('/usuarios/{user}', [AdminController::class, 'showUser'])->name('users.show');
    Route::patch('/usuarios/{user}/reset-senha', [AdminController::class, 'resetUserPassword'])->name('users.reset-password');
    Route::patch('/usuarios/{user}/assinatura/ativar', [AdminController::class, 'activateSubscription'])->name('users.subscription.activate');
    Route::patch('/usuarios/{user}/assinatura/suspender', [AdminController::class, 'suspendSubscription'])->name('users.subscription.suspend');
    Route::patch('/usuarios/{user}/assinatura/estender', [AdminController::class, 'extendSubscription'])->name('users.subscription.extend');
    Route::patch('/usuarios/{user}/assinatura/plano', [AdminController::class, 'changeSubscriptionPlan'])->name('users.subscription.change-plan');
    Route::patch('/usuarios/{user}/assinatura/converter-pagante', [AdminController::class, 'convertSponsoredToPaid'])->name('users.subscription.convert-paid');

    // Programa de afiliados
    Route::get('/afiliados', [\App\Http\Controllers\AdminAffiliateController::class, 'index'])->name('affiliates.index');
    Route::patch('/afiliados/{affiliate}', [\App\Http\Controllers\AdminAffiliateController::class, 'update'])->name('affiliates.update');
    Route::get('/afiliados/comissoes', [\App\Http\Controllers\AdminAffiliateController::class, 'commissions'])->name('affiliates.commissions');
    Route::patch('/afiliados/comissoes/pagar', [\App\Http\Controllers\AdminAffiliateController::class, 'markPaid'])->name('affiliates.commissions.pay');
    Route::get('/afiliados/repasses/{payout}/recibo', [\App\Http\Controllers\AffiliateReceiptController::class, 'download'])->name('affiliates.payouts.pdf');

    // Logs
    Route::get('/logs', [AdminController::class, 'logs'])->name('logs');
});

// Rotas de Funcionalidades (AcessÃƒÂ­veis a usuÃƒÂ¡rios logados)
Route::middleware(['auth', 'subscription'])->group(function () {
    // Rotas de Treino
    Route::get('/treinos', [WorkoutPlanController::class, 'index'])->name('workouts.index');
    Route::get('/treinos/novo', [WorkoutPlanController::class, 'create'])->name('workouts.create');
    Route::post('/treinos', [WorkoutPlanController::class, 'store'])->name('workouts.store');
    Route::get('/treinos/{workout}/editar', [WorkoutPlanController::class, 'edit'])->name('workouts.edit');
    Route::put('/treinos/{workout}', [WorkoutPlanController::class, 'update'])->name('workouts.update');
    Route::delete('/treinos/{workout}', [WorkoutPlanController::class, 'destroy'])->name('workouts.destroy');
    Route::patch('/treinos/{workout}/toggle-active', [WorkoutPlanController::class, 'toggleActive'])->name('workouts.toggle-active');
    Route::get('/treinos/{workout}/pdf', [WorkoutPlanController::class, 'exportPdf'])->name('workouts.pdf');
    Route::get('/treinos/{workout}', [WorkoutPlanController::class, 'show'])->name('workouts.show');

    // Rotas de Dieta (NutriÃƒÂ§ÃƒÂ£o)
    Route::get('/dietas', [DietPlanController::class, 'index'])->name('diets.index');
    Route::get('/dietas/nova', [DietPlanController::class, 'create'])->name('diets.create');
    Route::get('/dietas/anamnese/pdf', [DietPlanController::class, 'anamnesisQuestionnairePdf'])->name('diets.anamnesis-pdf');
    Route::post('/dietas/gerar-ia', [DietPlanController::class, 'generateWithAi'])->name('diets.generate-ai')->middleware('ai.quota:dieta');
    Route::post('/dietas', [DietPlanController::class, 'store'])->name('diets.store');
    Route::post('/dietas/anamnese/salvar', [DietPlanController::class, 'saveAnamnesis'])->name('diets.anamnesis.save');
    Route::post('/dietas/calcular-alimentos', [DietPlanController::class, 'estimateFoods'])->name('diets.estimate-foods')->middleware('throttle:20,1');
    Route::get('/dietas/{diet}/editar', [DietPlanController::class, 'edit'])->name('diets.edit');
    Route::put('/dietas/{diet}', [DietPlanController::class, 'update'])->name('diets.update');
    Route::patch('/dietas/{diet}/ativar', [DietPlanController::class, 'toggleActive'])->name('diets.toggle-active');
    Route::delete('/dietas/{diet}', [DietPlanController::class, 'destroy'])->name('diets.destroy');
    Route::get('/dietas/{diet}/pdf', [DietPlanController::class, 'exportPdf'])->name('diets.pdf');
    Route::get('/dietas/{diet}', [DietPlanController::class, 'show'])->name('diets.show');
    
    // Rota de Toggle de ExercÃƒÂ­cio (Aluno)
    Route::post('/aluno/exercicio/{exerciseId}/toggle', [WorkoutPlanController::class, 'toggleExercise'])->where('exerciseId', '[0-9]+')->name('student.exercise.toggle');
    Route::get('/aluno/exercicio/youtube', [WorkoutPlanController::class, 'exerciseYoutubeVideo'])->name('student.exercise.youtube');
    
    // Debug: Verificar se rota estÃƒÂ¡ acessÃƒÂ­vel
    Route::get('/debug/toggle-route', function () {
        return response()->json([
            'message' => 'Rota de toggle estÃƒÂ¡ acessÃƒÂ­vel',
            'user_id' => Auth::user()?->id,
            'user_role' => Auth::user()?->role,
            'csrf_token' => csrf_token()
        ]);
    });
    
    // Rota de teste
    Route::get('/test-route', function () {
        return response()->json(['message' => 'Rota de teste funcionando!', 'user' => Auth::user()?->id]);
    });
    
    // Rotas do Aluno
    Route::middleware('role:aluno')->group(function () {
        Route::get('/aluno/dashboard', [StudentController::class, 'dashboard'])->name('student.dashboard');
        Route::get('/aluno/treino-travado', [StudentController::class, 'locked'])->name('student.locked');
        Route::get('/aluno/evolucao', [StudentController::class, 'evolution'])->name('student.evolution');
        Route::get('/aluno/progresso', [StudentController::class, 'progress'])->name('student.progress');
        Route::get('/aluno/avaliacao/{measurement}/pdf', [StudentController::class, 'measurementPdf'])->whereNumber('measurement')->name('student.measurements.pdf');
        Route::get('/aluno/perfil', [StudentController::class, 'profile'])->name('student.profile');
        Route::get('/aluno/financeiro', [\App\Http\Controllers\StudentFinancialController::class, 'index'])->name('student.financial');
        // Fotos da semana (consultoria online): o aluno envia e vê o retorno do personal
        Route::get('/aluno/fotos', [\App\Http\Controllers\PhotoCheckinController::class, 'studentIndex'])->name('student.photos');
        Route::post('/aluno/fotos', [\App\Http\Controllers\PhotoCheckinController::class, 'studentStore'])->middleware('throttle:20,1')->name('student.photos.store');
        Route::post('/aluno/financeiro/cartao/{plan}', [\App\Http\Controllers\StudentFinancialController::class, 'subscribe'])->whereNumber('plan')->middleware('throttle:10,1')->name('student.financial.subscribe');
        Route::post('/aluno/financeiro/pix/{payment}', [\App\Http\Controllers\StudentFinancialController::class, 'pix'])->whereNumber('payment')->middleware('throttle:10,1')->name('student.financial.pix');
        Route::post('/aluno/financeiro/cancelar/{charge}', [\App\Http\Controllers\StudentFinancialController::class, 'cancel'])->whereNumber('charge')->middleware('throttle:10,1')->name('student.financial.cancel');
        Route::post('/aluno/perfil/foto', [StudentController::class, 'updatePhoto'])->name('student.profile.photo');
        Route::get('/aluno/treino/{workout}/dia/{day}', [StudentController::class, 'activeWorkout'])->name('student.workout.active');
        // Ranking do mês (pontos por treino finalizado e dieta do dia)
        Route::post('/aluno/treino/{workout}/dia/{day}/finalizar', [\App\Http\Controllers\RankingController::class, 'finishWorkout'])->name('student.workout.finish');
        Route::post('/aluno/dieta/hoje', [\App\Http\Controllers\RankingController::class, 'dietCheckin'])->name('student.diet.checkin');
        Route::post('/aluno/treino/checkin/{checkin}', [\App\Http\Controllers\RankingController::class, 'rateWorkout'])->whereNumber('checkin')->name('student.workout.rate');
        Route::get('/aluno/ranking', [\App\Http\Controllers\RankingController::class, 'student'])->name('student.ranking');
        // Notificações no celular (mensagens programadas do personal)
        Route::post('/aluno/notificacoes', [\App\Http\Controllers\ScheduledMessageController::class, 'subscribe'])->middleware('throttle:20,1')->name('student.push.subscribe');
        Route::post('/aluno/notificacoes/desligar', [\App\Http\Controllers\ScheduledMessageController::class, 'unsubscribe'])->middleware('throttle:20,1')->name('student.push.unsubscribe');
        // Meu boneco: personagem que fica mais forte com os treinos reais
        Route::get('/aluno/boneco', [\App\Http\Controllers\BonecoController::class, 'show'])->name('student.boneco');
        Route::post('/aluno/boneco/visual', [\App\Http\Controllers\BonecoController::class, 'saveLook'])->middleware('throttle:30,1')->name('student.boneco.look');
        Route::post('/aluno/boneco/ativar', [\App\Http\Controllers\BonecoController::class, 'toggle'])->middleware('throttle:30,1')->name('student.boneco.toggle');
    });
});

// Rota raiz inteligente
Route::match(['get', 'head'], '/', function () {
    // Link de indicação (/?ref=CODIGO): o código já ficou guardado, e quem chega vê os planos
    if (!Auth::check() && request()->filled('ref')) {
        return redirect()->route('plans.index');
    }
    if (!Auth::check()) {
        return redirect()->route('login');
    }
    
    $user = Auth::user();
    
    if ($user->role === 'admin') {
        return redirect()->route('admin.dashboard');
    } elseif ($user->role === 'personal') {
        // Verificar se a assinatura expirou (parceiro isento não paga mensalidade)
        if ($user->subscription_expires_at && $user->subscription_expires_at->isPast() && ! $user->hasAffiliateExemption()) {
            return redirect()->route('subscription.renew');
        }
        return redirect()->route('personal.dashboard');
    } elseif ($user->role === 'nutri') {
        return redirect()->route('diets.index');
    } elseif ($user->role === 'aluno') {
        return redirect()->route('student.dashboard');
    } elseif ($user->role === 'affiliate') {
        return redirect()->route('affiliates.index');
    } else {
        return redirect()->route('workouts.index'); // Fallback seguro
    }
});

// Rota de Fallback para Imagens no Windows/XAMPP
Route::get('/storage/{path}', function ($path) {
    $path = storage_path('app/public/' . $path);

    if (!file_exists($path)) {
        abort(404);
    }

    $file = \Illuminate\Support\Facades\File::get($path);
    $type = \Illuminate\Support\Facades\File::mimeType($path);

    $response = \Illuminate\Support\Facades\Response::make($file, 200);
    $response->header("Content-Type", $type);

    return $response;
})->where('path', '.*');

