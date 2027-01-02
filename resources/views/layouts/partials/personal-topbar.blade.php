{{-- Barra fixa do personal: busca de aluno + sininho de avisos. Fica em todas as telas do painel. --}}
@php
    $tbAlerts = \App\Support\PersonalAlerts::for(auth()->user());
    $tbCount = count($tbAlerts);
    $tbIcons = [
        'card'   => 'M3 10h18M7 15h2m4 0h1M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z',
        'money'  => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'camera' => 'M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9zM15 13a3 3 0 11-6 0 3 3 0 016 0z',
        'user-plus' => 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z',
    ];
@endphp
<style>
    .apx-personal .apx-topbar { position: relative; z-index: 30; gap: 12px; }
    .apx-personal .apx-main > main { position: relative; } /* campos escondidos (.sr-only) não esticam a página: sem isto a janela rola e a barra some */
    .tb-bell { position: relative; margin-left: auto; flex-shrink: 0; }
    .tb-bell-btn { position: relative; width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #d4d4e0; transition: background .15s, color .15s; }
    .tb-bell-btn:hover, .tb-bell-btn[aria-expanded="true"] { background: rgba(255, 255, 255, .08); color: #fff; }
    .tb-bell-btn:focus-visible { outline: 2px solid #22d3ee; outline-offset: 2px; }
    .tb-badge { position: absolute; top: 2px; right: 1px; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 99px; background: #dc2626; color: #fff; font-size: 11px; font-weight: 800; line-height: 18px; text-align: center; }
    .tb-panel { position: absolute; right: 0; top: calc(100% + 10px); width: 360px; max-height: min(480px, calc(100vh - 80px)); overflow-y: auto; background: #fff; color: #0f172a; border: 1px solid #ececf3; border-radius: 14px; box-shadow: 0 22px 50px rgba(17, 17, 34, .28); }
    .tb-panel-h { padding: 13px 16px; font-size: 14px; font-weight: 800; border-bottom: 1px solid #f2f2f7; }
    .tb-item { display: flex; gap: 12px; padding: 12px 16px; border-bottom: 1px solid #f2f2f7; text-decoration: none; color: inherit; }
    .tb-item:last-child { border-bottom: 0; }
    .tb-item:hover, .tb-item:focus-visible { background: #f1f5f9; outline: none; }
    .tb-ic { flex: none; width: 36px; height: 36px; border-radius: 11px; display: flex; align-items: center; justify-content: center; }
    .tb-ic.rose { background: #ffe4e6; color: #be123c; }
    .tb-ic.amber { background: #fef3c7; color: #b45309; }
    .tb-ic.violet { background: #ede9fe; color: #6d28d9; }
    .tb-ic.green { background: #dcfce7; color: #15803d; }
    .tb-t { font-size: 13.5px; font-weight: 700; line-height: 1.35; overflow-wrap: anywhere; }
    .tb-s { margin-top: 2px; font-size: 12.5px; line-height: 1.4; color: #55556a; }
    .tb-empty { padding: 26px 16px; text-align: center; font-size: 13.5px; color: #55556a; }
    @media (max-width: 640px) { .tb-panel { position: fixed; left: 12px; right: 12px; top: 62px; width: auto; } }
</style>

@include('personal.partials.student-quick-search')

<div class="tb-bell" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <button type="button" class="tb-bell-btn" @click="open = !open" :aria-expanded="open" aria-expanded="false"
            aria-label="{{ $tbCount === 0 ? 'Avisos: nenhum' : ($tbCount === 1 ? '1 aviso' : $tbCount . ' avisos') }}" title="Avisos">
        <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        @if($tbCount > 0)<span class="tb-badge">{{ $tbCount }}</span>@endif
    </button>
    <div class="tb-panel" x-show="open" x-cloak x-transition.opacity.duration.100ms>
        <div class="tb-panel-h">Avisos</div>
        @forelse($tbAlerts as $alert)
            <a href="{{ $alert['url'] }}" class="tb-item">
                <span class="tb-ic {{ $alert['tone'] }}"><svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $tbIcons[$alert['icon']] }}"/></svg></span>
                <span style="min-width:0;"><span class="tb-t" style="display:block;">{{ $alert['title'] }}</span><span class="tb-s" style="display:block;">{{ $alert['text'] }}</span></span>
            </a>
        @empty
            <div class="tb-empty">Nenhum aviso agora. Está tudo em dia.</div>
        @endforelse
    </div>
</div>
