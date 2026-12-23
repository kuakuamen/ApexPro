{{-- Apex Pay no app do aluno: assinar no cartão, pagar no Pix e cancelar. Uso: ['sp' => plano, 'o' => opções (StudentFinancialController::appOptions)] --}}
@php
    use App\Support\StIcon;
    $c = $o['charge'];
    $money = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $cada = ['monthly' => 'por mês', 'quarterly' => 'a cada 3 meses', 'semiannual' => 'a cada 6 meses', 'annual' => 'por ano'][$sp->periodicity] ?? '';
    $hoje = $o['first']?->isToday();
@endphp

@if($c)
    <div class="st-card" x-data="{ ask: false }">
        @if($c->status === 'past_due')
            <div class="st-row-title">Seu cartão não passou</div>
            <div class="st-row-sub" style="margin:4px 0 12px;">A cobrança de {{ $money($c->amount) }} no {{ $c->cardLabel() }} foi recusada. Pague a fatura para seu treino continuar liberado.</div>
            @if($c->invoice_url)<a href="{{ $c->invoice_url }}" target="_blank" rel="noopener" class="st-btn st-btn-v">Pagar a fatura</a>@endif
        @else
            <div class="st-row">
                <span style="color:var(--st-g);">{!! StIcon::svg('check-circle') !!}</span>
                <div style="flex:1;min-width:0;">
                    <div class="st-row-title">Pagamento automático ligado</div>
                    <div class="st-row-sub">{{ $c->cardLabel() }} · {{ $money($c->amount) }} {{ $cada }}</div>
                </div>
            </div>
        @endif
        <button type="button" class="st-btn st-btn-line" style="margin-top:12px;" x-show="!ask" @click="ask = true">Cancelar cobrança automática</button>
        <form method="POST" action="{{ route('student.financial.cancel', $c->id) }}" x-show="ask" x-cloak style="margin-top:12px;">
            @csrf
            <div class="st-row-sub" style="margin-bottom:10px;">Seu cartão não será mais cobrado. Seu plano continua, e você passa a pagar de outro jeito.</div>
            <button type="submit" class="st-btn" style="background:#e11d48;color:#fff;">Sim, cancelar</button>
            <button type="button" class="st-btn st-btn-line" style="margin-top:8px;" @click="ask = false">Voltar</button>
        </form>
    </div>
@elseif($o['card'] || $o['pix'])
    <div class="st-card" id="pagar">
        <div class="st-row-title">Pagar pelo app</div>
        @if($o['changed'])
            <div class="st-row-sub" style="margin-top:4px;color:#b45309;font-weight:600;">Seu plano mudou e a cobrança antiga foi cancelada. Para continuar no cartão, assine de novo com o valor novo.</div>
        @endif
        @if($o['card'])
            <div class="st-row-sub" style="margin:4px 0 12px;">
                No cartão, {{ $money($sp->amount()) }} {{ $cada }}, cobrados sozinhos até você cancelar. Primeira cobrança: {{ $hoje ? 'hoje' : $o['first']->format('d/m/Y') }}.
            </div>
            @if(blank(auth()->user()->address_cep))
                {{-- Aluno cadastrado sem endereço: a página de pagamento do cartão vai pedir --}}
                <div class="st-row-sub" style="margin:-4px 0 12px;color:#b45309;">Para pagar no cartão, vão pedir seu endereço na página de pagamento.</div>
            @endif
            <form method="POST" action="{{ route('student.financial.subscribe', $sp->id) }}" x-data="{ go: false }" @submit="go = true">@csrf
                <button type="submit" class="st-btn st-btn-v" :disabled="go" x-text="go ? 'Abrindo...' : 'Assinar com cartão'">Assinar com cartão</button>
            </form>
        @endif
        @if($o['pix'])
            <form method="POST" action="{{ route('student.financial.pix', $o['pix']->id) }}" x-data="{ go: false }" @submit="go = true" style="margin-top:10px;">@csrf
                <button type="submit" class="st-btn {{ $o['card'] ? 'st-btn-line' : 'st-btn-v' }}" :disabled="go"
                        x-text="go ? 'Abrindo...' : 'Pagar {{ $money($o['pix']->amount) }} no Pix'">Pagar {{ $money($o['pix']->amount) }} no Pix</button>
            </form>
            <div class="st-row-sub" style="margin-top:8px;">O Pix paga só a mensalidade que vence em {{ $o['pix']->due_date->format('d/m/Y') }}.</div>
        @endif
        <div class="st-row-sub" style="margin-top:12px;">Pagamento processado pelo <a href="https://www.asaas.com" target="_blank" rel="noopener" style="font-weight:600;text-decoration:underline;">Asaas</a>. O Apex não guarda os dados do seu cartão.</div>
    </div>
@endif
