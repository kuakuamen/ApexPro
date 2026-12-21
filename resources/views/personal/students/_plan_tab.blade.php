{{-- Aba "Plano" da página do aluno: situação, mudar plano (com motivo) e histórico. Espera $student, $plans, $currentPlan, $planOverdue, $planLastPaid, $planChanges. --}}
@php
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $reasons = ['Mudou a frequência de treino', 'Desconto combinado', 'Reajuste de valor', 'Viagem ou pausa', 'Mudou o dia de pagamento', 'Parou de treinar'];
@endphp
<style>
    .ptab { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr); gap: 18px; align-items: start; color: #14141c; }
    .ptab-col { display: flex; flex-direction: column; gap: 18px; min-width: 0; }
    .ptab .pc { margin-bottom: 0; }
    .ptab-card { background: #fff; border: 1px solid #ececf3; border-radius: 20px; padding: 20px 22px; box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); }
    .ptab-h { font-size: 16px; font-weight: 800; }
    .ptab-sub { font-size: 13px; color: #6b6b80; margin: 2px 0 16px; }
    .ptab-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px; }
    .ptab-chips button { padding: 6px 11px; border-radius: 99px; border: 1px solid #ececf3; font-size: 12.5px; font-weight: 600; color: #4b4b63; background: #fff; }
    .ptab-chips button:hover { border-color: #c4b5fd; background: #faf8ff; }
    .ptab-chips button.on { border-color: #8b5cf6; background: #f5f3ff; color: #5b21b6; }
    .ptab textarea.apx-input { min-height: 84px; resize: vertical; }
    .ptab-save { display: flex; justify-content: flex-end; margin-top: 16px; }
    .ptab-save button { padding: 11px 20px; border-radius: 12px; font-size: 14px; font-weight: 800; color: #fff; background: linear-gradient(135deg, #22d3ee, #a855f7); box-shadow: 0 8px 20px -10px rgba(139,92,246,.6); }
    .ptab-hist { display: flex; flex-direction: column; }
    .ptab-ev { position: relative; padding: 12px 0 12px 22px; border-top: 1px solid #f1f1f6; }
    .ptab-ev:first-child { border-top: 0; padding-top: 4px; }
    .ptab-ev::before { content: ''; position: absolute; left: 2px; top: 18px; width: 10px; height: 10px; border-radius: 50%; background: #c4b5fd; }
    .ptab-ev:first-child::before { top: 10px; }
    .ptab-ev.encerrou::before { background: #fda4af; }
    .ptab-ev.vinculou::before { background: #6ee7b7; }
    .ptab-ev b { font-size: 13.5px; font-weight: 800; }
    .ptab-ev time { font-size: 12px; color: #9a9ab0; margin-left: 6px; }
    .ptab-ev p { font-size: 13px; color: #3b3b4f; margin-top: 2px; }
    .ptab-ev q { display: block; margin-top: 6px; padding: 8px 11px; border-radius: 10px; background: #f7f7fb; font-size: 13px; color: #3b3b4f; quotes: none; }
    .ptab-none { font-size: 13px; color: #9a9ab0; }
    @media (max-width: 1100px) { .ptab { grid-template-columns: 1fr; } }
</style>

<div class="ptab">
    <div class="ptab-col">
        @include('personal.students._plan_card')

        @if($currentPlan && in_array($currentPlan->status, ['active', 'overdue', 'suspended'], true))
            <form method="POST" action="{{ route('personal.students.never-block', $student) }}" class="ptab-card" style="display:flex;align-items:center;gap:14px;">
                @csrf @method('PATCH')
                <div style="flex:1;min-width:0;">
                    <div class="ptab-h" style="font-size:15px;">🔒 Nunca travar este aluno</div>
                    <div class="ptab-sub" style="margin:2px 0 0;">{{ $currentPlan->never_block ? 'Ligado: o treino e a dieta deste aluno nunca travam, mesmo com a mensalidade atrasada.' : 'Desligado: segue a regra do Financeiro (treino e dieta travam se não pagar).' }}</div>
                </div>
                <button type="submit" style="flex-shrink:0;padding:10px 16px;border-radius:12px;font-size:13.5px;font-weight:800;border:1px solid #ececf3;background:{{ $currentPlan->never_block ? '#fff' : '#f5f3ff' }};color:#5b21b6;">{{ $currentPlan->never_block ? 'Desligar' : 'Ligar' }}</button>
            </form>
        @endif

        <div class="ptab-card">
            <div class="ptab-h">Histórico do plano</div>
            <div class="ptab-sub">Trocas, mudanças de valor e o motivo de cada uma.</div>
            @if($planChanges->isEmpty())
                <p class="ptab-none">Nenhuma mudança registrada ainda.</p>
            @else
                <div class="ptab-hist">
                    @foreach($planChanges as $c)
                        <div class="ptab-ev {{ $c->action }}">
                            <b>{{ $c->label() }}</b><time>{{ $c->created_at->format('d/m/Y H:i') }}</time>
                            <p>
                                @switch($c->action)
                                    @case('vinculou') {{ $c->to_plan }} · {{ $brl($c->to_price) }} @break
                                    @case('encerrou') {{ $c->from_plan }} · {{ $brl($c->from_price) }} @break
                                    @default
                                        {{ $c->from_plan }} · {{ $brl($c->from_price) }} → {{ $c->to_plan }} · {{ $brl($c->to_price) }}
                                @endswitch
                            </p>
                            @if($c->reason)<q>{{ $c->reason }}</q>@endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <form method="POST" action="{{ route('personal.students.plan.update', $student) }}" class="ptab-card" id="mudar-plano"
          x-data="{ reason: @js(old('plan_reason', '')) }">
        @csrf @method('PUT')
        <div class="ptab-h">{{ $currentPlan ? 'Mudar plano' : 'Vincular plano' }}</div>
        <div class="ptab-sub">{{ $currentPlan ? 'Troque o plano, ajuste o valor ou o vencimento, ou encerre. As mudanças valem para as próximas cobranças.' : 'Escolha o plano e o valor que este aluno paga.' }}</div>

        @include('personal.students._plan')

        <div style="margin-top:18px">
            <label class="apx-label">Motivo <span style="font-weight:500;color:#9a9ab0">(opcional, fica no histórico)</span></label>
            <div class="ptab-chips">
                @foreach($reasons as $r)
                    <button type="button" :class="reason === @js($r) && 'on'" @click="reason = reason === @js($r) ? '' : @js($r)">{{ $r }}</button>
                @endforeach
            </div>
            <textarea name="plan_reason" x-model="reason" maxlength="1000" class="apx-input" placeholder="Ex.: passou de 2x para 3x por semana a partir de janeiro"></textarea>
            @error('plan_reason') <span class="apx-err">{{ $message }}</span> @enderror
        </div>

        <div class="ptab-save"><button type="submit">Salvar</button></div>
    </form>
</div>
