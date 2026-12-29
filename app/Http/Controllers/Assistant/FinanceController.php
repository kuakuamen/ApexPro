<?php

namespace App\Http\Controllers\Assistant;

use App\Http\Controllers\Assistant\Concerns\AssistantHelpers;
use App\Http\Controllers\FinancialController;
use App\Models\FinancialPlan;
use App\Models\Payment;
use App\Models\StudentPlan;
use App\Models\User;
use App\Support\BillingDigest;
use App\Support\BrazilPhone;
use App\Support\StudentStatus;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Financeiro dos alunos pelo WhatsApp (equivale a /personal/financeiro).
 * As operações que mudam dinheiro/vencimento chamam as mesmas ações do painel (herança),
 * para que a regra de próximo vencimento, desconto e estorno seja uma só.
 */
class FinanceController extends FinancialController
{
    use AssistantHelpers;

    public function summary()
    {
        $pid = Auth::id();
        $now = Carbon::now();
        $out = $this->inactiveStudentIds(); // quem parou de treinar não entra em nada que está em aberto

        $recebido = (float) Payment::where('personal_id', $pid)->where('status', 'paid')
            ->whereYear('paid_at', $now->year)->whereMonth('paid_at', $now->month)->sum('amount');
        $pendente = (float) Payment::where('personal_id', $pid)->where('status', 'pending')->whereNotIn('student_id', $out)
            ->whereYear('due_date', $now->year)->whereMonth('due_date', $now->month)->sum('amount');
        $vencido = (float) Payment::where('personal_id', $pid)->where('status', 'overdue')->whereNotIn('student_id', $out)
            ->whereYear('due_date', $now->year)->whereMonth('due_date', $now->month)->sum('amount');

        $upcoming = StudentPlan::with('student:id,name', 'financialPlan:id,name,price')->charging()
            ->where('personal_id', $pid)->where('status', 'active')->whereNotIn('student_id', $out)
            ->whereBetween('due_date', [$now->copy()->startOfDay(), $now->copy()->addDays(7)->endOfDay()])
            ->orderBy('due_date')->get();

        return $this->ok([
            'month' => $now->format('Y-m'),
            'received' => $recebido,
            'pending' => $pendente,
            'overdue' => $vencido,
            'expected_total' => $recebido + $pendente + $vencido,
            'active_students' => StudentPlan::where('personal_id', $pid)->where('status', 'active')->whereNotIn('student_id', $out)->count(),
            'defaulting_students' => StudentPlan::where('personal_id', $pid)->whereIn('status', ['overdue', 'suspended'])->whereNotIn('student_id', $out)->count(),
            'inactive_students'   => count($out), // desativados pelo personal ou 5º dia sem pagamento
            'due_next_7_days' => $upcoming->map(fn (StudentPlan $sp) => [
                'student_plan_id' => $sp->id,
                'student' => $sp->student?->name,
                'plan' => $sp->financialPlan?->name,
                'amount' => $sp->amount(),
                'due_date' => $sp->due_date?->format('Y-m-d'),
            ])->values(),
        ]);
    }

    /**
     * Quem vence HOJE e ainda não pagou. Mesma regra do aviso das 8h (BillingDigest): só aluno ativo.
     * Quem já pagou não aparece (a baixa avança o vencimento do plano).
     */
    public function dueToday()
    {
        $out = $this->inactiveStudentIds();
        $open = Payment::where('personal_id', Auth::id())->where('status', 'pending')
            ->whereDate('due_date', today())->get();
        $paidPlans = Payment::where('personal_id', Auth::id())->where('status', 'paid')
            ->whereDate('due_date', today())->whereNotNull('student_plan_id')->pluck('student_plan_id')->all();

        $items = BillingDigest::items(Auth::user())
            ->filter(fn ($i) => $i['when'] === 'hoje'
                && ! in_array($i['student']->id, $out, true)
                && ! ($i['kind'] === 's' && in_array($i['id'], $paidPlans, true)))
            ->map(fn ($i) => [
                'student_id' => $i['student']->id,
                'student' => $i['student']->name,
                'whatsapp' => BrazilPhone::whatsapp($i['student']->phone),
                'amount' => $i['amount'],
                'due_date' => $i['due']->format('Y-m-d'),
                // id para dar baixa em payments/<id>/paid
                'payment_id' => $i['kind'] === 'p' ? $i['id'] : $open->firstWhere('student_plan_id', $i['id'])?->id,
            ])->values();

        return $this->ok([
            'date' => today()->format('Y-m-d'),
            'count' => $items->count(),
            'total' => (float) $items->sum('amount'),
            'students' => $items,
        ]);
    }

