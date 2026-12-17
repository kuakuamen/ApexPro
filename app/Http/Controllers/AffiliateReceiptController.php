<?php

namespace App\Http\Controllers;

use App\Models\AffiliatePayout;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

/** Recibo do repasse ao afiliado: PDF para o admin e o próprio afiliado, e página pelo link do WhatsApp. */
class AffiliateReceiptController extends Controller
{
    /** Página pública do recibo (link com token longo, enviado ao afiliado). */
    public function show(string $token)
    {
        $payout = $this->byToken($token);

        return response()->view('affiliates.receipt', ['payout' => $payout, 'pdf' => false])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function publicPdf(string $token)
    {
        return $this->pdf($this->byToken($token));
    }

    /** PDF para o admin ou para o dono do recibo, logados. */
    public function download(AffiliatePayout $payout)
    {
        $user = Auth::user();
        abort_unless($user && ($user->role === 'admin' || $payout->affiliate?->user_id === $user->id), 403);

        return $this->pdf($payout);
    }

    private function byToken(string $token): AffiliatePayout
    {
        abort_unless(strlen($token) >= 32, 404);

        return AffiliatePayout::where('token', $token)->firstOrFail();
    }

    private function pdf(AffiliatePayout $payout)
    {
        $payout->loadMissing(['affiliate.user', 'commissions.referredUser:id,name']);

        return Pdf::loadView('affiliates.receipt', ['payout' => $payout, 'pdf' => true])
            ->setPaper('a4', 'portrait')
            ->download('recibo-apex-' . $payout->number . '.pdf');
    }
}
