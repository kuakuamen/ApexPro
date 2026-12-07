@extends('layouts.app')
@section('title', 'Meu Perfil')
@section('theme', 'light')

@section('content')
<style>
    .pf-wrap { max-width: 920px; margin: 0 auto; padding: 24px 0 40px; display: grid; gap: 20px; }
    .pf-hero { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
    .pf-avatar { width: 72px; height: 72px; border-radius: 18px; object-fit: cover; flex-shrink: 0; border: 2px solid rgba(139, 92, 246, .55); box-shadow: 0 0 22px rgba(139, 92, 246, .35); }
    .pf-avatar-ini { display: flex; align-items: center; justify-content: center; background: var(--apx-grad); color: #fff; font-size: 30px; font-weight: 800; }
    .pf-name { font-size: 26px; font-weight: 800; line-height: 1.15; color: #fff; }
    .pf-role { margin-top: 4px; font-size: 14px; color: #a9a9bd; }
    .pf-sub { margin-left: auto; display: flex; align-items: center; gap: 14px; flex-wrap: wrap; padding: 12px 14px 12px 16px; border-radius: 14px; background: rgba(255, 255, 255, .06); border: 1px solid rgba(255, 255, 255, .12); }
    .pf-sub-title { font-size: 14px; font-weight: 700; color: #fff; }
    .pf-sub-line { margin-top: 2px; font-size: 12.5px; color: #a9a9bd; display: flex; align-items: center; gap: 6px; }
    .pf-sub-dot { width: 8px; height: 8px; border-radius: 50%; }
    .pf-sub a { font-size: 13px; font-weight: 600; color: #fff; padding: 8px 14px; border-radius: 10px; border: 1px solid rgba(34, 211, 238, .45); white-space: nowrap; }
    .pf-sub a:hover { background: rgba(34, 211, 238, .12); }

    .pf-body { padding: 22px; }
    .pf-two { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
    @media (max-width: 760px) { .pf-two { grid-template-columns: 1fr; } .pf-sub { margin-left: 0; width: 100%; } }

    .pf-media { border: 1px solid #ececf3; border-radius: 16px; padding: 18px; display: flex; flex-direction: column; gap: 14px; }
    .pf-media-title { font-size: 14px; font-weight: 700; color: var(--apx-ink); display: flex; align-items: center; gap: 8px; }
    .pf-media-title svg { width: 18px; height: 18px; color: var(--apx-violet); }
    .pf-media-sub { font-size: 12.5px; color: #8a8aa0; margin-top: -8px; line-height: 1.45; }
    .pf-photo-row { display: flex; align-items: center; gap: 16px; }
    .pf-photo { width: 92px; height: 92px; border-radius: 18px; object-fit: cover; border: 1px solid #ececf3; background: #f6f6fa; flex-shrink: 0; }
    .pf-photo-ini { display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, rgba(34, 211, 238, .14), rgba(168, 85, 247, .18)); color: #6d28d9; font-size: 34px; font-weight: 800; }

    .pf-pick { display: inline-flex; align-items: center; gap: 8px; cursor: pointer; border-radius: 10px; padding: 9px 14px; font-size: 13px; font-weight: 600; border: 1px solid #dedee8; background: #fff; color: #33334a; transition: border-color .15s, color .15s; }
    .pf-pick:hover { border-color: #8b5cf6; color: #6d28d9; }
    .pf-pick svg { width: 16px; height: 16px; }
    .pf-pick input { display: none; }
    .pf-file-name { font-size: 12px; color: #8a8aa0; margin-top: 6px; word-break: break-all; }
    .pf-remove { display: inline-flex; align-items: center; gap: 7px; font-size: 13px; color: #6b6b80; cursor: pointer; margin-top: 8px; }
    .pf-remove input { accent-color: #e11d48; }

    /* prévia do topo do PDF */
    .pf-pdf { border-radius: 12px; background: #0b0b14; padding: 14px 16px; color: #fff; display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; }
    .pf-pdf-logo { display: inline-flex; align-items: center; background: #fff; border-radius: 7px; padding: 5px 9px; min-height: 36px; }
    .pf-pdf-logo img { display: block; max-height: 30px; max-width: 130px; }
    .pf-pdf-brand { font-size: 13px; font-weight: 700; color: #22d3ee; }
    .pf-pdf-brand span { color: #c084fc; }
    .pf-pdf-eyebrow { margin-top: 7px; font-size: 8.5px; letter-spacing: .1em; text-transform: uppercase; color: #a5a7c4; }
    .pf-pdf-title { font-size: 15px; font-weight: 800; margin-top: 1px; }
    .pf-pdf-meta { text-align: right; font-size: 10px; color: #a5a7c4; line-height: 1.6; }
    .pf-pdf-meta b { color: #fff; }
    .pf-pdf-cap { font-size: 11.5px; color: #8a8aa0; text-align: center; margin-top: -6px; }

    .pf-locked { background: #f6f6fa !important; color: #8a8aa0 !important; cursor: not-allowed; }
    .pf-toggle { width: 100%; display: flex; align-items: center; justify-content: space-between; padding: 18px 22px; background: none; border: 0; cursor: pointer; text-align: left; }
    .pf-toggle:hover { background: #fafafd; }
    .pf-toggle svg.chev { width: 18px; height: 18px; color: #8a8aa0; transition: transform .2s; }
    .pf-toggle.is-open svg.chev { transform: rotate(180deg); }

    .pf-save { position: sticky; bottom: 12px; z-index: 5; display: flex; justify-content: flex-end; align-items: center; gap: 12px; padding: 12px 14px; border-radius: 16px; background: rgba(255, 255, 255, .96); border: 1px solid #ececf3; box-shadow: 0 10px 30px rgba(17, 17, 34, .12); }
    .pf-save-note { margin-right: auto; font-size: 13px; color: #8a8aa0; }
</style>

@php
    $pfSub = $user->professionalSubscription;
    $initial = strtoupper(mb_substr($user->name, 0, 1));
@endphp

<div class="pf-wrap">

    {{-- Cabeçalho --}}
    <div class="apx-hero">
        <div class="pf-hero">
            @if($user->profile_photo_url)
                <img src="{{ $user->profile_photo_url }}" alt="Foto de perfil de {{ $user->name }}" class="pf-avatar">
            @else
                <div class="pf-avatar pf-avatar-ini">{{ $initial }}</div>
            @endif
            <div>
                <span class="apx-eyebrow">Meu perfil</span>
                <div class="pf-name">{{ $user->name }}</div>
                <div class="pf-role">{{ $user->profession ?: 'Personal Trainer' }}@if($user->cref) · CREF {{ $user->cref }}@endif</div>
            </div>

            @if($pfSub)
                @php
                    $pfEnd = $pfSub->status === 'trial' ? ($pfSub->trial_ends_at ?? $pfSub->expires_at) : $pfSub->expires_at;
                    [$pfColor, $pfLabel] = match ($pfSub->status) {
                        'active' => ['#34d399', 'Ativa'],
                        'trial' => ['#22d3ee', 'Teste grátis'],
                        'overdue' => ['#fbbf24', 'Vencida'],
                        'cancelled' => ['#fb7185', 'Cancelada'],
                        'pending' => ['#fbbf24', 'Pendente'],
                        default => ['#9a9ab0', ucfirst($pfSub->status)],
                    };
                @endphp
                <div class="pf-sub">
                    <div>
                        <div class="pf-sub-title">Minha assinatura · {{ $pfSub->plan_name }}</div>
                        <div class="pf-sub-line">
                            <span class="pf-sub-dot" style="background:{{ $pfColor }}"></span>{{ $pfLabel }}@if($pfEnd) · {{ $pfSub->status === 'cancelled' ? 'acesso até' : 'vence' }} {{ $pfEnd->format('d/m/Y') }}@endif
                        </div>
                    </div>
                    <a href="{{ route('subscription.history') }}">Pagamentos e plano</a>
                </div>
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div style="padding:12px 16px;border-radius:12px;background:#fff1f2;border:1px solid #fecdd3;color:#be123c;font-size:14px;">
            Confira os campos marcados: {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('personal.profile.update') }}" enctype="multipart/form-data" style="display:grid;gap:20px;" id="profile-form">
        @csrf
        @method('PUT')

        {{-- Foto e logotipo --}}
        <div class="apx-card">
            <div class="apx-card-head">
                <div class="apx-card-title">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.6-4.6a2 2 0 012.8 0L16 16m-2-2l1.6-1.6a2 2 0 012.8 0L20 14M14 8h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    Foto e marca
                </div>
            </div>
            <div class="pf-body">
                <div class="pf-two">
                    {{-- Foto de perfil --}}
                    <div class="pf-media">
                        <div class="pf-media-title">Foto de perfil</div>
                        <div class="pf-media-sub">Aparece no menu e para os seus alunos no app.</div>
                        <div class="pf-photo-row">
                            @if($user->profile_photo_url)
                                <img id="profile-photo-preview" src="{{ $user->profile_photo_url }}" alt="Foto de perfil" class="pf-photo">
                            @else
                                <div id="profile-photo-placeholder" class="pf-photo pf-photo-ini">{{ $initial }}</div>
                                <img id="profile-photo-preview" src="" alt="Foto de perfil" class="pf-photo hidden">
                            @endif
                            <div>
                                <label class="pf-pick">
                                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0-12l-4 4m4-4l4 4"/></svg>
                                    {{ $user->profile_photo_url ? 'Trocar foto' : 'Enviar foto' }}
                                    <input type="file" name="profile_photo" id="profile_photo" accept="image/png,image/jpeg,image/webp">
                                </label>
                                <div class="pf-file-name" id="profile_photo_name">PNG, JPG ou WEBP até 5 MB</div>
                                @if($user->profile_photo_url)
                                    <label class="pf-remove"><input type="checkbox" name="remove_profile_photo" value="1"> Remover foto</label>
                                @endif
                                @error('profile_photo')<span class="apx-err">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- Logotipo --}}
                    <div class="pf-media">
                        <div class="pf-media-title">
                            Sua logotipo
                            <span class="apx-pill" style="background:rgba(139,92,246,.12);color:#6d28d9;font-size:11px;">Novo</span>
                        </div>
                        <div class="pf-media-sub">Vai no topo dos PDFs que você entrega ao aluno: treino, dieta, resultado da avaliação e evolução.</div>

                        <div class="pf-pdf" aria-label="Prévia do topo do PDF">
                            <div>
                                <div id="logo-preview-box" class="pf-pdf-logo {{ $user->brand_logo_url ? '' : 'hidden' }}">
                                    <img id="logo-preview" src="{{ $user->brand_logo_url }}" alt="Logotipo">
                                </div>
                                <div id="logo-preview-fallback" class="pf-pdf-brand {{ $user->brand_logo_url ? 'hidden' : '' }}">Apex<span>Pro</span></div>
                                <div class="pf-pdf-eyebrow">Plano de treino</div>
                                <div class="pf-pdf-title">Treino A · Superiores</div>
                            </div>
                            <div class="pf-pdf-meta">Aluno: <b>Seu aluno</b><br>Personal: <b>{{ \Illuminate\Support\Str::limit($user->name, 22) }}</b></div>
                        </div>
                        <div class="pf-pdf-cap">Assim fica o topo do PDF</div>

                        <div>
                            <label class="pf-pick">
                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0-12l-4 4m4-4l4 4"/></svg>
                                {{ $user->brand_logo_url ? 'Trocar logotipo' : 'Enviar logotipo' }}
                                <input type="file" name="brand_logo" id="brand_logo" accept="image/png,image/jpeg,image/webp">
                            </label>
                            <div class="pf-file-name" id="brand_logo_name">PNG com fundo transparente fica melhor. Até 4 MB.</div>
                            @if($user->brand_logo_url)
                                <label class="pf-remove"><input type="checkbox" name="remove_brand_logo" value="1" id="remove_brand_logo"> Remover logotipo (volta a aparecer ApexPro)</label>
                            @endif
                            @error('brand_logo')<span class="apx-err">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Dados pessoais --}}
        <div class="apx-card">
            <div class="apx-card-head">
                <div class="apx-card-title">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    Dados pessoais
                </div>
            </div>
            <div class="pf-body">
                @php
                    $g = strtolower(old('gender', $user->gender ?? ''));
                    $gNorm = match($g) { 'm','masculino' => 'M', 'f','feminino' => 'F', 'o','outro' => 'O', default => '' };
                @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="apx-label">Nome completo <span class="req">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="apx-input">
                        @error('name')<span class="apx-err">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="apx-label">E-mail <span class="req">*</span></label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="apx-input">
                        <div class="apx-hint">É o e-mail que você usa para entrar.</div>
                        @error('email')<span class="apx-err">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="apx-label">Telefone / WhatsApp</label>
                        <input type="text" name="phone" id="phone_input" value="{{ old('phone', $user->phone) }}" placeholder="(00) 00000-0000" class="apx-input">
                        @error('phone')<span class="apx-err">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="apx-label">Gênero</label>
                        <select name="gender" class="apx-input">
                            <option value="">Selecione</option>
                            <option value="M" @selected($gNorm === 'M')>Masculino</option>
                            <option value="F" @selected($gNorm === 'F')>Feminino</option>
                            <option value="O" @selected($gNorm === 'O')>Outro</option>
                        </select>
                        @error('gender')<span class="apx-err">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="apx-label">Data de nascimento</label>
                        <input type="text" value="{{ $user->birth_date ? \Carbon\Carbon::parse($user->birth_date)->format('d/m/Y') : '—' }}" disabled class="apx-input pf-locked">
                        <input type="hidden" name="birth_date" value="{{ $user->birth_date ? \Carbon\Carbon::parse($user->birth_date)->format('Y-m-d') : '' }}">
                    </div>
                    <div>
                        <label class="apx-label">CPF</label>
                        <input type="text" value="{{ $user->cpf ?: '—' }}" disabled class="apx-input pf-locked">
                        <input type="hidden" name="cpf" value="{{ $user->cpf }}">
                        <div class="apx-hint">Para mudar CPF ou data de nascimento, fale com o suporte.</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Dados profissionais --}}
        <div class="apx-card">
            <div class="apx-card-head">
                <div class="apx-card-title">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    Dados profissionais
                </div>
            </div>
            <div class="pf-body">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="apx-label">Profissão</label>
                        <select name="profession" class="apx-input">
                            <option value="">Selecione</option>
                            @foreach(['Personal Trainer','Educador Físico','Nutricionista','Fisioterapeuta','Outro'] as $p)
                                <option value="{{ $p }}" @selected(old('profession', $user->profession) === $p)>{{ $p }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="apx-label">CREF / CRN</label>
                        <input type="text" value="{{ $user->cref ?: '—' }}" disabled class="apx-input pf-locked">
                        <input type="hidden" name="cref" value="{{ $user->cref }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- Endereço --}}
        <div class="apx-card">
            <div class="apx-card-head">
                <div class="apx-card-title">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Endereço
                </div>
                <span class="apx-hint" style="margin:0">Digite o CEP que o resto preenche sozinho</span>
            </div>
            <div class="pf-body">
                <div class="grid grid-cols-1 sm:grid-cols-6 gap-4">
                    <div class="sm:col-span-2">
                        <label class="apx-label">CEP</label>
                        <input type="text" name="address_cep" id="cep_input" value="{{ old('address_cep', $user->address_cep) }}" placeholder="00000-000" maxlength="9" class="apx-input">
                        <span class="apx-hint hidden" id="cep_loading">Buscando endereço...</span>
                        @error('address_cep')<span class="apx-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="sm:col-span-3">
                        <label class="apx-label">Rua / Avenida</label>
                        <input type="text" name="address_street" id="address_street" value="{{ old('address_street', $user->address_street) }}" class="apx-input">
                    </div>
                    <div class="sm:col-span-1">
                        <label class="apx-label">Número</label>
                        <input type="text" name="address_number" id="address_number" value="{{ old('address_number', $user->address_number) }}" maxlength="30" class="apx-input">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="apx-label">Bairro</label>
                        <input type="text" name="address_neighborhood" id="address_neighborhood" value="{{ old('address_neighborhood', $user->address_neighborhood) }}" class="apx-input">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="apx-label">Cidade</label>
                        <input type="text" name="address_city" id="address_city" value="{{ old('address_city', $user->address_city) }}" class="apx-input">
                    </div>
                    <div class="sm:col-span-1">
                        <label class="apx-label">UF</label>
                        <input type="text" name="address_state" id="address_state" value="{{ old('address_state', $user->address_state) }}" maxlength="2" placeholder="PR" class="apx-input" style="text-transform:uppercase">
                        @error('address_state')<span class="apx-err">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Senha --}}
        @php $pwOpen = $errors->has('password'); @endphp
        <div class="apx-card">
            <button type="button" id="toggle_password" class="pf-toggle {{ $pwOpen ? 'is-open' : '' }}" aria-expanded="{{ $pwOpen ? 'true' : 'false' }}">
                <span class="apx-card-title">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                    Alterar senha
                </span>
                <svg class="chev" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div id="password_section" class="pf-body {{ $pwOpen ? '' : 'hidden' }}" style="border-top:1px solid #f0f0f5;">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="apx-label">Nova senha</label>
                        <input type="password" name="password" autocomplete="new-password" class="apx-input" placeholder="Mínimo de 8 caracteres">
                        @error('password')<span class="apx-err">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="apx-label">Confirmar nova senha</label>
                        <input type="password" name="password_confirmation" autocomplete="new-password" class="apx-input" placeholder="Repita a nova senha">
                    </div>
                </div>
                <div class="apx-hint">Deixe em branco para manter a senha atual.</div>
            </div>
        </div>

        <div class="pf-save">
            <span class="pf-save-note">As mudanças só valem depois de salvar.</span>
            <a href="{{ route('personal.dashboard') }}" class="apx-btn apx-btn-line">Voltar</a>
            <button type="submit" class="apx-btn apx-btn-primary">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                Salvar alterações
            </button>
        </div>
    </form>
</div>

<script>
(function () {
    function byId(id) { return document.getElementById(id); }

    // Prévia de imagem escolhida (foto e logotipo)
    function preview(inputId, imgId, onShow, nameId) {
        var input = byId(inputId), img = byId(imgId);
        if (!input || !img) return;
        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (!file) return;
            img.src = URL.createObjectURL(file);
            img.classList.remove('hidden');
            if (onShow) onShow();
            if (nameId && byId(nameId)) byId(nameId).textContent = file.name;
        });
    }
    preview('profile_photo', 'profile-photo-preview', function () {
        var ph = byId('profile-photo-placeholder'); if (ph) ph.classList.add('hidden');
    }, 'profile_photo_name');
    preview('brand_logo', 'logo-preview', function () {
        byId('logo-preview-box').classList.remove('hidden');
        byId('logo-preview-fallback').classList.add('hidden');
        var rm = byId('remove_brand_logo'); if (rm) rm.checked = false;
    }, 'brand_logo_name');

    // Marcar "remover logotipo" mostra como fica sem ela
    var rmLogo = byId('remove_brand_logo');
    if (rmLogo) rmLogo.addEventListener('change', function () {
        byId('logo-preview-box').classList.toggle('hidden', rmLogo.checked);
        byId('logo-preview-fallback').classList.toggle('hidden', !rmLogo.checked);
    });

    // CEP → ViaCEP
    var cep = byId('cep_input'), cepLoading = byId('cep_loading');
    if (cep) {
        cep.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').substring(0, 8).replace(/^(\d{5})(\d)/, '$1-$2');
        });
        cep.addEventListener('blur', async function () {
            var raw = this.value.replace(/\D/g, '');
            if (raw.length !== 8) return;
            cepLoading.classList.remove('hidden');
            try {
                var res = await fetch('https://viacep.com.br/ws/' + raw + '/json/');
                var data = await res.json();
                if (!data.erro) {
                    byId('address_street').value = data.logradouro || '';
                    byId('address_neighborhood').value = data.bairro || '';
                    byId('address_city').value = data.localidade || '';
                    byId('address_state').value = data.uf || '';
                    byId('address_number').focus();
                }
            } catch (e) {}
            cepLoading.classList.add('hidden');
        });
    }

    // Máscara de telefone
    var phone = byId('phone_input');
    if (phone) phone.addEventListener('input', function () {
        var v = this.value.replace(/\D/g, '').substring(0, 11);
        if (v.length > 6) v = v.replace(/^(\d{2})(\d{5})(\d{0,4})/, '($1) $2-$3');
        else if (v.length > 2) v = v.replace(/^(\d{2})(\d*)/, '($1) $2');
        this.value = v;
    });

    // Abrir/fechar "Alterar senha"
    var tg = byId('toggle_password');
    if (tg) tg.addEventListener('click', function () {
        var open = byId('password_section').classList.toggle('hidden') === false;
        tg.classList.toggle('is-open', open);
        tg.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
})();
</script>
@endsection
