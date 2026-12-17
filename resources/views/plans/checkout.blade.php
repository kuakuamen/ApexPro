@extends('layouts.guest_plans')

@section('content')
@php
    $price = number_format($plan['price'], 2, ',', '.');
    $period = $plan['period_label'] ?? '/mês';
    $bad = fn ($field) => $errors->has($field) ? ' bad' : '';
    $trial = !$isRenewal && $trialEnabled;
    $showCoupon = $showCoupon ?? false;
    $couponPercent = $couponPercent ?? null;
    $couponFirst = $couponPercent ? number_format(round($plan['price'] * (1 - $couponPercent / 100), 2), 2, ',', '.') : null;
@endphp
<style>
    .ck-layout { display: grid; grid-template-columns: minmax(0, 1.45fr) minmax(0, 1fr); gap: 28px; align-items: start; margin-top: 28px; }
    .ck-tabs { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 20px; }
    .tab-btn { position: relative; display: flex; align-items: center; justify-content: center; gap: 9px; height: 58px; border-radius: 16px; border: 1.5px solid var(--ck-line); background: #fff; font-family: inherit; font-size: 15px; font-weight: 800; color: var(--ck-muted); cursor: pointer; transition: border-color .15s, box-shadow .15s, color .15s; }
    .tab-btn svg { width: 20px; height: 20px; }
    .tab-btn:hover { border-color: #c7c5dc; color: var(--ck-ink); }
    .tab-btn.tab-active { border-color: #8b5cf6; color: #5b21b6; background: #faf8ff; box-shadow: 0 0 0 4px rgba(139,92,246,.12); }
    .tab-btn .ck-free { position: absolute; top: -11px; right: 10px; padding: 3px 10px; border-radius: 999px; background: #16a34a; color: #fff; font-size: 10.5px; font-weight: 800; letter-spacing: .02em; box-shadow: 0 6px 14px -6px rgba(22,163,74,.7); }
    .ck-panel { margin-top: 20px; display: flex; flex-direction: column; gap: 16px; }
    .ck-secure { display: flex; align-items: center; justify-content: center; gap: 6px; font-size: 12.5px; font-weight: 600; color: var(--ck-muted); }
    .ck-secure svg { width: 15px; height: 15px; color: #16a34a; }
    .ck-terms { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-top: 18px; }

    .ck-sum { position: sticky; top: 92px; }
    .ck-sum-head { display: flex; align-items: center; gap: 14px; padding-bottom: 20px; border-bottom: 1px solid var(--ck-line); }
    .ck-sum-ico { width: 52px; height: 52px; border-radius: 15px; background: var(--ck-grad); display: grid; place-items: center; color: #fff; box-shadow: 0 10px 24px -10px rgba(99,102,241,.7); flex: none; }
    .ck-sum-ico svg { width: 26px; height: 26px; }
    .ck-sum-head b { display: block; font-size: 18px; font-weight: 800; }
    .ck-sum-head small { font-size: 13px; color: var(--ck-muted); font-weight: 600; }
    .ck-feats { list-style: none; margin: 18px 0 0; padding: 0; display: flex; flex-direction: column; gap: 10px; }
    .ck-feats li { display: flex; align-items: flex-start; gap: 10px; font-size: 14px; font-weight: 500; color: #2b2a3a; }
    .ck-feats svg { width: 18px; height: 18px; flex: none; color: #16a34a; margin-top: 1px; }
    .ck-total { margin-top: 20px; padding-top: 18px; border-top: 1px solid var(--ck-line); }
    .ck-row { display: flex; justify-content: space-between; align-items: baseline; gap: 10px; font-size: 14px; color: var(--ck-muted); font-weight: 600; }
    .ck-row + .ck-row { margin-top: 10px; }
    .ck-row strong { font-size: 26px; font-weight: 900; color: var(--ck-ink); letter-spacing: -.02em; }
    .ck-row strong.md { font-size: 18px; }
    .ck-row strong.free { color: #16a34a; }
    .ck-note { margin-top: 12px; font-size: 12.5px; color: var(--ck-muted); text-align: center; }
    .ck-pill-ok { margin-top: 14px; padding: 10px 12px; border-radius: 12px; background: #ecfdf3; border: 1px solid #b7efcd; text-align: center; font-size: 13.5px; font-weight: 800; color: #15803d; }

    #terms_modal_overlay { position: fixed; inset: 0; z-index: 60; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(11,11,18,.55); backdrop-filter: blur(4px); }
    #terms_modal_overlay.open { display: flex; }
    .ck-modal { width: 100%; max-width: 860px; height: calc(100vh - 32px); display: flex; flex-direction: column; overflow: hidden; background: #fff; border-radius: 22px; box-shadow: 0 30px 80px -20px rgba(16,12,40,.5); }
    .ck-modal-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 22px; border-bottom: 1px solid var(--ck-line); }
    .ck-modal-head h3 { font-size: 17px; font-weight: 800; }
    .ck-modal-head p { font-size: 12.5px; color: var(--ck-muted); margin-top: 2px; }
    .ck-modal-hint { padding: 8px 22px; border-bottom: 1px solid var(--ck-line); text-align: center; font-size: 11.5px; color: var(--ck-muted); }
    #terms_scroll_area { flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain; padding: 18px 22px; -webkit-overflow-scrolling: touch; touch-action: pan-y; }
    .ck-terms-text { border-radius: 14px; background: var(--ck-soft); border: 1px solid var(--ck-line); padding: 18px; font-size: 13.5px; line-height: 1.65; color: #2b2a3a; white-space: pre-wrap; }
    .ck-modal-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 22px; border-top: 1px solid var(--ck-line); }
    #terms_countdown_text { border-radius: 10px; padding: 7px 12px; background: #fffbeb; border: 1px solid #fde68a; font-size: 12.5px; font-weight: 700; color: #b45309; }
    .ck-modal-foot .acts { display: flex; gap: 8px; }
    #btn_decline_terms { color: #be123c; border-color: #fecdd3; }
    #btn_accept_terms { width: auto; padding: 12px 22px; font-size: 14px; }
    #btn_accept_terms:disabled { opacity: .4; cursor: not-allowed; transform: none; box-shadow: none; }

    @media (max-width: 960px) {
        .ck-layout { grid-template-columns: 1fr; }
        .ck-sum { position: static; }
    }
</style>

<div class="ck-wrap">
    <nav class="ck-crumbs">
        <a href="{{ route('plans.index') }}">Planos</a>
        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        <b>{{ $isRenewal ? 'Renovar plano' : 'Finalizar assinatura' }}</b>
    </nav>
    <h1 class="ck-h1">{{ $isRenewal ? 'Renovar' : 'Assinar' }} <span class="ck-grad-text">{{ $plan['name'] }}</span></h1>

    @if (session('warning'))
        <div class="ck-alert warn" style="margin-top:20px;">
            <svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
            <span>{{ session('warning') }}</span>
        </div>
    @endif

    @if ($errors->has('payment'))
        <div class="ck-alert bad" style="margin-top:20px;">
            <svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ $errors->first('payment') }}</span>
        </div>
    @endif

    <div class="ck-layout">
        <section>
            <form id="checkout-form" method="POST"
                action="{{ $isRenewal ? route('subscription.renew.process', $plan['id']) : route('plans.process', $plan['id']) }}">
                @csrf

                <input type="hidden" name="payment_method" id="payment_method_input" value="{{ $defaultMethod === 'credit_card' ? 'credit_card' : 'pix' }}">
                <input type="hidden" name="accepted_terms" id="accepted_terms_input" value="{{ old('accepted_terms', '0') }}">

                @if (!$isRenewal)
                <div class="ck-card">
                    <h2><span class="ck-step">1</span>Seus dados de acesso</h2>
                    <p class="ck-sub">É com esse e-mail e senha que você entra no ApexPro.</p>

                    <div class="ck-grid">
                        <div class="ck-full">
                            <label class="ck-label" for="name_input">Nome completo <i>*</i></label>
                            <input type="text" id="name_input" name="name" value="{{ old('name') }}" required autocomplete="name" class="ck-in{{ $bad('name') }}">
                            @error('name')<p class="ck-err">{{ $message }}</p>@enderror
                        </div>

                        <div class="ck-full">
                            <label class="ck-label" for="email_input">E-mail <i>*</i></label>
                            <input type="email" id="email_input" name="email" value="{{ old('email') }}" required autocomplete="email" class="ck-in{{ $bad('email') }}">
                            @error('email')<p class="ck-err">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="ck-label" for="cpf_input">CPF <i>*</i></label>
                            <input type="text" name="cpf" id="cpf_input" value="{{ old('cpf') }}" required maxlength="14" placeholder="000.000.000-00" inputmode="numeric" class="ck-in{{ $bad('cpf') }}">
                            @error('cpf')<p class="ck-err">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="ck-label" for="birth_day">Data de nascimento <i>*</i></label>
                            <div class="ck-birth">
                                <select id="birth_day" class="ck-in{{ $bad('birth_date') }}" aria-label="Dia">
                                    <option value="">Dia</option>
                                    @for($d = 1; $d <= 31; $d++)
                                        <option value="{{ $d }}">{{ $d }}</option>
                                    @endfor
                                </select>
                                <select id="birth_month" class="ck-in{{ $bad('birth_date') }}" aria-label="Mês">
                                    <option value="">Mês</option>
                                    @foreach(['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'] as $i => $m)
                                        <option value="{{ $i + 1 }}">{{ $m }}</option>
                                    @endforeach
                                </select>
                                <select id="birth_year" class="ck-in{{ $bad('birth_date') }}" aria-label="Ano">
                                    <option value="">Ano</option>
                                    @for($y = date('Y'); $y >= 1900; $y--)
                                        <option value="{{ $y }}">{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                            <input type="hidden" name="birth_date" id="birth_date_input" value="{{ old('birth_date') }}">
                            @error('birth_date')<p class="ck-err">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="ck-label" for="gender_input">Gênero <i>*</i></label>
                            <select name="gender" id="gender_input" required class="ck-in{{ $bad('gender') }}">
                                <option value="">Selecione</option>
                                <option value="masculino" @selected(old('gender') === 'masculino')>Masculino</option>
                                <option value="feminino" @selected(old('gender') === 'feminino')>Feminino</option>
                                <option value="outro" @selected(old('gender') === 'outro')>Outro</option>
                            </select>
                            @error('gender')<p class="ck-err">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="ck-label" for="phone_input">Celular com WhatsApp <i>*</i></label>
                            <input type="text" name="phone" id="phone_input" value="{{ old('phone') }}" required maxlength="15" placeholder="(00) 00000-0000" inputmode="tel" class="ck-in{{ $bad('phone') }}">
                            <p class="ck-help">É por esse número que o assessor Apex te reconhece no WhatsApp.</p>
                            @error('phone')<p class="ck-err">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="ck-label" for="address_cep_input">CEP <i>*</i></label>
                            <div style="position:relative;">
                                <input type="text" name="address_cep" id="address_cep_input" value="{{ old('address_cep') }}" required maxlength="9" placeholder="00000-000" inputmode="numeric" class="ck-in{{ $bad('address_cep') }}" style="padding-right:40px;">
                                <div id="cep_loading" class="ck-spin" hidden></div>
                            </div>
                            <p id="cep_error" class="ck-err" hidden></p>
                            @error('address_cep')<p class="ck-err">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="ck-label" for="address_state_input">Estado <i>*</i></label>
                            <input type="text" name="address_state" id="address_state_input" value="{{ old('address_state') }}" required maxlength="2" placeholder="PR" class="ck-in{{ $bad('address_state') }}" style="text-transform:uppercase;">
                            @error('address_state')<p class="ck-err">{{ $message }}</p>@enderror
                        </div>

                        <div class="ck-full">
                            <label class="ck-label" for="address_city_input">Cidade <i>*</i></label>
                            <input type="text" name="address_city" id="address_city_input" value="{{ old('address_city') }}" required class="ck-in{{ $bad('address_city') }}">
                            @error('address_city')<p class="ck-err">{{ $message }}</p>@enderror
                        </div>

                        <div class="ck-full">
                            <label class="ck-label" for="address_street_input">Rua <i>*</i></label>
                            <input type="text" name="address_street" id="address_street_input" value="{{ old('address_street') }}" required class="ck-in{{ $bad('address_street') }}">
                            @error('address_street')<p class="ck-err">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="ck-label" for="address_number_input">Número <i>*</i></label>
                            <input type="text" name="address_number" id="address_number_input" value="{{ old('address_number') }}" required class="ck-in{{ $bad('address_number') }}">
                            @error('address_number')<p class="ck-err">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="ck-label" for="address_neighborhood_input">Bairro <i>*</i></label>
                            <input type="text" name="address_neighborhood" id="address_neighborhood_input" value="{{ old('address_neighborhood') }}" required class="ck-in{{ $bad('address_neighborhood') }}">
                            @error('address_neighborhood')<p class="ck-err">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="ck-label" for="profession_input">Profissão</label>
                            <select name="profession" id="profession_input" class="ck-in{{ $bad('profession') }}">
                                <option value="">Selecione</option>
                                @foreach(['Personal Trainer' => 'Personal Trainer', 'Educador Fisico' => 'Educador Físico', 'Nutricionista' => 'Nutricionista', 'Fisioterapeuta' => 'Fisioterapeuta', 'Outro' => 'Outro'] as $val => $label)
                                    <option value="{{ $val }}" @selected(old('profession') === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('profession')<p class="ck-err">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="ck-label" for="cref_input">CREF / CRN <i>*</i></label>
                            <input type="text" name="cref" id="cref_input" value="{{ old('cref') }}" maxlength="30" placeholder="Ex: 123456-G/PR" required class="ck-in{{ $bad('cref') }}">
                            @error('cref')<p class="ck-err">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="ck-label" for="password_input">Senha <i>*</i></label>
                            <input type="password" name="password" id="password_input" required autocomplete="new-password" class="ck-in{{ $bad('password') }}">
                            @error('password')<p class="ck-err">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="ck-label" for="password_confirmation_input">Confirmar senha <i>*</i></label>
                            <input type="password" name="password_confirmation" id="password_confirmation_input" required autocomplete="new-password" class="ck-in">
                        </div>
                    </div>
                </div>

                <div class="ck-card">
                    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:14px;">
                        <div>
                            <h2><span class="ck-step">2</span>Termos de uso</h2>
                            <p class="ck-sub">Para concluir a assinatura, é preciso ler e aceitar os termos.</p>
                        </div>
                        <span id="terms_status_badge" class="ck-badge pend">Pendente</span>
                    </div>
                    <div class="ck-terms">
                        <button type="button" id="btn_open_terms" class="ck-btn-ghost">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Ler e aceitar os termos
                        </button>
                        <span id="terms_feedback_text" style="font-size:13px;color:var(--ck-muted);">Ainda não aceito.</span>
                    </div>
                    @error('accepted_terms')<p class="ck-err" style="margin-top:12px;">{{ $message }}</p>@enderror
                </div>
                @endif

                <div class="ck-card">
                    <h2>@if(!$isRenewal)<span class="ck-step">3</span>@endif Forma de pagamento</h2>

                    @if($showCoupon)
                    {{-- Cupom de afiliado: desconto só na 1ª cobrança --}}
                    <div style="margin-top:14px;">
                        <label class="ck-label" for="coupon_input">Cupom de desconto</label>
                        <input type="text" name="coupon" id="coupon_input" value="{{ old('coupon', $couponCode) }}" maxlength="30" autocomplete="off" class="ck-in{{ $bad('coupon') }}" style="text-transform:uppercase;">
                        <p id="coupon_msg" style="margin-top:6px;font-size:13px;font-weight:600;color:#15803d;">@if($couponPercent && !$errors->has('coupon'))Cupom aplicado: {{ rtrim(rtrim(number_format($couponPercent, 2, ',', ''), '0'), ',') }}% de desconto na primeira cobrança.@endif</p>
                        @error('coupon')<p class="ck-err">{{ $message }}</p>@enderror
                    </div>
                    @endif

                    <div class="ck-tabs">
                        <button type="button" id="tab-pix" class="tab-btn tab-active" onclick="switchTab('pix')">
                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.3 13.35L13.35 17.3a1.5 1.5 0 01-2.7 0L6.7 13.35a1.5 1.5 0 010-2.7L10.65 6.7a1.5 1.5 0 012.7 0l3.95 3.95a1.5 1.5 0 010 2.7z"/></svg>
                            Pix
                        </button>
                        <button type="button" id="tab-card" class="tab-btn" onclick="switchTab('card')">
                            @if($trial)<span class="ck-free">{{ $trialDays }} DIAS GRÁTIS</span>@endif
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                            Cartão de crédito
                        </button>
                    </div>

                    <div id="panel-pix" class="ck-panel">
                        <div class="ck-alert info">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span><b>Pagamento via Pix</b>Depois de confirmar, aparece o QR Code para pagar. O acesso é liberado sozinho assim que o pagamento cair.</span>
                        </div>
                        <button type="submit" id="btn-pix" class="ck-btn">
                            Gerar QR Code Pix
                            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                        </button>
                    </div>

                    <div id="panel-card" class="ck-panel" hidden>
                        @if($trial)
                        <div class="ck-alert ok">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span><b>{{ $trialDays }} dias grátis para testar</b>Cadastre o cartão agora e use o ApexPro por {{ $trialDays }} dias sem pagar nada. Depois, a cobrança de <strong>R$ {{ $price }}{{ $period }}</strong> começa sozinha. Cancele quando quiser.</span>
                        </div>
                        @elseif(!$isRenewal)
                        <div class="ck-alert info">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span><b>Assinatura no cartão</b>Ao confirmar, a primeira cobrança é feita no cartão e a assinatura começa.</span>
                        </div>
                        @else
                        <div class="ck-alert info">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span><b>Assinatura recorrente</b>Ao confirmar, sua renovação entra em processamento. O acesso volta assim que a primeira cobrança for confirmada.</span>
                        </div>
                        @endif

                        <button type="submit" id="btn-card" class="ck-btn">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            {{ $trialEnabled ? ($trial ? 'Começar meus ' . $trialDays . ' dias grátis' : 'Continuar para o pagamento') : 'Pagar com cartão' }}
                        </button>
                        <p class="ck-secure">
                            <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                            Você conclui o pagamento no ambiente seguro do Asaas.
                        </p>
                    </div>
                </div>
            </form>
        </section>

        <aside class="ck-card ck-sum">
            <div class="ck-sum-head">
                <div class="ck-sum-ico">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                </div>
                <div>
                    <b>Plano {{ $plan['name'] }}</b>
                    <small>{{ $plan['students_label'] ?? 'Alunos ilimitados' }}</small>
                </div>
            </div>

            <ul class="ck-feats">
                @foreach ($plan['features'] as $feature)
                    <li><svg fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>{{ $feature }}</li>
                @endforeach
            </ul>

            @if(!$isRenewal)
                <div id="summary-pix" class="ck-total">
                    <div class="ck-row"><span>Total hoje (Pix)</span><strong>R$ {{ $price }}</strong></div>
                    <p class="ck-note">Cobrança mensal. Cancele quando quiser.</p>
                </div>

                <div id="summary-card" class="ck-total" hidden>
                    @if($trialEnabled)
                        <div class="ck-row"><span>Hoje</span><strong class="free">Grátis</strong></div>
                        <div class="ck-row"><span>Depois do teste</span><strong class="md">R$ {{ $price }}{{ $period }}</strong></div>
                        <div class="ck-pill-ok">{{ $trialDays }} dias grátis incluídos</div>
                        <p class="ck-note">Cancele antes do fim do teste e você não paga nada.</p>
                    @else
                        <div class="ck-row"><span>Primeira cobrança</span><strong>R$ {{ $price }}</strong></div>
                        <p class="ck-note">A assinatura começa depois que a primeira cobrança no cartão for confirmada.</p>
                    @endif
                </div>
            @else
                <div class="ck-total">
                    <div class="ck-row"><span>Total mensal</span><strong>R$ {{ $price }}</strong></div>
                    <p class="ck-note">Seu acesso volta assim que a cobrança for confirmada.</p>
                </div>
            @endif
            @if($showCoupon)
                <div id="coupon-sum" class="ck-total" style="margin-top:12px;" @if(!$couponPercent) hidden @endif>
                    <div class="ck-row"><span>Com o cupom (1ª cobrança)</span><strong id="coupon-first">R$ {{ $couponFirst }}</strong></div>
                    <p class="ck-note">O desconto vale só na primeira cobrança. As seguintes são de R$ {{ $price }}.</p>
                </div>
            @endif
        </aside>
    </div>
</div>

@if($showCoupon)
<script>
(function () {
    var input = document.getElementById('coupon_input'), msg = document.getElementById('coupon_msg'), sum = document.getElementById('coupon-sum'), first = document.getElementById('coupon-first');
    var price = {{ json_encode((float) $plan['price']) }}, timer = null;
    var brl = function (v) { return 'R$ ' + v.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };
    function check() {
        var code = (input.value || '').replace(/[^A-Za-z0-9]/g, '').toUpperCase();
        if (!code) { msg.textContent = ''; sum.hidden = true; return; }
        fetch('{{ url('/cupom') }}/' + encodeURIComponent(code), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d.valid) {
                    msg.style.color = '#15803d'; msg.textContent = 'Cupom aplicado: ' + String(d.percent).replace('.', ',') + '% de desconto na primeira cobrança.';
                    first.textContent = brl(Math.round(price * (1 - d.percent / 100) * 100) / 100); sum.hidden = false;
                } else { msg.style.color = '#be123c'; msg.textContent = d.message; sum.hidden = true; }
            }).catch(function () {});
    }
    input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(check, 450); });
})();
</script>
@endif

@if (!$isRenewal)
@php
    $termsFile = resource_path('legal/termos_apexpro.txt');
    $termsContent = file_exists($termsFile)
        ? file_get_contents($termsFile)
        : 'Termos de uso temporariamente indisponíveis. Tente novamente em instantes.';
@endphp
<div id="terms_modal_overlay">
    <div class="ck-modal" role="dialog" aria-modal="true" aria-labelledby="terms_title">
        <div class="ck-modal-head">
            <div>
                <h3 id="terms_title">Termos de Uso e Política de Privacidade</h3>
                <p>Leia com atenção antes de aceitar.</p>
            </div>
            <button type="button" id="btn_close_terms" class="ck-btn-ghost">Fechar</button>
        </div>
        <div class="ck-modal-hint">Role para baixo para continuar lendo</div>
        <div id="terms_scroll_area">
            <div class="ck-terms-text">{{ $termsContent }}</div>
        </div>
        <div class="ck-modal-foot">
            <p id="terms_countdown_text">Você pode aceitar em alguns segundos...</p>
            <div class="acts">
                <button type="button" id="btn_decline_terms" class="ck-btn-ghost">Recusar</button>
                <button type="button" id="btn_accept_terms" class="ck-btn" disabled>Aceitar termos</button>
            </div>
        </div>
    </div>
</div>
@endif

<script>
(function () {
    const form = document.getElementById('checkout-form');
    const pmInput = document.getElementById('payment_method_input');
    const acceptedTermsInput = document.getElementById('accepted_terms_input');
    const openTermsBtn = document.getElementById('btn_open_terms');
    const closeTermsBtn = document.getElementById('btn_close_terms');
    const acceptTermsBtn = document.getElementById('btn_accept_terms');
    const declineTermsBtn = document.getElementById('btn_decline_terms');
    const termsOverlay = document.getElementById('terms_modal_overlay');
    const termsBadge = document.getElementById('terms_status_badge');
    const termsFeedbackText = document.getElementById('terms_feedback_text');
    const termsCountdownText = document.getElementById('terms_countdown_text');
    let termsCountdownTimer = null;
    const termsReadSeconds = 8;
    const birthDay = document.getElementById('birth_day');
    const birthMonth = document.getElementById('birth_month');
    const birthYear = document.getElementById('birth_year');
    const birthInput = document.getElementById('birth_date_input');

    const isTermsRequired = !!openTermsBtn;

    function setFeedback(text, color) {
        if (!termsFeedbackText) return;
        termsFeedbackText.textContent = text;
        termsFeedbackText.style.color = color;
        termsFeedbackText.style.fontWeight = color === 'var(--ck-muted)' ? '500' : '700';
    }

    function setTermsAcceptedState(accepted) {
        if (!acceptedTermsInput) return;
        acceptedTermsInput.value = accepted ? '1' : '0';
        if (!termsBadge) return;

        if (accepted) {
            termsBadge.className = 'ck-badge okb';
            termsBadge.textContent = 'Aceito';
            setFeedback('Termos aceitos. Pode seguir para o pagamento.', '#15803d');
        } else {
            termsBadge.className = 'ck-badge pend';
            termsBadge.textContent = 'Pendente';
            setFeedback('Ainda não aceito.', 'var(--ck-muted)');
        }
    }

    function openTermsModal() {
        if (!termsOverlay) return;
        termsOverlay.classList.add('open');
        document.body.style.overflow = 'hidden';

        if (acceptTermsBtn && termsCountdownText) {
            let remaining = termsReadSeconds;
            acceptTermsBtn.disabled = true;
            termsCountdownText.textContent = `Leia os termos. O aceite libera em ${remaining}s...`;

            if (termsCountdownTimer) clearInterval(termsCountdownTimer);
            termsCountdownTimer = setInterval(() => {
                remaining -= 1;
                if (remaining <= 0) {
                    clearInterval(termsCountdownTimer);
                    termsCountdownTimer = null;
                    acceptTermsBtn.disabled = false;
                    termsCountdownText.textContent = 'Pronto, você já pode aceitar os termos.';
                    return;
                }
                termsCountdownText.textContent = `Leia os termos. O aceite libera em ${remaining}s...`;
            }, 1000);
        }
    }

    function closeTermsModal() {
        if (!termsOverlay) return;
        termsOverlay.classList.remove('open');
        document.body.style.overflow = '';
        if (termsCountdownTimer) {
            clearInterval(termsCountdownTimer);
            termsCountdownTimer = null;
        }
    }

    if (openTermsBtn) openTermsBtn.addEventListener('click', openTermsModal);
    if (closeTermsBtn) closeTermsBtn.addEventListener('click', closeTermsModal);
    if (termsOverlay) {
        termsOverlay.addEventListener('click', function (e) {
            if (e.target === termsOverlay) closeTermsModal();
        });
    }
    if (declineTermsBtn) {
        declineTermsBtn.addEventListener('click', function () {
            setTermsAcceptedState(false);
            closeTermsModal();
            alert('Não é possível assinar o ApexPro sem aceitar os Termos de Uso.');
        });
    }
    if (acceptTermsBtn) {
        acceptTermsBtn.addEventListener('click', function () {
            setTermsAcceptedState(true);
            closeTermsModal();
        });
    }

    if (acceptedTermsInput) {
        setTermsAcceptedState(acceptedTermsInput.value === '1');
    }

    if (birthDay && birthMonth && birthYear && birthInput) {
        const updateBirthDate = () => {
            const d = birthDay.value;
            const m = birthMonth.value;
            const y = birthYear.value;

            birthInput.value = d && m && y
                ? `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`
                : '';
            if (birthInput.value) [birthDay, birthMonth, birthYear].forEach((el) => el.classList.remove('bad'));
        };

        if (birthInput.value) {
            const parts = birthInput.value.split('-');
            if (parts.length === 3) {
                birthYear.value = parts[0];
                birthMonth.value = String(parseInt(parts[1], 10));
                birthDay.value = String(parseInt(parts[2], 10));
            }
        }

        [birthDay, birthMonth, birthYear].forEach((el) => el.addEventListener('change', updateBirthDate));

        form?.addEventListener('submit', (event) => {
            if (!birthInput.value) {
                event.preventDefault();
                [birthDay, birthMonth, birthYear].forEach((el) => el.classList.add('bad'));
                birthDay.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }, true);
    }

    form?.addEventListener('submit', function (event) {
        if (!isTermsRequired || !acceptedTermsInput) return;
        if (acceptedTermsInput.value === '1') return;

        event.preventDefault();
        setTermsAcceptedState(false);
        setFeedback('Para assinar, é preciso aceitar os Termos de Uso.', '#e11d48');
        openTermsModal();
    });

    const cpfField = document.getElementById('cpf_input');
    if (cpfField) {
        cpfField.addEventListener('input', function () {
            let value = this.value.replace(/\D/g, '').substring(0, 11);
            value = value.replace(/(\d{3})(\d)/, '$1.$2');
            value = value.replace(/(\d{3})\.(\d{3})(\d)/, '$1.$2.$3');
            value = value.replace(/(\d{3})\.(\d{3})\.(\d{3})(\d{1,2})$/, '$1.$2.$3-$4');
            this.value = value;
        });
    }

    const phoneField = document.getElementById('phone_input');
    if (phoneField) {
        phoneField.addEventListener('input', function () {
            let value = this.value.replace(/\D/g, '').substring(0, 11);
            value = value.length <= 10
                ? value.replace(/(\d{2})(\d{4})(\d{0,4})/, '($1) $2-$3')
                : value.replace(/(\d{2})(\d{5})(\d{0,4})/, '($1) $2-$3');
            this.value = value.trim();
        });
    }

    const cepField = document.getElementById('address_cep_input');
    const cityField = document.getElementById('address_city_input');
    const streetField = document.getElementById('address_street_input');
    const neighborhoodField = document.getElementById('address_neighborhood_input');
    const stateField = document.getElementById('address_state_input');
    const cepLoading = document.getElementById('cep_loading');
    const cepError = document.getElementById('cep_error');

    function setCepLoading(loading) {
        if (cepLoading) cepLoading.hidden = !loading;
    }

    function setCepError(message) {
        if (!cepError) return;
        cepError.textContent = message || '';
        cepError.hidden = !message;
    }

    if (cepField) {
        cepField.addEventListener('input', function () {
            let value = this.value.replace(/\D/g, '').substring(0, 8);
            if (value.length > 5) {
                value = `${value.substring(0, 5)}-${value.substring(5)}`;
            }
            this.value = value;
            setCepError('');
        });

        cepField.addEventListener('blur', async function () {
            const digits = this.value.replace(/\D/g, '');
            if (digits.length !== 8) return;

            setCepLoading(true);
            setCepError('');

            try {
                const res = await fetch(`https://viacep.com.br/ws/${digits}/json/`, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();

                if (!res.ok || data.erro) {
                    setCepError('CEP não encontrado.');
                    return;
                }

                if (streetField && !streetField.value) streetField.value = data.logradouro || '';
                if (neighborhoodField && !neighborhoodField.value) neighborhoodField.value = data.bairro || '';
                if (cityField && !cityField.value) cityField.value = data.localidade || '';
                if (stateField && !stateField.value) stateField.value = (data.uf || '').toUpperCase();
            } catch (e) {
                setCepError('Erro ao consultar o CEP. Tente novamente.');
            } finally {
                setCepLoading(false);
            }
        });
    }

    if (stateField) {
        stateField.addEventListener('input', function () {
            this.value = this.value.replace(/[^a-zA-Z]/g, '').substring(0, 2).toUpperCase();
        });
    }

    window.switchTab = function (tab) {
        const isPix = tab === 'pix';
        pmInput.value = isPix ? 'pix' : 'credit_card';
        document.getElementById('tab-pix')?.classList.toggle('tab-active', isPix);
        document.getElementById('tab-card')?.classList.toggle('tab-active', !isPix);
        const show = (id, on) => { const el = document.getElementById(id); if (el) el.hidden = !on; };
        show('panel-pix', isPix);
        show('panel-card', !isPix);
        show('summary-pix', isPix);
        show('summary-card', !isPix);
    };

    switchTab(@json($defaultMethod ?? 'pix') === 'credit_card' ? 'card' : 'pix');
})();
</script>
@endsection
