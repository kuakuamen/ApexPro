{{-- Rodapé do menu do personal: usuário (a assinatura fica no menu ⋯ / clique no avatar). Usa $apxSub, $apxPendingReactivation e $apxShowPixRenew do layout. --}}
@php
    $u = auth()->user();
    if ($apxSub) {
        [$apxDot, $apxStatus] = match (true) {
            $apxSub->status === 'trial'     => ['#22d3ee', 'Teste grátis até ' . optional($apxSub->trial_ends_at ?? $apxSub->expires_at)->format('d/m/Y')],
            $apxSub->status === 'active'    => ['#34d399', 'Ativa · vence ' . optional($apxSub->expires_at)->format('d/m/Y')],
            $apxPendingReactivation         => ['#fbbf24', 'Reativação pendente'],
            $apxSub->status === 'cancelled' => ['#fb7185', 'Cancelada' . ($apxSub->expires_at && $apxSub->expires_at->isFuture() ? ' · acesso até ' . $apxSub->expires_at->format('d/m/Y') : '')],
            $apxSub->status === 'overdue'   => ['#fbbf24', 'Vencida'],
            default                         => ['#9a9ab0', ucfirst($apxSub->status)],
        };
    }
    // Bolinha vermelha no avatar: algo da assinatura precisa de atenção.
    $apxAlert = null;
    if ($apxSub) {
        $apxEnd = $apxSub->status === 'trial' ? ($apxSub->trial_ends_at ?? $apxSub->expires_at) : $apxSub->expires_at;
        $apxDays = $apxEnd ? (int) ceil(now()->diffInDays($apxEnd, false)) : null;
        $apxAlert = match (true) {
            $apxPendingReactivation => 'Reativação pendente de pagamento',
            $apxSub->status === 'overdue' => 'Assinatura vencida',
            $apxSub->status === 'cancelled' => 'Assinatura cancelada',
            in_array($apxSub->status, ['active', 'trial']) && $apxDays !== null && $apxDays <= 7 => ($apxSub->status === 'trial' ? 'Teste grátis' : 'Assinatura') . ($apxDays <= 0 ? ' vence hoje' : ' vence em ' . $apxDays . ($apxDays === 1 ? ' dia' : ' dias')),
            default => null,
        };
    }
@endphp
<div class="apx-account" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape.window="menu = false">
    <div class="apx-menu" x-show="menu" x-transition.opacity x-cloak>
        @if($apxSub)
            <div class="apx-menu-sub">
                <span class="apx-menu-sub-title">Assinatura ApexPro</span>
                <span class="apx-menu-sub-status"><span class="apx-dot" style="background:{{ $apxDot }};box-shadow:0 0 6px {{ $apxDot }};"></span>{{ $apxStatus }}</span>
                @if($apxAlert)<span class="apx-menu-sub-alert">{{ $apxAlert }}</span>@endif
            </div>
        @endif
        <a href="{{ route('personal.profile') }}" class="apx-menu-item">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            Meu perfil
        </a>
        @if($apxSub)
            <a href="{{ route('subscription.history') }}" class="apx-menu-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                Histórico de pagamentos
            </a>
            @if($apxSub->status === 'cancelled' && ! $apxPendingReactivation)
                <a href="{{ route('plans.checkout', $apxSub->plan_id) }}" class="apx-menu-item">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Reativar assinatura
                </a>
            @endif
            @if(in_array($apxSub->status, ['active', 'overdue', 'trial']) || $apxPendingReactivation)
                @if($apxShowPixRenew)
                    <form method="POST" action="{{ route('subscription.renew.process', $apxSub->plan_id) }}">
                        @csrf
                        <input type="hidden" name="payment_method" value="pix">
                        <button type="submit" class="apx-menu-item">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            Renovar com PIX
                        </button>
                    </form>
                @endif
                <button type="button" class="apx-menu-item" @click="menu = false; document.getElementById('modal-change-plan').classList.remove('hidden')">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    Mensal ou anual
                </button>
                @if(in_array($apxSub->status, ['active', 'trial']) || $apxPendingReactivation)
                    <button type="button" class="apx-menu-item is-danger" @click="menu = false; document.getElementById('modal-cancel-sub').classList.remove('hidden')">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        {{ $apxPendingReactivation ? 'Cancelar reativação' : 'Cancelar plano' }}
                    </button>
                @endif
            @endif
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="apx-menu-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                Sair do sistema
            </button>
        </form>
    </div>

    <div class="apx-user">
        <button type="button" class="apx-user-btn" @click="menu = !menu" title="{{ $apxAlert ?? 'Meu perfil e assinatura' }}">
            @if($u->profile_photo_url)
                <img src="{{ $u->profile_photo_url }}" alt="Foto de perfil de {{ $u->name }}" class="apx-user-avatar">
            @else
                <div class="apx-user-initial">{{ mb_substr($u->name, 0, 1) }}</div>
            @endif
            @if($apxAlert)<span class="apx-notif-dot" aria-label="{{ $apxAlert }}"></span>@endif
        </button>
        <div style="flex:1;min-width:0;">
            <a href="{{ route('personal.profile') }}" style="display:block;font-size:13.5px;font-weight:600;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $u->name }}</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" style="font-size:11.5px;color:#8b8ba0;" onmouseover="this.style.color='#22d3ee'" onmouseout="this.style.color='#8b8ba0'">Sair do sistema</button>
            </form>
        </div>
        <button type="button" @click="menu = !menu" title="Mais opções" style="width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#8b8ba0;">
            <svg width="18" height="18" fill="currentColor" viewBox="0 0 24 24"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>
        </button>
    </div>
</div>
