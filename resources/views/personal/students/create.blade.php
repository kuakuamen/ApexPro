@extends('layouts.app')

@section('theme', 'light')

@section('content')
<div class="max-w-4xl mx-auto" style="padding-top:24px;">
    <div class="apx-form-card">
        <div class="apx-form-head">
            <span class="apx-eyebrow">Alunos</span>
            <h1 class="apx-form-title">Cadastrar Novo Aluno</h1>
            <p class="apx-form-sub">Crie o acesso para seu aluno.</p>
            <div style="margin-top:14px;display:flex;flex-wrap:wrap;align-items:center;gap:10px 14px;padding:12px 14px;border:1px dashed #d8d4ee;border-radius:14px;background:#faf9ff;">
                <span style="font-size:13px;color:#4b4b60;flex:1;min-width:220px;">Prefere que o aluno preencha? Mande o link: ele coloca os dados, o endereço, escolhe o plano e já paga.</span>
                @include('personal.students._signup_link')
            </div>
        </div>
        
        @php
            $activeTab = $errors->hasAny(['plan_id', 'service_id', 'plan_price', 'plan_start', 'plan_next_due', 'plan_method', 'plan_paid']) ? 'plano' : old('_active_tab', 'dados');
        @endphp
        <div class="p-6">
            <form action="{{ route('personal.students.store') }}" method="POST" id="student-create-form">
                @csrf

                <div class="mb-6">
                    <div class="apx-seg">
                        <button type="button" id="tab-dados" class="apx-seg-btn {{ $activeTab === 'dados' ? 'is-on' : '' }}">
                            Dados
                        </button>
                        <button type="button" id="tab-endereco" class="apx-seg-btn {{ $activeTab === 'endereco' ? 'is-on' : '' }}">
                            Endereço
                        </button>
                        <button type="button" id="tab-plano" class="apx-seg-btn {{ $activeTab === 'plano' ? 'is-on' : '' }}">
                            Plano e pagamento
                        </button>
                    </div>
                    <input type="hidden" name="_active_tab" id="_active_tab" value="{{ $activeTab }}">
                </div>

                <div id="tab-panel-dados" class="{{ $activeTab === 'dados' ? '' : 'hidden' }}">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="mb-4">
                            <label class="apx-label">Nome Completo</label>
                            <input type="text" name="name" value="{{ old('name') }}" class="apx-input" required>
                            @error('name') <span class="apx-err">{{ $message }}</span> @enderror
                        </div>
                        
                        <div class="mb-4">
                            <label class="apx-label">Email</label>
                            <input type="email" name="email" value="{{ old('email') }}" class="apx-input" required>
                            @error('email') <span class="apx-err">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="mb-4">
                            <label class="apx-label">Telefone (WhatsApp)</label>
                            <input type="text" name="phone" id="phone" value="{{ old('phone') }}" class="apx-input" placeholder="(00) 00000-0000">
                            @error('phone') <span class="apx-err">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-4">
                            @php
                                $birthDateIso     = old('birth_date', '');
                                $birthDateDisplay = '';
                                if ($birthDateIso && preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthDateIso)) {
                                    [$y, $m, $d]      = explode('-', $birthDateIso);
                                    $birthDateDisplay  = "$d/$m/$y";
                                }
                            @endphp
                            <label class="apx-label">Data de Nascimento <span class="req">*</span></label>
                            <input type="text" id="birth_date_display"
                                   value="{{ $birthDateDisplay }}"
                                   inputmode="numeric"
                                   placeholder="DD/MM/AAAA"
                                   maxlength="10"
                                   autocomplete="bday"
                                   required
                                   class="apx-input">
                            <input type="hidden" name="birth_date" id="birth_date_hidden" value="{{ $birthDateIso }}">
                            <p id="birth_date_error" class="hidden apx-err">Data inválida. Use DD/MM/AAAA.</p>
                            @error('birth_date') <span class="apx-err">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="mb-4">
                            <label class="apx-label">CPF <span class="req">*</span></label>
                            <input type="text" name="cpf" id="cpf_input" value="{{ old('cpf') }}" maxlength="14" class="apx-input" placeholder="000.000.000-00" required>
                            @error('cpf') <span class="apx-err">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-6">
                            <label class="apx-label">Gênero <span class="req">*</span></label>
                            <select name="gender" class="apx-input" required>
                                <option value="">Selecione...</option>
                                <option value="M" {{ old('gender') == 'M' ? 'selected' : '' }}>Masculino</option>
                                <option value="F" {{ old('gender') == 'F' ? 'selected' : '' }}>Feminino</option>
                                <option value="O" {{ old('gender') == 'O' ? 'selected' : '' }}>Outro</option>
                            </select>
                            @error('gender') <span class="apx-err">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="mb-6">
                            <label class="apx-label">Senha Inicial <span class="req">*</span></label>
                            <input type="password" name="password" class="apx-input" required minlength="6">
                            @error('password') <span class="apx-err">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-6">
                            <label class="apx-label">Recorrência da Avaliação Física <span class="req">*</span></label>
                            <select name="assessment_frequency" class="apx-input" required>
                                <option value="15" {{ old('assessment_frequency') == 15 ? 'selected' : '' }}>A cada 15 dias</option>
                                <option value="30" {{ old('assessment_frequency', 30) == 30 ? 'selected' : '' }}>A cada 30 dias (Padrão)</option>
                                <option value="60" {{ old('assessment_frequency') == 60 ? 'selected' : '' }}>A cada 60 dias</option>
                                <option value="90" {{ old('assessment_frequency') == 90 ? 'selected' : '' }}>A cada 90 dias</option>
                            </select>
                            <p class="apx-hint">Define quando o sistema alertará sobre avaliação atrasada.</p>
                            @error('assessment_frequency') <span class="apx-err">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <div id="tab-panel-endereco" class="{{ $activeTab === 'endereco' ? '' : 'hidden' }}">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="mb-4">
                            <label class="apx-label">CEP <span class="req">*</span></label>
                            <div class="relative">
                                <input type="text" name="address_cep" id="address_cep" value="{{ old('address_cep') }}" inputmode="numeric" autocomplete="postal-code" placeholder="00000-000" class="apx-input pr-10" required pattern="\d{5}-\d{3}">
                                <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                    <div id="cep_loading" class="hidden h-4 w-4 border-2 border-violet-200 border-t-violet-500 rounded-full animate-spin"></div>
                                </div>
                            </div>
                            <p id="cep_error" class="hidden apx-err"></p>
                            @error('address_cep') <span class="apx-err">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-4">
                            <label class="apx-label">Estado <span class="req">*</span></label>
                            <input type="text" name="address_state" id="address_state" value="{{ old('address_state') }}" maxlength="2" autocomplete="address-level1" placeholder="UF" class="apx-input uppercase" required>
                            @error('address_state') <span class="apx-err">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="mb-4">
                            <label class="apx-label">Cidade <span class="req">*</span></label>
                            <input type="text" name="address_city" id="address_city" value="{{ old('address_city') }}" autocomplete="address-level2" placeholder="Cidade" class="apx-input" required>
                            @error('address_city') <span class="apx-err">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-4">
                            <label class="apx-label">Bairro <span class="req">*</span></label>
                            <input type="text" name="address_neighborhood" id="address_neighborhood" value="{{ old('address_neighborhood') }}" autocomplete="address-level3" placeholder="Bairro" class="apx-input" required>
                            @error('address_neighborhood') <span class="apx-err">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="mb-4 md:col-span-2">
                            <label class="apx-label">Rua <span class="req">*</span></label>
                            <input type="text" name="address_street" id="address_street" value="{{ old('address_street') }}" autocomplete="address-line1" placeholder="Rua" class="apx-input" required>
                            @error('address_street') <span class="apx-err">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="mb-4">
                            <label class="apx-label">Número <span class="req">*</span></label>
                            <input type="text" name="address_number" id="address_number" value="{{ old('address_number') }}" autocomplete="address-line2" placeholder="Número" class="apx-input" required>
                            @error('address_number') <span class="apx-err">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <div id="tab-panel-plano" class="{{ $activeTab === 'plano' ? '' : 'hidden' }}">
                    @include('personal.students._plan')
                </div>

                <div class="apx-form-foot">
                    <a href="{{ route('personal.dashboard') }}" class="apx-btn apx-btn-line">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        Cancelar
                    </a>
                    <button type="submit" class="apx-btn apx-btn-primary">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                        Salvar Aluno
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
</div>

