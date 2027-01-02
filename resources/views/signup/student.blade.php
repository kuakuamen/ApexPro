<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('signup._head')
    <title>Cadastro · {{ $personal->name }}</title>
</head>
<body class="apx-page text-[#0b0b12] min-h-screen">
@php
    $per = fn ($p) => $p->duration_cycles ? $p->periodText() : match ($p->periodicity) {
        'monthly' => 'por mês', 'quarterly' => 'a cada 3 meses', 'semiannual' => 'a cada 6 meses',
        'annual' => 'por ano', 'custom' => 'a cada ' . ($p->custom_days ?: 30) . ' dias', default => '',
    };
    $money = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $birthIso = old('birth_date', '');
    $birthShow = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $birthIso, $m) ? "$m[3]/$m[2]/$m[1]" : '';
    $oldPlan = (string) old('plan_id', $plans->count() === 1 ? $plans->first()->id : '');
    $oldPay = old('pay_method', $apexPay ? '' : 'manual');
@endphp

@php $heroText = $plans->isNotEmpty() ? 'Escolha seu plano e comece hoje.' : 'Faça seu cadastro e comece hoje.'; $n = 0; @endphp
@include('signup._personal')

<div class="max-w-2xl mx-auto px-4 pb-10 -mt-12 relative">
    <div class="apx-card overflow-hidden">
        <div class="px-6 py-5 border-b border-[#e7e6f0]">
            <h1 class="text-2xl font-extrabold tracking-tight">{{ $plans->isNotEmpty() ? 'Garanta sua vaga' : 'Faça seu cadastro' }}</h1>
            <p class="text-slate-600 text-sm mt-1">{{ $plans->isNotEmpty() ? 'Escolha o plano, preencha seus dados e a forma de pagamento.' : 'Preencha seus dados.' }} No final você já entra no app.</p>
        </div>

        <form method="POST" action="{{ route('student-signup.store', $token) }}" id="signup-form" class="p-6 space-y-8" novalidate>

            @if($errors->any())
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    <p class="font-semibold">Confira os campos marcados:</p>
                    <ul class="list-disc ml-5 mt-1">
                        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                    </ul>
                </div>
            @endif

            @if($plans->isNotEmpty())
            {{-- Plano --}}
            <section class="space-y-3">
                <h2 class="flex items-center gap-2.5 text-lg font-bold"><span class="apx-step">{{ ++$n }}</span> Escolha seu plano</h2>
                @foreach($plans as $p)
                    <label class="apx-opt">
                        <input type="radio" name="plan_id" value="{{ $p->id }}" data-card="{{ $payable[$p->id]['card'] ? 1 : 0 }}" data-pix="{{ $payable[$p->id]['pix'] ? 1 : 0 }}" data-price="{{ $money($p->price) }}" @checked($oldPlan === (string) $p->id) required>
                        <span class="flex-1 min-w-0">
                            <span class="flex flex-wrap items-baseline justify-between gap-x-3">
                                <span class="font-bold">{{ $p->name }}</span>
                                <span class="font-extrabold apx-price">{{ $money($p->price) }} <span class="text-xs font-semibold text-slate-500">{{ $per($p) }}</span></span>
                            </span>
                            @if(trim((string) $p->description) !== '')
                                {{-- Uma linha da descrição por linha na tela, como o personal digitou --}}
                                <span class="block text-sm text-slate-600 mt-1.5 space-y-1">
                                    @foreach(preg_split('/\r\n|\r|\n/', trim($p->description)) as $line)
                                        @if(trim($line) === '')
                                            <span class="block h-1"></span>
                                        @elseif(preg_match('/^\s*(✅|✔️|✔|❌|•|[-*](?=\s))\s*(\S.*)$/u', $line, $item))
                                            <span class="flex items-start gap-2"><span class="flex-none">{{ $item[1] }}</span><span class="min-w-0 break-words">{{ $item[2] }}</span></span>
                                        @else
                                            <span class="block break-words {{ str_ends_with(trim($line), ':') ? 'font-semibold text-slate-700' : '' }}">{{ trim($line) }}</span>
                                        @endif
                                    @endforeach
                                </span>
                            @endif
                        </span>
                    </label>
                @endforeach
                @error('plan_id') <span class="apx-err">{{ $message }}</span> @enderror
            </section>

            @endif

            {{-- Dados --}}
            <section class="space-y-4">
                <h2 class="flex items-center gap-2.5 text-lg font-bold"><span class="apx-step">{{ ++$n }}</span> Seus dados</h2>
                <div>
                    <label class="apx-label">Nome completo</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="apx-input" autocomplete="name" required>
                    @error('name') <span class="apx-err">{{ $message }}</span> @enderror
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="apx-label">E-mail</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="apx-input" autocomplete="email" required>
                        @error('email') <span class="apx-err">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="apx-label">WhatsApp</label>
                        <input type="tel" name="phone" id="phone" value="{{ old('phone') }}" class="apx-input" placeholder="(00) 00000-0000" autocomplete="tel" inputmode="numeric" required>
                        @error('phone') <span class="apx-err">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="apx-label">CPF</label>
                        <input type="text" name="cpf" id="cpf" value="{{ old('cpf') }}" class="apx-input" placeholder="000.000.000-00" maxlength="14" inputmode="numeric" required>
                        @error('cpf') <span class="apx-err">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="apx-label">Nascimento</label>
                        <input type="text" id="birth_show" value="{{ $birthShow }}" class="apx-input" placeholder="DD/MM/AAAA" maxlength="10" inputmode="numeric" autocomplete="bday" required>
                        <input type="hidden" name="birth_date" id="birth_date" value="{{ $birthIso }}">
                        @error('birth_date') <span class="apx-err">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="apx-label">Gênero</label>
                        <select name="gender" class="apx-input" required>
                            <option value="">Selecione</option>
                            <option value="F" @selected(old('gender') === 'F')>Feminino</option>
                            <option value="M" @selected(old('gender') === 'M')>Masculino</option>
                            <option value="O" @selected(old('gender') === 'O')>Outro</option>
                        </select>
                        @error('gender') <span class="apx-err">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="apx-label">Crie uma senha para o app</label>
                        <input type="password" name="password" class="apx-input" minlength="6" autocomplete="new-password" required>
                        @error('password') <span class="apx-err">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="apx-label">Repita a senha</label>
                        <input type="password" name="password_confirmation" class="apx-input" minlength="6" autocomplete="new-password" required>
                    </div>
                </div>
            </section>

            {{-- Endereço --}}
            <section class="space-y-4">
                <h2 class="flex items-center gap-2.5 text-lg font-bold"><span class="apx-step">{{ ++$n }}</span> Endereço <span class="text-sm font-semibold text-slate-400" id="addr-optional">(opcional)</span></h2>
                <p id="addr-card-note" class="hidden rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm text-amber-800">Para pagar no cartão, preencha o endereço.</p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="apx-label">CEP</label>
                        <input type="text" name="address_cep" id="cep" value="{{ old('address_cep') }}" class="apx-input" placeholder="00000-000" inputmode="numeric" autocomplete="postal-code">
                        <span id="cep_msg" class="apx-err hidden"></span>
                        @error('address_cep') <span class="apx-err">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="apx-label">Rua</label>
                        <input type="text" name="address_street" id="street" value="{{ old('address_street') }}" class="apx-input" autocomplete="address-line1">
                        @error('address_street') <span class="apx-err">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="apx-label">Número</label>
                        <input type="text" name="address_number" id="number" value="{{ old('address_number') }}" class="apx-input">
                        @error('address_number') <span class="apx-err">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="apx-label">Bairro</label>
                        <input type="text" name="address_neighborhood" id="hood" value="{{ old('address_neighborhood') }}" class="apx-input">
                        @error('address_neighborhood') <span class="apx-err">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-4">
                    <div class="col-span-2">
                        <label class="apx-label">Cidade</label>
                        <input type="text" name="address_city" id="city" value="{{ old('address_city') }}" class="apx-input" autocomplete="address-level2">
                        @error('address_city') <span class="apx-err">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="apx-label">UF</label>
                        <input type="text" name="address_state" id="uf" value="{{ old('address_state') }}" class="apx-input uppercase" maxlength="2" autocomplete="address-level1">
                        @error('address_state') <span class="apx-err">{{ $message }}</span> @enderror
                    </div>
                </div>
            </section>

            @if($plans->isNotEmpty())
            {{-- Pagamento --}}
            <section class="space-y-3">
                <h2 class="flex items-center gap-2.5 text-lg font-bold"><span class="apx-step">{{ ++$n }}</span> Como você vai pagar</h2>
                @if($apexPay)
                    <label class="apx-opt" id="opt-card">
                        <input type="radio" name="pay_method" value="card" @checked($oldPay === 'card')>
                        <span>
                            <span class="font-bold">Cartão de crédito <span class="font-semibold apx-price">(Apex Pay)</span></span>
                            <span class="block text-sm text-slate-600 mt-0.5">Paga agora e renova sozinho no cartão. Você pode cancelar pelo app quando quiser.</span>
                            <span class="block text-xs text-amber-700 mt-1 hidden" data-off-note>Este plano não aceita cartão automático.</span>
                            <span class="block text-xs text-amber-700 mt-1 hidden" data-addr-note>Para pagar no cartão, preencha o endereço acima.</span>
                        </span>
                    </label>
                    <label class="apx-opt" id="opt-pix">
                        <input type="radio" name="pay_method" value="pix" @checked($oldPay === 'pix')>
                        <span>
                            <span class="font-bold">Pix</span>
                            <span class="block text-sm text-slate-600 mt-0.5">Paga agora a primeira mensalidade com QR Code. As próximas você paga pelo app.</span>
                            <span class="block text-xs text-amber-700 mt-1 hidden" data-off-note>Valor abaixo do mínimo para Pix pelo app.</span>
                        </span>
                    </label>
                @endif
                <label class="apx-opt" id="opt-manual">
                    <input type="radio" name="pay_method" value="manual" @checked($oldPay === 'manual')>
                    <span>
                        <span class="font-bold">Pagar direto para {{ \Illuminate\Support\Str::of($personal->name)->explode(' ')->first() }}</span>
                        <span class="block text-sm text-slate-600 mt-0.5">Você combina o pagamento (Pix, dinheiro ou cartão na hora) e o personal dá a baixa.</span>
                    </span>
                </label>
                @error('pay_method') <span class="apx-err">{{ $message }}</span> @enderror
                @if($apexPay)
                    <p class="text-xs text-slate-500 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        Pagamento seguro pelo Apex Pay. Os dados do cartão não passam pelo app.
                    </p>
                @endif
            </section>
            @endif

            <div class="pt-2">
                <button type="submit" id="submit-btn" class="apx-btn w-full py-4 font-bold text-[15px]">Concluir cadastro</button>
                <p class="text-xs text-slate-500 text-center mt-3">Já tem cadastro? <a href="{{ route('login') }}" class="apx-link font-semibold">Entrar no app</a></p>
            </div>
            @csrf
        </form>
    </div>
    <p class="text-center text-xs mt-6 apx-foot">Tecnologia <span class="font-bold">ApexPro</span></p>