    // ─── Planos ─────────────────────────────────────────────────────────────

    public function listPlans()
    {
        return $this->ok([
            'plans' => FinancialPlan::where('personal_id', Auth::id())->withCount('studentPlans')->orderBy('name')->get()
                ->map(fn (FinancialPlan $p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'price' => (float) $p->price,
                    'periodicity' => $p->periodicity,
                    'custom_days' => $p->custom_days,
                    'duration_cycles' => $p->duration_cycles, // null = renova sozinho; 1 = uma vez só
                    'active' => (bool) $p->active,
                    'students' => $p->student_plans_count,
                ]),
        ]);
    }

    public function addPlan(Request $request)
    {
        $this->normalizeDecimalInput($request);
        $this->storePlan($request);
        $plan = FinancialPlan::where('personal_id', Auth::id())->latest('id')->first();

        return $this->ok(['plan_id' => $plan->id, 'name' => $plan->name, 'price' => (float) $plan->price], 201);
    }

    public function changePlan(Request $request, int $plan)
    {
        $p = $this->ownPlan($plan);
        $this->normalizeDecimalInput($request);
        $request->replace(array_merge(
            ['name' => $p->name, 'description' => $p->description, 'price' => $p->price,
             'periodicity' => $p->periodicity, 'custom_days' => $p->custom_days, 'active' => (bool) $p->active],
            array_filter($request->all(), fn ($v) => $v !== null && $v !== '')
        ));
        $this->updatePlan($request, $p);

        return $this->ok(['plan_id' => $p->id, 'plan' => $p->fresh()->only(['name', 'price', 'periodicity', 'custom_days', 'duration_cycles', 'active'])]);
    }

    // ─── Vínculos aluno ↔ plano ─────────────────────────────────────────────

    /** Inativos ficam de fora; ?include_inactive=1 traz todos. */
    public function listStudentPlans(Request $request)
    {
        $q = StudentPlan::with('student:id,name,phone', 'financialPlan:id,name,price')->where('personal_id', Auth::id());
        if ($request->query('status') === 'overdue') {
            $q->whereIn('status', ['overdue', 'suspended']);
        } elseif ($request->filled('status')) {
            $q->where('status', $request->query('status'));
        }
        if (! $request->boolean('include_inactive')) {
            $q->whereNotIn('student_id', $this->inactiveStudentIds());
        }

        return $this->ok([
            'student_plans' => $q->orderBy('due_date')->get()->map(fn (StudentPlan $sp) => $this->spPayload($sp))->values(),
        ]);
    }

