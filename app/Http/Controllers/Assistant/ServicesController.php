<?php

namespace App\Http\Controllers\Assistant;

use App\Http\Controllers\Assistant\Concerns\AssistantHelpers;
use App\Http\Controllers\ServiceController;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Serviços avulsos pelo assessor (Financeiro › Serviços e aba Vendas do aluno).
 * Quem grava é o ServiceController do painel; aqui só se confere o dono e se monta o resumo em português.
 */
class ServicesController extends ServiceController
{
    use AssistantHelpers;

    private const METHODS = ['pix' => 'Pix', 'cartao' => 'cartão', 'dinheiro' => 'dinheiro', 'outro' => 'outra forma'];

    public function catalog()
    {
        return $this->ok(['services' => Service::where('personal_id', Auth::id())->withCount('payments')
            ->orderByDesc('active')->orderBy('name')->get()->map(fn (Service $s) => $this->servicePayload($s) + ['launched' => $s->payments_count])]);
    }

    // ─── Catálogo ───────────────────────────────────────────────────────────

    public function create(Request $request)
    {
        $this->catalogInput($request);
        $this->store($request);

        return $this->ok(['service' => $this->servicePayload(Service::where('personal_id', Auth::id())->latest('id')->firstOrFail())], 201);
    }

    public function previewCreate(Request $request)
    {
        $v = $this->catalogInput($request);
        $same = Service::where('personal_id', Auth::id())->whereRaw('lower(name) = ?', [mb_strtolower($v['name'])])->exists();

        return $this->ok([
            'title' => $v['name'],
            'changes' => array_values(array_filter(['Valor: ' . $this->brl($v['price']), empty($v['description']) ? null : "Descrição: {$v['description']}"])),
            'warnings' => $same ? ['Já existe um serviço com esse nome no catálogo'] : [],
        ]);
    }

    /** Só os campos citados mudam. */
    public function change(Request $request, int $service)
    {
        $s = $this->ownService($service);
        $v = $this->catalogInput($request, $s);
        $this->update($request, $s);
        if ($v['active'] !== (bool) $s->active) {
            $this->toggle($s);
        }

        return $this->ok(['service' => $this->servicePayload($s->fresh())]);
    }

    public function previewChange(Request $request, int $service)
    {
        $s = $this->ownService($service);
        $v = $this->catalogInput($request, $s);
        $changes = [];
        if ($v['name'] !== $s->name) {
            $changes[] = "Nome: {$s->name} → {$v['name']}";
        }
        if (round((float) $v['price'], 2) !== round((float) $s->price, 2)) {
            $changes[] = 'Valor: ' . $this->brl($s->price) . ' → ' . $this->brl($v['price']);
        }
        if ((string) ($v['description'] ?? '') !== (string) $s->description) {
            $changes[] = 'Descrição: ' . ($s->description ?: 'vazia') . ' → ' . (($v['description'] ?? '') ?: 'vazia');
        }
        if ($v['active'] !== (bool) $s->active) {
            $changes[] = $v['active'] ? 'Reativar: volta a aparecer para lançar' : 'Desativar: não aparece mais na hora de lançar';
        }
        if (! $changes) {
            return $this->fail('no_changes', 'Nada mudaria: o serviço já está assim.');
        }

        return $this->ok(['title' => $s->name, 'changes' => $changes, 'warnings' => ['O que já foi lançado para os alunos continua como estava']]);
    }

    // ─── Lançar para o aluno e cancelar ─────────────────────────────────────

    public function launchFor(Request $request, int $student)
    {
        [$s, $service] = $this->launchInput($request, $student);
        $this->launch($request, $s);
        $p = Payment::where('personal_id', Auth::id())->where('student_id', $s->id)->where('service_id', $service->id)->latest('id')->firstOrFail();

        return $this->ok(['launched' => $this->launchedPayload($p)], 201);
    }

    public function previewLaunch(Request $request, int $student)
    {
        [$s, $service, $v] = $this->launchInput($request, $student);
        $date = Carbon::parse($v['date']);
        $changes = ['Valor: ' . $this->brl($v['amount']) . (round((float) $v['amount'], 2) !== round((float) $service->price, 2) ? ' (no catálogo é ' . $this->brl($service->price) . ')' : '')];
        $warnings = [];
        if ($v['paid']) {
            $changes[] = 'Já pago, em ' . self::METHODS[$v['payment_method']] . ': entra como recebido HOJE (' . today()->format('d/m/Y') . ') no Financeiro';
            if (! $date->isToday()) {
                $changes[] = 'Data do serviço: ' . $date->format('d/m/Y');
            }
        } else {
            $changes[] = 'A receber, com vencimento em ' . $date->format('d/m/Y') . ($date->lt(today()) ? ': já entra como ATRASADO' : ': fica em aberto') . ' no Financeiro';
        }
        $changes[] = 'O plano do aluno não muda, nada é cobrado pelo Apex Pay e o aluno não é avisado';
        if (Payment::where('personal_id', Auth::id())->where('student_id', $s->id)->where('service_id', $service->id)->whereDate('due_date', $date)->exists()) {
            $warnings[] = 'ATENÇÃO: este serviço já foi lançado para este aluno nesta mesma data. Confirmar cria outro lançamento';
        }

        return $this->ok(['title' => "{$service->name}, para {$s->name}", 'changes' => $changes, 'warnings' => $warnings]);
    }

