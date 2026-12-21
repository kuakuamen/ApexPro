<?php

namespace App\Http\Controllers\Assistant;

use App\Http\Controllers\Assistant\Concerns\AssistantHelpers;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\ProfessionalStudent;
use App\Models\StudentPlan;
use App\Models\User;
use App\Rules\Cpf;
use App\Support\ApexPlans;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Cadastro e gestão de alunos pelo WhatsApp (equivale a /personal/alunos).
 */
class StudentsController extends Controller
{
    use AssistantHelpers;

    /** Painel resumido do personal ("como estão meus alunos?"). */
    public function overview()
    {
        $me = $this->me();
        $students = $me->students()->get();
        $sub = $me->professionalSubscription;

        $overdueAssessments = $students
            ->where('is_active', true)
            ->filter(fn (User $s) => $this->studentSummary($s)['assessment_overdue'])
            ->count();

        return $this->ok([
            'personal' => [
                'name' => $me->name,
                'max_students' => (int) ($me->max_students ?? 0),
                'unlimited_students' => ApexPlans::isUnlimited($me->max_students),
                'students_count' => $students->count(),
                'active_students' => $students->where('is_active', true)->count(),
                'subscription_status' => $sub?->status,
                'subscription_expires_at' => $sub?->expires_at?->format('Y-m-d'),
            ],
            'ai' => app(\App\Services\AiQuotaService::class)->status($me),
            'pending_assessments' => $overdueAssessments,
            // Bloqueados = venceu e ainda não é inativo (não conta quem já parou de treinar)
            'overdue_payments' => StudentPlan::charging()->where('personal_id', $me->id)
                ->whereIn('status', ['active', 'overdue', 'suspended'])
                ->whereHas('student', fn ($q) => $q->where('is_active', true))
                ->whereDate('due_date', '<', today())
                ->whereDate('due_date', '>', StudentPlan::inactiveCutoff())
                ->count(),
            'due_today' => StudentPlan::charging()->where('personal_id', $me->id)
                ->where('status', 'active')
                ->whereHas('student', fn ($q) => $q->where('is_active', true))
                ->whereDate('due_date', today())
                ->count(),
            'due_next_7_days' => StudentPlan::charging()->where('personal_id', $me->id)
                ->where('status', 'active')
                ->whereHas('student', fn ($q) => $q->where('is_active', true))
                ->whereBetween('due_date', [today(), today()->addDays(7)])
                ->count(),
            'now' => now()->format('Y-m-d H:i'),
            'agenda_today' => app(\App\Services\AgendaService::class)
                ->between($me, now()->startOfDay(), now()->endOfDay())
                ->map->toApi()->values(),
        ]);
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $query = $this->me()->students()->orderBy('users.name');

        if ($q !== '') {
            $digits = preg_replace('/\D+/', '', $q);
            $query->where(function ($w) use ($q, $digits) {
                $w->where('users.name', 'like', "%{$q}%");
                if (strlen($digits) >= 4) {
                    $w->orWhere('users.phone', 'like', "%{$digits}%")
                      ->orWhere('users.cpf', 'like', "%{$digits}%");
                }
            });
        }

        if ($request->query('status') === 'active') {
            $query->where('users.is_active', true);
        } elseif ($request->query('status') === 'inactive') {
            $query->where('users.is_active', false);
        }

        $students = $query->limit(50)->get();

        return $this->ok([
            'count' => $students->count(),
            'students' => $students->map(fn (User $s) => $this->studentSummary($s))->values(),
        ]);
    }

    public function show(int $student)
    {
        $s = $this->ownStudent($student);
        $activeWorkout = $s->workoutPlans()->where('is_active', true)->latest()->first();
        $activeDiet = $s->dietPlans()->where('is_active', true)->latest()->first();
        $plan = StudentPlan::with('financialPlan')
            ->where('student_id', $s->id)
            ->where('personal_id', $this->me()->id)
            ->latest()
            ->first();

        return $this->ok([
            'student' => array_merge($this->studentSummary($s), [
                'email' => $s->email,
                'cpf_masked' => $this->maskCpf($s->cpf),
                'birth_date' => $s->birth_date?->format('Y-m-d'),
                'address' => $s->address,
                'measurements_count' => $s->measurements()->count(),
                'active_workout' => $activeWorkout ? ['id' => $activeWorkout->id, 'name' => $activeWorkout->name] : null,
                'active_workouts' => $s->workoutPlans()->where('is_active', true)->latest()->get(['id', 'name'])->map(fn ($w) => ['id' => $w->id, 'name' => $w->name])->values(),
                'active_diet' => $activeDiet ? ['id' => $activeDiet->id, 'name' => $activeDiet->name] : null,
                'financial' => $plan ? [
                    'student_plan_id' => $plan->id,
                    'plan' => $plan->financialPlan?->name,
                    'status' => $plan->status,
                    'due_date' => $plan->due_date?->format('Y-m-d'),
                ] : null,
            ]),
        ]);
    }

