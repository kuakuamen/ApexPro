{{-- Plano e pagamento do aluno (página do aluno). Espera $student, $currentPlan, $planOverdue, $planLastPaid. --}}
@php
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $st = $currentPlan?->status;
    $done = (bool) $currentPlan?->isFinished();
    $stTxt = $done ? 'Terminou' : match ($st) { 'active' => 'Em dia', 'overdue' => 'Atrasado', 'suspended' => 'Bloqueado', default => null };
    $per = $currentPlan ? $currentPlan->periodText() : '';
@endphp
<style>
    .pc { display: flex; flex-wrap: wrap; align-items: center; gap: 14px 18px; background: #fff; border: 1px solid #ececf3; border-radius: 20px; padding: 18px 20px; margin-bottom: 24px; color: #14141c; box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); }
    .pc-ic { width: 44px; height: 44px; border-radius: 14px; display: grid; place-items: center; color: #fff; background: linear-gradient(135deg, #22d3ee, #a855f7); flex-shrink: 0; }
    .pc-ey { font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .07em; color: #6b6b80; }
    .pc-name { font-size: 17px; font-weight: 800; line-height: 1.25; }
    .pc-name span { font-size: 13.5px; font-weight: 600; color: #6b6b80; }
    .pc-name em { font-style: normal; font-size: 12px; font-weight: 700; color: #7c3aed; }
    .pc-pill { padding: 4px 11px; border-radius: 99px; font-size: 12px; font-weight: 800; }
    .pc-pill.active { background: #dcfce7; color: #047857; }
    .pc-pill.overdue { background: #fef3c7; color: #92400e; }
    .pc-pill.suspended { background: #ffe4e6; color: #be123c; }
    .pc-facts { display: flex; flex-wrap: wrap; gap: 4px 22px; font-size: 13.5px; }
    .pc-facts span { color: #6b6b80; }
    .pc-facts b { font-weight: 700; }
    .pc-facts b.red { color: #e11d48; }
    .pc-act { display: flex; flex-wrap: wrap; gap: 8px; margin-left: auto; }
    .pc-btn { padding: 9px 14px; border-radius: 12px; font-size: 13.5px; font-weight: 700; border: 1px solid #ececf3; color: #3b3b4f; background: #fff; transition: .12s; }
    .pc-btn:hover { border-color: #c4b5fd; background: #faf8ff; }
    .pc-btn.pri { border: 0; color: #fff; background: linear-gradient(135deg, #22d3ee, #a855f7); }
    .pc-btn.ok { border: 0; color: #fff; background: #10b981; }
    .pc-btn.ok:hover { background: #059669; }
    .pc-btn.danger { color: #be123c; border-color: #fecdd3; }
    .pc-btn.danger:hover { background: #fff1f2; }
    .pc-tip { width: 100%; font-size: 12.5px; color: #6b6b80; }
</style>
<div class="pc" id="plano">
    <div class="pc-ic">
        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    </div>

    @if($currentPlan)
        <div style="min-width:0">
            <div class="pc-ey">Plano</div>
            <div class="pc-name">{{ $currentPlan->financialPlan?->name }}
                <span>· {{ $brl($currentPlan->amount()) }} {{ $per }}</span>
                @if($currentPlan->hasCustomPrice())<em>(valor próprio)</em>@endif
            </div>
        </div>
        <span class="pc-pill {{ $st }}">{{ $stTxt }}</span>

        <div class="pc-facts">
            <div><span>{{ $done ? 'Terminou em:' : ($currentPlan->inLastCycle() ? 'Termina em:' : 'Vencimento:') }}</span> <b>{{ $currentPlan->due_date?->format('d/m/Y') }}</b></div>
            @if($currentPlan->charges_left > 0)
                <div><span>Último dia do plano:</span> <b>{{ $currentPlan->endsOn()->format('d/m/Y') }}</b></div>
            @endif
            @if($planLastPaid)
                <div><span>Último pagamento:</span> <b>{{ $planLastPaid->paid_at?->format('d/m/Y') }} · {{ $brl($planLastPaid->amount) }}</b></div>
            @endif
            @if($planOverdue > 0)
                <div><span>Devendo:</span> <b class="red">{{ $brl($planOverdue) }}</b></div>
            @endif
        </div>

        <div class="pc-act">
            <a href="{{ route('personal.financial.payments', ['search' => $student->name, 'tab' => $planOverdue > 0 ? 'overdue' : 'upcoming']) }}" class="pc-btn">Pagamentos</a>
            <form method="POST" action="{{ route('personal.financial.student-plans.toggle', $currentPlan) }}">
                @csrf @method('PATCH')
                @if($st === 'suspended')
                    <button type="submit" class="pc-btn ok"
                        title="{{ $currentPlan->due_date?->isPast() ? 'O vencimento já passou: sem registrar o pagamento, a rotina da meia-noite bloqueia de novo.' : '' }}">Liberar acesso</button>
                @else
                    <button type="submit" class="pc-btn danger" onclick="return confirm('Bloquear o acesso deste aluno ao app?')">Bloquear acesso</button>
                @endif
            </form>
        </div>
        @if($st === 'suspended' && $currentPlan->due_date?->isPast())
            <p class="pc-tip">Dica: ao dar baixa no pagamento em <b>Pagamentos</b>, o aluno é liberado e o vencimento avança sozinho. Liberar só pelo botão vale até a meia-noite.</p>
        @endif
    @else
        <div style="min-width:0">
            <div class="pc-ey">Plano</div>
            <div class="pc-name">Sem plano no financeiro</div>
        </div>
        <div class="pc-act">
            <a href="#mudar-plano" class="pc-btn pri">Escolher plano</a>
        </div>
    @endif
</div>