    /**
     * Vincula o aluno a um plano. Padrões do WhatsApp: começa hoje, vencimento pela periodicidade do plano,
     * paid_now=true registra o pagamento de hoje como pago (payment_method obrigatório nesse caso).
     */
    public function assign(Request $request)
    {
        $v = $request->validate([
            'student_id' => 'required|integer',
            'financial_plan_id' => 'required|integer',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date',
            'paid_now' => 'required|boolean',
            'payment_method' => 'nullable|required_if:paid_now,true|in:pix,card,cash,other',
            'discount_type' => 'nullable|in:none,fixed,percent',
            'discount_value' => 'nullable|numeric|min:0',
        ]);

        $student = $this->ownStudent($v['student_id']);
        $plan = $this->ownPlan($v['financial_plan_id']);

        $existing = StudentPlan::with('financialPlan')->where('student_id', $student->id)
            ->where('personal_id', Auth::id())->whereIn('status', ['active', 'overdue'])->first();
        if ($existing && ! $existing->isFinished()) {
            return $this->fail('already_assigned', "O aluno já tem o plano \"{$existing->financialPlan?->name}\" ativo.", 409, [
                'student_plan' => $this->spPayload($existing),
            ]);
        }

        $start = $v['start_date'] ?? now('America/Sao_Paulo')->toDateString();
        $due = $v['due_date'] ?? $this->calcDueDate($start, $plan->periodicity, $plan->custom_days)->toDateString();

        $request->replace([
            'student_id' => $student->id,
            'financial_plan_id' => $plan->id,
            'start_date' => $start,
            'due_date' => $due,
            'periodicity' => $plan->periodicity,
            'custom_days' => $plan->custom_days,
            'payment_method' => $v['payment_method'] ?? null,
            'skip_payment' => $v['paid_now'] ? '0' : '1',
            'discount_type' => $v['discount_type'] ?? 'none',
            'discount_value' => $v['discount_value'] ?? null,
        ]);
        $this->storePlanAssignment($request);

        $sp = StudentPlan::with('student:id,name,phone', 'financialPlan:id,name,price')
            ->where('student_id', $student->id)->where('personal_id', Auth::id())->latest('id')->first();

        return $this->ok([
            'student_plan' => $this->spPayload($sp),
            'payments' => $sp->payments()->orderBy('due_date')->get()->map(fn (Payment $p) => $this->paymentPayload($p))->values(),
        ], 201);
    }

    /** Libera ou suspende o acesso do aluno ao app (mesmo efeito do botão do painel). */
    public function setAccess(Request $request, int $studentPlan)
    {
        $sp = $this->ownStudentPlan($studentPlan);
        $active = (bool) $request->validate(['active' => 'required|boolean'])['active'];
        $isSuspended = $sp->status === 'suspended';

        if ($active === $isSuspended) {
            $this->toggleStudentAccess($sp);
        }

        return $this->ok(['student_plan' => $this->spPayload($sp->fresh(['student', 'financialPlan']))]);
    }

    // ─── Pagamentos ─────────────────────────────────────────────────────────

    /**
     * status: open (tudo que falta pagar) | overdue (inclui pendente vencido) | pending | paid | all.
     * Opcionais: student_id, month (YYYY-MM), due_date (YYYY-MM-DD). Sem status: só o que está em aberto,
     * ou o histórico completo quando vem student_id.
     * Cobrança em aberto de aluno inativo fica de fora (o que ele já pagou continua), a não ser que
     * venha o student_id dele ou include_inactive=1.
     */
    public function listPayments(Request $request)
    {
        $v = $request->validate([
            'status' => 'nullable|in:open,overdue,pending,paid,all',
            'student_id' => 'nullable|integer',
            'month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'due_date' => 'nullable|date_format:Y-m-d',
        ]);
        $status = $v['status'] ?? (empty($v['student_id']) ? 'open' : 'all');
        $today = today();
        $q = Payment::with('student:id,name,phone', 'studentPlan.financialPlan:id,name')->where('personal_id', Auth::id());

        match ($status) {
            'open' => $q->whereIn('status', ['pending', 'overdue'])->orderBy('due_date'),
            'overdue' => $q->where(fn ($w) => $w->where('status', 'overdue')
                ->orWhere(fn ($w2) => $w2->where('status', 'pending')->whereDate('due_date', '<', $today)))->orderBy('due_date'),
            'pending' => $q->where('status', 'pending')->whereDate('due_date', '>=', $today)->orderBy('due_date'),
            'paid' => $q->where('status', 'paid')->orderByDesc('paid_at'),
            default => $q->orderByDesc('due_date'),
        };

        if (!empty($v['student_id'])) {
            $this->ownStudent($v['student_id']);
            $q->where('student_id', $v['student_id']);
        }
        if (empty($v['student_id']) && ! $request->boolean('include_inactive')) {
            $out = $this->inactiveStudentIds();
            $q->where(fn ($w) => $w->where('status', 'paid')->orWhereNotIn('student_id', $out));
        }
        if (!empty($v['due_date'])) {
            $q->whereDate('due_date', $v['due_date']);
        }
        if (!empty($v['month'])) {
            [$y, $m] = explode('-', $v['month']);
            $col = $status === 'paid' ? 'paid_at' : 'due_date';
            $q->whereYear($col, (int) $y)->whereMonth($col, (int) $m);
        }

        $items = $q->limit(100)->get();

        return $this->ok([
            'count' => $items->count(),
            'total' => (float) $items->sum('amount'),
            'payments' => $items->map(fn (Payment $p) => $this->paymentPayload($p))->values(),
        ]);
    }

