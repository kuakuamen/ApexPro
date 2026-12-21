@php
    $editing = isset($plan);
    $model = $model ?? null;
    $action = $editing ? route('personal.financial.plans.update', $plan) : route('personal.financial.plans.store');
    $val = fn ($field, $default = '') => old($field, $editing ? $plan->$field : ($model[$field] ?? $default));
    $models = \App\Http\Controllers\FinancialController::PLAN_MODELS;
    $cycles = (int) $val('duration_cycles');
    $priceVal = $val('price');
    $priceVal = $priceVal === '' || $priceVal === null ? '' : number_format((float) $priceVal, 2, ',', '');
@endphp
<style>
    [x-cloak] { display: none !important; }
    .pf { --line: #ececf3; --mute: #6b6b80; --soft: #f6f7fb; --vio: #8b5cf6; --grad: linear-gradient(135deg, #22d3ee, #a855f7); padding: 14px 0 30px; color: #14141c; }
    .pf-back { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: var(--mute); margin-bottom: 8px; }
    .pf-back:hover { color: #5b21b6; }
    .pf-title { font-size: 26px; font-weight: 800; margin-bottom: 4px; }
    .pf-sub { color: var(--mute); font-size: 14px; margin-bottom: 18px; }
    .pf-wrap { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 16px; align-items: start; }
    .pf-card { background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 22px; box-shadow: 0 1px 2px rgba(20, 20, 40, .03); }
    .pf-err { background: #fff1f2; border: 1px solid #fecdd3; color: #be123c; border-radius: 12px; padding: 10px 14px; font-size: 13.5px; margin-bottom: 14px; }
    .pf-models { margin-bottom: 20px; }
    .pf-models > small { display: block; font-size: 12px; font-weight: 600; color: var(--mute); margin-bottom: 8px; }
    .pf-chips { display: flex; gap: 8px; flex-wrap: wrap; }
    .pf-chip { padding: 7px 12px; border: 1px solid var(--line); border-radius: 99px; font-size: 13px; font-weight: 600; background: #fff; color: #2a2a38; }
    .pf-chip:hover { border-color: #c4b5fd; color: #5b21b6; background: #faf8ff; }
    .pf-f { margin-bottom: 18px; }
    .pf-f label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 6px; }
    .pf-f label small { font-weight: 500; color: var(--mute); }
    .pf-in { width: 100%; border: 1px solid var(--line); background: var(--soft); border-radius: 12px; padding: 11px 14px; font-size: 14.5px; outline: none; color: #14141c; }
    .pf-in:focus { border-color: #c4b5fd; background: #fff; box-shadow: 0 0 0 3px rgba(139, 92, 246, .12); }
    textarea.pf-in { resize: vertical; min-height: 84px; }
    .pf-money { position: relative; max-width: 240px; }
    .pf-money span { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); font-weight: 700; color: var(--mute); font-size: 14.5px; }
    .pf-money input { padding-left: 42px; font-size: 18px; font-weight: 700; }
    .pf-seg { display: flex; flex-wrap: wrap; gap: 8px; }
    .pf-seg button { padding: 9px 14px; border: 1px solid var(--line); border-radius: 11px; font-size: 13.5px; font-weight: 600; color: #4b4b63; background: #fff; }
    .pf-seg button:hover { border-color: #c4b5fd; }
    .pf-seg button.on { border-color: #8b5cf6; background: #f5f3ff; color: #5b21b6; box-shadow: 0 0 0 2px rgba(139, 92, 246, .15); }
    .pf-hint { font-size: 12.5px; color: var(--mute); margin-top: 8px; line-height: 1.45; }
    .pf-days { display: flex; align-items: center; gap: 8px; margin-top: 10px; font-size: 13.5px; color: var(--mute); }
    .pf-days input { width: 90px; }
    .pf-foot { display: flex; justify-content: flex-end; gap: 10px; padding-top: 6px; border-top: 1px solid #f3f3f8; margin-top: 6px; padding-top: 16px; }
    .pf-btn { display: inline-flex; align-items: center; gap: 7px; padding: 11px 18px; border-radius: 12px; font-size: 14px; font-weight: 700; }
    .pf-btn.ghost { border: 1px solid var(--line); color: #2a2a38; background: #fff; }
    .pf-btn.main { background: var(--grad); color: #fff; box-shadow: 0 6px 16px -6px rgba(139, 92, 246, .55); }

    .pf-prev small { display: block; font-size: 11.5px; text-transform: uppercase; letter-spacing: .1em; font-weight: 700; color: var(--mute); margin-bottom: 10px; }
    .pf-pc { border: 1px solid var(--line); border-radius: 16px; padding: 18px; position: relative; overflow: hidden; background: #fff; }
    .pf-pc::before { content: ""; position: absolute; inset: 0 0 auto 0; height: 4px; background: var(--grad); }
    .pf-pc h4 { font-size: 16px; font-weight: 700; word-break: break-word; }
    .pf-pc p { font-size: 12.5px; color: var(--mute); margin-top: 3px; white-space: pre-line; word-break: break-word; }
    .pf-pc .pr { margin-top: 12px; display: flex; flex-wrap: wrap; align-items: baseline; gap: 2px 6px; }
    .pf-pc .pr b { font-size: 26px; font-weight: 800; letter-spacing: -.02em; }
    .pf-pc .pr span { font-size: 12.5px; color: var(--mute); }
    .pf-note { font-size: 12.5px; color: var(--mute); margin-top: 12px; line-height: 1.45; }
    @media (max-width: 900px) { .pf-wrap { grid-template-columns: 1fr; } .pf-prev { order: -1; } }
</style>

<div class="pf" x-data="{
        name: @js((string) $val('name')),
        description: @js((string) $val('description')),
        price: @js($priceVal),
        periodicity: @js((string) $val('periodicity', 'monthly')),
        days: @js((string) $val('custom_days')),
        mode: @js($cycles ? 'term' : 'renew'),
        times: @js((string) ($cycles ?: 3)),
        opts: { monthly: 'por mês', quarterly: 'por trimestre', semiannual: 'por semestre', annual: 'por ano' },
        cycles() { return this.mode === 'renew' ? '' : (parseInt(this.times) || ''); },
        lengthText() {
            const c = this.cycles() || 0;
            if (this.periodicity === 'custom') { const d = c * (parseInt(this.days) || 0); return d ? d + (d === 1 ? ' dia' : ' dias') : '—'; }
            const n = c * { monthly: 1, quarterly: 3, semiannual: 6, annual: 12 }[this.periodicity];
            if (!n) return '—';
            return n % 12 === 0 ? (n / 12) + (n === 12 ? ' ano' : ' anos') : n + (n === 1 ? ' mês' : ' meses');
        },
        totalText() { const n = parseFloat(this.num()) * (this.cycles() || 0); return isNaN(n) ? '' : 'R$ ' + n.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
        useModel(m) { this.name = m.name; this.description = m.description; this.periodicity = m.periodicity; this.$nextTick(() => this.$refs.price.focus()); },
        num() { const s = String(this.price).trim(); return s.includes(',') ? s.replace(/\./g, '').replace(',', '.') : s; },
        priceText() {
            const n = parseFloat(this.num());
            return isNaN(n) ? 'R$ 0,00' : 'R$ ' + n.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        perText() {
            const per = this.periodicity === 'custom' ? 'a cada ' + (this.days || '—') + ' dias' : this.opts[this.periodicity];
            return this.mode === 'term' ? per + ', durante ' + this.lengthText() : per;
        },
        submit(e) { this.$refs.priceReal.value = this.num(); }
    }">
    @include('personal.financial._nav', ['activeTab' => 'plans', 'light' => true])

    <a href="{{ route('personal.financial.plans') }}" class="pf-back">
        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
        Voltar para os planos
    </a>
    <h1 class="pf-title">{{ $editing ? 'Editar plano' : 'Novo plano' }}</h1>
    <p class="pf-sub">{{ $editing ? 'Mudar o valor aqui vale para as próximas cobranças; as que já foram geradas continuam como estão.' : 'Dê um nome que o aluno entenda, o valor e por quanto tempo o plano dura.' }}</p>

    @if($errors->any())
        <div class="pf-err">@foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach</div>
    @endif

    <div class="pf-wrap">
        <form method="POST" action="{{ $action }}" class="pf-card" @submit="submit">
            @csrf
            @if($editing) @method('PUT') @endif

            @unless($editing)
                <div class="pf-models">
                    <small>Começar de um modelo (opcional)</small>
                    <div class="pf-chips">
                        @foreach($models as $m)
                            <button type="button" class="pf-chip" @click="useModel(@js($m))">{{ $m['name'] }}</button>
                        @endforeach
                    </div>
                </div>
            @endunless

            <div class="pf-f">
                <label for="pf-name">Nome do plano</label>
                <input id="pf-name" class="pf-in" type="text" name="name" x-model="name" required maxlength="255" placeholder="Ex.: Personal 3x por semana">
            </div>

            <div class="pf-f">
                <label for="pf-price">Valor</label>
                <div class="pf-money">
                    <span>R$</span>
                    <input id="pf-price" class="pf-in" type="text" inputmode="decimal" x-ref="price" x-model="price" required placeholder="0,00" autocomplete="off">
                </div>
                <input type="hidden" name="price" x-ref="priceReal" value="{{ old('price', $editing ? $plan->price : '') }}">
            </div>

            <div class="pf-f">
                <label>Duração do plano</label>
                <input type="hidden" name="duration_cycles" :value="cycles()">
                <div class="pf-seg">
                    <button type="button" :class="mode === 'renew' && 'on'" @click="mode = 'renew'">Renova sozinho</button>
                    <button type="button" :class="mode === 'term' && 'on'" @click="mode = 'term'">Prazo definido</button>
                </div>
                <p class="pf-hint" x-show="mode === 'renew'">Continua cobrando até você encerrar. É a mensalidade comum.</p>
                <p class="pf-hint" x-show="mode === 'term'" x-cloak>Cobra o número de vezes que você escolher e termina sozinho.</p>
                @unless($editing)<p class="pf-hint">Aula ou avaliação avulsa? Crie em <a href="{{ route('personal.financial.services') }}" style="color:#6d28d9;font-weight:700">Serviços</a>.</p>@endunless
                @if($editing)<p class="pf-hint">Mudar a duração vale para os próximos alunos. Quem já está neste plano continua como estava.</p>@endif
            </div>

            <div class="pf-f">
                <label>De quanto em quanto tempo ele paga</label>
                <input type="hidden" name="periodicity" :value="periodicity">
                <div class="pf-seg">
                    <button type="button" :class="periodicity === 'monthly' && 'on'" @click="periodicity = 'monthly'">Todo mês</button>
                    <button type="button" :class="periodicity === 'quarterly' && 'on'" @click="periodicity = 'quarterly'">A cada 3 meses</button>
                    <button type="button" :class="periodicity === 'semiannual' && 'on'" @click="periodicity = 'semiannual'">A cada 6 meses</button>
                    <button type="button" :class="periodicity === 'annual' && 'on'" @click="periodicity = 'annual'">Uma vez por ano</button>
                    <button type="button" :class="periodicity === 'custom' && 'on'" @click="periodicity = 'custom'">Outro prazo</button>
                </div>
                <div class="pf-days" x-show="periodicity === 'custom'" x-cloak>
                    A cada <input class="pf-in" type="number" min="1" name="custom_days" x-model="days" :required="periodicity === 'custom'"> dias
                </div>
                <div class="pf-days" x-show="mode === 'term'" x-cloak>
                    O aluno paga <input class="pf-in" type="number" min="1" max="60" x-model="times" aria-label="Quantas vezes o aluno paga" :disabled="mode !== 'term'" :required="mode === 'term'"> vezes
                </div>
                <p class="pf-hint" x-show="mode === 'term' && cycles() > 0" x-cloak>Dura <b x-text="lengthText()"></b><span x-show="totalText()">, <span x-text="totalText()"></span> no total</span>. Depois o aluno vai para Inativos, sem ficar devendo.</p>
            </div>

            <div class="pf-f">
                <label for="pf-desc">Descrição <small>(opcional)</small></label>
                <textarea id="pf-desc" class="pf-in" name="description" x-model="description" placeholder="O que está incluído: quantas aulas, se tem dieta, avaliação…"></textarea>
            </div>

            <div class="pf-foot">
                <a href="{{ route('personal.financial.plans') }}" class="pf-btn ghost">Cancelar</a>
                <button type="submit" class="pf-btn main">{{ $editing ? 'Salvar alterações' : 'Criar plano' }}</button>
            </div>
        </form>

        <div class="pf-prev">
            <small>Como vai aparecer</small>
            <div class="pf-pc">
                <h4 x-text="name || 'Nome do plano'"></h4>
                <p x-show="description" x-text="description"></p>
                <div class="pr"><b x-text="priceText()"></b><span x-text="perText()"></span></div>
            </div>
            <p class="pf-note">Depois de criado, é só escolher esse plano no cadastro do aluno.</p>
        </div>
    </div>
</div>
