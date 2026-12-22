@extends('layouts.app')
@section('title', 'Serviços')
@section('theme', 'light')

@section('content')
@php
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $row = fn ($s) => ['id' => $s->id, 'name' => $s->name, 'description' => (string) $s->description, 'price' => number_format((float) $s->price, 2, ',', '')];
    $blank = ['id' => null, 'name' => '', 'description' => '', 'price' => ''];
    $old = $errors->any() ? ['id' => old('_id') ? (int) old('_id') : null, 'name' => (string) old('name'), 'description' => (string) old('description'), 'price' => (string) old('price')] : null;
    $url = route('personal.financial.services.update', '__ID__');
@endphp
<style>
    [x-cloak] { display: none !important; }
    /* A janela vai para o fim do body (x-teleport), fora de .sr, e também usa estas cores. */
    .sr, .sr-modal { --line: #ececf3; --mute: #6b6b80; --grad: linear-gradient(135deg, #22d3ee, #a855f7); }
    .sr { padding: 14px 0 30px; color: #14141c; }
    .sr-head { display: flex; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; }
    .sr-eyebrow { font-size: 11px; letter-spacing: .14em; color: #8b5cf6; font-weight: 700; text-transform: uppercase; }
    .sr-title { font-size: 28px; font-weight: 800; margin: 4px 0; }
    .sr-sub { color: var(--mute); font-size: 14.5px; max-width: 620px; }
    .sr-new { margin-left: auto; display: inline-flex; align-items: center; gap: 8px; padding: 11px 17px; border-radius: 12px; font-size: 14px; font-weight: 700; color: #fff; background: var(--grad); box-shadow: 0 6px 16px -6px rgba(139, 92, 246, .55); }
    .sr-ok { background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; border-radius: 12px; padding: 10px 14px; font-size: 13.5px; margin-bottom: 14px; }
    .sr-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 14px; }
    .sr-card { background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 20px 20px 18px; display: flex; flex-direction: column; position: relative; overflow: hidden; }
    .sr-card::before { content: ""; position: absolute; inset: 0 0 auto 0; height: 4px; background: var(--grad); }
    .sr-card.off { background: #fafafc; }
    .sr-card.off::before { background: #e4e4ec; }
    .sr-card h2 { font-size: 17px; font-weight: 700; word-break: break-word; }
    .sr-card p { font-size: 13px; color: var(--mute); margin-top: 3px; word-break: break-word; }
    .sr-price { font-size: 28px; font-weight: 800; letter-spacing: -.02em; margin: 14px 0 12px; }
    .sr-card.off .sr-price { color: var(--mute); }
    .sr-use { background: #f6f7fb; border-radius: 12px; padding: 11px 12px; font-size: 13px; margin-bottom: 14px; }
    .sr-acts { margin-top: auto; display: flex; gap: 8px; }
    .sr-acts form { flex: 1; display: flex; }
    .sr-btn { flex: 1; padding: 9px 10px; border-radius: 11px; font-size: 13px; font-weight: 600; border: 1px solid var(--line); background: #fff; color: #2a2a38; }
    .sr-btn:hover { border-color: #c4b5fd; color: #5b21b6; }
    .sr-btn.del:hover { border-color: #fecdd3; color: #be123c; }
    .sr-empty { background: #fff; border: 1px dashed #d8d0fb; border-radius: 18px; padding: 34px 24px; text-align: center; }
    .sr-empty h2 { font-size: 18px; font-weight: 700; }
    .sr-empty p { color: var(--mute); font-size: 14px; margin: 4px auto 18px; max-width: 460px; }
    .sr-chips { display: flex; gap: 8px; flex-wrap: wrap; }
    .sr-chip { padding: 8px 13px; border: 1px solid var(--line); border-radius: 99px; font-size: 13px; font-weight: 600; background: #fff; }
    .sr-chip:hover { border-color: #c4b5fd; color: #5b21b6; background: #faf8ff; }
    .sr-modal { position: fixed; inset: 0; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(20, 20, 40, .45); }
    .sr-box { width: 100%; max-width: 460px; max-height: 100%; overflow: auto; background: #fff; border-radius: 22px; padding: 22px; color: #14141c; }
    .sr-box h2 { font-size: 18px; font-weight: 800; margin-bottom: 12px; }
    .sr-box label { display: block; font-size: 13px; font-weight: 700; margin: 14px 0 6px; }
    .sr-box label small { font-weight: 500; color: var(--mute); }
    .sr-in { width: 100%; border: 1px solid var(--line); background: #f6f7fb; border-radius: 12px; padding: 11px 14px; font-size: 14.5px; }
    .sr-in:focus { outline: none; border-color: #c4b5fd; background: #fff; box-shadow: 0 0 0 3px rgba(139, 92, 246, .12); }
    .sr-err { background: #fff1f2; border: 1px solid #fecdd3; color: #be123c; border-radius: 12px; padding: 10px 14px; font-size: 13.5px; margin-bottom: 10px; }
    .sr-foot { display: flex; justify-content: flex-end; gap: 8px; margin-top: 20px; }
    .sr-foot button { flex: 0 0 auto; padding: 11px 18px; border-radius: 12px; font-size: 14px; font-weight: 700; }
    .sr-foot .main { background: var(--grad); color: #fff; }
    @media (max-width: 560px) { .sr-title { font-size: 23px; } .sr-new { margin-left: 0; } }
</style>

<div class="sr" x-data="{ f: @js($old), open(s) { this.f = { ...s }; this.$nextTick(() => this.$refs.name.focus()); } }" @keydown.escape.window="f = null">
    @include('personal.financial._nav', ['activeTab' => 'services', 'light' => true])
    @if(session('success'))<div class="sr-ok">{{ session('success') }}</div>@endif

    <div class="sr-head">
        <div>
            <div class="sr-eyebrow">Financeiro</div>
            <h1 class="sr-title">Seus serviços</h1>
            <p class="sr-sub">O que você vende avulso, como uma aula ou uma avaliação. O aluno paga uma vez, sem mensalidade.</p>
        </div>
        <button type="button" class="sr-new" @click="open(@js($blank))">+ Novo serviço</button>
    </div>

    @if($services->isEmpty())
        <div class="sr-empty">
            <h2>Crie seu primeiro serviço</h2>
            <p>Escolha um para começar e coloque o seu valor.</p>
            <div class="sr-chips" style="justify-content:center">
                @foreach(\App\Http\Controllers\ServiceController::MODELS as $m)
                    <button type="button" class="sr-chip" @click="open(@js(['name' => $m] + $blank))">{{ $m }}</button>
                @endforeach
            </div>
        </div>
    @else
        <div class="sr-grid">
            @foreach($services as $s)
                <div class="sr-card {{ $s->active ? '' : 'off' }}">
                    <h2>{{ $s->name }}</h2>
                    @if($s->description)<p>{{ $s->description }}</p>@endif
                    <div class="sr-price">{{ $brl($s->price) }}</div>
                    <div class="sr-use">
                        @if(! $s->active)<b>Desativado</b> · @endif
                        @if($s->payments_count)<b>{{ $s->payments_count }} {{ $s->payments_count === 1 ? 'lançamento' : 'lançamentos' }}</b> · {{ $brl($s->received) }} recebidos
                        @else Nenhum lançamento ainda @endif
                    </div>
                    <div class="sr-acts">
                        <button type="button" class="sr-btn" @click="open(@js($row($s)))">Editar</button>
                        <form method="POST" action="{{ route('personal.financial.services.toggle', $s) }}">@csrf @method('PATCH')
                            <button type="submit" class="sr-btn">{{ $s->active ? 'Desativar' : 'Reativar' }}</button>
                        </form>
                        @unless($s->payments_count)
                            <form method="POST" action="{{ route('personal.financial.services.destroy', $s) }}" onsubmit="return confirm('Excluir este serviço? Não dá para desfazer.')">@csrf @method('DELETE')
                                <button type="submit" class="sr-btn del">Excluir</button>
                            </form>
                        @endunless
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <template x-teleport="body">
        <div class="sr-modal" x-show="f" x-cloak x-transition.opacity @click.self="f = null">
            <template x-if="f">
                <form class="sr-box" method="POST" :action="f.id ? @js($url).replace('__ID__', f.id) : @js(route('personal.financial.services.store'))">
                    @csrf
                    <input type="hidden" name="_method" :value="f.id ? 'PUT' : 'POST'">
                    <input type="hidden" name="_id" :value="f.id ?? ''">
                    <h2 x-text="f.id ? 'Editar serviço' : 'Novo serviço'"></h2>
                    @if($errors->any())<div class="sr-err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
                    <label for="sr-name" style="margin-top:0">Nome do serviço</label>
                    <input id="sr-name" x-ref="name" class="sr-in" type="text" name="name" x-model="f.name" required maxlength="120" placeholder="Ex.: Aula avulsa">
                    <label for="sr-price">Valor (R$)</label>
                    <input id="sr-price" class="sr-in" type="text" inputmode="decimal" name="price" x-model="f.price" required placeholder="0,00" autocomplete="off">
                    <label for="sr-desc">Descrição <small>(opcional)</small></label>
                    <input id="sr-desc" class="sr-in" type="text" name="description" x-model="f.description" maxlength="255" placeholder="Ex.: 1 hora na academia">
                    <div class="sr-foot">
                        <button type="button" class="sr-btn" @click="f = null">Cancelar</button>
                        <button type="submit" class="main">Salvar</button>
                    </div>
                </form>
            </template>
        </div>
    </template>
</div>
@endsection
