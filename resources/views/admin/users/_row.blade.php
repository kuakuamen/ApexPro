{{-- Uma linha da lista de usuários do admin --}}
    @php
        $initial    = strtoupper(substr($user->name, 0, 1));
        $avatarClass = match($user->role) {
            'personal' => 'avatar-personal',
            'aluno'    => 'avatar-aluno',
            'admin'    => 'avatar-admin',
            'nutri'    => 'avatar-nutri',
            default    => 'avatar-personal',
        };
        $roleClass = match($user->role) {
            'personal' => 'role-personal',
            'aluno'    => 'role-aluno',
            'admin'    => 'role-admin',
            'nutri'    => 'role-nutri',
            default    => 'role-personal',
        };
        $roleLabel = match($user->role) {
            'personal' => 'Personal',
            'aluno'    => 'Aluno',
            'admin'    => 'Admin',
            'nutri'    => 'Nutricionista',
            'affiliate' => 'Afiliado',
            default    => $user->role,
        };
        $sub = $user->professionalSubscription ?? null;
    @endphp
    <div class="user-card">
        {{-- Avatar --}}
        <div class="user-avatar {{ $avatarClass }}">{{ $initial }}</div>

        {{-- Info principal --}}
        <div style="flex:1;min-width:0;">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span style="font-weight:700;color:#0b0b12;font-size:0.95rem;">{{ $user->name }}</span>
                <span class="role-badge {{ $roleClass }}">{{ $roleLabel }}</span>
                @if(!$user->is_active)
                    <span style="font-size:0.72rem;background:rgba(239,68,68,0.12);color:#b91c1c;padding:2px 8px;border-radius:100px;font-weight:600;">Inativo</span>
                @endif
            </div>
            <div style="color:#6b7280;font-size:0.85rem;margin-top:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $user->email }}</div>
        </div>

        {{-- Assinatura (só personals) --}}
        <div style="min-width:140px;text-align:center;" class="d-none d-md-block">
            @if($user->role === 'personal' && $sub)
                @php
                    $subExpired = $sub->expires_at && $sub->expires_at->isPast();
                    $subClass = match(true) {
                        $subExpired && $sub->status === 'active' => 'sub-overdue',
                        $sub->status === 'active'    => 'sub-active',
                        $sub->status === 'pending'   => 'sub-pending',
                        $sub->status === 'suspended' => 'sub-suspended',
                        $sub->status === 'overdue'   => 'sub-overdue',
                        default                      => 'sub-cancelled',
                    };
                    $subLabel = match(true) {
                        $subExpired && $sub->status === 'active' => 'Vencida',
                        $sub->status === 'active'    => 'Ativa',
                        $sub->status === 'pending'   => 'Pendente',
                        $sub->status === 'suspended' => 'Suspensa',
                        $sub->status === 'overdue'   => 'Vencida',
                        $sub->status === 'cancelled' => 'Cancelada',
                        default                      => $sub->status,
                    };
                @endphp
                <span class="sub-badge {{ $subClass }}">
                    <span style="width:6px;height:6px;border-radius:50%;background:currentColor;display:inline-block;"></span>
                    {{ $subLabel }}
                </span>
                <div style="font-size:0.78rem;color:#6b7280;margin-top:4px;">{{ $sub->plan_name ?? '' }}</div>
            @elseif($user->role === 'personal')
                <span style="font-size:0.8rem;color:#6b7280;">Sem assinatura</span>
            @else
                <span style="color:#4b5563;font-size:0.85rem;">—</span>
            @endif
        </div>

        {{-- Data --}}
        <div style="min-width:90px;text-align:right;color:#6b7280;font-size:0.82rem;" class="d-none d-lg-block">
            {{ $user->created_at->format('d/m/Y') }}
        </div>

        {{-- Ação --}}
        <a href="{{ route('admin.users.show', $user->id) }}" class="btn-detail">
            <i class="fas fa-eye me-1"></i> Detalhes
        </a>
    </div>
