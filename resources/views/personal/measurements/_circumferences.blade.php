{{-- Circunferências com o boneco numerado (mesma numeração da planilha de avaliação).
     De frente: o lado direito do aluno fica à esquerda do desenho. --}}
@php
    $bodyMap = 'App\Support\BodyMap';
    $m = $measurement ?? null;
    $val = function ($f) use ($m) { $v = old($f, $m?->$f); if ($v === null || $v === '') return ''; return is_numeric($v) ? rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') : $v; };
    // [número, nome, [[campo, rótulo curto], ...], forma no desenho]
    // forma: ['t', y, x1, x2] linha única no tronco; ['p', y, [x1, x2] direito, [x1, x2] esquerdo, braço?]
    $pts = [
        [1, 'Ombro', [['ombro', '']], ['t', 84, 66, 174]],
        [2, 'Tórax', [['torax', '']], ['t', 114, 83, 157]],
        [3, 'Cintura', [['waist', '']], ['t', 152, 90, 150]],
        [4, 'Abdômen', [['abdomen', '']], ['t', 170, 88, 152]],
        [5, 'Abdômen inferior', [['abdomen_inferior', '']], ['t', 186, 85, 155]],
        [6, 'Braço', [['right_arm', 'D relaxado'], ['left_arm', 'E relaxado'], ['right_arm_contracted', 'D contraído'], ['left_arm_contracted', 'E contraído']], ['p', 130, [52, 79], [161, 188], true]],
        [7, 'Antebraço', [['right_forearm', 'D'], ['left_forearm', 'E']], ['p', 190, [48, 68], [172, 192], true]],
        [8, 'Quadril', [['hips', '']], ['t', 206, 78, 162]],
        [9, 'Coxa proximal', [['right_thigh_proximal', 'D'], ['left_thigh_proximal', 'E']], ['p', 226, [80, 118], [122, 160], false]],
        [10, 'Coxa medial', [['right_thigh_medial', 'D'], ['left_thigh_medial', 'E']], ['p', 260, [83, 115], [125, 157], false]],
        [11, 'Coxa distal', [['right_thigh_distal', 'D'], ['left_thigh_distal', 'E']], ['p', 292, [87, 112], [128, 153], false]],
        [12, 'Panturrilha', [['right_calf', 'D'], ['left_calf', 'E']], ['p', 342, [86, 109], [131, 154], false]],
    ];
    $all = [];
    foreach ($pts as $p) { foreach ($p[2] as [$f]) { $all[$f] = $val($f); } }
@endphp
<div class="md-card mb-6" x-data="{ c: @js($all), foco: 0,
        cheio(fs) { return fs.every(f => this.c[f] !== '' && this.c[f] !== null); },
        algum(fs) { return fs.some(f => this.c[f] !== '' && this.c[f] !== null); },
        get feitas() { return Object.values(this.c).filter(v => v !== '' && v !== null).length; } }">
    <div class="md-head">
        <div>
            <div class="md-title">Circunferências <span>(cm)</span></div>
            <div class="md-sub">Os números do boneco são os mesmos da lista. Lado <b>D</b> = direito do aluno (à esquerda no desenho).</div>
        </div>
        <div class="md-count"><b x-text="feitas"></b> de {{ count($all) }} preenchidas</div>
    </div>

    <div class="md-split md-split-c">
        <figure class="md-fig-c">
            <svg viewBox="0 10 240 420" class="md-svg" role="img" aria-label="Boneco com os pontos de circunferência numerados">
                <defs><linearGradient id="mdG3" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ede9fe"/><stop offset="1" stop-color="#dff6fd"/></linearGradient></defs>
                {!! $bodyMap::silhouette('url(#mdG3)') !!}
                @foreach($pts as [$n, $nome, $fields, $shape])
                    @php
                        $fs = str_replace('"', "'", json_encode(array_column($fields, 0)));
                        if ($shape[0] === 't') {
                            $y = $shape[1]; $segs = [[$shape[2], $shape[3]]]; $dots = [120];
                        } else {
                            $y = $shape[1]; $segs = [$shape[2], $shape[3]];
                            $dots = $shape[4] ? [$shape[2][0] - 11, $shape[3][1] + 11] : [($shape[2][0] + $shape[2][1]) / 2, ($shape[3][0] + $shape[3][1]) / 2];
                        }
                    @endphp
                    <g class="md-cpt" :class="{ on: foco === {{ $n }}, ok: cheio({{ $fs }}), part: !cheio({{ $fs }}) && algum({{ $fs }}) }"
                       @click="$refs.c{{ $n }}.focus()">
                        @foreach($segs as [$x1, $x2])<line x1="{{ $x1 }}" y1="{{ $y }}" x2="{{ $x2 }}" y2="{{ $y }}" class="md-cline"/>@endforeach
                        @foreach($dots as $cx)<circle cx="{{ $cx }}" cy="{{ $y }}" r="7.5" class="md-cdot"/><text x="{{ $cx }}" y="{{ $y + 3.3 }}" text-anchor="middle" class="md-cnum">{{ $n }}</text>@endforeach
                    </g>
                @endforeach
                <text x="62" y="426" text-anchor="middle" class="md-side">direito</text>
                <text x="178" y="426" text-anchor="middle" class="md-side">esquerdo</text>
            </svg>
        </figure>

        <div class="md-list">
            @foreach($pts as [$n, $nome, $fields])
                @php $fs = str_replace('"', "'", json_encode(array_column($fields, 0))); @endphp
                <div class="md-row" :class="{ on: foco === {{ $n }}, ok: cheio({{ $fs }}) }">
                    <span class="md-n">{{ $n }}</span>
                    <span class="md-name">{{ $nome }}</span>
                    <div class="md-ins {{ count($fields) === 1 ? 'one' : '' }}">
                        @foreach($fields as $i => [$f, $short])
                            <label>
                                @if($short)<small>{{ $short }}</small>@endif
                                <input type="number" step="0.1" min="0" name="{{ $f }}" x-model="c.{{ $f }}" inputmode="decimal" placeholder="cm"
                                       @if($i === 0) x-ref="c{{ $n }}" @endif
                                       @focus="foco = {{ $n }}" @blur="foco = 0">
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
