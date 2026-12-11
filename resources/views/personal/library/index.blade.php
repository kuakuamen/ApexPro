@extends('layouts.app')

@section('theme', 'light')

@section('content')
@php
    $isDiet = $type === 'dieta';
    $aluno = (int) request('aluno', 0);
    $tones = ['#8b5cf6', '#10b981', '#06b6d4', '#f97316', '#ec4899', '#6366f1', '#f59e0b', '#14b8a6'];
    $catTone = array_combine(array_keys($categories), array_map(fn ($i) => $tones[$i % count($tones)], array_keys(array_keys($categories))));
@endphp

<style>
    .lb { padding: 24px 0 48px; display: flex; flex-direction: column; gap: 20px; }
    .lb-title { margin-top: 6px; font-size: 28px; font-weight: 800; color: #0b0b12; }
    .lb-sub { margin-top: 4px; font-size: 14px; color: #6b6b80; max-width: 720px; }
    .lb-tools { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; }
    .lb-cats { display: flex; flex-wrap: wrap; gap: 8px; }
    .lb-cat { font-size: 13px; font-weight: 600; color: #33334a; background: #fff; border: 1px solid #e4e4ee; border-radius: 999px; padding: 6px 13px; }
    .lb-cat:hover { border-color: #8b5cf6; color: #6d28d9; }
    .lb-cat.is-on { background: #0b0b12; color: #fff; border-color: #0b0b12; }
    .lb-grid { display: grid; gap: 16px; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); }
    .lb-card { display: flex; flex-direction: column; background: #fff; border: 1px solid #ececf3; border-radius: 16px; overflow: hidden; box-shadow: 0 6px 20px rgba(17, 17, 34, .04); transition: transform .15s, box-shadow .15s, border-color .15s; color: inherit; }
    .lb-card:hover { transform: translateY(-2px); border-color: #d9d3fb; box-shadow: 0 14px 34px rgba(99, 102, 241, .12); }
    .lb-strip { height: 5px; background: var(--tone); }
    .lb-body { padding: 16px 18px; display: flex; flex-direction: column; gap: 10px; flex: 1; }
    .lb-tags { display: flex; flex-wrap: wrap; gap: 6px; }
    .lb-tag { font-size: 11.5px; font-weight: 700; border-radius: 999px; padding: 3px 9px; color: var(--tone); background: color-mix(in srgb, var(--tone) 12%, white); }
    .lb-name { font-size: 16px; font-weight: 800; color: #0b0b12; line-height: 1.25; }
    .lb-desc { font-size: 13px; color: #6b6b80; line-height: 1.45; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .lb-meta { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
    .lb-meta div { background: #f7f7fb; border-radius: 10px; padding: 7px 9px; }
    .lb-meta b { display: block; font-size: 14px; color: #0b0b12; }
    .lb-meta span { font-size: 11px; color: #8a8aa0; }
    .lb-days { display: flex; flex-wrap: wrap; gap: 6px; }
    .lb-day { font-size: 12px; font-weight: 600; color: #33334a; background: #f3f3f8; border-radius: 8px; padding: 3px 8px; }
    .lb-foot { display: flex; align-items: center; justify-content: space-between; padding: 11px 18px; border-top: 1px solid #f0f0f5; background: #fcfcfe; font-size: 13px; font-weight: 700; color: #7c3aed; }
    .lb-empty { text-align: center; padding: 48px 20px; border: 1.5px dashed #d9d3fb; border-radius: 16px; color: #6b6b80; }
    .lb-tip { display: flex; gap: 10px; align-items: flex-start; padding: 12px 16px; border-radius: 14px; background: linear-gradient(135deg, rgba(37, 211, 102, .08), rgba(139, 92, 246, .07)); border: 1px solid #e3f5e9; font-size: 13.5px; color: #33334a; }
</style>

<div class="lb">
    <div>
        <span class="apx-eyebrow">Biblioteca</span>
        <h1 class="lb-title">{{ $isDiet ? 'Dietas prontas' : 'Treinos prontos' }}</h1>
        <p class="lb-sub">
            Modelos prontos para usar com seus alunos. Escolha um, confira e toque em <b>Usar para um aluno</b>:
            o sistema cria uma cópia só dele, que você pode editar à vontade.
        </p>
    </div>

    <div class="lb-tools">
        <div class="apx-tabs">
            <a href="{{ route('personal.library.index', array_filter(['treinos', 'aluno' => $aluno ?: null])) }}" class="apx-tab {{ !$isDiet ? 'is-on' : '' }}">Treinos <span class="apx-count">{{ $counts['treinos'] }}</span></a>
            <a href="{{ route('personal.library.index', array_filter(['dietas', 'aluno' => $aluno ?: null])) }}" class="apx-tab {{ $isDiet ? 'is-on' : '' }}">Dietas <span class="apx-count">{{ $counts['dietas'] }}</span></a>
            <a href="{{ route('personal.videos.index') }}" class="apx-tab">Meus vídeos <span class="apx-count">{{ \App\Models\PersonalVideo::where('user_id', auth()->id())->count() }}</span></a>
        </div>
        <form method="GET" class="apx-search">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
            <input type="search" name="q" value="{{ $q }}" placeholder="{{ $isDiet ? 'Buscar: low carb, vegana, sem lactose…' : 'Buscar: iniciante, glúteos, joelho…' }}">
            @if($cat)<input type="hidden" name="categoria" value="{{ $cat }}">@endif
            @if($aluno)<input type="hidden" name="aluno" value="{{ $aluno }}">@endif
        </form>
    </div>

    <div class="lb-cats">
        <a href="{{ route('personal.library.index', array_filter([$section, 'q' => $q ?: null, 'aluno' => $aluno ?: null])) }}" class="lb-cat {{ $cat === '' ? 'is-on' : '' }}">Todos</a>
        <a href="{{ route('personal.library.index', array_filter([$section, 'categoria' => 'meus', 'q' => $q ?: null, 'aluno' => $aluno ?: null])) }}" class="lb-cat lb-mine {{ $cat === 'meus' ? 'is-on' : '' }}">Meus modelos ({{ $ownCount }})</a>
        @foreach($categories as $k => $label)
            <a href="{{ route('personal.library.index', array_filter([$section, 'categoria' => $k, 'q' => $q ?: null, 'aluno' => $aluno ?: null])) }}" class="lb-cat {{ $cat === $k ? 'is-on' : '' }}">{{ $label }}</a>
        @endforeach
    </div>

    @if(config('services.assistant.whatsapp_number'))
        <div class="lb-tip">
            <svg style="width:18px;height:18px;color:#16a34a;flex-shrink:0;margin-top:1px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
            <span>Também dá para pedir pelo seu assessor no WhatsApp, até por áudio: <i>"{{ $isDiet ? 'use a dieta zero lactose da biblioteca para a Lorena' : 'use o treino iniciante da biblioteca para o Marcos Luiz' }}"</i>.</span>
        </div>
    @endif

    @if(count($items))
        <div class="lb-grid">
            @foreach($items as $item)
                @php $tone = !empty($item['own']) ? '#0b0b12' : ($catTone[$item['categories'][0] ?? ''] ?? '#8b5cf6'); @endphp
                <a href="{{ route('personal.library.show', array_filter([$section, $item['key'], 'aluno' => $aluno ?: null])) }}" class="lb-card" style="--tone: {{ $tone }};">
                    <div class="lb-strip"></div>
                    <div class="lb-body">
                        <div class="lb-tags">
                            @if(!empty($item['own']))<span class="lb-tag" style="--tone:#0b0b12;">Seu modelo</span>@endif
                            @foreach($item['categories'] as $c)
                                <span class="lb-tag" style="--tone: {{ $catTone[$c] ?? '#8b5cf6' }};">{{ $categories[$c] ?? $c }}</span>
                            @endforeach
                        </div>
                        <div class="lb-name">{{ $item['name'] }}</div>
                        <div class="lb-desc">{{ $item['description'] }}</div>
                        @if($isDiet)
                            <div class="lb-meta">
                                <div><b>{{ number_format($item['kcal'], 0, ',', '.') }}</b><span>kcal/dia</span></div>
                                <div><b>{{ $item['macros']['protein'] }} g</b><span>proteína</span></div>
                                <div><b>{{ $item['macros']['carbs'] }} g</b><span>carboidrato</span></div>
                            </div>
                        @else
                            <div class="lb-days">
                                @foreach($item['days'] as $d)
                                    <span class="lb-day">{{ $d['name'] }}</span>
                                @endforeach
                            </div>
                            <div style="font-size:12.5px;color:#6b6b80;"><b style="color:#33334a;">{{ $item['level'] }}</b> · {{ $item['frequency'] }}</div>
                        @endif
                    </div>
                    <div class="lb-foot">Ver e usar <span>→</span></div>
                </a>
            @endforeach
        </div>
    @elseif($cat === 'meus')
        <div class="lb-empty">
            Você ainda não salvou nenhum modelo.<br>
            Abra um {{ $isDiet ? 'dieta' : 'treino' }} que você montou (à mão ou com IA) e toque em <b>Salvar na biblioteca</b>.
        </div>
    @else
        <div class="lb-empty">Nada encontrado com esse filtro. <a href="{{ route('personal.library.index', $section) }}" style="color:#7c3aed;font-weight:700;">Ver todos</a></div>
    @endif
</div>
@endsection
