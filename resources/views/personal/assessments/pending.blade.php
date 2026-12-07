@extends('layouts.app')
@section('title', 'Avaliações')
@section('theme', 'light')

@section('content')
@php
    $first = fn ($name) => \Illuminate\Support\Str::of((string) $name)->explode(' ')->first();
    $personalFirst = $first(auth()->user()->name);
    $wa = function ($st) use ($first, $personalFirst) {
        $d = preg_replace('/\D/', '', (string) $st->phone);
        if (strlen($d) < 10) return null;
        if (strlen($d) <= 11) $d = '55' . $d;
        $msg = $st->state === 'missing'
            ? "Oi, {$first($st->name)}! Tudo bem? Vamos marcar sua primeira avaliação física? Assim a gente acompanha sua evolução direitinho. Qual dia e horário ficam bons pra você? — {$personalFirst}"
            : "Oi, {$first($st->name)}! Tudo bem? Já está na hora da sua reavaliação física (a última foi em {$st->last_date->format('d/m')}). Qual dia e horário ficam bons pra você? — {$personalFirst}";

        return 'https://wa.me/' . $d . '?text=' . rawurlencode($msg);
    };
    $tabs = [
        'overdue' => ['Atrasadas', 'passou do prazo', '#f43f5e'],
        'soon'    => ['Vencem em 7 dias', 'avise antes de atrasar', '#f59e0b'],
        'missing' => ['Sem avaliação', 'nunca avaliaram', '#8b5cf6'],
        'ok'      => ['Em dia', 'dentro do prazo', '#10b981'],
    ];
    $titles = [
        'overdue' => 'Alunos com a avaliação atrasada, do mais atrasado para o menos.',
        'soon'    => 'Alunos que precisam de avaliação nos próximos 7 dias.',
        'missing' => 'Alunos que ainda não fizeram nenhuma avaliação, de quem espera há mais tempo.',
        'ok'      => 'Alunos com a avaliação dentro do prazo, do que vence antes para o que vence depois.',
    ];
    $pct = $total ? round($counts['ok'] / $total * 100) : 0;
    $agendaErr = $errors->has('starts_at') || $errors->has('type') || $errors->has('student_id');
    $oldStudent = old('student_id') ? (int) old('student_id') : null;
    $oldName = $oldStudent ? $list->firstWhere('id', $oldStudent)?->name : null;
