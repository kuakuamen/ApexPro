{{-- Início do aluno: atalho para "Meu boneco" (boneco 3D pequeno girando, nível e XP). --}}
@php
    $bnMe = auth()->user();
    $bnOn = \App\Support\Boneco::enabled($bnMe);
@endphp
@if(! $bnOn)
    {{-- Boneco é opcional: desligado, só um convite discreto para ativar. --}}
    <form method="POST" action="{{ route('student.boneco.toggle') }}" class="st-card" style="display:flex;align-items:center;gap:12px;">
        @csrf
        <input type="hidden" name="on" value="1">
        <div style="font-size:28px;line-height:1;">🧍</div>
        <div style="flex:1;min-width:0;">
            <div class="st-row-title">Meu boneco <span class="st-sub" style="font-weight:600;font-size:12px;">· opcional</span></div>
            <div class="st-sub" style="font-size:13px;">Um personagem que fica mais forte a cada treino.</div>
        </div>
        <button type="submit" class="st-btn st-btn-v" style="width:auto;padding:9px 14px;font-size:13px;white-space:nowrap;">Ativar</button>
    </form>
@else
@php
    $bn = \App\Support\Boneco::stats($bnMe);
    $bnGender = \App\Support\Boneco::bonecoGender($bnMe);
@endphp
<style>
    .bn-card { display: flex; align-items: center; gap: 12px; background: linear-gradient(135deg, #f3efff, #fff); border-color: #e4dcff; text-decoration: none; color: inherit; }
    .bn-card .bn-mini { width: 72px; height: 104px; flex-shrink: 0; background: radial-gradient(70% 30% at 50% 92%, rgba(168,85,247,.35), transparent 70%), linear-gradient(180deg, #1b1424, #3a2a3c); border-radius: 14px; border: 1px solid #2a1f33; overflow: hidden; display: grid; place-items: center; font-size: 34px; pointer-events: none; }
    .bn-card .bn-mini.tired { filter: saturate(.5); }
    .bn-card .bn-mini.img { background: #34273c; position: relative; }
    .bn-card .bn-mini.img.tired { filter: none; }
</style>
<a href="{{ route('student.boneco') }}" class="st-card bn-card">
    <div class="bn-mini {{ $bn['tired'] ? 'tired' : '' }} {{ \App\Support\Boneco::STYLE === 'img' ? 'img' : '' }}" id="bn-mini">@if(! $bnGender)🧍@endif</div>
    <div style="flex:1;min-width:0;">
        <div class="st-row-title">Meu boneco @if($bnGender)· Nível {{ $bn['level'] }}@endif</div>
        <div class="st-sub" style="font-size:13px;">
            @if(! $bnGender)
                Escolha seu boneco e veja ele evoluir com seus treinos
            @elseif($bn['tired'])
                Ele está cansado. Finalize um treino para ele voltar!
            @else
                {{ $bn['stage_name'] }} · {{ $bn['xp'] }} XP
            @endif
        </div>
        @if($bnGender)
            <div class="st-bar" style="margin-top:7px;"><div style="width: {{ $bn['level_pct'] }}%"></div></div>
        @endif
    </div>
    {!! \App\Support\StIcon::svg('chevron-right', 'st-chev') !!}
</a>
@if($bnGender)
    @vite(\App\Support\Boneco::viewerScript())
    <script type="module">
        window.ApexBoneco.mountBoneco(document.getElementById('bn-mini'), {
            gender: @json($bnGender), stage: {{ (int) $bn['stage'] }}, tired: {{ $bn['tired'] ? 'true' : 'false' }},
            look: @json((object) \App\Support\Boneco::look($bnMe)), interactive: false, autoRotate: true,
            fat: @json(\App\Support\Boneco::body($bnMe, $bnGender)['now']['fat'] ?? null) ?? undefined,
        }).catch(() => { document.getElementById("bn-mini").textContent = "🧍"; });
    </script>
@endif
@endif
