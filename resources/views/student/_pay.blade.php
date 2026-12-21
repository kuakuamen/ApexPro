{{--
    Mensalidade no app do aluno: faixa de aviso (vence em breve / hoje / venceu) e a janela "Pagar agora".
    Sem "já paguei": o aluno paga e o personal libera ao dar baixa no Financeiro.
    Uso: @include('student._pay', ['access' => $access, 'banner' => true])
--}}
@php
    $a = $access;
    $pName = \App\Support\StudentContext::firstName($a['personal'] ?? null) ?: 'seu personal';
    $pix = $a['personal']?->pix_key;
    $brl = 'R$ ' . number_format($a['amount'], 2, ',', '.');
    $dueTxt = $a['due']->format('d/m');
    $askPix = \App\Support\StudentContext::whatsappUrl($a['personal'] ?? null, 'Oi! Me passa a chave Pix para pagar a mensalidade?');
    $banner = $banner ?? true;
    $appPay = $a['personal'] && \App\Support\CardSubscriptions::visibleTo($a['personal']) && app(\App\Services\ApexPay\PaymentGateway::class)->accepts($a['personal']->id);
    [$tone, $title, $sub] = match ($a['state']) {
        'soon'   => ['v', 'Sua mensalidade vence dia ' . $dueTxt, 'Pague até lá para seu treino continuar liberado 💪'],
        'today'  => ['o', 'Sua mensalidade vence hoje', 'Pague hoje para seu treino continuar liberado amanhã.'],
        'late'   => ['r', 'Sua mensalidade venceu dia ' . $dueTxt, 'Pague para seu treino e sua dieta não serem travados.'],
        default  => ['r', 'Seu treino e sua dieta estão travados', 'Renove a mensalidade para liberar.'],
    };
@endphp
@if($a['ended'] ?? false)
    {{-- O plano terminou: não existe mensalidade para pagar, só falar com o personal. --}}
    @php $askNew = \App\Support\StudentContext::whatsappUrl($a['personal'] ?? null, 'Oi! Meu plano terminou e quero continuar. Como faço?'); @endphp
    @if($banner)
        <div class="st-card">
            <div class="st-row-title">Seu plano terminou dia {{ $dueTxt }}</div>
            <div class="st-row-sub" style="margin-top:4px;">Fale com {{ $pName }} para contratar de novo.</div>
        </div>
    @endif
    @if($askNew)<a href="{{ $askNew }}" target="_blank" rel="noopener" class="st-btn" style="background:#16a34a;color:#fff;">Falar com {{ $pName }}</a>@endif
