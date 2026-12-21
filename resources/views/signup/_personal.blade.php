{{-- Topo: Apex + quem é o personal --}}
<div class="mb-5 flex items-center justify-between gap-3">
    <span class="apx-brand"><i><img src="{{ asset('img/apex-a-branco.svg') }}" alt=""></i><span>Apex<b>Pro</b></span></span>
</div>
@if($personal)
<div class="apx-card px-5 py-4 mb-4 flex items-center gap-4">
    @if($personal->brand_logo_path)
        <img src="{{ asset('storage/' . $personal->brand_logo_path) }}" alt="" class="h-12 max-w-[120px] object-contain">
    @elseif($personal->profile_photo_path)
        <img src="{{ asset('storage/' . $personal->profile_photo_path) }}" alt="" class="w-12 h-12 rounded-full object-cover">
    @else
        <span class="w-12 h-12 rounded-full bg-violet-100 text-violet-700 font-extrabold grid place-items-center text-lg">{{ mb_strtoupper(mb_substr($personal->name, 0, 1)) }}</span>
    @endif
    <div class="min-w-0">
        <p class="text-xs text-slate-500">Seu profissional</p>
        <p class="font-bold text-[15px] truncate">{{ $personal->name }}</p>
    </div>
</div>
@endif