    /**
     * Inadimplentes por aluno, com dias de atraso e WhatsApp para cobrança.
     * Por padrão só os BLOQUEADOS (venceu e ainda não chegou no 5º dia). Inativos (5º dia sem pagar ou
     * desativados pelo personal) ficam de fora para a lista não virar um textão de quem já parou de treinar;
     * só a contagem vai em inactive_count. ?include_inactive=1 traz todos (quando o personal pedir os inativos).
     */
    public function overdue(Request $request)
    {
        $today = today();
        $withInactive = $request->boolean('include_inactive');
        $rows = Payment::with('student:id,name,phone,is_active')
            ->where('personal_id', Auth::id())
            ->where(fn ($w) => $w->where('status', 'overdue')
                ->orWhere(fn ($w2) => $w2->where('status', 'pending')->whereDate('due_date', '<', $today)))
            ->orderBy('due_date')
            ->get()
            ->groupBy('student_id');

        $students = $rows->map(fn ($payments) => $payments->first()->student)->filter()->values();
        $status = StudentStatus::forStudents(Auth::user(), $students);

        $all = $rows->map(function ($payments, $studentId) use ($today, $status) {
            $first = $payments->first();
            $daysLate = $first->due_date ? (int) $first->due_date->copy()->startOfDay()->diffInDays($today) : 0;
            $st = $status[$studentId]['status'] ?? null;
            // Sem plano (cobrança avulsa): inativo se o aluno foi desativado ou passou do 5º dia
            $inactive = $st === StudentStatus::INACTIVE
                || ! $first->student
                || ($st === StudentStatus::ACTIVE && $daysLate >= StudentPlan::INACTIVE_FROM_DAY);

            return [
                'student_id' => $first->student_id,
                'student' => $first->student?->name,
                'situation' => $inactive ? 'inativo' : 'bloqueado',
                'whatsapp' => BrazilPhone::whatsapp($first->student?->phone),
                'open_payments' => $payments->count(),
                'total_due' => (float) $payments->sum('amount'),
                'oldest_due_date' => $first->due_date?->format('Y-m-d'),
                'days_late' => $daysLate,
                'payment_ids' => $payments->pluck('id')->values(),
            ];
        })->values();

        $inactive = $all->where('situation', 'inativo');
        $list = $withInactive ? $all : $all->where('situation', 'bloqueado')->values();

        return $this->ok([
            'count' => $list->count(),
            'total_due' => (float) $list->sum('total_due'),
            'students' => $list->values(),
            'inactive_count' => $inactive->count(),
            'inactive_included' => $withInactive,
        ]);
    }

    /** Dá baixa: payment_method pix|cartao|dinheiro|outro; desconto opcional (value|percent). */
    public function pay(Request $request, int $payment)
    {
        $p = $this->ownPayment($payment);
        if ($p->status === 'paid') {
            return $this->fail('already_paid', 'Esse pagamento já está como pago.', 409, ['payment' => $this->paymentPayload($p)]);
        }

        $this->markPaid($request, $p);
        $p->refresh();
        if ($p->status !== 'paid') {
            return $this->fail('card_subscription', 'Este aluno paga no cartão automático: a baixa entra sozinha. Para receber de outro jeito, ele precisa cancelar a cobrança automática no app.', 409);
        }
        $next = Payment::where('student_plan_id', $p->student_plan_id)->where('status', 'pending')
            ->whereDate('due_date', '>', $p->due_date)->orderBy('due_date')->first();

        return $this->ok([
            'payment' => $this->paymentPayload($p),
            'next_payment' => $next ? $this->paymentPayload($next) : null,
        ]);
    }

