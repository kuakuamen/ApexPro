<?php

namespace App\Http\Controllers;

use App\Models\Affiliate;
use App\Models\AffiliateReferral;
use App\Support\Affiliates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Aba "Afiliados": entrar no programa e acompanhar cupom, indicados, ganhos e ranking. */
class AffiliateController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        abort_unless(Affiliates::enabledFor($user), 404);

        $affiliate = $user->affiliate;
        if (! $affiliate) {
            return view('affiliates.join', [
                'suggested' => $this->suggestCode($user->name),
                'commission' => (float) config('affiliates.commission_percent'),
                'discount' => (float) config('affiliates.discount_percent'),
                'holdDays' => (int) config('affiliates.hold_days'),
                'version' => config('affiliates.terms_version'),
            ]);
        }

        $referrals = AffiliateReferral::with('referredUser.professionalSubscription')
            ->withSum(['commissions as earned' => fn ($q) => $q->whereIn('status', ['a_liberar', 'disponivel', 'pago'])], 'amount')
            ->where('affiliate_id', $affiliate->id)->latest()->get();

        return view('affiliates.index', [
            'affiliate' => $affiliate,
            'link' => Affiliates::link($affiliate),
            'totals' => Affiliates::totals($affiliate),
            'referrals' => $referrals,
            'ranking' => Affiliates::ranking($affiliate),
            'commissions' => $affiliate->commissions()->with('referredUser:id,name')->latest('id')->limit(20)->get(),
            'payouts' => $affiliate->payouts()->withCount('commissions')->latest('id')->limit(12)->get(),
            'holdDays' => (int) config('affiliates.hold_days'),
            'termsVersion' => config('affiliates.terms_version'),
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        abort_unless(Affiliates::enabledFor($user), 404);
        if ($user->affiliate) {
            return redirect()->route('affiliates.index');
        }

        $request->merge(['code' => Affiliate::normalizeCode($request->input('code'))]);
        $data = $request->validate([
            'code' => ['required', 'string', 'min:4', 'max:20', 'regex:/^[A-Z0-9]+$/', 'unique:affiliates,code'],
            'accept_terms' => ['accepted'],
        ], [
            'code.required' => 'Escolha o código do seu cupom.',
            'code.min' => 'O código precisa ter pelo menos 4 letras ou números.',
            'code.max' => 'O código pode ter no máximo 20 letras ou números.',
            'code.regex' => 'Use só letras e números, sem espaço nem acento.',
            'code.unique' => 'Esse código já é de outro afiliado. Tente outro.',
            'accept_terms.accepted' => 'Para entrar no programa, marque que leu e aceita os Termos do Programa de Afiliados.',
        ]);

        Affiliate::create([
            'user_id' => $user->id,
            'type' => 'afiliado',
            'code' => $data['code'],
            'commission_percent' => (float) config('affiliates.commission_percent'),
            'discount_percent' => (float) config('affiliates.discount_percent'),
            'status' => 'ativo',
            'terms_accepted_at' => now(),
            'terms_version' => config('affiliates.terms_version'),
        ]);

        return redirect()->route('affiliates.index')->with('success', 'Pronto! Você já é afiliado do Apex. Compartilhe seu cupom e seu link.');
    }

    /** O afiliado troca o próprio cupom. O cupom e o link antigos param de valer; quem já assinou continua ligado a ele. */
    public function updateCode(Request $request)
    {
        $user = Auth::user();
        abort_unless(Affiliates::enabledFor($user), 404);
        $affiliate = $user->affiliate;
        if (! $affiliate) {
            return redirect()->route('affiliates.index');
        }

        $request->merge(['code' => Affiliate::normalizeCode($request->input('code'))]);
        $data = $request->validateWithBag('code', [
            'code' => ['required', 'string', 'min:4', 'max:20', 'regex:/^[A-Z0-9]+$/', 'unique:affiliates,code,' . $affiliate->id],
        ], [
            'code.required' => 'Escreva o novo cupom.',
            'code.min' => 'O cupom precisa ter pelo menos 4 letras ou números.',
            'code.max' => 'O cupom pode ter no máximo 20 letras ou números.',
            'code.regex' => 'Use só letras e números, sem espaço nem acento.',
            'code.unique' => 'Esse cupom já é de outro afiliado. Tente outro.',
        ]);

        if ($data['code'] === $affiliate->code) {
            return redirect()->route('affiliates.index');
        }
        $affiliate->update(['code' => $data['code']]);

        return redirect()->route('affiliates.index')->with('success', 'Cupom trocado para ' . $data['code'] . '. O cupom e o link antigos não valem mais.');
    }

    /** Termos do Programa de Afiliados: dá para ler antes de aceitar e depois, pelo painel. */
    public function terms()
    {
        $user = Auth::user();
        abort_unless(Affiliates::enabledFor($user), 404);
        $affiliate = $user->affiliate;

        return view('affiliates.terms', [
            'affiliate' => $affiliate,
            'commission' => (float) ($affiliate->commission_percent ?? config('affiliates.commission_percent')),
            'discount' => (float) ($affiliate->discount_percent ?? config('affiliates.discount_percent')),
            'holdDays' => (int) config('affiliates.hold_days'),
            'version' => config('affiliates.terms_version'),
            'date' => \Illuminate\Support\Carbon::parse(config('affiliates.terms_date')),
        ]);
    }

    /** Sugestão de código: primeiro nome + número, sem repetir um que já existe. */
    private function suggestCode(?string $name): string
    {
        $base = substr(Affiliate::normalizeCode(\Illuminate\Support\Str::ascii(Affiliates::firstName($name))), 0, 12) ?: 'APEX';
        $code = $base . '10';
        for ($i = 2; Affiliate::where('code', $code)->exists(); $i++) {
            $code = $base . $i . '0';
        }

        return $code;
    }
}
