<?php

namespace App\Http\Controllers;

use App\Models\AppCharge;
use App\Models\Payment;
use App\Models\StudentPlan;
use App\Services\ApexPay\AsaasGateway;
use App\Services\ApexPay\PaymentGateway;
use App\Support\CardSubscriptions;
use App\Support\StudentAccess;
use App\Support\StudentContext;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Financeiro no app do aluno: plano, valor, início, vencimento e pagamentos feitos (dados reais do Apex). */
class StudentFinancialController extends Controller
{
    public function index(Request $request, PaymentGateway $gateway)
    {
        abort_unless(CardSubscriptions::visibleTo($request->user()), 404);

        $student = $request->user();
        $paid = fn () => Payment::where('student_id', $student->id)->where('status', 'paid');

        $plans = StudentPlan::with('financialPlan', 'personal')
            ->where('student_id', $student->id)
            ->whereIn('status', ['active', 'overdue', 'suspended'])
            ->latest('id')->get();

        return view('student.financial', [
            'app' => $plans->mapWithKeys(fn (StudentPlan $sp) => [$sp->id => $this->appOptions($sp, $gateway)]),
            'returned' => $request->query('pagamento') === 'ok',
            'professional' => StudentContext::professional($student),
            'access' => StudentAccess::for($student),
            'plans' => $plans,
            'payments' => $paid()->with('studentPlan.financialPlan')
                ->orderByDesc('paid_at')->orderByDesc('id')->paginate(20),
            'paidThisYear' => (float) $paid()->whereYear('paid_at', Carbon::today()->year)->sum('amount'),
            'paidTotal' => (float) $paid()->sum('amount'),
        ]);
    }

    public function subscribe(Request $request, int $plan, PaymentGateway $gateway)
    {
        abort_unless(CardSubscriptions::visibleTo($request->user()), 404);
        $sp = StudentPlan::where('student_id', $request->user()->id)->findOrFail($plan);

        return redirect()->away($gateway->subscribe($sp)->checkout_url);
    }

    public function pix(Request $request, int $payment, PaymentGateway $gateway)
    {
        abort_unless(CardSubscriptions::visibleTo($request->user()), 404);
        $p = Payment::where('student_id', $request->user()->id)->whereNotNull('personal_id')->findOrFail($payment);

        return redirect()->away($gateway->payWithPix($p)->checkout_url);
    }

    /** Cancelar vale mesmo com as telas desligadas: o aluno sempre pode parar a cobrança. */
    public function cancel(Request $request, int $charge, PaymentGateway $gateway)
    {
        $c = AppCharge::running()->where('student_id', $request->user()->id)->findOrFail($charge);
        $gateway->cancel($c);
        $c->update(['cancel_reason' => 'student']);

        return back()->with('success', 'Cobrança automática cancelada. Seu cartão não será mais cobrado.');
    }

    /** O que o aluno pode fazer pelo app com este plano. */
    private function appOptions(StudentPlan $sp, PaymentGateway $gateway): array
    {
        $none = ['charge' => null, 'card' => false, 'pix' => null, 'changed' => false, 'first' => null];
        if (! CardSubscriptions::on()) {
            return $none;
        }
        $charge = AppCharge::running()->where('student_plan_id', $sp->id)->latest('id')->first();
        if ($charge || ! $gateway->accepts($sp->personal_id)) {
            return ['charge' => $charge] + $none;
        }
        $open = Payment::where('student_plan_id', $sp->id)->whereIn('status', ['pending', 'overdue'])->orderBy('due_date')->first();

        return [
            'card' => AsaasGateway::supports($sp),
            'first' => AsaasGateway::firstCharge($sp),
            'pix' => $open && $open->amount >= config('apexpay.min_charge') ? $open : null,
            'changed' => AppCharge::where('student_plan_id', $sp->id)->whereNotNull('provider_subscription_id')->latest('id')->value('cancel_reason') === 'plan_changed',
        ] + $none;
    }
}
