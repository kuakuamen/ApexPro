@extends('layouts.app')

@section('content')
<script src="//unpkg.com/alpinejs" defer></script>
@php
    use App\Support\StIcon;
    $pName = \App\Support\StudentContext::firstName($professional);
    $last = $checkins->first();
    $daysSince = $last ? (int) $last->taken_on->copy()->startOfDay()->diffInDays(today(), false) : null;
    $kg = fn ($v) => $v === null ? null : rtrim(rtrim(number_format((float) $v, 1, ',', ''), '0'), ',');
    $hasErr = $errors->hasAny(['photos', 'photos.*', 'date', 'weight', 'note']);
@endphp
<style>
    .sp-in { width: 100%; border: 1.5px solid var(--st-line); border-radius: 12px; padding: 11px 12px; font-size: 15px; background: #fff; color: var(--st-tx); }
    .sp-in:focus { outline: none; border-color: var(--st-v2); }
    .sp-lb { display: block; font-size: 13px; font-weight: 600; color: var(--st-mut); margin: 10px 2px 5px; }
    .sp-err { color: var(--st-r); font-size: 13px; margin-top: 6px; }
    .sp-tips { font-size: 13px; color: var(--st-mut); line-height: 1.5; margin-top: 8px; }
    .sp-th { display: flex; gap: 6px; overflow-x: auto; margin-top: 10px; }
    .sp-th a { flex-shrink: 0; width: 76px; aspect-ratio: 3 / 4; border-radius: 10px; overflow: hidden; background: var(--st-soft); position: relative; }
    .sp-th img { width: 100%; height: 100%; object-fit: cover; }
    .sp-th span { position: absolute; left: 4px; bottom: 4px; font-size: 10px; font-weight: 700; color: #fff; background: rgba(0,0,0,.6); border-radius: 99px; padding: 1px 6px; }
    .sp-fb { margin-top: 10px; background: var(--st-vbg); border-radius: 12px; padding: 10px 12px; font-size: 14px; line-height: 1.45; }
    .sp-fb b { display: block; font-size: 12px; color: var(--st-v); margin-bottom: 2px; }
</style>

<div class="st" x-data="{ sending: false, more: @js($hasErr || ! $last) }">
    <div class="st-row">
        <a href="{{ route('student.dashboard') }}" class="st-back" aria-label="Voltar">{!! StIcon::svg('arrow-left', 'st-i') !!}</a>
        <div>
            <h1 class="st-h1">Fotos da semana</h1>
            <div class="st-sub">{{ $professional ? $pName . ' acompanha sua evolução por aqui' : 'Sua evolução em fotos' }}</div>
        </div>
    </div>

    @if($last && $daysSince !== null && $daysSince < 7)
        <div class="st-card st-row" style="background:var(--st-gbg);border-color:var(--st-gbd);">
            <div class="st-ic g">{!! StIcon::svg('check', 'st-i', 3) !!}</div>
            <div>
                <div class="st-row-title">Fotos desta semana enviadas</div>
                <div class="st-row-sub">Você mandou {{ $daysSince === 0 ? 'hoje' : ($daysSince === 1 ? 'ontem' : 'há ' . $daysSince . ' dias') }}. A próxima é daqui a {{ 7 - $daysSince }} {{ 7 - $daysSince === 1 ? 'dia' : 'dias' }}.</div>
            </div>
        </div>
    @elseif($last)
        <div class="st-note">{!! StIcon::svg('camera', 'st-i') !!} <span>Já faz {{ $daysSince }} dias desde as últimas fotos. Bora mandar as desta semana?</span></div>
    @endif

    @if($professional)
        <div class="st-card">
            <template x-if="!more">
                <button type="button" class="st-btn st-btn-line" @click="more = true">{!! StIcon::svg('camera', 'st-i') !!} Enviar novas fotos</button>
            </template>
            <form x-show="more" method="POST" action="{{ route('student.photos.store') }}" enctype="multipart/form-data"
                  x-data="apxPhotoPicker({{ \App\Models\CheckinPhoto::MAX_PER_CHECKIN }})"
                  @submit="if (!canSend()) { $event.preventDefault(); warn = busy ? 'Espere as fotos terminarem de carregar.' : 'Escolha pelo menos uma foto.'; } else { sending = true; }">
                @csrf
                <div class="st-row-title" style="margin-bottom:2px;">Suas fotos</div>
                <div class="st-row-sub" style="margin-bottom:10px;">Mande as fotos que {{ $pName }} pediu (até {{ \App\Models\CheckinPhoto::MAX_PER_CHECKIN }}).</div>
                @include('partials.photo-picker', ['name' => 'photos'])
                @foreach(['photos', 'photos.*'] as $f)
                    @error($f)<div class="sp-err">{{ $message }}</div>@enderror
                @endforeach
                <p class="sp-tips">Dica: mesma luz, mesmo lugar e mesma roupa toda semana, de preferência pela manhã em jejum. Assim dá para comparar de verdade.</p>

                <label class="sp-lb" for="weight">Seu peso hoje (kg, opcional)</label>
                <input id="weight" type="text" inputmode="decimal" name="weight" class="sp-in" value="{{ old('weight') }}" placeholder="Ex.: 68,5">
                @error('weight')<div class="sp-err">{{ $message }}</div>@enderror

                <label class="sp-lb" for="note">Como foi a semana? (opcional)</label>
                <textarea id="note" name="note" rows="3" maxlength="2000" class="sp-in" placeholder="Ex.: segui a dieta, faltei 1 treino, dormi mal...">{{ old('note') }}</textarea>


                <button type="submit" class="st-btn st-btn-v" style="margin-top:14px;" :disabled="sending || busy">
                    <span x-text="sending ? 'Enviando…' : {{ \Illuminate\Support\Js::from('Enviar para ' . $pName) }}"></span>
                </button>
            </form>
        </div>
    @else
        <div class="st-card st-empty">
            <div class="st-ic n">{!! StIcon::svg('camera') !!}</div>
            <div class="st-row-title">Você ainda não tem personal</div>
            <div class="st-row-sub">Quando seu personal te vincular, você poderá mandar as fotos por aqui.</div>
        </div>
    @endif

    @if($checkins->isNotEmpty())
        <div class="st-section">Seus envios</div>
        @foreach($checkins as $c)
            <div class="st-card">
                <div class="st-row" style="justify-content:space-between;">
                    <div class="st-row-title">{{ $c->taken_on->format('d/m/Y') }}</div>
                    <div style="display:flex;gap:6px;">
                        @if($c->weight !== null)<span class="st-pill c">{{ $kg($c->weight) }} kg</span>@endif
                        @if($c->feedback)<span class="st-pill v">Retorno</span>@endif
                    </div>
                </div>
                @if($c->photos->isNotEmpty())
                    <div class="sp-th">
                        @foreach($c->photos as $p)
                            <a href="{{ $p->url() }}" target="_blank" rel="noopener">
                                @unless(str_contains((string) $p->mime, 'heic') || str_contains((string) $p->mime, 'heif'))<img src="{{ $p->url() }}" alt="Foto {{ $loop->iteration }}" loading="lazy">@endunless
                                <span>{{ $loop->iteration }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
                @if($c->feedback)
                    <div class="sp-fb"><b>{{ $pName }} disse:</b>{!! nl2br(e($c->feedback)) !!}</div>
                @elseif($c->sent_by === 'aluno')
                    <div class="st-row-sub" style="margin-top:8px;">{{ $c->seen_at ? $pName . ' já viu suas fotos.' : 'Enviado. ' . $pName . ' ainda vai ver.' }}</div>
                @endif
            </div>
        @endforeach
    @endif
</div>
@endsection
