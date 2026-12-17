<?php

namespace App\Http\Middleware;

use App\Models\Affiliate;
use App\Support\Affiliates;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/** Link de indicação (?ref=CODIGO em qualquer página): guarda o código no navegador por ~30 dias. */
class CaptureAffiliateRef
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->filled('ref')) {
            $code = Affiliate::normalizeCode((string) $request->query('ref'));
            if ($code !== '' && strlen($code) <= 30) {
                Cookie::queue(Affiliates::COOKIE, $code, 60 * 24 * (int) config('affiliates.cookie_days', 30));
            }
        }

        return $next($request);
    }
}
