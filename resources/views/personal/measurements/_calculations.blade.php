{{-- Quadro de cálculos ao vivo (como a planilha de composição corporal): IMC, soma das dobras,
     Guedes / Pollock 3 / Pollock 7 e a classificação do % de gordura por idade.
     Usa as mesmas fórmulas da janela de protocolo (funções calculateGuedes / calculatePollock* desta tela). --}}
@php
    $isMale = in_array(strtolower((string) $student->gender), ['m', 'male', 'masculino'], true) || str_contains(strtolower((string) $student->gender), 'masc');
    $isFemale = ! $isMale && (in_array(strtolower((string) $student->gender), ['f', 'female', 'feminino'], true) || str_contains(strtolower((string) $student->gender), 'fem'));
    // Classificação do % de gordura (Pollock & Wilmore): limite de cima de cada faixa, por idade.
    $fatCats = ['Excelente', 'Bom', 'Acima da média', 'Média', 'Abaixo da média', 'Ruim', 'Muito ruim'];
    $fatTable = $isFemale ? [
        ['18–25', 18, 25, [16, 19, 22, 25, 28, 31]],
        ['26–35', 26, 35, [16, 20, 23, 25, 29, 33]],
        ['36–45', 36, 45, [19, 23, 26, 29, 32, 36]],
        ['46–55', 46, 55, [21, 25, 28, 31, 34, 38]],
        ['56–65', 56, 200, [22, 26, 29, 32, 35, 38]],
    ] : [
        ['18–25', 18, 25, [6, 10, 13, 16, 20, 24]],
        ['26–35', 26, 35, [11, 15, 18, 20, 24, 27]],
        ['36–45', 36, 45, [14, 18, 21, 23, 25, 29]],
        ['46–55', 46, 55, [16, 20, 23, 25, 27, 30]],
        ['56–65', 56, 200, [18, 21, 23, 25, 27, 30]],
    ];
