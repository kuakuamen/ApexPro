{{-- Forma de pagamento: pelo app (Apex Pay) ou baixa à mão. Espera $p (Payment ou null). --}}
@once
<style>
    .pay-how { display: inline-flex; align-items: center; gap: 5px; font-size: 11.5px; font-weight: 800; padding: 3px 10px; border-radius: 99px; white-space: nowrap; justify-self: start; background: #f1f1f6; color: #4b4b63; }
    .pay-how.app { background: #f5f3ff; color: #5b21b6; box-shadow: inset 0 0 0 1px #ddd6fe; }
    .pay-how.none { background: none; color: #9a9ab0; padding-left: 0; font-weight: 600; }
</style>
@endonce
@if($p?->methodLabel())
    <span class="pay-how {{ $p->viaApexPay() ? 'app' : '' }}">@if($p->viaApexPay())<svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13 2 4 14h6l-1 8 9-12h-6z"/></svg>@endif{{ $p->methodLabel() }}</span>
@else
    <span class="pay-how none" title="Ainda não foi pago">—</span>
@endif
