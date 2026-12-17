@extends('admin.layout')

@section('title', 'Comissões de afiliados')
@section('page-title', 'Afiliados')

@section('admin-content')
@include('admin.affiliates._style')
@php $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.'); @endphp

<div class="afa-tabs">
    <a href="{{ route('admin.affiliates.index') }}" class="afa-tab">Afiliados</a>
    <a href="{{ route('admin.affiliates.commissions') }}" class="afa-tab on">Comissões e repasses</a>
</div>

<form method="GET" class="afa-filter">
    <div>
        <label style="font-size:.75rem;color:#9ca3af;display:block;">Situação</label>
        <select name="status">
            <option value="">Todas</option>
            @foreach(\App\Models\AffiliateCommission::STATUSES as $k => $label)
                <option value="{{ $k }}" @selected($status === $k)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label style="font-size:.75rem;color:#9ca3af;display:block;">Afiliado</label>
        <select name="affiliate">
            <option value="">Todos</option>
            @foreach($affiliates as $a)
                <option value="{{ $a->id }}" @selected($affiliateId === $a->id)>{{ $a->code }} · {{ $a->user?->name }}</option>
            @endforeach
        </select>
    </div>
    <button class="afa-btn" type="submit">Filtrar</button>
</form>

<form method="POST" action="{{ route('admin.affiliates.commissions.pay') }}" id="afa-pay">
    @csrf
    @method('PATCH')
    <div class="afa-card afa-table-wrap" style="padding:.6rem 1rem;">
        <table class="afa-table">
            <thead>
                <tr>
                    <th style="width:34px;"><input type="checkbox" id="afa-all" title="Marcar todas as disponíveis"></th>
                    <th>Afiliado</th>
                    <th>Indicado</th>
                    <th>Mensalidade</th>
                    <th>Comissão</th>
                    <th>Situação</th>
                    <th>Datas</th>
                </tr>
            </thead>
            <tbody>
                @forelse($commissions as $c)
                    <tr>
                        <td>@if($c->status === 'disponivel')<input type="checkbox" name="ids[]" value="{{ $c->id }}" class="afa-chk">@endif</td>
                        <td><b>{{ $c->affiliate?->code }}</b><br><small>{{ $c->affiliate?->user?->name }}</small></td>
                        <td>{{ $c->referredUser?->name ?? '—' }}<br><small>{{ $c->asaas_payment_id }}</small></td>
                        <td>{{ $brl($c->payment_value) }}</td>
                        <td><b>{{ $brl($c->amount) }}</b><br><small>{{ rtrim(rtrim(number_format($c->commission_percent, 2, ',', ''), '0'), ',') }}%</small></td>
                        <td><span class="afa-pill {{ $c->status }}">{{ $c->statusLabel() }}</span>
                            @if($c->cancel_reason)<br><small style="color:#fca5a5;">{{ $c->cancel_reason }}</small>@endif</td>
                        <td><small>Pago pelo cliente: {{ $c->payment_confirmed_at?->format('d/m/Y') }}<br>
                            @if($c->status === 'a_liberar')Libera em {{ $c->release_at?->format('d/m/Y') }}
                            @elseif($c->status === 'pago')Repassado em {{ $c->paid_at?->format('d/m/Y') }}
                            @elseif($c->status === 'cancelado')Cancelada em {{ $c->cancelled_at?->format('d/m/Y') }}
                            @else Liberada em {{ $c->released_at?->format('d/m/Y') }}@endif</small></td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;color:#9ca3af;padding:1.4rem;">Nenhuma comissão com esse filtro.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-top:12px;">
        <button class="afa-btn" type="submit" onclick="return confirm('Marcar as comissões escolhidas como pagas? Faça o Pix para o afiliado antes.');">Marcar escolhidas como pagas</button>
        <small style="color:#9ca3af;">O repasse ainda é manual: faça o Pix e depois marque aqui.</small>
    </div>
</form>
<div style="margin-top:1rem;">{{ $commissions->links() }}</div>
<script>
    document.getElementById('afa-all')?.addEventListener('change', function (e) {
        document.querySelectorAll('.afa-chk').forEach(function (c) { c.checked = e.target.checked; });
    });
</script>
@endsection
