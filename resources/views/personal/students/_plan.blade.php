{{-- Bloco "Plano e pagamento" do cadastro/edição do aluno. Espera $plans e, na edição, $currentPlan. --}}
@php
    $currentPlan = $currentPlan ?? null;
    $services = $planServices ?? collect(); // só no cadastro: lançar um serviço avulso em vez de um plano
    $plansJs = $plans->map(fn ($p) => [
        'id' => $p->id, 'name' => $p->name, 'price' => (float) $p->price,
        'periodicity' => $p->periodicity, 'days' => $p->custom_days, 'cycles' => $p->duration_cycles, 'text' => $p->periodText(), 'active' => (bool) $p->active,
    ])->values();
    $initPlan = old('plan_id', $currentPlan?->financial_plan_id);
    $initPrice = old('plan_price', $currentPlan ? number_format($currentPlan->amount(), 2, ',', '') : '');
    $statusTxt = $currentPlan ? match ($currentPlan->isFinished() ? 'finished' : $currentPlan->status) { 'finished' => 'Terminou', 'active' => 'Em dia', 'overdue' => 'Atrasado', 'suspended' => 'Bloqueado', default => $currentPlan->status } : null;
@endphp
<style>
    .sp-wrap { color: #14141c; }
    .sp-intro { font-size: 13.5px; color: #6b6b80; margin-bottom: 14px; }
    .sp-cur { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; padding: 12px 14px; border-radius: 14px; background: #f6f7fb; border: 1px solid #ececf3; margin-bottom: 16px; font-size: 13.5px; }
    .sp-pill { padding: 3px 10px; border-radius: 99px; font-size: 12px; font-weight: 700; }
    .sp-pill.active { background: #dcfce7; color: #047857; }
    .sp-pill.overdue { background: #fef3c7; color: #92400e; }
    .sp-pill.suspended { background: #ffe4e6; color: #be123c; }
    .sp-plans { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 10px; margin-bottom: 18px; }
    .sp-opt { text-align: left; border: 1px solid #ececf3; border-radius: 14px; padding: 12px 14px; background: #fff; transition: .12s; position: relative; }
    .sp-opt:hover { border-color: #c4b5fd; }
    .sp-opt.on { border-color: #8b5cf6; background: #f5f3ff; box-shadow: 0 0 0 2px rgba(139, 92, 246, .15); }
    .sp-opt b { display: block; font-size: 14px; font-weight: 700; padding-right: 18px; }
    .sp-opt span { display: block; font-size: 12.5px; color: #6b6b80; margin-top: 2px; }
    .sp-opt i { position: absolute; right: 12px; top: 13px; width: 16px; height: 16px; border-radius: 50%; border: 2px solid #d4d4de; }
    .sp-opt.on i { border-color: #8b5cf6; background: radial-gradient(circle, #8b5cf6 45%, transparent 50%); }
    .sp-opt.none b { color: #6b6b80; }
    .sp-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    .sp-money { position: relative; }
    .sp-money span { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); font-weight: 700; color: #6b6b80; font-size: 14px; }
    .sp-money input { padding-left: 40px !important; font-weight: 700; }
    .sp-choice { display: flex; gap: 8px; flex-wrap: wrap; }
    .sp-choice button { padding: 9px 14px; border: 1px solid #ececf3; border-radius: 11px; font-size: 13.5px; font-weight: 600; color: #4b4b63; background: #fff; }
    .sp-choice button.on { border-color: #8b5cf6; background: #f5f3ff; color: #5b21b6; }
    .sp-sum { margin-top: 6px; padding: 12px 14px; border-radius: 14px; background: linear-gradient(135deg, #ecfeff, #f5f3ff); border: 1px solid #e4dcfd; font-size: 13.5px; line-height: 1.5; }
    .sp-sum b { font-weight: 700; }
    .sp-warn { margin-top: 6px; padding: 12px 14px; border-radius: 14px; background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; font-size: 13.5px; }
    .sp-empty { padding: 16px; border: 1px dashed #d8d0fb; border-radius: 14px; font-size: 13.5px; color: #6b6b80; }
    .sp-empty a { color: #6d28d9; font-weight: 700; }
    @media (max-width: 640px) { .sp-row { grid-template-columns: 1fr; } }
</style>

<div class="sp-wrap" x-data="{
        plans: @js($plansJs),
        hasCurrent: @js((bool) $currentPlan),
        planId: @js($initPlan ? (int) $initPlan : null),
        serviceId: @js($services->isNotEmpty() && old('service_id') ? (int) old('service_id') : null),
        price: @js((string) $initPrice),
        start: @js(old('plan_start', now()->toDateString())),
        nextDue: @js(old('plan_next_due', $currentPlan?->due_date?->toDateString())),
        paid: @js(old('plan_paid') ?? ''),
        method: @js(old('plan_method', 'pix')),
        get plan() { return this.plans.find(p => p.id === this.planId) || null; },
        pickService(id, price) { this.planId = null; this.serviceId = id; this.price = price; },
        pick(p) { this.serviceId = null; this.planId = p ? p.id : null; if (p) this.price = p.price.toFixed(2).replace('.', ','); },
        brl(v) { const n = parseFloat(String(v).includes(',') ? String(v).replace(/\./g, '').replace(',', '.') : v); return isNaN(n) ? 'R$ 0,00' : 'R$ ' + n.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
        per(p) { return p.text; },
        get once() { return this.serviceId !== null || (!!this.plan && this.plan.cycles === 1); },
        due() {
            if (!this.plan || !this.start) return '';
            const d = new Date(this.start + 'T12:00:00'); const p = this.plan;
            const add = { monthly: 1, quarterly: 3, semiannual: 6, annual: 12 }[p.periodicity];
            if (add) { const day = d.getDate(); d.setDate(1); d.setMonth(d.getMonth() + add); const last = new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate(); d.setDate(Math.min(day, last)); }
            else d.setDate(d.getDate() + (p.days || 30));
            return d.toLocaleDateString('pt-BR');
        },
        fmt(iso) { return iso ? new Date(iso + 'T12:00:00').toLocaleDateString('pt-BR') : ''; }
    }">
    <input type="hidden" name="plan_id" :value="planId ?? ''">
    @if($services->isNotEmpty())<input type="hidden" name="service_id" :value="serviceId ?? ''">@endif
    <input type="hidden" name="plan_paid" :value="paid">
    <input type="hidden" name="plan_method" :value="paid === '1' ? method : ''">

    @if($currentPlan)
        <div class="sp-cur">
            <span>Plano atual: <b>{{ $currentPlan->financialPlan?->name }}</b> · R$ {{ number_format($currentPlan->amount(), 2, ',', '.') }}</span>
            <span class="sp-pill {{ $currentPlan->status }}">{{ $statusTxt }}</span>
            <span style="color:#6b6b80">{{ $currentPlan->isFinished() ? 'terminou em' : ($currentPlan->inLastCycle() ? 'termina em' : 'vence') }} {{ $currentPlan->due_date?->format('d/m/Y') }}</span>
            @if($currentPlan->isFinished())<span style="color:#6b6b80">Para vender o mesmo plano de novo, use a aba <b>Vendas</b>.</span>@endif
        </div>
    @else
        <p class="sp-intro">Escolha o plano do aluno. Se ele ainda não tem plano, deixe em "Sem plano" e vincule depois.</p>
    @endif

    @if($plans->isEmpty())
        <div class="sp-empty">Você ainda não criou nenhum plano. <a href="{{ route('personal.financial.plans.create') }}" target="_blank">Criar plano</a> e depois volte aqui.</div>
    @else
        <div class="sp-plans">
            <button type="button" class="sp-opt none" :class="planId === null && serviceId === null && 'on'" @click="pick(null)">
                <i></i><b>Sem plano</b><span>{{ $currentPlan ? 'encerrar o plano atual' : 'vincular depois' }}</span>
            </button>
            <template x-for="p in plans" :key="p.id">
                <button type="button" class="sp-opt" :class="planId === p.id && 'on'" @click="pick(p)">
                    <i></i><b x-text="p.name"></b><span x-text="brl(p.price) + ' ' + per(p)"></span>
                </button>
            </template>
        </div>
    @endif

    @if($services->isNotEmpty())
        <p class="sp-intro"><b>Ou lance só um serviço avulso</b>, sem plano: ele paga uma vez e pronto.</p>
        <div class="sp-plans">
            @foreach($services as $sv)
                <button type="button" class="sp-opt" :class="serviceId === {{ $sv->id }} && 'on'" @click="pickService({{ $sv->id }}, @js(number_format((float) $sv->price, 2, ',', '')))">
                    <i></i><b>{{ $sv->name }}</b><span>R$ {{ number_format((float) $sv->price, 2, ',', '.') }}</span>
                </button>
            @endforeach
        </div>
    @endif

    <div x-show="planId !== null || serviceId !== null" x-cloak>
        <div class="sp-row">
            <div class="mb-4">
                <label class="apx-label">Valor que este aluno paga</label>
                <div class="sp-money"><span>R$</span><input type="text" name="plan_price" x-model="price" inputmode="decimal" class="apx-input" placeholder="0,00"></div>
                <p class="apx-hint" x-show="plan && price && brl(price) !== brl(plan.price)">Diferente do plano (<span x-text="plan ? brl(plan.price) : ''"></span>): vale só para este aluno.</p>
                @error('plan_price') <span class="apx-err">{{ $message }}</span> @enderror
            </div>

            @if($currentPlan)
                <div class="mb-4">
                    <label class="apx-label">{{ $currentPlan->inLastCycle() ? 'Plano termina em' : 'Próximo vencimento' }}</label>
                    <input type="date" name="plan_next_due" x-model="nextDue" class="apx-input">
                    @error('plan_next_due') <span class="apx-err">{{ $message }}</span> @enderror
                </div>
            @else
                <div class="mb-4">
                    <label class="apx-label" x-text="serviceId !== null ? 'Data' : 'Começa em'">Começa em</label>
                    <input type="date" name="plan_start" x-model="start" class="apx-input">
                    @error('plan_start') <span class="apx-err">{{ $message }}</span> @enderror
                </div>
            @endif
        </div>

        @unless($currentPlan)
            <div class="mb-4">
                <label class="apx-label" x-text="once ? 'Pagamento' : 'Primeira mensalidade'">Primeira mensalidade</label>
                <div class="sp-choice">
                    <button type="button" :class="paid === '1' && 'on'" @click="paid = '1'">Já pagou</button>
                    <button type="button" :class="paid === '0' && 'on'" @click="paid = '0'">Vai pagar depois</button>
                </div>
                <div class="sp-choice" style="margin-top:10px" x-show="paid === '1'">
                    <button type="button" :class="method === 'pix' && 'on'" @click="method = 'pix'">Pix</button>
                    <button type="button" :class="method === 'cartao' && 'on'" @click="method = 'cartao'">Cartão</button>
                    <button type="button" :class="method === 'dinheiro' && 'on'" @click="method = 'dinheiro'">Dinheiro</button>
                    <button type="button" :class="method === 'outro' && 'on'" @click="method = 'outro'">Outro</button>
                </div>
                @error('plan_paid') <span class="apx-err">{{ $message }}</span> @enderror
            </div>
            <div class="sp-sum" x-show="serviceId !== null" x-cloak>Só um pagamento de <b x-text="brl(price)"></b>, sem próxima cobrança. O aluno fica sem plano.</div>
            <div class="sp-sum" x-show="plan">
                <b x-text="paid === '' ? (once ? 'Escolha se ele já pagou' : 'Escolha se a primeira mensalidade já foi paga') : (once ? 'Pagamento' : 'Mensalidade') + (paid === '1' ? ' de hoje: ' + (once ? 'pago' : 'paga') : ' de ' + fmt(start) + ': em aberto')"></b>
                (<span x-text="brl(price)"></span>).
                <span x-show="!once">Próximo vencimento em <b x-text="due()"></b>.</span>
                <span x-show="once">Sem próxima cobrança: o plano termina em <b x-text="due()"></b>.</span>
                <span x-show="plan && plan.cycles > 1">São <b x-text="plan ? plan.cycles : ''"></b> cobranças no total e o plano termina sozinho.</span>
            </div>
        @else
            <div class="sp-sum" x-show="plan && plan.id === {{ (int) $currentPlan->financial_plan_id }}">
                Mudanças de valor valem para as próximas cobranças. O que já foi pago ou já venceu fica como está.
            </div>
            <div class="sp-sum" x-show="plan && plan.id !== {{ (int) $currentPlan->financial_plan_id }}">
                Troca de plano: as próximas cobranças passam para <b x-text="plan ? plan.name : ''"></b> (<span x-text="brl(price)"></span>).
            </div>
        @endunless
    </div>

    @if($currentPlan)
        <div class="sp-warn" x-show="planId === null" x-cloak>
            <b>O plano será encerrado ao salvar.</b> As cobranças futuras em aberto são apagadas; o que já foi pago e o que ele ficou devendo continuam no histórico. Se estava bloqueado, o aluno volta a ter acesso.
        </div>
    @endif
</div>