@endphp
<script>
    function mdCalcPanel() {
        const FAT = @js($fatTable);
        const CATS = @js($fatCats);
        const REQ = {
            guedes: @js($isMale ? ['tricipital', 'suprailiaca', 'abdominal_fold'] : ['subescapular', 'suprailiaca', 'coxa_fold']),
            pollock3: @js($isFemale ? ['tricipital', 'suprailiaca', 'coxa_fold'] : ['toracica', 'abdominal_fold', 'coxa_fold']),
            pollock7: ['subescapular', 'tricipital', 'toracica', 'axilar_media', 'abdominal_fold', 'suprailiaca', 'coxa_fold'],
        };
        const NOMES = { subescapular: 'subescapular', tricipital: 'tricipital', bicipital: 'bicipital', toracica: 'torácica', abdominal_fold: 'abdominal', axilar_media: 'axilar média', suprailiaca: 'supra-ilíaca', coxa_fold: 'coxa', panturrilha_fold: 'panturrilha' };
        const DOBRAS = Object.keys(NOMES);
        return {
            sexo: @js($isMale ? 'M' : ($isFemale ? 'F' : '')),
            peso: null, altura: null, idade: null, soma: null, imc: null,
            res: { guedes: null, pollock3: null, pollock7: null },
            falta: { guedes: [], pollock3: [], pollock7: [] },
            fat: FAT, cats: CATS,
            init() {
                const form = document.getElementById('measurementForm');
                const go = () => this.calc();
                form.addEventListener('input', go);
                form.addEventListener('change', go);
                this.$nextTick(go);
                setTimeout(go, 400);
            },
            num(name) {
                const el = document.querySelector(`#measurementForm [name="${name}"]`);
                const v = el ? parseFloat(String(el.value).replace(',', '.')) : NaN;
                return isNaN(v) || v <= 0 ? null : v;
            },
            calc() {
                this.peso = this.num('weight');
                let h = this.num('height');
                if (h && h > 3) h = h / 100; // digitou em cm
                this.altura = h;
                this.imc = this.peso && h ? this.peso / (h * h) : null;
                const data = document.querySelector('#measurementForm [name="date"]')?.value;
                const a = (typeof calculateAgeFromDates === 'function' && studentBirthDate && data) ? calculateAgeFromDates(studentBirthDate, data) : null;
                this.idade = a && a > 0 ? a : null;
                const f = {};
                DOBRAS.forEach(k => f[k] = this.num(k) || 0);
                const s = DOBRAS.reduce((t, k) => t + f[k], 0);
                this.soma = s > 0 ? s : null;
                for (const p of Object.keys(REQ)) {
                    this.falta[p] = REQ[p].filter(k => !f[k]).map(k => NOMES[k]);
                    this.res[p] = null;
                    if (this.falta[p].length || !this.peso || !this.sexo || (p !== 'guedes' && !this.idade)) continue;
                    try {
                        const g = this.sexo === 'M' ? 'M' : 'F';
                        let r = null;
                        if (p === 'guedes') r = calculateGuedes(this.peso, this.idade || 0, g, f);
                        else if (p === 'pollock3') r = g === 'M' ? calculatePollock3Male(this.peso, this.idade, f) : calculatePollock3Female(this.peso, this.idade, f);
                        else r = g === 'M' ? calculatePollock7Male(this.peso, this.idade, f) : calculatePollock7Female(this.peso, this.idade, f);
                        this.res[p] = r && isFinite(r.fatPct) && r.fatPct > 0 ? r : null;
                    } catch (e) { this.res[p] = null; }
                }
            },
            br(v, d = 1) { return v === null || v === undefined ? '—' : Number(v).toFixed(d).replace('.', ','); },
            imcCls() {
                const v = this.imc;
                if (v === null) return null;
                if (v < 18.5) return ['Abaixo do peso', 'warn'];
                if (v < 25) return ['Peso normal', 'good'];
                if (v < 30) return ['Sobrepeso', 'warn'];
                if (v < 35) return ['Obesidade grau I', 'bad'];
                if (v < 40) return ['Obesidade grau II', 'bad'];
                return ['Obesidade grau III', 'bad'];
            },
            imcPos() { return this.imc === null ? 0 : Math.max(0, Math.min(100, (this.imc - 15) / 25 * 100)); },
            linhaIdade() {
                if (!this.idade) return -1;
                return this.fat.findIndex(r => this.idade >= r[1] && this.idade <= r[2]);
            },
            catIdx(pct) {
                const i = this.linhaIdade();
                if (i < 0 || pct === null) return -1;
                const lim = this.fat[i][3];
                const k = lim.findIndex(l => pct <= l + 0.5);
                return k < 0 ? 6 : k;
            },
            catTxt(r) { const k = r ? this.catIdx(r.fatPct) : -1; return k < 0 ? null : this.cats[k]; },
            catTone(r) { const k = r ? this.catIdx(r.fatPct) : -1; return k < 0 ? '' : (k <= 2 ? 'good' : (k === 3 ? 'mid' : (k === 4 ? 'warn' : 'bad'))); },
            marcas(k) {
                const out = [];
                [['guedes', 'G'], ['pollock3', 'P3'], ['pollock7', 'P7']].forEach(([p, t]) => { if (this.res[p] && this.catIdx(this.res[p].fatPct) === k) out.push(t); });
                return out;
            },
            faixa(row, k) {
                const lim = row[3];
                if (k === 0) return 'até ' + lim[0];
                if (k === 6) return 'acima de ' + lim[5];
                return (lim[k - 1] + 1) + '–' + lim[k];
            },
        };
    }
</script>

