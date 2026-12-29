<?php

namespace App\Http\Controllers\Assistant\Concerns;

use App\Models\AssistantDraft;
use App\Models\BodyMeasurement;
use App\Models\ProfessionalStudent;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Utilidades comuns da API do assistente do WhatsApp.
 * É um trait (e não uma classe base) porque alguns controllers do assistente
 * estendem os controllers do painel para reaproveitar regras de negócio.
 */
trait AssistantHelpers
{
    protected function me(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    /** Aluno do personal autenticado ou 404 (nunca vaza aluno de outro personal). */
    protected function ownStudent(int|string $studentId): User
    {
        $belongs = ProfessionalStudent::where('professional_id', Auth::id())
            ->where('student_id', (int) $studentId)
            ->exists();

        if (!$belongs) {
            abort(response()->json([
                'ok' => false,
                'error' => 'student_not_found',
                'message' => 'Aluno não encontrado entre os seus alunos.',
            ], 404));
        }

        return User::findOrFail((int) $studentId);
    }

    protected function ok(array $data = [], int $status = 200): JsonResponse
    {
        return response()->json(array_merge(['ok' => true], $data), $status);
    }

    protected function fail(string $error, string $message, int $status = 422, array $extra = []): JsonResponse
    {
        return response()->json(array_merge([
            'ok' => false,
            'error' => $error,
            'message' => $message,
        ], $extra), $status);
    }

    /** PDFs do painel são devolvidos como download; o script do agente salva e envia no WhatsApp. */
    protected function passThroughPdf(Response $response): Response
    {
        $response->headers->set('X-Assistant-Kind', 'pdf');

        return $response;
    }

    protected function maskCpf(?string $cpf): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $cpf);

        return strlen($digits) === 11 ? '***.' . substr($digits, 3, 3) . '.***-' . substr($digits, -2) : null;
    }

    protected function studentSummary(User $student): array
    {
        /** @var BodyMeasurement|null $last */
        $last = $student->measurements()->latest('date')->latest('id')->first();
        $frequency = (int) ($student->assessment_frequency ?? 30);
        $nextDue = $last?->date ? $last->date->copy()->addDays($frequency) : null;

        return [
            'id' => $student->id,
            'name' => $student->name,
            'is_active' => (bool) $student->is_active,
            'phone' => $student->phone,
            'gender' => $student->gender,
            'age' => $student->birth_date?->age,
            'assessment_frequency_days' => $frequency,
            'last_measurement_date' => $last?->date?->format('Y-m-d'),
            'next_assessment_due' => $nextDue?->format('Y-m-d'),
            'assessment_overdue' => $last === null || ($nextDue !== null && $nextDue->isPast()),
        ];
    }

    protected function newDraft(User $student, string $type, array $input, array $result, ?array $imagePaths = null): AssistantDraft
    {
        // Um rascunho pendente por aluno e tipo: o novo substitui o anterior.
        AssistantDraft::where('personal_id', Auth::id())
            ->where('student_id', $student->id)
            ->where('type', $type)
            ->where('status', 'pending')
            ->update(['status' => 'discarded']);

        return AssistantDraft::create([
            'personal_id' => Auth::id(),
            'student_id' => $student->id,
            'type' => $type,
            'input' => $input,
            'result' => $result,
            'image_paths' => $imagePaths,
            'status' => 'pending',
            'expires_at' => now()->addHours(max(1, (int) config('services.assistant.draft_hours', 48))),
        ]);
    }

    protected function ownDraft(int|string $draftId): AssistantDraft
    {
        $draft = AssistantDraft::where('id', (int) $draftId)
            ->where('personal_id', Auth::id())
            ->first();

        if (!$draft) {
            abort(response()->json(['ok' => false, 'error' => 'draft_not_found', 'message' => 'Rascunho não encontrado.'], 404));
        }

        if (!$draft->isUsable()) {
            abort(response()->json([
                'ok' => false,
                'error' => 'draft_not_pending',
                'message' => $draft->status === 'approved'
                    ? 'Esse rascunho já foi aprovado.'
                    : 'Esse rascunho expirou ou foi descartado. Gere novamente.',
            ], 409));
        }

        return $draft;
    }

    /** Campo desconhecido é recusado: ignorar em silêncio faria o personal achar que mudou. */
    protected function onlyFields(Request $request, array $allowed): void
    {
        if ($unknown = array_values(array_diff(array_keys($request->all()), $allowed))) {
            abort($this->fail('unknown_field', 'Campo não aceito aqui: ' . implode(', ', $unknown) . '.', 422, ['accepted' => $allowed]));
        }
    }

    protected function brl(mixed $v): string
    {
        return 'R$ ' . number_format((float) $v, 2, ',', '.');
    }

    /** Converte "82,5" em "82.5" nos campos numéricos (mesma regra do formulário web). */
    protected function normalizeDecimalInput(Request $request): void
    {
        $input = $request->all();
        foreach ($input as $key => $value) {
            if (is_string($value) && is_numeric(str_replace(',', '.', $value))) {
                $input[$key] = str_replace(',', '.', $value);
            }
        }
        $request->replace($input);
    }
}
