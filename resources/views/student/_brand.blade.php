{{-- Marca do personal no topo do app do aluno: logotipo, ou nome do personal. Parâmetro: $professional --}}
@if($professional?->brand_logo_url)
    <div style="display:inline-flex;align-items:center;border:1px solid var(--st-line);border-radius:12px;padding:6px 10px;background:#fff;max-width:62%;">
        <img src="{{ $professional->brand_logo_url }}" alt="{{ $professional->name }}" style="display:block;max-height:34px;max-width:100%;object-fit:contain;">
    </div>
@elseif($professional)
    <div class="st-row" style="gap:9px;">
        @if($professional->profile_photo_url)
            <img src="{{ $professional->profile_photo_url }}" alt="" style="width:36px;height:36px;border-radius:11px;object-fit:cover;">
        @else
            <div class="st-ic v" style="width:36px;height:36px;border-radius:11px;font-weight:800;font-size:16px;">{{ mb_strtoupper(mb_substr($professional->name, 0, 1)) }}</div>
        @endif
        <div style="line-height:1.15;">
            <div style="font-size:11px;color:var(--st-mut);">Seu personal</div>
            <div style="font-size:14px;font-weight:700;">{{ $professional->name }}</div>
        </div>
    </div>
@else
    <div style="font-size:20px;font-weight:800;color:var(--st-v);">ApexPro</div>
@endif
