<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ProfessionalStudent;
use App\Models\BodyMeasurement;
use App\Services\BodyCompositionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Rules\Cpf;
use App\Http\Controllers\SubscriptionController;
use App\Services\AsaasService;
use Barryvdh\DomPDF\Facade\Pdf;

class PersonalController extends Controller
{
    /**
     * Verificar se o aluno pertence a este personal.
     */
    protected function validateStudentBelongsToPersonal(User $student)
    {
        $isOwnStudent = ProfessionalStudent::where('student_id', $student->id)
            ->where('professional_id', Auth::id())
            ->exists();

        if (!$isOwnStudent) {
            abort(403, 'Você não tem permissão para acessar este aluno.');
        }
    }

    /**
     * Dashboard do Personal: Lista de Alunos.
     */
    public function dashboard(AsaasService $asaas)
    {
        /** @var User $user */
        $user = Auth::user();

        // Carrega APENAS os alunos vinculados a este personal
        $students = $user->students()
            ->with(['measurements' => function ($query) {
                $query->latest('date');
            }])
            ->orderBy('name')
            ->get();

        $totalStudents = $students->count();
        $studentStatuses = \App\Support\StudentStatus::forStudents($user, $students);
        $activeStudents = $studentStatuses->where('status', 'ativo')->count();
        $blockedStudents = $studentStatuses->where('status', 'bloqueado')->count();
        $inactiveStudents = $studentStatuses->where('status', 'inativo')->count();
        $newThisMonth = $students->filter(
            fn ($student) => $student->created_at && $student->created_at->greaterThanOrEqualTo(now()->startOfMonth())
        )->count();

        $studentsWithOldAssessments = $students->filter(function ($student) {
            if ($student->measurements->isEmpty()) {
                return false;
            }

            $lastAssessment = $student->measurements->first();
            $frequency = $student->assessment_frequency ?? 30;
            
            return $lastAssessment->date && $lastAssessment->date->diffInDays(now()) > $frequency;
        })->values();

        $pendingAssessmentsCount = $studentsWithOldAssessments->count();

        $pendingAssessmentsList = $studentsWithOldAssessments
            ->map(function ($student) {
                $lastAssessment = $student->measurements->first();
                $frequency = $student->assessment_frequency ?? 30;
                $daysSince = $lastAssessment?->date ? $lastAssessment->date->diffInDays(now()) : 0;
                $overdue = max(0, $daysSince - $frequency);

                return [
                    'student' => $student,
                    'last_assessment_date' => $lastAssessment?->date,
                    'days_without_assessment' => $daysSince,
                    'days_overdue' => $overdue,
                ];
            })
            ->sortByDesc('days_overdue')
            ->take(5)
            ->values();

        $studentsWithoutAssessmentCount = $students->filter(
            fn ($student) => $student->measurements->isEmpty()
        )->count();

        $studentsWithoutFirstAssessmentList = $students
            ->filter(fn ($student) => $student->measurements->isEmpty())
            ->sortBy('name')
            ->take(5)
            ->values();

        // Pagamentos atrasados: mesma regra da aba "Vencidos" do financeiro (sai no 5º dia, junto com a ida para Inativos)
        $overduePayments = \App\Models\Payment::where('personal_id', $user->id)->recentlyLate();
        $overduePaymentsCount = (clone $overduePayments)->count();
        $overduePaymentsTotal = (float) (clone $overduePayments)->sum('amount');

        $revenue = \App\Support\MonthRevenue::for($user);
        $inactive = \App\Support\InactiveStudents::for($user);
        $todayWorkouts = \App\Support\WorkoutSummary::today($user);

        // Agenda: compromissos de hoje e os próximos
        $agenda = app(\App\Services\AgendaService::class);
        $agendaToday = $agenda->between($user, now()->startOfDay(), now()->endOfDay());
        $agendaNext = $agenda->between($user, now()->subMinutes(30), now()->addDays(30))->take(5);

        $subscriptionPlans = app(SubscriptionController::class)->getPlans();

        $subscription = $user->professionalSubscription;
        if ($subscription && !empty($subscription->asaas_subscription_id)) {
            try {
                $nextRealDueDate = $asaas->getEarliestPendingDueDate(
                    $subscription->asaas_subscription_id,
                    config('app.timezone', 'America/Sao_Paulo')
                );

                if ($nextRealDueDate) {
                    $subscription->setAttribute('display_next_billing_at', $nextRealDueDate);
                }
            } catch (\Throwable $e) {
                Log::warning('Failed to resolve real next billing date from Asaas', [
                    'user_id' => $user->id,
                    'subscription_id' => $subscription->id ?? null,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return view('personal.dashboard', compact(
            'students',
            'totalStudents',
            'activeStudents',
            'newThisMonth',
            'pendingAssessmentsCount',
            'pendingAssessmentsList',
            'studentsWithoutAssessmentCount',
            'studentsWithoutFirstAssessmentList',
            'subscriptionPlans',
            'overduePaymentsCount',
            'overduePaymentsTotal',
            'studentStatuses',
            'blockedStudents',
            'inactiveStudents',
            'agendaToday',
            'agendaNext',
            'revenue',
            'inactive',
            'todayWorkouts'
        ));
    }

    /** Lista da busca de aluno da barra do topo: só os alunos do personal logado. O filtro roda no navegador. */
    public function quickSearchStudents()
    {
        /** @var User $user */
        $user = Auth::user();

        $students = $user->students()->orderBy('name')->get(['users.id', 'users.name', 'users.phone', 'users.profile_photo_path', 'users.is_active']);
        $statuses = \App\Support\StudentStatus::forStudents($user, $students);

        return response()->json($students->map(fn ($s) => [
            'id' => $s->id,
            'name' => $s->name,
            'phone' => $s->phone,
            'digits' => preg_replace('/\D+/', '', (string) $s->phone),
            'photo' => $s->profile_photo_url,
            'status' => $statuses[$s->id]['status'] ?? 'ativo',
            'label' => $statuses[$s->id]['label'] ?? 'Ativo',
            'url' => route('personal.students.show', $s->id),
        ])->values())->header('Cache-Control', 'no-store, private');
    }

    /**
     * Listagem de alunos do personal.
     */
    public function studentsIndex()
    {
        /** @var User $user */
        $user = Auth::user();

        $students = $user->students()
            ->with(['measurements' => function($query) {
                $query->latest('date');
            }])
            ->orderBy('name')
            ->get();

        // Ativo (em dia) / Bloqueado (venceu) / Inativo (3+ dias bloqueado ou desativado)
        $statuses = \App\Support\StudentStatus::forStudents($user, $students);
        $counts = [
            'ativo' => $statuses->where('status', 'ativo')->count(),
            'bloqueado' => $statuses->where('status', 'bloqueado')->count(),
            'inativo' => $statuses->where('status', 'inativo')->count(),
        ];

        return view('personal.students.index', compact('students', 'statuses', 'counts'));
    }

    // ── Perfil do Personal ────────────────────────────────────────────────────

    public function showProfile()
    {
        return view('personal.profile', ['user' => Auth::user()]);
    }

    public function updateProfile(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'name'                 => ['required', 'string', 'max:255'],
            'email'                => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone'                => ['nullable', 'string', 'max:20'],
            'birth_date'           => ['nullable', 'date'],
            'gender'               => ['nullable', 'in:M,F,O'],
            'cpf'                  => ['nullable', 'string', 'max:14'],
            'profession'           => ['nullable', 'string', 'max:255'],
            'cref'                 => ['nullable', 'string', 'max:30'],
            'address_cep'          => ['nullable', 'regex:/^\d{5}-\d{3}$/'],
            'address_street'       => ['nullable', 'string', 'max:255'],
            'address_number'       => ['nullable', 'string', 'max:30'],
            'address_neighborhood' => ['nullable', 'string', 'max:255'],
            'address_city'         => ['nullable', 'string', 'max:255'],
            'address_state'        => ['nullable', 'regex:/^[A-Za-z]{2}$/'],
            'password'             => ['nullable', 'string', 'min:8', 'confirmed'],
            'profile_photo'        => ['nullable', 'image', 'max:5120'],
            'remove_profile_photo' => ['nullable', 'boolean'],
            'brand_logo'           => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'remove_brand_logo'    => ['nullable', 'boolean'],
        ]);

        $data = collect($validated)
            ->except('password', 'password_confirmation', 'profile_photo', 'remove_profile_photo', 'brand_logo', 'remove_brand_logo')
            ->toArray();

        if (!empty($data['address_state'])) {
            $data['address_state'] = strtoupper((string) $data['address_state']);
        }

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        if (!empty($validated['remove_profile_photo']) && !empty($user->profile_photo_path)) {
            Storage::disk('public')->delete($user->profile_photo_path);
            $data['profile_photo_path'] = null;
        }

        if ($request->hasFile('profile_photo')) {
            if (!empty($user->profile_photo_path)) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }

            $data['profile_photo_path'] = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        // logotipo do personal (vai no topo dos PDFs)
        if (!empty($validated['remove_brand_logo']) && !empty($user->brand_logo_path)) {
            Storage::disk('public')->delete($user->brand_logo_path);
            $data['brand_logo_path'] = null;
        }

        if ($request->hasFile('brand_logo')) {
            if (!empty($user->brand_logo_path)) {
                Storage::disk('public')->delete($user->brand_logo_path);
            }

            $data['brand_logo_path'] = $request->file('brand_logo')->store('brand-logos', 'public');
        }

        $user->update($data);

        return redirect()->route('personal.profile')->with('success', 'Perfil atualizado com sucesso!');
    }

    /**
     * Avaliações dos alunos: atrasadas, vencendo nos próximos 7 dias e quem nunca avaliou.
     * Cada aluno tem o seu prazo (assessment_frequency, padrão 30 dias).
     */
    public function pendingAssessments(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        $type = in_array($request->query('type'), ['overdue', 'soon', 'missing', 'ok'], true) ? $request->query('type') : null;
        $search = trim((string) $request->query('search'));
        $today = now()->startOfDay();

        $students = $user->students()
            ->where('is_active', true)
            ->with(['measurements' => fn ($q) => $q->select('id', 'student_id', 'date', 'weight')->latest('date')->latest('id')])
            ->orderBy('name')
            ->get(['users.id', 'users.name', 'users.email', 'users.phone', 'users.profile_photo_path', 'users.assessment_frequency', 'users.created_at']);

        // Próxima avaliação já marcada na agenda
        $scheduled = \App\Models\AgendaEvent::where('personal_id', $user->id)->where('type', 'avaliacao')->where('status', 'scheduled')
            ->where('starts_at', '>=', now()->subHour())->whereIn('student_id', $students->pluck('id'))
            ->orderBy('starts_at')->get()->groupBy('student_id')->map->first();

        $students->each(function ($st) use ($today, $scheduled) {
            $last = $st->measurements->first();
            $freq = (int) ($st->assessment_frequency ?: 30);
            $st->freq = $freq;
            $st->last_date = $last?->date;
            $st->last_weight = $last?->weight;
            $st->count = $st->measurements->count();
            $st->next_due = $last?->date ? $last->date->copy()->startOfDay()->addDays($freq) : null;
            $st->days = $st->next_due ? (int) $today->diffInDays($st->next_due, false) : null; // negativo = atrasado
            $st->state = ! $last ? 'missing' : ($st->days < 0 ? 'overdue' : ($st->days <= 7 ? 'soon' : 'ok'));
            $st->scheduled_at = $scheduled[$st->id]->starts_at ?? null;
            $st->waiting = (int) $st->created_at?->startOfDay()->diffInDays($today);
        });

        $counts = $students->countBy('state');
        $counts = ['overdue' => $counts['overdue'] ?? 0, 'soon' => $counts['soon'] ?? 0, 'missing' => $counts['missing'] ?? 0, 'ok' => $counts['ok'] ?? 0];
        $total = $students->count();

        // Sem aba escolhida: abre na primeira que tem alguém (atrasadas → vencendo → sem avaliação → em dia)
        $type ??= collect(['overdue', 'soon', 'missing'])->first(fn ($t) => $counts[$t] > 0) ?? 'ok';

        $list = $students->where('state', $type);
        if ($search !== '') {
            $list = $list->filter(fn ($st) => mb_stripos($st->name, $search) !== false);
        }
        $list = match ($type) {
            'overdue' => $list->sortBy('days'),       // mais atrasado primeiro
            'soon', 'ok' => $list->sortBy('days'),   // vence antes primeiro
            default   => $list->sortByDesc('waiting'), // esperando há mais tempo primeiro
        };
        $list = $list->values();
        $scheduledCount = $list->whereNotNull('scheduled_at')->count();

        return view('personal.assessments.pending', compact('list', 'type', 'search', 'counts', 'total', 'scheduledCount'));
    }

    /**
     * Formulário para cadastrar novo aluno.
     */
    public function createStudent()
    {
        $plans = \App\Models\FinancialPlan::where('personal_id', Auth::id())->where('active', true)->orderBy('price')->get();

        $planServices = \App\Models\Service::where('personal_id', Auth::id())->where('active', true)->orderBy('name')->get();

        return view('personal.students.create', compact('plans', 'planServices'));
    }

    /** Campos do bloco "Plano e pagamento" do cadastro/edição do aluno. */
    private function validatedPlanInput(Request $request, ?User $student = null): array
    {
        // Formulário sem o bloco de plano (ex.: outra tela): não mexe no plano.
        if (! $request->has("plan_id")) {
            return [];
        }

        $price = trim((string) $request->input('plan_price'));
        if (str_contains($price, ',')) {
            $request->merge(['plan_price' => str_replace(['.', ','], ['', '.'], $price)]);
        }

        $planRule = ['nullable', 'integer', \Illuminate\Validation\Rule::exists('financial_plans', 'id')->where('personal_id', Auth::id())];

        return $request->validate([
            'plan_id'       => $planRule,
            'service_id'    => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('services', 'id')->where('personal_id', Auth::id())],
            'plan_price'    => 'nullable|numeric|min:0',
            'plan_start'    => 'nullable|date',
            // O formulário manda vazio quando o personal não escolheu: nunca presumir que já pagou
            'plan_paid'     => [\Illuminate\Validation\Rule::requiredIf(($request->filled('plan_id') || $request->filled('service_id')) && $request->has('plan_paid') && ! $this->hasPlan($student)), 'nullable', 'in:0,1'],
            'plan_method'   => 'nullable|in:pix,cartao,dinheiro,outro',
            'plan_next_due' => 'nullable|date',
        ], [
            'plan_id.exists' => 'Escolha um dos seus planos.',
            'plan_price.numeric' => 'Valor do plano inválido.',
            'plan_paid.required' => 'Escolha se ele já pagou ou se vai pagar depois.',
        ]);
    }

    private function hasPlan(?User $student): bool
    {
        return $student && \App\Support\StudentBilling::current(Auth::id(), $student->id) !== null;
    }

    /** Aplica o plano escolhido: vincula, troca ou encerra. Devolve a mensagem para o personal. */
    private function applyStudentPlan(User $student, array $p, ?string $reason = null): ?string
    {
        if ($p === []) {
            return null;
        }

        $current = \App\Support\StudentBilling::current(Auth::id(), $student->id);
        $planId = $p['plan_id'] ?? null;
        $reason = trim((string) $reason) ?: null;
        $log = fn (string $action, ?string $fromPlan, $fromPrice, ?string $toPlan, $toPrice) => \App\Models\StudentPlanChange::create([
            'personal_id' => Auth::id(), 'student_id' => $student->id, 'action' => $action,
            'from_plan' => $fromPlan, 'from_price' => $fromPrice, 'to_plan' => $toPlan, 'to_price' => $toPrice, 'reason' => $reason,
        ]);

        if (! $planId) {
            if ($current) {
                $log('encerrou', $current->financialPlan?->name, $current->amount(), null, null);
                \App\Support\StudentBilling::end($current, $reason);

                return 'Plano encerrado.';
            }

            return null;
        }

        $plan = \App\Models\FinancialPlan::where('personal_id', Auth::id())->findOrFail($planId);

        if ($current) {
            $before = [$current->financial_plan_id, $current->financialPlan?->name, (float) $current->amount(), $current->due_date?->toDateString()];
            $sp = \App\Support\StudentBilling::change($current, $plan, $p['plan_price'] ?? null, $p['plan_next_due'] ?? null, $reason);
            $after = [$sp->financial_plan_id, $plan->name, (float) $sp->amount(), $sp->due_date?->toDateString()];
            if ($before !== $after || $reason) {
                $log($before[0] !== $after[0] ? 'trocou' : 'alterou', $before[1], $before[2], $after[1], $after[2]);
            }

            return $before[0] !== $after[0] ? 'Plano trocado para ' . $plan->name . '.' : null;
        }

        $log('vinculou', null, null, $plan->name, ($p['plan_price'] ?? null) !== null && ($p['plan_price'] ?? '') !== '' ? (float) $p['plan_price'] : (float) $plan->price);
        \App\Support\StudentBilling::assign(Auth::id(), $student->id, $plan, [
            'start_date'     => $p['plan_start'] ?? now()->toDateString(),
            'price'          => $p['plan_price'] ?? null,
            'paid_now'       => ($p['plan_paid'] ?? '0') === '1',
            'payment_method' => $p['plan_method'] ?? null,
        ]);

        return ($p['plan_paid'] ?? '0') === '1' ? 'Plano vinculado e 1ª mensalidade registrada como paga.' : 'Plano vinculado; a 1ª mensalidade ficou em aberto.';
    }

    /**
     * Salva novo aluno e cria vínculo.
     */
    public function storeStudent(Request $request)
    {
        // Verifica limite de alunos do plano
        $user = Auth::user();
        $maxStudents = $user->max_students ?? 0;
        $currentStudents = $user->students()->count();

        if (!\App\Support\ApexPlans::isUnlimited($maxStudents) && $currentStudents >= $maxStudents) {
            return redirect()->back()->with('error', "Você atingiu o limite de {$maxStudents} alunos do seu plano. Faça upgrade para adicionar mais alunos.");
        }

        // Limpa CPF e Telefone antes da validação para garantir unicidade correta
        $request->merge([
            'cpf' => preg_replace('/[^0-9]/', '', $request->cpf),
            'phone' => preg_replace('/[^0-9]/', '', $request->phone),
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'cpf' => ['required', 'string', 'unique:users,cpf', new Cpf],
            'birth_date' => 'required|date',
            'gender' => 'required|string',
            'assessment_frequency' => 'required|integer|in:15,30,60,90',
            'password' => 'required|min:6',
            'address_cep' => ['nullable', 'regex:/^\d{5}-\d{3}$/'],
            'address_state' => 'nullable|string|size:2',
            'address_city' => 'nullable|string|max:255',
            'address_street' => 'nullable|string|max:255',
            'address_neighborhood' => 'nullable|string|max:255',
            'address_number' => 'nullable|string|max:30',
        ]);

        $planInput = $this->validatedPlanInput($request);

        $validated['address_state'] = $validated['address_state'] ? mb_strtoupper($validated['address_state']) : null;
        $validated['address'] = \App\Support\StudentAddress::line($validated); // endereço é opcional

        $planMsg = null;
        DB::transaction(function () use ($validated, $planInput, &$planMsg) {
            // 1. Criar Usuário
            $student = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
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

            // 2. Criar Vínculo
            ProfessionalStudent::create([
                'student_id' => $student->id,
                'professional_id' => Auth::id(),
                'type' => 'personal',
            ]);

            // 3. Plano e pagamento (opcional)
            $planMsg = $this->applyStudentPlan($student, $planInput);

            // Sem plano, só um serviço avulso
            if (empty($planInput['plan_id']) && ! empty($planInput['service_id'])) {
                $service = \App\Models\Service::where('personal_id', Auth::id())->findOrFail($planInput['service_id']);
                $paid = ($planInput['plan_paid'] ?? '0') === '1';
                $service->charge($student->id, (float) ($planInput['plan_price'] ?? $service->price),
                    $planInput['plan_start'] ?? now()->toDateString(), $paid, $planInput['plan_method'] ?? null);
                $planMsg = 'Serviço lançado: ' . $service->name . ($paid ? ', já pago.' : ', em aberto.');
            }
        });

        return redirect()->route('personal.dashboard')->with('success', 'Aluno cadastrado com sucesso!' . ($planMsg ? ' ' . $planMsg : ''));
    }

    /**
     * Tela de edição de perfil do aluno.
     */
    public function editStudent(User $student)
    {
        $this->validateStudentBelongsToPersonal($student);
        $currentPlan = \App\Support\StudentBilling::current(Auth::id(), $student->id);
        $plans = \App\Models\FinancialPlan::where('personal_id', Auth::id())
            ->where(fn ($q) => $q->where('active', true)->orWhere('id', $currentPlan?->financial_plan_id))
            ->orderBy('price')->get();

        return view('personal.students.edit', compact('student', 'plans', 'currentPlan'));
    }

    /**
     * Atualiza dados do aluno.
     */
    public function updateStudent(Request $request, User $student)
    {
        $this->validateStudentBelongsToPersonal($student);

        // Limpa CPF e Telefone antes da validação
        $request->merge([
            'cpf' => preg_replace('/[^0-9]/', '', $request->cpf),
            'phone' => preg_replace('/[^0-9]/', '', $request->phone),
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $student->id,
            'phone' => 'nullable|string|max:20',
            'cpf' => ['required', 'string', new Cpf, 'unique:users,cpf,' . $student->id],
            'birth_date' => 'required|date',
            'gender' => 'required|string',
            'assessment_frequency' => 'required|integer|in:15,30,60,90',
            'address_cep' => ['nullable', 'regex:/^\d{5}-\d{3}$/'],
            'address_state' => 'nullable|string|size:2',
            'address_city' => 'nullable|string|max:255',
            'address_street' => 'nullable|string|max:255',
            'address_neighborhood' => 'nullable|string|max:255',
            'address_number' => 'nullable|string|max:30',
        ]);

        $validated['address_state'] = $validated['address_state'] ? mb_strtoupper($validated['address_state']) : null;
        $validated['address'] = \App\Support\StudentAddress::line($validated); // endereço é opcional

        $planInput = $this->validatedPlanInput($request, $student);

        $planMsg = DB::transaction(function () use ($student, $validated, $planInput) {
            $student->update($validated);

            return $this->applyStudentPlan($student, $planInput);
        });

        return redirect()->route('personal.students.show', $student)
            ->with('success', 'Perfil do aluno atualizado com sucesso!' . ($planMsg ? ' ' . $planMsg : ''));
    }

    /** Aba "Plano" da página do aluno: vincular, trocar ou encerrar, com motivo. */
    /**
     * Nova venda (aba Vendas): começa um contrato novo. Se o aluno já tem contrato, ele é cancelado com o
     * motivo escolhido e a cobrança que ficou em aberto é limpa (ex.: aluno inativo que voltou).
     */
    public function storeSale(Request $request, User $student)
    {
        $this->validateStudentBelongsToPersonal($student);
        $price = trim((string) $request->input('sale_price'));
        if (str_contains($price, ',')) {
            $request->merge(['sale_price' => str_replace(['.', ','], ['', '.'], $price)]);
        }
        $data = $request->validate([
            'sale_plan_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('financial_plans', 'id')->where('personal_id', Auth::id())],
            'sale_price'   => 'nullable|numeric|min:0',
            'sale_start'   => 'required|date',
            'sale_paid'    => 'required|in:0,1',
            'sale_method'  => 'nullable|required_if:sale_paid,1|in:pix,cartao,dinheiro,outro',
            'sale_reason'  => 'nullable|string|max:160',
            'sale_current' => 'nullable|integer',
        ], [
            'sale_plan_id.required' => 'Escolha o plano vendido.',
            'sale_paid.required' => 'Escolha se você já recebeu a 1ª mensalidade.',
            'sale_method.required_if' => 'Escolha a forma de pagamento.',
        ]);
        $plan = \App\Models\FinancialPlan::where('personal_id', Auth::id())->findOrFail($data['sale_plan_id']);

        DB::transaction(function () use ($request, $student, $data, $plan) {
            // Uma venda por vez para o mesmo aluno: no clique duplo, a segunda já enxerga o contrato criado pela primeira
            User::whereKey($student->id)->lockForUpdate()->first();
            $current = \App\Support\StudentBilling::current(Auth::id(), $student->id);
            // sale_current: o contrato que a tela mostrava quando a venda foi preenchida
            $changed = $request->has('sale_current') && (int) ($data['sale_current'] ?? 0) !== (int) $current?->id;
            if ($current && ($changed || blank($data['sale_reason'] ?? null))) {
                throw \Illuminate\Validation\ValidationException::withMessages(['sale_reason' => $this->hasContractMessage($student, $current)]);
            }

            $log = fn (string $action, ?string $fromPlan, $fromPrice, ?string $toPlan, $toPrice, ?string $reason) => \App\Models\StudentPlanChange::create([
                'personal_id' => Auth::id(), 'student_id' => $student->id, 'action' => $action,
                'from_plan' => $fromPlan, 'from_price' => $fromPrice, 'to_plan' => $toPlan, 'to_price' => $toPrice, 'reason' => $reason,
            ]);
            $previous = $current ? \App\Support\StudentBilling::snapshot($current) : null;
            if ($current) {
                $log('encerrou', $current->financialPlan?->name, $current->amount(), null, null, $data['sale_reason']);
                \App\Support\StudentBilling::end($current, $data['sale_reason'], true);
            }
            $price = $data['sale_price'] ?? null;
            $log('vinculou', null, null, $plan->name, $price !== null && $price !== '' ? (float) $price : (float) $plan->price, null);
            \App\Support\StudentBilling::assign(Auth::id(), $student->id, $plan, [
                'start_date'     => $data['sale_start'],
                'price'          => $price,
                'paid_now'       => $data['sale_paid'] === '1',
                'payment_method' => $data['sale_method'] ?? null,
                'replaced'       => $previous,
            ]);
            \App\Support\StudentBilling::reactivate($student->id); // aluno desativado que voltou
        });

        return redirect()->route('personal.students.show', ['student' => $student, 'aba' => 'vendas'])
            ->with('success', 'Venda lançada: ' . $plan->name . '.' . ($data['sale_paid'] === '1' ? ' O recebimento já está no Financeiro.' : ' A 1ª mensalidade ficou em aberto no Financeiro.'));
    }

    private function hasContractMessage(User $student, \App\Models\StudentPlan $current): string
    {
        $status = \App\Support\StudentStatus::resolve($student, collect([$current]));
        $name = $current->financialPlan?->name ?? 'contrato atual';

        return ($status['status'] === \App\Support\StudentStatus::ACTIVE
                ? 'Este aluno já possui um plano ativo: ' . $name . '.'
                : 'Este aluno já possui um contrato ' . mb_strtolower($status['label']) . ': ' . $name . '.')
            . ' Nada foi lançado agora. Para renovar, receba a mensalidade na aba Financeiro. Para trocar por um contrato novo, diga o motivo abaixo e lance de novo.';
    }

    /** Excluir venda (lançada errado). O que já foi recebido continua no caixa; só o estorno tira. */
    public function destroySale(User $student, \App\Models\Sale $sale)
    {
        $this->validateStudentBelongsToPersonal($student);
        abort_unless((int) $sale->personal_id === (int) Auth::id() && (int) $sale->student_id === (int) $student->id, 404);

        $status = fn () => \App\Support\StudentStatus::forStudents(Auth::user(), collect([$student]))[$student->id];
        $wasInactive = $status()['status'] === \App\Support\StudentStatus::INACTIVE;
        $reopened = \App\Support\StudentBilling::deleteSale($sale);
        // Sem contrato o aluno apareceria como ativo: quem estava inativo continua inativo
        $keptInactive = $wasInactive && $student->is_active && ! $status()['has_plan'];
        if ($keptInactive) {
            $student->update(['is_active' => false]);
        }

        return redirect()->route('personal.students.show', ['student' => $student, 'aba' => 'vendas'])
            ->with('success', ($reopened ? 'Venda excluída e contrato anterior reaberto.' : 'Venda excluída.') . ' O que já tinha sido recebido continua no caixa.'
                . ($keptInactive ? ' O aluno continua inativo: se ele voltar, use Desbloquear Acesso.' : ''));
    }

    public function updateStudentPlan(Request $request, User $student)
    {
        $this->validateStudentBelongsToPersonal($student);
        $request->merge(['plan_id' => $request->input('plan_id', '')]);
        $planInput = $this->validatedPlanInput($request, $student);
        $reason = $request->validate(['plan_reason' => 'nullable|string|max:1000'])['plan_reason'] ?? null;

        $msg = DB::transaction(fn () => $this->applyStudentPlan($student, $planInput, $reason));

        return redirect()->route('personal.students.show', ['student' => $student, 'aba' => 'plano'])
            ->with('success', $msg ?: 'Plano atualizado.');
    }

    /** Liga/desliga "Nunca travar este aluno" (treino e dieta não travam mesmo com a mensalidade atrasada). */
    public function toggleNeverBlock(User $student)
    {
        $this->validateStudentBelongsToPersonal($student);
        $sp = \App\Models\StudentPlan::where('student_id', $student->id)->where('personal_id', Auth::id())
            ->whereIn('status', ['active', 'overdue', 'suspended'])->latest('id')->firstOrFail();
        $on = ! $sp->never_block;
        $sp->update(['never_block' => $on] + ($on && $sp->status === 'suspended' ? ['status' => 'overdue'] : []));

        return redirect()->route('personal.students.show', ['student' => $student, 'aba' => 'plano'])
            ->with('success', $on ? 'Pronto: o treino e a dieta deste aluno nunca serão travados.' : 'Pronto: este aluno volta a seguir a regra de travar treino e dieta.');
    }

    public function updateStudentPhoto(Request $request, User $student)
    {
        $this->validateStudentBelongsToPersonal($student);

        $validated = $request->validate([
            'profile_photo' => ['required', 'image', 'max:5120'],
        ]);

        if (!empty($student->profile_photo_path)) {
            Storage::disk('public')->delete($student->profile_photo_path);
        }

        $student->update([
            'profile_photo_path' => $request->file('profile_photo')->store('profile-photos', 'public'),
        ]);

        return redirect()->route('personal.students.show', $student)
            ->with('success', 'Foto do aluno atualizada com sucesso!');
    }

    /**
     * Perfil do Aluno (Visão do Personal).
     */
    public function showStudent(User $student)
    {
        $this->validateStudentBelongsToPersonal($student);
        // Abriu o aluno: some o aviso de novo cadastro do sininho
        ProfessionalStudent::where('professional_id', Auth::id())->where('student_id', $student->id)
            ->whereNotNull('signup_alert_at')->update(['signup_alert_at' => null]);

        $measurements = BodyMeasurement::where('student_id', $student->id)->latest()->get();
        $workouts = $student->workoutPlans()->with('days.exercises')->latest()->get();
        // Último dia em que o aluno marcou exercício de cada treino (aba Treinos)
        $workoutLastDone = \App\Models\WorkoutLog::where('workout_logs.student_id', $student->id)
            ->join('exercises', 'exercises.id', '=', 'workout_logs.exercise_id')
            ->join('workout_days', 'workout_days.id', '=', 'exercises.workout_day_id')
            ->groupBy('workout_days.workout_plan_id')
            ->selectRaw('workout_days.workout_plan_id as plan_id, MAX(workout_logs.date) as last_date')
            ->pluck('last_date', 'plan_id');
        $diets = $student->dietPlans()->latest()->get();

        $measurementsChronological = BodyMeasurement::where('student_id', $student->id)
            ->orderBy('date')
            ->get();
        $evolutionDates        = $measurementsChronological->pluck('date')->map(fn($d) => $d ? $d->format('d/m/Y') : null)->filter()->values()->toArray();
        $evolutionWeights      = $measurementsChronological->pluck('weight')->toArray();
        $evolutionMuscleMasses = $measurementsChronological->pluck('muscle_mass')->toArray();
        $evolutionBodyFats     = $measurementsChronological->pluck('body_fat')->toArray();

        $aiAssessments = \App\Models\Assessment::where('student_id', $student->id)
            ->where('personal_id', auth()->id())
            ->where('status', 'approved')
            ->with('workoutPlan')
            ->latest()
            ->get();

        $currentPlan = \App\Support\StudentBilling::current(Auth::id(), $student->id);
        $planBase = \App\Models\Payment::where('personal_id', Auth::id())->where('student_id', $student->id);
        $planOverdue = (float) (clone $planBase)->where(fn ($q) => $q->where('status', 'overdue')
            ->orWhere(fn ($q2) => $q2->where('status', 'pending')->whereDate('due_date', '<', today())))->sum('amount');
        $planLastPaid = (clone $planBase)->where('status', 'paid')->latest('paid_at')->first();
        $planPayments = (clone $planBase)->with('studentPlan.financialPlan')->orderByDesc('due_date')->orderByDesc('id')->limit(60)->get();
        $studentSales = \App\Models\Sale::where('personal_id', Auth::id())->where('student_id', $student->id)->orderByDesc('sold_at')->orderByDesc('id')->get();

        $evo = \App\Support\EvolutionReport::build($student, request()->integer('de') ?: null, request()->integer('ate') ?: null);
        $plans = \App\Models\FinancialPlan::where('personal_id', Auth::id())
            ->where(fn ($q) => $q->where('active', true)->orWhere('id', $currentPlan?->financial_plan_id))
            ->orderBy('price')->get();
        $planChanges = \App\Models\StudentPlanChange::where('personal_id', Auth::id())->where('student_id', $student->id)->latest('id')->limit(30)->get();

        $services = \App\Models\Service::where('personal_id', Auth::id())->where('active', true)->orderBy('name')->get();

        return view('personal.students.show', compact(
            'student', 'evo', 'services', 'plans', 'planChanges', 'currentPlan', 'planOverdue', 'planLastPaid', 'planPayments', 'studentSales', 'measurements', 'workouts', 'workoutLastDone', 'diets',
            'measurementsChronological', 'evolutionDates', 'evolutionWeights', 'evolutionMuscleMasses', 'evolutionBodyFats',
            'aiAssessments'
        ));
    }

    /**
     * Tela para adicionar nova medida.
     */
    public function createMeasurement(User $student)
    {
        $this->validateStudentBelongsToPersonal($student);
        $previousMeasurement = BodyMeasurement::where('student_id', $student->id)->latest()->first();
        return view('personal.measurements.create', compact('student', 'previousMeasurement'));
    }

    /**
     * Salva nova medida.
     */
    public function storeMeasurement(Request $request, User $student)
    {
        $this->validateStudentBelongsToPersonal($student);
        
        // Pré-processamento: Trocar vírgula por ponto em todos os campos numéricos
        $input = $request->all();
        foreach ($input as $key => $value) {
            if (is_string($value) && is_numeric(str_replace(',', '.', $value))) {
                $input[$key] = str_replace(',', '.', $value);
            }
        }
        // Altura sempre em cm: quem digita 1,75 quer dizer 175
        if (is_numeric($input['height'] ?? null) && $input['height'] > 0 && $input['height'] < 3) {
            $input['height'] = round($input['height'] * 100, 1);
        }
        $request->replace($input);

        $validated = $request->validate([
            'date' => 'required|date',
            'weight' => 'nullable|numeric',
            'height' => 'nullable|numeric',
            'body_fat' => 'nullable|numeric',
            'muscle_mass' => 'nullable|numeric',
            'chest' => 'nullable|numeric',
            'left_arm' => 'nullable|numeric',
            'right_arm' => 'nullable|numeric',
            'waist' => 'nullable|numeric',
            'abdomen' => 'nullable|numeric',
            'hips' => 'nullable|numeric',
            'left_thigh' => 'nullable|numeric',
            'right_thigh' => 'nullable|numeric',
            'left_calf' => 'nullable|numeric',
            'right_calf' => 'nullable|numeric',
            // Skinfolds
            'subescapular' => 'nullable|numeric',
            'tricipital' => 'nullable|numeric',
            'bicipital' => 'nullable|numeric',
            'toracica' => 'nullable|numeric',
            'abdominal_fold' => 'nullable|numeric',
            'axilar_media' => 'nullable|numeric',
            'suprailiaca' => 'nullable|numeric',
            'coxa_fold' => 'nullable|numeric',
            'panturrilha_fold' => 'nullable|numeric',
            'sum_skinfolds' => 'nullable|numeric',
            // Additional circumferences
            'ombro' => 'nullable|numeric',
            'torax' => 'nullable|numeric',
            'abdomen_inferior' => 'nullable|numeric',
            'left_arm_contracted' => 'nullable|numeric',
            'right_arm_contracted' => 'nullable|numeric',
            'left_forearm' => 'nullable|numeric',
            'right_forearm' => 'nullable|numeric',
            'left_thigh_proximal' => 'nullable|numeric',
            'left_thigh_medial' => 'nullable|numeric',
            'left_thigh_distal' => 'nullable|numeric',
            'right_thigh_proximal' => 'nullable|numeric',
            'right_thigh_medial' => 'nullable|numeric',
            'right_thigh_distal' => 'nullable|numeric',
            // Methods/results
            'guedes_density' => 'nullable|numeric',
            'guedes_fat_pct' => 'nullable|numeric',
            'guedes_fat_mass' => 'nullable|numeric',
            'guedes_lean_mass' => 'nullable|numeric',
            'pollock3_density' => 'nullable|numeric',
            'pollock3_fat_pct' => 'nullable|numeric',
            'pollock3_fat_mass' => 'nullable|numeric',
            'pollock3_lean_mass' => 'nullable|numeric',
            'pollock7_density' => 'nullable|numeric',
            'pollock7_fat_pct' => 'nullable|numeric',
            'pollock7_fat_mass' => 'nullable|numeric',
            'pollock7_lean_mass' => 'nullable|numeric',
            'notes' => 'nullable|string',
            'posture_notes' => 'nullable|string|max:5000',
            'photo_front' => 'nullable|image|max:5120', // Max 5MB
            'photo_back' => 'nullable|image|max:5120',
            'photo_side' => 'nullable|image|max:5120',
            'photo_side_right' => 'nullable|image|max:5120',
            'photo_side_left' => 'nullable|image|max:5120',
            'photo_extra' => 'nullable|array|max:9',
            'photo_extra.*' => 'nullable|image|max:5120',
            'replace_extra_photos' => 'nullable|array',
            'replace_extra_photos.*' => 'nullable|image|max:5120',
            'remove_extra_photos' => 'nullable|array',
            'remove_extra_photos.*' => 'nullable|integer|min:0',
            'injuries' => 'nullable|string',
            'medications' => 'nullable|string',
            'surgeries' => 'nullable|string',
            'pain_points' => 'nullable|string',
            'habits' => 'nullable|string',
            'goal' => 'nullable|string',
            'skip_skinfold_protocol' => 'nullable|boolean',
            'exam_files' => 'nullable|array|max:6',
            'exam_files.*' => 'file|max:20480|mimes:pdf,jpg,jpeg,png,webp,heic,heif',
        ], [
            'exam_files.*.mimes' => 'Exames: envie em PDF ou foto (JPG, PNG, WEBP ou HEIC).',
            'exam_files.*.max' => 'Exames: cada arquivo pode ter no máximo 20 MB.',
        ]);

        // Adiciona IDs que não vêm do formulário
        $data = $validated;
        $skipSkinfoldProtocol = !empty($data['skip_skinfold_protocol']);
        unset($data['skip_skinfold_protocol'], $data['exam_files']);
        
        // DEBUG: Log TODOS os valores de dobras
        Log::info('DEBUG COMPLETO: Valores de dobras recebidos', [
            'subescapular' => $data['subescapular'] ?? 'null',
            'tricipital' => $data['tricipital'] ?? 'null',
            'bicipital' => $data['bicipital'] ?? 'null',
            'toracica' => $data['toracica'] ?? 'null',
            'abdominal_fold' => $data['abdominal_fold'] ?? 'null',
            'axilar_media' => $data['axilar_media'] ?? 'null',
            'suprailiaca' => $data['suprailiaca'] ?? 'null',
            'coxa_fold' => $data['coxa_fold'] ?? 'null',
            'panturrilha_fold' => $data['panturrilha_fold'] ?? 'null',
            'sum_skinfolds' => $data['sum_skinfolds'] ?? 'null',
        ]);
        
        $data['student_id'] = $student->id;
        $data['professional_id'] = Auth::id();

        $this->validateTotalPhotosLimitOnCreate($request);

        // If sum not provided, calculate sum of available skinfolds
        if (empty($data['sum_skinfolds'])) {
            $sum = 0;
            $keys = ['subescapular','tricipital','bicipital','toracica','abdominal_fold','axilar_media','suprailiaca','coxa_fold','panturrilha_fold'];
            foreach ($keys as $k) {
                if (!empty($data[$k])) {
                    $sum += (float) $data[$k];
                }
            }
            if ($sum > 0) {
                $data['sum_skinfolds'] = $sum;
            }
        }

        // Calcula composição corporal automaticamente
        if ($skipSkinfoldProtocol) {
            $data['selected_protocol'] = null;
            $data['body_fat'] = null;
            $data['muscle_mass'] = null;
            $data['guedes_density'] = null;
            $data['guedes_fat_pct'] = null;
            $data['guedes_fat_mass'] = null;
            $data['guedes_lean_mass'] = null;
            $data['pollock3_density'] = null;
            $data['pollock3_fat_pct'] = null;
            $data['pollock3_fat_mass'] = null;
            $data['pollock3_lean_mass'] = null;
            $data['pollock7_density'] = null;
            $data['pollock7_fat_pct'] = null;
            $data['pollock7_fat_mass'] = null;
            $data['pollock7_lean_mass'] = null;
        } else {
            $this->calculateBodyComposition($data, $student);
        }

        // Upload de Fotos (comprimidas antes de salvar)
        if ($request->hasFile('photo_front')) {
            $data['photo_front'] = \App\Helpers\ImageHelper::compressAndStore($request->file('photo_front'), 'assessments', 'private');
        }
        if ($request->hasFile('photo_back')) {
            $data['photo_back'] = \App\Helpers\ImageHelper::compressAndStore($request->file('photo_back'), 'assessments', 'private');
        }
        if ($request->hasFile('photo_side')) {
            $data['photo_side'] = \App\Helpers\ImageHelper::compressAndStore($request->file('photo_side'), 'assessments', 'private');
        }
        if ($request->hasFile('photo_side_right')) {
            $data['photo_side_right'] = \App\Helpers\ImageHelper::compressAndStore($request->file('photo_side_right'), 'assessments', 'private');
        }
        if ($request->hasFile('photo_side_left')) {
            $data['photo_side_left'] = \App\Helpers\ImageHelper::compressAndStore($request->file('photo_side_left'), 'assessments', 'private');
        }
        if ($request->hasFile('photo_extra')) {
            $extraPhotos = [];
            foreach ($request->file('photo_extra') as $extraPhoto) {
                $extraPhotos[] = \App\Helpers\ImageHelper::compressAndStore($extraPhoto, 'assessments', 'private');
            }
            $data['extra_photos'] = $extraPhotos;
        }

        BodyMeasurement::create($data);

        // Exames e laudos enviados junto com a avaliação vão para a aba "Exames e laudos" do aluno
        foreach ((array) $request->file('exam_files', []) as $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
            \App\Models\StudentDocument::create([
                'personal_id' => Auth::id(),
                'student_id' => $student->id,
                'kind' => 'exame',
                'title' => mb_substr(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'Exame', 0, 150),
                'document_date' => $data['date'] ?? null,
                'path' => $file->storeAs('student-documents/' . Auth::id() . '/' . $student->id, \Illuminate\Support\Str::random(32) . '.' . $ext, \App\Models\StudentDocument::DISK),
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 250),
                'mime' => $file->getMimeType(),
                'size_bytes' => (int) $file->getSize(),
            ]);
        }

        // Se for requisição AJAX, retornar JSON; senão, redirecionar normalmente
        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Medidas registradas com sucesso!']);
        }

