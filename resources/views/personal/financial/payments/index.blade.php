@extends('layouts.app')
@section('title', 'Pagamentos')
@section('theme', 'light')

@section('content')
@php
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $methods = ['pix' => 'Pix', 'cartao' => 'Cartão', 'dinheiro' => 'Dinheiro', 'outro' => 'Outro'];
    $today = now()->startOfDay();
    $first = fn ($name) => \Illuminate\Support\Str::of((string) $name)->explode(' ')->first();
    $monthName = fn (string $ym) => \Illuminate\Support\Str::ucfirst(\Illuminate\Support\Carbon::createFromFormat('Y-m-d', $ym . '-01')->translatedFormat('F/Y'));
    $wa = function ($p) use ($brl, $first, $today, $personalName) {
        $digits = preg_replace('/\D/', '', (string) $p->student?->phone);
        if (strlen($digits) < 10) return null;
        if (strlen($digits) <= 11) $digits = '55' . $digits;
        $what = $p->studentPlan?->financialPlan ? 'a mensalidade (' . $p->studentPlan->financialPlan->name . ')' : ($p->notes ? '"' . $p->notes . '"' : 'o pagamento');
        $when = $p->due_date->lt($today) ? 'venceu em ' . $p->due_date->format('d/m') : ($p->due_date->isSameDay($today) ? 'vence hoje' : 'vence em ' . $p->due_date->format('d/m'));
        $msg = "Oi, {$first($p->student?->name)}! Tudo bem? Passando para lembrar que {$what} de {$brl($p->amount)} {$when}. Quando acertar, me avisa por aqui. Obrigado! — {$first($personalName)}";

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($msg);
    };
    $dueTxt = function ($d) use ($today) {
        $n = (int) $today->diffInDays($d->copy()->startOfDay(), false);
        return match (true) { $n < -1 => 'há ' . abs($n) . ' dias', $n === -1 => 'ontem', $n === 0 => 'hoje', $n === 1 => 'amanhã', default => 'em ' . $n . ' dias' };
    };
    $markUrl = route('personal.financial.payments.mark-paid', '__ID__');
    $revUrl = route('personal.financial.payments.reverse', '__ID__');
    $showForm = $errors->any() && old('student_id') !== null;
