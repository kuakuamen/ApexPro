{{-- Aviso fixo depois de uma importação: a leitura automática pode errar, o personal confere antes de valer. --}}
@if(session('import_review'))
    <div style="max-width:72rem;margin:0 auto 16px;display:flex;gap:12px;align-items:flex-start;padding:14px 16px;border-radius:14px;background:#fffbeb;border:1px solid #fcd34d;color:#78350f;font-size:14px;line-height:1.5;">
        <svg width="22" height="22" fill="none" stroke="#d97706" viewBox="0 0 24 24" style="flex-shrink:0;margin-top:1px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        <div><b>Revise antes de usar.</b> {{ session('import_review') }}</div>
    </div>
@endif