<div class="md-card mb-6" x-data="mdCalcPanel()">
    <div class="md-head">
        <div>
            <div class="md-title">Cálculos</div>
            <div class="md-sub">Atualizam sozinhos enquanto você preenche. Na hora de salvar, você escolhe qual protocolo vale para o % de gordura.</div>
        </div>
        <div class="md-count">
            <span x-text="sexo === 'M' ? 'Homem' : (sexo === 'F' ? 'Mulher' : 'Sexo não informado')"></span>
            · <span x-text="idade ? idade + ' anos' : 'idade não informada'"></span>
        </div>
    </div>

    <template x-if="!sexo || !idade">
        <div class="mc-alert">
            Para calcular o % de gordura, o cadastro do aluno precisa ter
            <b x-text="[!sexo ? 'o sexo' : null, !idade ? 'a data de nascimento' : null].filter(Boolean).join(' e ')"></b>.
            <a href="{{ route('personal.students.edit', $student) }}">Completar cadastro</a>
        </div>
    </template>

    {{-- IMC + soma das dobras --}}
    <div class="mc-top">
        <div class="mc-tile mc-imc">
            <div class="mc-ey">IMC</div>
            <div class="mc-big"><span x-text="br(imc, 1)"></span> <small>kg/m²</small></div>
            <div class="mc-chip" :class="imcCls() ? imcCls()[1] : ''" x-text="imcCls() ? imcCls()[0] : 'Preencha peso e altura'"></div>
            <div class="mc-scale">
                <div class="mc-bar">
                    <i style="width:14%" class="warn"></i><i style="width:26%" class="good"></i><i style="width:20%" class="warn"></i><i style="width:20%" class="bad1"></i><i style="width:20%" class="bad2"></i>
                    <b x-show="imc !== null" :style="'left:' + imcPos() + '%'"></b>
                </div>
                <div class="mc-ticks"><span style="left:14%">18,5</span><span style="left:40%">25</span><span style="left:60%">30</span><span style="left:80%">35</span></div>
            </div>
            <table class="mc-imc-t">
                <tr :class="{ on: imc !== null && imc < 18.5 }"><td>Abaixo do peso</td><td>menos de 18,5</td></tr>
                <tr :class="{ on: imc >= 18.5 && imc < 25 }"><td>Peso normal</td><td>18,5 a 24,9</td></tr>
                <tr :class="{ on: imc >= 25 && imc < 30 }"><td>Sobrepeso</td><td>25 a 29,9</td></tr>
                <tr :class="{ on: imc >= 30 && imc < 35 }"><td>Obesidade grau I</td><td>30 a 34,9</td></tr>
                <tr :class="{ on: imc >= 35 && imc < 40 }"><td>Obesidade grau II</td><td>35 a 39,9</td></tr>
                <tr :class="{ on: imc >= 40 }"><td>Obesidade grau III</td><td>40 ou mais</td></tr>
            </table>
        </div>

        <div class="mc-protos">
            @foreach([['guedes', 'Guedes', '3 dobras'], ['pollock3', 'Pollock 3', '3 dobras'], ['pollock7', 'Pollock 7', '7 dobras']] as [$k, $nome, $sub])
                <div class="mc-proto" :class="{ ready: res.{{ $k }} }">
                    <div class="mc-ph"><b>{{ $nome }}</b> <span>{{ $sub }}</span></div>
                    <template x-if="res.{{ $k }}">
                        <div>
                            <div class="mc-pct"><span x-text="br(res.{{ $k }}.fatPct, 1)"></span><small>% de gordura</small></div>
                            <div class="mc-chip" :class="catTone(res.{{ $k }})" x-show="catTxt(res.{{ $k }})" x-text="catTxt(res.{{ $k }})"></div>
                            <dl class="mc-dl">
                                <div><dt>Densidade</dt><dd><span x-text="br(res.{{ $k }}.density, 4)"></span> g/ml</dd></div>
                                <div><dt>Massa gorda</dt><dd><span x-text="br(res.{{ $k }}.fatMass, 1)"></span> kg</dd></div>
                                <div><dt>Massa livre de gordura</dt><dd><span x-text="br(res.{{ $k }}.leanMass, 1)"></span> kg</dd></div>
                            </dl>
                        </div>
                    </template>
                    <template x-if="!res.{{ $k }}">
                        <div class="mc-wait">
                            <template x-if="falta.{{ $k }}.length"><span>Falta: <b x-text="falta.{{ $k }}.join(', ')"></b></span></template>
                            <template x-if="!falta.{{ $k }}.length && !peso"><span>Falta o <b>peso</b></span></template>
                            <template x-if="!falta.{{ $k }}.length && peso && (!sexo || !idade)"><span>Falta completar o cadastro do aluno</span></template>
                        </div>
                    </template>
                </div>
            @endforeach
            <div class="mc-sumrow">
                <span>Soma das dobras</span>
                <b><span x-text="br(soma, 1)"></span> mm</b>
            </div>
        </div>
    </div>

    {{-- Classificação do % de gordura por idade --}}
    <div class="mc-class">
        <div class="mc-ch">
            <b>Classificação do % de gordura</b>
            <span>{{ $isFemale ? 'Mulheres' : 'Homens' }}, por idade (Pollock &amp; Wilmore). A linha da idade do aluno fica destacada; as marcas <i>G</i>, <i>P3</i> e <i>P7</i> mostram onde cai o resultado de cada protocolo.</span>
        </div>
        <div class="mc-scroll">
            <table class="mc-t">
                <thead>
                    <tr><th>Idade</th>@foreach($fatCats as $i => $c)<th class="c{{ $i }}">{{ $c }}</th>@endforeach</tr>
                </thead>
                <tbody>
                    <template x-for="(row, i) in fat" :key="i">
                        <tr :class="{ on: linhaIdade() === i }">
                            <th x-text="row[0] + ' anos'"></th>
                            <template x-for="k in [0,1,2,3,4,5,6]" :key="k">
                                <td :class="'c' + k">
                                    <span x-text="faixa(row, k)"></span>
                                    <template x-if="linhaIdade() === i"><span class="mc-tags"><template x-for="t in marcas(k)" :key="t"><i x-text="t"></i></template></span></template>
                                </td>
                            </template>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <p class="md-tip">Valores em % de gordura. O sistema usa o protocolo que você escolher ao salvar.</p>
    </div>
</div>