</div>

<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };
    function digits(v, n) { return String(v || '').replace(/\D/g, '').slice(0, n); }

    $('cpf').addEventListener('input', function (e) {
        var d = digits(e.target.value, 11);
        e.target.value = d.replace(/^(\d{3})(\d)/, '$1.$2').replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3').replace(/\.(\d{3})(\d{1,2})$/, '.$1-$2');
    });
    $('phone').addEventListener('input', function (e) {
        var d = digits(e.target.value, 11);
        e.target.value = d.length > 10 ? d.replace(/^(\d{2})(\d{5})(\d{0,4})/, '($1) $2-$3')
            : d.length > 6 ? d.replace(/^(\d{2})(\d{4})(\d{0,4})/, '($1) $2-$3')
            : d.length > 2 ? d.replace(/^(\d{2})(\d*)/, '($1) $2') : d;
    });
    $('birth_show').addEventListener('input', function (e) {
        var d = digits(e.target.value, 8);
        e.target.value = d.length > 4 ? d.slice(0, 2) + '/' + d.slice(2, 4) + '/' + d.slice(4) : d.length > 2 ? d.slice(0, 2) + '/' + d.slice(2) : d;
        $('birth_date').value = d.length === 8 ? d.slice(4) + '-' + d.slice(2, 4) + '-' + d.slice(0, 2) : '';
    });
    $('uf').addEventListener('input', function (e) { e.target.value = e.target.value.toUpperCase().slice(0, 2); });
    $('cep').addEventListener('input', function (e) {
        var d = digits(e.target.value, 8);
        e.target.value = d.length > 5 ? d.slice(0, 5) + '-' + d.slice(5) : d;
        var msg = $('cep_msg'); msg.classList.add('hidden');
        if (d.length !== 8) return;
        fetch('https://viacep.com.br/ws/' + d + '/json/').then(function (r) { return r.json(); }).then(function (a) {
            if (a.erro) { msg.textContent = 'CEP não encontrado. Preencha o endereço à mão.'; msg.classList.remove('hidden'); return; }
            $('street').value = a.logradouro || $('street').value;
            $('hood').value = a.bairro || $('hood').value;
            $('city').value = a.localidade || $('city').value;
            $('uf').value = (a.uf || $('uf').value).toUpperCase();
            $('number').focus();
        }).catch(function () {});
    });

    // Plano escolhido define se cartão/Pix pelo app estão disponíveis
    function syncPay() {
        var plan = document.querySelector('input[name=plan_id]:checked');
        [['opt-card', 'card'], ['opt-pix', 'pix']].forEach(function (o) {
            var box = $(o[0]); if (!box) return;
            var ok = !plan || plan.dataset[o[1]] === '1';
            var input = box.querySelector('input');
            input.disabled = !ok;
            if (!ok && input.checked) input.checked = false;
            box.classList.toggle('is-off', !ok);
            box.querySelector('[data-off-note]').classList.toggle('hidden', ok);
        });
        var pay = document.querySelector('input[name=pay_method]:checked');
        // Endereço só é obrigatório para pagar no cartão
        var card = !!(pay && pay.value === 'card');
        ['cep', 'street', 'number', 'hood', 'city', 'uf'].forEach(function (id) { $(id).required = card; });
        $('addr-card-note').classList.toggle('hidden', !card);
        $('addr-optional').classList.toggle('hidden', card);
        var an = document.querySelector('[data-addr-note]'); if (an) an.classList.toggle('hidden', !card);
        var btn = $('submit-btn');
        btn.textContent = pay && pay.value === 'card' ? 'Cadastrar e pagar no cartão'
            : pay && pay.value === 'pix' ? 'Cadastrar e pagar no Pix' : 'Concluir cadastro';
        if (plan && pay && pay.value !== 'manual') btn.textContent += ' · ' + plan.dataset.price;
    }
    document.querySelectorAll('input[name=plan_id], input[name=pay_method]').forEach(function (i) { i.addEventListener('change', syncPay); });
    syncPay();

    var form = $('signup-form');
    form.addEventListener('submit', function (e) {
        var d = digits($('birth_show').value, 8);
        $('birth_show').setCustomValidity(d.length === 8 ? '' : 'Use DD/MM/AAAA.');
        if (!form.checkValidity()) {
            e.preventDefault();
            form.reportValidity();
            return;
        }
        $('submit-btn').disabled = true;
        $('submit-btn').textContent = 'Enviando...';
    });
})();
</script>
</body>
</html>
