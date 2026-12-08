{{-- Área de arrastar/escolher arquivo. Espera: $name, $accept, $multiple (bool), $hint --}}
@php
    // Limite real do servidor (o menor entre o tamanho do envio e o de cada arquivo), para avisar antes de enviar.
    $toBytes = function ($v) {
        $v = trim((string) $v);
        $n = (float) $v;
        return (int) match (strtolower(substr($v, -1))) { 'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n };
    };
    $limits = array_filter([$toBytes(ini_get('post_max_size')), $toBytes(ini_get('upload_max_filesize')), 10 * 1048576]);
    $maxBytes = (int) (min($limits) * 0.95);
    $maxMb = max(1, (int) floor($maxBytes / 1048576));
@endphp
<label class="imp-drop" data-drop data-max="{{ $multiple ? \App\Services\ImportAiService::MAX_FILES : 1 }}" data-max-bytes="{{ $maxBytes }}" data-max-mb="{{ $maxMb }}">
    <svg width="40" height="40" fill="none" stroke="#14b8a6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
    <b>{{ $multiple ? 'Escolher arquivos' : 'Escolher arquivo' }}</b>
    <span>{{ $hint }} · até {{ $maxMb }} MB {{ $multiple ? 'no total' : '' }}</span>
    <input type="file" name="{{ $name }}" accept="{{ $accept }}" @if($multiple) multiple @endif required hidden data-file>
</label>
<div class="imp-files" data-list></div>