@endphp
<style>
    .pg { color: #14141c; display: flex; flex-direction: column; gap: 18px; padding-bottom: 30px; }
    .pg-top { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; }
    .pg-top h1 { font-size: 26px; font-weight: 800; letter-spacing: -.02em; }
    .pg-top p { font-size: 14px; color: #6b6b80; margin-top: 2px; }
    .pg-btn { display: inline-flex; align-items: center; gap: 7px; padding: 10px 16px; border-radius: 12px; font-size: 14px; font-weight: 700; border: 1px solid #ececf3; color: #3b3b4f; background: #fff; transition: .12s; white-space: nowrap; }
    .pg-btn:hover { border-color: #c4b5fd; background: #faf8ff; }
    .pg-btn.pri { border: 0; color: #fff; background: linear-gradient(135deg, #22d3ee, #a855f7); box-shadow: 0 8px 20px -10px rgba(139,92,246,.6); }
    .pg-btn.pri:hover { filter: brightness(1.05); }
    .pg-btn svg { width: 16px; height: 16px; }
    .pg-kpis { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
    .pg-kpi { display: block; background: #fff; border: 1px solid #ececf3; border-radius: 20px; padding: 18px 20px; box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); transition: .12s; }
    .pg-kpi:hover { border-color: #ddd6fe; }
    .pg-kpi small { display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: #6b6b80; }
    .pg-kpi small i { width: 8px; height: 8px; border-radius: 50%; }
    .pg-kpi b { display: block; font-size: 28px; font-weight: 800; letter-spacing: -.02em; margin-top: 6px; }
    .pg-kpi span { font-size: 13px; color: #6b6b80; }
    .pg-kpi.alert { border-color: #fecdd3; background: linear-gradient(180deg, #fff, #fff5f6); }
    .pg-kpi.alert b { color: #e11d48; }
    .pg-card { background: #fff; border: 1px solid #ececf3; border-radius: 20px; box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); }
    .pg-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 14px 16px; border-bottom: 1px solid #f1f1f6; }
    .pg-tabs { display: inline-flex; padding: 4px; border-radius: 13px; background: #f3f3f8; gap: 2px; }
    .pg-tabs a { display: inline-flex; align-items: center; gap: 7px; padding: 7px 13px; border-radius: 10px; font-size: 13.5px; font-weight: 700; color: #6b6b80; }
    .pg-tabs a.on { background: #fff; color: #14141c; box-shadow: 0 1px 3px rgba(20,20,40,.1); }
    .pg-tabs a em { font-style: normal; font-size: 11.5px; padding: 1px 7px; border-radius: 99px; background: #e9e9f1; color: #4b4b63; }
    .pg-tabs a.on.red em { background: #ffe4e6; color: #be123c; }
    .pg-search { flex: 1; min-width: 200px; position: relative; }
    .pg-search input { width: 100%; border: 1px solid #ececf3; background: #f7f7fb; border-radius: 12px; padding: 9px 12px 9px 36px; font-size: 14px; }
    .pg-search input:focus { outline: none; border-color: #c4b5fd; background: #fff; box-shadow: 0 0 0 3px rgba(139, 92, 246, .12); }
    .pg-search svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: #9a9ab0; }
    .pg-month { border: 1px solid #ececf3; background: #f7f7fb; border-radius: 12px; padding: 9px 32px 9px 12px; font-size: 13.5px; font-weight: 700; color: #14141c; }
    .pg-sum { padding: 10px 18px; font-size: 13px; color: #6b6b80; border-bottom: 1px solid #f1f1f6; }
    .pg-sum b { color: #14141c; }
    .pg-row { display: grid; grid-template-columns: minmax(0, 2.2fr) minmax(0, 1fr) minmax(0, 1fr) auto; gap: 14px; align-items: center; padding: 13px 18px; border-bottom: 1px solid #f1f1f6; }
    .pg-row:last-child { border-bottom: 0; }
    .pg-row:hover { background: #fbfbfe; }
    .pg-who { display: flex; align-items: center; gap: 12px; min-width: 0; }
    .pg-av { width: 40px; height: 40px; border-radius: 50%; flex-shrink: 0; object-fit: cover; display: grid; place-items: center; font-weight: 800; color: #fff; background: linear-gradient(135deg, #22d3ee, #a855f7); }
    .pg-who a { font-weight: 700; font-size: 14.5px; color: #14141c; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pg-who a:hover { color: #6d28d9; }
    .pg-who small { display: block; font-size: 12.5px; color: #6b6b80; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pg-amt { font-weight: 800; font-size: 15px; }
    .pg-amt small { display: block; margin-top: 3px; }
    .pg-amt s { color: #9a9ab0; font-weight: 600; font-size: 12px; margin-left: 4px; }
    .pg-due { font-size: 13.5px; font-weight: 600; }
    .pg-due small { display: block; font-size: 12px; font-weight: 700; color: #6b6b80; }
    .pg-due.late small { color: #e11d48; }
    .pg-due.soon small { color: #b45309; }
    .pg-act { display: flex; gap: 6px; justify-content: flex-end; }
    .pg-act button, .pg-act a { display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 10px; font-size: 13px; font-weight: 700; border: 1px solid #ececf3; color: #3b3b4f; background: #fff; white-space: nowrap; }
    .pg-act .ok { border: 0; color: #fff; background: #10b981; }
    .pg-act .ok:hover { background: #059669; }
    .pg-act .wa { color: #047857; border-color: #bbf7d0; }
    .pg-act .wa:hover { background: #f0fdf4; }
    .pg-act .rev { color: #9a3412; border-color: #fed7aa; }
    .pg-act .rev:hover { background: #fff7ed; }
    .pg-act svg { width: 15px; height: 15px; }
    .pg-pill { display: inline-block; padding: 2px 9px; border-radius: 99px; font-size: 12px; font-weight: 700; background: #f1f1f6; color: #4b4b63; }
    .pg-pill.pix { background: #ecfeff; color: #0e7490; }
    .pg-pill.cartao { background: #f5f3ff; color: #6d28d9; }
    .pg-pill.dinheiro { background: #f0fdf4; color: #047857; }
    .pg-empty { text-align: center; padding: 46px 20px; color: #6b6b80; font-size: 14px; }
    .pg-empty b { display: block; color: #14141c; font-size: 16px; margin-bottom: 4px; }
    .pg-pages { display: flex; justify-content: space-between; align-items: center; padding: 12px 18px; font-size: 13px; color: #6b6b80; border-top: 1px solid #f1f1f6; }
    .pg-pages a { font-weight: 700; color: #6d28d9; }
    .pg-pages span.off { color: #c4c4d4; font-weight: 700; }
    .pg-modal { position: fixed; inset: 0; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(20,20,40,.45); }
    .pg-box { width: 100%; max-width: 440px; background: #fff; border-radius: 22px; padding: 22px; box-shadow: 0 30px 80px -20px rgba(20,20,40,.45); max-height: 92vh; overflow-y: auto; color: #14141c; }
    .pg-box.wide { max-width: 520px; }
    .pg-box h3 { font-size: 18px; font-weight: 800; }
    .pg-box .sub { font-size: 13.5px; color: #6b6b80; margin: 3px 0 16px; }
    .pg-opts { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
    .pg-opts.two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .pg-opts button { padding: 10px 6px; border: 1px solid #ececf3; border-radius: 12px; font-size: 13.5px; font-weight: 700; color: #4b4b63; background: #fff; }
    .pg-opts button.on { border-color: #8b5cf6; background: #f5f3ff; color: #5b21b6; box-shadow: 0 0 0 2px rgba(139,92,246,.12); }
    .pg-lbl { display: block; font-size: 12.5px; font-weight: 700; color: #4b4b63; margin: 14px 0 6px; }
    .pg-in { width: 100%; border: 1px solid #e2e2ea; border-radius: 12px; padding: 10px 12px; font-size: 14px; background: #fff; color: #14141c; }
    .pg-in:focus { outline: none; border-color: #c4b5fd; box-shadow: 0 0 0 3px rgba(139, 92, 246, .12); }
    .pg-disc { display: flex; gap: 8px; }
    .pg-disc .pg-opts { flex-shrink: 0; grid-template-columns: repeat(2, 48px); }
    .pg-total { margin-top: 16px; padding: 12px 14px; border-radius: 14px; background: linear-gradient(135deg, #ecfeff, #f5f3ff); border: 1px solid #e4dcfd; font-size: 14px; display: flex; justify-content: space-between; align-items: center; }
    .pg-total b { font-size: 18px; font-weight: 800; }
    .pg-hint { margin-top: 10px; padding: 10px 12px; border-radius: 12px; background: #fffbeb; border: 1px solid #fde68a; font-size: 13px; color: #92400e; }
    .pg-hint button { font-weight: 800; color: #6d28d9; text-decoration: underline; }
    .pg-foot { display: flex; justify-content: flex-end; gap: 8px; margin-top: 20px; }
    .pg-err { margin-bottom: 12px; padding: 10px 12px; border-radius: 12px; background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; font-size: 13px; }
    @media (max-width: 900px) {
        .pg-kpis { grid-template-columns: 1fr; }
        .pg-row { grid-template-columns: minmax(0, 1fr) auto; }
        .pg-row .pg-act { grid-column: 1 / -1; justify-content: flex-start; flex-wrap: wrap; }
    }
</style>

<div class="pg" x-data="{
        pay: null, method: 'pix', dType: 'value', dVal: '',
        rev: null,
        form: @js($showForm),
        students: @js($studentsJs),
        st: @js(old('student_id') ? (int) old('student_id') : null),
        amount: @js(old('amount', '')),
        paid: @js(old('paid', '1')),
        fMethod: @js(old('payment_method') ?: 'pix'),
        notes: @js(old('notes', '')),
        svc: @js(old('service_id', '')),
        brl(v) { return 'R$ ' + (Number(v) || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
        get disc() { const d = parseFloat(String(this.dVal).replace(',', '.')) || 0; if (!this.pay) return 0; return this.dType === 'percent' ? Math.min(d, 100) / 100 * this.pay.amount : Math.min(d, this.pay.amount); },
        get student() { return this.students.find(s => s.id === this.st) || null; },
        openPay(p) { this.pay = p; this.method = 'pix'; this.dType = 'value'; this.dVal = ''; },
        payOpen() { const o = this.student.open; this.form = false; this.openPay({ id: o.id, amount: o.amount, name: this.student.name, what: 'Mensalidade · vence ' + o.due }); },
    }" @keydown.escape.window="pay = null; rev = null; form = false">
    @include('personal.financial._nav', ['activeTab' => 'payments', 'light' => true])

    <div class="pg-top">
        <div>
            <h1>Pagamentos</h1>
            <p>Dê baixa, cobre pelo WhatsApp e lance cobranças avulsas.</p>
        </div>
        <button type="button" class="pg-btn pri" style="margin-left:auto" @click="form = true">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M12 5v14m-7-7h14"/></svg>
            Registrar pagamento
        </button>
    </div>

    <div class="pg-kpis">
        <a href="{{ route('personal.financial.payments', ['tab' => 'overdue']) }}" class="pg-kpi {{ $overdueSum > 0 ? 'alert' : '' }}">
            <small><i style="background:#f43f5e"></i>Vencido</small>
            <b>{{ $brl($overdueSum) }}</b>
            <span>{{ $overdueStudents ? $overdueStudents . ' ' . ($overdueStudents === 1 ? 'aluno devendo' : 'alunos devendo') : 'Ninguém nos últimos 5 dias' }}</span>
        </a>
        <a href="{{ route('personal.financial.payments', ['tab' => 'upcoming']) }}" class="pg-kpi">
            <small><i style="background:#f59e0b"></i>Vence em 7 dias</small>
            <b>{{ $brl($weekSum) }}</b>
            <span>{{ $weekCount }} {{ $weekCount === 1 ? 'cobrança' : 'cobranças' }}</span>
        </a>
        <a href="{{ route('personal.financial.payments', ['tab' => 'paid']) }}" class="pg-kpi">
            <small><i style="background:#10b981"></i>Recebido em {{ \Illuminate\Support\Str::lower(now()->translatedFormat('F')) }}</small>
            <b style="color:#047857">{{ $brl($receivedMonth) }}</b>
            <span>{{ $receivedMonthCount }} {{ $receivedMonthCount === 1 ? 'pagamento' : 'pagamentos' }}</span>
        </a>
    </div>

    <div class="pg-card">
        <div class="pg-bar">
            <nav class="pg-tabs">
                <a href="{{ route('personal.financial.payments', array_merge(request()->only('search'), ['tab' => 'overdue'])) }}" class="{{ $tab === 'overdue' ? 'on red' : '' }}">Vencidos <em>{{ $countOverdue }}</em></a>
                <a href="{{ route('personal.financial.payments', array_merge(request()->only('search'), ['tab' => 'upcoming'])) }}" class="{{ $tab === 'upcoming' ? 'on' : '' }}">A vencer <em>{{ $countUpcoming }}</em></a>
                <a href="{{ route('personal.financial.payments', array_merge(request()->only('search'), ['tab' => 'paid'])) }}" class="{{ $tab === 'paid' ? 'on' : '' }}">Pagos</a>
            </nav>
            <form method="GET" action="{{ route('personal.financial.payments') }}" class="pg-search">
                <input type="hidden" name="tab" value="{{ $tab }}">
                @if($tab === 'paid')<input type="hidden" name="mes" value="{{ $mes }}">@endif
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Buscar aluno pelo nome…" aria-label="Buscar aluno">
            </form>
            @if($tab === 'paid')
                <select class="pg-month" aria-label="Mês" onchange="location = @js(route('personal.financial.payments', array_merge(request()->only('search'), ['tab' => 'paid']))) + '&mes=' + this.value">
                    @foreach($paidMonths as $m)
                        <option value="{{ $m }}" @selected($mes === $m)>{{ $monthName($m) }}</option>
                    @endforeach
                    <option value="todos" @selected($mes === 'todos')>Todos os meses</option>
                </select>
            @endif
        </div>

        @if($payments->total() > 0)
            <div class="pg-sum">
                @if($tab === 'overdue') <b>{{ $payments->total() }}</b> {{ $payments->total() === 1 ? 'cobrança vencida' : 'cobranças vencidas' }} · total <b>{{ $brl($listTotal) }}</b>
                @elseif($tab === 'upcoming') <b>{{ $payments->total() }}</b> {{ $payments->total() === 1 ? 'cobrança' : 'cobranças' }} a vencer · total <b>{{ $brl($listTotal) }}</b>
                @else <b>{{ $payments->total() }}</b> {{ $payments->total() === 1 ? 'pagamento' : 'pagamentos' }} {{ $mes === 'todos' ? 'no total' : 'em ' . \Illuminate\Support\Str::lower($monthName($mes)) }} · <b>{{ $brl($listTotal) }}</b>
                @endif
                @if(request('search')) · busca: “{{ request('search') }}” <a href="{{ route('personal.financial.payments', ['tab' => $tab]) }}" style="color:#6d28d9;font-weight:700">limpar</a>@endif
            </div>
        @endif

        @if($tab === 'overdue' && ! request('search'))
            <div class="pg-sum">No {{ \App\Models\StudentPlan::INACTIVE_FROM_DAY }}º dia sem pagamento a cobrança sai daqui e o aluno vai para Inativos. Para achar uma mais antiga, busque pelo nome do aluno.</div>
        @endif

        @forelse($payments as $p)
            @php
                $late = $p->status === 'overdue' || ($p->status === 'pending' && $p->due_date->lt($today));
                $what = $p->studentPlan?->financialPlan?->name ?? ($p->student_plan_id === null ? ($p->service_id ? 'Serviço' : 'Avulso') . ($p->notes ? ' · ' . $p->notes : '') : '—');
                $link = $wa($p);
                $photo = $p->student?->profile_photo_url;
            @endphp
            <div class="pg-row">
                <div class="pg-who">
                    @if($photo)<img class="pg-av" src="{{ $photo }}" alt="">@else<span class="pg-av">{{ mb_substr($p->student?->name ?? '?', 0, 1) }}</span>@endif
                    <div style="min-width:0">
                        <a href="{{ $p->student ? route('personal.students.show', ['student' => $p->student, 'aba' => 'plano']) : '#' }}">{{ $p->student?->name ?? 'Aluno removido' }}</a>
                        <small>{{ $what }}</small>
                    </div>
                </div>
                <div class="pg-amt">
                    {{ $brl($p->amount) }}
                    @if($p->status === 'paid' && $p->original_amount && (float) $p->original_amount > (float) $p->amount)<s>{{ $brl($p->original_amount) }}</s>@endif
                    @if($p->status === 'paid' && $p->payment_method)<small><span class="pg-pill {{ $p->payment_method }}">{{ $methods[$p->payment_method] ?? $p->payment_method }}</span></small>@endif
                </div>
                @if($p->status === 'paid')
                    <div class="pg-due">{{ $p->paid_at?->format('d/m/Y') }}<small>pago · vencia {{ $p->due_date->format('d/m') }}</small></div>
                @else
                    @php $soon = ! $late && $p->due_date->lte($today->copy()->addDays(3)); @endphp
                    <div class="pg-due {{ $late ? 'late' : ($soon ? 'soon' : '') }}">{{ $p->due_date->format('d/m/Y') }}<small>{{ $late ? 'venceu ' : 'vence ' }}{{ $dueTxt($p->due_date) }}</small></div>
                @endif
                <div class="pg-act">
                    @if($p->status === 'paid')
                        <button type="button" class="rev" @click="rev = @js(['id' => $p->id, 'name' => $p->student?->name, 'amount' => $brl($p->amount)])">Estornar</button>
                    @else
                        @if($link)
                            <a class="wa" href="{{ $link }}" target="_blank" rel="noopener" title="Abre o WhatsApp com a mensagem pronta">
                                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.5 14.4c-.3-.1-1.7-.8-2-.9-.3-.1-.5-.1-.7.1-.2.3-.8.9-.9 1.1-.2.2-.3.2-.6.1-.3-.1-1.2-.5-2.3-1.4-.9-.8-1.4-1.7-1.6-2-.2-.3 0-.5.1-.6l.4-.5c.2-.2.2-.3.3-.5.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5 2.5 1 3 .8 3.6.7.6-.1 1.7-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.3zM12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm0 18.2c-1.5 0-3-.4-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1112 20.2z"/></svg>
                                Cobrar
                            </a>
                        @endif
                        <button type="button" class="ok" @click="openPay(@js(['id' => $p->id, 'amount' => (float) $p->amount, 'name' => $p->student?->name, 'what' => $what . ' · ' . ($late ? 'venceu ' : 'vence ') . $p->due_date->format('d/m')]))">Dar baixa</button>
                    @endif
                </div>
            </div>
        @empty
            <div class="pg-empty">
                @if(request('search'))
                    <b>Nada encontrado para “{{ request('search') }}”</b>
                    <a href="{{ route('personal.financial.payments', ['tab' => $tab]) }}" style="color:#6d28d9;font-weight:700">Limpar busca</a>
                @elseif($tab === 'overdue')
                    <b>Nenhum pagamento vencido nos últimos 5 dias</b>
                @elseif($tab === 'upcoming')
                    <b>Nada a vencer</b>As próximas mensalidades aparecem aqui conforme os planos dos alunos.
                @else
                    <b>Nenhum pagamento {{ $mes === 'todos' ? 'registrado' : 'em ' . \Illuminate\Support\Str::lower($monthName($mes)) }}</b>
                @endif
            </div>
        @endforelse

        @if($payments->hasPages())
            <div class="pg-pages">
                @if($payments->onFirstPage())<span class="off">← Anteriores</span>@else<a href="{{ $payments->previousPageUrl() }}">← Anteriores</a>@endif
                <span>Página {{ $payments->currentPage() }} de {{ $payments->lastPage() }}</span>
                @if($payments->hasMorePages())<a href="{{ $payments->nextPageUrl() }}">Próximos →</a>@else<span class="off">Próximos →</span>@endif
            </div>
        @endif
    </div>

    {{-- Modal: dar baixa --}}
    <div class="pg-modal" x-show="pay" x-cloak x-transition.opacity @click.self="pay = null">
        <form class="pg-box" method="POST" :action="pay ? @js($markUrl).replace('__ID__', pay.id) : '#'">
            @csrf @method('PATCH')
            <input type="hidden" name="payment_method" :value="method">
            <input type="hidden" name="discount_type" :value="dType">
            <h3>Dar baixa</h3>
            <p class="sub"><b x-text="pay && pay.name"></b> · <span x-text="pay && pay.what"></span></p>

            <span class="pg-lbl" style="margin-top:0">Como pagou?</span>
            <div class="pg-opts">
                @foreach($methods as $k => $label)
                    <button type="button" :class="method === '{{ $k }}' && 'on'" @click="method = '{{ $k }}'">{{ $label }}</button>
                @endforeach
            </div>

            <span class="pg-lbl">Desconto <span style="font-weight:500;color:#9a9ab0">(opcional)</span></span>
            <div class="pg-disc">
                <div class="pg-opts">
                    <button type="button" :class="dType === 'value' && 'on'" @click="dType = 'value'">R$</button>
                    <button type="button" :class="dType === 'percent' && 'on'" @click="dType = 'percent'">%</button>
                </div>
                <input type="text" inputmode="decimal" name="discount_value" x-model="dVal" class="pg-in" placeholder="0">
            </div>

            <div class="pg-total">
                <span>Valor recebido <s x-show="disc > 0" style="color:#9a9ab0;margin-left:4px" x-text="brl(pay && pay.amount)"></s></span>
                <b x-text="brl(pay ? Math.max(0, pay.amount - disc) : 0)"></b>
            </div>
            <p style="font-size:12.5px;color:#6b6b80;margin-top:10px">Se for mensalidade, o aluno é liberado e o próximo vencimento é lançado sozinho.</p>

            <div class="pg-foot">
                <button type="button" class="pg-btn" @click="pay = null">Cancelar</button>
                <button type="submit" class="pg-btn pri">Confirmar pagamento</button>
            </div>
        </form>
    </div>

    {{-- Modal: estornar --}}
    <div class="pg-modal" x-show="rev" x-cloak x-transition.opacity @click.self="rev = null">
        <form class="pg-box" method="POST" :action="rev ? @js($revUrl).replace('__ID__', rev.id) : '#'">
            @csrf @method('PATCH')
            <h3>Estornar pagamento?</h3>
            <p class="sub"><b x-text="rev && rev.name"></b> · <span x-text="rev && rev.amount"></span></p>
            <p style="font-size:13.5px;color:#3b3b4f">O pagamento volta a ficar em aberto (ou vencido, se a data já passou). Se era mensalidade, a próxima cobrança lançada na baixa é apagada.</p>
            <div class="pg-foot">
                <button type="button" class="pg-btn" @click="rev = null">Cancelar</button>
                <button type="submit" class="pg-btn" style="color:#9a3412;border-color:#fed7aa">Estornar</button>
            </div>
        </form>
    </div>

    {{-- Modal: registrar pagamento / cobrança avulsa --}}
    <div class="pg-modal" x-show="form" x-cloak x-transition.opacity @click.self="form = false">
        <form class="pg-box wide" method="POST" action="{{ route('personal.financial.payments.store') }}">
            @csrf
            <input type="hidden" name="paid" :value="paid">
            <input type="hidden" name="payment_method" :value="paid === '1' ? fMethod : ''">
            <h3>Registrar pagamento</h3>
            <p class="sub">Para aula avulsa, avaliação extra, material… As mensalidades dos planos já entram sozinhas.</p>
            @if($showForm)
                <div class="pg-err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
            @endif

            <label class="pg-lbl" style="margin-top:0">Aluno</label>
            <select name="student_id" class="pg-in" x-model.number="st">
                <option value="">Escolha o aluno…</option>
                <template x-for="s in students" :key="s.id"><option :value="s.id" x-text="s.name" :selected="s.id === st"></option></template>
            </select>
            <div class="pg-hint" x-show="student && student.open" x-cloak>
                <span x-text="student && student.open ? 'Este aluno tem mensalidade em aberto: ' + brl(student.open.amount) + ' (vence ' + student.open.due + ').' : ''"></span>
                Se ele pagou a mensalidade, <button type="button" @click="payOpen()">dê baixa nela</button> em vez de lançar aqui.
            </div>

            <label class="pg-lbl">O que é?</label>
            <input type="hidden" name="service_id" :value="svc">
            @if($services->isNotEmpty())
                <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px">
                    @foreach($services as $sv)
                        <button type="button" class="pg-btn" style="padding:7px 12px;font-size:13px" :style="svc == {{ $sv->id }} && 'border-color:#8b5cf6;background:#f5f3ff;color:#5b21b6'"
                                @click="svc = {{ $sv->id }}; notes = @js($sv->name); amount = @js(number_format((float) $sv->price, 2, ',', ''))">{{ $sv->name }}</button>
                    @endforeach
                </div>
            @endif
            <input type="text" name="notes" x-model="notes" @input="svc = ''" maxlength="120" class="pg-in" placeholder="Ex.: aula avulsa, avaliação física, elástico">

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                <div>
                    <label class="pg-lbl">Valor</label>
                    <input type="text" name="amount" x-model="amount" inputmode="decimal" class="pg-in" placeholder="0,00">
                </div>
                <div>
                    <label class="pg-lbl">Data</label>
                    <input type="date" name="due_date" value="{{ old('due_date', now()->toDateString()) }}" class="pg-in">
                </div>
            </div>

            <span class="pg-lbl">Já pagou?</span>
            <div class="pg-opts two">
                <button type="button" :class="paid === '1' && 'on'" @click="paid = '1'">Sim, já pagou</button>
                <button type="button" :class="paid === '0' && 'on'" @click="paid = '0'">Não, vai pagar</button>
            </div>
            <div class="pg-opts" style="margin-top:8px" x-show="paid === '1'">
                @foreach($methods as $k => $label)
                    <button type="button" :class="fMethod === '{{ $k }}' && 'on'" @click="fMethod = '{{ $k }}'">{{ $label }}</button>
                @endforeach
            </div>

            <div class="pg-foot">
                <button type="button" class="pg-btn" @click="form = false">Cancelar</button>
                <button type="submit" class="pg-btn pri" x-text="paid === '1' ? 'Registrar pagamento' : 'Lançar cobrança'">Registrar</button>
            </div>
        </form>
    </div>
</div>
@endsection
