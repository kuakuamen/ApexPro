<?php

namespace App\Http\Controllers;

use App\Helpers\ImageHelper;
use App\Models\CheckinPhoto;
use App\Models\PhotoCheckin;
use App\Models\ProfessionalStudent;
use App\Models\User;
use App\Support\StudentContext;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Aba "Fotos" (consultoria online).
 * - Aluno: envia as fotos da semana pelo app (1 a 10 fotos, peso e recado) e lê o retorno.
 * - Personal: vê os envios, compara antes x depois, responde e também pode guardar fotos que recebeu no WhatsApp.
 * As fotos ficam no disco privado e só abrem para o aluno dono e o personal dele.
 */
class PhotoCheckinController extends Controller
{
    private const MAX_KB = 15360; // 15 MB por foto (foto de celular)

    // ----------------------------------------------------------------- personal

    private function own(User $student): void
    {
        abort_unless(ProfessionalStudent::where('student_id', $student->id)->where('professional_id', Auth::id())->exists(), 403);
    }

    private function checkin(User $student, int $id): PhotoCheckin
    {
        $this->own($student);

        return PhotoCheckin::where('id', $id)->where('student_id', $student->id)->where('personal_id', Auth::id())->firstOrFail();
    }

    /** O personal guarda fotos que o aluno mandou por outro lugar (ex.: WhatsApp). */
    public function store(Request $request, User $student)
    {
        $this->own($student);
        $v = $this->validateUpload($request, 'ph_');

        $this->saveCheckin(Auth::id(), $student->id, 'personal', $v, $request);

        return redirect()->route('personal.students.show', ['student' => $student, 'aba' => 'fotos'])
            ->with('success', 'Fotos guardadas no perfil do aluno.');
    }

    /** Retorno do personal para o aluno (aparece no app dele). */
    public function feedback(Request $request, User $student, int $checkin)
    {
        $c = $this->checkin($student, $checkin);
        $v = $request->validate(['feedback' => 'nullable|string|max:3000']);
        $text = trim((string) ($v['feedback'] ?? ''));

        $c->update([
            'feedback' => $text ?: null,
            'feedback_at' => $text ? now() : null,
            'feedback_read_at' => null,
            'seen_at' => $c->seen_at ?? now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'feedback_at' => $c->feedback_at?->format('d/m/Y H:i')]);
        }