@endphp
<style>
    .av { color: #14141c; display: flex; flex-direction: column; gap: 18px; padding-bottom: 30px; }
    .av-top { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 14px; }
    .av-top h1 { font-size: 26px; font-weight: 800; letter-spacing: -.02em; }
    .av-top p { font-size: 14px; color: #6b6b80; margin-top: 2px; }
    .av-health { margin-left: auto; display: flex; align-items: center; gap: 12px; background: #fff; border: 1px solid #ececf3; border-radius: 16px; padding: 10px 16px; }
    .av-ring { width: 46px; height: 46px; border-radius: 50%; display: grid; place-items: center; background: conic-gradient(#10b981 calc(var(--p) * 1%), #f1f1f6 0); }
    .av-ring span { width: 36px; height: 36px; border-radius: 50%; background: #fff; display: grid; place-items: center; font-size: 11.5px; font-weight: 800; }
    .av-health b { display: block; font-size: 14px; font-weight: 800; }
    .av-health small { font-size: 12.5px; color: #6b6b80; }
    .av-tabs { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    .av-tab { display: block; background: #fff; border: 1px solid #ececf3; border-radius: 20px; padding: 16px 18px; box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); transition: .12s; position: relative; overflow: hidden; }
    .av-tab:hover { border-color: #ddd6fe; }
    .av-tab.on { border-color: var(--c); box-shadow: 0 0 0 3px color-mix(in srgb, var(--c) 14%, transparent), 0 10px 30px -18px rgba(20,20,40,.18); }
    .av-tab.on::after { content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 4px; background: var(--c); }
    .av-tab small { display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: #6b6b80; }
    .av-tab small i { width: 8px; height: 8px; border-radius: 50%; background: var(--c); }
    .av-tab b { display: block; font-size: 30px; font-weight: 800; letter-spacing: -.02em; margin-top: 4px; }
    .av-tab span { font-size: 13px; color: #6b6b80; }
    .av-card { background: #fff; border: 1px solid #ececf3; border-radius: 20px; box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); }
    .av-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 14px; padding: 14px 18px; border-bottom: 1px solid #f1f1f6; }
    .av-bar p { font-size: 13.5px; color: #6b6b80; }
    .av-search { margin-left: auto; position: relative; width: 280px; max-width: 100%; }
    .av-search input { width: 100%; border: 1px solid #ececf3; background: #f7f7fb; border-radius: 12px; padding: 9px 12px 9px 36px; font-size: 14px; }
    .av-search input:focus { outline: none; border-color: #c4b5fd; background: #fff; box-shadow: 0 0 0 3px rgba(139, 92, 246, .12); }
    .av-search svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: #9a9ab0; }
    .av-row { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1.3fr) minmax(0, 1.1fr) 330px; gap: 14px; align-items: center; padding: 13px 18px; border-bottom: 1px solid #f1f1f6; }
    .av-row:last-child { border-bottom: 0; }
    .av-row:hover { background: #fbfbfe; }
    .av-who { display: flex; align-items: center; gap: 12px; min-width: 0; }
    .av-av { width: 42px; height: 42px; border-radius: 50%; flex-shrink: 0; object-fit: cover; display: grid; place-items: center; font-weight: 800; color: #fff; background: linear-gradient(135deg, #22d3ee, #a855f7); }
    .av-who a { font-weight: 700; font-size: 14.5px; color: #14141c; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .av-who a:hover { color: #6d28d9; }
    .av-who small { display: block; font-size: 12.5px; color: #6b6b80; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .av-last { font-size: 13.5px; font-weight: 600; }
    .av-last small { display: block; font-size: 12px; color: #6b6b80; font-weight: 500; }
    .av-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 99px; font-size: 12.5px; font-weight: 800; }
    .av-chip.overdue { background: #ffe4e6; color: #be123c; }
    .av-chip.overdue.hard { background: #e11d48; color: #fff; }
    .av-chip.soon { background: #fef3c7; color: #92400e; }
    .av-chip.missing { background: #f3e8ff; color: #6b21a8; }
    .av-chip.ok { background: #dcfce7; color: #047857; }
    .av-sched { display: flex; align-items: center; gap: 6px; margin-top: 6px; font-size: 12.5px; font-weight: 700; color: #047857; }
    .av-sched svg { width: 14px; height: 14px; }
    .av-act { display: flex; gap: 6px; justify-content: flex-end; }
    .av-act a, .av-act button { display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 10px; font-size: 13px; font-weight: 700; border: 1px solid #ececf3; color: #3b3b4f; background: #fff; white-space: nowrap; }
    .av-act a:hover, .av-act button:hover { border-color: #c4b5fd; background: #faf8ff; }
    .av-act .wa { color: #047857; border-color: #bbf7d0; }
    .av-act .wa:hover { background: #f0fdf4; border-color: #86efac; }
    .av-act .pri { border: 0; color: #fff; background: linear-gradient(135deg, #22d3ee, #a855f7); }
    .av-act .pri:hover { filter: brightness(1.05); background: linear-gradient(135deg, #22d3ee, #a855f7); }
    .av-act svg { width: 15px; height: 15px; }
    .av-empty { text-align: center; padding: 50px 20px; color: #6b6b80; font-size: 14px; }
    .av-empty .ic { width: 54px; height: 54px; margin: 0 auto 12px; border-radius: 16px; display: grid; place-items: center; color: #fff; background: linear-gradient(135deg, #34d399, #10b981); font-size: 24px; }
    .av-empty b { display: block; color: #14141c; font-size: 16px; margin-bottom: 4px; }
    .av-modal { position: fixed; inset: 0; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(20,20,40,.45); }
    .av-box { width: 100%; max-width: 420px; background: #fff; border-radius: 22px; padding: 22px; box-shadow: 0 30px 80px -20px rgba(20,20,40,.45); color: #14141c; }
    .av-box h3 { font-size: 18px; font-weight: 800; }
    .av-box .sub { font-size: 13.5px; color: #6b6b80; margin: 3px 0 14px; }
    .av-lbl { display: block; font-size: 12.5px; font-weight: 700; color: #4b4b63; margin: 12px 0 6px; }
    .av-in { width: 100%; border: 1px solid #e2e2ea; border-radius: 12px; padding: 10px 12px; font-size: 14px; background: #fff; color: #14141c; }
    .av-in:focus { outline: none; border-color: #c4b5fd; box-shadow: 0 0 0 3px rgba(139, 92, 246, .12); }
    .av-quick { display: flex; flex-wrap: wrap; gap: 6px; }
    .av-quick button { padding: 6px 11px; border-radius: 99px; border: 1px solid #ececf3; font-size: 12.5px; font-weight: 700; color: #4b4b63; background: #fff; }
    .av-quick button.on { border-color: #8b5cf6; background: #f5f3ff; color: #5b21b6; }
    .av-foot { display: flex; justify-content: flex-end; gap: 8px; margin-top: 20px; }
    .av-btn { padding: 10px 16px; border-radius: 12px; font-size: 14px; font-weight: 700; border: 1px solid #ececf3; color: #3b3b4f; background: #fff; }
    .av-btn.pri { border: 0; color: #fff; background: linear-gradient(135deg, #22d3ee, #a855f7); }
    .av-err { margin-bottom: 10px; padding: 10px 12px; border-radius: 12px; background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; font-size: 13px; }
    @media (max-width: 1100px) { .av-tabs { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 900px) {
        .av-health { margin-left: 0; }
        .av-row { grid-template-columns: minmax(0, 1fr) auto; }
        .av-row .av-act { grid-column: 1 / -1; justify-content: flex-start; flex-wrap: wrap; }
        .av-search { margin-left: 0; width: 100%; }
    }
</style>

<div class="av" x-data="{
        ag: @js($agendaErr && $oldStudent ? ['id' => $oldStudent, 'name' => $oldName] : null),
        date: @js(old('date', now()->addDay()->toDateString())),
        time: @js(old('time', '08:00')),
        day(n) { const d = new Date(); d.setDate(d.getDate() + n); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); },
    }" @keydown.escape.window="ag = null">
    <div class="av-top">
        <div>
            <h1>Avaliações</h1>
            <p>{{ $titles[$type] }}</p>
        </div>
        <a href="{{ route('personal.assessments.pending', ['type' => 'ok']) }}" class="av-health" title="Ver os alunos em dia">
            <div class="av-ring" style="--p: {{ $pct }}"><span>{{ $pct }}%</span></div>
            <div><b>{{ $pct }}% dos alunos em dia</b><small>{{ $counts['ok'] }} de {{ $total }} com a avaliação no prazo</small></div>
        </a>
    </div>

    <div class="av-tabs">
        @foreach($tabs as $k => [$label, $hint, $color])
            <a href="{{ route('personal.assessments.pending', ['type' => $k]) }}" class="av-tab {{ $type === $k ? 'on' : '' }}" style="--c: {{ $color }}">
                <small><i></i>{{ $label }}</small>
                <b>{{ $counts[$k] }}</b>
                <span>{{ $counts[$k] === 1 ? 'aluno' : 'alunos' }} · {{ $hint }}</span>
            </a>
        @endforeach
    </div>

    <div class="av-card">
        <div class="av-bar">
            <p>
                <b style="color:#14141c">{{ $list->count() }}</b> {{ $list->count() === 1 ? 'aluno' : 'alunos' }}
                @if($scheduledCount) · <span style="color:#047857;font-weight:700">{{ $scheduledCount }} já {{ $scheduledCount === 1 ? 'marcado' : 'marcados' }} na agenda</span>@endif
                @if($search) · busca: “{{ $search }}” <a href="{{ route('personal.assessments.pending', ['type' => $type]) }}" style="color:#6d28d9;font-weight:700">limpar</a>@endif
            </p>
            <form method="GET" action="{{ route('personal.assessments.pending') }}" class="av-search">
                <input type="hidden" name="type" value="{{ $type }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="search" name="search" value="{{ $search }}" placeholder="Buscar aluno pelo nome…" aria-label="Buscar aluno">
            </form>
        </div>

        @forelse($list as $st)
            @php $link = $wa($st); $photo = $st->profile_photo_url; @endphp
            <div class="av-row">
                <div class="av-who">
                    @if($photo)<img class="av-av" src="{{ $photo }}" alt="">@else<span class="av-av">{{ mb_substr($st->name, 0, 1) }}</span>@endif
                    <div style="min-width:0">
                        <a href="{{ route('personal.students.show', ['student' => $st->id, 'aba' => 'evolucao']) }}">{{ $st->name }}</a>
                        <small>avalia a cada {{ $st->freq }} dias{{ $st->count ? ' · ' . $st->count . ' ' . ($st->count === 1 ? 'avaliação' : 'avaliações') : '' }}</small>
                    </div>
                </div>

                <div class="av-last">
                    @if($st->last_date)
                        Última em {{ $st->last_date->format('d/m/Y') }}
                        <small>{{ $st->last_weight ? number_format((float) $st->last_weight, 1, ',', '.') . ' kg · ' : '' }}era para {{ $st->next_due->format('d/m') }}</small>
                    @else
                        Nunca avaliado
                        <small>aluno desde {{ $st->created_at?->format('d/m/Y') }}</small>
                    @endif
                </div>

                <div>
                    @if($st->state === 'overdue')
                        <span class="av-chip overdue {{ -$st->days > 60 ? 'hard' : '' }}">{{ -$st->days }} {{ -$st->days === 1 ? 'dia' : 'dias' }} de atraso</span>
                    @elseif($st->state === 'ok')
                        <span class="av-chip ok">próxima em {{ $st->next_due->format('d/m') }} · {{ $st->days }} dias</span>
                    @elseif($st->state === 'soon')
                        <span class="av-chip soon">{{ $st->days === 0 ? 'vence hoje' : ($st->days === 1 ? 'vence amanhã' : 'vence em ' . $st->days . ' dias') }}</span>
                    @else
                        <span class="av-chip missing">esperando há {{ $st->waiting }} {{ $st->waiting === 1 ? 'dia' : 'dias' }}</span>
                    @endif
                    @if($st->scheduled_at)
                        <div class="av-sched"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M5 13l4 4L19 7"/></svg>Marcada {{ $st->scheduled_at->isToday() ? 'hoje' : ($st->scheduled_at->isTomorrow() ? 'amanhã' : $st->scheduled_at->format('d/m')) }} às {{ $st->scheduled_at->format('H:i') }}</div>
                    @endif
                </div>

                <div class="av-act">
                    @if($link && ! $st->scheduled_at && $st->state !== 'ok')
                        <a class="wa" href="{{ $link }}" target="_blank" rel="noopener" title="Abre o WhatsApp com a mensagem pronta">
                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.5 14.4c-.3-.1-1.7-.8-2-.9-.3-.1-.5-.1-.7.1-.2.3-.8.9-.9 1.1-.2.2-.3.2-.6.1-.3-.1-1.2-.5-2.3-1.4-.9-.8-1.4-1.7-1.6-2-.2-.3 0-.5.1-.6l.4-.5c.2-.2.2-.3.3-.5.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5 2.5 1 3 .8 3.6.7.6-.1 1.7-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.3zM12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm0 18.2c-1.5 0-3-.4-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1112 20.2z"/></svg>
                            Chamar
                        </a>
                    @endif
                    @unless($st->scheduled_at)
                        <button type="button" @click="ag = @js(['id' => $st->id, 'name' => $st->name])">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            Marcar
                        </button>
                    @endunless
                    <a class="pri" href="{{ route('personal.measurements.create', $st->id) }}">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M12 5v14m-7-7h14"/></svg>
                        Avaliar agora
                    </a>
                </div>
            </div>
        @empty
            <div class="av-empty">
                @if($search)
                    <b>Ninguém encontrado para “{{ $search }}”</b>
                    <a href="{{ route('personal.assessments.pending', ['type' => $type]) }}" style="color:#6d28d9;font-weight:700">Limpar busca</a>
                @else
                    <div class="ic">✓</div>
                    <b>{{ ['overdue' => 'Nenhuma avaliação atrasada', 'soon' => 'Nada vencendo nos próximos 7 dias', 'missing' => 'Todos os alunos já foram avaliados', 'ok' => 'Nenhum aluno em dia ainda'][$type] }}</b>
                    {{ $type === 'ok' ? 'Quando um aluno fizer a avaliação no prazo, ele aparece aqui.' : 'Bom trabalho!' }}
                @endif
            </div>
        @endforelse
    </div>

    {{-- Marcar avaliação na agenda --}}
    <div class="av-modal" x-show="ag" x-cloak x-transition.opacity @click.self="ag = null">
        <form class="av-box" method="POST" action="{{ route('personal.agenda.store') }}">
            @csrf
            <input type="hidden" name="type" value="avaliacao">
            <input type="hidden" name="voltar" value="avaliacoes">
            <input type="hidden" name="student_id" :value="ag && ag.id">
            <h3>Marcar avaliação</h3>
            <p class="sub"><b x-text="ag && ag.name"></b> · fica anotada na sua agenda.</p>
            @if($agendaErr)<div class="av-err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

            <span class="av-lbl" style="margin-top:0">Dia</span>
            <div class="av-quick" style="margin-bottom:8px">
                <button type="button" :class="date === day(0) && 'on'" @click="date = day(0)">Hoje</button>
                <button type="button" :class="date === day(1) && 'on'" @click="date = day(1)">Amanhã</button>
                <button type="button" :class="date === day(2) && 'on'" @click="date = day(2)">Depois de amanhã</button>
            </div>
            <input type="date" name="date" x-model="date" class="av-in">

            <label class="av-lbl">Horário</label>
            <input type="time" name="time" x-model="time" class="av-in">

            <label class="av-lbl">Observação <span style="font-weight:500;color:#9a9ab0">(opcional)</span></label>
            <input type="text" name="notes" maxlength="500" class="av-in" placeholder="Ex.: vir de jejum, trazer roupa de banho">

            <div class="av-foot">
                <button type="button" class="av-btn" @click="ag = null">Cancelar</button>
                <button type="submit" class="av-btn pri">Marcar na agenda</button>
            </div>
        </form>
    </div>
</div>
@endsection