<script>
function setStudentTab(tab) {
    var tabs = ['dados', 'endereco', 'plano'];
    if (tabs.indexOf(tab) === -1) tab = 'dados';
    var activeTabEl = document.getElementById('_active_tab');
    if (activeTabEl) activeTabEl.value = tab;
    tabs.forEach(function (t) {
        var btn = document.getElementById('tab-' + t);
        var panel = document.getElementById('tab-panel-' + t);
        if (btn) btn.classList.toggle('is-on', t === tab);
        if (panel) panel.classList.toggle('hidden', t !== tab);
    });
}

function formatCep(value) {
    var digits = String(value || '').replace(/\D/g, '').slice(0, 8);
    if (digits.length <= 5) return digits;
    return digits.slice(0, 5) + '-' + digits.slice(5);
}

function setCepError(message) {
    var el = document.getElementById('cep_error');
    if (!el) return;
    if (!message) {
        el.classList.add('hidden');
        el.textContent = '';
        return;
    }
    el.textContent = message;
    el.classList.remove('hidden');
}

function setCepLoading(isLoading) {
    var el = document.getElementById('cep_loading');
    if (!el) return;
    if (isLoading) {
        el.classList.remove('hidden');
        return;
    }
    el.classList.add('hidden');
}

function toUpperUf(value) {
    return String(value || '').toUpperCase().slice(0, 2);
}

