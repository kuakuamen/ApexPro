<?php

namespace App\Http\Controllers\Assistant;

use App\Http\Controllers\Assistant\Concerns\AssistantHelpers;
use App\Http\Controllers\Controller;
use App\Models\AssistantDraft;
use App\Services\DietAiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Rascunhos gerados pela IA aguardando o personal: ver, ajustar, aprovar ou descartar.
 * Valida dono/status aqui e repassa para o controller do tipo.
 */
class DraftsController extends Controller
{
    use AssistantHelpers;

    public function pending()
    {
        $drafts = AssistantDraft::with('student:id,name')
            ->where('personal_id', Auth::id())
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->latest()
            ->get()
            ->map(fn (AssistantDraft $d) => [
                'draft_id' => $d->id,
                'type' => $d->type,
                'student_id' => $d->student_id,
                'student' => $d->student?->name,
                'created_at' => $d->created_at->toIso8601String(),
                'expires_at' => $d->expires_at->toIso8601String(),
            ]);

        return $this->ok(['drafts' => $drafts]);
    }

    public function show(int $draft)
    {
        $d = $this->ownDraft($draft);

        return $this->ok([
            'draft_id' => $d->id,
            'type' => $d->type,
            'student_id' => $d->student_id,
            'input' => collect($d->input)->except('anamnesis')->all(),
            'result' => $d->result,
        ] + $d->approveOptions());
    }

    public function refine(Request $request, int $draft)
    {
        $d = $this->ownDraft($draft);

        return $d->type === 'ai_diet'
            ? app(DietsController::class)->refineDraft($request, $d, app(DietAiService::class))
            : app(AiTrainingController::class)->refine($request, $d);
    }

    public function approve(Request $request, int $draft)
    {
        $d = $this->ownDraft($draft);

        return $d->type === 'ai_diet'
            ? app(DietsController::class)->approveDraft($request, $d)
            : app(AiTrainingController::class)->approve($request, $d);
    }

    public function discard(int $draft)
    {
        $d = $this->ownDraft($draft);
        $d->update(['status' => 'discarded']);

        // A IA já disse "registrada" depois de descartar: a resposta deixa claro que nada ficou salvo.
        return $this->ok(['draft_id' => $d->id, 'status' => 'discarded', 'saved' => false,
            'message' => 'Rascunho descartado inteiro: NADA foi salvo' . ($d->type === 'ai_assessment' ? ', nem a avaliação postural nem o treino' : '') . '. Diga isso ao personal.']);
    }
}
