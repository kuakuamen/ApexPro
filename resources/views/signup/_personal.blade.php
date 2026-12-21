{{-- Topo com a marca do personal: faixa na cor dele e a logo em destaque --}}
@if($personal)
<header class="apx-hero">
    <div class="max-w-2xl mx-auto px-4 pt-9 pb-20 text-center">
        <div class="apx-logo-box inline-grid place-items-center {{ $personal->brand_logo_path ? 'px-6 py-4' : 'w-24 h-24' }}">
            @if($personal->brand_logo_path)
                <img src="{{ asset('storage/' . $personal->brand_logo_path) }}" alt="{{ $personal->name }}" class="max-h-20 max-w-[220px] object-contain">
            @elseif($personal->profile_photo_path)
                <img src="{{ asset('storage/' . $personal->profile_photo_path) }}" alt="{{ $personal->name }}" class="w-24 h-24 rounded-[22px] object-cover">
            @else
                <span class="text-4xl font-extrabold" style="color:var(--brand-deep)">{{ mb_strtoupper(mb_substr($personal->name, 0, 1)) }}</span>
            @endif
        </div>
        <p class="mt-4 text-xl font-extrabold tracking-tight">{{ $personal->name }}</p>
        @isset($heroText)<p class="mt-1 text-sm opacity-85">{{ $heroText }}</p>@endisset
    </div>
</header>
@endif
