<?php

namespace App\Http\Controllers;

use App\Models\ProfessionalStudent;
use App\Models\StudentDocument;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Aba "Exames e laudos" do aluno: enviar, abrir e apagar. Só o personal do aluno tem acesso. */
class StudentDocumentController extends Controller
{
    private function own(User $student): void
    {
        abort_unless(ProfessionalStudent::where('student_id', $student->id)->where('professional_id', Auth::id())->exists(), 403);
    }

    private function doc(User $student, int $id): StudentDocument
    {
        $this->own($student);

        return StudentDocument::where('id', $id)->where('student_id', $student->id)->where('personal_id', Auth::id())->firstOrFail();
    }

    public function store(Request $request, User $student)
    {
        $this->own($student);
        $v = $request->validate([
            'doc_file' => 'required|file|max:20480|mimes:pdf,jpg,jpeg,png,webp,heic,heif',
            'doc_kind' => 'required|in:' . implode(',', array_keys(StudentDocument::KINDS)),
            'doc_title' => 'required|string|max:150',
            'doc_date' => 'nullable|date|before_or_equal:today',
            'doc_notes' => 'nullable|string|max:2000',
        ], [
            'doc_file.required' => 'Escolha o arquivo do exame ou laudo.',
            'doc_file.mimes' => 'Envie em PDF ou foto (JPG, PNG, WEBP ou HEIC).',
            'doc_file.max' => 'O arquivo pode ter no máximo 20 MB.',
            'doc_title.required' => 'Dê um nome, por exemplo "Hemograma" ou "Laudo do ortopedista".',
            'doc_date.before_or_equal' => 'A data não pode ser no futuro.',
        ]);

        $file = $v['doc_file'];
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $path = $file->storeAs('student-documents/' . Auth::id() . '/' . $student->id, Str::random(32) . '.' . $ext, StudentDocument::DISK);

        StudentDocument::create([
            'personal_id' => Auth::id(),
            'student_id' => $student->id,
            'kind' => $v['doc_kind'],
            'title' => trim($v['doc_title']),
            'document_date' => $v['doc_date'] ?? null,
            'notes' => trim((string) ($v['doc_notes'] ?? '')) ?: null,
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 250),
            'mime' => $file->getMimeType(),
            'size_bytes' => (int) $file->getSize(),
        ]);

        return redirect()->route('personal.students.show', ['student' => $student, 'aba' => 'exames'])
            ->with('success', 'Documento guardado no perfil do aluno.');
    }

    /** Abre o arquivo no navegador (PDF e fotos), sem link público. */
    public function show(User $student, int $document)
    {
        $d = $this->doc($student, $document);
        abort_unless(Storage::disk(StudentDocument::DISK)->exists($d->path), 404);

        return Storage::disk(StudentDocument::DISK)->response($d->path, $d->original_name, [
            'Content-Type' => $d->mime ?: 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    public function destroy(User $student, int $document)
    {
        $this->doc($student, $document)->delete();

        return redirect()->route('personal.students.show', ['student' => $student, 'aba' => 'exames'])
            ->with('success', 'Documento apagado.');
    }
}
