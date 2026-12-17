<?php

namespace App\Http\Controllers;

use App\Support\PersonalActivity;

use App\Models\User;
use App\Models\Assessment;
use App\Models\WorkoutPlan;
use App\Models\DietPlan;
use App\Models\PlanConfig;
use App\Models\ProfessionalSubscription;
use App\Models\SubscriptionTransaction;
use App\Services\MercadoPagoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rules;
use App\Rules\Cpf;

class AdminController extends Controller
{
    /**
     * Dashboard do Administrador
     */
    public function dashboard()
    {
        $stats = [
            'total_personals' => User::where('role', 'personal')->count(),
            'active_personals' => User::where('role', 'personal')->where('is_active', true)->count(),
            'inactive_personals' => User::where('role', 'personal')->where('is_active', false)->count(),
            'total_students' => User::where('role', 'aluno')->count(),
            'total_nutritionists' => User::where('role', 'nutri')->count(),
            'total_assessments' => Assessment::count(),
            'total_workouts' => WorkoutPlan::count(),
            'total_diets' => DietPlan::count(),
        ];

        $growth = $this->growthByMonth();

        return view('admin.dashboard', compact('stats', 'growth'));
    }

    /**
     * Faturamento da empresa (assinaturas pagas pelos personais ao Apex) e personais cadastrados, mês a mês.
     * Últimos 12 meses, ou desde o primeiro mês com dado se for menos.
     */
    private function growthByMonth(): array
    {
        $paid = \App\Models\SubscriptionTransaction::where('status', 'approved')
            ->whereNull('refunded_at')
            ->get(['amount', 'paid_at', 'created_at']);
        $personals = User::where('role', 'personal')->with(['professionalSubscription', 'affiliate'])->get();

        $since = \Illuminate\Support\Carbon::parse(config('admin_panel.revenue_since', '2026-12-17'))->startOfDay();
        $paid = $paid->filter(fn ($t) => ($t->paid_at ?? $t->created_at)?->gte($since));

        $revenueByMonth = [];
        foreach ($paid as $t) {
            $month = ($t->paid_at ?? $t->created_at)?->format('Y-m');
            if ($month) {
                $revenueByMonth[$month] = ($revenueByMonth[$month] ?? 0) + (float) $t->amount;
            }
        }

        $end = now()->startOfMonth();
        $first = collect([
            $paid->map(fn ($t) => $t->paid_at ?? $t->created_at)->filter()->min(),
            $personals->pluck('created_at')->filter()->min(),
        ])->filter()->min();
        $start = $first ? \Illuminate\Support\Carbon::parse($first)->startOfMonth() : $end->copy();
        if ($start->lt($end->copy()->subMonths(11))) {
            $start = $end->copy()->subMonths(11);
        }

        $names = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
        $labels = $revenue = $active = $inactive = [];
        for ($m = $start->copy(); $m->lte($end); $m->addMonth()) {
            $labels[] = $names[$m->month - 1] . '/' . $m->format('y');
            $revenue[] = round($revenueByMonth[$m->format('Y-m')] ?? 0, 2);
            // Mês atual: situação de agora. Meses passados: retrato gravado, ou reconstrução pela assinatura.
            $c = $m->equalTo($end) ? PersonalActivity::now()
                : (PersonalActivity::snapshotForMonth($m) ?? PersonalActivity::at($m->copy()->endOfMonth(), $personals));
            $active[] = $c['active'];
            $inactive[] = $c['inactive'];
        }

        $thisMonth = $revenueByMonth[$end->format('Y-m')] ?? 0;
        $lastMonth = $revenueByMonth[$end->copy()->subMonth()->format('Y-m')] ?? 0;

        return [
            'since' => $since->format('d/m/Y'),
            'labels' => $labels,
            'revenue' => $revenue,
            'now' => PersonalActivity::now(),
            'active' => $active,
            'inactive' => $inactive,
            'month_revenue' => round($thisMonth, 2),
            'last_month_revenue' => round($lastMonth, 2),
            'month_change' => $lastMonth > 0 ? (int) round(($thisMonth - $lastMonth) / $lastMonth * 100) : null,
            'total_revenue' => round(array_sum($revenueByMonth), 2),
            'new_personals' => $personals->filter(fn ($p) => $p->created_at && $p->created_at->gte($end))->count(),
        ];
    }