        return redirect()->route('personal.students.show', $student)->with('success', 'Medidas registradas com sucesso!');
    }

    /**
     * Tela de edição de medida.
     */
    public function editMeasurement(BodyMeasurement $measurement)
    {
        $student = $measurement->student;
        $this->validateStudentBelongsToPersonal($student);
        $previousMeasurement = BodyMeasurement::where('student_id', $student->id)
            ->where('id', '<', $measurement->id)
            ->latest()
            ->first();
        return view('personal.measurements.edit', compact('measurement', 'student', 'previousMeasurement'));
    }

    /**
     * Atualiza medida existente.
     */
    public function updateMeasurement(Request $request, BodyMeasurement $measurement)
    {
        $this->validateStudentBelongsToPersonal($measurement->student);
        
        // Pré-processamento: Trocar vírgula por ponto
        $input = $request->all();
        foreach ($input as $key => $value) {
            if (is_string($value) && is_numeric(str_replace(',', '.', $value))) {
                $input[$key] = str_replace(',', '.', $value);
            }
        }
        // Altura sempre em cm: quem digita 1,75 quer dizer 175
        if (is_numeric($input['height'] ?? null) && $input['height'] > 0 && $input['height'] < 3) {
            $input['height'] = round($input['height'] * 100, 1);
        }
        $request->replace($input);

        $validated = $request->validate([
            'date' => 'required|date',
            'weight' => 'nullable|numeric',
            'height' => 'nullable|numeric',
            'body_fat' => 'nullable|numeric',
            'muscle_mass' => 'nullable|numeric',
            'chest' => 'nullable|numeric',
            'left_arm' => 'nullable|numeric',
            'right_arm' => 'nullable|numeric',
            'waist' => 'nullable|numeric',
            'abdomen' => 'nullable|numeric',
            'hips' => 'nullable|numeric',
            'left_thigh' => 'nullable|numeric',
            'right_thigh' => 'nullable|numeric',
            'left_calf' => 'nullable|numeric',
            'right_calf' => 'nullable|numeric',
            // Skinfolds
            'subescapular' => 'nullable|numeric',
            'tricipital' => 'nullable|numeric',
            'bicipital' => 'nullable|numeric',
            'toracica' => 'nullable|numeric',
            'abdominal_fold' => 'nullable|numeric',
            'axilar_media' => 'nullable|numeric',
            'suprailiaca' => 'nullable|numeric',
            'coxa_fold' => 'nullable|numeric',
            'panturrilha_fold' => 'nullable|numeric',
            'sum_skinfolds' => 'nullable|numeric',
            // Additional circumferences
            'ombro' => 'nullable|numeric',
            'torax' => 'nullable|numeric',
            'abdomen_inferior' => 'nullable|numeric',
            'left_arm_contracted' => 'nullable|numeric',
            'right_arm_contracted' => 'nullable|numeric',
            'left_forearm' => 'nullable|numeric',
            'right_forearm' => 'nullable|numeric',
            'left_thigh_proximal' => 'nullable|numeric',
            'left_thigh_medial' => 'nullable|numeric',
            'left_thigh_distal' => 'nullable|numeric',
            'right_thigh_proximal' => 'nullable|numeric',
            'right_thigh_medial' => 'nullable|numeric',
            'right_thigh_distal' => 'nullable|numeric',
            // Methods/results
            'guedes_density' => 'nullable|numeric',
            'guedes_fat_pct' => 'nullable|numeric',
            'guedes_fat_mass' => 'nullable|numeric',
            'guedes_lean_mass' => 'nullable|numeric',
            'pollock3_density' => 'nullable|numeric',
            'pollock3_fat_pct' => 'nullable|numeric',
            'pollock3_fat_mass' => 'nullable|numeric',
            'pollock3_lean_mass' => 'nullable|numeric',
            'pollock7_density' => 'nullable|numeric',
            'pollock7_fat_pct' => 'nullable|numeric',
            'pollock7_fat_mass' => 'nullable|numeric',
            'pollock7_lean_mass' => 'nullable|numeric',
            'notes' => 'nullable|string',
            'posture_notes' => 'nullable|string|max:5000',
            'photo_front' => 'nullable|image|max:5120',
            'photo_back' => 'nullable|image|max:5120',
            'photo_side' => 'nullable|image|max:5120',
            'photo_side_right' => 'nullable|image|max:5120',
            'photo_side_left' => 'nullable|image|max:5120',
            'photo_extra' => 'nullable|array|max:9',
            'photo_extra.*' => 'nullable|image|max:5120',
            'injuries' => 'nullable|string',
            'medications' => 'nullable|string',
            'surgeries' => 'nullable|string',
            'pain_points' => 'nullable|string',
            'habits' => 'nullable|string',
            'goal' => 'nullable|string',
            'skip_skinfold_protocol' => 'nullable|boolean',
        ]);

        $data = $validated;
        
        // Verifica flag para pular protocolo (compatibilidade com create e edit)
        // No edit o campo pode vir como no_skinfold_info ou skip_skinfold_protocol
        $skipSkinfoldProtocol = !empty($data['skip_skinfold_protocol']) || $request->has('no_skinfold_info');
        if (isset($data['skip_skinfold_protocol'])) unset($data['skip_skinfold_protocol']);
        if (isset($data['no_skinfold_info'])) unset($data['no_skinfold_info']);

        $this->validateTotalPhotosLimitOnUpdate($request, $measurement);

        // Recalculate sum of skinfolds if not provided
        if (empty($data['sum_skinfolds'])) {
            $sum = 0;
            $keys = ['subescapular','tricipital','bicipital','toracica','abdominal_fold','axilar_media','suprailiaca','coxa_fold','panturrilha_fold'];
            foreach ($keys as $k) {
                if (!empty($data[$k])) {
                    $sum += (float) $data[$k];
                }
            }
            if ($sum > 0) {
                $data['sum_skinfolds'] = $sum;
            }
        }

        // Calcula composição corporal automaticamente
        if ($skipSkinfoldProtocol) {
            $data['selected_protocol'] = null;
            // Se o usuário quiser limpar gordura/massa também, descomente abaixo. 
            // Geralmente se não tem dobras, esses valores calculados não fazem sentido, 
            // mas o usuário pode ter inserido manualmente? 
            // No create nós limpamos. Vamos manter consistência.
            $data['body_fat'] = null;
            $data['muscle_mass'] = null;
            
            $data['guedes_density'] = null;
            $data['guedes_fat_pct'] = null;
            $data['guedes_fat_mass'] = null;
            $data['guedes_lean_mass'] = null;
            $data['pollock3_density'] = null;
            $data['pollock3_fat_pct'] = null;
            $data['pollock3_fat_mass'] = null;
            $data['pollock3_lean_mass'] = null;
            $data['pollock7_density'] = null;
            $data['pollock7_fat_pct'] = null;
            $data['pollock7_fat_mass'] = null;
            $data['pollock7_lean_mass'] = null;
        } else {
            $this->calculateBodyComposition($data, $measurement->student);
        }

        // Upload de Fotos (comprimidas antes de salvar)
        if ($request->hasFile('photo_front')) {
            $data['photo_front'] = \App\Helpers\ImageHelper::compressAndStore($request->file('photo_front'), 'assessments', 'private');
        }
        if ($request->hasFile('photo_back')) {
            $data['photo_back'] = \App\Helpers\ImageHelper::compressAndStore($request->file('photo_back'), 'assessments', 'private');
        }
        if ($request->hasFile('photo_side')) {
            $data['photo_side'] = \App\Helpers\ImageHelper::compressAndStore($request->file('photo_side'), 'assessments', 'private');
        }
        if ($request->hasFile('photo_side_right')) {
            $data['photo_side_right'] = \App\Helpers\ImageHelper::compressAndStore($request->file('photo_side_right'), 'assessments', 'private');
        }
        if ($request->hasFile('photo_side_left')) {
            $data['photo_side_left'] = \App\Helpers\ImageHelper::compressAndStore($request->file('photo_side_left'), 'assessments', 'private');
        }
        $existingExtraPhotos = is_array($measurement->extra_photos) ? $measurement->extra_photos : [];
        $hasExtraChanges = $request->hasFile('photo_extra') || $request->hasFile('replace_extra_photos') || $request->filled('remove_extra_photos');

        if ($hasExtraChanges) {
            $removeIndexes = collect($request->input('remove_extra_photos', []))
                ->map(fn ($index) => (int) $index)
                ->unique()
                ->values()
                ->all();

            $replaceExtraPhotos = $request->file('replace_extra_photos', []);
            $processedExtraPhotos = [];

            foreach ($existingExtraPhotos as $index => $existingPath) {
                if (in_array((int) $index, $removeIndexes, true)) {
                    continue;
                }

                if (isset($replaceExtraPhotos[$index])) {
                    $processedExtraPhotos[] = \App\Helpers\ImageHelper::compressAndStore($replaceExtraPhotos[$index], 'assessments', 'private');
                } else {
                    $processedExtraPhotos[] = $existingPath;
                }
            }

            if ($request->hasFile('photo_extra')) {
                foreach ($request->file('photo_extra') as $extraPhoto) {
                    $processedExtraPhotos[] = \App\Helpers\ImageHelper::compressAndStore($extraPhoto, 'assessments', 'private');
                }
            }

            $data['extra_photos'] = array_values($processedExtraPhotos);
        }

        $measurement->update($data);

        // Se for requisição AJAX, retornar JSON; senão, redirecionar normalmente
        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Avaliação atualizada com sucesso!']);
        }

        return redirect()->route('personal.students.show', $measurement->student_id)
            ->with('success', 'Avaliação atualizada com sucesso!');
    }

    /**
     * Exclui uma medida.
     */
    public function destroyMeasurement(BodyMeasurement $measurement)
    {
        $this->validateStudentBelongsToPersonal($measurement->student);
        $studentId = $measurement->student_id;
        $measurement->delete();

        return redirect()->route('personal.students.show', $studentId)
            ->with('success', 'Avaliação excluída com sucesso!');
    }

    /**
     * Ativa ou desativa um aluno.
     */
    /**
     * Apaga o aluno (ex.: cadastros de teste). Exige digitar APAGAR.
     * Se o aluno também estiver com outro profissional, só desfaz o vínculo com este personal.
     */
    public function destroyStudent(Request $request, User $student)
    {
        $this->validateStudentBelongsToPersonal($student);
        abort_unless($student->role === 'aluno', 403);
        $request->merge(['confirm' => mb_strtoupper(trim((string) $request->input('confirm')))]);
        $request->validate(['confirm' => 'required|in:APAGAR'], ['confirm.in' => 'Digite APAGAR para confirmar.', 'confirm.required' => 'Digite APAGAR para confirmar.']);

        $name = $student->name;
        $otherLinks = ProfessionalStudent::where('student_id', $student->id)->where('professional_id', '!=', Auth::id())->exists();

        // Antes de mexer no cadastro: se o Asaas não confirmar o cancelamento do cartão, nada muda.
        \App\Support\CardSubscriptions::stopStudent($student, 'ended', $otherLinks ? (int) Auth::id() : null);

        if ($otherLinks) {
            ProfessionalStudent::where('student_id', $student->id)->where('professional_id', Auth::id())->delete();
            Log::info('Aluno desvinculado (tem outro profissional)', ['personal_id' => Auth::id(), 'student_id' => $student->id]);

            return redirect()->route('personal.students.index')->with('success', "{$name} saiu da sua lista. O cadastro continua com o outro profissional dele.");
        }

        if ($student->profile_photo_path) {
            Storage::disk('public')->delete($student->profile_photo_path);
        }
        Log::info('Aluno apagado pelo personal', ['personal_id' => Auth::id(), 'student_id' => $student->id]);
        $student->delete(); // treinos, dietas, avaliações, pagamentos e registros saem junto (cascata no banco)

        return redirect()->route('personal.students.index')->with('success', "Aluno {$name} apagado.");
    }

    public function toggleStatus(User $student)
    {
        $this->validateStudentBelongsToPersonal($student);
        // TODO: Verificar se o aluno pertence ao personal (quando tivermos vínculo many-to-many)
        
        $student->is_active = !$student->is_active;
        $student->save();

        $status = $student->is_active ? 'ativado' : 'desativado';
        
        return back()->with('success', "Aluno {$status} com sucesso.");
    }

    /**
     * Redefine a senha de um aluno vinculado ao personal.
     */
    public function resetStudentPassword(Request $request, User $student)
    {
        $this->validateStudentBelongsToPersonal($student);

        $validated = $request->validate([
            'password' => 'required|string|min:6|confirmed',
        ]);

        $student->password = Hash::make($validated['password']);
        $student->save();

        return back()->with('success', 'Senha do aluno redefinida com sucesso.');
    }

    /**
     * Calcula composição corporal (Guedes, Pollock 3 e 7) e preenche os campos automaticamente
     */
    private function validateTotalPhotosLimitOnCreate(Request $request): void
    {
        $singlePhotosCount = 0;
        if ($request->hasFile('photo_front')) $singlePhotosCount++;
        if ($request->hasFile('photo_back')) $singlePhotosCount++;
        if ($request->hasFile('photo_side') || $request->hasFile('photo_side_right')) $singlePhotosCount++;
        if ($request->hasFile('photo_side_left')) $singlePhotosCount++;

        $extraPhotosCount = count($request->file('photo_extra', []));
        $totalPhotos = $singlePhotosCount + $extraPhotosCount;

        if ($totalPhotos > 9) {
            throw ValidationException::withMessages([
                'photo_extra' => 'Você pode enviar no máximo 9 imagens no total por avaliação.',
            ]);
        }
    }

    private function validateTotalPhotosLimitOnUpdate(Request $request, BodyMeasurement $measurement): void
    {
        $frontExists = $request->hasFile('photo_front') || !empty($measurement->photo_front);
        $backExists = $request->hasFile('photo_back') || !empty($measurement->photo_back);
        $sideRightExists =
            $request->hasFile('photo_side') ||
            $request->hasFile('photo_side_right') ||
            !empty($measurement->photo_side_right) ||
            !empty($measurement->photo_side);
        $sideLeftExists = $request->hasFile('photo_side_left') || !empty($measurement->photo_side_left);

        $singlePhotosCount = ($frontExists ? 1 : 0)
            + ($backExists ? 1 : 0)
            + ($sideRightExists ? 1 : 0)
            + ($sideLeftExists ? 1 : 0);

        $existingExtraPhotosCount = is_array($measurement->extra_photos)
            ? count($measurement->extra_photos)
            : 0;

        $removeIndexes = collect($request->input('remove_extra_photos', []))
            ->map(fn ($index) => (int) $index)
            ->filter(fn ($index) => $index >= 0 && $index < $existingExtraPhotosCount)
            ->unique()
            ->count();

        $remainingExistingExtraPhotosCount = max(0, $existingExtraPhotosCount - $removeIndexes);
        $newExtraPhotosCount = count($request->file('photo_extra', []));

        $totalPhotos = $singlePhotosCount + $remainingExistingExtraPhotosCount + $newExtraPhotosCount;

        if ($totalPhotos > 9) {
            throw ValidationException::withMessages([
                'photo_extra' => 'Limite máximo atingido: esta avaliação permite até 9 imagens no total.',
            ]);
        }
    }

    protected function calculateBodyComposition(&$data, User $student)
    {
        if (empty($data['weight'])) {
            return; // Peso é obrigatório para os cálculos
        }

        $age = BodyCompositionService::calculateAge($student->birth_date);
        if (!$age) {
            return; // Idade é necessária
        }

        $skinfolds = [
            'subescapular' => $data['subescapular'] ?? null,
            'tricipital' => $data['tricipital'] ?? null,
            'bicipital' => $data['bicipital'] ?? null,
            'toracica' => $data['toracica'] ?? null,
            'abdominal_fold' => $data['abdominal_fold'] ?? null,
            'axilar_media' => $data['axilar_media'] ?? null,
            'suprailiaca' => $data['suprailiaca'] ?? null,
            'coxa_fold' => $data['coxa_fold'] ?? null,
            'panturrilha_fold' => $data['panturrilha_fold'] ?? null,
        ];

        $weight = (float) $data['weight'];
        $gender = $student->gender;

        // Calcula Guedes (3 dobras; homem: tricipital, supra-ilíaca, abdominal; mulher: subescapular, supra-ilíaca, coxa)
        $guedesResult = BodyCompositionService::calculateGuedes($weight, $age, $gender, $skinfolds);
        if ($guedesResult) {
            $data['guedes_density'] = $guedesResult['density'];
            $data['guedes_fat_pct'] = $guedesResult['fat_pct'];
            $data['guedes_fat_mass'] = $guedesResult['fat_mass'];
            $data['guedes_lean_mass'] = $guedesResult['lean_mass'];
        } else {
            // Sem as dobras de Guedes deste sexo: não guarda resultado antigo/errado
            $data['guedes_density'] = $data['guedes_fat_pct'] = $data['guedes_fat_mass'] = $data['guedes_lean_mass'] = null;
        }

        // Pollock 3 e 7 dependem de sexo; sem gênero definido, evita fallback incorreto
        if (empty($gender)) {
            $data['pollock3_density'] = null;
            $data['pollock3_fat_pct'] = null;
            $data['pollock3_fat_mass'] = null;
            $data['pollock3_lean_mass'] = null;
            $data['pollock7_density'] = null;
            $data['pollock7_fat_pct'] = null;
            $data['pollock7_fat_mass'] = null;
            $data['pollock7_lean_mass'] = null;

            Log::warning('Cálculo Pollock ignorado: gênero do aluno não informado.', [
                'student_id' => $student->id,
                'student_name' => $student->name,
            ]);

            return;
        }

        // Calcula Pollock 3 (tricipital, suprailíaca, coxa - apenas estas 3 dobras!)
        // IMPORTANTE: NÃO inclui panturrilha ou outras dobras
        $pollock3Result = BodyCompositionService::calculatePollock3($weight, $age, $gender, $skinfolds);
        if ($pollock3Result) {
            $data['pollock3_density'] = $pollock3Result['density'];
            $data['pollock3_fat_pct'] = $pollock3Result['fat_pct'];
            $data['pollock3_fat_mass'] = $pollock3Result['fat_mass'];
            $data['pollock3_lean_mass'] = $pollock3Result['lean_mass'];
        }

        // Calcula Pollock 7
        $pollock7Result = BodyCompositionService::calculatePollock7($weight, $age, $gender, $skinfolds);
        if ($pollock7Result) {
            $data['pollock7_density'] = $pollock7Result['density'];
            $data['pollock7_fat_pct'] = $pollock7Result['fat_pct'];
            $data['pollock7_fat_mass'] = $pollock7Result['fat_mass'];
            $data['pollock7_lean_mass'] = $pollock7Result['lean_mass'];
        }
    }

    public function evolutionIndex()
    {
        $user = Auth::user();
        $students = $user->students()->orderBy('users.name')->get(['users.id', 'users.name', 'users.profile_photo_path']);
        return view('personal.evolution.index', compact('students'));
    }

    public function evolutionData(User $student)
    {
        $this->validateStudentBelongsToPersonal($student);

        $r = \App\Support\EvolutionReport::build($student, request()->integer('from') ?: null, request()->integer('to') ?: null);
        $series = $r['series'];
        $groups = [];
        foreach (\App\Support\EvolutionReport::GROUPS as $key => $g) {
            $groups[$key] = ['title' => $g['title'], 'items' => array_map(fn ($i) => ['field' => $i[0], 'label' => $i[1], 'unit' => $i[2], 'good' => $i[3]], $g['items'])];
        }

        return response()->json([
            'student'    => ['id' => $student->id, 'name' => $student->name],
            'dates'      => $r['dates'],
            'weights'    => $series['weight'] ?? array_fill(0, $r['count'], null),
            'muscles'    => $series['muscle_mass'] ?? array_fill(0, $r['count'], null),
            'bodyFats'   => $series['body_fat'] ?? array_fill(0, $r['count'], null),
            'summary'    => $r['summary'],
            'history'    => $r['history'],
            'comparison' => \App\Support\EvolutionReport::legacyComparison($r),
            // Novos: todas as medidas por data, comparativos prontos e o quadro das coxas
            'series'     => $series,
            'groups'     => $groups,
            'vs_prev'    => $r['vs_prev'],
            'vs_first'   => $r['vs_first'],
            'thighs'     => $r['thighs'],
            'thighs_first' => $r['thighs_first'],
            'map'       => $r['map'],
            // Comparativo livre: o personal escolhe as duas avaliações (?from=ID&to=ID)
            'evaluations' => $r['evaluations'],
            'pair'      => $r['pair'],
        ]);
    }

    /** PDF "Resultado da avaliação" para entregar ao aluno (funciona já na 1ª avaliação). */
    public function measurementResultPdf(BodyMeasurement $measurement)
    {
        $student = User::findOrFail($measurement->student_id);
        $this->validateStudentBelongsToPersonal($student);

        $r = \App\Support\AssessmentResult::build($measurement, Auth::id());

        $slug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', \Illuminate\Support\Str::ascii($student->name)));
        $slug = trim($slug, '-') ?: 'aluno';

        $pdf = Pdf::loadView('personal.measurements.result-pdf', [
            'r' => $r,
            'professional' => Auth::user(),
            'generatedAt' => now()->timezone('America/Sao_Paulo'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('avaliacao-' . $slug . '-' . ($measurement->date?->format('Y-m-d') ?? now()->format('Y-m-d')) . '.pdf');
    }

    public function evolutionExportPdf(User $student)
    {
        $this->validateStudentBelongsToPersonal($student);
        /** @var User $professional */
        $professional = Auth::user();

        $r = \App\Support\EvolutionReport::build($student, request()->integer('from') ?: null, request()->integer('to') ?: null);

        $slug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', \Illuminate\Support\Str::ascii($student->name)));
        $slug = trim($slug, '-') ?: 'aluno';

        $pdf = Pdf::loadView('personal.evolution.pdf', [
            'student' => $student,
            'professional' => $professional,
            'report' => $r,
            'generatedAt' => now()->timezone('America/Sao_Paulo'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('evolucao-' . $slug . '-' . now()->format('Ymd-His') . '.pdf');
    }
}