    /**
     * Cadastro com as mesmas regras do formulário web.
     * Sem "password", gera uma senha provisória e devolve uma única vez para o personal repassar ao aluno.
     */
    public function store(Request $request)
    {
        $me = $this->me();
        $max = (int) ($me->max_students ?? 0);
        if (!ApexPlans::isUnlimited($max) && $me->students()->count() >= $max) {
            return $this->fail('student_limit', "Você atingiu o limite de {$max} alunos do seu plano.", 422, [
                'upgrade_url' => route('subscription.renew'),
            ]);
        }

        $this->prepareStudentInput($request);
        $generatedPassword = null;
        if (!$request->filled('password')) {
            $generatedPassword = Str::lower(Str::random(4)) . random_int(1000, 9999);
            $request->merge(['password' => $generatedPassword]);
        }

        $validated = $request->validate($this->studentRules() + [
            'email' => 'required|email|unique:users,email',
            'cpf' => ['required', 'string', 'unique:users,cpf', new Cpf],
            'password' => 'required|min:6',
        ]);

        $this->composeAddress($validated);

        $student = DB::transaction(function () use ($validated, $me) {
            $student = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'cpf' => $validated['cpf'],
                'address' => $validated['address'],
                'address_cep' => $validated['address_cep'],
                'address_state' => $validated['address_state'],
                'address_city' => $validated['address_city'],
                'address_street' => $validated['address_street'],
                'address_neighborhood' => $validated['address_neighborhood'],
                'address_number' => $validated['address_number'],
                'birth_date' => $validated['birth_date'],
                'gender' => $validated['gender'],
                'assessment_frequency' => $validated['assessment_frequency'],
                'password' => Hash::make($validated['password']),
                'role' => 'aluno',
            ]);

            ProfessionalStudent::create([
                'student_id' => $student->id,
                'professional_id' => $me->id,
                'type' => 'personal',
            ]);

            return $student;
        });

        return $this->ok([
            'student' => $this->studentSummary($student),
            'login' => [
                'url' => route('login'),
                'email' => $student->email,
                'temporary_password' => $generatedPassword, // null quando o personal definiu a senha
            ],
        ], 201);
    }

    /** Atualização parcial: só os campos enviados mudam; o resto é mantido e revalidado. */
    public function update(Request $request, int $student)
    {
        $s = $this->ownStudent($student);

        $current = [
            'name' => $s->name,
            'email' => $s->email,
            'phone' => $s->phone,
            'cpf' => $s->cpf,
            'birth_date' => $s->birth_date?->format('Y-m-d'),
            'gender' => $s->gender,
            'assessment_frequency' => $s->assessment_frequency ?? 30,
            'address_cep' => $s->address_cep,
            'address_state' => $s->address_state,
            'address_city' => $s->address_city,
            'address_street' => $s->address_street,
            'address_neighborhood' => $s->address_neighborhood,
            'address_number' => $s->address_number,
        ];
        $request->replace(array_merge($current, array_filter($request->all(), fn ($v) => $v !== null && $v !== '')));
        $this->prepareStudentInput($request);

        $validated = $request->validate($this->studentRules() + [
            'email' => 'required|email|unique:users,email,' . $s->id,
            'cpf' => ['required', 'string', new Cpf, 'unique:users,cpf,' . $s->id],
        ]);

        $this->composeAddress($validated);
        $s->update($validated);

        return $this->ok(['student' => $this->studentSummary($s->fresh())]);
    }

    public function setStatus(Request $request, int $student)
    {
        $s = $this->ownStudent($student);
        $data = $request->validate(['active' => 'required|boolean']);

        $s->is_active = (bool) $data['active'];
        $s->save();

        return $this->ok(['student' => $this->studentSummary($s)]);
    }

    /** Gera nova senha provisória (o painel pede a senha digitada; no WhatsApp geramos e devolvemos uma vez). */
    public function resetPassword(int $student)
    {
        $s = $this->ownStudent($student);
        $password = Str::lower(Str::random(4)) . random_int(1000, 9999);

        $s->password = Hash::make($password);
        $s->save();

        return $this->ok([
            'student_id' => $s->id,
            'login' => ['url' => route('login'), 'email' => $s->email, 'temporary_password' => $password],
        ]);
    }

    public function pendingAssessments()
    {
        $students = $this->me()->students()->where('users.is_active', true)->orderBy('users.name')->get();

        $pending = $students
            ->map(fn (User $s) => $this->studentSummary($s))
            ->filter(fn (array $s) => $s['assessment_overdue'])
            ->values();

        return $this->ok([
            'count' => $pending->count(),
            'never_assessed' => $pending->whereNull('last_measurement_date')->values(),
            'overdue' => $pending->whereNotNull('last_measurement_date')->values(),
        ]);
    }

    private function prepareStudentInput(Request $request): void
    {
        $cep = preg_replace('/\D+/', '', (string) $request->input('address_cep'));
        $gender = mb_strtoupper(trim((string) $request->input('gender')));
        $gender = match (true) {
            in_array($gender, ['M', 'MASCULINO', 'HOMEM'], true) => 'M',
            in_array($gender, ['F', 'FEMININO', 'MULHER'], true) => 'F',
            $gender === '' => '',
            default => 'O',
        };

        $request->merge([
            'cpf' => preg_replace('/\D+/', '', (string) $request->input('cpf')),
            'phone' => preg_replace('/\D+/', '', (string) $request->input('phone')) ?: null,
            'address_cep' => strlen($cep) === 8 ? substr($cep, 0, 5) . '-' . substr($cep, 5) : $request->input('address_cep'),
            'gender' => $gender,
            'assessment_frequency' => $request->input('assessment_frequency', 30),
        ]);
    }

    private function studentRules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'birth_date' => 'required|date',
            'gender' => 'required|string|in:M,F,O',
            'assessment_frequency' => 'required|integer|in:15,30,60,90',
            'address_cep' => ['required', 'regex:/^\d{5}-\d{3}$/'],
            'address_state' => 'required|string|size:2',
            'address_city' => 'required|string|max:255',
            'address_street' => 'required|string|max:255',
            'address_neighborhood' => 'required|string|max:255',
            'address_number' => 'required|string|max:30',
        ];
    }

    private function composeAddress(array &$validated): void
    {
        $validated['address_state'] = mb_strtoupper($validated['address_state']);
        $validated['address'] = "{$validated['address_street']}, {$validated['address_number']} - {$validated['address_neighborhood']}, {$validated['address_city']}/{$validated['address_state']} - CEP {$validated['address_cep']}";
    }
}
