{{-- Treino travado por mensalidade em aberto: o treino aparece embaçado, com o cadeado e o botão de pagar. --}}
@php $pName = \App\Support\StudentContext::firstName($access['personal'] ?? null); @endphp
<style>
    .lk { position: relative; border-radius: 22px; overflow: hidden; background: #7c3aed; color: #fff; }
    .lk-blur { padding: 18px; filter: blur(5px); opacity: .55; pointer-events: none; user-select: none; }
    .lk-blur i { display: block; height: 12px; border-radius: 6px; background: rgba(255, 255, 255, .55); margin-top: 10px; }
    .lk-in { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 18px; gap: 6px; background: linear-gradient(180deg, rgba(76, 29, 149, .25), rgba(46, 16, 101, .75)); }
    .lk-ic { width: 52px; height: 52px; border-radius: 50%; background: rgba(255, 255, 255, .18); display: grid; place-items: center; font-size: 24px; }
    .lk-in b { font-size: 18px; font-weight: 900; }
    .lk-in span { font-size: 13.5px; opacity: .9; line-height: 1.45; max-width: 300px; }
    .lk-in .st-btn { margin-top: 8px; width: auto; padding: 12px 22px; background: #fff !important; color: #6d28d9 !important; }
</style>
<div class="lk">
    <div class="lk-blur" aria-hidden="true">
        <div style="font-size:12px;font-weight:700;letter-spacing:.06em;">TREINO DE HOJE</div>
        <div style="font-size:22px;font-weight:900;margin-top:6px;">Seu próximo treino</div>
        <i style="width:70%"></i><i style="width:55%"></i><i style="width:80%"></i><i style="width:40%"></i>
        <div style="height:48px;border-radius:14px;background:#fff;margin-top:16px;"></div>
    </div>
    <div class="lk-in">
        <div class="lk-ic">🔒</div>
        <b>Seu treino está esperando por você</b>
        @if($access['ended'])
            <span>Seu plano com {{ $pName }} terminou dia {{ $access['due']->format('d/m') }}. Contrate de novo para liberar o treino e a dieta.</span>
        @else
            <span>A mensalidade com {{ $pName }} venceu dia {{ $access['due']->format('d/m') }}. Renove para liberar o treino e a dieta.</span>
        @endif
        @include('student._pay', ['access' => $access, 'banner' => false])
    </div>
</div>
