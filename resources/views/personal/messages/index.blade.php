@extends('layouts.app')

@section('theme', 'light')

@section('content')
@php
    use App\Support\ScheduledMessages;
    $e = $edit;
    $freqOld = old('frequency', $e ? (in_array($e->every_days, [7, 15, 30], true) ? (string) $e->every_days : 'custom') : '15');
    $selOld = array_map('intval', old('student_ids', $e?->student_ids ?? []));
    $total = $students->count();
@endphp
<div style="padding-top:24px;display:flex;flex-direction:column;gap:20px;max-width:900px;">
    <div>
        <span class="apx-eyebrow">Alunos</span>
        <h1 style="margin-top:6px;font-size:28px;font-weight:800;color:#0b0b12;">Mensagens programadas</h1>
        <p style="margin-top:6px;font-size:14px;color:#6b6b80;line-height:1.55;">
            Escreva uma mensagem e escolha de quanto em quanto tempo ela vai para os alunos. Na data e hora marcadas,
            quem ligou as notificações recebe no celular, pelo app. Quem ainda não ligou aparece no seu recado da manhã no
            WhatsApp, com o link que abre a conversa e o texto pronto.
        </p>
    </div>

    {{-- Quantos alunos já ligaram as notificações --}}
    <section class="apx-card" style="padding:18px 22px;display:flex;gap:16px;align-items:center;flex-wrap:wrap;">
        <div class="apx-chip c-cyan" style="width:44px;height:44px;">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width:22px;height:22px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        </div>
        <div style="flex:1;min-width:220px;">
            <p style="font-size:16px;font-weight:800;color:#0b0b12;">{{ $withPush }} de {{ $total }} {{ $total === 1 ? 'aluno ligou' : 'alunos ligaram' }} as notificações</p>
            <p class="apx-row-sub" style="margin-top:3px;line-height:1.5;">
                Na tela inicial do app do aluno aparece o cartão "Receber avisos do seu personal". No iPhone, ele precisa antes
                adicionar o app à tela de início (o cartão explica como).
            </p>
        </div>
    </section>

    @unless($pushReady)
        <div style="padding:12px 16px;border-radius:12px;background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.3);color:#92400e;font-size:13px;">
            As notificações ainda não foram ativadas no servidor. Por enquanto, todos os alunos vão pelo link do recado da manhã.
        </div>
    @endunless

    {{-- Formulário: nova ou editando --}}
    <section class="apx-card" id="form" x-data="{ audience: @js(old('audience', $e?->audience ?? 'all')), freq: @js($freqOld), body: @js(old('body', $e?->body ?? '')) }">
        <div class="apx-card-head">
            <p class="apx-card-title">{{ $e ? 'Editar mensagem' : 'Nova mensagem' }}</p>
            @if($e)<a href="{{ route('personal.messages.index') }}" class="apx-more">Cancelar edição</a>@endif
        </div>
        <form method="POST" action="{{ $e ? route('personal.messages.update', $e) : route('personal.messages.store') }}" style="padding:20px 22px;display:flex;flex-direction:column;gap:18px;">
            @csrf
            @if($e) @method('PUT') @endif

            <div>
                <label class="apx-label" for="body">Mensagem <span class="req">*</span></label>
                <textarea id="body" name="body" rows="4" maxlength="{{ ScheduledMessages::MAX_BODY }}" class="apx-input" x-model="body"
                          placeholder="Ex.: Oi, {nome}! Bora manter o foco nos treinos essa semana! 💪"></textarea>
                <div style="display:flex;justify-content:space-between;gap:10px;">
                    <p class="apx-hint">Escreva <b>{nome}</b> onde quiser o primeiro nome do aluno.</p>
                    <p class="apx-hint"><span x-text="body.length"></span>/{{ ScheduledMessages::MAX_BODY }}</p>
                </div>
                @error('body')<span class="apx-err">{{ $message }}</span>@enderror
                <p class="apx-hint" style="margin-top:10px;font-weight:600;color:#33334a;">Ou comece por uma pronta:</p>
                <div style="display:flex;flex-direction:column;gap:6px;margin-top:6px;">
                    @foreach(ScheduledMessages::TEMPLATES as $t)
                        <button type="button" class="apx-btn-soft" style="justify-content:flex-start;text-align:left;font-weight:500;white-space:normal;" @click="body = @js($t)">{{ $t }}</button>
                    @endforeach
                </div>
            </div>

            <div>
                <span class="apx-label">Para quem</span>
                <div style="display:flex;gap:18px;flex-wrap:wrap;font-size:14px;color:#33334a;">
                    <label style="display:flex;gap:8px;align-items:center;"><input type="radio" name="audience" value="all" x-model="audience"> Todos os alunos ativos ({{ $total }})</label>
                    <label style="display:flex;gap:8px;align-items:center;"><input type="radio" name="audience" value="selected" x-model="audience"> Escolher alunos</label>
                </div>
                <div x-show="audience === 'selected'" x-cloak style="margin-top:10px;max-height:260px;overflow:auto;border:1px solid #ececf3;border-radius:12px;">
                    @forelse($students as $s)
                        <label style="display:flex;gap:10px;align-items:center;padding:9px 14px;border-bottom:1px solid #f5f5f9;font-size:14px;color:#0b0b12;">
                            <input type="checkbox" name="student_ids[]" value="{{ $s->id }}" @checked(in_array($s->id, $selOld, true))>
                            <span style="flex:1;">{{ $s->name }}</span>
                            @if($s->push_subscriptions_count > 0)
                                <span class="apx-pill apx-pill-on" title="Recebe no celular">🔔 notificação</span>
                            @else
                                <span class="apx-pill" style="background:#f3f3f7;color:#6b6b80;">pelo seu WhatsApp</span>
                            @endif
                        </label>
                    @empty
                        <p style="padding:14px;color:#6b6b80;font-size:14px;">Você ainda não tem alunos ativos.</p>
                    @endforelse
                </div>
                @error('student_ids')<span class="apx-err">{{ $message }}</span>@enderror
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;">
                <div>
                    <label class="apx-label" for="frequency">Frequência</label>
                    <select id="frequency" name="frequency" class="apx-input" x-model="freq">
                        @foreach(ScheduledMessages::FREQUENCIES as $d => $label)
                            <option value="{{ $d }}">{{ $label }}</option>
                        @endforeach
                        <option value="custom">Outro intervalo</option>
                    </select>
                </div>
                <div x-show="freq === 'custom'" x-cloak>
                    <label class="apx-label" for="every_days">A cada quantos dias</label>
                    <input id="every_days" type="number" min="1" max="180" name="every_days" class="apx-input" value="{{ old('every_days', $e?->every_days ?? 10) }}">
                    @error('every_days')<span class="apx-err">{{ $message }}</span>@enderror
                </div>
                <div>
                    <label class="apx-label" for="start_on">{{ $e ? 'Próximo envio' : 'Primeiro envio' }}</label>
                    <input id="start_on" type="date" name="start_on" class="apx-input" min="{{ now()->toDateString() }}" value="{{ old('start_on', $e?->next_run_on?->toDateString() ?? now()->toDateString()) }}">
                </div>
                <div>
                    <label class="apx-label" for="send_time">Hora</label>
                    <input id="send_time" type="time" name="send_time" class="apx-input" value="{{ old('send_time', $e?->send_time ?? '09:00') }}">
                    @error('send_time')<span class="apx-err">{{ $message }}</span>@enderror
                </div>
            </div>

            <div>
                <button type="submit" class="apx-btn apx-btn-primary">{{ $e ? 'Salvar alterações' : 'Programar mensagem' }}</button>
            </div>
        </form>
    </section>

    {{-- Mensagens já programadas --}}
    <section class="apx-card">
        <div class="apx-card-head"><p class="apx-card-title">Suas mensagens</p></div>
        @forelse($messages as $m)
            @php
                $who = $m->audience === 'selected' ? count((array) $m->student_ids) . ' ' . (count((array) $m->student_ids) === 1 ? 'aluno' : 'alunos') : 'todos os alunos';
                $l = $last[$m->id] ?? null;
            @endphp
            <div style="padding:16px 22px;border-bottom:1px solid #f3f3f7;{{ $m->is_active ? '' : 'opacity:.6;' }}">
                <p style="font-size:14px;color:#0b0b12;line-height:1.5;white-space:pre-line;">{{ $m->body }}</p>
                <p class="apx-row-sub" style="margin-top:8px;">
                    @if($m->is_active)
                        <span class="apx-pill apx-pill-on">Ligada</span>
                    @else
                        <span class="apx-pill apx-pill-off">Pausada</span>
                    @endif
                    &nbsp;{{ ucfirst($m->frequencyLabel()) }}, às {{ $m->send_time }}, para {{ $who }}.
                    @if($m->is_active) Próximo envio: <b>{{ $m->next_run_on->format('d/m/Y') }}</b>.@endif
                </p>
                @if($l)
                    <p class="apx-row-sub" style="margin-top:4px;">Último envio em {{ $l['day']->format('d/m') }}: {{ $l['push'] }} pelo app, {{ $l['link'] }} pelo link do seu WhatsApp.</p>
                @endif
                <div style="display:flex;gap:8px;margin-top:12px;flex-wrap:wrap;">
                    <a href="{{ route('personal.messages.index', ['editar' => $m->id]) }}#form" class="apx-btn-soft">Editar</a>
                    <form method="POST" action="{{ route('personal.messages.toggle', $m) }}">@csrf @method('PATCH')
                        <button class="apx-btn-soft">{{ $m->is_active ? 'Pausar' : 'Ligar de novo' }}</button>
                    </form>
                    <form method="POST" action="{{ route('personal.messages.destroy', $m) }}" onsubmit="return confirm('Apagar esta mensagem programada?')">@csrf @method('DELETE')
                        <button class="apx-btn-soft" style="color:#e11d48;">Apagar</button>
                    </form>
                </div>
            </div>
        @empty
            <div style="padding:32px 22px;text-align:center;color:#6b6b80;font-size:14px;">Nenhuma mensagem programada ainda.</div>
        @endforelse
    </section>
</div>
@endsection
