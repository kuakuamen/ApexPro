{{-- Topo dos PDFs: logotipo do personal (se ele cadastrou no perfil) ou a marca ApexPro. Parâmetro: $owner (User) --}}
@php $brandLogo = \App\Support\BrandLogo::forPdf($owner ?? null); @endphp
@if($brandLogo)
    <div style="display:inline-block; background:#ffffff; border-radius:8px; padding:6px 10px; margin-bottom:2px;">
        <img src="{{ $brandLogo['src'] }}" alt="{{ $owner->name }}" width="{{ $brandLogo['w'] }}" height="{{ $brandLogo['h'] }}" style="display:block; width:{{ $brandLogo['w'] }}px; height:{{ $brandLogo['h'] }}px;">
    </div>
@else
    <div class="brand">Apex<span>Pro</span></div>
@endif
