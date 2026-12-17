@extends('layouts.app')

@section('theme', 'light')

@section('content')
@php
    $typeChip = ['avaliacao' => 'c-violet', 'aula' => 'c-cyan', 'reposicao' => 'c-blue', 'consulta' => 'c-amber', 'outro' => 'c-rose'];
    $field = 'width:100%;border:1px solid #e4e4ee;border-radius:10px;padding:10px 12px;font-size:14px;color:#0b0b12;background:#fff;';
    $label = 'display:block;font-size:12px;font-weight:700;color:#55556a;margin-bottom:6px;';
@endphp
<div style="padding-top:24px;display:flex;flex-direction:column;gap:24px;">
    <div style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:12px;">
        <div>
            <span class="apx-eyebrow">Agenda</span>
            <h1 style="margin-top:6px;font-size:28px;font-weight:800;color:#0b0b12;letter-spacing:-.02em;">{{ $view === 'semana' ? 'Sua semana' : 'Seus compromissos' }}</h1>
            <p style="margin-top:6px;font-size:14px;color:#6b6b80;">{{ $view === 'semana' ? 'Os horários fixos dos alunos, como na sua planilha, e os compromissos desta semana.' : 'Anote aqui ou mande para o assessor Apex no WhatsApp. Você recebe um lembrete no WhatsApp 1 hora antes.' }}</p>
        </div>
        <div class="apx-seg wk-noprint">
            <a href="{{ route('personal.agenda.index') }}" class="apx-seg-btn {{ $view === 'semana' ? 'is-on' : '' }}">Horários da semana</a>
            <a href="{{ route('personal.agenda.index', ['ver' => 'compromissos']) }}" class="apx-seg-btn {{ $view === 'compromissos' ? 'is-on' : '' }}">Compromissos</a>
        </div>
    </div>

    @if($errors->any())
        <div style="border:1px solid rgba(225,29,72,.3);background:rgba(225,29,72,.06);border-radius:12px;padding:12px 16px;font-size:14px;color:#be123c;">
            {{ $errors->first() }}
        </div>
    @endif

    @if($view === 'semana')
    {{-- ═══ Semana: horários fixos (a planilha) + compromissos desta semana ═══ --}}
    @php
        $slots = $slots->toBase(); $weekEvents = $weekEvents->toBase();
        $usedDays = $slots->pluck('weekday')->merge($weekEvents->map(fn ($e) => $e->starts_at->dayOfWeekIso))->unique();
        $showDays = collect(range(1, 6))->merge($usedDays->contains(7) ? [7] : [])->values();
        $rows = $slots->map(fn ($s) => $s->time())->merge($weekEvents->map(fn ($e) => $e->starts_at->format('H:i')))->unique()->sort()->values();
        $grid = [];
        foreach ($slots as $s) { $grid[$s->time()][$s->weekday][] = ['k' => 'fixo', 's' => $s]; }
        foreach ($weekEvents as $e) { $grid[$e->starts_at->format('H:i')][$e->starts_at->dayOfWeekIso][] = ['k' => 'evento', 'e' => $e]; }
        $people = $slots->map(fn ($s) => $s->student_id ? 's' . $s->student_id : 'n' . $s->person_name)->unique()->count();
        $slotsJs = $slots->mapWithKeys(fn ($s) => [$s->id => [
            'id' => $s->id, 'name' => $s->personLabel(), 'weekday' => $s->weekday, 'time' => $s->time(),
            'duration' => $s->duration_min, 'notes' => $s->notes,
            'days' => $slots->filter(fn ($o) => $o->time() === $s->time() && ($s->student_id ? $o->student_id === $s->student_id : (! $o->student_id && $o->person_name === $s->person_name)))
                ->sortBy('weekday')->map(fn ($o) => \App\Models\WeeklySlot::SHORT[$o->weekday])->values(),
        ]]);
        $palette = ['#8b5cf6', '#06b6d4', '#f59e0b', '#10b981', '#ec4899', '#3b82f6', '#ef4444', '#14b8a6', '#a855f7', '#f97316'];
        $colorOf = fn ($s) => $palette[($s->student_id ?? crc32((string) $s->person_name)) % count($palette)];
    @endphp
    <style>
        .wk-grid-wrap { overflow-x: auto; }
        .wk { width: 100%; border-collapse: separate; border-spacing: 0; min-width: 640px; table-layout: fixed; }
        .wk th { font-size: 12px; font-weight: 800; color: #55556a; text-transform: uppercase; letter-spacing: .06em; padding: 12px 8px; border-bottom: 1px solid #ececf3; background: #fafafc; position: sticky; top: 0; }
        .wk th small { display: block; font-size: 11px; font-weight: 600; color: #9a9ab0; letter-spacing: 0; text-transform: none; margin-top: 2px; }
        .wk th.today { color: #6d28d9; background: #f5f3ff; }
        .wk td { vertical-align: top; padding: 6px; border-bottom: 1px solid #f3f3f8; border-left: 1px solid #f3f3f8; }
        .wk td.today { background: #fbfaff; }
        .wk td.hr { border-left: 0; font-size: 14px; font-weight: 800; color: #0b0b12; padding: 12px 10px; white-space: nowrap; }
        .wk-chip { display: block; width: 100%; text-align: left; border-radius: 10px; padding: 7px 9px; margin-bottom: 5px; font-size: 12.5px; font-weight: 700; color: #1f1f2e; background: #f6f5ff; border-left: 4px solid var(--c, #8b5cf6); line-height: 1.25; transition: .12s; }
        .wk-chip:hover { filter: brightness(.97); transform: translateY(-1px); }
        .wk-chip small { display: block; font-size: 11px; font-weight: 600; color: #6b6b80; margin-top: 1px; }
        .wk-chip.ev { background: #ecfeff; border-left-color: #06b6d4; border-left-style: dashed; cursor: default; }
        .wk-empty { padding: 46px 20px; text-align: center; }
        .wk-days { display: flex; flex-wrap: wrap; gap: 6px; }
        .wk-days label { cursor: pointer; }
        .wk-days input { position: absolute; opacity: 0; pointer-events: none; }
        .wk-days span { display: inline-flex; align-items: center; justify-content: center; min-width: 46px; padding: 8px 10px; border-radius: 10px; border: 1px solid #e4e4ee; font-size: 13px; font-weight: 700; color: #55556a; background: #fff; }
        .wk-days input:checked + span { border-color: #8b5cf6; background: #f5f3ff; color: #5b21b6; box-shadow: 0 0 0 2px rgba(139,92,246,.15); }
        .wk-modal { position: fixed; inset: 0; z-index: 80; background: rgba(15, 15, 30, .45); display: flex; align-items: center; justify-content: center; padding: 16px; }
        .wk-box { background: #fff; border-radius: 18px; width: 100%; max-width: 420px; padding: 22px; box-shadow: 0 30px 60px -20px rgba(0,0,0,.35); }
        .wk-legend { display: flex; gap: 16px; flex-wrap: wrap; font-size: 12.5px; color: #6b6b80; padding: 12px 22px; border-top: 1px solid #f3f3f8; }
        .wk-legend i { display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; }
        @media print {
            aside, header, .wk-noprint, .apx-sidebar, nav { display: none !important; }
            .apx-agenda-grid { display: block !important; }
            .wk { min-width: 0; }
            .wk-chip { break-inside: avoid; }
        }
    </style>

    <div class="apx-agenda-grid" x-data="{ edit: null, slots: @js($slotsJs), open(id) { this.edit = JSON.parse(JSON.stringify(this.slots[id])); } }">
        {{-- Adicionar horário fixo --}}
        <section class="apx-card wk-noprint" style="padding:22px;">
            <h2 class="apx-card-title" style="margin-bottom:6px;">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Adicionar horário fixo
            </h2>
            <p style="font-size:13px;color:#6b6b80;margin-bottom:16px;">Ex.: João, segunda, quarta e sexta às 07:00. Fica na grade toda semana.</p>
            <form method="POST" action="{{ route('personal.agenda.slots.store') }}" style="display:flex;flex-direction:column;gap:14px;" x-data="{ aluno: @js((string) old('student_id', '')) }">
                @csrf
                <div>
                    <label style="{{ $label }}">Aluno</label>
                    <select name="student_id" x-model="aluno" style="{{ $field }}">
                        <option value="">Outra pessoa (sem cadastro)</option>
                        @foreach($students as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div x-show="aluno === ''">
                    <label style="{{ $label }}">Nome</label>
                    <input type="text" name="person_name" value="{{ old('person_name') }}" maxlength="120" placeholder="Ex.: Pedro" style="{{ $field }}">
                </div>
                <div>
                    <label style="{{ $label }}">Dias da semana</label>
                    <div class="wk-days">
                        @foreach(\App\Models\WeeklySlot::SHORT as $n => $d)
                            <label><input type="checkbox" name="weekdays[]" value="{{ $n }}" @checked(in_array($n, (array) old('weekdays', []))) ><span>{{ $d }}</span></label>
                        @endforeach
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div>
                        <label style="{{ $label }}">Hora</label>
                        <input type="time" name="time" value="{{ old('time', '07:00') }}" required style="{{ $field }}">
                    </div>
                    <div>
                        <label style="{{ $label }}">Duração</label>
                        <select name="duration_min" style="{{ $field }}">
                            @foreach([30 => '30 min', 45 => '45 min', 60 => '1 hora', 90 => '1h30', 120 => '2 horas'] as $v => $t)
                                <option value="{{ $v }}" @selected((int) old('duration_min', 60) === $v)>{{ $t }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label style="{{ $label }}">Observação (opcional)</label>
                    <input type="text" name="notes" value="{{ old('notes') }}" maxlength="200" placeholder="Ex.: academia do centro" style="{{ $field }}">
                </div>
                <button type="submit" class="apx-btn apx-btn-primary">Adicionar à grade</button>
            </form>
        </section>

        {{-- Grade --}}
        <section class="apx-card">
            <div class="apx-card-head" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <h2 class="apx-card-title">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18M10 3v18M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    Horários da semana
                </h2>
                <span style="font-size:12.5px;color:#6b6b80;">{{ $people }} {{ $people === 1 ? 'aluno' : 'alunos' }} · {{ $slots->count() }} {{ $slots->count() === 1 ? 'aula' : 'aulas' }} por semana</span>
                <button type="button" onclick="window.print()" class="apx-btn-soft wk-noprint" style="margin-left:auto;">Imprimir</button>
            </div>

            @if($rows->isEmpty())
                <div class="wk-empty">
                    <p style="font-size:15px;font-weight:700;color:#0b0b12;">Sua grade ainda está vazia</p>
                    <p style="margin-top:6px;font-size:13px;color:#8a8aa0;">Adicione os horários fixos dos alunos ao lado. Os compromissos avulsos desta semana também aparecem aqui.</p>
                </div>
            @else
                <div class="wk-grid-wrap">
                    <table class="wk">
                        <thead>
                            <tr>
                                <th style="text-align:left;width:64px;">Hora</th>
                                @foreach($showDays as $d)
                                    @php $date = $weekStart->copy()->addDays($d - 1); @endphp
                                    <th class="{{ $date->isToday() ? 'today' : '' }}">{{ \App\Models\WeeklySlot::SHORT[$d] }}<small>{{ $date->format('d/m') }}{{ $date->isToday() ? ' · hoje' : '' }}</small></th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rows as $hr)
                                <tr>
                                    <td class="hr">{{ $hr }}</td>
                                    @foreach($showDays as $d)
                                        @php $isToday = $weekStart->copy()->addDays($d - 1)->isToday(); @endphp
                                        <td class="{{ $isToday ? 'today' : '' }}">
                                            @foreach($grid[$hr][$d] ?? [] as $item)
                                                @if($item['k'] === 'fixo')
                                                    @php $s = $item['s']; @endphp
                                                    <button type="button" class="wk-chip" style="--c: {{ $colorOf($s) }}" @click="open({{ $s->id }})" title="Clique para mudar ou remover">
                                                        {{ $s->personLabel() }}
                                                        <small>até {{ $s->endTime() }}{{ $s->notes ? ' · ' . \Illuminate\Support\Str::limit($s->notes, 22) : '' }}</small>
                                                    </button>
                                                @else
                                                    @php $e = $item['e']; @endphp
                                                    <div class="wk-chip ev" title="{{ $e->title }}" style="{{ $e->status === 'done' ? 'opacity:.55' : '' }}">
                                                        {{ $e->personLabel() ?? $e->title }}
                                                        <small>{{ $e->typeLabel() }} · só nesta semana</small>
                                                    </div>
                                                @endif
                                            @endforeach
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="wk-legend">
                    <span><i style="background:#f6f5ff;border-left:4px solid #8b5cf6"></i>Horário fixo (toda semana)</span>
                    <span><i style="background:#ecfeff;border-left:4px dashed #06b6d4"></i>Compromisso avulso desta semana</span>
                </div>
            @endif
        </section>

        {{-- Mudar / remover um horário --}}
        <div class="wk-modal" x-show="edit" x-cloak @keydown.escape.window="edit = null" @click.self="edit = null">
            <template x-if="edit">
                <div class="wk-box">
                    <p style="font-size:12px;font-weight:700;color:#8b5cf6;text-transform:uppercase;letter-spacing:.1em;">Horário fixo</p>
                    <h3 style="font-size:19px;font-weight:800;margin:4px 0 2px;" x-text="edit.name"></h3>
                    <p style="font-size:13px;color:#6b6b80;margin-bottom:16px;">Dias: <b x-text="edit.days.join(', ')"></b> às <b x-text="slots[edit.id].time"></b></p>
                    <form method="POST" :action="'{{ url('personal/agenda/horarios') }}/' + edit.id" style="display:flex;flex-direction:column;gap:12px;">
                        @csrf @method('PUT')
                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;">
                            <div>
                                <label style="{{ $label }}">Dia</label>
                                <select name="weekday" x-model.number="edit.weekday" style="{{ $field }}">
                                    @foreach(\App\Models\WeeklySlot::SHORT as $n => $d)<option value="{{ $n }}">{{ $d }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label style="{{ $label }}">Hora</label>
                                <input type="time" name="time" x-model="edit.time" required style="{{ $field }}">
                            </div>
                            <div>
                                <label style="{{ $label }}">Min</label>
                                <input type="number" name="duration_min" x-model="edit.duration" min="15" max="300" step="5" style="{{ $field }}">
                            </div>
                        </div>
                        <div>
                            <label style="{{ $label }}">Observação</label>
                            <input type="text" name="notes" x-model="edit.notes" maxlength="200" style="{{ $field }}">
                        </div>
                        <label x-show="edit.days.length > 1" style="display:flex;gap:8px;align-items:center;font-size:13px;color:#2a2a38;">
                            <input type="checkbox" name="all_days" value="1"> Mudar a hora em todos os dias (<span x-text="edit.days.join(', ')"></span>)
                        </label>
                        <div style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;margin-top:4px;">
                            <button type="button" class="apx-btn-soft" @click="edit = null">Cancelar</button>
                            <button type="submit" class="apx-btn apx-btn-primary">Salvar</button>
                        </div>
                    </form>
                    <div style="border-top:1px solid #f3f3f8;margin-top:16px;padding-top:14px;display:flex;gap:8px;flex-wrap:wrap;">
                        <form method="POST" :action="'{{ url('personal/agenda/horarios') }}/' + edit.id" onsubmit="return confirm('Remover só este dia da grade?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="apx-btn-soft" style="color:#e11d48;">Remover só este dia</button>
                        </form>
                        <form method="POST" :action="'{{ url('personal/agenda/horarios') }}/' + edit.id" x-show="edit.days.length > 1" onsubmit="return confirm('Remover todos os dias deste aluno neste horário?')">
                            @csrf @method('DELETE')
                            <input type="hidden" name="all_days" value="1">
                            <button type="submit" class="apx-btn-soft" style="color:#e11d48;">Remover todos os dias</button>
                        </form>
                    </div>
                </div>
            </template>
        </div>
    </div>

    @else
    <div class="apx-agenda-grid">
        {{-- Novo compromisso --}}
        <section class="apx-card" style="padding:22px;">
            <h2 class="apx-card-title" style="margin-bottom:16px;">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Novo compromisso
            </h2>
            <form method="POST" action="{{ route('personal.agenda.store') }}" style="display:flex;flex-direction:column;gap:14px;">
                @csrf
                <div>
                    <label style="{{ $label }}">Tipo</label>
                    <select name="type" style="{{ $field }}">
                        @foreach($types as $key => $name)
                            <option value="{{ $key }}" @selected(old('type', 'avaliacao') === $key)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="{{ $label }}">Aluno</label>
                    <select name="student_id" style="{{ $field }}">
                        <option value="">Outra pessoa / sem aluno</option>
                        @foreach($students as $s)
                            <option value="{{ $s->id }}" @selected((string) old('student_id') === (string) $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="{{ $label }}">Nome (se não for aluno cadastrado)</label>
                    <input type="text" name="person_name" value="{{ old('person_name') }}" maxlength="120" placeholder="Ex.: Pedro (aula experimental)" style="{{ $field }}">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div>
                        <label style="{{ $label }}">Data</label>
                        <input type="date" name="date" data-calendar="light" value="{{ old('date', now()->format('Y-m-d')) }}" required style="{{ $field }}">
                    </div>
                    <div>
                        <label style="{{ $label }}">Hora</label>
                        <input type="time" name="time" value="{{ old('time', '08:00') }}" required style="{{ $field }}">
                    </div>
                </div>
                <div>
                    <label style="{{ $label }}">Título (opcional)</label>
                    <input type="text" name="title" value="{{ old('title') }}" maxlength="160" placeholder="Se deixar vazio: tipo + nome do aluno" style="{{ $field }}">
                </div>
                <div>
                    <label style="{{ $label }}">Observação (opcional)</label>
                    <textarea name="notes" rows="2" maxlength="500" style="{{ $field }}resize:vertical;">{{ old('notes') }}</textarea>
                </div>
                <button type="submit" class="apx-btn apx-btn-primary">Anotar na agenda</button>
            </form>
        </section>

        {{-- Próximos compromissos --}}
        <section class="apx-card">
            <div class="apx-card-head">
                <h2 class="apx-card-title">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    Próximos compromissos
                </h2>
            </div>
            @forelse($days as $day => $events)
                @php $d = \Illuminate\Support\Carbon::parse($day); @endphp
                <p style="padding:14px 22px 6px;font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:{{ $d->isToday() ? '#7c3aed' : '#8a8aa0' }};">
                    {{ $d->isToday() ? 'Hoje' : ($d->isTomorrow() ? 'Amanhã' : ucfirst($d->locale('pt_BR')->translatedFormat('l'))) }} · {{ $d->format('d/m') }}
                </p>
                @foreach($events as $event)
                    @php $done = $event->status === 'done'; @endphp
                    <div class="apx-row" style="{{ $done ? 'opacity:.55;' : '' }}">
                        <div style="display:flex;align-items:center;gap:14px;min-width:0;">
                            <div style="width:56px;flex-shrink:0;text-align:center;">
                                <p style="font-size:17px;font-weight:800;color:#0b0b12;{{ $done ? 'text-decoration:line-through;' : '' }}">{{ $event->starts_at->format('H:i') }}</p>
                            </div>
                            <span class="apx-chip {{ $typeChip[$event->type] ?? 'c-rose' }}" title="{{ $event->typeLabel() }}">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            </span>
                            <div style="min-width:0;">
                                <p class="apx-row-name" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $event->title }}</p>
                                <p class="apx-row-sub">
                                    {{ $event->typeLabel() }}
                                    @if($event->source === 'whatsapp') · anotado pelo WhatsApp @endif
                                    @if($event->reminder_sent_at) · lembrete enviado @endif
                                    @if($event->notes) · {{ \Illuminate\Support\Str::limit($event->notes, 60) }} @endif
                                </p>
                            </div>
                        </div>
                        <div style="display:flex;gap:8px;flex-shrink:0;">
                            <form method="POST" action="{{ route('personal.agenda.toggle', $event) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="apx-btn-soft">{{ $done ? 'Reabrir' : 'Concluir' }}</button>
                            </form>
                            <form method="POST" action="{{ route('personal.agenda.destroy', $event) }}" onsubmit="return confirm('Excluir este compromisso da agenda?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="apx-btn-soft" style="color:#e11d48;" title="Excluir">Excluir</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            @empty
                <div style="padding:40px 22px;text-align:center;">
                    <p style="font-size:15px;font-weight:700;color:#0b0b12;">Nada na agenda por enquanto</p>
                    <p style="margin-top:6px;font-size:13px;color:#8a8aa0;">Anote ao lado ou mande no WhatsApp: "Apex, anota uma avaliação física do Pedro terça às 08:00".</p>
                </div>
            @endforelse
        </section>
    </div>
    @endif
</div>
@endsection
