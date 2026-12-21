{{--
    Aba "Financeiro" do aluno: cobranças e recebimentos (o caixa). Receber ou estornar pelos 3 pontinhos.
    Excluir uma venda não tira dinheiro do caixa; só o estorno tira. Espera $student, $planPayments.
--}}
@php
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $finMethods = ['pix' => 'Pix', 'cartao' => 'Cartão', 'dinheiro' => 'Dinheiro', 'outro' => 'Outro'];
    $finToday = today();
    $finReceived = (float) $planPayments->where('status', 'paid')->sum('amount');
    $finOpen = (float) $planPayments->whereIn('status', ['pending', 'overdue'])->sum('amount');
    $finLate = (float) $planPayments->filter(fn ($p) => in_array($p->status, ['pending', 'overdue'], true) && $p->due_date->lt($finToday))->sum('amount');
    $finMarkUrl = route('personal.financial.payments.mark-paid', '__ID__');
    $finRevUrl = route('personal.financial.payments.reverse', '__ID__');
@endphp
<style>
    .fn { color: #14141c; display: flex; flex-direction: column; gap: 16px; }
    .fn-kpis { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
    .fn-kpi { background: #fff; border: 1px solid #ececf3; border-radius: 18px; padding: 16px 18px; box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); }
    .fn-kpi small { font-size: 11.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #6b6b80; }
    .fn-kpi b { display: block; font-size: 24px; font-weight: 800; margin-top: 4px; letter-spacing: -.02em; }
    .fn-card { background: #fff; border: 1px solid #ececf3; border-radius: 20px; padding: 8px 22px; box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); }
    .fn-head, .fn-row { display: grid; grid-template-columns: minmax(0, 2fr) 1fr 1fr 1fr 96px 170px 40px; gap: 12px; align-items: center; }
    .fn-head { padding: 12px 0; border-bottom: 1px solid #f1f1f6; font-size: 11.5px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; color: #9a9ab0; }
    .fn-row { padding: 13px 0; border-bottom: 1px solid #f1f1f6; font-size: 13.5px; }
    .fn-row:last-child { border-bottom: 0; }
    .fn-row b { font-weight: 800; }
    .fn-what b { display: block; font-size: 14px; }
    .fn-what small { display: block; font-size: 12px; color: #6b6b80; }
    .fn-muted { color: #9a9ab0; }
    .fn-st { font-size: 11.5px; font-weight: 800; padding: 3px 10px; border-radius: 99px; white-space: nowrap; justify-self: start; }
    .fn-st.paid { background: #ecfdf5; color: #047857; }
    .fn-st.late { background: #fff1f2; color: #be123c; }
    .fn-st.open { background: #fffbeb; color: #b45309; }
    .fn-dots { position: relative; justify-self: end; }
    .fn-dots > button { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; color: #6b6b80; }
    .fn-dots > button:hover { background: #f3f3f8; color: #14141c; }
    .fn-menu { position: absolute; right: 0; top: 38px; z-index: 20; min-width: 160px; background: #fff; border: 1px solid #ececf3; border-radius: 12px; padding: 6px; box-shadow: 0 16px 40px -12px rgba(20,20,40,.3); }
    .fn-menu button { display: block; width: 100%; text-align: left; padding: 9px 12px; border-radius: 8px; font-size: 13.5px; font-weight: 700; color: #3b3b4f; }
    .fn-menu button:hover { background: #f5f3ff; }
    .fn-menu button.rev { color: #9a3412; }
    .fn-menu button.rev:hover { background: #fff7ed; }
    .fn-empty { font-size: 13.5px; color: #6b6b80; padding: 18px 0; }
    .fn-modal { position: fixed; inset: 0; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(20,20,40,.45); }
    .fn-box { width: 100%; max-width: 440px; background: #fff; border-radius: 22px; padding: 22px; box-shadow: 0 30px 80px -20px rgba(20,20,40,.45); color: #14141c; }
    .fn-box h3 { font-size: 18px; font-weight: 800; }
    .fn-sub { font-size: 13.5px; color: #6b6b80; margin: 3px 0 16px; }
    .fn-lbl { display: block; font-size: 12.5px; font-weight: 700; color: #4b4b63; margin: 14px 0 6px; }
    .fn-opts { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
    .fn-opts button { padding: 10px 6px; border: 1px solid #ececf3; border-radius: 12px; font-size: 13.5px; font-weight: 700; color: #4b4b63; background: #fff; }
    .fn-opts button.on { border-color: #8b5cf6; background: #f5f3ff; color: #5b21b6; box-shadow: 0 0 0 2px rgba(139,92,246,.12); }
    .fn-disc { display: flex; gap: 8px; }
    .fn-disc .fn-opts { flex-shrink: 0; grid-template-columns: repeat(2, 48px); }
    .fn-in { width: 100%; border: 1px solid #e2e2ea; border-radius: 12px; padding: 10px 12px; font-size: 14px; }
    .fn-total { margin-top: 16px; padding: 12px 14px; border-radius: 14px; background: linear-gradient(135deg, #ecfeff, #f5f3ff); border: 1px solid #e4dcfd; font-size: 14px; display: flex; justify-content: space-between; align-items: center; }
    .fn-total b { font-size: 18px; font-weight: 800; }
    .fn-foot { display: flex; justify-content: flex-end; gap: 8px; margin-top: 20px; }
    .fn-btn { padding: 10px 16px; border-radius: 12px; font-size: 14px; font-weight: 700; border: 1px solid #ececf3; color: #3b3b4f; background: #fff; }
    .fn-btn.pri { border: 0; color: #fff; background: linear-gradient(135deg, #22d3ee, #a855f7); }
    .fn-btn.warn { color: #9a3412; border-color: #fed7aa; }
    @media (max-width: 800px) {
        .fn-kpis { grid-template-columns: 1fr; }
        .fn-head { display: none; }
        .fn-row { grid-template-columns: minmax(0, 1fr) auto 34px; row-gap: 8px; }
        .fn-row .fn-col { display: none; }
        .fn-row > b { justify-self: end; }
        .fn-row .fn-dots { grid-column: 3; grid-row: 1; }
        .fn-row .fn-st { grid-column: 1; grid-row: 2; }
        .fn-row .pay-how { grid-column: 2 / 4; grid-row: 2; justify-self: end; }
    }
</style>

<div class="fn" x-data="{
        pay: null, method: 'pix', dType: 'value', dVal: '', rev: null,
        brl(v) { return 'R$ ' + (Number(v) || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
        get disc() { const d = parseFloat(String(this.dVal).replace(',', '.')) || 0; if (!this.pay) return 0; return this.dType === 'percent' ? Math.min(d, 100) / 100 * this.pay.amount : Math.min(d, this.pay.amount); },
    }" @keydown.escape.window="pay = null; rev = null">

    <div class="fn-kpis">
        <div class="fn-kpi"><small>Recebido</small><b style="color:#047857">{{ $brl($finReceived) }}</b></div>
        <div class="fn-kpi"><small>Em aberto</small><b>{{ $brl($finOpen) }}</b></div>
        <div class="fn-kpi"><small>Vencido</small><b style="color:{{ $finLate > 0 ? '#e11d48' : '#14141c' }}">{{ $brl($finLate) }}</b></div>
    </div>

    <div class="fn-card">
        @if($planPayments->isEmpty())
            <p class="fn-empty">Nenhuma cobrança ou recebimento deste aluno ainda.</p>
        @else
            <div class="fn-head"><span>Lançamento</span><span class="fn-col">Vencimento</span><span class="fn-col">Recebido em</span><span>Valor</span><span>Situação</span><span>Forma de pagamento</span><span></span></div>
            @foreach($planPayments as $fp)
                @php
                    $fWhat = $fp->studentPlan?->financialPlan?->name ?? ($fp->notes ?: 'Mensalidade');
                    $fOpen = in_array($fp->status, ['pending', 'overdue'], true);
                    $fLate = $fOpen && $fp->due_date->lt($finToday);
                    [$fCls, $fLbl] = $fp->status === 'paid' ? ['paid', 'Recebido'] : ($fLate ? ['late', 'Vencido'] : ['open', 'A vencer']);
                @endphp
                <div class="fn-row">
                    <div class="fn-what"><b>{{ $fWhat }}</b><small>{{ $fp->student_plan_id ? 'Mensalidade' : ($fp->notes ? ($fp->service_id ? 'Serviço avulso' : 'Lançamento avulso') : 'Contrato encerrado') }}</small></div>
                    <span class="fn-col">{{ $fp->due_date->format('d/m/Y') }}</span>
                    <span class="fn-col {{ $fp->paid_at ? '' : 'fn-muted' }}">{{ $fp->paid_at?->format('d/m/Y') ?? '—' }}</span>
                    <b>{{ $brl($fp->amount) }}</b>
                    <span class="fn-st {{ $fCls }}">{{ $fLbl }}</span>
                    @include('personal.students._pay_how', ['p' => $fp])
                    <div class="fn-dots" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = !open" aria-label="Mais opções">
                            <svg width="18" height="18" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>
                        </button>
                        <div class="fn-menu" x-show="open" x-cloak x-transition.opacity>
                            @if($fp->status === 'paid')
                                <button type="button" class="rev" @click="open = false; rev = @js(['id' => $fp->id, 'what' => $fWhat . ' · ' . $brl($fp->amount)])">Estornar</button>
                            @else
                                <button type="button" @click="open = false; pay = @js(['id' => $fp->id, 'amount' => (float) $fp->amount, 'what' => $fWhat . ' · ' . ($fLate ? 'venceu ' : 'vence ') . $fp->due_date->format('d/m')]); method = 'pix'; dType = 'value'; dVal = ''">Receber</button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        @endif
    </div>

    {{-- Receber --}}
    <template x-teleport="body">
        <div class="fn-modal" x-show="pay" x-cloak x-transition.opacity @click.self="pay = null">
            <form class="fn-box" method="POST" :action="pay ? @js($finMarkUrl).replace('__ID__', pay.id) : '#'">
                @csrf @method('PATCH')
                <input type="hidden" name="payment_method" :value="method">
                <input type="hidden" name="discount_type" :value="dType">
                <h3>Receber</h3>
                <p class="fn-sub">{{ $student->name }} · <span x-text="pay && pay.what"></span></p>
                <span class="fn-lbl" style="margin-top:0">Como pagou?</span>
                <div class="fn-opts">
                    @foreach($finMethods as $k => $label)
                        <button type="button" :class="method === '{{ $k }}' && 'on'" @click="method = '{{ $k }}'">{{ $label }}</button>
                    @endforeach
                </div>
                <span class="fn-lbl">Desconto <span style="font-weight:500;color:#9a9ab0">(opcional)</span></span>
                <div class="fn-disc">
                    <div class="fn-opts">
                        <button type="button" :class="dType === 'value' && 'on'" @click="dType = 'value'">R$</button>
                        <button type="button" :class="dType === 'percent' && 'on'" @click="dType = 'percent'">%</button>
                    </div>
                    <input type="text" inputmode="decimal" name="discount_value" x-model="dVal" class="fn-in" placeholder="0">
                </div>
                <div class="fn-total"><span>Valor recebido</span><b x-text="brl(pay ? Math.max(0, pay.amount - disc) : 0)"></b></div>
                <div class="fn-foot">
                    <button type="button" class="fn-btn" @click="pay = null">Voltar</button>
                    <button type="submit" class="fn-btn pri">Confirmar recebimento</button>
                </div>
            </form>
        </div>
    </template>

    {{-- Estornar --}}
    <template x-teleport="body">
        <div class="fn-modal" x-show="rev" x-cloak x-transition.opacity @click.self="rev = null">
            <form class="fn-box" method="POST" :action="rev ? @js($finRevUrl).replace('__ID__', rev.id) : '#'">
                @csrf @method('PATCH')
                <h3>Estornar recebimento?</h3>
                <p class="fn-sub" x-text="rev && rev.what"></p>
                <p style="font-size:13.5px;color:#3b3b4f;line-height:1.5">Use quando marcou como recebido por engano. O valor <b>sai do caixa do mês</b> e a cobrança volta a ficar em aberto.</p>
                <div class="fn-foot">
                    <button type="button" class="fn-btn" @click="rev = null">Voltar</button>
                    <button type="submit" class="fn-btn warn">Estornar</button>
                </div>
            </form>
        </div>
    </template>
</div>
