{{-- Campo de senha com botão de mostrar/ocultar. Parâmetros: $id, $label, $autocomplete, $placeholder (opcional), $extra (opcional, HTML ao lado do rótulo) --}}
<div class="auth-field">
    <label for="{{ $id }}" class="auth-label">
        <span>{{ $label }}</span>
        @isset($extra){!! $extra !!}@endisset
    </label>
    <div class="auth-input-wrap">
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
        <input id="{{ $id }}" name="{{ $id }}" type="password" autocomplete="{{ $autocomplete }}" required
               class="auth-input @error($id) is-invalid @enderror" placeholder="{{ $placeholder ?? 'Digite sua senha' }}">
        <button type="button" class="auth-eye" data-toggle-password="{{ $id }}" aria-label="Mostrar senha">
            <svg class="eye-on" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12S6 5 12 5s9.5 7 9.5 7-3.5 7-9.5 7S2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="eye-off" style="display:none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.1A9.8 9.8 0 0112 5c6 0 9.5 7 9.5 7a17 17 0 01-3.1 4.1M6.1 6.1A17 17 0 002.5 12s3.5 7 9.5 7a9.6 9.6 0 004.2-.9"/></svg>
        </button>
    </div>
</div>
