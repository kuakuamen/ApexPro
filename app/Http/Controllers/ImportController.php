<?php

namespace App\Http\Controllers;

use App\Models\BodyMeasurement;
use App\Models\ProfessionalStudent;
use App\Models\User;
use App\Models\WorkoutPlan;
use App\Services\AiQuotaService;
use App\Services\ExerciseCatalogService;
use App\Services\ImportAiService;
use App\Support\ApexPlans;
use App\Support\StudentImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Importações: o personal traz alunos (planilha, PDF ou foto), treinos e avaliações (PDF ou foto)
 * de outro aplicativo. Tudo passa por revisão antes de valer.
 */
class ImportController extends Controller
{
    private const SHEETS = ['xlsx', 'xls', 'csv', 'txt'];
    private const DOCS = 'pdf,jpg,jpeg,png,webp,heic,heif';

    public function index()
    {
        return view('personal.imports.index');
    }

    // ── Alunos ────────────────────────────────────────────────────────────────

    public function studentsForm()
    {
        return view('personal.imports.students', ['quota' => $this->quota()]);
    }

    public function studentsRead(Request $request, ImportAiService $ai)
    {
        $request->validate([
            'file' => 'required|file|max:10240|mimes:xlsx,xls,csv,txt,' . self::DOCS,
        ], [
            'file.required' => 'Escolha o arquivo com a lista de alunos.',
            'file.mimes' => 'Use planilha (Excel ou CSV), PDF ou foto (JPG, PNG).',
            'file.max' => 'O arquivo pode ter no máximo 10 MB.',
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());

        try {
            if (in_array($ext, self::SHEETS, true)) {
                $rows = StudentImport::fromSpreadsheet($file->getRealPath(), $ext);
            } else {
                $this->ensureQuota();
                $rows = StudentImport::fromAi($ai->extract('students', [[$file->getRealPath(), $file->getMimeType()]]));
                app(AiQuotaService::class)->record(Auth::user(), 'importacao_alunos', 'web');
            }
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::warning('Importação de alunos falhou', ['error' => $e->getMessage()]);

            return back()->with('error', 'Não consegui ler esse arquivo. Confira se é a planilha certa ou tente outro formato.');
        }

        if (empty($rows)) {
            return back()->with('error', 'Não encontrei nenhum aluno nesse arquivo. Confira se a planilha tem uma coluna "Nome".');
        }

        session(['import.students' => $rows, 'import.students_source' => $file->getClientOriginalName()]);

        return redirect()->route('personal.imports.students.review');
    }

    /** Planilha modelo para o personal preencher. */
    public function studentsTemplate()
    {
        $csv = "﻿Nome;E-mail;Telefone;Nascimento;Sexo
Maria da Silva;maria@email.com;(11) 98888-7777;15/03/1995;F
João Souza;joao@email.com;(21) 97777-6666;02/11/1988;M
";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="modelo-alunos-apexpro.csv"',
        ]);
    }

    public function studentsReview()
    {
        $rows = session('import.students');
        if (! $rows) {
            return redirect()->route('personal.imports.students');
        }

        $me = Auth::user();

        return view('personal.imports.students-review', [
            'rows' => StudentImport::annotate($rows, $me->id),
            'source' => session('import.students_source'),
            'room' => $this->room($me),
        ]);
    }

    public function studentsSave(Request $request)
    {
        $me = Auth::user();
        // As linhas chegam num único campo JSON (uma planilha grande passaria do limite de campos do PHP).
        $input = json_decode((string) $request->input('rows_json', ''), true);
        if (! is_array($input)) {
            $input = $request->input('rows', []);
        }
        $room = $this->room($me);

        $created = [];
        $skipped = [];
        foreach (is_array($input) ? $input : [] as $raw) {
            if (empty($raw['include'])) {
                continue;
            }
            $row = StudentImport::normalize($raw);
            $label = $row['name'] ?: ($row['email'] ?: 'Linha sem nome');

            if ($row['name'] === '') {
                $skipped[] = [$label, 'sem nome'];
                continue;
            }
            if (! filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
                $skipped[] = [$label, $row['email'] === '' ? 'sem e-mail' : 'e-mail com erro'];
                continue;
            }
            if (User::where('email', $row['email'])->exists()) {
                $skipped[] = [$label, 'e-mail já usado no Apex'];
                continue;
            }
            if ($room !== null && count($created) >= $room) {
                $skipped[] = [$label, 'limite de alunos do seu plano'];
                continue;
            }

            DB::transaction(function () use ($row, $me) {
                $student = User::create([
                    'name' => $row['name'],
                    'email' => $row['email'],
                    'phone' => $row['phone'] ?: null,
                    'birth_date' => $row['birth_date'] ?: null,
                    'gender' => $row['gender'] ?: null,
                    'assessment_frequency' => 30,
                    // Senha aleatória: o aluno cria a dele em "Esqueci minha senha" (ou o personal redefine no perfil).
                    'password' => Hash::make(Str::random(32)),
                    'role' => 'aluno',
                ]);
                ProfessionalStudent::create(['student_id' => $student->id, 'professional_id' => $me->id, 'type' => 'personal']);
            });
            $created[] = $row['name'];
        }

        session()->forget(['import.students', 'import.students_source']);
        Log::info('Importação de alunos', ['personal_id' => $me->id, 'created' => count($created), 'skipped' => count($skipped)]);

        return redirect()->route('personal.imports.students.done')
            ->with('import_result', ['created' => $created, 'skipped' => $skipped]);
    }

    public function studentsDone()
    {
        $result = session('import_result');
        if (! $result) {
            return redirect()->route('personal.imports.index');
        }

        return view('personal.imports.students-done', ['result' => $result]);
    }

    // ── Treinos ───────────────────────────────────────────────────────────────

    public function workoutForm()
    {
        return view('personal.imports.document', [
            'kind' => 'workout',
            'students' => $this->myStudents(),
            'quota' => $this->quota(),
        ]);
    }

    public function workoutRead(Request $request, ImportAiService $ai, ExerciseCatalogService $catalog)
    {
        [$student, $files] = $this->validateDocument($request);

        try {
            $this->ensureQuota();
            $data = $ai->extract('workout', $files);
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::warning('Importação de treino falhou', ['error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'Não consegui ler o treino. Tente um PDF ou foto mais nítida.');
        }

        $days = array_slice(array_values(array_filter(is_array($data['days'] ?? null) ? $data['days'] : [], 'is_array')), 0, 7);
        $days = array_values(array_filter($days, fn ($d) => ! empty($d['exercises']) && is_array($d['exercises'])));
        if (empty($days)) {
            return back()->withInput()->with('error', 'Não encontrei exercícios nesse arquivo. Confira se é o treino certo.');
        }

        $plan = DB::transaction(function () use ($student, $data, $days, $catalog) {
            $plan = WorkoutPlan::create([
                'student_id' => $student->id,
                'personal_id' => Auth::id(),
                'name' => Str::limit(trim((string) ($data['name'] ?? '')) ?: 'Treino importado', 230, '') . ' (importado)',
                'goal' => isset($data['goal']) && $data['goal'] !== 'null' ? Str::limit((string) $data['goal'], 250, '') : null,
                'start_date' => now(),
                'is_active' => false, // só vale depois que o personal revisar e ativar
            ]);
            foreach ($days as $dayIndex => $dayData) {
                $day = $plan->days()->create([
                    'name' => Str::limit(trim((string) ($dayData['name'] ?? '')) ?: 'Treino ' . chr(65 + $dayIndex), 250, ''),
                    'order' => $dayIndex,
                ]);
                foreach (array_slice(array_values(array_filter($dayData['exercises'], 'is_array')), 0, 20) as $exIndex => $ex) {
                    $name = trim((string) ($ex['name'] ?? ''));
                    if ($name === '') {
                        continue;
                    }
                    try {
                        $resolved = $catalog->resolveCatalogExerciseOrFail($name);
                    } catch (\RuntimeException) {
                        $resolved = ['name' => $name, 'media_url' => null];
                    }
                    $clean = fn ($v) => $v === null || $v === 'null' || $v === '' ? null : Str::limit((string) $v, 100, '');
                    $day->exercises()->create([
                        'name' => Str::limit($resolved['name'], 250, ''),
                        'sets' => $clean($ex['sets'] ?? null),
                        'reps' => $clean($ex['reps'] ?? null),
                        'rest_time' => $clean($ex['rest_time'] ?? null),
                        'observation' => isset($ex['observation']) && $ex['observation'] !== 'null' ? Str::limit((string) $ex['observation'], 500, '') : null,
                        'video_url' => \App\Models\PersonalVideo::pick($ownByKey ??= \App\Models\PersonalVideo::byKeyFor((int) $plan->personal_id), $resolved['name'], $resolved['media_url']),
                        'order' => $exIndex,
                    ]);
                }
            }

            return $plan;
        });
        app(AiQuotaService::class)->record(Auth::user(), 'importacao_treino', 'web');

        return redirect()->route('workouts.edit', $plan)
            ->with('import_review', 'Treino importado como RASCUNHO (desativado). A leitura automática pode ter erros: confira exercícios, séries e repetições, salve e depois ative o treino.');
    }

    // ── Avaliações ────────────────────────────────────────────────────────────

    public function assessmentForm()
    {
        return view('personal.imports.document', [
            'kind' => 'assessment',
            'students' => $this->myStudents(),
            'quota' => $this->quota(),
        ]);
    }

    public function assessmentRead(Request $request, ImportAiService $ai)
    {
        [$student, $files] = $this->validateDocument($request);

        try {
            $this->ensureQuota();
            $data = $ai->extract('assessment', $files);
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::warning('Importação de avaliação falhou', ['error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'Não consegui ler a avaliação. Tente um PDF ou foto mais nítida.');
        }

        $values = [];
        foreach (ImportAiService::ASSESSMENT_FIELDS as $f) {
            $v = $data[$f] ?? null;
            if (is_string($v)) {
                $v = str_replace(',', '.', preg_replace('/[^\d,.\-]/', '', $v));
            }
            if (is_numeric($v) && (float) $v > 0 && (float) $v < 1000) {
                $values[$f] = round((float) $v, 2);
            }
        }
        if (empty($values)) {
            return back()->withInput()->with('error', 'Não encontrei medidas nesse arquivo. Confira se é a avaliação certa.');
        }
        // Altura em metros (1.75) vira centímetros
        if (isset($values['height']) && $values['height'] < 3) {
            $values['height'] = round($values['height'] * 100, 1);
        }

        $date = null;
        try {
            $date = ! empty($data['date']) && $data['date'] !== 'null' ? \Carbon\Carbon::parse($data['date'])->toDateString() : null;
        } catch (\Throwable) {
        }

        $notes = trim('Avaliação importada de arquivo. Confira os valores. ' . (is_string($data['notes'] ?? null) && $data['notes'] !== 'null' ? $data['notes'] : ''));
        $measurement = BodyMeasurement::create($values + [
            'student_id' => $student->id,
            'professional_id' => Auth::id(),
            'date' => $date && $date <= now()->toDateString() ? $date : now()->toDateString(),
            'notes' => Str::limit($notes, 2000, ''),
        ]);
        app(AiQuotaService::class)->record(Auth::user(), 'importacao_avaliacao', 'web');

        return redirect()->route('personal.measurements.edit', $measurement)
            ->with('import_review', 'Avaliação importada. A leitura automática pode ter erros: confira cada medida e clique em salvar.');
    }

    // ── Apoio ─────────────────────────────────────────────────────────────────

    /** @return array{0: User, 1: array} */
    private function validateDocument(Request $request): array
    {
        $request->validate([
            'student_id' => 'required|integer',
            'files' => 'required|array|min:1|max:' . ImportAiService::MAX_FILES,
            'files.*' => 'file|max:10240|mimes:' . self::DOCS . ',xlsx,xls,csv,txt',
        ], [
            'student_id.required' => 'Escolha o aluno.',
            'files.required' => 'Escolha o PDF, as fotos ou a planilha.',
            'files.max' => 'Envie no máximo ' . ImportAiService::MAX_FILES . ' arquivos por vez.',
            'files.*.mimes' => 'Use PDF, foto (JPG, PNG, WEBP) ou planilha (Excel ou CSV).',
            'files.*.max' => 'Cada arquivo pode ter no máximo 10 MB.',
        ]);

        $student = Auth::user()->students()->where('users.id', $request->integer('student_id'))->first();
        abort_unless($student, 403);

        $files = array_map(fn ($f) => [$f->getRealPath(), $f->getMimeType(), strtolower($f->getClientOriginalExtension())], $request->file('files'));

        return [$student, $files];
    }

    private function myStudents()
    {
        return Auth::user()->students()->orderBy('name')->get(['users.id', 'users.name']);
    }

    /** Quantos alunos ainda cabem no plano (null = ilimitado). */
    private function room(User $me): ?int
    {
        $max = (int) ($me->max_students ?? 0);

        return ApexPlans::isUnlimited($max) ? null : max(0, $max - $me->students()->count());
    }

    private function quota(): ?array
    {
        $q = app(AiQuotaService::class);

        return $q->applies(Auth::user()) ? $q->status(Auth::user()) : null;
    }

    private function ensureQuota(): void
    {
        $q = app(AiQuotaService::class);
        if ($q->applies(Auth::user())) {
            $status = $q->status(Auth::user());
            if ($status['remaining'] <= 0) {
                throw new \RuntimeException($q->message($status));
            }
        }
    }
}
