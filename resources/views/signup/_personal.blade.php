{{-- Topo com a marca do personal: a logo cobre a faixa inteira; sem logo, a inicial num quadro --}}
@if($personal)
<header class="apx-hero">
    @if($personal->brand_logo_path)
        {{-- A logo inteira no centro e, atrás, ela mesma ampliada e desfocada: cobre a faixa toda sem cortar --}}
        @php $logoUrl = asset('storage/' . $personal->brand_logo_path); @endphp
        <div class="relative w-full h-52 sm:h-72 overflow-hidden">
            <div class="absolute -inset-20 blur-2xl" style="background:url('{{ $logoUrl }}') center/cover no-repeat;"></div>
            <img src="{{ $logoUrl }}" alt="{{ $personal->name }}" class="relative block w-full h-full object-contain">
        </div>
        <div class="max-w-2xl mx-auto px-4 pt-5 pb-20 text-center">
    @else
        <div class="max-w-2xl mx-auto px-4 pt-9 pb-20 text-center">
            <div class="apx-logo-box inline-grid place-items-center w-24 h-24 overflow-hidden">
                @if($personal->profile_photo_path)
                    <img src="{{ asset('storage/' . $personal->profile_photo_path) }}" alt="{{ $personal->name }}" class="w-24 h-24 object-cover">
                @else
                    <span class="text-4xl font-extrabold" style="color:var(--brand-deep)">{{ mb_strtoupper(mb_substr($personal->name, 0, 1)) }}</span>
                @endif
            </div>
    @endif
        <p class="{{ $personal->brand_logo_path ? '' : 'mt-4' }} text-xl font-extrabold tracking-tight">{{ $personal->name }}</p>
        @isset($heroText)<p class="mt-1 text-sm opacity-85">{{ $heroText }}</p>@endisset
    </div>
</header>
@endif
