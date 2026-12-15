@extends('layouts.app')

@section('content')
@php
    use App\Support\StIcon;
    $num = fn ($v, $d = 1) => $v === null || $v === '' ? '—' : rtrim(rtrim(number_format((float) $v, $d, ',', '.'), '0'), ',');
@endphp

<div class="st">
    {{-- Foto e nome --}}
    <div style="display:flex;flex-direction:column;align-items:center;gap:10px;padding-top:6px;">
        <form method="POST" action="{{ route('student.profile.photo') }}" enctype="multipart/form-data" id="photo-form">
            @csrf
            <input type="file" name="profile_photo" id="photo-input" accept="image/*" style="display:none;" onchange="this.form.submit()">
            <button type="button" onclick="document.getElementById('photo-input').click()" aria-label="Trocar foto de perfil"
                    style="position:relative;border:0;background:none;padding:0;cursor:pointer;">
                @if($user->profile_photo_url)
                    <img src="{{ $user->profile_photo_url }}" alt="Foto de perfil" style="width:96px;height:96px;border-radius:30px;object-fit:cover;display:block;">
                @else
                    <span class="st-ic v" style="width:96px;height:96px;border-radius:30px;font-size:38px;font-weight:800;">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                @endif
                <span class="st-ic g" style="position:absolute;right:-6px;bottom:-6px;width:34px;height:34px;border-radius:12px;border:3px solid #fff;">{!! StIcon::svg('camera', 'st-i') !!}</span>
            </button>
        </form>
        @error('profile_photo')<div style="color:var(--st-r);font-size:13px;">{{ $message }}</div>@enderror
        <div style="text-align:center;">
            <div class="st-h1" style="font-size:22px;">{{ $user->name }}</div>
            <div class="st-sub">{{ $user->email }}</div>
        </div>
    </div>

    <div class="st-stats">
        <div class="st-stat"><b>{{ $totalWorkouts }}</b><span>treinos feitos</span></div>
        <div class="st-stat"><b>{{ $num($latestMeasurement?->weight) }}</b><span>kg atual</span></div>
        <div class="st-stat"><b>{{ $latestMeasurement?->body_fat ? $num($latestMeasurement->body_fat) . '%' : '—' }}</b><span>gordura</span></div>
    </div>

    {{-- Personal --}}
    @if($professional)
        <div class="st-section">Seu personal</div>
        <div class="st-card">
            @if($professional->brand_logo_url)
                <div style="border:1px solid var(--st-line);border-radius:12px;padding:10px;display:flex;justify-content:center;margin-bottom:12px;">
                    <img src="{{ $professional->brand_logo_url }}" alt="{{ $professional->name }}" style="max-height:48px;max-width:100%;object-fit:contain;">
                </div>
            @endif
            <div class="st-row">
                @if($professional->profile_photo_url)
                    <img src="{{ $professional->profile_photo_url }}" alt="" style="width:46px;height:46px;border-radius:14px;object-fit:cover;">
                @else
                    <div class="st-ic v" style="width:46px;height:46px;font-weight:800;font-size:18px;">{{ mb_strtoupper(mb_substr($professional->name, 0, 1)) }}</div>
                @endif
                <div style="flex:1;min-width:0;">
                    <div class="st-row-title">{{ $professional->name }}</div>
                    <div class="st-row-sub">Personal trainer</div>
                </div>
            </div>
            @if($whatsappUrl)
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="st-btn st-btn-g" style="margin-top:12px;background:#22c55e;">
                    {!! StIcon::svg('whatsapp') !!} Falar no WhatsApp
                </a>
            @endif
        </div>
    @endif

    {{-- Dados --}}
    <div class="st-section">Seus dados</div>
    <div class="st-card" style="padding-top:4px;padding-bottom:4px;">
        @foreach(array_filter([
            ['mail', 'E-mail', $user->email],
            $user->phone ? ['phone', 'Telefone', $user->phone] : null,
            $user->birth_date ? ['calendar', 'Nascimento', \Carbon\Carbon::parse($user->birth_date)->format('d/m/Y')] : null,
            $latestMeasurement ? ['ruler', 'Última avaliação', $latestMeasurement->date?->format('d/m/Y') ?? '—'] : null,
        ]) as [$icon, $label, $value])
            <div class="st-row" style="padding:12px 0;{{ $loop->first ? '' : 'border-top:1px solid var(--st-line);' }}">
                <span class="st-mut">{!! StIcon::svg($icon, 'st-i') !!}</span>
                <span class="st-mut" style="font-size:14px;">{{ $label }}</span>
                <span style="margin-left:auto;font-weight:600;font-size:14px;text-align:right;overflow:hidden;text-overflow:ellipsis;">{{ $value }}</span>
            </div>
        @endforeach
    </div>

    <a href="{{ route('student.progress') }}" class="st-card st-row">
        <div class="st-ic v">{!! StIcon::svg('chart') !!}</div>
        <div style="flex:1;">
            <div class="st-row-title">Sua evolução</div>
            <div class="st-row-sub">Avaliações em PDF, fotos e treinos</div>
        </div>
        {!! StIcon::svg('chevron-right', 'st-chev') !!}
    </a>

    @if(\App\Support\CardSubscriptions::visibleTo(auth()->user()))
    <a href="{{ route('student.financial') }}" class="st-card st-row">
        <div class="st-ic g">{!! StIcon::svg('wallet') !!}</div>
        <div style="flex:1;">
            <div class="st-row-title">Financeiro</div>
            <div class="st-row-sub">Seu plano, vencimento e pagamentos</div>
        </div>
        {!! StIcon::svg('chevron-right', 'st-chev') !!}
    </a>
    @endif

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="st-btn st-btn-line" style="color:var(--st-r);">{!! StIcon::svg('logout') !!} Sair da conta</button>
    </form>
</div>
@endsection
