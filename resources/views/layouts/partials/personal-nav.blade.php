{{-- Menu do personal: todas as funções do ApexPro --}}
@php
    $ico = [
        'home'     => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
        'users'    => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z',
        'useradd'  => 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z',
        'clock'    => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        'alert'    => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
        'chart'    => 'M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z',
        'plus'     => 'M12 4v16m8-8H4',
        'list'     => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
        'diet'     => 'M12 6V4m0 0a2 2 0 110 4m0-4a2 2 0 100 4M6 20h12a2 2 0 002-2V9a2 2 0 00-2-2H6a2 2 0 00-2 2v9a2 2 0 002 2zm2-7h8m-8 4h5',
        'bolt'     => 'M13 10V3L4 14h7v7l9-11h-7z',
        'calendar' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
        'chat'     => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z',
        'book'     => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
        'trophy'   => 'M8 21h8M12 17v4M7 4h10v5a5 5 0 01-10 0V4zM7 6H4v1a3 3 0 003 3M17 6h3v1a3 3 0 01-3 3',
        'upload'   => 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12',
        'card'     => 'M3 10h18M7 15h2m4 0h1M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z',
        'money'    => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'bell'     => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
        'tag'      => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
    ];
    // Uma cor por função, como nos sistemas de academia: fica fácil achar cada item de olho.
    $colors = [
        'home'     => '#22d3ee', // tela inicial
        'calendar' => '#a855f7', // agenda
        'users'    => '#3b82f6', // alunos
        'useradd'  => '#60a5fa', // novo aluno
        'upload'   => '#14b8a6', // importações
        'chart'    => '#10b981', // evolução
        'clock'    => '#f59e0b', // avaliações atrasadas
        'alert'    => '#f43f5e', // sem avaliação
        'plus'     => '#f97316', // criar treino
        'list'     => '#fb923c', // treinos
        'diet'     => '#84cc16', // dietas
        'bolt'     => '#8b5cf6', // IA
        'book'     => '#ec4899', // biblioteca
        'trophy'   => '#eab308', // ranking
        'card'     => '#a78bfa', // Apex Pay
        'money'    => '#22c55e', // financeiro
        'chat'     => '#25D366', // meu assessor (WhatsApp)
        'tag'      => '#f43f5e', // afiliados
        'bell'     => '#ef4444', // mensagens programadas
    ];
    // Apex Pay: recorrência, carteira e antecipação, só para quem já participa
    $apexPay = \App\Support\CardSubscriptions::menuFor(auth()->user())
        ? ['title' => 'Apex Pay', 'items' => [
            ['Apex Pay', route('personal.apexpay.index'), 'card', request()->routeIs('personal.apexpay.*'),
                collect(\App\Support\CardSubscriptions::sections())->map(fn ($label, $key) => [$label, route('personal.apexpay.' . $key), request()->routeIs('personal.apexpay.' . $key)])->values()->all()],
        ]]
        : null;
    $groups = array_filter([
        ['title' => null, 'items' => array_values(array_filter([
            ['Tela Inicial', route('personal.dashboard'), 'home', request()->routeIs('personal.dashboard')],
            ['Agenda', route('personal.agenda.index'), 'calendar', request()->routeIs('personal.agenda.*')],
            // Meu assessor (WhatsApp): só aparece com o número configurado em APEX_WHATSAPP_NUMBER
            config('services.assistant.whatsapp_number') ? ['Meu assessor', route('personal.assessor'), 'chat', request()->routeIs('personal.assessor')] : null,
        ]))],
        ['title' => 'Alunos', 'items' => [
            ['Meus alunos', route('personal.students.index'), 'users', request()->routeIs('personal.students.index', 'personal.students.show', 'personal.students.edit', 'personal.measurements.*')],
            ['Novo aluno', route('personal.students.create'), 'useradd', request()->routeIs('personal.students.create')],
            ['Importações', route('personal.imports.index'), 'upload', request()->routeIs('personal.imports.*')],
            ['Evolução', route('personal.evolution.index'), 'chart', request()->routeIs('personal.evolution.*')],
            ['Avaliações', route('personal.assessments.pending'), 'clock', request()->routeIs('personal.assessments.pending')],
            ['Mensagens', route('personal.messages.index'), 'bell', request()->routeIs('personal.messages.*')],
            ['Ranking', route('personal.ranking'), 'trophy', request()->routeIs('personal.ranking')],
        ]],
        ['title' => 'Treinos e dietas', 'items' => [
            ['Criar treino', route('workouts.create'), 'plus', request()->routeIs('workouts.create')],
            ['Treinos', route('workouts.index'), 'list', request()->routeIs('workouts.*') && ! request()->routeIs('workouts.create')],
            ['Dietas', route('diets.index'), 'diet', request()->routeIs('diets.*')],
            ['Biblioteca', route('personal.library.index', 'treinos'), 'book', request()->routeIs('personal.library*', 'personal.videos.*'), [
                ['Treinos', route('personal.library.index', 'treinos'), request()->routeIs('personal.library.*') && request()->route('section') === 'treinos'],
                ['Dietas', route('personal.library.index', 'dietas'), request()->routeIs('personal.library.*') && request()->route('section') === 'dietas'],
                ['Meus vídeos', route('personal.videos.index'), request()->routeIs('personal.videos.*')],
            ]],
        ]],
        ['title' => 'Inteligência artificial', 'items' => [
            ['Avaliação com IA', route('personal.ai-assessment.index'), 'bolt', request()->routeIs('personal.ai-assessment.*')],
        ]],
        $apexPay,
        ['title' => 'Financeiro', 'items' => [
            ['Financeiro', route('personal.financial.dashboard'), 'money', request()->routeIs('personal.financial.*')],
        ]],
        // Programa de afiliados: no piloto, só para o admin e os e-mails de AFFILIATES_BETA_EMAILS
        \App\Support\Affiliates::enabledFor(auth()->user())
            ? ['title' => 'Indique e ganhe', 'items' => [
                ['Afiliados', route('affiliates.index'), 'tag', request()->routeIs('affiliates.*')],
            ]]
            : null,
    ]);
@endphp

@foreach($groups as $group)
    @if($group['title'])
        <p class="apx-sec">{{ $group['title'] }}</p>
    @endif
    @foreach($group['items'] as $item)
        @php [$label, $href, $icon, $active] = $item; $children = $item[4] ?? null; @endphp
        @if($children)
            {{-- Item com setinha: abre a lista (Biblioteca > Treinos, Dietas, Meus vídeos) --}}
            <div x-data="{ open: {{ $active ? 'true' : 'false' }} }">
                <button type="button" class="apx-link" @click="open = !open" :aria-expanded="open">
                    <span class="apx-ico" style="--ic: {{ $colors[$icon] ?? '#8b5cf6' }};">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="{{ $ico[$icon] }}"/></svg>
                    </span>
                    {{ $label }}
                    <svg class="apx-chev" :style="open && 'transform: rotate(180deg)'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div class="apx-sub" x-show="open" @if(! $active) style="display:none" @endif>
                    @foreach($children as [$cLabel, $cHref, $cActive])
                        <a href="{{ $cHref }}" class="apx-link {{ $cActive ? 'is-active' : '' }}">{{ $cLabel }}</a>
                    @endforeach
                </div>
            </div>
        @else
        <a href="{{ $href }}" class="apx-link {{ $active ? 'is-active' : '' }}">
            <span class="apx-ico" style="--ic: {{ $colors[$icon] ?? '#8b5cf6' }};">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="{{ $ico[$icon] }}"/></svg>
            </span>
            {{ $label }}
        </a>
        @endif
    @endforeach
@endforeach