function fetchCep(digits) {
    setCepError('');
    setCepLoading(true);

    return fetch('https://viacep.com.br/ws/' + digits + '/json/', { headers: { 'Accept': 'application/json' } })
        .then(function (response) {
            if (!response.ok) throw new Error('http_error');
            return response.json();
        })
        .then(function (data) {
            if (data && data.erro) {
                setCepError('CEP não encontrado.');
                return;
            }

            var ufEl = document.getElementById('address_state');
            var cityEl = document.getElementById('address_city');
            var streetEl = document.getElementById('address_street');
            var neighborhoodEl = document.getElementById('address_neighborhood');

            if (ufEl) ufEl.value = toUpperUf(data.uf);
            if (cityEl) cityEl.value = String(data.localidade || '');
            if (streetEl) streetEl.value = String(data.logradouro || '');
            if (neighborhoodEl) neighborhoodEl.value = String(data.bairro || '');
        })
        .catch(function () {
            setCepError('Erro ao consultar CEP. Tente novamente.');
        })
        .finally(function () {
            setCepLoading(false);
        });
}

document.addEventListener('DOMContentLoaded', function () {
    var tabDados = document.getElementById('tab-dados');
    var tabEndereco = document.getElementById('tab-endereco');
    var activeTabEl = document.getElementById('_active_tab');

    if (tabDados) tabDados.addEventListener('click', function () { setStudentTab('dados'); });
    if (tabEndereco) tabEndereco.addEventListener('click', function () { setStudentTab('endereco'); });
    var tabPlano = document.getElementById('tab-plano');
    if (tabPlano) tabPlano.addEventListener('click', function () { setStudentTab('plano'); });
    setStudentTab(activeTabEl ? activeTabEl.value : 'dados');

    var cepEl = document.getElementById('address_cep');
    if (cepEl) {
        cepEl.value = formatCep(cepEl.value);
        cepEl.addEventListener('input', function (e) {
            var masked = formatCep(e.target.value);
            if (masked !== e.target.value) e.target.value = masked;
            setCepError('');

            var digits = masked.replace(/\D/g, '');
            if (digits.length === 8) {
                fetchCep(digits);
            }
        });
    }

    var ufEl = document.getElementById('address_state');
    if (ufEl) {
        ufEl.addEventListener('input', function (e) {
            e.target.value = toUpperUf(e.target.value);
        });
    }

    var form = document.getElementById('student-create-form');
    if (form) {
        form.addEventListener('submit', function (e) {
            if (form.checkValidity()) return;
            e.preventDefault();
            var firstInvalid = form.querySelector(':invalid');
            if (!firstInvalid) return;

            var panelEndereco = document.getElementById('tab-panel-endereco');
            if (panelEndereco && panelEndereco.contains(firstInvalid)) {
                setStudentTab('endereco');
            } else {
                setStudentTab('dados');
            }

            setTimeout(function () {
                form.reportValidity();
                try { firstInvalid.focus(); } catch (err) {}
            }, 0);
        });
    }
});

var cpfEl = document.getElementById('cpf_input');
if (cpfEl) {
    cpfEl.addEventListener('input', function (e) {
        var value = e.target.value.replace(/\D/g, '');
        if (value.length > 11) value = value.slice(0, 11);
        if (value.length > 9) {
            value = value.replace(/^(\d{3})(\d{3})(\d{3})(\d{0,2}).*/, '$1.$2.$3-$4');
        } else if (value.length > 6) {
            value = value.replace(/^(\d{3})(\d{3})(\d{0,3}).*/, '$1.$2.$3');
        } else if (value.length > 3) {
            value = value.replace(/^(\d{3})(\d{0,3}).*/, '$1.$2');
        }
        e.target.value = value;
    });
}

// Data de nascimento — máscara DD/MM/AAAA + converte para ISO (YYYY-MM-DD) no campo hidden
(function () {
    var displayEl = document.getElementById('birth_date_display');
    var hiddenEl  = document.getElementById('birth_date_hidden');
    var errorEl   = document.getElementById('birth_date_error');
    if (!displayEl || !hiddenEl) return;

    function applyMask(e) {
        var digits = e.target.value.replace(/\D/g, '').slice(0, 8);
        var masked = digits;
        if (digits.length > 4)      masked = digits.slice(0, 2) + '/' + digits.slice(2, 4) + '/' + digits.slice(4);
        else if (digits.length > 2) masked = digits.slice(0, 2) + '/' + digits.slice(2);
        if (masked !== e.target.value) e.target.value = masked;

        e.target.setCustomValidity('');
        if (errorEl) errorEl.classList.add('hidden');

        if (digits.length === 8) {
            hiddenEl.value = digits.slice(4) + '-' + digits.slice(2, 4) + '-' + digits.slice(0, 2);
        } else {
            hiddenEl.value = '';
        }
    }

    displayEl.addEventListener('input', applyMask);

    displayEl.addEventListener('blur', function (e) {
        var digits = e.target.value.replace(/\D/g, '');
        if (digits.length > 0 && digits.length < 8) {
            e.target.setCustomValidity('Data incompleta. Use DD/MM/AAAA.');
            if (errorEl) errorEl.classList.remove('hidden');
        }
    });
})();
</script>
@endsection
