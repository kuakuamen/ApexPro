{{-- Filtros: situação (Padrão / Ativos / Inativos), busca e período por cadastro ou vencimento --}}
<style>
    .pf { background: #fff; border: 1px solid #ececf3; border-radius: 16px; padding: 1.1rem 1.25rem; margin-bottom: 1rem; box-shadow: 0 1px 3px rgba(17,17,34,.05); }
    .pf-chips { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 1rem; }
    .pf-chip { display: inline-flex; align-items: center; gap: 8px; padding: .5rem .95rem; border-radius: 99px; border: 1px solid #e3e3ec; background: #fff; color: #33334a; font-size: .9rem; font-weight: 600; text-decoration: none; transition: all .15s; }
    .pf-chip:hover { border-color: #c4b5fd; color: #6d28d9; }
    .pf-chip b { font-weight: 700; font-size: .78rem; padding: 1px 8px; border-radius: 99px; background: #f3f3f8; color: #5b5b70; font-variant-numeric: tabular-nums; }
    .pf-chip.on { background: #0b0b12; border-color: #0b0b12; color: #fff; }
    .pf-chip.on b { background: rgba(255,255,255,.15); color: #fff; }
    .pf-chip .dot { width: 8px; height: 8px; border-radius: 50%; }
    .pf-row > div { min-width: 0; }
    .pf-row { display: grid; grid-template-columns: minmax(0, 2fr) 170px 150px 150px auto; gap: 10px; align-items: end; }
    .pf label { display: block; font-size: .75rem; font-weight: 600; color: #6b6b80; margin-bottom: 5px; }
    .pf input, .pf select { width: 100%; height: 42px; border: 1px solid #e3e3ec; border-radius: 10px; padding: 0 .8rem; font-size: .9rem; color: #0b0b12; background: #fff; outline: none; }
    .pf input:focus, .pf select:focus { border-color: #8b5cf6; box-shadow: 0 0 0 3px rgba(139,92,246,.12); }
    .pf-quick { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; align-items: center; font-size: .82rem; color: #6b6b80; }
    .pf-quick a { padding: 4px 10px; border-radius: 8px; border: 1px solid #ececf3; color: #33334a; text-decoration: none; font-weight: 500; }
    .pf-quick a.on, .pf-quick a:hover { border-color: #c4b5fd; background: #f5f3ff; color: #6d28d9; }
    .pf-actions { display: flex; gap: 8px; }
    .pf-result { font-size: .88rem; color: #5b5b70; margin: 0 0 .75rem 2px; }
    @media (max-width: 991px) { .pf-row { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); } .pf-row .pf-search { grid-column: 1 / -1; } .pf-actions { grid-column: 1 / -1; } .pf-actions .btn { flex: 1; } }
</style>
@php
    $q = fn (array $over) => route('admin.personals.index', array_filter(array_merge(request()->except('page'), $over), fn ($v) => $v !== null && $v !== ''));
    $c = $filters['counts'];
@endphp
<div class="pf">
    <div class="pf-chips">
        <a href="{{ route('admin.personals.index') }}" class="pf-chip {{ ! $filters['active'] ? 'on' : '' }}" title="Mostra todos e limpa os filtros">Padrão</a>
        <a href="{{ $q(['situacao' => $filters['situacao'] === 'ativos' ? null : 'ativos']) }}" class="pf-chip {{ $filters['situacao'] === 'ativos' ? 'on' : '' }}"><span class="dot" style="background:#10b981"></span>Ativos <b>{{ $c['ativos'] }}</b></a>
        <a href="{{ $q(['situacao' => $filters['situacao'] === 'inativos' ? null : 'inativos']) }}" class="pf-chip {{ $filters['situacao'] === 'inativos' ? 'on' : '' }}"><span class="dot" style="background:#ef4444"></span>Inativos <b>{{ $c['inativos'] }}</b></a>
    </div>
    <form method="GET" action="{{ route('admin.personals.index') }}">
        @if($filters['situacao'])<input type="hidden" name="situacao" value="{{ $filters['situacao'] }}">@endif
        <div class="pf-row">
            <div class="pf-search">
                <label>Buscar</label>
                <input type="text" name="search" placeholder="Nome, e-mail ou telefone..." value="{{ request('search') }}">
            </div>
            <div>
                <label>Filtrar data por</label>
                <select name="campo">
                    <option value="cadastro" {{ $filters['campo'] === 'cadastro' ? 'selected' : '' }}>Data de cadastro</option>
                    <option value="vencimento" {{ $filters['campo'] === 'vencimento' ? 'selected' : '' }}>Vencimento</option>
                </select>
            </div>
            <div><label>De</label><input type="date" name="de" value="{{ $filters['periodo'] ? '' : $filters['de'] }}"></div>
            <div><label>Até</label><input type="date" name="ate" value="{{ $filters['periodo'] ? '' : $filters['ate'] }}"></div>
            <div class="pf-actions">
                <button type="submit" class="btn btn-primary" style="height:42px;padding:0 1.2rem;white-space:nowrap;"><i class="fas fa-filter me-1"></i> Filtrar</button>
                <a href="{{ route('admin.personals.index') }}" class="btn btn-secondary" style="height:42px;display:inline-flex;align-items:center;" title="Limpar filtros"><i class="fas fa-times"></i></a>
            </div>
        </div>
        <div class="pf-quick">
            Atalhos:
            <a href="{{ $q(['periodo' => 'mes', 'de' => null, 'ate' => null]) }}" class="{{ $filters['periodo'] === 'mes' ? 'on' : '' }}">Este mês</a>
            <a href="{{ $q(['periodo' => '30d', 'de' => null, 'ate' => null]) }}" class="{{ $filters['periodo'] === '30d' ? 'on' : '' }}">Últimos 30 dias</a>
            @if($filters['periodo'] || $filters['de'] || $filters['ate'])
                <a href="{{ $q(['periodo' => null, 'de' => null, 'ate' => null]) }}">Sem período</a>
            @endif
        </div>
    </form>
</div>
<p class="pf-result">
    {{ $personals->total() }} {{ $personals->total() === 1 ? 'personal encontrado' : 'personais encontrados' }}
    @if($filters['periodo'] || $filters['de'] || $filters['ate'])
        · {{ $filters['campo'] === 'vencimento' ? 'vencimento' : 'cadastro' }}
        {{ $filters['de'] ? 'de ' . \Illuminate\Support\Carbon::parse($filters['de'])->format('d/m/Y') : '' }}
        {{ $filters['ate'] ? 'até ' . \Illuminate\Support\Carbon::parse($filters['ate'])->format('d/m/Y') : '' }}
    @endif
</p>