    public function reverse(int $payment)
    {
        $p = $this->ownPayment($payment);
        if ($p->status !== 'paid') {
            return $this->fail('not_paid', 'Só pagamentos com status pago podem ser estornados.', 409);
        }

        if ($p->gateway_payment_id) {
            return $this->fail('paid_in_app', 'Este pagamento foi feito pelo app. O dinheiro precisa ser devolvido na conta Asaas, e o estorno entra sozinho.', 409);
        }
        $this->reversePayment($p);

        return $this->ok(['payment' => $this->paymentPayload($p->fresh())]);
    }

    /** Resumo do estorno, com nome e valor, para o personal conferir. Não grava. */
    public function previewReverse(int $payment)
    {
        $p = $this->ownPayment($payment);
        if ($p->status !== 'paid') {
            return $this->fail('not_paid', 'Só pagamentos com status pago podem ser estornados.', 409);
        }
        if ($p->gateway_payment_id) {
            return $this->fail('paid_in_app', 'Este pagamento foi feito pelo app. O dinheiro precisa ser devolvido na conta Asaas, e o estorno entra sozinho.', 409);
        }
        $what = $p->notes ?: ($p->studentPlan?->financialPlan?->name ?? 'Pagamento');

        return $this->ok([
            'title' => "{$what}, de {$p->student?->name}, " . $this->brl($p->amount),
            'changes' => ['Sai do recebido e volta a ficar ' . ($p->due_date?->lt(today()) ? 'ATRASADO' : 'em aberto') . ', com vencimento em ' . $p->due_date?->format('d/m/Y')],
            'warnings' => array_values(array_filter([
                'O sistema não devolve dinheiro: a devolução ao aluno é por sua conta',
                $p->student_plan_id ? 'Por ser mensalidade, o vencimento do plano pode voltar para esta data, e o aluno pode ficar bloqueado se ela já passou' : null,
            ])),
        ]);
    }

    /** Cobrança avulsa para um vínculo existente. */
    public function addPayment(Request $request)
    {
        $this->normalizeDecimalInput($request);
        $sp = $this->ownStudentPlan((int) $request->input('student_plan_id'));
        $this->storePayment($request);
        $p = Payment::where('student_plan_id', $sp->id)->latest('id')->first();

        return $this->ok(['payment' => $this->paymentPayload($p)], 201);
    }

    /**
     * Pagamento avulso (sem plano): "o João pagou 150 no Pix pela avaliação".
     * Por padrão já entra como pago hoje; paid=false registra uma cobrança em aberto.
     */
    public function addStandalone(Request $request)
    {
        $this->normalizeDecimalInput($request);
        $v = $request->validate([
            'student_id'     => 'required|integer',
            'amount'         => 'required|numeric|min:0.01|max:100000',
            'description'    => 'required|string|max:200',
            'paid'           => 'sometimes|boolean',
            'payment_method' => 'required_unless:paid,false,0|nullable|in:pix,cartao,dinheiro,outro',
            'paid_at'        => 'nullable|date|before_or_equal:today',
            'due_date'       => 'nullable|date',
        ]);

        $student = $this->ownStudent($v['student_id']);
        $paid = $request->boolean('paid', true);
        $paidAt = $paid ? Carbon::parse($v['paid_at'] ?? today()) : null;

        $p = Payment::create([
            'student_plan_id' => null,
            'student_id'      => $student->id,
            'personal_id'     => Auth::id(),
            'amount'          => round((float) $v['amount'], 2),
            'due_date'        => isset($v['due_date']) ? Carbon::parse($v['due_date']) : ($paidAt ?? today()),
            'status'          => $paid ? 'paid' : 'pending',
            'paid_at'         => $paidAt,
            'payment_method'  => $paid ? $v['payment_method'] : null,
            'notes'           => trim($v['description']),
        ]);

        return $this->ok(['payment' => $this->paymentPayload($p->fresh())], 201);
    }

    public function generate()
    {
        $before = Payment::where('personal_id', Auth::id())->count();
        $this->generateMonthlyPayments();
        $created = Payment::where('personal_id', Auth::id())->count() - $before;

        return $this->ok(['created_payments' => $created]);
    }

