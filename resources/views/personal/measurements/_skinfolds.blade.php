{{-- Dobras cutâneas com o boneco de frente e de costas. Cada ponto acende quando o campo está em foco
     e fica verde quando já tem valor; clicar no ponto leva ao campo. Desenho próprio (App\Support\BodyMap). --}}
@php
    $bodyMap = 'App\Support\BodyMap';
    $m = $measurement ?? null;
    $val = function ($f) use ($m) { $v = old($f, $m?->$f); if ($v === null || $v === '') return ''; return is_numeric($v) ? rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') : $v; };
    // [campo, rótulo, lado da figura, x, y, y do rótulo]
    $front = [
        ['toracica', 'Torácica', 102, 100, 78],
        ['axilar_media', 'Axilar média', 91, 128, 116],
        ['bicipital', 'Bicipital', 65, 142, 154],
        ['abdominal_fold', 'Abdominal', 108, 176, 192],
        ['suprailiaca', 'Supra-ilíaca', 90, 196, 230],
        ['coxa_fold', 'Coxa', 99, 262, 272],
    ];
    $back = [
        ['subescapular', 'Subescapular', 140, 116, 104],
        ['tricipital', 'Tricipital', 175, 140, 150],
        ['panturrilha_fold', 'Panturrilha', 136, 338, 338],
    ];
    $order = [
        ['subescapular', 'Subescapular'], ['tricipital', 'Tricipital'], ['bicipital', 'Bicipital'],
        ['toracica', 'Torácica'], ['abdominal_fold', 'Abdominal'], ['axilar_media', 'Axilar média'],
        ['suprailiaca', 'Supra-ilíaca'], ['coxa_fold', 'Coxa'], ['panturrilha_fold', 'Panturrilha'],
    ];
    $dot = function ($f, $label, $x, $y, $ly, $side) {
        $lx = $side === 'left' ? -8 : 248;
        $anchor = $side === 'left' ? 'end' : 'start';
        $tx = $side === 'left' ? $lx - 4 : $lx + 4;
        return '<g class="md-pt" :class="{ on: foco === \'' . $f . '\', ok: ' . $f . ' !== \'\' && ' . $f . ' !== null }" @click="$refs.' . $f . '.focus()">'
            . '<path d="M' . $x . ' ' . $y . ' L' . ($side === 'left' ? $x - 14 : $x + 14) . ' ' . $ly . ' L' . $lx . ' ' . $ly . '" class="md-lead"/>'
            . '<circle cx="' . $x . '" cy="' . $y . '" r="15" class="md-halo"/>'
            . '<circle cx="' . $x . '" cy="' . $y . '" r="4.5" class="md-core"/>'
            . '<text x="' . $tx . '" y="' . ($ly + 4) . '" text-anchor="' . $anchor . '" class="md-lbl">' . e($label)
            . '<tspan class="md-val" x="' . $tx . '" dy="17" x-text="' . $f . ' ? String(' . $f . ').replace(\'.\', \',\') + \' mm\' : \'\'"></tspan></text>'
            . '</g>';
    };
@endphp
<div id="skinfolds_container" class="md-card mb-6" x-data="{
    subescapular: @js($val('subescapular')),
    tricipital: @js($val('tricipital')),
    bicipital: @js($val('bicipital')),
    toracica: @js($val('toracica')),
    abdominal_fold: @js($val('abdominal_fold')),
    axilar_media: @js($val('axilar_media')),
    suprailiaca: @js($val('suprailiaca')),
    coxa_fold: @js($val('coxa_fold')),
    panturrilha_fold: @js($val('panturrilha_fold')),
    foco: '',
    soma: '',
    calculateSum() {
        const f = ['subescapular','tricipital','bicipital','toracica','abdominal_fold','axilar_media','suprailiaca','coxa_fold','panturrilha_fold'];
        const sum = f.reduce((t, k) => t + (parseFloat(this[k]) || 0), 0);
        this.soma = sum > 0 ? sum.toFixed(1) : '';
        document.querySelector('input[name=sum_skinfolds]').value = this.soma;
    },
    get feitas() { return ['subescapular','tricipital','bicipital','toracica','abdominal_fold','axilar_media','suprailiaca','coxa_fold','panturrilha_fold'].filter(k => this[k] !== '' && this[k] !== null).length; }
}" x-init="calculateSum()">
    <div class="md-head">
        <div>
            <div class="md-title">Dobras cutâneas <span>(mm)</span></div>
            <div class="md-sub">Clique num ponto do boneco ou num campo: o local da dobra acende no desenho.</div>
        </div>
        <div class="md-count"><b x-text="feitas"></b> de 9 preenchidas</div>
    </div>

    <div class="md-split">
        <div class="md-figs">
            <figure>
                <svg viewBox="-118 10 358 410" class="md-svg" role="img" aria-label="Boneco de frente com os pontos de dobra">
                    <defs><linearGradient id="mdG1" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ede9fe"/><stop offset="1" stop-color="#dff6fd"/></linearGradient></defs>
                    {!! $bodyMap::silhouette('url(#mdG1)') !!}
                    @foreach($front as [$f, $label, $x, $y, $ly]){!! $dot($f, $label, $x, $y, $ly, 'left') !!}@endforeach
                </svg>
                <figcaption>Frente</figcaption>
            </figure>
            <figure>
                <svg viewBox="0 10 358 410" class="md-svg" role="img" aria-label="Boneco de costas com os pontos de dobra">
                    <defs><linearGradient id="mdG2" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ede9fe"/><stop offset="1" stop-color="#dff6fd"/></linearGradient></defs>
                    {!! $bodyMap::silhouette('url(#mdG2)', true) !!}
                    @foreach($back as [$f, $label, $x, $y, $ly]){!! $dot($f, $label, $x, $y, $ly, 'right') !!}@endforeach
                </svg>
                <figcaption>Costas</figcaption>
            </figure>
        </div>

        <div class="md-fields">
            <div class="md-grid3">
                @foreach($order as [$f, $label])
                    <label class="md-field" :class="{ on: foco === '{{ $f }}', ok: {{ $f }} !== '' && {{ $f }} !== null }">
                        <span>{{ $label }}</span>
                        <input type="number" step="0.1" min="0" name="{{ $f }}" x-ref="{{ $f }}" x-model="{{ $f }}"
                               @input="calculateSum()" @focus="foco = '{{ $f }}'" @blur="foco = ''" inputmode="decimal" placeholder="mm">
                    </label>
                @endforeach
            </div>
            <div class="md-sum">
                <span>Soma das dobras</span>
                <b><span x-text="soma ? soma.replace('.', ',') : '—'"></span> <small>mm</small></b>
                <input type="hidden" name="sum_skinfolds" id="sum_skinfolds" value="{{ $val('sum_skinfolds') }}">
            </div>
            <p class="md-tip">O % de gordura é calculado ao salvar, no protocolo que você escolher (Guedes, Pollock 3 ou Pollock 7).</p>
        </div>
    </div>
</div>
