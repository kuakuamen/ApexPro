@extends('layouts.app')

@section('content')
@php
    use App\Support\Boneco;
    use App\Support\StIcon;
    $swatches = [
        'skin' => ['#f6d7c3', '#eebd98', '#d8a27c', '#b97c55', '#8d5a3b', '#5e3a26', '#3b2419'],
        'eyes' => ['#5b3a1e', '#2f2f2f', '#3f7a3a', '#2e6fb5', '#7fa7c9', '#8a6d3b'],
        'hair' => ['#111111', '#2a1b12', '#5b3a22', '#9a6b3f', '#d9b56c', '#b5432b', '#9ca3af', '#7c3aed', '#ec4899'],
        'top' => ['#7c3aed', '#111827', '#ffffff', '#ec4899', '#10b981', '#06b6d4', '#f97316', '#e11d48'],
        'bottom' => ['#111827', '#1e1b4b', '#374151', '#7c3aed', '#0f766e', '#9d174d', '#ffffff'],
    ];
    $hairStyles = Boneco::hairOptions($gender ?? 'm');
@endphp
<style>
    .bn-hero { background: radial-gradient(120% 80% at 50% 30%, #ffffff 0%, #f3efff 60%, #ebe4ff 100%); border: 1px solid #e4dcff; border-radius: 22px; padding: 16px 16px 18px; text-align: center; position: relative; overflow: hidden; }
    .bn-lv { position: absolute; top: 14px; left: 14px; z-index: 2; background: var(--st-v); color: #fff; border-radius: 14px; padding: 6px 11px; font-weight: 800; font-size: 13px; line-height: 1.1; text-align: center; }
    .bn-lv b { display: block; font-size: 22px; }
    .bn-stage { position: absolute; top: 14px; right: 14px; z-index: 2; }
    /* Palco: academia à noite (luzes quentes no teto, brilho lilás e piso) */
    .bn-3d { width: calc(100% + 32px); height: 460px; margin: -16px -16px 10px; touch-action: none; cursor: grab; position: relative; overflow: hidden;
        background:
            radial-gradient(60% 28% at 50% 88%, rgba(168, 85, 247, .28), transparent 70%),
            radial-gradient(40% 50% at 50% 46%, rgba(255, 214, 170, .16), transparent 70%),
            linear-gradient(180deg, transparent 72%, rgba(0, 0, 0, .35) 72.2%, rgba(30, 18, 48, .9) 100%),
            linear-gradient(180deg, #1b1424 0%, #2a1f33 55%, #3a2a3c 72%);
    }
    .bn-3d::before { content: ""; position: absolute; inset: 0; pointer-events: none;
        background:
            linear-gradient(100deg, transparent 8%, rgba(255, 220, 180, .55) 8.5%, rgba(255, 220, 180, .55) 30%, transparent 30.5%) 0 26px / 100% 5px no-repeat,
            linear-gradient(80deg, transparent 58%, rgba(255, 220, 180, .45) 58.5%, rgba(255, 220, 180, .45) 88%, transparent 88.5%) 0 44px / 100% 4px no-repeat,
            radial-gradient(18% 60% at 6% 50%, rgba(0, 0, 0, .35), transparent 70%),
            radial-gradient(18% 60% at 94% 50%, rgba(0, 0, 0, .35), transparent 70%);
        filter: blur(1.5px);
    }
    .bn-3d canvas { position: relative; }
    .bn-3d.tired { filter: saturate(.5) brightness(.95); }
    .bn-3d .bn-load { position: absolute; inset: 0; display: grid; place-items: center; color: #d6cce6; font-size: 13px; font-weight: 600; }
    .bn-hero .bn-lv, .bn-hero .bn-stage { top: 14px; }
    .bn-zz { position: absolute; top: 70px; right: 26%; z-index: 2; font-weight: 800; color: #8a8aa0; font-size: 22px; animation: bnzz 2.4s ease-in-out infinite; }
    @keyframes bnzz { 0%, 100% { opacity: .3; transform: translateY(4px); } 50% { opacity: 1; transform: translateY(-4px); } }
    .bn-hint { font-size: 12px; color: var(--st-mut); margin-top: -4px; }
    .bn-name { font-size: 22px; font-weight: 800; margin-top: 2px; }
    .bn-xp { display: flex; justify-content: space-between; font-size: 12.5px; color: var(--st-mut); font-weight: 600; margin: 10px 2px 5px; }
    .bn-attrs { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
    .bn-attr { background: #fff; border: 1px solid var(--st-line); border-radius: 16px; padding: 12px 8px; text-align: center; }
    .bn-attr .st-i { width: 22px; height: 22px; margin: 0 auto 4px; display: block; }
    .bn-attr b { display: block; font-size: 20px; font-weight: 800; line-height: 1.1; }
    .bn-attr span { font-size: 12px; color: var(--st-mut); }
    .bn-steps { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 4px; }
    .bn-steps div { text-align: center; }
    .bn-steps i { display: block; height: 8px; border-radius: 99px; background: #ececf2; margin-bottom: 6px; }
    .bn-steps div.done i { background: var(--st-v2); } .bn-steps div.on i { background: var(--st-v); }
    .bn-steps small { display: block; font-size: 11px; font-weight: 700; color: var(--st-mut); line-height: 1.2; }
    .bn-steps div.on small { color: var(--st-v); }
    .bn-ach { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
    .bn-ach > div { display: flex; gap: 9px; align-items: center; border: 1px solid var(--st-line); border-radius: 14px; padding: 10px; }
    .bn-ach > div.off { opacity: .5; }
    .bn-ach .m { font-size: 22px; line-height: 1; }
    .bn-ach b { display: block; font-size: 13.5px; line-height: 1.2; }
    .bn-ach span { font-size: 11.5px; color: var(--st-mut); line-height: 1.2; display: block; }
    .bn-how li { display: flex; justify-content: space-between; gap: 10px; padding: 9px 0; border-bottom: 1px solid var(--st-line); font-size: 14px; }
    .bn-how li:last-child { border-bottom: 0; }
    .bn-how li b { color: var(--st-v); white-space: nowrap; }
    .bn-pick { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .bn-pick a { display: flex; flex-direction: column; align-items: center; gap: 6px; border: 1.5px solid var(--st-line); border-radius: 18px; padding: 22px 8px; text-decoration: none; color: inherit; font-weight: 700; font-size: 15px; }
    .bn-pick a span { font-size: 40px; line-height: 1; }
    .bn-pick a:hover { border-color: var(--st-v); background: var(--st-vbg); }
    .bn-cz-tabs { display: flex; gap: 6px; overflow-x: auto; padding-bottom: 2px; margin-bottom: 12px; }
    .bn-cz-tabs button { flex-shrink: 0; border: 1.5px solid var(--st-line); background: #fff; border-radius: 999px; padding: 7px 13px; font-size: 13px; font-weight: 700; color: var(--st-mut); cursor: pointer; }
    .bn-cz-tabs button.on { border-color: var(--st-v); color: var(--st-v); background: var(--st-vbg); }
    .bn-cz-row { display: none; flex-wrap: wrap; gap: 10px; align-items: center; }
    .bn-cz-row.on { display: flex; }
    .bn-sw { width: 38px; height: 38px; border-radius: 50%; border: 2px solid #fff; box-shadow: 0 0 0 1.5px var(--st-line); cursor: pointer; padding: 0; }
    .bn-sw.on { box-shadow: 0 0 0 2.5px var(--st-v); }
    .bn-sw-custom { position: relative; overflow: hidden; background: conic-gradient(red, yellow, lime, cyan, blue, magenta, red); }
    .bn-sw-custom input { position: absolute; inset: -8px; opacity: 0; cursor: pointer; }
    .bn-opt { border: 1.5px solid var(--st-line); background: #fff; border-radius: 12px; padding: 9px 13px; font-size: 13.5px; font-weight: 700; cursor: pointer; }
    .bn-opt.on { border-color: var(--st-v); color: var(--st-v); background: var(--st-vbg); }
    /* Estilo img: o fundo do palco é a mesma cor do fundo das imagens, com luz de cima e sombra nos cantos */
    .bn-3d.img { background: #34273c; }
    .bn-3d.img::before { z-index: 1; filter: none;
        background: radial-gradient(55% 40% at 50% 0%, rgba(255, 220, 180, .10), transparent 70%),
                    radial-gradient(90% 70% at 50% 55%, transparent 55%, rgba(14, 8, 22, .55) 100%); }
    .bn-chars { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
    .bn-char { border: 2px solid var(--st-line); background: #34273c; border-radius: 16px; padding: 0; cursor: pointer; overflow: hidden; display: flex; flex-direction: column; }
    .bn-char img { width: 100%; aspect-ratio: 420 / 620; object-fit: cover; object-position: 50% 0; display: block; }
    .bn-char span { background: #fff; color: var(--st-tx); font-size: 11.5px; font-weight: 700; line-height: 1.25; padding: 7px 4px; min-height: 42px; display: grid; place-items: center; }
    .bn-char.on { border-color: var(--st-v); box-shadow: 0 0 0 2px var(--st-v); }
    .bn-char.on span { color: var(--st-v); }
    .bn-save { margin-top: 14px; }
    /* Depois de escolher, só o boneco escolhido aparece; "Trocar boneco" reabre as opções. */
    .bn-picked-row { display: none; align-items: center; gap: 14px; }
    .bn-picked-row .bn-char { width: 84px; flex-shrink: 0; cursor: default; }
    .bn-picked-row .bn-char span { display: none; }
    .bn-picked-info b { display: block; font-size: 15px; color: var(--st-tx); }
    .bn-picked-info button { margin-top: 6px; background: none; border: 0; padding: 0; font: inherit; font-size: 13px; color: var(--st-v); font-weight: 700; text-decoration: underline; cursor: pointer; }
    #bn-custom.picked .bn-picked-row { display: flex; }
    #bn-custom.picked .bn-pick-all { display: none; }
    .bn-saved { font-size: 13px; color: var(--st-g-dk); font-weight: 700; text-align: center; margin-top: 8px; display: none; }
</style>

<div class="st">
    <div style="display:flex;align-items:center;gap:12px;">
        <a href="{{ route('student.dashboard') }}" class="st-back" aria-label="Voltar">{!! StIcon::svg('arrow-left') !!}</a>
        <div>
            <div class="st-h1">Meu boneco</div>
            <div class="st-sub">Ele fica mais forte a cada treino que você finaliza.</div>
        </div>
    </div>

    @if(! $gender)
        <div class="st-card">
            <div class="st-row-title" style="margin-bottom:10px;">Escolha seu boneco</div>
            <div class="bn-pick">
                <a href="{{ route('student.boneco', ['boneco' => 'f']) }}"><span>👩</span>Feminino</a>
                <a href="{{ route('student.boneco', ['boneco' => 'm']) }}"><span>👨</span>Masculino</a>
            </div>
        </div>
    @else
        <div class="bn-hero">
            <div class="bn-lv">Nível<b>{{ $b['level'] }}</b></div>
            <div class="bn-stage"><span class="st-pill v">{{ $b['stage_name'] }}</span></div>
            @if($b['tired'])<div class="bn-zz">z Z</div>@endif
            <div id="bn3d" class="bn-3d {{ Boneco::STYLE === 'img' ? 'img' : '' }} {{ $b['tired'] && Boneco::STYLE !== 'img' ? 'tired' : '' }}" aria-label="Seu boneco. Arraste para os lados para girar."><div class="bn-load">Carregando seu boneco…</div></div>
            <div class="bn-hint">{{ Boneco::STYLE === 'img' ? 'Arraste para os lados para ver de frente, de lado e de costas' : 'Arraste para girar · pinça para aproximar' }}</div>
            <div class="bn-name">{{ $b['name'] }}</div>
            <div class="bn-xp"><span>{{ $b['xp'] }} XP</span><span>faltam {{ $b['xp_to_next'] }} XP para o nível {{ $b['level'] + 1 }}</span></div>
            <div class="st-bar"><div style="width: {{ $b['level_pct'] }}%"></div></div>
        </div>

        @if($b['tired'])
            <div class="st-note">{!! StIcon::svg('clock', 'st-i') !!}<span>Seu boneco está parado há {{ $b['days_idle'] }} dias e ficou cansado. Finalize um treino para ele voltar com tudo. Ele não perde nada do que conquistou.</span></div>
        @elseif($b['treinos'] === 0)
            <div class="st-note" style="background:var(--st-vbg);border-color:#ddd6fe;color:var(--st-v);">{!! StIcon::svg('play', 'st-i') !!}<span>Finalize seu primeiro treino no app para o seu boneco começar a evoluir.</span></div>
        @endif

        {{-- Corpo pela avaliação física --}}
        @php
            $fmt = fn ($v, $d = 1) => $v === null ? '—' : ($d > 0 ? rtrim(rtrim(number_format($v, $d, ',', '.'), '0'), ',') : number_format($v, 0, ',', '.'));
            $bmiLabel = fn ($bmi) => $bmi === null ? null : ($bmi < 18.5 ? 'abaixo do peso' : ($bmi < 25 ? 'peso adequado' : ($bmi < 30 ? 'acima do peso' : 'bem acima do peso')));
            $now = $body['now']; $first = $body['first'];
        @endphp
        <div class="st-card" id="bn-body">
            @if($now)
                <div class="st-row" style="justify-content:space-between;margin-bottom:10px;">
                    <div class="st-row-title">Seu corpo hoje</div>
                    <span class="st-pill n">avaliação de {{ $now['date'] }}</span>
                </div>
                <div class="st-sub" style="font-size:13px;margin:-4px 0 10px;">O boneco tem o formato do seu corpo na última avaliação. A cada nova avaliação ele muda junto com você.</div>
                <div class="st-stats">
                    <div class="st-stat"><b>{{ $fmt($now['weight']) }}</b><span>kg</span></div>
                    <div class="st-stat"><b>{{ $now['height'] ? $fmt($now['height'], 0) : '—' }}</b><span>cm</span></div>
                    @if($now['body_fat'])
                        <div class="st-stat"><b>{{ $fmt($now['body_fat']) }}%</b><span>gordura</span></div>
                    @else
                        <div class="st-stat"><b>{{ $fmt($now['bmi']) }}</b><span>IMC{{ $bmiLabel($now['bmi']) ? ' · ' . $bmiLabel($now['bmi']) : '' }}</span></div>
                    @endif
                </div>
                @if($first)
                    @php
                        $dw = ($now['weight'] && $first['weight']) ? round($now['weight'] - $first['weight'], 1) : null;
                        $dbf = ($now['body_fat'] && $first['body_fat']) ? round($now['body_fat'] - $first['body_fat'], 1) : null;
                    @endphp
                    <div class="st-row-title" style="font-size:14px;margin:14px 0 8px;">Compare no boneco</div>
                    <div class="bn-cz-tabs" style="margin-bottom:8px;">
                        <button type="button" data-fat="{{ $first['fat'] }}">Primeira avaliação · {{ $first['date'] }}</button>
                        <button type="button" data-fat="{{ $now['fat'] }}" class="on">Agora · {{ $now['date'] }}</button>
                    </div>
                    <div class="st-sub" style="font-size:13px;">
                        @if($dw !== null)
                            Peso: <b>{{ $dw > 0 ? '+' : '' }}{{ $fmt($dw) }} kg</b>
                        @endif
                        @if($dbf !== null)
                            · Gordura: <b>{{ $dbf > 0 ? '+' : '' }}{{ $fmt($dbf) }} pontos</b>
                        @endif
                        desde a primeira avaliação.
                    </div>
                @endif
            @else
                <div class="st-row-title" style="margin-bottom:4px;">Seu corpo no boneco</div>
                <div class="st-sub" style="font-size:13px;">O boneco ainda está no formato padrão. Depois da sua avaliação física com o personal (peso e altura, ou % de gordura), ele fica com o formato do seu corpo e vai mudando a cada nova avaliação.</div>
            @endif
        </div>

        @if(Boneco::STYLE === 'img')
        {{-- Escolher o boneco que mais parece com o aluno (salva na hora) --}}
        @php
            $thumbBody = Boneco::bodyLevel($body['now']['fat'] ?? null);
            $thumbMus = Boneco::muscleLevel((int) $b['stage']);
        @endphp
        @php
            $chosenChar = $look['character'] ?? null;
            $chosenLabel = collect(Boneco::characters($gender))->firstWhere(0, $chosenChar)[1] ?? '';
            $hasChosen = in_array(auth()->user()->boneco_look['character'] ?? null, array_column(Boneco::characters($gender), 0), true); // aluno que nunca escolheu continua vendo as opções
        @endphp
        <div class="st-card {{ $hasChosen ? 'picked' : '' }}" id="bn-custom">
            <div class="bn-picked-row">
                <div class="bn-char on" aria-hidden="true">
                    <img id="bn-picked-img" src="{{ asset("boneco-img/$chosenChar-b$thumbBody-$thumbMus-0.webp") }}" alt="">
                    <span id="bn-picked-label">{{ $chosenLabel }}</span>
                </div>
                <div class="bn-picked-info">
                    <span class="st-sub" style="font-size:12.5px;">Seu boneco</span>
                    <b id="bn-picked-name">{{ $chosenLabel }}</b>
                    <button type="button" id="bn-change">Trocar boneco</button>
                </div>
            </div>
            <div class="bn-pick-all">
            <div class="st-row-title" style="margin-bottom:4px;">Qual boneco parece com você?</div>
            <div class="st-sub" style="font-size:13px;margin-bottom:12px;">Escolha o que mais se parece com você. O corpo dele segue a sua avaliação física e os seus treinos.</div>
            <div class="bn-chars">
                @foreach(Boneco::characters($gender) as [$code, $label])
                    <button type="button" class="bn-char" data-key="character" data-val="{{ $code }}" aria-label="{{ $label }}">
                        <img src="{{ asset("boneco-img/$code-b$thumbBody-$thumbMus-0.webp") }}" alt="" loading="lazy">
                        <span>{{ $label }}</span>
                    </button>
                @endforeach
            </div>
            </div>
            <div class="bn-saved" id="bn-saved">Boneco salvo! ✅</div>
        </div>
        @else
        {{-- Personalizar --}}
        <div class="st-card" id="bn-custom">
            <div class="st-row-title" style="margin-bottom:10px;">Personalizar</div>
            <div class="bn-cz-tabs">
                @foreach(['skin' => 'Pele', 'hairStyle' => 'Cabelo', 'hair' => 'Cor do cabelo', 'eyes' => 'Olhos', 'top' => 'Blusa', 'bottom' => ($gender === 'f' ? 'Legging' : 'Short')] as $k => $label)
                    <button type="button" data-tab="{{ $k }}" class="{{ $loop->first ? 'on' : '' }}">{{ $label }}</button>
                @endforeach
            </div>
            @foreach($swatches as $k => $colors)
                <div class="bn-cz-row {{ $k === 'skin' ? 'on' : '' }}" data-row="{{ $k }}">
                    @foreach($colors as $c)
                        <button type="button" class="bn-sw" style="background:{{ $c }}" data-key="{{ $k }}" data-val="{{ $c }}" aria-label="Cor {{ $c }}"></button>
                    @endforeach
                    <label class="bn-sw bn-sw-custom" title="Outra cor"><input type="color" data-key="{{ $k }}" aria-label="Escolher outra cor"></label>
                </div>
            @endforeach
            <div class="bn-cz-row" data-row="hairStyle">
                @foreach($hairStyles as [$v, $label])
                    <button type="button" class="bn-opt" data-key="hairStyle" data-val="{{ $v }}">{{ $label }}</button>
                @endforeach
                @if($gender === 'm' && Boneco::STYLE === 'classic')
                    <button type="button" class="bn-opt" data-key="beard" data-toggle="1">Barba</button>
                @endif
            </div>
            <button type="button" class="st-btn st-btn-v bn-save" id="bn-save">Salvar visual</button>
            <div class="bn-saved" id="bn-saved">Visual salvo! ✅</div>
        </div>
        @endif

        <div class="bn-attrs">
            <div class="bn-attr">{!! StIcon::svg('barbell', 'st-i') !!}<b>{{ $b['treinos'] }}</b><span>Força<br>treinos feitos</span></div>
            <div class="bn-attr" style="color:var(--st-g-dk)">{!! StIcon::svg('salad', 'st-i') !!}<b style="color:var(--st-tx)">{{ $b['dieta_tudo'] }}</b><span>Dieta<br>dias em dia</span></div>
            <div class="bn-attr" style="color:var(--st-o)">{!! StIcon::svg('flame', 'st-i') !!}<b style="color:var(--st-tx)">{{ $b['constancy'] }}%</b><span>Constância<br>últimos 30 dias</span></div>
        </div>

        <div class="st-card">
            <div class="st-row" style="justify-content:space-between;margin-bottom:12px;">
                <div class="st-row-title">Evolução do corpo</div>
                @if($b['next_stage_name'])
                    <span class="st-pill n">faltam {{ $b['treinos_to_next'] }} {{ $b['treinos_to_next'] === 1 ? 'treino' : 'treinos' }}</span>
                @else
                    <span class="st-pill o">forma máxima</span>
                @endif
            </div>
            <div class="bn-steps">
                @foreach(Boneco::STAGES as $i => $st)
                    <div class="{{ $i < $b['stage'] ? 'done' : ($i === $b['stage'] ? 'on' : '') }}"><i></i><small>{{ $st['name'] }}<br>{{ $st['min'] }}+</small></div>
                @endforeach
            </div>
            @if($b['next_stage_name'])
                <div class="st-sub" style="font-size:12.5px;margin-top:10px;">Com mais treinos o corpo do boneco ganha músculo até virar <b>Atleta</b>. Próxima forma: <b>{{ $b['next_stage_name'] }}</b>.</div>
            @endif
        </div>

        <div class="st-card">
            <div class="st-row-title" style="margin-bottom:10px;">Conquistas</div>
            <div class="bn-ach">
                @foreach($b['achievements'] as [$title, $desc, $ok])
                    <div class="{{ $ok ? '' : 'off' }}">
                        <span class="m">{{ $ok ? '🏅' : '🔒' }}</span>
                        <div><b>{{ $title }}</b><span>{{ $desc }}</span></div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="st-card">
            <div class="st-row-title" style="margin-bottom:4px;">Como ganhar XP</div>
            <ul class="bn-how" style="list-style:none;margin:0;padding:0;">
                <li><span>Finalizar o treino do dia</span><b>+{{ Boneco::XP_TREINO }} XP e +1 força</b></li>
                <li><span>Dieta: segui tudo</span><b>+{{ Boneco::XP_DIETA['tudo'] }} XP</b></li>
                <li><span>Dieta: segui em parte</span><b>+{{ Boneco::XP_DIETA['parte'] }} XP</b></li>
            </ul>
        </div>

        @if($canSwitch)
            <div style="text-align:center;">
                <a href="{{ route('student.boneco', ['boneco' => $gender === 'f' ? 'm' : 'f']) }}" class="st-sub" style="text-decoration:underline;">Trocar para boneco {{ $gender === 'f' ? 'masculino' : 'feminino' }}</a>
            </div>
        @endif
    @endif

    {{-- O boneco é opcional: o aluno pode tirar da tela inicial (o visual e o progresso ficam guardados). --}}
    <form method="POST" action="{{ route('student.boneco.toggle') }}" style="text-align:center;margin-top:4px;"
          onsubmit="return confirm('Desativar o boneco? Ele sai da sua tela inicial, mas o visual e o progresso ficam guardados.');">
        @csrf
        <input type="hidden" name="on" value="0">
        <button type="submit" class="st-sub" style="background:none;border:0;font:inherit;font-size:13px;text-decoration:underline;cursor:pointer;">Desativar boneco</button>
    </form>
</div>

@if($gender)
    @vite(\App\Support\Boneco::viewerScript())
    <script type="module">
        const el = document.getElementById('bn3d');
        const saved = @json((object) $look);
        const gender = @json($gender);
        const { mountBoneco, DEFAULT_LOOK } = window.ApexBoneco;
        let look = { ...DEFAULT_LOOK[gender], ...saved };

        const mark = () => {
            document.querySelectorAll('#bn-custom [data-key]').forEach((b) => {
                const k = b.dataset.key;
                if (b.dataset.toggle) b.classList.toggle('on', !!look[k]);
                else if (b.dataset.val) b.classList.toggle('on', String(look[k]).toLowerCase() === b.dataset.val.toLowerCase());
            });
        };
        mark();

        window.bonecoReady = mountBoneco(el, { gender, stage: {{ (int) $b['stage'] }}, tired: {{ $b['tired'] ? 'true' : 'false' }}, look, fat: @json($body['now']['fat'] ?? null) ?? undefined })
            .then((api) => { el.querySelector('.bn-load')?.remove(); window.boneco = api; return api; })
            .catch(() => { el.querySelector('.bn-load').textContent = 'Não foi possível carregar o boneco. Verifique a internet e abra de novo.'; });

        const set = async (k, v) => {
            look[k] = v;
            mark();
            document.getElementById('bn-saved').style.display = 'none';
            (await window.bonecoReady)?.setLook({ [k]: v });
        };
        document.querySelectorAll('#bn-custom .bn-cz-tabs button').forEach((t) => t.addEventListener('click', () => {
            document.querySelectorAll('#bn-custom .bn-cz-tabs button').forEach((x) => x.classList.toggle('on', x === t));
            document.querySelectorAll('#bn-custom .bn-cz-row').forEach((r) => r.classList.toggle('on', r.dataset.row === t.dataset.tab));
        }));
        document.querySelectorAll('#bn-custom button[data-key]').forEach((b) => b.addEventListener('click', () => set(b.dataset.key, b.dataset.toggle ? !look[b.dataset.key] : b.dataset.val)));
        document.querySelectorAll('#bn-custom input[type=color]').forEach((i) => i.addEventListener('input', () => set(i.dataset.key, i.value)));

        document.querySelectorAll('#bn-body [data-fat]').forEach((b) => b.addEventListener('click', async () => {
            document.querySelectorAll('#bn-body [data-fat]').forEach((x) => x.classList.toggle('on', x === b));
            (await window.bonecoReady)?.setFat(parseFloat(b.dataset.fat));
        }));

        const save = async (data) => {
            const r = await fetch(@json(route('student.boneco.look')), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body: JSON.stringify(data),
            });
            if (!r.ok) throw new Error();
            document.getElementById('bn-saved').style.display = 'block';
        };

        // Personagens prontos: escolher já salva.
        document.querySelectorAll('#bn-custom .bn-char').forEach((b) => b.addEventListener('click', () => {
            save({ character: b.dataset.val }).then(() => {
                // Escolheu: some a lista, fica só o boneco escolhido.
                const card = document.getElementById('bn-custom');
                document.getElementById('bn-picked-img').src = b.querySelector('img').src;
                document.getElementById('bn-picked-label').textContent = b.querySelector('span').textContent;
                document.getElementById('bn-picked-name').textContent = b.querySelector('span').textContent;
                card.classList.add('picked');
            }).catch(() => alert('Não foi possível salvar. Tente de novo.'));
        }));
        document.getElementById('bn-change')?.addEventListener('click', () => {
            document.getElementById('bn-saved').style.display = 'none';
            document.getElementById('bn-custom').classList.remove('picked');
        });

        document.getElementById('bn-save')?.addEventListener('click', async (e) => {
            const btn = e.currentTarget;
            btn.disabled = true;
            try {
                await save(look);
            } catch {
                alert('Não foi possível salvar. Tente de novo.');
            } finally {
                btn.disabled = false;
            }
        });
    </script>
@endif
@endsection