    /**
     * Mesma regra do botão "Verificar inadimplência" (bloqueia no dia seguinte ao vencimento),
     * limitada aos alunos deste personal.
     */
    public function suspendCheck()
    {
        $r = StudentPlan::applyOverdueRules(Auth::id());

        return $this->ok(['marked_overdue' => $r['payments_overdue'], 'suspended' => $r['blocked']]);
    }

    /** format=pdf|xlsx, month (1-12, 0 = ano todo), year. */
    public function report(Request $request)
    {
        $v = $request->validate([
            'format' => 'required|in:pdf,xlsx',
            'month' => 'nullable|integer|min:0|max:12',
            'year' => 'nullable|integer|min:2020|max:2100',
        ]);
        $request->merge(['month' => $v['month'] ?? now()->month, 'year' => $v['year'] ?? now()->year]);

        $response = $v['format'] === 'pdf' ? $this->exportPdf($request) : $this->exportExcel($request);
        $response->headers->set('X-Assistant-Kind', $v['format']);

        return $response;
    }

    // ─── Auxiliares ─────────────────────────────────────────────────────────

    /**
     * Alunos inativos deste personal (desativados ou no 5º dia sem pagamento), pela mesma regra da tela "Meus alunos".
     *
     * @return array<int, int>
     */
    private function inactiveStudentIds(): array
    {
        $ids = StudentPlan::where('personal_id', Auth::id())->pluck('student_id')
            ->merge(Payment::where('personal_id', Auth::id())->distinct()->pluck('student_id'))->unique();
        $students = User::whereIn('id', $ids)->get(['id', 'is_active']);

        return StudentStatus::forStudents(Auth::user(), $students)
            ->filter(fn ($s) => $s['status'] === StudentStatus::INACTIVE)->keys()->all();
    }

    private function ownPlan(int $id): FinancialPlan
    {
        $p = FinancialPlan::where('id', $id)->where('personal_id', Auth::id())->first();
        if (!$p) {
            abort(response()->json(['ok' => false, 'error' => 'plan_not_found', 'message' => 'Plano não encontrado.'], 404));
        }

        return $p;
    }

    private function ownStudentPlan(int $id): StudentPlan
    {
        $sp = StudentPlan::where('id', $id)->where('personal_id', Auth::id())->first();
        if (!$sp) {
            abort(response()->json(['ok' => false, 'error' => 'student_plan_not_found', 'message' => 'Vínculo não encontrado.'], 404));
        }

        return $sp;
    }

    private function ownPayment(int $id): Payment
    {
        $p = Payment::where('id', $id)->where('personal_id', Auth::id())->first();
        if (!$p) {
            abort(response()->json(['ok' => false, 'error' => 'payment_not_found', 'message' => 'Pagamento não encontrado.'], 404));
        }

        return $p;
    }

    private function spPayload(StudentPlan $sp): array
    {
        return [
            'id' => $sp->id,
            'student_id' => $sp->student_id,
            'student' => $sp->student?->name,
            'plan' => $sp->financialPlan?->name,
            'price' => $sp->amount(),
            'status' => $sp->status,
            'start_date' => $sp->start_date?->format('Y-m-d'),
            'due_date' => $sp->due_date?->format('Y-m-d'),
            'ends_on' => $sp->endsOn()?->format('Y-m-d'), // null = renova sozinho
            'finished' => $sp->isFinished(),
        ];
    }

    private function paymentPayload(Payment $p): array
    {
        $late = $p->status !== 'paid' && $p->due_date && $p->due_date->lt(today());

        return [
            'id' => $p->id,
            'student_id' => $p->student_id,
            'student' => $p->student?->name,
            'plan' => $p->studentPlan?->financialPlan?->name,
            'standalone' => $p->student_plan_id === null,
            'service_id' => $p->service_id, // serviço do catálogo; null em mensalidade e avulso livre
            'description' => $p->notes,
            'amount' => (float) $p->amount,
            'original_amount' => $p->original_amount !== null ? (float) $p->original_amount : null,
            'status' => $late ? 'overdue' : $p->status,
            'due_date' => $p->due_date?->format('Y-m-d'),
            'paid_at' => $p->paid_at?->format('Y-m-d'),
            'payment_method' => $p->payment_method,
        ];
    }
}
