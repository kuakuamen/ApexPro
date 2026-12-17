@extends('admin.layout')

@section('page-title', 'Usuários')

@section('admin-content')
<style>
    .user-card {
        background: linear-gradient(135deg, rgba(139,92,246,0.04) 0%, rgba(6,182,212,0.04) 100%);
        border: 1px solid rgba(139,92,246,0.12);
        border-radius: 16px;
        padding: 1.25rem 1.5rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        transition: all 0.25s;
        text-decoration: none;
        color: inherit;
    }
    .user-card:hover {
        border-color: rgba(139,92,246,0.35);
        background: linear-gradient(135deg, rgba(139,92,246,0.08) 0%, rgba(6,182,212,0.06) 100%);
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(139,92,246,0.1);
    }
    .user-avatar {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 1.2rem;
        color: white;
        flex-shrink: 0;
    }
    .avatar-personal  { background: linear-gradient(135deg, #06b6d4, #0e7490); }
    .avatar-aluno     { background: linear-gradient(135deg, #a855f7, #7c3aed); }
    .avatar-admin     { background: linear-gradient(135deg, #ef4444, #dc2626); }
    .avatar-nutri     { background: linear-gradient(135deg, #8b5cf6, #7c3aed); }

    .role-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 100px;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    .role-personal  { background:rgba(6,182,212,0.15);   color:#0e7490; }
    .role-aluno     { background:rgba(168,85,247,0.15);  color:#7e22ce; }
    .role-admin     { background:rgba(239,68,68,0.15);   color:#b91c1c; }
    .role-nutri     { background:rgba(16,185,129,0.15);  color:#047857; }

    .sub-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 100px;
    }
    .sub-active    { background:rgba(16,185,129,0.15); color:#047857; }
    .sub-pending   { background:rgba(234,179,8,0.15);  color:#a16207; }
    .sub-suspended { background:rgba(239,68,68,0.15);  color:#b91c1c; }
    .sub-overdue   { background:rgba(249,115,22,0.15); color:#c2410c; }
    .sub-cancelled { background:rgba(107,114,128,0.15);color:#33334a; }

    .filter-input {
        background: #ffffff;
        border: 1.5px solid rgba(139,92,246,0.2);
        color: #0b0b12;
        border-radius: 10px;
        padding: 0.6rem 1rem;
        font-size: 0.9rem;
        outline: none;
        transition: border-color 0.2s;
    }
    .filter-input:focus { border-color: #8b5cf6; }
    .filter-input::placeholder { color: #6b7280; }
    .filter-input option { background: #ffffff; }

    .stat-mini {
        background: rgba(139,92,246,0.06);
        border: 1px solid rgba(139,92,246,0.15);
        border-radius: 12px;
        padding: 1rem 1.25rem;
        text-align: center;
    }
    .stat-mini-value { font-size: 1.6rem; font-weight: 800; color: #8b5cf6; line-height: 1; }
    .stat-mini-label { font-size: 0.75rem; color: #6b7280; margin-top: 4px; text-transform: uppercase; letter-spacing: 0.05em; }

    .btn-detail {
        background: rgba(139,92,246,0.1);
        border: 1px solid rgba(139,92,246,0.3);
        color: #8b5cf6;
        border-radius: 8px;
        padding: 0.45rem 1rem;
        font-size: 0.82rem;
        font-weight: 600;
        white-space: nowrap;
        text-decoration: none;
        transition: all 0.2s;
    }
    .btn-detail:hover {
        background: rgba(139,92,246,0.2);
        border-color: #8b5cf6;
        color: #8b5cf6;
    }
</style>

{{-- Header --}}
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h1 style="font-size:1.8rem;font-weight:800;color:#0b0b12;margin:0;">Gestão de Usuários</h1>
        <p style="color:#6b7280;margin:4px 0 0;font-size:0.9rem;">Gerencie todos os usuários da plataforma</p>
    </div>
</div>

{{-- Stats rápidas --}}
@php
    $totalUsers    = \App\Models\User::count();
    $totalPersonal = \App\Models\User::where('role','personal')->count();
    $totalAlunos   = \App\Models\User::where('role','aluno')->count();
    $totalAtivos   = \App\Models\User::where('is_active', true)->count();
@endphp
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="stat-mini"><div class="stat-mini-value">{{ $totalUsers }}</div><div class="stat-mini-label">Total</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-mini" style="border-color:rgba(6,182,212,0.2);"><div class="stat-mini-value" style="color:#06b6d4;">{{ $totalPersonal }}</div><div class="stat-mini-label">Personals</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-mini" style="border-color:rgba(168,85,247,0.2);"><div class="stat-mini-value" style="color:#a855f7;">{{ $totalAlunos }}</div><div class="stat-mini-label">Alunos</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-mini"><div class="stat-mini-value">{{ $totalAtivos }}</div><div class="stat-mini-label">Ativos</div></div></div>
</div>

{{-- Filtros --}}
<div class="card mb-4">
    <div class="card-body" style="padding:1.25rem 1.5rem;">
        <form method="GET" action="{{ route('admin.users.index') }}">
            <div class="d-flex flex-wrap gap-3 align-items-end">
                <div style="flex:1;min-width:200px;">
                    <label style="font-size:0.75rem;color:#6b7280;text-transform:uppercase;letter-spacing:0.06em;font-weight:700;display:block;margin-bottom:6px;">Buscar</label>
                    <input type="text" name="search" class="filter-input w-100" placeholder="Nome ou email..." value="{{ request('search') }}">
                </div>
                <div style="min-width:160px;">
                    <label style="font-size:0.75rem;color:#6b7280;text-transform:uppercase;letter-spacing:0.06em;font-weight:700;display:block;margin-bottom:6px;">Tipo</label>
                    <select name="role" class="filter-input w-100">
                        <option value="">Todos os tipos</option>
                        <option value="admin"    {{ request('role')==='admin'    ? 'selected':'' }}>Admin</option>
                        <option value="personal" {{ request('role')==='personal' ? 'selected':'' }}>Personal</option>
                        <option value="nutri"    {{ request('role')==='nutri'    ? 'selected':'' }}>Nutricionista</option>
                        <option value="affiliate" {{ request('role')==='affiliate' ? 'selected':'' }}>Afiliado</option>
                        <option value="aluno"    {{ request('role')==='aluno'    ? 'selected':'' }}>Aluno</option>
                    </select>
                </div>
                <div style="min-width:160px;">
                    <label style="font-size:0.75rem;color:#6b7280;text-transform:uppercase;letter-spacing:0.06em;font-weight:700;display:block;margin-bottom:6px;">Status</label>
                    <select name="status" class="filter-input w-100">
                        <option value="">Todos os status</option>
                        <option value="1" {{ request('status')==='1' ? 'selected':'' }}>Ativos</option>
                        <option value="0" {{ request('status')==='0' ? 'selected':'' }}>Inativos</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary" style="padding:0.6rem 1.25rem;white-space:nowrap;">
                        <i class="fas fa-search me-1"></i> Filtrar
                    </button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-secondary" style="padding:0.6rem 1rem;white-space:nowrap;">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Lista em dois grupos recolhíveis: Usuários (equipe e clientes do Apex) e Alunos --}}
<style>
    .ug { margin-bottom: 1rem; border: 1px solid #ececf3; border-radius: 16px; background: #fff; overflow: hidden; }
    .ug > summary { list-style: none; display: flex; align-items: center; gap: 12px; padding: 1rem 1.25rem; cursor: pointer; user-select: none; }
    .ug > summary::-webkit-details-marker { display: none; }
    .ug > summary:hover { background: #fafafd; }
    .ug-chev { width: 28px; height: 28px; border-radius: 8px; display: grid; place-items: center; color: #7c3aed; background: rgba(139,92,246,.1); transition: transform .2s; }
    .ug[open] .ug-chev { transform: rotate(90deg); }
    .ug-title { font-size: 1.05rem; font-weight: 700; color: #0b0b12; }
    .ug-sub { font-size: .82rem; color: #6b6b80; }
    .ug-count { margin-left: auto; font-size: .82rem; font-weight: 600; color: #4338ca; background: rgba(99,102,241,.1); border-radius: 99px; padding: 3px 11px; font-variant-numeric: tabular-nums; }
    .ug-body { display: flex; flex-direction: column; gap: .75rem; padding: 0 1rem 1rem; }
    .ug-empty { text-align: center; padding: 2rem 1rem; color: #6b7280; font-size: .92rem; }
</style>
@foreach ([
    ['team', 'Usuários', 'Admins, personais e afiliados', $team, 'fa-user-tie'],
    ['students', 'Alunos', 'Alunos dos personais', $students, 'fa-user-graduate'],
] as [$key, $title, $sub, $list, $icon])
    <details class="ug" data-key="{{ $key }}" {{ $key === 'team' ? 'open' : '' }}>
        <summary>
            <span class="ug-chev"><i class="fas fa-chevron-right"></i></span>
            <span><span class="ug-title"><i class="fas {{ $icon }} me-1" style="color:#7c3aed"></i> {{ $title }}</span><br><span class="ug-sub">{{ $sub }}</span></span>
            <span class="ug-count">{{ $list->total() }}</span>
        </summary>
        <div class="ug-body">
            @forelse ($list as $user)
                @include('admin.users._row', ['user' => $user])
            @empty
                <div class="ug-empty">Nenhum {{ $key === 'team' ? 'usuário' : 'aluno' }} encontrado.</div>
            @endforelse
            @if ($list->hasPages())
                <div>{{ $list->links() }}</div>
            @endif
        </div>
    </details>
@endforeach
<script>
(function () {
    const KEY = 'apx-admin-users-open';
    let saved = null; try { saved = JSON.parse(localStorage.getItem(KEY) || 'null'); } catch (e) {}
    const busca = {{ request()->filled('search') ? 'true' : 'false' }};
    document.querySelectorAll('details.ug').forEach(d => {
        const k = d.dataset.key;
        if (busca) { d.open = d.querySelector('.ug-count').textContent.trim() !== '0'; }
        else if (saved && k in saved) { d.open = !!saved[k]; }
        if (new URLSearchParams(location.search).has(k === 'team' ? 'pu' : 'pa')) d.open = true;
        d.addEventListener('toggle', () => {
            const st = {}; document.querySelectorAll('details.ug').forEach(x => st[x.dataset.key] = x.open);
            try { localStorage.setItem(KEY, JSON.stringify(st)); } catch (e) {}
        });
    });
})();
</script>
@endsection