    public function cancelFor(int $student, int $payment)
    {
        [$s, $p] = $this->launched($student, $payment);
        $this->cancel($s, $p);

        return $this->ok(['deleted_payment_id' => $payment, 'service' => $p->notes, 'student' => $s->name]);
    }

    public function previewCancel(int $student, int $payment)
    {
        [$s, $p] = $this->launched($student, $payment);

        return $this->ok([
            'title' => "{$p->notes}, de {$s->name}, " . $this->brl($p->amount),
            'changes' => [$p->status === 'paid'
                ? 'Sai do perfil do aluno e do Financeiro: os ' . $this->brl($p->amount) . ' recebidos em ' . $p->paid_at?->format('d/m/Y') . ' deixam de contar no caixa'
                : 'Sai do perfil do aluno e do Financeiro: a cobrança em aberto, com vencimento em ' . $p->due_date->format('d/m/Y') . ', deixa de existir'],
            'warnings' => array_values(array_filter([
                'Não dá para desfazer',
                $p->status === 'paid' ? 'Se o serviço vale e só o pagamento está errado, dá para estornar: ele volta a ficar em aberto' : null,
                $p->status === 'paid' ? 'O sistema não devolve dinheiro: a devolução ao aluno é por sua conta' : null,
            ])),
        ]);
    }

    // ─── Conferências ───────────────────────────────────────────────────────

    private function catalogInput(Request $request, ?Service $current = null): array
    {
        $this->onlyFields($request, $current ? ['name', 'price', 'description', 'active'] : ['name', 'price', 'description']);
        if ($current) {
            $request->merge($request->all() + ['name' => $current->name, 'price' => (string) $current->price,
                'description' => $current->description, 'active' => (bool) $current->active]);
        }
        $this->money($request, 'price');

        $v = $request->validate([
            'name' => 'required|string|max:120', 'price' => 'required|numeric|min:0.01|max:999999',
            'description' => 'nullable|string|max:255', 'active' => 'sometimes|required|boolean',
        ]);

        return array_merge($v, ['active' => (bool) ($v['active'] ?? true)]);
    }

    /** Traduz o pedido do assessor para os campos do formulário do painel. @return array{0: User, 1: Service, 2: array} */
    private function launchInput(Request $request, int $student): array
    {
        $s = $this->ownStudent($student);
        $this->onlyFields($request, ['service_id', 'amount', 'date', 'paid', 'payment_method']);
        $this->money($request, 'amount');
        $v = $request->validate([
            'service_id'     => 'required|integer',
            'amount'         => 'nullable|numeric|min:0.01|max:999999',
            'date'           => 'nullable|date',
            'paid'           => 'required|boolean',
            'payment_method' => 'nullable|required_if_accepted:paid|in:pix,cartao,dinheiro,outro',
        ]);
        $service = $this->ownService((int) $v['service_id']);
        if (! $service->active) {
            abort($this->fail('service_inactive', 'Este serviço está desativado no catálogo. Reative antes de lançar.', 409));
        }
        $v = ['amount' => $v['amount'] ?? $service->price, 'date' => Carbon::parse($v['date'] ?? today())->toDateString(),
            'paid' => $request->boolean('paid'), 'payment_method' => $v['payment_method'] ?? null];
        $request->replace(['service_id' => $service->id, 'service_price' => (string) $v['amount'], 'service_date' => $v['date'],
            'service_paid' => $v['paid'] ? '1' : '0', 'service_method' => $v['payment_method']]);

        return [$s, $service, $v];
    }

    /** Lançamento de serviço deste aluno, feito por este personal. @return array{0: User, 1: Payment} */
    private function launched(int $student, int $payment): array
    {
        $s = $this->ownStudent($student);
        $p = Payment::where('id', $payment)->where('personal_id', Auth::id())->where('student_id', $s->id)
            ->whereNull('student_plan_id')->whereNotNull('service_id')->first();
        if (! $p) {
            abort($this->fail('service_launch_not_found', 'Não achei este serviço lançado para este aluno.', 404));
        }
        if ($p->gateway_payment_id) {
            abort($this->fail('paid_in_app', 'Este serviço foi pago pelo app. O dinheiro precisa ser devolvido na conta Asaas, e o estorno entra sozinho.', 409));
        }

        return [$s, $p];
    }

    private function ownService(int $id): Service
    {
        $s = Service::where('id', $id)->where('personal_id', Auth::id())->first();
        if (! $s) {
            abort($this->fail('service_not_found', 'Serviço não encontrado no seu catálogo.', 404));
        }

        return $s;
    }

    /** Aceita 150, "150,00" e "1.299,90". */
    private function money(Request $request, string $field): void
    {
        $v = trim((string) $request->input($field));
        if (str_contains($v, ',')) {
            $request->merge([$field => str_replace(['.', ','], ['', '.'], $v)]);
        }
    }

    private function servicePayload(Service $s): array
    {
        return ['id' => $s->id, 'name' => $s->name, 'price' => (float) $s->price, 'description' => $s->description, 'active' => (bool) $s->active];
    }

    private function launchedPayload(Payment $p): array
    {
        return ['payment_id' => $p->id, 'service_id' => $p->service_id, 'service' => $p->notes, 'student' => $p->student?->name, 'amount' => (float) $p->amount,
            'status' => $p->status, 'due_date' => $p->due_date?->format('Y-m-d'), 'paid_at' => $p->paid_at?->format('Y-m-d'), 'payment_method' => $p->payment_method];
    }
}
