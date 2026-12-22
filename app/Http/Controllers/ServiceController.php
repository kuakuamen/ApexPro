<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\ProfessionalStudent;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Financeiro › Serviços: o que o personal vende avulso, e o lançamento de um serviço para o aluno. */
class ServiceController extends Controller
{
    public const MODELS = ['Aula avulsa', 'Avaliação física', 'Montagem de treino', 'Montagem de dieta'];

    public function index()
    {
        $services = Service::where('personal_id', Auth::id())
            ->withCount('payments')
            ->orderByDesc('active')->orderBy('name')->get();

        return view('personal.financial.services.index', compact('services'));
    }

    public function store(Request $request)
    {
        Service::create($this->data($request) + ['personal_id' => Auth::id(), 'active' => true]);

        return redirect()->route('personal.financial.services')->with('success', 'Serviço criado. Para lançar, abra o aluno na aba Vendas.');
    }

    public function update(Request $request, Service $service)
    {
        $this->own($service);
        $service->update($this->data($request));

        return redirect()->route('personal.financial.services')->with('success', 'Serviço atualizado. O que já foi lançado continua como estava.');
    }

    public function toggle(Service $service)
    {
        $this->own($service);
        $service->update(['active' => ! $service->active]);

        return back()->with('success', $service->active ? 'Serviço reativado.' : 'Serviço desativado. Ele não aparece mais na hora de lançar.');
    }

    public function destroy(Service $service)
    {
        $this->own($service);
        $service->delete();

        return redirect()->route('personal.financial.services')->with('success', 'Serviço excluído. Os pagamentos já lançados continuam no caixa.');
    }

    /** Lança um serviço para o aluno: um pagamento só, sem mexer no plano dele. */
    public function launch(Request $request, User $student)
    {
        $this->ownStudent($student);
        $this->decimal($request, 'service_price');
        $data = $request->validate([
            'service_id'     => ['required', 'integer', Rule::exists('services', 'id')->where('personal_id', Auth::id())],
            'service_price'  => 'required|numeric|min:0.01|max:999999',
            'service_date'   => 'required|date',
            'service_paid'   => 'required|in:0,1',
            'service_method' => 'nullable|required_if:service_paid,1|in:pix,cartao,dinheiro,outro',
        ], [
            'service_id.required' => 'Escolha o serviço.',
            'service_price.*' => 'Informe o valor do serviço.',
            'service_paid.required' => 'Escolha se você já recebeu.',
            'service_method.required_if' => 'Escolha a forma de pagamento.',
        ]);
        $paid = $data['service_paid'] === '1';
        $service = Service::findOrFail($data['service_id']);
        $service->charge($student->id, (float) $data['service_price'], $data['service_date'], $paid, $data['service_method'] ?? null);

        return redirect()->route('personal.students.show', ['student' => $student, 'aba' => 'vendas'])
            ->with('success', 'Serviço lançado: ' . $service->name . '.' . ($paid ? ' O recebimento já está no Financeiro.' : ' A cobrança ficou em aberto no Financeiro.'));
    }

    /** Lançado errado: some do perfil do aluno e do Financeiro, mesmo já recebido. Pago pelo app não, porque o dinheiro entrou de verdade. */
    public function cancel(User $student, Payment $payment)
    {
        $this->ownStudent($student);
        abort_unless((int) $payment->personal_id === (int) Auth::id() && (int) $payment->student_id === (int) $student->id
            && $payment->student_plan_id === null && $payment->service_id !== null, 404);
        $back = redirect()->route('personal.students.show', ['student' => $student, 'aba' => 'vendas']);
        if ($payment->gateway_payment_id) {
            return $back->with('error', 'Este serviço foi pago pelo app. Devolva o dinheiro na sua conta Asaas e o estorno entra aqui sozinho.');
        }
        $payment->delete();

        return $back->with('success', 'Serviço excluído. Ele também saiu do Financeiro.');
    }

    private function data(Request $request): array
    {
        $this->decimal($request, 'price');

        return $request->validate([
            'name'        => 'required|string|max:120',
            'price'       => 'required|numeric|min:0.01|max:999999',
            'description' => 'nullable|string|max:255',
        ], ['name.required' => 'Dê um nome para o serviço.', 'price.*' => 'Informe o valor do serviço.']);
    }

    /** Aceita "1.299,90" ou "1299.90". */
    private function decimal(Request $request, string $field): void
    {
        $v = trim((string) $request->input($field));
        if (str_contains($v, ',')) {
            $request->merge([$field => str_replace(['.', ','], ['', '.'], $v)]);
        }
    }

    private function own(Service $service): void
    {
        abort_unless((int) $service->personal_id === (int) Auth::id(), 403);
    }

    private function ownStudent(User $student): void
    {
        abort_unless(ProfessionalStudent::where('professional_id', Auth::id())->where('student_id', $student->id)->exists(), 403);
    }
}