@else
<style>
    .pay-bn { display: flex; align-items: center; gap: 12px; border-radius: 18px; padding: 12px 12px 12px 14px; border: 1px solid; }
    .pay-bn.v { background: #f5f3ff; border-color: #ddd6fe; }
    .pay-bn.o { background: #fff7ed; border-color: #fed7aa; }
    .pay-bn.r { background: #fff1f2; border-color: #fecdd3; }
    .pay-bn b { display: block; font-size: 14px; color: #14141c; }
    .pay-bn span { display: block; font-size: 12.5px; color: #55556a; margin-top: 2px; }
    .pay-bn button { flex-shrink: 0; border: 0; border-radius: 12px; padding: 10px 14px; font-size: 13.5px; font-weight: 800; color: #fff; background: #7c3aed; cursor: pointer; }
    .pay-bn.o button { background: #ea580c; }
    .pay-bn.r button { background: #e11d48; }
    body.pay-open .apexpro-install-banner { display: none !important; }
    .pay-ov { position: fixed; inset: 0; z-index: 2147483000; background: rgba(11, 11, 18, .55); display: flex; align-items: flex-end; justify-content: center; }
    .pay-sh { text-align: left; width: 100%; max-width: 480px; background: #fff; border-radius: 24px 24px 0 0; padding: 22px 20px calc(22px + env(safe-area-inset-bottom)); }
    @media (min-width: 768px) { .pay-ov { align-items: center; } .pay-sh { border-radius: 24px; } }
    .pay-sh h3 { font-size: 19px; font-weight: 900; color: #0b0b12; }
    .pay-amt { font-size: 30px; font-weight: 900; color: #7c3aed; margin: 6px 0 2px; }
    .pay-key { display: flex; align-items: center; gap: 8px; margin-top: 14px; background: #f7f7fb; border: 1px solid #ececf3; border-radius: 14px; padding: 12px; }
    .pay-key code { flex: 1; min-width: 0; font-size: 14px; font-weight: 700; color: #14141c; word-break: break-all; font-family: inherit; }
    .pay-ok { margin-top: 14px; display: flex; gap: 10px; align-items: flex-start; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; border-radius: 14px; padding: 12px; font-size: 14px; font-weight: 600; line-height: 1.45; }
</style>
<div x-data="{ open: false, copied: false, copy(t) { navigator.clipboard?.writeText(t); this.copied = true; } }" x-effect="document.body.classList.toggle('pay-open', open)">
    @if($banner)
        <div class="pay-bn {{ $tone }}">
            <div style="flex:1;min-width:0;"><b>{{ $title }}</b><span>{{ $sub }}</span></div>
            <button type="button" @click="open = true">Pagar agora</button>
        </div>
    @else
        <button type="button" class="st-btn st-btn-w" style="background:#7c3aed;color:#fff;" @click="open = true">Pagar agora</button>
    @endif

    <div class="pay-ov" x-show="open" x-cloak x-transition.opacity @click.self="open = false" @keydown.escape.window="open = false">
        <div class="pay-sh">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
                <div>
                    <h3>Mensalidade com {{ $pName }}</h3>
                    <div style="font-size:13px;color:#77728a;margin-top:2px;">{{ $a['state'] === 'locked' || $a['state'] === 'late' ? 'Venceu dia ' . $dueTxt : 'Vence dia ' . $dueTxt }}</div>
                </div>
                <button type="button" @click="open = false" aria-label="Fechar" style="width:34px;height:34px;border-radius:10px;border:0;background:#f3f3f8;color:#55556a;font-size:18px;">×</button>
            </div>
            <div class="pay-amt">{{ $brl }}</div>

            @if($appPay)
                <a href="{{ route('student.financial') }}#pagar" @click="open = false" class="st-btn" style="margin:12px 0;background:#7c3aed;color:#fff;">Pagar pelo app (cartão ou Pix)</a>
                <div style="font-size:13px;color:#77728a;">Ou pague direto:</div>
            @endif
            @if($pix)
                <div style="font-size:13.5px;color:#55556a;margin-top:6px;">Pague no Pix com a chave de {{ $pName }}:</div>
                <div class="pay-key">
                    <code>{{ $pix }}</code>
                    <button type="button" @click="copy(@js($pix))" style="flex-shrink:0;border:0;border-radius:10px;padding:9px 12px;font-size:13px;font-weight:800;color:#fff;background:#7c3aed;"
                            x-text="copied ? 'Copiado ✓' : 'Copiar'"></button>
                </div>
                <div class="pay-ok" x-show="copied" x-cloak>
                    <span>✅</span>
                    <span>
                        @if($a['state'] === 'locked')
                            Depois de pagar, em breve seu treino será liberado por {{ $pName }}.
                        @else
                            Depois de pagar, {{ $pName }} confirma e seu treino segue liberado.
                        @endif
                    </span>
                </div>
            @else
                <div style="font-size:14px;color:#55556a;margin-top:10px;line-height:1.5;">{{ $pName }} ainda não cadastrou a chave Pix no app. Peça a chave para pagar:</div>
                @if($askPix)
                    <a href="{{ $askPix }}" target="_blank" rel="noopener" class="st-btn" style="margin-top:12px;background:#16a34a;color:#fff;">Pedir a chave Pix no WhatsApp</a>
                @endif
                @if($a['state'] === 'locked')
                    <div style="font-size:13px;color:#77728a;margin-top:10px;">Depois de pagar, em breve seu treino será liberado por {{ $pName }}.</div>
                @endif
            @endif
        </div>
    </div>
</div>
@endif
