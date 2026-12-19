{{--
    Aba "Fotos" do aluno (consultoria online): os envios semanais de fotos.
    - O aluno manda pelo app (Fotos da semana); o personal também pode guardar fotos que recebeu no WhatsApp.
    - Comparar antes x depois (foto 1 com foto 1, foto 2 com foto 2...), ver em tela cheia, responder o aluno e pedir fotos no WhatsApp.
    Espera $student.
--}}
@php
    $phCheckins = \App\Models\PhotoCheckin::with('photos')->where('student_id', $student->id)->where('personal_id', auth()->id())
        ->orderByDesc('taken_on')->orderByDesc('id')->get();
    $phFields = ['ph_photos', 'ph_photos.*', 'ph_date', 'ph_weight', 'ph_note'];
    $phMax = \App\Models\CheckinPhoto::MAX_PER_CHECKIN;
    $phOpen = $errors->hasAny($phFields);
    $phFirstName = \Illuminate\Support\Str::before(trim($student->name) . ' ', ' ');
    $phKg = fn ($v) => $v === null ? null : rtrim(rtrim(number_format((float) $v, 1, ',', ''), '0'), ',');
    $phAgo = function ($date) {
        $d = (int) $date->copy()->startOfDay()->diffInDays(today(), false);
        return $d <= 0 ? 'hoje' : ($d === 1 ? 'ontem' : "há {$d} dias");
    };

    // Dados para comparar e ver em tela cheia (do mais antigo para o mais novo)
    $phData = $phCheckins->sortBy([['taken_on', 'asc'], ['id', 'asc']])->values()->map(fn ($c) => [
        'id' => $c->id,
        'date' => $c->taken_on->format('d/m/Y'),
        'ts' => $c->taken_on->timestamp,
        'weight' => $c->weight !== null ? (float) $c->weight : null,
        'photos' => $c->photos->map(fn ($p) => ['url' => $p->url()])->values(),
    ])->filter(fn ($c) => count($c['photos']) > 0)->values();

    // Resumo
    $phNew = $phCheckins->filter->isNew()->count();
    $phLast = $phCheckins->first();
    $phFirst = $phCheckins->last();
    $phAvgGap = null;
    if ($phCheckins->count() >= 2) {
        $span = $phFirst->taken_on->diffInDays($phLast->taken_on);
        $phAvgGap = (int) round($span / ($phCheckins->count() - 1));
    }
    $phW = $phCheckins->filter(fn ($c) => $c->weight !== null);
    $phWDelta = $phW->count() >= 2 ? round((float) $phW->first()->weight - (float) $phW->last()->weight, 1) : null;

    // WhatsApp: pedir as fotos da semana
    $phMsg = 'Oi ' . $phFirstName . '! Bora mandar as fotos da semana? Mesma luz, mesmo lugar e mesma roupa. Manda pelo app em "Fotos da semana": ' . route('student.photos');
    $phWa = \App\Support\StudentContext::whatsappUrl($student, $phMsg);