    /**
     * Listar todos os personals
     */
    public function listPersonals(Request $request)
    {
        $query = User::where('role', 'personal')->with(['professionalSubscription', 'affiliate']);

        // Busca por nome, e-mail ou telefone
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Período: por data de cadastro ou de vencimento da assinatura. Atalhos: este mês, últimos 30 dias.
        $field = $request->get('campo') === 'vencimento' ? 'vencimento' : 'cadastro';
        [$from, $to] = match ($request->get('periodo')) {
            'mes' => [now()->startOfMonth(), now()->endOfMonth()],
            '30d' => [now()->subDays(30)->startOfDay(), now()->endOfDay()],
            default => [
                $request->filled('de') ? rescue(fn () => \Illuminate\Support\Carbon::parse($request->de)->startOfDay(), null, false) : null,
                $request->filled('ate') ? rescue(fn () => \Illuminate\Support\Carbon::parse($request->ate)->endOfDay(), null, false) : null,
            ],
        };
        if ($from || $to) {
            if ($field === 'cadastro') {
                $from && $query->where('created_at', '>=', $from);
                $to && $query->where('created_at', '<=', $to);
            } else {
                $query->whereHas('professionalSubscription', function ($q) use ($from, $to) {
                    $from && $q->where('expires_at', '>=', $from);
                    $to && $q->where('expires_at', '<=', $to);
                });
            }
        }

        $all = $query->orderByDesc('created_at')->get();
        if ($field === 'vencimento' && ($from || $to || $request->get('campo') === 'vencimento')) {
            $all = $all->sortBy(fn ($u) => $u->professionalSubscription?->expires_at?->timestamp ?? PHP_INT_MAX)->values();
        }

        // Situação: mesma regra do dashboard (conta ligada + acesso liberado). Vencido, suspenso e cancelado = inativo.
        $situacao = in_array($request->get('situacao'), ['ativos', 'inativos'], true) ? $request->get('situacao') : null;
        $isActive = fn (User $u) => $u->is_active && $u->hasActiveSubscription();
        $counts = ['todos' => $all->count(), 'ativos' => $all->filter($isActive)->count()];
        $counts['inativos'] = $counts['todos'] - $counts['ativos'];
        if ($situacao) {
            $all = $all->filter(fn ($u) => $situacao === 'ativos' ? $isActive($u) : ! $isActive($u))->values();
        }

        $page = \Illuminate\Pagination\Paginator::resolveCurrentPage();
        $personals = new \Illuminate\Pagination\LengthAwarePaginator(
            $all->forPage($page, 15)->values(), $all->count(), 15, $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
        $filters = [
            'situacao' => $situacao, 'campo' => $field, 'periodo' => $request->get('periodo'),
            'de' => $from?->format('Y-m-d'), 'ate' => $to?->format('Y-m-d'), 'counts' => $counts,
            'active' => $situacao || $from || $to || $request->filled('search'),
        ];

        return view('admin.personals.index', compact('personals', 'filters'));
    }

    /**
     * Visualizar detalhes de um personal
     */
    public function showPersonal(User $user)
    {
        if ($user->role !== 'personal') {
            abort(404);
        }

        // Contar alunos vinculados (distintos) desse personal
        $studentCount = $user->students()
            ->where('users.role', 'aluno')
            ->distinct('users.id')
            ->count('users.id');

        return view('admin.personals.show', compact('user', 'studentCount'));
    }

    /**
     * Forma para editar personal
     */
    public function editPersonal(User $user)
    {
        if ($user->role !== 'personal') {
            abort(404);
        }

        return view('admin.personals.edit', compact('user'));
    }

    /**
     * Atualizar dados do personal
     */
    public function updatePersonal(Request $request, User $user)
    {
        if ($user->role !== 'personal') {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'cpf' => ['required', 'string', 'unique:users,cpf,' . $user->id, new Cpf],
            'birth_date' => ['required', 'date'],
            'gender' => ['required', 'string', 'in:Masculino,Feminino,Outro'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'profession' => ['nullable', 'string', 'max:255'],
            'license_expires_at' => ['nullable', 'date'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        // Limpar CPF
        $validated['cpf'] = preg_replace('/[^0-9]/', '', $validated['cpf']);

        $user->update($validated);

        return redirect()->route('admin.personals.show', $user->id)
                       ->with('success', 'Personal atualizado com sucesso!');
    }

    /**
     * Criar novo personal (formulário)
     */
    public function createPersonal()
    {
        return view('admin.personals.create');
    }

    /**
     * Armazenar novo personal
     */
    public function storePersonal(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'cpf' => ['required', 'string', 'unique:users,cpf', new Cpf],
            'birth_date' => ['required', 'date'],
            'gender' => ['required', 'string', 'in:Masculino,Feminino,Outro'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'profession' => ['nullable', 'string', 'max:255'],
            'license_expires_at' => ['nullable', 'date'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['cpf'] = preg_replace('/[^0-9]/', '', $validated['cpf']);
        $validated['password'] = bcrypt($validated['password']);
        $validated['role'] = 'personal';
        $validated['is_active'] = true;

        User::create($validated);

        return redirect()->route('admin.personals.index')
                       ->with('success', 'Personal criado com sucesso!');
    }

    /**
     * Ativar/Desativar personal
     */
    public function togglePersonalStatus(User $user)
    {
        if ($user->role !== 'personal') {
            abort(404);
        }

        $user->update(['is_active' => !$user->is_active]);

        $status = $user->is_active ? 'ativado' : 'desativado';

        return redirect()->back()
                       ->with('success', "Personal {$status} com sucesso!");
    }

    /**
     * Atualizar status da licença
     */
    public function updateLicenseStatus(Request $request, User $user)
    {
        if ($user->role !== 'personal') {
            abort(404);
        }

        $validated = $request->validate([
            'license_active' => ['required', 'boolean'],
            'license_expires_at' => ['nullable', 'date'],
        ]);

        $user->update($validated);

        return redirect()->route('admin.personals.show', $user->id)
                       ->with('success', 'Status da licença atualizado!');
    }

    /**
     * Deletar personal
     */
    public function deletePersonal(User $user, \App\Services\AsaasService $asaas)
    {
        if ($user->role !== 'personal') {
            abort(404);
        }

        $name = $user->name;

        // Cancelar preapproval no MP antes de deletar
        $subscription = $user->professionalSubscription;

        // Asaas: sem a confirmação do cancelamento nada é apagado, senão o cartão continuaria sendo cobrado
        if ($subscription && !$asaas->stopProfessional($subscription)) {
            return redirect()->back()->with('error', "{$name} não foi apagado: o Asaas não confirmou o cancelamento da assinatura. Tente de novo em alguns minutos.");
        }

        if ($subscription && !empty($subscription->mp_preapproval_id)) {
            try {
                app(MercadoPagoService::class)->cancelPreapproval($subscription->mp_preapproval_id);
                Log::info('Admin: preapproval cancelado ao deletar usuario', [
                    'user_id'        => $user->id,
                    'preapproval_id' => $subscription->mp_preapproval_id,
                ]);
            } catch (\Throwable $e) {
                Log::warning('Admin: falha ao cancelar preapproval ao deletar usuario', [
                    'user_id' => $user->id,
                    'error'   => $e->getMessage(),
                ]);
            }
        }

        $user->delete();

        return redirect()->route('admin.personals.index')
                       ->with('success', "Personal {$name} deletado com sucesso!");
    }

    /**
     * Gerenciar alunos do personal
     */
    public function personalStudents(User $user)
    {
        if ($user->role !== 'personal') {
            abort(404);
        }

        $students = $user->students()
            ->where('users.role', 'aluno')
            ->select('users.*')
            ->distinct()
            ->orderBy('users.name')
            ->paginate(15);

        return view('admin.personals.students', compact('user', 'students'));
    }

    /**
     * Listar todos os usuários (para auditoria)
     */
    public function allUsers(Request $request)
    {
        $query = User::query();

        // Filtro por role
        if ($request->has('role') && $request->role !== '') {
            $query->where('role', $request->role);
        }

        // Filtro por status
        if ($request->has('status') && $request->status !== '') {
            $status = $request->status;
            $query->where('is_active', $status);
        }

        // Busca
        if ($request->has('search') && $request->search !== '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Dois grupos na tela: administradores do Apex e alunos. Personais ficam no menu Personais.
        $team = (clone $query)->where('role', 'admin')->with(['professionalSubscription'])->latest()
            ->paginate(20, ['*'], 'pu')->withQueryString();
        $students = (clone $query)->where('role', 'aluno')->latest()
            ->paginate(20, ['*'], 'pa')->withQueryString();

        return view('admin.users.index', compact('team', 'students'));
    }

    /**
     * Ver detalhes de um usuário
     */
    public function showUser(User $user)
    {
        $user->load('professionalSubscription');

        $recentTransactions = collect();
        $studentCount = 0;
        $activeStudentCount = 0;
        $availablePlans = collect();

        if ($user->role === 'personal') {
            $availablePlans = PlanConfig::query()
                ->where('is_active', true)
                ->orderBy('price')
                ->get();

            if ($availablePlans->isEmpty()) {
                $availablePlans = PlanConfig::query()
                    ->orderBy('price')
                    ->get();
            }

            if ($user->professionalSubscription) {
                $recentTransactions = SubscriptionTransaction::where('subscription_id', $user->professionalSubscription->id)
                    ->orderBy('created_at', 'desc')
                    ->limit(5)
                    ->get();
            }

            $studentCount = $user->students()
                ->where('users.role', 'aluno')
                ->distinct('users.id')
                ->count('users.id');

            $activeStudentCount = $user->students()
                ->where('users.role', 'aluno')
                ->where('users.is_active', true)
                ->distinct('users.id')
                ->count('users.id');
        }

        return view('admin.users.show', compact('user', 'recentTransactions', 'studentCount', 'activeStudentCount', 'availablePlans'));
    }

    /**
     * Resetar senha de um usuário
     */
    public function resetUserPassword(Request $request, User $user)
    {
        $request->validate([
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user->update(['password' => bcrypt($request->password)]);

        return redirect()->back()->with('success', 'Senha do usuário redefinida com sucesso!');
    }

    /**
     * Ativar assinatura do personal
     */
    public function activateSubscription(Request $request, User $user)
    {
        $subscription = ProfessionalSubscription::firstOrCreate(
            ['user_id' => $user->id],
            [
                'plan_id'     => 'basic',
                'plan_name'   => 'Básico',
                'max_students' => 0,
                'price'        => 0,
                'status'       => 'pending',
            ]
        );

        $subscription->update([
            'status'     => 'active',
            'starts_at'  => now(),
            'expires_at' => now()->addDays(30),
        ]);

        $user->update([
            'is_active'    => true,
            'max_students' => $subscription->max_students,
        ]);

        return redirect()->back()->with('success', 'Assinatura ativada com sucesso por 30 dias!');
    }

    /**
     * Suspender assinatura do personal
     */
    public function suspendSubscription(User $user, \App\Services\AsaasService $asaas)
    {
        $subscription = ProfessionalSubscription::where('user_id', $user->id)->first();

        if ($subscription) {
            // Sem acesso não pode haver cobrança: se o Asaas não confirmar, nada muda
            if (!$asaas->stopProfessional($subscription)) {
                return redirect()->back()->with('error', 'A assinatura não foi suspensa: o Asaas não confirmou o cancelamento da cobrança. Tente de novo em alguns minutos.');
            }

            // Cancelar preapproval no MP ao suspender
            if (!empty($subscription->mp_preapproval_id)) {
                try {
                    app(MercadoPagoService::class)->cancelPreapproval($subscription->mp_preapproval_id);
                } catch (\Throwable $e) {
                    Log::warning('Admin: falha ao cancelar preapproval ao suspender', [
                        'user_id' => $user->id,
                        'error'   => $e->getMessage(),
                    ]);
                }
            }

            $subscription->update([
                'status'                => 'suspended',
                'mp_preapproval_status' => 'cancelled',
                'asaas_subscription_id' => null,
                'next_billing_at'       => null,
            ]);

            $user->update(['is_active' => false]);
        }

        return redirect()->back()->with('success', 'Assinatura suspensa. O cartão não será mais cobrado.');
    }

    /**
     * Estender assinatura do personal
     */
    public function extendSubscription(Request $request, User $user)
    {
        $request->validate([
            'days' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        $days = (int) $request->days;

        $subscription = ProfessionalSubscription::where('user_id', $user->id)->firstOrFail();

        $baseExpiry = ($subscription->expires_at && $subscription->expires_at->isFuture())
            ? $subscription->expires_at
            : now();

        $subscription->update([
            'expires_at' => $baseExpiry->addDays($days),
            'status'     => in_array($subscription->status, ['suspended', 'overdue']) ? 'active' : $subscription->status,
        ]);

        return redirect()->back()->with('success', "Acesso estendido em {$days} dia(s) com sucesso!");
    }

    /**
     * Trocar plano da assinatura do personal (patrocínio/manual).
     * Nao altera checkout do gateway; aplica no acesso interno.
     */
    public function changeSubscriptionPlan(Request $request, User $user)
    {
        if ($user->role !== 'personal') {
            return redirect()->back()->with('error', 'A troca de plano esta disponivel apenas para personals.');
        }

        $validated = $request->validate([
            'plan_id' => ['required', 'string', 'exists:plan_configs,plan_id'],
            'sponsored_mode' => ['nullable', 'boolean'],
        ]);

        $plan = PlanConfig::where('plan_id', $validated['plan_id'])->firstOrFail();
        $sponsoredMode = $request->boolean('sponsored_mode');

        $subscription = ProfessionalSubscription::firstOrCreate(
            ['user_id' => $user->id],
            [
                'plan_id' => $plan->plan_id,
                'plan_name' => $plan->name,
                'max_students' => $plan->max_students,
                'price' => 0,
                'status' => 'pending',
            ]
        );

        $subscription->update([
            'plan_id' => $plan->plan_id,
            'plan_name' => $plan->name,
            'max_students' => (int) $plan->max_students,
            'price' => $sponsoredMode ? 0 : $plan->effectivePrice(),
        ]);

        $user->update([
            'plan_name' => $plan->name,
            'max_students' => (int) $plan->max_students,
        ]);

        $priceLabel = $sponsoredMode ? 'R$ 0,00 (patrocinado)' : 'R$ ' . number_format((float) $plan->effectivePrice(), 2, ',', '.');

        return redirect()->back()->with('success', "Plano alterado para {$plan->name} com sucesso ({$priceLabel}).");
    }

    /**
     * Converte patrocinado para pagante em um clique.
     * Bloqueia acesso imediato para forcar checkout na proxima entrada.
     */
    public function convertSponsoredToPaid(Request $request, User $user)
    {
        if ($user->role !== 'personal') {
            return redirect()->back()->with('error', 'Acao disponivel apenas para usuarios personal.');
        }

        $validated = $request->validate([
            'plan_id' => ['nullable', 'string', 'exists:plan_configs,plan_id'],
        ]);

        $subscription = ProfessionalSubscription::firstOrCreate(
            ['user_id' => $user->id],
            [
                'plan_id' => 'basic',
                'plan_name' => 'Basico',
                'max_students' => 0,
                'price' => 0,
                'status' => 'pending',
            ]
        );

        $planId = $validated['plan_id'] ?? $subscription->plan_id;
        $plan = PlanConfig::where('plan_id', $planId)->first();

        if (!$plan) {
            $plan = PlanConfig::query()
                ->where('is_active', true)
                ->orderBy('price')
                ->first()
                ?? PlanConfig::query()->orderBy('price')->first();
        }

        if (!$plan) {
            return redirect()->back()->with('error', 'Nenhum plano disponivel para converter este usuario.');
        }

        $subscription->update([
            'plan_id' => $plan->plan_id,
            'plan_name' => $plan->name,
            'max_students' => (int) $plan->max_students,
            'price' => (float) $plan->effectivePrice(),
            'status' => 'suspended',
        ]);

        $user->update([
            'plan_name' => $plan->name,
            'max_students' => (int) $plan->max_students,
            'is_active' => false,
        ]);

        return redirect()->back()->with(
            'success',
            "Usuario convertido para pagante no plano {$plan->name}. No proximo login ele sera direcionado ao checkout."
        );
    }

    /**
     * Tela de auditoria/logs
     */
    public function logs()
    {
        return view('admin.logs');
    }

    /**
     * Gestão de Planos
     */
    public function plansIndex()
    {
        // Só os planos atuais (Mensal e Anual). Os antigos (Starter, Pro, Elite) ficam no banco, inativos, porque assinaturas antigas apontam para eles.
        $plans = PlanConfig::whereIn('plan_id', array_keys(\App\Support\ApexPlans::defaults()))->get();
        return view('admin.plans.index', compact('plans'));
    }

    public function plansEdit($planId)
    {
        $plan = PlanConfig::where('plan_id', $planId)->firstOrFail();
        return view('admin.plans.edit', compact('plan'));
    }

    public function plansUpdate(Request $request, $planId)
    {
        $plan = PlanConfig::where('plan_id', $planId)->firstOrFail();
        $validated = $request->validate([
            'name'         => 'required|string|max:100',
            'price'        => 'required|numeric|min:0',
            'max_students' => 'required|integer|min:1',
            'features'     => 'required|string',
        ]);
        $features = array_filter(array_map('trim', explode("\n", $validated['features'])));
        $plan->update([
            'name'         => $validated['name'],
            'price'        => $validated['price'],
            'max_students' => $validated['max_students'],
            'features'     => array_values($features),
        ]);
        return redirect()->route('admin.plans.index')->with('success', 'Plano atualizado com sucesso!');
    }

    public function plansDiscount(Request $request, $planId)
    {
        $plan = PlanConfig::where('plan_id', $planId)->firstOrFail();
        $validated = $request->validate([
            'discount_percent'    => 'required|integer|min:1|max:99',
            'discount_expires_at' => 'nullable|date|after:now',
        ]);
        $plan->update([
            'discount_percent'    => $validated['discount_percent'],
            'discount_expires_at' => $validated['discount_expires_at'] ?? null,
        ]);
        return redirect()->route('admin.plans.index')->with('success', 'Desconto aplicado com sucesso!');
    }

    public function plansRemoveDiscount($planId)
    {
        $plan = PlanConfig::where('plan_id', $planId)->firstOrFail();
        $plan->update([
            'discount_percent'    => null,
            'discount_expires_at' => null,
        ]);
        return redirect()->route('admin.plans.index')->with('success', 'Desconto removido com sucesso!');
    }

    public function plansToggle($planId)
    {
        $plan = PlanConfig::where('plan_id', $planId)->whereIn('plan_id', array_keys(\App\Support\ApexPlans::defaults()))->firstOrFail(); // planos antigos não voltam à venda
        $plan->update(['is_active' => !$plan->is_active]);
        return redirect()->route('admin.plans.index')->with('success', 'Status do plano atualizado!');
    }
}
