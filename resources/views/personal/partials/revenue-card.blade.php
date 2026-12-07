{{-- Faturamento do mês atual na tela inicial. O olhinho esconde os valores (fica salvo neste navegador). --}}
@php
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $r = $revenue;
@endphp
<script>try { if (localStorage.getItem('apx-hide-money') === '1') document.documentElement.classList.add('apx-money-hidden'); } catch (e) {}</script>
<style>
    .rv { border-radius: 18px; background: #fff; border: 1px solid #ececf3; box-shadow: 0 1px 2px rgba(16,16,32,.04), 0 8px 24px rgba(16,16,32,.04); padding: 22px 24px; display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr); gap: 24px; align-items: center; }
    .rv-top { display: flex; align-items: center; gap: 10px; }
    .rv-label { font-size: 12px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #6b6b80; }
    .rv-eye { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; color: #6b6b80; border: 1px solid #ececf3; background: #fafafd; cursor: pointer; transition: color .15s, border-color .15s; }
    .rv-eye:hover { color: #7c3aed; border-color: #d8ccff; }
    .rv-eye svg { width: 18px; height: 18px; }
    .rv-value { margin-top: 8px; font-size: 38px; font-weight: 800; letter-spacing: -.02em; color: #0b0b12; line-height: 1.1; font-variant-numeric: tabular-nums; }
    .rv-sub { margin-top: 4px; font-size: 13px; color: #6b6b80; }
    .rv-bar { margin-top: 14px; height: 8px; border-radius: 99px; background: #f0eff7; overflow: hidden; }
    .rv-fill { height: 100%; border-radius: 99px; background: linear-gradient(90deg, #22d3ee, #7c3aed); }
    .rv-barlbl { margin-top: 6px; font-size: 12.5px; color: #6b6b80; }
    .rv-side { display: flex; flex-direction: column; gap: 10px; }
    .rv-row { display: flex; justify-content: space-between; gap: 12px; font-size: 13.5px; color: #55556a; padding-bottom: 8px; border-bottom: 1px dashed #ececf3; }
    .rv-row b { color: #0b0b12; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .rv-row b.is-late { color: #e11d48; }
    .rv-msg { margin-top: 4px; padding: 12px 14px; border-radius: 12px; background: linear-gradient(135deg, rgba(34,211,238,.08), rgba(124,58,237,.08)); border: 1px solid #ebe5ff; font-size: 13.5px; color: #33334a; line-height: 1.5; }
    .rv-msg strong { display: block; color: #0b0b12; }
    .rv-link { font-size: 13px; font-weight: 700; color: #7c3aed; align-self: flex-end; }
    .rv-up { color: #059669; font-weight: 700; }
    .rv-down { color: #e11d48; font-weight: 700; }
    .apx-m-mask { display: none; letter-spacing: .12em; }
    .apx-money-hidden .apx-m-real { display: none; }
    .apx-money-hidden .apx-m-mask { display: inline; }
    .rv-eye .ic-closed { display: none; }
    .apx-money-hidden .rv-eye .ic-open { display: none; }
    .apx-money-hidden .rv-eye .ic-closed { display: block; }
    @media (max-width: 820px) { .rv { grid-template-columns: 1fr; } .rv-value { font-size: 32px; } }
</style>

<section class="rv" aria-label="Faturamento do mês">
    <div>
        <div class="rv-top">
            <span class="rv-label">Faturamento de {{ $r['month'] }}</span>
            <button type="button" class="rv-eye" id="rv-eye" title="Mostrar ou esconder valores" aria-label="Mostrar ou esconder valores"
                    onclick="(function(){var h=document.documentElement.classList.toggle('apx-money-hidden');try{localStorage.setItem('apx-hide-money',h?'1':'0')}catch(e){}})()">
                <svg class="ic-open" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/><circle cx="12" cy="12" r="3" stroke-width="2"/></svg>
                <svg class="ic-closed" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
            </button>
        </div>
        <p class="rv-value"><span class="apx-m-real">{{ $brl($r['received']) }}</span><span class="apx-m-mask">R$ ••••••</span></p>
        <p class="rv-sub">
            recebidos até hoje
            @if($r['received_count']) · {{ $r['received_count'] }} {{ $r['received_count'] === 1 ? 'pagamento' : 'pagamentos' }} @endif
            @if($r['diff'] !== null)
                · <span class="{{ $r['diff'] >= 0 ? 'rv-up' : 'rv-down' }}">{{ $r['diff'] >= 0 ? '▲' : '▼' }} {{ abs($r['diff']) }}%</span> vs. mês passado
            @endif
        </p>
        @if($r['expected'] > 0)
            <div class="rv-bar"><div class="rv-fill" style="width: {{ $r['pct'] }}%;"></div></div>
            <p class="rv-barlbl">{{ $r['pct'] }}% do previsto para o mês
                (<span class="apx-m-real">{{ $brl($r['expected']) }}</span><span class="apx-m-mask">R$ •••••</span>)</p>
        @endif
    </div>

    <div class="rv-side">
        <div class="rv-msg"><strong>{{ $r['message'][0] }}</strong>{{ $r['message'][1] }}</div>
        <a href="{{ route('personal.financial.dashboard') }}" class="rv-link">Ver financeiro →</a>
    </div>
</section>
