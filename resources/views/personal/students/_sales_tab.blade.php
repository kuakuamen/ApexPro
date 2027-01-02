{{--
    Aba "Vendas" do aluno: histórico de contratos (venda = contrato novo). Renovar não gera venda.
    Espera $student, $studentSales, $plans, $currentPlan.
--}}
@php
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $saleFields = ['sale_plan_id', 'sale_price', 'sale_start', 'sale_paid', 'sale_method', 'sale_reason'];
    $saleOpenOnLoad = $errors->hasAny($saleFields);
    $svcFields = ['service_id', 'service_price', 'service_date', 'service_paid', 'service_method'];
    $svcOpenOnLoad = $errors->hasAny($svcFields);
    $svcSold = $planPayments->whereNotNull('service_id');
    $curStatus = $currentPlan ? \App\Support\StudentStatus::resolve($student, collect([$currentPlan])) : null;
    $reasonChips = ['Mudança de contrato', 'Retorno após inatividade', 'Parou de treinar'];
    $plansJs = $plans->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'price' => (float) $p->price])->values();
    $saleMethods = ['pix' => 'Pix', 'cartao' => 'Cartão', 'dinheiro' => 'Dinheiro', 'outro' => 'Outro'];
@endphp
<style>
    .sv { color: #14141c; display: flex; flex-direction: column; gap: 16px; }
    .sv-card { background: #fff; border: 1px solid #ececf3; border-radius: 20px; padding: 20px 22px; box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); }
    .sv-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .sv-top h3 { font-size: 17px; font-weight: 800; }
    .sv-top p { font-size: 13px; color: #6b6b80; margin-top: 2px; }
    .sv-btn { display: inline-flex; align-items: center; gap: 7px; padding: 10px 16px; border-radius: 12px; font-size: 14px; font-weight: 700; border: 1px solid #ececf3; color: #3b3b4f; background: #fff; white-space: nowrap; }
    .sv-btn.pri { border: 0; color: #fff; background: linear-gradient(135deg, #22d3ee, #a855f7); box-shadow: 0 8px 20px -10px rgba(139,92,246,.6); }
    .sv-btn.danger { color: #be123c; border-color: #fecdd3; }
    .sv-list { margin-top: 14px; display: flex; flex-direction: column; }
    .sv-head, .sv-row { display: grid; grid-template-columns: 42px minmax(0, 1fr) 190px 170px 34px; align-items: center; gap: 14px; }
    .sv-head { padding: 10px 0; font-size: 11.5px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; color: #9a9ab0; }
    .sv-row { padding: 14px 0; border-top: 1px solid #f1f1f6; }
    .sv-ico { width: 42px; height: 42px; border-radius: 12px; flex-shrink: 0; display: grid; place-items: center; background: #f5f3ff; color: #6d28d9; }
    .sv-row.off .sv-ico { background: #f3f3f8; color: #9a9ab0; }
    .sv-info { flex: 1; min-width: 0; }
    .sv-info b { display: block; font-size: 15px; font-weight: 800; }
    .sv-info small { display: block; font-size: 12.5px; color: #6b6b80; margin-top: 2px; }
    .sv-chip { justify-self: start; font-size: 11.5px; font-weight: 800; padding: 3px 10px; border-radius: 99px; white-space: nowrap; }
    .sv-chip.on { background: #ecfdf5; color: #047857; }
    .sv-chip.off { background: #f1f1f6; color: #6b6b80; }
    .sv-chip.warn { background: #fff1f2; color: #be123c; }
    .sv-dots { position: relative; }
    .sv-dots > button { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; color: #6b6b80; }
    .sv-dots > button:hover { background: #f3f3f8; color: #14141c; }
    .sv-menu { position: absolute; right: 0; top: 38px; z-index: 20; min-width: 170px; background: #fff; border: 1px solid #ececf3; border-radius: 12px; padding: 6px; box-shadow: 0 16px 40px -12px rgba(20,20,40,.3); }
    .sv-menu button { display: block; width: 100%; text-align: left; padding: 9px 12px; border-radius: 8px; font-size: 13.5px; font-weight: 700; color: #be123c; }
    .sv-menu button:hover { background: #fff1f2; }
    .sv-menu button.rev { color: #9a3412; }
    .sv-menu button.rev:hover { background: #fff7ed; }
    .sv-empty { font-size: 13.5px; color: #6b6b80; padding: 18px 0 4px; }
    .sv-modal { position: fixed; inset: 0; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(20,20,40,.45); }
    .sv-box { width: 100%; max-width: 500px; background: #fff; border-radius: 22px; padding: 22px; box-shadow: 0 30px 80px -20px rgba(20,20,40,.45); max-height: 92vh; overflow-y: auto; color: #14141c; }
    .sv-box h3 { font-size: 18px; font-weight: 800; }
    .sv-sub { font-size: 13.5px; color: #6b6b80; margin: 3px 0 14px; }
    .sv-lbl { display: block; font-size: 12.5px; font-weight: 700; color: #4b4b63; margin: 14px 0 6px; }
    .sv-in { width: 100%; border: 1px solid #e2e2ea; border-radius: 12px; padding: 10px 12px; font-size: 14px; background: #fff; color: #14141c; }
    .sv-in:focus { outline: none; border-color: #c4b5fd; box-shadow: 0 0 0 3px rgba(139, 92, 246, .12); }
    .sv-opts { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
    .sv-opts.two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .sv-opts button { padding: 10px 6px; border: 1px solid #ececf3; border-radius: 12px; font-size: 13.5px; font-weight: 700; color: #4b4b63; background: #fff; }
    .sv-opts button.on { border-color: #8b5cf6; background: #f5f3ff; color: #5b21b6; box-shadow: 0 0 0 2px rgba(139,92,246,.12); }
    .sv-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px; }
    .sv-chips button { padding: 6px 11px; border-radius: 99px; border: 1px solid #ececf3; font-size: 12.5px; font-weight: 600; color: #4b4b63; background: #fff; }
    .sv-chips button.on { border-color: #8b5cf6; background: #f5f3ff; color: #5b21b6; }
    .sv-warn { margin-top: 4px; padding: 12px 14px; border-radius: 14px; background: #fffbeb; border: 1px solid #fde68a; font-size: 13px; color: #92400e; line-height: 1.45; }
    .sv-err { margin-bottom: 12px; padding: 10px 12px; border-radius: 12px; background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; font-size: 13px; }
    .sv-foot { display: flex; justify-content: flex-end; gap: 8px; margin-top: 20px; }
    @media (max-width: 800px) {
        .sv-head { display: none; }
        .sv-row { grid-template-columns: 42px minmax(0, 1fr) auto 34px; gap: 8px 12px; }
        .sv-row .sv-ico { grid-row: 1; }
        .sv-row .sv-info { grid-column: 2 / 4; grid-row: 1; }
        .sv-row .sv-dots { grid-column: 4; grid-row: 1; }
        .sv-row .sv-chip { grid-column: 2; grid-row: 2; }
        .sv-row .pay-how { grid-column: 3 / 5; grid-row: 2; justify-self: end; }
    }
</style>

<div class="sv" x-data="{
        novo: @js($saleOpenOnLoad),
        sending: false,
        srv: @js($svcOpenOnLoad),
        sId: @js(old('service_id') ? (int) old('service_id') : null),
        sPrice: @js(old('service_price', '')),
        svcPrices: @js($services->mapWithKeys(fn ($sv) => [$sv->id => number_format((float) $sv->price, 2, ',', '')])->all() ?: (object) []),
        pickService() { this.sPrice = this.svcPrices[this.sId] ?? ''; },
        sPaid: @js(old('service_paid') ?? ''),
        sMethod: @js(old('service_method') ?: 'pix'),
        del: null,
        act: null,
        plans: @js($plansJs),
        planId: @js(old('sale_plan_id') ? (int) old('sale_plan_id') : null),
        price: @js(old('sale_price', '')),
        paid: @js(old('sale_paid') ?? ''),
        method: @js(old('sale_method') ?: 'pix'),
        reason: @js(old('sale_reason', '')),
        pickPlan() { const p = this.plans.find(x => x.id === this.planId); if (p) this.price = p.price.toLocaleString('pt-BR', { minimumFractionDigits: 2 }); },
    }" @keydown.escape.window="novo = false; srv = false; del = null; act = null" @pageshow.window="sending = false">

    <div class="sv-card">
        <div class="sv-top">
            <div>
                <h3>Vendas</h3>
                <p>Cada contrato novo é uma venda. Para renovar um aluno bloqueado, receba a mensalidade no Financeiro.</p>
            </div>
            <button type="button" class="sv-btn" style="margin-left:auto" @click="srv = true">Lançar serviço</button>
            <button type="button" class="sv-btn pri" @click="novo = true">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M12 5v14m-7-7h14"/></svg>
                Nova venda
            </button>
        </div>

        <div class="sv-list">
            @if($studentSales->isNotEmpty())
                <div class="sv-head"><span></span><span>Venda</span><span>Situação</span><span>Forma de pagamento</span><span></span></div>
            @endif
            @forelse($studentSales as $sale)
                <div class="sv-row {{ $sale->isCurrent() ? '' : 'off' }}">
                    <div class="sv-ico"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l2 2 4-4M7 3h10a2 2 0 012 2v16l-3-2-2 2-2-2-2 2-2-2-3 2V5a2 2 0 012-2z"/></svg></div>
                    <div class="sv-info">
                        <b>{{ $sale->plan_name }} · {{ $brl($sale->amount) }}</b>
                        <small>Vendido em {{ $sale->sold_at->format('d/m/Y') }}@if($sale->ended_at) · encerrado em {{ $sale->ended_at->format('d/m/Y') }}@endif @if($sale->end_reason)· {{ $sale->end_reason }}@endif</small>
                    </div>
                    @if($sale->isCurrent())
                        <span class="sv-chip {{ $curStatus && $curStatus['status'] !== 'ativo' ? 'warn' : 'on' }}">Contrato atual{{ $curStatus && $curStatus['status'] !== 'ativo' ? ' · ' . $curStatus['label'] : '' }}</span>
                    @else
                        <span class="sv-chip off">Encerrado</span>
                    @endif
                    @include('personal.students._pay_how', ['p' => $sale->lastPayment($planPayments)])
                    <div class="sv-dots" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = !open" aria-label="Mais opções">
                            <svg width="18" height="18" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>
                        </button>
                        <div class="sv-menu" x-show="open" x-cloak x-transition.opacity>
                            <button type="button" @click="open = false; del = @js(['url' => route('personal.students.sales.destroy', [$student, $sale]), 'name' => $sale->plan_name . ' · ' . $sale->sold_at->format('d/m/Y'), 'current' => $sale->isCurrent(), 'back' => $sale->canReopenPrevious(), 'off' => $sale->isCurrent() && ! $sale->canReopenPrevious() && $curStatus && $curStatus['status'] === 'inativo'])">Excluir venda</button>
                        </div>
                    </div>
                </div>
            @empty
                <p class="sv-empty">Nenhuma venda lançada para este aluno ainda.</p>
            @endforelse
        </div>
    </div>

    @if($svcSold->isNotEmpty())
        <div class="sv-card">
            <div class="sv-top"><div><h3>Serviços avulsos</h3><p>Pagos uma vez, fora do plano.</p></div></div>
            <div class="sv-list">
                @foreach($svcSold as $sp)
                    <div class="sv-row">
                        <div class="sv-ico"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg></div>
                        <div class="sv-info"><b>{{ $sp->notes }} · {{ $brl($sp->amount) }}</b><small>{{ $sp->due_date->format('d/m/Y') }}</small></div>
                        <span class="sv-chip {{ $sp->status === 'paid' ? 'on' : 'warn' }}">{{ $sp->status === 'paid' ? 'Recebido' : 'Em aberto' }}</span>
                        @include('personal.students._pay_how', ['p' => $sp])
                        @php $svcAct = ['name' => $sp->notes . ' · ' . $brl($sp->amount) . ' · ' . $sp->due_date->format('d/m/Y'), 'paid' => $sp->status === 'paid', 'app' => $sp->viaApexPay()]; @endphp
                        <div class="sv-dots" x-data="{ open: false }" @click.outside="open = false">
                            <button type="button" @click="open = !open" aria-label="Mais opções">
                                <svg width="18" height="18" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>
                            </button>
                            <div class="sv-menu" x-show="open" x-cloak x-transition.opacity>
                                @if($sp->status === 'paid')
                                    <button type="button" class="rev" @click="open = false; act = @js($svcAct + ['kind' => 'rev', 'url' => route('personal.financial.payments.reverse', $sp)])">Estornar</button>
                                @endif
                                <button type="button" @click="open = false; act = @js($svcAct + ['kind' => 'del', 'url' => route('personal.students.services.destroy', [$student, $sp])])">Excluir serviço</button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Lançar serviço avulso --}}
    <template x-teleport="body">
        <div class="sv-modal" x-show="srv" x-cloak x-transition.opacity @click.self="srv = false">
            <form class="sv-box" method="POST" action="{{ route('personal.students.services.store', $student) }}">
                @csrf
                <input type="hidden" name="service_paid" :value="sPaid">
                <input type="hidden" name="service_method" :value="sPaid === '1' ? sMethod : ''">
                <h3>Lançar serviço</h3>
                <p class="sv-sub">{{ $student->name }}. É um pagamento só e não mexe no plano dele.</p>
                @if($svcOpenOnLoad)
                    <div class="sv-err">@foreach(collect($svcFields)->flatMap(fn ($f) => $errors->get($f)) as $e)<div>{{ $e }}</div>@endforeach</div>
                @endif
                @if($services->isEmpty())
                    <p class="sv-empty" style="padding:0">Você ainda não criou nenhum serviço. <a href="{{ route('personal.financial.services') }}" style="color:#6d28d9;font-weight:700">Criar serviço</a></p>
                @else
                    <label class="sv-lbl" for="svc-id">Qual serviço?</label>
                    <select id="svc-id" name="service_id" class="sv-in" x-model.number="sId" @change="pickService()">
                        <option value="">Escolha o serviço…</option>
                        @foreach($services as $sv)
                            <option value="{{ $sv->id }}" @selected((int) old('service_id') === $sv->id)>{{ $sv->name }} · {{ $brl($sv->price) }}</option>
                        @endforeach
                    </select>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div><label class="sv-lbl" for="svc-price">Valor</label><input id="svc-price" type="text" name="service_price" x-model="sPrice" inputmode="decimal" class="sv-in" placeholder="0,00"></div>
                        <div><label class="sv-lbl">Data</label><input type="date" name="service_date" value="{{ old('service_date', now()->toDateString()) }}" class="sv-in"></div>
                    </div>
                    <span class="sv-lbl">Já recebeu?</span>
                    <div class="sv-opts two">
                        <button type="button" :class="sPaid === '1' && 'on'" @click="sPaid = '1'">Sim, recebi</button>
                        <button type="button" :class="sPaid === '0' && 'on'" @click="sPaid = '0'">Não, vai pagar</button>
                    </div>
                    <div class="sv-opts" style="margin-top:8px" x-show="sPaid === '1'">
                        @foreach($saleMethods as $k => $label)
                            <button type="button" :class="sMethod === '{{ $k }}' && 'on'" @click="sMethod = '{{ $k }}'">{{ $label }}</button>
                        @endforeach
                    </div>
                @endif
                <div class="sv-foot">
                    <button type="button" class="sv-btn" @click="srv = false">Voltar</button>
                    <button type="submit" class="sv-btn pri" :disabled="!sId || sPaid === ''" :style="(!sId || sPaid === '') && 'opacity:.5'" x-text="!sId ? 'Escolha o serviço' : (sPaid === '' ? 'Diga se já recebeu' : 'Lançar serviço')">Lançar serviço</button>
                </div>
            </form>
        </div>
    </template>

    {{-- Nova venda --}}
    <template x-teleport="body">
        <div class="sv-modal" x-show="novo" x-cloak x-transition.opacity @click.self="novo = false">
            <form class="sv-box" method="POST" action="{{ route('personal.students.sales.store', $student) }}" @submit="sending ? $event.preventDefault() : sending = true">
                @csrf
                <input type="hidden" name="sale_current" value="{{ $currentPlan?->id }}">
                <input type="hidden" name="sale_paid" :value="paid">
                <input type="hidden" name="sale_method" :value="paid === '1' ? method : ''">
                <h3>Nova venda</h3>
                <p class="sv-sub">{{ $student->name }}</p>
                @if($saleOpenOnLoad)
                    <div class="sv-err">@foreach(collect($saleFields)->flatMap(fn ($f) => $errors->get($f)) as $e)<div>{{ $e }}</div>@endforeach</div>
                @endif
    
                @if($currentPlan)
                    <div class="sv-warn">
                        <b>{{ $student->name }}</b> tem o contrato <b>{{ $currentPlan->financialPlan?->name ?? 'atual' }}</b>{{ $curStatus ? ' (' . \Illuminate\Support\Str::lower($curStatus['label']) . ')' : '' }}.
                        Ao lançar a venda, ele é cancelado e a cobrança que estiver em aberto é limpa. O que já foi recebido continua no caixa.
                        @if($curStatus && $curStatus['status'] === 'bloqueado')
                            <br><b>Só quer renovar?</b> Receba a mensalidade em aberto na aba Financeiro, sem venda nova.
                        @endif
                    </div>
                    <label class="sv-lbl">Por que o contrato atual será cancelado?</label>
                    <div class="sv-chips">
                        @foreach($reasonChips as $chip)
                            <button type="button" :class="reason === @js($chip) && 'on'" @click="reason = @js($chip)">{{ $chip }}</button>
                        @endforeach
                    </div>
                    <input type="text" name="sale_reason" x-model="reason" maxlength="160" class="sv-in" placeholder="Ou escreva o motivo">
                @endif
    
                <label class="sv-lbl">Plano vendido</label>
                @if($plans->isEmpty())
                    <p class="sv-empty" style="padding:0">Você ainda não criou nenhum plano. <a href="{{ route('personal.financial.plans.create') }}" style="color:#6d28d9;font-weight:700">Criar plano</a></p>
                @else
                    <select name="sale_plan_id" class="sv-in" x-model.number="planId" @change="pickPlan()">
                        <option value="">Escolha o plano…</option>
                        @foreach($plans as $p)
                            <option value="{{ $p->id }}" @selected((int) old('sale_plan_id') === $p->id)>{{ $p->name }} · {{ $brl($p->price) }}{{ $p->duration_cycles ? ' ' . $p->periodText() : '' }}</option>
                        @endforeach
                    </select>
                @endif
    
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div>
                        <label class="sv-lbl">Valor do plano</label>
                        <input type="text" name="sale_price" x-model="price" inputmode="decimal" class="sv-in" placeholder="0,00">
                    </div>
                    <div>
                        <label class="sv-lbl">Início</label>
                        <input type="date" name="sale_start" value="{{ old('sale_start', now()->toDateString()) }}" class="sv-in">
                    </div>
                </div>
    
                <span class="sv-lbl">Já recebeu o 1º pagamento?</span>
                <div class="sv-opts two">
                    <button type="button" :class="paid === '1' && 'on'" @click="paid = '1'">Sim, recebi</button>
                    <button type="button" :class="paid === '0' && 'on'" @click="paid = '0'">Não, vai pagar</button>
                </div>
                <div class="sv-opts" style="margin-top:8px" x-show="paid === '1'">
                    @foreach($saleMethods as $k => $label)
                        <button type="button" :class="method === '{{ $k }}' && 'on'" @click="method = '{{ $k }}'">{{ $label }}</button>
                    @endforeach
                </div>
    
                <div class="sv-foot">
                    <button type="button" class="sv-btn" @click="novo = false">Voltar</button>
                    <button type="submit" class="sv-btn pri" :disabled="paid === '' || !plans.length" :style="paid === '' && 'opacity:.5'" x-text="paid === '' ? 'Diga se já recebeu' : 'Lançar venda'">Lançar venda</button>
                </div>
            </form>
        </div>
    </template>

    {{-- Estornar ou excluir serviço avulso --}}
    <template x-teleport="body">
        <div class="sv-modal" x-show="act" x-cloak x-transition.opacity @click.self="act = null">
            <form class="sv-box" method="POST" :action="act ? act.url : '#'">
                @csrf
                <input type="hidden" name="_method" :value="act && act.kind === 'rev' ? 'PATCH' : 'DELETE'">
                <h3 x-text="act && act.kind === 'rev' ? 'Estornar serviço?' : 'Excluir serviço?'"></h3>
                <p class="sv-sub" x-text="act && act.name"></p>
                <p style="font-size:13.5px;color:#3b3b4f;line-height:1.5" x-show="act && act.app">Este serviço foi <b>pago pelo app</b>. Devolva o dinheiro na sua conta Asaas e o estorno entra aqui sozinho.</p>
                <p style="font-size:13.5px;color:#3b3b4f;line-height:1.5" x-show="act && !act.app && act.kind === 'rev'">O valor <b>sai do caixa</b> e o serviço volta a ficar em aberto, para o aluno pagar. Se foi lançado errado, use Excluir.</p>
                <p style="font-size:13.5px;color:#3b3b4f;line-height:1.5" x-show="act && !act.app && act.kind === 'del'">O serviço some do perfil do aluno <b>e do Financeiro</b><span x-show="act && act.paid">, e o valor recebido sai do caixa</span>. Não dá para desfazer.</p>
                <div class="sv-foot">
                    <button type="button" class="sv-btn" @click="act = null">Voltar</button>
                    <button type="submit" class="sv-btn danger" x-show="act && !act.app" x-text="act && act.kind === 'rev' ? 'Estornar' : 'Excluir serviço'"></button>
                </div>
            </form>
        </div>
    </template>

    {{-- Excluir venda --}}
    <template x-teleport="body">
        <div class="sv-modal" x-show="del" x-cloak x-transition.opacity @click.self="del = null">
            <form class="sv-box" method="POST" :action="del ? del.url : '#'">
                @csrf @method('DELETE')
                <h3>Excluir venda?</h3>
                <p class="sv-sub" x-text="del && del.name"></p>
                <p style="font-size:13.5px;color:#3b3b4f;line-height:1.5" x-show="del && del.current">É o contrato atual: ele sai junto com as cobranças em aberto. O que já foi recebido <b>continua no caixa</b> — para tirar do caixa, estorne no Financeiro.</p>
                <p style="font-size:13.5px;color:#3b3b4f;line-height:1.5;margin-top:8px" x-show="del && del.back">O contrato anterior é <b>reaberto</b>, com o vencimento e a cobrança que ele tinha.</p>
                <p style="font-size:13.5px;color:#3b3b4f;line-height:1.5;margin-top:8px" x-show="del && del.off">O aluno <b>continua inativo</b>. Se ele voltar, use Desbloquear Acesso.</p>
                <p style="font-size:13.5px;color:#3b3b4f;line-height:1.5" x-show="del && !del.current">A venda sai do histórico. O que já foi recebido <b>continua no caixa</b>.</p>
                <div class="sv-foot">
                    <button type="button" class="sv-btn" @click="del = null">Voltar</button>
                    <button type="submit" class="sv-btn danger">Excluir venda</button>
                </div>
            </form>
        </div>
    </template>
</div>
