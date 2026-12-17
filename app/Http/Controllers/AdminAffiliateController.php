<?php

namespace App\Http\Controllers;

use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Support\Affiliates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Painel do admin para o programa de afiliados: afiliados, isenção e repasses. */
class AdminAffiliateController extends Controller
{
    public function index()
    {
        $affiliates = Affiliate::with('user:id,name,email')
            ->withCount('referrals')
            ->withSum(['commissions as earned' => fn ($q) => $q->whereIn('status', ['a_liberar', 'disponivel', 'pago'])], 'amount')
            ->withSum(['commissions as available' => fn ($q) => $q->where('status', 'disponivel')], 'amount')
            ->orderByDesc('earned')->orderBy('id')->get();

        return view('admin.affiliates.index', [
            'affiliates' => $affiliates,
            'totals' => [
                'a_liberar' => (float) AffiliateCommission::where('status', 'a_liberar')->sum('amount'),
                'disponivel' => (float) AffiliateCommission::where('status', 'disponivel')->sum('amount'),
                'pago' => (float) AffiliateCommission::where('status', 'pago')->sum('amount'),
            ],
            'betaOnly' => ! config('affiliates.enabled_for_all'),
        ]);
    }

    public function update(Request $request, Affiliate $affiliate)
    {
        $data = $request->validate([
            'type' => ['required', 'in:' . implode(',', array_keys(Affiliate::TYPES))],
            'commission_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'status' => ['required', 'in:ativo,pausado'],
            'asaas_wallet_id' => ['nullable', 'string', 'max:100'],
        ]);
        $data['exempt_from_subscription'] = $request->boolean('exempt_from_subscription');

        DB::transaction(function () use ($affiliate, $data) {
            $affiliate->update($data);
            // Isento passa a entrar no Apex mesmo sem assinatura ativa
            if ($affiliate->grantsExemption()) {
                $affiliate->user?->update(['is_active' => true]);
            }
        });

        return back()->with('success', 'Afiliado ' . $affiliate->code . ' atualizado.');
    }

    public function commissions(Request $request)
    {
        $status = $request->query('status');
        $affiliateId = $request->integer('affiliate') ?: null;

        $commissions = AffiliateCommission::with(['affiliate.user:id,name', 'referredUser:id,name'])
            ->when(isset(AffiliateCommission::STATUSES[$status]), fn ($q) => $q->where('status', $status))
            ->when($affiliateId, fn ($q) => $q->where('affiliate_id', $affiliateId))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.affiliates.commissions', [
            'commissions' => $commissions,
            'status' => $status,
            'affiliateId' => $affiliateId,
            'affiliates' => Affiliate::with('user:id,name')->orderBy('code')->get(),
            'payouts' => \App\Models\AffiliatePayout::with('affiliate.user:id,name,phone')->withCount('commissions')
                ->when($affiliateId, fn ($q) => $q->where('affiliate_id', $affiliateId))
                ->latest('id')->paginate(10, ['*'], 'rp')->withQueryString(),
        ]);
    }

    /** Marca como pagas as comissões disponíveis escolhidas e gera um repasse com recibo por afiliado (o Pix é feito por fora). */
    public function markPaid(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer'],
            'reference' => ['nullable', 'string', 'max:250'],
        ]);

        $payouts = \App\Models\AffiliatePayout::payCommissions($data['ids'], Auth::id(), $data['reference'] ?? null);
        $count = $payouts->sum(fn ($p) => $p->commissions()->count());
        if (! $count) {
            return back()->with('error', 'Nenhuma comissão disponível foi marcada. Só dá para pagar o que já está disponível.');
        }

        return redirect()->route('admin.affiliates.commissions')
            ->with('success', ($count === 1 ? '1 comissão marcada como paga.' : "{$count} comissões marcadas como pagas.") . ' O recibo está logo abaixo, pronto para enviar no WhatsApp.')
            ->with('new_payouts', $payouts->pluck('id')->all());
    }
}