@endphp
<style>
    .ph { color: #14141c; display: flex; flex-direction: column; gap: 16px; }
    .ph-card { background: #fff; border: 1px solid #ececf3; border-radius: 20px; padding: 20px 22px; box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); }
    .ph-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .ph-top h3 { font-size: 17px; font-weight: 800; }
    .ph-top p { font-size: 13px; color: #6b6b80; margin-top: 2px; }
    .ph-btns { display: flex; gap: 8px; flex-wrap: wrap; }
    .ph-btn { display: inline-flex; align-items: center; gap: 7px; padding: 10px 16px; border-radius: 12px; font-size: 14px; font-weight: 700; border: 1px solid #ececf3; color: #3b3b4f; background: #fff; white-space: nowrap; cursor: pointer; }
    .ph-btn:hover { border-color: #c4b5fd; background: #faf8ff; }
    .ph-btn.pri { border: 0; color: #fff; background: linear-gradient(135deg, #22d3ee, #a855f7); box-shadow: 0 8px 20px -10px rgba(139,92,246,.6); }
    .ph-btn.wa { border: 0; color: #fff; background: #22c55e; }
    .ph-btn.wa:hover { background: #16a34a; }
    .ph-btn.sm { padding: 7px 12px; font-size: 13px; border-radius: 10px; }
    .ph-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-top: 16px; }
    .ph-kpi { background: #f7f7fb; border-radius: 14px; padding: 11px 13px; }
    .ph-kpi small { display: block; font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #77728a; }
    .ph-kpi b { display: block; font-size: 18px; font-weight: 800; margin-top: 2px; }
    .ph-kpi b.g { color: #047857; } .ph-kpi b.r { color: #be123c; } .ph-kpi b.v { color: #6d28d9; }
    .ph-how { margin-top: 12px; font-size: 12.5px; color: #6b6b80; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; padding: 10px 12px; border-radius: 12px; background: linear-gradient(135deg, rgba(34,211,238,.07), rgba(168,85,247,.07)); border: 1px solid #e9e5ff; }
    .ph-how code { font-family: inherit; font-weight: 700; color: #5b21b6; background: #fff; padding: 2px 8px; border-radius: 8px; border: 1px solid #ede9fe; }

    .ph-form { margin-top: 16px; padding-top: 16px; border-top: 1px solid #f1f1f6; display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    .ph-form .full { grid-column: 1 / -1; }
    .ph-form label.lb { display: block; font-size: 12.5px; font-weight: 700; color: #4b4b63; margin-bottom: 5px; }
    .ph-err { font-size: 12.5px; color: #be123c; margin-top: 4px; display: block; }

    .ph-cmp-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
    .ph-chips { display: flex; gap: 6px; flex-wrap: wrap; }
    .ph-chips button { padding: 6px 12px; border-radius: 99px; border: 1px solid #ececf3; font-size: 12.5px; font-weight: 700; color: #4b4b63; background: #fff; }
    .ph-chips button.on { border-color: #8b5cf6; background: #f5f3ff; color: #5b21b6; }
    .ph-chips button:disabled { opacity: .4; cursor: not-allowed; }
    .ph-cmp { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-top: 14px; }
    .ph-cmp-col select { width: 100%; margin-bottom: 8px; }
    .ph-cmp-img { position: relative; height: min(78vh, 900px); border-radius: 16px; overflow: hidden; background: #0f0f17; display: grid; place-items: center; color: #9a9ab0; font-size: 13px; cursor: zoom-in; }
    .ph-cmp-img img { width: 100%; height: 100%; object-fit: contain; }
    .ph-cmp-tag { position: absolute; left: 10px; top: 10px; padding: 4px 10px; border-radius: 99px; background: rgba(11,11,18,.7); color: #fff; font-size: 12px; font-weight: 800; }
    .ph-cmp-sum { margin-top: 12px; display: flex; gap: 8px; flex-wrap: wrap; }
    .ph-cmp-sum span { font-size: 13px; font-weight: 700; padding: 6px 12px; border-radius: 99px; background: #f7f7fb; color: #3b3b4f; }

    .ph-list { display: flex; flex-direction: column; gap: 12px; }
    .ph-item { border: 1px solid #ececf3; border-radius: 18px; padding: 16px; background: #fff; }
    .ph-item.new { border-color: #c4b5fd; box-shadow: 0 0 0 3px #f5f3ff; }
    .ph-item-h { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .ph-item-h b { font-size: 15px; font-weight: 800; }
    .ph-item-h small { font-size: 12.5px; color: #77728a; }
    .ph-tag { font-size: 11px; font-weight: 800; padding: 3px 9px; border-radius: 99px; }
    .ph-tag.new { background: #8b5cf6; color: #fff; }
    .ph-tag.by { background: #f1f1f6; color: #6b6b80; }
    .ph-tag.kg { background: #ecfeff; color: #0e7490; }
    .ph-tag.dn { background: #ecfdf5; color: #047857; } .ph-tag.up { background: #fff1f2; color: #be123c; }
    .ph-thumbs { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 10px; margin-top: 12px; }
    .ph-th { position: relative; aspect-ratio: 3 / 4; border-radius: 14px; overflow: hidden; background: #f1f1f6; cursor: zoom-in; }
    .ph-th img { width: 100%; height: 100%; object-fit: cover; }
    .ph-th span { position: absolute; left: 6px; bottom: 6px; padding: 2px 8px; border-radius: 99px; background: rgba(11,11,18,.7); color: #fff; font-size: 11px; font-weight: 800; }
    .ph-note { margin-top: 10px; padding: 9px 12px; border-radius: 12px; background: #f7f7fb; font-size: 13px; color: #3b3b4f; }
    .ph-note b { font-size: 12px; color: #6b6b80; display: block; margin-bottom: 2px; }
    .ph-fb { margin-top: 10px; }
    .ph-fb textarea { min-height: 64px; resize: vertical; }
    .ph-fb-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 6px; flex-wrap: wrap; }
    .ph-fb-row small { font-size: 12px; color: #77728a; }
    .ph-quick { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 6px; }
    .ph-quick button { font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 99px; border: 1px solid #ececf3; background: #fff; color: #4b4b63; }
    .ph-quick button:hover { border-color: #c4b5fd; background: #faf8ff; }
    .ph-del { font-size: 12.5px; font-weight: 800; color: #be123c; padding: 6px 10px; border-radius: 9px; }
    .ph-del:hover { background: #fff1f2; }
    .ph-empty { text-align: center; padding: 34px 10px; color: #6b6b80; font-size: 14px; }
    .ph-empty div { font-size: 34px; margin-bottom: 6px; }
    .ph-lock { font-size: 12px; color: #77728a; display: flex; align-items: center; gap: 6px; }

    .ph-lb { position: fixed; inset: 0; z-index: 5000; background: rgba(11,11,18,.94); display: flex; align-items: center; justify-content: center; padding: 20px; }
    .ph-lb img { max-width: 100%; max-height: 88vh; border-radius: 12px; object-fit: contain; }
    .ph-lb-cap { position: absolute; top: 16px; left: 50%; transform: translateX(-50%); color: #fff; font-size: 14px; font-weight: 700; background: rgba(255,255,255,.1); padding: 6px 14px; border-radius: 99px; white-space: nowrap; }
    .ph-lb-nav { position: absolute; top: 50%; transform: translateY(-50%); width: 46px; height: 46px; border-radius: 50%; background: rgba(255,255,255,.14); color: #fff; font-size: 24px; display: grid; place-items: center; }
    .ph-lb-nav:hover { background: rgba(255,255,255,.25); }
    .ph-lb-x { position: absolute; top: 14px; right: 16px; width: 40px; height: 40px; border-radius: 50%; background: rgba(255,255,255,.14); color: #fff; font-size: 20px; }

    @media (max-width: 900px) { .ph-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 760px) { .ph-thumbs { grid-template-columns: repeat(2, minmax(0, 1fr)); } .ph-cmp { gap: 8px; } .ph-cmp-img { height: 62vh; } .ph-form { grid-template-columns: 1fr 1fr; } .ph-form > div { grid-column: auto !important; } .ph-form .full { grid-column: 1 / -1 !important; } }
</style>

<div class="ph" x-data="studentPhotos(@js($phData), @js($phNew), @js(route('personal.students.photos.seen', $student)))"
     x-effect="if (activeTab === 'photos') markSeen()"
     @keydown.escape.window="lb = null" @keydown.arrow-right.window="lb && lbMove(1)" @keydown.arrow-left.window="lb && lbMove(-1)">

    {{-- Cabeçalho e resumo --}}
    <div class="ph-card">
        <div class="ph-top">
            <div>
                <h3>Fotos de {{ $phFirstName }}</h3>
                <p>Os envios da consultoria online, semana a semana. Compare, responda e acompanhe a evolução.</p>
            </div>
            <div class="ph-btns">
                @if($phWa)
                    <a href="{{ $phWa }}" target="_blank" rel="noopener" class="ph-btn wa">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-.3-.1-1.3-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2.1-.2-.3 0-.5.1-.6l.4-.5c.2-.2.2-.3.3-.5.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.2-.3-.3-.6-.4zM12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2z"/></svg>
                        Pedir fotos no WhatsApp
                    </a>
                @endif
                <button type="button" class="ph-btn pri" @click="open = !open" x-text="open ? 'Fechar' : '+ Adicionar fotos'"></button>
            </div>
        </div>

        @if($phCheckins->isNotEmpty())
            <div class="ph-kpis">
                <div class="ph-kpi"><small>Envios</small><b>{{ $phCheckins->count() }}</b></div>
                <div class="ph-kpi"><small>Último envio</small><b class="{{ $phLast->taken_on->diffInDays(today()) >= 8 ? 'r' : '' }}">{{ $phAgo($phLast->taken_on) }}</b></div>
                <div class="ph-kpi"><small>Frequência</small><b>{{ $phAvgGap === null ? '—' : ($phAvgGap <= 8 ? 'Semanal' : 'a cada ' . $phAvgGap . ' dias') }}</b></div>
                <div class="ph-kpi"><small>Peso desde o 1º envio</small><b class="{{ $phWDelta === null ? '' : ($phWDelta < 0 ? 'g' : ($phWDelta > 0 ? 'v' : '')) }}">{{ $phWDelta === null ? '—' : ($phWDelta > 0 ? '+' : ($phWDelta < 0 ? '−' : '')) . $phKg(abs($phWDelta)) . ' kg' }}</b></div>
            </div>
        @endif

        <div class="ph-how">
            O aluno envia pelo app dele em <code>Início → Fotos da semana</code> e você recebe aqui, marcado como <b>novo</b>.
        </div>

        {{-- O personal guarda fotos recebidas no WhatsApp --}}
        <form x-show="open" x-cloak method="POST" action="{{ route('personal.students.photos.store', $student) }}" enctype="multipart/form-data" class="ph-form"
              x-data="apxPhotoPicker({{ $phMax }})" @submit="if (!canSend()) { $event.preventDefault(); warn = busy ? 'Espere as fotos terminarem de carregar.' : 'Escolha pelo menos uma foto.'; } else { sending = true; }">
            @csrf
            <div class="full">
                <label class="lb">Fotos (até {{ $phMax }})</label>
                @include('partials.photo-picker', ['name' => 'ph_photos'])
                @error('ph_photos') <span class="ph-err">{{ $message }}</span> @enderror
                @error('ph_photos.*') <span class="ph-err">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="lb" for="ph_date">Data das fotos</label>
                <input id="ph_date" type="date" name="ph_date" class="apx-input" value="{{ old('ph_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}">
                @error('ph_date') <span class="ph-err">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="lb" for="ph_weight">Peso do dia (kg)</label>
                <input id="ph_weight" type="text" inputmode="decimal" name="ph_weight" class="apx-input" value="{{ old('ph_weight') }}" placeholder="Ex.: 72,4">
                @error('ph_weight') <span class="ph-err">{{ $message }}</span> @enderror
            </div>
            <div style="grid-column: span 2;">
                <label class="lb" for="ph_note">O que o aluno contou (opcional)</label>
                <input id="ph_note" type="text" name="ph_note" class="apx-input" maxlength="2000" value="{{ old('ph_note') }}" placeholder="Ex.: semana corrida, faltou 1 treino">
            </div>
            <div class="full" style="display:flex;justify-content:flex-end;">
                <button type="submit" class="ph-btn pri" :disabled="sending" x-text="sending ? 'Enviando…' : 'Guardar fotos'"></button>
            </div>
        </form>
    </div>

    {{-- Antes x depois --}}
    <template x-if="items.length >= 2">
        <div class="ph-card">
            <div class="ph-cmp-head">
                <div>
                    <h3 style="font-size:16px;font-weight:800;">Antes x depois</h3>
                    <p style="font-size:13px;color:#6b6b80;margin-top:2px;">Escolha as duas datas e qual foto comparar. Toque na foto para ampliar.</p>
                </div>
                <div class="ph-chips">
                    <template x-for="n in maxPhotos()" :key="n">
                        <button type="button" :class="idx === n - 1 && 'on'" @click="idx = n - 1" x-text="'Foto ' + n"></button>
                    </template>
                </div>
            </div>
            <div class="ph-cmp">
                <template x-for="side in ['a', 'b']" :key="side">
                    <div class="ph-cmp-col">
                        <select class="apx-input" x-model.number="sel[side]">
                            <template x-for="(c, i) in items" :key="c.id">
                                <option :value="i" :selected="sel[side] === i" x-text="c.date + (c.weight ? ' · ' + fmtKg(c.weight) + ' kg' : '')"></option>
                            </template>
                        </select>
                        <div class="ph-cmp-img" @click="photoOf(items[sel[side]]) && openLb(sel[side], idx)">
                            <template x-if="photoOf(items[sel[side]])"><img :src="photoOf(items[sel[side]]).url" alt=""></template>
                            <template x-if="!photoOf(items[sel[side]])"><span x-text="'Esse envio não tem a foto ' + (idx + 1)"></span></template>
                            <span class="ph-cmp-tag" x-text="side === 'a' ? 'Antes · ' + items[sel.a].date : 'Depois · ' + items[sel.b].date"></span>
                        </div>
                    </div>
                </template>
            </div>
            <div class="ph-cmp-sum">
                <span x-text="daysBetween() + ' dias entre as fotos'"></span>
                <template x-if="weightDelta() !== null">
                    <span :style="weightDelta() < 0 ? 'background:#ecfdf5;color:#047857' : (weightDelta() > 0 ? 'background:#f5f3ff;color:#6d28d9' : '')"
                          x-text="'Peso: ' + (weightDelta() > 0 ? '+' : (weightDelta() < 0 ? '−' : '')) + fmtKg(Math.abs(weightDelta())) + ' kg'"></span>
                </template>
            </div>
        </div>
    </template>

    {{-- Envios --}}
    <div class="ph-card">
        <div class="ph-top" style="margin-bottom:12px;">
            <div><h3 style="font-size:16px;">Envios</h3><p>Do mais novo para o mais antigo.</p></div>
        </div>

        @if($phCheckins->isEmpty())
            <div class="ph-empty">
                Nenhuma foto ainda.<br>Peça para {{ $phFirstName }} mandar pelo app em <b>Fotos da semana</b>, ou guarde aqui as que chegaram no WhatsApp.
            </div>
        @else
            <div class="ph-list">
                @foreach($phCheckins as $i => $c)
                    @php
                        $prevW = $phCheckins->slice($i + 1)->first(fn ($x) => $x->weight !== null)?->weight;
                        $dW = ($c->weight !== null && $prevW !== null) ? round((float) $c->weight - (float) $prevW, 1) : null;
                        $idx = $phData->search(fn ($d) => $d['id'] === $c->id);
                    @endphp
                    <div class="ph-item {{ $c->isNew() ? 'new' : '' }}" x-data="{ fb: @js((string) $c->feedback), saved: @js($c->feedback_at?->format('d/m/Y H:i')), busy: false }">
                        <div class="ph-item-h">
                            <b>{{ $c->taken_on->format('d/m/Y') }}</b>
                            <small>{{ $phAgo($c->taken_on) }}</small>
                            @if($c->isNew())<span class="ph-tag new">Novo</span>@endif
                            @if($c->weight !== null)<span class="ph-tag kg">{{ $phKg($c->weight) }} kg</span>@endif
                            @if($dW !== null && $dW != 0)<span class="ph-tag {{ $dW < 0 ? 'dn' : 'up' }}">{{ $dW > 0 ? '+' : '−' }}{{ $phKg(abs($dW)) }} kg</span>@endif
                            <span class="ph-tag by">{{ $c->sent_by === 'aluno' ? 'Enviado pelo aluno' : 'Guardado por você' }}</span>
                            <form method="POST" action="{{ route('personal.students.photos.destroy', [$student, $c->id]) }}" style="margin-left:auto;" onsubmit="return confirm('Apagar este envio e as fotos dele? Não dá para desfazer.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="ph-del">Apagar</button>
                            </form>
                        </div>

                        @if($c->photos->isNotEmpty())
                            <div class="ph-thumbs">
                                @foreach($c->photos as $j => $p)
                                    <div class="ph-th" @click="openLb({{ $idx === false ? 0 : $idx }}, {{ $j }})">
                                        @if(str_contains((string) $p->mime, 'heic') || str_contains((string) $p->mime, 'heif'))
                                            <a href="{{ $p->url() }}" target="_blank" rel="noopener" style="display:grid;place-items:center;height:100%;font-size:12px;color:#6d28d9;font-weight:800;" @click.stop>Abrir HEIC</a>
                                        @else
                                            <img src="{{ $p->url() }}" alt="Foto {{ $j + 1 }}" loading="lazy">
                                        @endif
                                        <span>{{ $j + 1 }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if($c->student_note)
                            <div class="ph-note"><b>{{ $c->sent_by === 'aluno' ? 'Recado de ' . $phFirstName : 'Anotação' }}</b>{{ $c->student_note }}</div>
                        @endif

                        <form class="ph-fb" @submit.prevent="busy = true; fetch(@js(route('personal.students.photos.feedback', [$student, $c->id])), { method: 'PATCH', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) }, body: JSON.stringify({ feedback: fb }) }).then(r => r.ok ? r.json() : Promise.reject()).then(d => { saved = d.feedback_at; }).catch(() => alert('Não deu para salvar. Tente de novo.')).finally(() => busy = false)">
                            <label class="lb" style="display:block;font-size:12.5px;font-weight:700;color:#4b4b63;margin-bottom:5px;">Seu retorno para {{ $phFirstName }} <span style="font-weight:600;color:#9a9ab0;">(aparece no app do aluno)</span></label>
                            <div class="ph-quick">
                                <template x-for="q in quick" :key="q">
                                    <button type="button" @click="fb = (fb ? fb.trim() + ' ' : '') + q" x-text="q"></button>
                                </template>
                            </div>
                            <textarea class="apx-input" x-model="fb" maxlength="3000" placeholder="Ex.: Cintura afinou bem, ombro mais cheio. Mantém a dieta e capricha no sono essa semana!"></textarea>
                            <div class="ph-fb-row">
                                <small x-text="saved ? 'Enviado em ' + saved : 'Ainda sem retorno'"></small>
                                <button type="submit" class="ph-btn pri sm" :disabled="busy" x-text="busy ? 'Salvando…' : (saved ? 'Atualizar retorno' : 'Enviar retorno')"></button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
        <p class="ph-lock" style="margin-top:12px;">As fotos ficam guardadas de forma privada: só você e {{ $phFirstName }} conseguem abrir.</p>
    </div>

    {{-- Tela cheia --}}
    <template x-if="lb">
        <div class="ph-lb stu-dark" @click.self="lb = null">
            <span class="ph-lb-cap" x-text="items[lb.c].date + ' · foto ' + (lb.p + 1) + ' de ' + items[lb.c].photos.length + (items[lb.c].weight ? ' · ' + fmtKg(items[lb.c].weight) + ' kg' : '')"></span>
            <button type="button" class="ph-lb-x" @click="lb = null">✕</button>
            <button type="button" class="ph-lb-nav" style="left:16px;" @click="lbMove(-1)">‹</button>
            <img :src="items[lb.c].photos[lb.p].url" alt="">
            <button type="button" class="ph-lb-nav" style="right:16px;" @click="lbMove(1)">›</button>
        </div>
    </template>
</div>

<script>
    function studentPhotos(items, unseen, seenUrl) {
        const last = Math.max(0, items.length - 1);
        return {
            items, unseen, seenUrl, open: @js($phOpen), marked: false,
            sending: false, idx: 0,
            maxPhotos() { return Math.max(1, ...this.items.map(c => c.photos.length)); },
            sel: { a: 0, b: last },
            lb: null,
            quick: ['Evolução boa!', 'Cintura mais fina.', 'Mais definição no abdômen.', 'Manter a dieta.', 'Capricha no sono e na água.', 'Bora intensificar o cardio.'],
            fmtKg(v) { return String(Math.round(v * 10) / 10).replace('.', ','); },
            photoOf(c) { return c ? (c.photos[this.idx] || null) : null; },
            daysBetween() { const a = this.items[this.sel.a], b = this.items[this.sel.b]; return a && b ? Math.round(Math.abs(b.ts - a.ts) / 86400) : 0; },
            weightDelta() { const a = this.items[this.sel.a], b = this.items[this.sel.b]; return a && b && a.weight != null && b.weight != null ? Math.round((b.weight - a.weight) * 10) / 10 : null; },
            openLb(c, p) { if (this.items[c] && this.items[c].photos[p]) this.lb = { c, p }; },
            lbMove(d) {
                if (!this.lb) return;
                let { c, p } = this.lb;
                p += d;
                if (p >= this.items[c].photos.length) { c = (c + 1) % this.items.length; p = 0; }
                if (p < 0) { c = (c - 1 + this.items.length) % this.items.length; p = this.items[c].photos.length - 1; }
                this.lb = { c, p };
            },
            markSeen() {
                if (this.marked || this.unseen < 1) return;
                this.marked = true;
                fetch(this.seenUrl, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) } }).catch(() => {});
            },
        };
    }
</script>