        return redirect()->route('personal.students.show', ['student' => $student, 'aba' => 'fotos'])
            ->with('success', $text ? 'Retorno enviado. O aluno vê no app.' : 'Retorno apagado.');
    }

    /** Ao abrir a aba Fotos, os envios novos deixam de aparecer como "novo". */
    public function seen(User $student)
    {
        $this->own($student);
        PhotoCheckin::where('student_id', $student->id)->where('personal_id', Auth::id())->whereNull('seen_at')->update(['seen_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function destroy(User $student, int $checkin)
    {
        $this->checkin($student, $checkin)->delete();

        return redirect()->route('personal.students.show', ['student' => $student, 'aba' => 'fotos'])
            ->with('success', 'Envio de fotos apagado.');
    }

    // -------------------------------------------------------------------- aluno

    public function studentIndex()
    {
        /** @var User $user */
        $user = Auth::user();
        $professional = StudentContext::professional($user);

        $checkins = PhotoCheckin::with('photos')->where('student_id', $user->id)
            ->orderByDesc('taken_on')->orderByDesc('id')->get();

        // Quem abriu a tela já leu os retornos.
        PhotoCheckin::where('student_id', $user->id)->whereNotNull('feedback_at')->whereNull('feedback_read_at')
            ->update(['feedback_read_at' => now()]);

        return view('student.photos', compact('user', 'professional', 'checkins'));
    }

    public function studentStore(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        $professional = StudentContext::professional($user);
        abort_unless($professional, 403, 'Você ainda não tem personal vinculado.');

        $v = $this->validateUpload($request, '');
        $this->saveCheckin($professional->id, $user->id, 'aluno', $v, $request);

        return redirect()->route('student.photos')->with('success', 'Fotos enviadas! ' . StudentContext::firstName($professional) . ' já pode ver.');
    }

    // ------------------------------------------------------------------- arquivo

    /** Abre a foto (aluno dono ou o personal dele). Sem link público. */
    public function file(int $photo)
    {
        $p = CheckinPhoto::with('checkin')->findOrFail($photo);
        $c = $p->checkin;
        $uid = Auth::id();
        $allowed = $c && ($c->student_id === $uid || ($c->personal_id === $uid
            && ProfessionalStudent::where('student_id', $c->student_id)->where('professional_id', $uid)->exists()));
        abort_unless($allowed, 403);
        abort_unless(Storage::disk(CheckinPhoto::DISK)->exists($p->path), 404);

        return Storage::disk(CheckinPhoto::DISK)->response($p->path, null, [
            'Content-Type' => $p->mime ?: 'image/jpeg',
            'Cache-Control' => 'private, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    // ------------------------------------------------------------------ comuns

    /** Campos: {p}photos[] (1 a 10 fotos), {p}date, {p}weight, {p}note. */
    private function validateUpload(Request $request, string $p): array
    {
        $max = CheckinPhoto::MAX_PER_CHECKIN;
        if ($request->filled($p . 'weight')) {
            $request->merge([$p . 'weight' => str_replace(',', '.', (string) $request->input($p . 'weight'))]);
        }

        $v = $request->validate([
            $p . 'photos' => 'required|array|min:1|max:' . $max,
            $p . 'photos.*' => 'required|file|max:' . self::MAX_KB . '|mimes:jpg,jpeg,png,webp,heic,heif',
            $p . 'date' => 'nullable|date|before_or_equal:today',
            $p . 'weight' => 'nullable|numeric|between:20,400',
            $p . 'note' => 'nullable|string|max:2000',
        ], [
            $p . 'photos.required' => 'Escolha pelo menos uma foto.',
            $p . 'photos.max' => "São no máximo {$max} fotos por envio.",
            $p . 'photos.*.max' => 'Cada foto pode ter no máximo 15 MB.',
            $p . 'photos.*.mimes' => 'Envie foto em JPG, PNG, WEBP ou HEIC.',
            $p . 'date.before_or_equal' => 'A data não pode ser no futuro.',
            $p . 'weight.between' => 'Confira o peso (em kg).',
            $p . 'weight.numeric' => 'Confira o peso (em kg).',
        ]);

        return [
            'files' => array_values(array_filter((array) $request->file($p . 'photos', []))),
            'date' => $v[$p . 'date'] ?? null,
            'weight' => $v[$p . 'weight'] ?? null,
            'note' => trim((string) ($v[$p . 'note'] ?? '')) ?: null,
        ];
    }

    private function saveCheckin(int $personalId, int $studentId, string $by, array $v, Request $request): PhotoCheckin
    {
        $dir = 'checkin-photos/' . $personalId . '/' . $studentId;
        $stored = [];
        try {
            foreach ($v['files'] as $file) {
                $stored[] = $this->storeImage($file, $dir);
            }

            return DB::transaction(function () use ($personalId, $studentId, $by, $v, $stored) {
                $c = PhotoCheckin::create([
                    'personal_id' => $personalId,
                    'student_id' => $studentId,
                    'taken_on' => $v['date'] ?: today()->toDateString(),
                    'weight' => $v['weight'],
                    'student_note' => $v['note'],
                    'sent_by' => $by,
                    'seen_at' => $by === 'personal' ? now() : null,
                ]);
                foreach ($stored as $s) {
                    $c->photos()->create(['pose' => 'foto', 'path' => $s['path'], 'mime' => $s['mime'], 'size_bytes' => $s['size']]);
                }

                return $c;
            });
        } catch (\Throwable $e) {
            foreach ($stored as $s) {
                Storage::disk(CheckinPhoto::DISK)->delete($s['path']);
            }
            throw $e;
        }
    }

    /** Reduz para JPG (até 1920px) para abrir rápido; se não der (ex.: HEIC sem suporte), guarda o original. */
    private function storeImage(UploadedFile $file, string $dir): array
    {
        try {
            $path = ImageHelper::compressAndStore($file, $dir, CheckinPhoto::DISK);

            return ['path' => $path, 'mime' => 'image/jpeg', 'size' => (int) Storage::disk(CheckinPhoto::DISK)->size($path)];
        } catch (\Throwable $e) {
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
            $path = $file->storeAs($dir, Str::random(32) . '.' . $ext, CheckinPhoto::DISK);

            return ['path' => $path, 'mime' => $file->getMimeType(), 'size' => (int) $file->getSize()];
        }
    }
}
