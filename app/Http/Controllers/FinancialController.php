<?php

namespace App\Http\Controllers;

use App\Exports\FinancialReportExport;
use App\Models\FinancialPlan;
use App\Models\StudentPlan;
use App\Models\Payment;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class FinancialController extends Controller
{
    /** Modelos para começar um plano rápido (o personal ajusta nome e valor). */
    public const PLAN_MODELS = [
        'consultoria' => ['name' => 'Consultoria online', 'hint' => 'treino e acompanhamento a distância', 'periodicity' => 'monthly', 'description' => 'Treino montado e ajustado pelo app, com acompanhamento a distância.'],
        'p2x'         => ['name' => 'Personal 2x por semana', 'hint' => 'aulas presenciais', 'periodicity' => 'monthly', 'description' => '2 aulas presenciais por semana.'],
        'p3x'         => ['name' => 'Personal 3x por semana', 'hint' => 'aulas presenciais', 'periodicity' => 'monthly', 'description' => '3 aulas presenciais por semana.'],
        'trimestral'  => ['name' => 'Pacote trimestral', 'hint' => 'pago a cada 3 meses', 'periodicity' => 'quarterly', 'description' => 'Plano fechado por 3 meses.'],
    ];

    protected function personal(): User
    {
        return Auth::user();
    }

    protected function validatePlanOwnership(FinancialPlan $plan): void
    {
        if ($plan->personal_id !== Auth::id()) abort(403);
    }

    protected function validateStudentPlanOwnership(StudentPlan $sp): void
    {
        if ($sp->personal_id !== Auth::id()) abort(403);
    }

    protected function validatePaymentOwnership(Payment $payment): void
    {
        if ($payment->personal_id !== Auth::id()) abort(403);
    }

    // ─── Dashboard ────────────────────────────────────────────────────────────

    public function dashboard(Request $request)
    {
        $personalId = Auth::id();
        $today      = Carbon::today();

        // Mês escolhido (?mes=2026-11); padrão: mês atual. Não deixa passar do mês atual.
        $month = $today->copy()->startOfMonth();
        if (preg_match('/^\d{4}-\d{2}$/', (string) $request->query('mes'))) {
            $picked = Carbon::createFromFormat('Y-m-d', $request->query('mes') . '-01')->startOfDay();
            if ($picked->lte($month)) {
                $month = $picked;
            }
        }
        $isCurrent = $month->equalTo($today->copy()->startOfMonth());
        $prevMonth = $month->copy()->subMonth();

        $paidIn = fn (Carbon $m) => Payment::where('personal_id', $personalId)
            ->where('status', 'paid')
            ->whereYear('paid_at', $m->year)
            ->whereMonth('paid_at', $m->month);

        // Dinheiro que entrou no caixa no mês (pela data em que o aluno pagou)
        $recebido      = (float) $paidIn($month)->sum('amount');
        $qtdRecebidos  = $paidIn($month)->count();
        // No mês corrente, compara com o mesmo período do mês anterior (dia 1 até o dia de hoje),
        // senão o começo do mês sempre pareceria uma queda.
        $ateDia = $isCurrent ? min($today->day, $prevMonth->daysInMonth) : null;
        $recebidoAntes = (float) $paidIn($prevMonth)
            ->when($ateDia, fn ($q) => $q->whereDate('paid_at', '<=', $prevMonth->copy()->day($ateDia)))
            ->sum('amount');
        $variacao      = $recebidoAntes > 0 ? round(($recebido - $recebidoAntes) / $recebidoAntes * 100) : null;
        $ticketMedio   = $qtdRecebidos > 0 ? $recebido / $qtdRecebidos : 0;

        // Cobranças do mês que ainda vão vencer (só faz sentido no mês atual)
        $aReceberQuery = Payment::where('personal_id', $personalId)
            ->where('status', 'pending')
            ->whereDate('due_date', '>=', $today)
            ->whereYear('due_date', $month->year)
            ->whereMonth('due_date', $month->month);
        $aReceber    = (float) (clone $aReceberQuery)->sum('amount');
        $qtdAReceber = (clone $aReceberQuery)->count();

        // Em atraso: tudo que venceu e não foi pago, de qualquer mês
        $overdueQuery = Payment::where('personal_id', $personalId)
            ->where(fn ($q) => $q->where('status', 'overdue')
                ->orWhere(fn ($q2) => $q2->where('status', 'pending')->whereDate('due_date', '<', $today)));
        $emAtraso       = (float) (clone $overdueQuery)->sum('amount');
        $alunosAtraso   = (clone $overdueQuery)->distinct()->count('student_id');
        $atrasados      = (clone $overdueQuery)->with('student')->orderBy('due_date')->limit(6)->get();

        $alunosAtivos     = StudentPlan::where('personal_id', $personalId)->where('status', 'active')->count();
        $alunosBloqueados = StudentPlan::where('personal_id', $personalId)->blockedNotInactive()->count();
        $alunosInativos   = StudentPlan::where('personal_id', $personalId)->inactiveByPayment()->count();

        // Receita dos 12 meses que terminam no mês escolhido
        $receitaMensal = [];
        for ($i = 11; $i >= 0; $i--) {
            $m = $month->copy()->subMonths($i);
            $receitaMensal[] = [
                'label' => ucfirst($m->locale('pt_BR')->translatedFormat('M')) . '/' . $m->format('y'),
                'key'   => $m->format('Y-m'),
                'value' => (float) $paidIn($m)->sum('amount'),
            ];
        }
        $totalAno = (float) Payment::where('personal_id', $personalId)->where('status', 'paid')
            ->whereYear('paid_at', $month->year)->whereDate('paid_at', '<=', $month->copy()->endOfMonth())->sum('amount');
        $comReceita = array_filter(array_column($receitaMensal, 'value'));
        $mediaMensal = $comReceita ? array_sum($comReceita) / count($comReceita) : 0;
        $melhorMes = collect($receitaMensal)->sortByDesc('value')->first();

        // Formas de pagamento do mês (os dois formulários gravam nomes diferentes)
        $metodoNome = fn ($m) => match ($m) {
            'pix' => 'Pix',
            'card', 'cartao' => 'Cartão',
            'cash', 'dinheiro' => 'Dinheiro',
            'other', 'outro' => 'Outro',
            default => 'Não informado',
        };
        $formas = $paidIn($month)->get(['payment_method', 'amount'])
            ->groupBy(fn ($p) => $metodoNome($p->payment_method))
            ->map(fn ($g, $nome) => ['nome' => $nome, 'valor' => (float) $g->sum('amount'), 'qtd' => $g->count()])
            ->sortByDesc('valor')->values();

        $ultimosRecebidos = $paidIn($month)->with('student', 'studentPlan.financialPlan')
            ->orderByDesc('paid_at')->orderByDesc('id')->limit(6)->get();

        // Vencem nos próximos 7 dias (planos ativos)
        $proximosVencimentos = StudentPlan::with('student', 'financialPlan')
            ->where('personal_id', $personalId)
            ->where('status', 'active')
            ->whereBetween('due_date', [$today, $today->copy()->addDays(7)->endOfDay()])
            ->orderBy('due_date')
            ->limit(6)
            ->get();

        return view('personal.financial.dashboard', compact(
            'month', 'isCurrent', 'prevMonth', 'ateDia',
            'recebido', 'qtdRecebidos', 'recebidoAntes', 'variacao', 'ticketMedio',
            'aReceber', 'qtdAReceber', 'emAtraso', 'alunosAtraso', 'atrasados',
            'alunosAtivos', 'alunosBloqueados', 'alunosInativos',
            'receitaMensal', 'totalAno', 'mediaMensal', 'melhorMes',
            'formas', 'metodoNome', 'ultimosRecebidos', 'proximosVencimentos'
        ));
    }

    // ─── Planos Financeiros ───────────────────────────────────────────────────

    public function plans()
    {
        $plans = FinancialPlan::where('personal_id', Auth::id())
            ->withCount([
                'studentPlans',
                'studentPlans as active_count' => fn ($q) => $q->where('status', 'active'),
                'studentPlans as blocked_count' => fn ($q) => $q->blockedNotInactive(),
                'studentPlans as inactive_count' => fn ($q) => $q->inactiveByPayment(),
            ])
            ->with(['studentPlans' => fn ($q) => $q->where('status', 'active')->with('student:id,name,profile_photo_path')->latest('id')->limit(200)])
            ->orderByDesc('active')
            ->orderBy('price')
            ->get();

        return view('personal.financial.plans.index', compact('plans'));
    }

    public function togglePlan(FinancialPlan $plan)
    {
        $this->validatePlanOwnership($plan);
        $plan->update(['active' => ! $plan->active]);

        return back()->with('success', $plan->active
            ? 'Plano "' . $plan->name . '" reativado.'
            : 'Plano "' . $plan->name . '" desativado. Quem já está nele continua; ele só não aparece para novos alunos.');
    }

    public function createPlan(Request $request)
    {
        $model = self::PLAN_MODELS[$request->query('modelo')] ?? null;

        return view('personal.financial.plans.create', compact('model'));
    }

    /** Aceita "1.299,90" ou "1299.90". */
    protected function normalizePrice(Request $request): void
    {
        $p = trim((string) $request->input('price'));
        if (str_contains($p, ',')) {
            $request->merge(['price' => str_replace(['.', ','], ['', '.'], $p)]);
        }
    }

    public function storePlan(Request $request)
    {
        $this->normalizePrice($request);
        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'price'       => 'required|numeric|min:0',
            'periodicity' => 'required|in:monthly,quarterly,semiannual,annual,custom',
            'custom_days' => 'nullable|integer|min:1|required_if:periodicity,custom',
        ]);

        $data['personal_id'] = Auth::id();
        $data['active']      = true;

        FinancialPlan::create($data);

        return redirect()->route('personal.financial.plans')
            ->with('success', 'Plano criado com sucesso!');
    }

    public function editPlan(FinancialPlan $plan)
    {
        $this->validatePlanOwnership($plan);
        return view('personal.financial.plans.edit', compact('plan'));
    }

    public function updatePlan(Request $request, FinancialPlan $plan)
    {
        $this->validatePlanOwnership($plan);

        $this->normalizePrice($request);
        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'price'       => 'required|numeric|min:0',
            'periodicity' => 'required|in:monthly,quarterly,semiannual,annual,custom',
            'custom_days' => 'nullable|integer|min:1|required_if:periodicity,custom',
        ]);

        $plan->update($data);

        return redirect()->route('personal.financial.plans')
            ->with('success', 'Plano atualizado com sucesso!');
    }

    public function destroyPlan(FinancialPlan $plan)
    {
        $this->validatePlanOwnership($plan);

        if ($plan->studentPlans()->exists()) {
            $plan->update(['active' => false]);
            return back()->with('success', 'Plano desativado (possui alunos vinculados).');
        }

        $plan->delete();
        return redirect()->route('personal.financial.plans')
            ->with('success', 'Plano excluído com sucesso!');
    }

    // ─── Vínculos Aluno ↔ Plano ──────────────────────────────────────────────

    /** A aba Vínculos saiu: o plano do aluno fica no cadastro/página do aluno. Links antigos caem na lista de alunos. */
    public function studentPlans(Request $request)
    {
        return redirect()->route('personal.students.index')
            ->with('success', 'O plano de cada aluno agora fica no cadastro do aluno (aba "Plano e pagamento").');
    }

    public function assignPlan()
    {
        return $this->studentPlans(request());
    }

    protected function calcDueDate(string $startDate, string $periodicity, ?int $customDays): Carbon
    {
        $date = Carbon::parse($startDate);
        return match($periodicity) {
            'monthly'    => $date->addMonth(),
            'quarterly'  => $date->addMonths(3),
            'semiannual' => $date->addMonths(6),
            'annual'     => $date->addYear(),
            'custom'     => $date->addDays($customDays ?? 30),
            default      => $date->addMonth(),
        };
    }

    public function storePlanAssignment(Request $request)
    {
        $data = $request->validate([
            'student_id'        => 'required|exists:users,id',
            'financial_plan_id' => 'required|exists:financial_plans,id',
            'start_date'        => 'required|date',
            'due_date'          => 'required|date',
            'periodicity'       => 'required|in:monthly,quarterly,semiannual,annual,custom',
            'custom_days'       => 'nullable|integer|min:1|required_if:periodicity,custom',
            'payment_method'    => 'nullable|in:pix,card,cash,other',
            'skip_payment'      => 'nullable|in:0,1',
            'discount_type'     => 'nullable|in:none,fixed,percent',
            'discount_value'    => 'nullable|numeric|min:0',
        ]);

        $plan = FinancialPlan::findOrFail($data['financial_plan_id']);
        $this->validatePlanOwnership($plan);

        $isOwnStudent = $this->personal()->students()->where('users.id', $data['student_id'])->exists();
        if (!$isOwnStudent) abort(403);

        // Bloquear duplo vínculo
        $planAtivo = StudentPlan::where('student_id', $data['student_id'])
            ->where('personal_id', Auth::id())
            ->whereIn('status', ['active', 'overdue'])
            ->first();

        if ($planAtivo) {
            return back()
                ->withInput()
                ->withErrors(['student_id' => 'Este aluno já possui o plano "' . $planAtivo->financialPlan->name . '" ativo. Para trocar, edite o vínculo existente.']);
        }

        $skipPayment = ($data['skip_payment'] ?? '0') === '1';
        \App\Support\StudentBilling::assign(Auth::id(), (int) $data['student_id'], $plan, [
            'start_date'     => $data['start_date'],
            'due_date'       => $data['due_date'],
            'periodicity'    => $data['periodicity'],
            'custom_days'    => $data['custom_days'] ?? null,
            'paid_now'       => ! $skipPayment,
            'payment_method' => $data['payment_method'] ?? null,
            'discount_type'  => $data['discount_type'] ?? 'none',
            'discount_value' => $data['discount_value'] ?? 0,
        ]);

        return redirect()->route('personal.students.index')
            ->with('success', $skipPayment
                ? 'Plano vinculado! Ambos os pagamentos registrados como Pendente.'
                : 'Plano vinculado! Pagamento de hoje registrado e próximo vencimento agendado.'
            );
    }

    public function editAssignment(StudentPlan $sp)
    {
        $this->validateStudentPlanOwnership($sp);

        return redirect()->route('personal.students.edit', ['student' => $sp->student_id, 'aba' => 'plano']);
    }

    public function updateAssignment(Request $request, StudentPlan $sp)
    {
        $this->validateStudentPlanOwnership($sp);

        $data = $request->validate([
            'financial_plan_id' => 'required|exists:financial_plans,id',
            'start_date'        => 'required|date',
            'due_date'          => 'required|date',
            'periodicity'       => 'required|in:monthly,quarterly,semiannual,annual,custom',
            'custom_days'       => 'nullable|integer|min:1|required_if:periodicity,custom',
            'status'            => 'required|in:active,overdue,suspended',
        ]);

        $sp->update($data);

        return redirect()->route('personal.students.index')
            ->with('success', 'Vínculo atualizado com sucesso!');
    }

    public function toggleStudentAccess(StudentPlan $sp)
    {
        $this->validateStudentPlanOwnership($sp);

        $sp->update([
            'status' => $sp->status === 'suspended' ? 'active' : 'suspended',
        ]);

        $msg = $sp->fresh()->status === 'suspended'
            ? 'Acesso do aluno suspenso.'
            : 'Acesso do aluno liberado.';

        return back()->with('success', $msg);
    }

    public function destroyAssignment(StudentPlan $sp)
    {
        $this->validateStudentPlanOwnership($sp);

        $sp->payments()->delete();
        $sp->delete();

        return redirect()->route('personal.students.index')
            ->with('success', 'Vínculo e todos os pagamentos foram excluídos permanentemente.');
    }

    // ─── Pagamentos ───────────────────────────────────────────────────────────

    public function payments(Request $request)
    {
        $pid   = Auth::id();
        $today = now()->startOfDay();
        $base  = fn () => Payment::with('student:id,name,phone,profile_photo_path', 'studentPlan.financialPlan')->where('personal_id', $pid);
        $overdueQ = fn ($q) => $q->where(fn ($w) => $w->where('status', 'overdue')
            ->orWhere(fn ($w2) => $w2->where('status', 'pending')->whereDate('due_date', '<', $today)));
        $upcomingQ = fn ($q) => $q->where('status', 'pending')->whereDate('due_date', '>=', $today);

        // Números do topo (sem busca: sempre o total real)
        $overdueSum      = (float) $overdueQ($base())->sum('amount');
        $overdueStudents = $overdueQ($base())->distinct('student_id')->count('student_id');
        $countOverdue    = $overdueQ($base())->count();
        $weekSum   = (float) $upcomingQ($base())->whereDate('due_date', '<=', now()->addDays(7))->sum('amount');
        $weekCount = $upcomingQ($base())->whereDate('due_date', '<=', now()->addDays(7))->count();
        $countUpcoming = $upcomingQ($base())->count();
        $monthStart = now()->startOfMonth();
        $receivedMonth      = (float) $base()->where('status', 'paid')->whereBetween('paid_at', [$monthStart, now()->endOfMonth()])->sum('amount');
        $receivedMonthCount = $base()->where('status', 'paid')->whereBetween('paid_at', [$monthStart, now()->endOfMonth()])->count();

        // Abas: Vencidos, A vencer, Pagos (nomes antigos continuam funcionando)
        $tab = match ($request->tab) {
            'overdue' => 'overdue',
            'paid' => 'paid',
            'upcoming', 'pending', 'all_pending' => 'upcoming',
            default => $countOverdue > 0 ? 'overdue' : 'upcoming',
        };

        // Pagos: por mês (padrão: mês atual; ?mes=todos mostra tudo)
        $mes = $request->input('mes', now()->format('Y-m'));
        $mesDate = null;
        if ($mes !== 'todos') {
            try {
                $mesDate = Carbon::createFromFormat('Y-m-d', $mes . '-01')->startOfMonth();
            } catch (\Throwable) {
                $mesDate = now()->startOfMonth();
            }
            $mes = $mesDate->format('Y-m');
        }

        $query = $base();
        match ($tab) {
            'overdue'  => $overdueQ($query)->orderBy('due_date'),
            'upcoming' => $upcomingQ($query)->orderBy('due_date'),
            'paid'     => $query->where('status', 'paid')
                ->when($mesDate, fn ($q) => $q->whereBetween('paid_at', [$mesDate, $mesDate->copy()->endOfMonth()]))
                ->orderByDesc('paid_at')->orderByDesc('id'),
        };
        if ($request->filled('search')) {
            $q = $request->search;
            $query->whereHas('student', fn ($w) => $w->where('name', 'like', "%{$q}%"));
        }
        $listTotal = (float) (clone $query)->sum('amount');
        $payments  = $query->paginate(25)->withQueryString();
        $countPaidPeriod = $tab === 'paid' ? $payments->total() : null;

        // Meses com pagamento (para o seletor da aba Pagos)
        $paidMonths = $base()->where('status', 'paid')->whereNotNull('paid_at')->pluck('paid_at')
            ->map(fn ($d) => $d->format('Y-m'))->push(now()->format('Y-m'))->unique()->sortDesc()->values();

        // Alunos para "Registrar pagamento": valor do plano e cobrança em aberto
        $students = $this->personal()->students()->orderBy('users.name')->get(['users.id', 'users.name']);
        $plans = StudentPlan::with('financialPlan')->where('personal_id', $pid)->get()->keyBy('student_id');
        $open = Payment::where('personal_id', $pid)->whereIn('status', ['pending', 'overdue'])->whereNotNull('student_plan_id')
            ->orderBy('due_date')->get()->groupBy('student_id');
        $studentsJs = $students->map(function ($st) use ($plans, $open) {
            $sp = $plans[$st->id] ?? null;
            $o = ($open[$st->id] ?? collect())->first();

            return [
                'id' => $st->id, 'name' => $st->name,
                'plan' => $sp?->financialPlan?->name, 'amount' => $sp ? (float) $sp->amount() : null,
                'open' => $o ? ['id' => $o->id, 'amount' => (float) $o->amount, 'due' => $o->due_date->format('d/m/Y')] : null,
            ];
        })->values();

        $personalName = $this->personal()->name;

        return view('personal.financial.payments.index', compact(
            'payments', 'tab', 'mes', 'paidMonths', 'listTotal', 'countPaidPeriod',
            'overdueSum', 'overdueStudents', 'countOverdue', 'weekSum', 'weekCount', 'countUpcoming',
            'receivedMonth', 'receivedMonthCount', 'studentsJs', 'personalName'
        ));
    }

    public function storePayment(Request $request)
    {
        // Formato antigo (por vínculo), ainda aceito
        if ($request->filled('student_plan_id')) {
            $data = $request->validate([
                'student_plan_id' => 'required|exists:student_plans,id',
                'amount'          => 'required|numeric|min:0',
                'due_date'        => 'required|date',
                'status'          => 'required|in:paid,pending,overdue',
                'paid_at'         => 'nullable|date|required_if:status,paid',
                'notes'           => 'nullable|string|max:500',
            ]);
            $sp = StudentPlan::findOrFail($data['student_plan_id']);
            $this->validateStudentPlanOwnership($sp);
            $data['student_id']  = $sp->student_id;
            $data['personal_id'] = Auth::id();
            Payment::create($data);

            return redirect()->route('personal.financial.payments')->with('success', 'Pagamento registrado com sucesso!');
        }

        // Lançamento avulso (aula avulsa, avaliação extra, material...)
        $amt = trim((string) $request->input('amount'));
        if (str_contains($amt, ',')) {
            $request->merge(['amount' => str_replace(['.', ','], ['', '.'], $amt)]);
        }
        $data = $request->validate([
            'student_id'     => ['required', 'integer', \Illuminate\Validation\Rule::exists('professional_students', 'student_id')->where('professional_id', Auth::id())],
            'notes'          => 'required|string|max:120',
            'amount'         => 'required|numeric|min:0.01',
            'due_date'       => 'required|date',
            'paid'           => 'required|in:0,1',
            'payment_method' => 'nullable|required_if:paid,1|in:pix,cartao,dinheiro,outro',
        ], [
            'student_id.required' => 'Escolha o aluno.',
            'student_id.exists'   => 'Escolha um dos seus alunos.',
            'notes.required'      => 'Diga o que é a cobrança (ex.: aula avulsa).',
            'amount.min'          => 'Informe o valor.',
            'payment_method.required_if' => 'Escolha a forma de pagamento.',
        ]);
        $paid = $data['paid'] === '1';
        $due = Carbon::parse($data['due_date'])->startOfDay();

        Payment::create([
            'student_plan_id' => null,
            'student_id'      => $data['student_id'],
            'personal_id'     => Auth::id(),
            'amount'          => $data['amount'],
            'due_date'        => $due->toDateString(),
            'paid_at'         => $paid ? Carbon::today() : null,
            'status'          => $paid ? 'paid' : ($due->lt(Carbon::today()) ? 'overdue' : 'pending'),
            'payment_method'  => $paid ? $data['payment_method'] : null,
            'notes'           => $data['notes'],
        ]);

        return redirect()->route('personal.financial.payments', ['tab' => $paid ? 'paid' : ($due->lt(Carbon::today()) ? 'overdue' : 'upcoming')])
            ->with('success', $paid ? 'Pagamento registrado.' : 'Cobrança lançada.');
    }

    public function markPaid(Request $request, Payment $p)
    {
        $this->validatePaymentOwnership($p);
        if ($p->status === 'paid') {
            return back()->with('error', 'Este pagamento já foi registrado.');
        }
        $dv = trim((string) $request->input('discount_value'));
        if (str_contains($dv, ',')) {
            $request->merge(['discount_value' => str_replace(['.', ','], ['', '.'], $dv)]);
        }

        $request->validate([
            'payment_method' => 'required|in:pix,cartao,dinheiro,outro',
            'discount_type'  => 'nullable|in:value,percent',
            'discount_value' => 'nullable|numeric|min:0',
        ]);

        // Calcular desconto
        $originalAmount = $p->amount;
        $discountType   = $request->discount_type;
        $discountValue  = $request->filled('discount_value') ? (float) $request->discount_value : null;
        $finalAmount    = $originalAmount;

        if ($discountValue > 0 && $discountType) {
            if ($discountType === 'percent') {
                $discountValue = min($discountValue, 100);
                $finalAmount   = round($originalAmount * (1 - $discountValue / 100), 2);
            } else {
                $finalAmount = max(0, round($originalAmount - $discountValue, 2));
            }
        } else {
            $discountType  = null;
            $discountValue = null;
        }

        $p->update([
            'status'          => 'paid',
            'paid_at'         => Carbon::today(),
            'payment_method'  => $request->payment_method,
            'original_amount' => $originalAmount,
            'discount_type'   => $discountType,
            'discount_value'  => $discountValue,
            'amount'          => $finalAmount,
        ]);

        // Mensalidade: avança o plano para o próximo vencimento e lança a próxima cobrança.
        $voltou = $this->advancePlanAfter($p);

        if ($voltou) {
            return back()->with('success', 'Pagamento confirmado e aluno ativo de novo! Novo ciclo a partir de hoje, próximo vencimento em '
                . $voltou->format('d/m/Y') . '. Os meses em que ele ficou parado não foram cobrados.');
        }

        return back()->with('success', 'Pagamento confirmado com sucesso!');
    }

    /**
     * Depois que a cobrança do ciclo atual é paga, o plano avança: novo vencimento + próxima cobrança pendente.
     * Se o próximo vencimento já passou (aluno parado vários ciclos), o ciclo recomeça a partir de hoje e a
     * data é devolvida; senão devolve null. Cobrança antiga (o plano já está num ciclo mais novo) não mexe no plano.
     */
    protected function advancePlanAfter(Payment $p): ?Carbon
    {
        $sp = $p->studentPlan;
        if (! $sp || ! $sp->financialPlan || ($sp->due_date && $p->due_date->lt($sp->due_date))) {
            return null;
        }

        $voltou = null;
        $nextDue = $sp->financialPlan->nextDueDate($p->due_date);
        if ($nextDue->lt(Carbon::today())) {
            $nextDue = $sp->financialPlan->nextDueDate(Carbon::today());
            $voltou = $nextDue;
        }

        $sp->update(['due_date' => $nextDue, 'status' => 'active']);

        $exists = Payment::where('student_plan_id', $sp->id)
            ->whereDate('due_date', $nextDue)
            ->whereIn('status', ['pending', 'overdue'])
            ->exists();

        if (! $exists) {
            Payment::create([
                'student_plan_id' => $sp->id,
                'student_id'      => $sp->student_id,
                'personal_id'     => $sp->personal_id,
                'amount'          => $sp->amount(),
                'due_date'        => $nextDue,
                'status'          => 'pending',
            ]);
        }

        return $voltou;
    }

    /**
     * Estornar (marcou como pago por engano): o pagamento volta a ficar em aberto e sai do caixa.
     * Se era a última mensalidade paga do plano, desfaz o avanço feito na baixa: apaga as cobranças em aberto
     * lançadas depois dela e volta o vencimento do plano. Pagamento antigo não mexe no plano.
     */
    public function reversePayment(Payment $p)
    {
        $this->validatePaymentOwnership($p);

        if ($p->status !== 'paid') {
            return back()->with('error', 'Apenas pagamentos com status "Pago" podem ser estornados.');
        }

        $late = $p->due_date->lt(Carbon::today());
        $p->update([
            'status'          => $late ? 'overdue' : 'pending',
            'paid_at'         => null,
            'payment_method'  => null,
            'amount'          => $p->original_amount ?? $p->amount,
            'original_amount' => null,
            'discount_type'   => null,
            'discount_value'  => null,
        ]);

        $sp = $p->studentPlan;
        $newerPaid = $sp && Payment::where('student_plan_id', $sp->id)->where('id', '!=', $p->id)
            ->where('status', 'paid')->whereDate('due_date', '>', $p->due_date)->exists();
        if ($sp && ! $newerPaid) {
            Payment::where('student_plan_id', $sp->id)->where('id', '!=', $p->id)
                ->whereIn('status', ['pending', 'overdue'])
                ->whereDate('due_date', '>', $p->due_date)
                ->delete();
            $sp->update(['due_date' => $p->due_date, 'status' => $late ? 'overdue' : 'active']);
        }

        return back()->with('success', 'Pagamento estornado. Voltou a ficar ' . ($late ? 'vencido' : 'em aberto') . ' e saiu do caixa.');
    }

    public function generateMonthlyPayments()
    {
        $personalId = Auth::id();
        $today      = Carbon::today();
        $generated  = 0;

        $studentPlans = StudentPlan::with('financialPlan')
            ->where('personal_id', $personalId)
            ->where('status', 'active')
            ->get();

        foreach ($studentPlans as $sp) {
            // Marcar overdue se vencimento já passou e não tem pagamento pendente do mês atual
            if ($sp->due_date->isPast()) {
                $hasPending = Payment::where('student_plan_id', $sp->id)
                    ->where('status', 'pending')
                    ->where('due_date', $sp->due_date)
                    ->exists();

                if (!$hasPending) {
                    // Criar cobrança overdue
                    Payment::create([
                        'student_plan_id' => $sp->id,
                        'student_id'      => $sp->student_id,
                        'personal_id'     => $personalId,
                        'amount'          => $sp->amount(),
                        'due_date'        => $sp->due_date,
                        'status'          => 'overdue',
                    ]);

                    $sp->update(['status' => 'overdue']);
                    $generated++;
                }
            }
        }

        return back()->with('success', "{$generated} cobrança(s) gerada(s) com sucesso.");
    }

    // ─── Relatórios ───────────────────────────────────────────────────────────

    public function runSuspendCheck()
    {
        // Só os alunos do personal logado (a rotina global roda à meia-noite: financial:suspend-overdue)
        $suspended = StudentPlan::applyOverdueRules(Auth::id())['blocked'];

        $msg = $suspended > 0
            ? "{$suspended} aluno(s) bloqueado(s) por falta de pagamento."
            : 'Nenhum novo aluno bloqueado.';

        return back()->with('success', $msg);
    }

    public function reports(Request $request)
    {
        $data = $this->buildReportData($request);
        $students = $this->personal()->students()->orderBy('users.name')->get(['users.id', 'users.name']);
        $plans    = FinancialPlan::where('personal_id', Auth::id())->orderBy('name')->get(['id', 'name']);

        return view('personal.financial.reports', array_merge($data, compact('students', 'plans')));
    }

    public function exportPdf(Request $request)
    {
        $data     = $this->buildReportData($request);
        $personal = Auth::user();
        $pdf = Pdf::loadView('personal.financial.reports-pdf', array_merge($data, compact('personal')))
            ->setPaper('a4', 'portrait');

        return $pdf->download('relatorio-financeiro-' . $data['periodSlug'] . '.pdf');
    }

    public function exportExcel(Request $request)
    {
        $data = $this->buildReportData($request);

        return Excel::download(new FinancialReportExport($data['recebidos']->concat($data['abertos'])), 'relatorio-financeiro-' . $data['periodSlug'] . '.xlsx');
    }

    /**
     * Relatório de um período (mês ou ano inteiro): quanto entrou, por forma e por plano,
     * o extrato do que foi recebido e o que ficou em aberto. Filtros: aluno, plano (ou avulso) e forma.
     */
    protected function buildReportData(Request $request): array
    {
        $pid   = Auth::id();
        $now   = Carbon::now();
        $filterYear  = max(2020, min((int) $request->input('year', $now->year), $now->year + 1));
        $filterMonth = (int) $request->input('month', $now->month); // 0 = ano inteiro
        $filterMonth = $filterMonth >= 1 && $filterMonth <= 12 ? $filterMonth : 0;
        $studentId   = $request->integer('student_id') ?: null;
        $planFilter  = $request->input('plan_id'); // id, 'avulso' ou vazio
        $methodFilter = in_array($request->input('method'), ['pix', 'cartao', 'dinheiro', 'outro'], true) ? $request->input('method') : null;

        if ($filterMonth) {
            $from = Carbon::create($filterYear, $filterMonth, 1)->startOfDay();
            $to = $from->copy()->endOfMonth();
            $prevFrom = $from->copy()->subMonthNoOverflow()->startOfMonth();
            $prevTo = $prevFrom->copy()->endOfMonth();
            $periodLabel = \Illuminate\Support\Str::ucfirst($from->translatedFormat('F \d\e Y'));
            $prevLabel = $prevFrom->translatedFormat('F');
            $periodSlug = $from->format('Y-m');
        } else {
            $from = Carbon::create($filterYear, 1, 1)->startOfDay();
            $to = $from->copy()->endOfYear();
            $prevFrom = $from->copy()->subYear();
            $prevTo = $prevFrom->copy()->endOfYear();
            $periodLabel = 'Ano de ' . $filterYear;
            $prevLabel = (string) ($filterYear - 1);
            $periodSlug = (string) $filterYear;
        }
        // período ainda em andamento: compara com o mesmo pedaço do período anterior
        $partial = $now->between($from, $to);
        if ($partial) {
            $elapsed = $from->diffInDays($now->copy()->endOfDay());
            $prevTo = $prevFrom->copy()->addDays((int) $elapsed)->endOfDay()->min($prevTo);
        }

        $filters = function ($q) use ($studentId, $planFilter, $methodFilter) {
            if ($studentId) $q->where('student_id', $studentId);
            if ($planFilter === 'avulso') $q->whereNull('student_plan_id');
            elseif ($planFilter) $q->whereHas('studentPlan', fn ($w) => $w->where('financial_plan_id', (int) $planFilter));
            if ($methodFilter) $q->where('payment_method', $methodFilter);

            return $q;
        };
        $paidIn = fn ($a, $b) => $filters(Payment::where('personal_id', $pid)->where('status', 'paid')->whereBetween('paid_at', [$a->toDateString(), $b->toDateString()]));

        $recebidos = $paidIn($from, $to)->with('student:id,name', 'studentPlan.financialPlan')->orderBy('paid_at')->orderBy('id')->get();
        $totalRecebido = (float) $recebidos->sum('amount');
        $totalAnterior = (float) $paidIn($prevFrom, $prevTo)->sum('amount');
        $variacao = $totalAnterior > 0 ? round(($totalRecebido - $totalAnterior) / $totalAnterior * 100) : null;
        $qtdPagantes = $recebidos->pluck('student_id')->unique()->count();
        $ticketMedio = $qtdPagantes ? $totalRecebido / $qtdPagantes : 0;
        $descontos = (float) $recebidos->sum(fn ($p) => $p->original_amount ? max(0, (float) $p->original_amount - (float) $p->amount) : 0);

        $planName = fn ($p) => $p->studentPlan?->financialPlan?->name ?? ($p->student_plan_id ? 'Plano removido' : 'Avulso');
        $metodoNome = ['pix' => 'Pix', 'cartao' => 'Cartão', 'dinheiro' => 'Dinheiro', 'outro' => 'Outro'];
        $porForma = $recebidos->groupBy(fn ($p) => $metodoNome[$p->payment_method] ?? 'Não informado')
            ->map(fn ($g, $k) => ['label' => $k, 'total' => (float) $g->sum('amount'), 'qtd' => $g->count()])
            ->sortByDesc('total')->values();
        $porPlano = $recebidos->groupBy($planName)
            ->map(fn ($g, $k) => ['label' => $k, 'total' => (float) $g->sum('amount'), 'qtd' => $g->count(), 'alunos' => $g->pluck('student_id')->unique()->count()])
            ->sortByDesc('total')->values();

        // O que vencia no período e não foi pago
        $abertos = $filters(Payment::where('personal_id', $pid)->whereIn('status', ['pending', 'overdue'])
            ->whereBetween('due_date', [$from->toDateString(), $to->toDateString()]))
            ->with('student:id,name', 'studentPlan.financialPlan')->orderBy('due_date')->get();
        $today = $now->copy()->startOfDay();
        $totalVencido = (float) $abertos->filter(fn ($p) => $p->due_date->lt($today))->sum('amount');
        $totalAVencer = (float) $abertos->filter(fn ($p) => $p->due_date->gte($today))->sum('amount');

        // Recebido mês a mês no ano (gráfico)
        $porMes = Payment::where('personal_id', $pid)->where('status', 'paid')->whereYear('paid_at', $filterYear)
            ->tap($filters)->get(['paid_at', 'amount'])
            ->groupBy(fn ($p) => (int) $p->paid_at->format('n'))->map(fn ($g) => (float) $g->sum('amount'));
        $receitaMensal = [];
        for ($m = 1; $m <= 12; $m++) {
            $receitaMensal[] = ['m' => $m, 'label' => \Illuminate\Support\Str::ucfirst(Carbon::create($filterYear, $m, 1)->translatedFormat('M')), 'valor' => $porMes[$m] ?? 0.0,
                'futuro' => Carbon::create($filterYear, $m, 1)->gt($now)];
        }

        $anos = Payment::where('personal_id', $pid)->whereNotNull('paid_at')->pluck('paid_at')->map(fn ($d) => (int) $d->format('Y'))
            ->push($now->year)->push($filterYear)->unique()->sortDesc()->values();

        return compact(
            'filterYear', 'filterMonth', 'studentId', 'planFilter', 'methodFilter',
            'periodLabel', 'prevLabel', 'periodSlug', 'partial', 'anos',
            'recebidos', 'totalRecebido', 'totalAnterior', 'variacao', 'qtdPagantes', 'ticketMedio', 'descontos',
            'porForma', 'porPlano', 'abertos', 'totalVencido', 'totalAVencer', 'receitaMensal'
        );
    }
}
