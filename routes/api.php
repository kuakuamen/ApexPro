<?php

use App\Http\Controllers\Assistant\AgendaController;
use App\Http\Controllers\Assistant\AiTrainingController;
use App\Http\Controllers\Assistant\RemindersController;
use App\Http\Controllers\Assistant\ServicesController;
use App\Http\Controllers\Assistant\DietsController;
use App\Http\Controllers\Assistant\DraftsController;
use App\Http\Controllers\Assistant\EvolutionController;
use App\Http\Controllers\Assistant\FinanceController;
use App\Http\Controllers\Assistant\LibraryController;
use App\Http\Controllers\Assistant\MeasurementsController;
use App\Http\Controllers\Assistant\StudentsController;
use App\Http\Controllers\Assistant\SummarySettingsController;
use App\Http\Controllers\Assistant\TrainingsController;
use App\Http\Controllers\Assistant\WorkoutEditController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API do assistente do Apex no WhatsApp
|--------------------------------------------------------------------------
| Consumida apenas pelo agente (servidor a servidor). Autenticação em AssistantAuth:
|   Authorization: Bearer ASSISTANT_API_TOKEN
|   X-Whatsapp-From: número do personal que mandou a mensagem
| Rate limit por número para conter loop do agente e custo de IA.
*/

Route::prefix('assistant')
    ->middleware(['assistant', 'throttle:assistant'])
    ->name('assistant.')
    ->group(function () {
        // Painel
        Route::get('me', [StudentsController::class, 'overview'])->name('me');

        // Alunos
        Route::get('students', [StudentsController::class, 'index']);
        Route::post('students', [StudentsController::class, 'store']);
        Route::get('students/{student}', [StudentsController::class, 'show'])->whereNumber('student');
        Route::put('students/{student}', [StudentsController::class, 'update'])->whereNumber('student');
        Route::patch('students/{student}/status', [StudentsController::class, 'setStatus'])->whereNumber('student');
        Route::post('students/{student}/reset-password', [StudentsController::class, 'resetPassword'])->whereNumber('student');
        Route::get('assessments/pending', [StudentsController::class, 'pendingAssessments']);

        // Avaliação física (medidas, dobras, protocolo, anamnese, fotos)
        Route::get('students/{student}/measurements', [MeasurementsController::class, 'index'])->whereNumber('student');
        Route::post('students/{student}/measurements/preview', [MeasurementsController::class, 'preview'])->whereNumber('student');
        Route::post('students/{student}/measurements', [MeasurementsController::class, 'store'])->whereNumber('student');
        Route::get('measurements/{measurement}', [MeasurementsController::class, 'show'])->whereNumber('measurement');
        Route::post('measurements/{measurement}/photos', [MeasurementsController::class, 'addPhotos'])->whereNumber('measurement');
        Route::patch('measurements/{measurement}', [MeasurementsController::class, 'edit'])->whereNumber('measurement'); // só os campos citados
        Route::post('measurements/{measurement}/edit-preview', [MeasurementsController::class, 'previewEdit'])->whereNumber('measurement'); // resumo, não grava
        Route::delete('measurements/{measurement}', [MeasurementsController::class, 'destroy'])->whereNumber('measurement');

        // IA: avaliação postural e treino
        Route::post('students/{student}/ai-assessment', [AiTrainingController::class, 'assess'])
            ->whereNumber('student')->middleware(['throttle:assistant-ai', 'ai.quota:postural']);
        Route::post('students/{student}/workouts/ai', [AiTrainingController::class, 'generateWorkout'])
            ->whereNumber('student')->middleware(['throttle:assistant-ai', 'ai.quota:treino']);
        Route::get('assessments/{assessment}/pdf', [AiTrainingController::class, 'assessmentPdf'])->whereNumber('assessment');

        // Treinos
        Route::get('students/{student}/workouts', [AiTrainingController::class, 'listWorkouts'])->whereNumber('student');
        Route::post('students/{student}/workouts', [AiTrainingController::class, 'storeWorkout'])->whereNumber('student');
        Route::post('students/{student}/workouts/preview', [AiTrainingController::class, 'previewWorkout'])->whereNumber('student'); // resumo, não grava
        Route::get('workouts/{workout}', [AiTrainingController::class, 'showWorkout'])->whereNumber('workout');
        Route::patch('workouts/{workout}', [WorkoutEditController::class, 'editWorkout'])->whereNumber('workout'); // mudança pontual, sem IA
        Route::post('workouts/{workout}/edit-preview', [WorkoutEditController::class, 'previewEdit'])->whereNumber('workout'); // resumo, não grava
        Route::patch('workouts/{workout}/active', [AiTrainingController::class, 'setWorkoutActive'])->whereNumber('workout');
        Route::delete('workouts/{workout}', [AiTrainingController::class, 'destroyWorkout'])->whereNumber('workout');
        Route::get('workouts/{workout}/pdf', [AiTrainingController::class, 'workoutPdf'])->whereNumber('workout');

        // Quem treinou, quem está parado e ranking (só consulta)
        Route::get('trainings', [TrainingsController::class, 'index']);
        Route::get('trainings/inactive', [TrainingsController::class, 'inactive']);
        Route::get('trainings/ranking', [TrainingsController::class, 'ranking']);
        // Resumo diário no WhatsApp: horário e liga/desliga, só do próprio personal
        Route::get('settings/workout-summary', [SummarySettingsController::class, 'show']);
        Route::patch('settings/workout-summary', [SummarySettingsController::class, 'update']);
        Route::post('settings/workout-summary/preview', [SummarySettingsController::class, 'preview']); // resumo, não grava

        // Dietas
        Route::get('students/{student}/diets/anamnesis', [DietsController::class, 'anamnesis'])->whereNumber('student');
        Route::get('students/{student}/diets/anamnesis-link', [DietsController::class, 'anamnesisLink'])->whereNumber('student');
        Route::post('students/{student}/diets/ai', [DietsController::class, 'generate'])
            ->whereNumber('student')->middleware(['throttle:assistant-ai', 'ai.quota:dieta']);
        Route::get('diets', [DietsController::class, 'index']);
        Route::get('diets/{diet}', [DietsController::class, 'showDiet'])->whereNumber('diet');
        Route::patch('diets/{diet}', [DietsController::class, 'editDiet'])->whereNumber('diet'); // mudança pontual, sem IA
        Route::delete('diets/{diet}', [DietsController::class, 'destroyDiet'])->whereNumber('diet');
        Route::get('diets/{diet}/delete-preview', [DietsController::class, 'previewDelete'])->whereNumber('diet'); // o que se perde
        Route::get('diets/{diet}/pdf', [DietsController::class, 'pdf'])->whereNumber('diet');
        Route::get('diets/{diet}/share-link', [DietsController::class, 'shareLink'])->whereNumber('diet');

        // Biblioteca de treinos e dietas prontos
        Route::get('library', [LibraryController::class, 'index']);
        Route::get('library/{type}/{key}', [LibraryController::class, 'show']);
        Route::post('students/{student}/library/apply', [LibraryController::class, 'apply'])->whereNumber('student');
        Route::post('workouts/{workout}/library', [LibraryController::class, 'saveWorkout'])->whereNumber('workout');
        Route::post('diets/{diet}/library', [LibraryController::class, 'saveDiet'])->whereNumber('diet');

        // Rascunhos da IA (avaliação, treino, dieta)
        Route::get('drafts', [DraftsController::class, 'pending']);
        Route::get('drafts/{draft}', [DraftsController::class, 'show'])->whereNumber('draft');
        Route::post('drafts/{draft}/refine', [DraftsController::class, 'refine'])
            ->whereNumber('draft')->middleware(['throttle:assistant-ai', 'ai.quota:ajuste']);
        Route::post('drafts/{draft}/approve', [DraftsController::class, 'approve'])->whereNumber('draft');
        Route::post('drafts/{draft}/discard', [DraftsController::class, 'discard'])->whereNumber('draft');

        // Evolução
        Route::get('students/{student}/evolution', [EvolutionController::class, 'data'])->whereNumber('student');
        Route::get('students/{student}/loads', [EvolutionController::class, 'loads'])->whereNumber('student');
        Route::post('students/{student}/evolution/photo-compare', [EvolutionController::class, 'photoCompare'])
            ->whereNumber('student')->middleware(['throttle:assistant-ai', 'ai.quota:evolucao']);
        Route::get('students/{student}/evolution/pdf', [EvolutionController::class, 'pdf'])->whereNumber('student');

        // Agenda do personal
        Route::get('agenda', [AgendaController::class, 'index']);
        Route::get('agenda/check', [AgendaController::class, 'check']);
        Route::post('agenda', [AgendaController::class, 'store']);
        Route::post('agenda/slots/change', [AgendaController::class, 'changeSlots']); // horários fixos da semana
        Route::patch('agenda/{event}', [AgendaController::class, 'update'])->whereNumber('event');
        Route::patch('agenda/{event}/done', [AgendaController::class, 'done'])->whereNumber('event');
        Route::delete('agenda/{event}', [AgendaController::class, 'destroy'])->whereNumber('event');

        // Serviços avulsos: catálogo e lançamento para o aluno (as rotas "preview" só montam o resumo)
        Route::get('services', [ServicesController::class, 'catalog']);
        Route::post('services', [ServicesController::class, 'create']);
        Route::post('services/preview', [ServicesController::class, 'previewCreate']);
        Route::put('services/{service}', [ServicesController::class, 'change'])->whereNumber('service');
        Route::post('services/{service}/preview', [ServicesController::class, 'previewChange'])->whereNumber('service');
        Route::post('students/{student}/services', [ServicesController::class, 'launchFor'])->whereNumber('student');
        Route::post('students/{student}/services/preview', [ServicesController::class, 'previewLaunch'])->whereNumber('student');
        Route::delete('students/{student}/services/{payment}', [ServicesController::class, 'cancelFor'])->whereNumber('student')->whereNumber('payment');
        Route::get('students/{student}/services/{payment}/preview', [ServicesController::class, 'previewCancel'])->whereNumber('student')->whereNumber('payment');

        // Financeiro
        Route::prefix('financial')->group(function () {
            Route::get('summary', [FinanceController::class, 'summary']);
            Route::get('plans', [FinanceController::class, 'listPlans']);
            Route::post('plans', [FinanceController::class, 'addPlan']);
            Route::put('plans/{plan}', [FinanceController::class, 'changePlan'])->whereNumber('plan');
            Route::get('student-plans', [FinanceController::class, 'listStudentPlans']);
            Route::post('student-plans', [FinanceController::class, 'assign']);
            Route::patch('student-plans/{studentPlan}/access', [FinanceController::class, 'setAccess'])->whereNumber('studentPlan');
            Route::get('payments', [FinanceController::class, 'listPayments']);
            Route::post('payments', [FinanceController::class, 'addPayment']);
            Route::post('payments/standalone', [FinanceController::class, 'addStandalone']);
            Route::patch('payments/{payment}/paid', [FinanceController::class, 'pay'])->whereNumber('payment');
            Route::patch('payments/{payment}/reverse', [FinanceController::class, 'reverse'])->whereNumber('payment');
            Route::get('payments/{payment}/reverse-preview', [FinanceController::class, 'previewReverse'])->whereNumber('payment'); // resumo, não grava
            Route::get('overdue', [FinanceController::class, 'overdue']);
            Route::get('due-today', [FinanceController::class, 'dueToday']);
            Route::post('generate', [FinanceController::class, 'generate']);
            Route::post('suspend-check', [FinanceController::class, 'suspendCheck']);
            Route::get('report', [FinanceController::class, 'report']);
        });
    });

// Serviço do robô (sem remetente): lembretes da agenda, lidos a cada 5 minutos pelo apex-lembretes.mjs
Route::prefix('assistant/system')
    ->middleware(['assistant.service', 'throttle:60,1'])
    ->group(function () {
        Route::get('reminders/due', [RemindersController::class, 'due']);
        Route::post('reminders/{event}/sent', [RemindersController::class, 'markSent'])->whereNumber('event');
        // Lembrete diário das mensalidades no WhatsApp do personal (sem IA)
        Route::get('billing/due', [RemindersController::class, 'billingDue']);
        Route::post('billing/{personal}/sent', [RemindersController::class, 'billingSent'])->whereNumber('personal');
        // Resumo dos treinos no horário de cada personal (no WhatsApp do personal, sem IA)
        Route::get('workouts-summary/due', [RemindersController::class, 'summaryDue']);
        Route::post('workouts-summary/{personal}/sent', [RemindersController::class, 'summarySent'])->whereNumber('personal');
    });
