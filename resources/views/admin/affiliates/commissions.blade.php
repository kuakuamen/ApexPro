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
        <label style="font-size:.75rem;color:#6b6b80;display:block;">Situação</label>
        <select name="status">
            <option value="">Todas</option>
            @foreach(\App\Models\AffiliateCommission::STATUSES as $k => $label)
                <option value="{{ $k }}" @selected($status === $k)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label style="font-size:.75rem;color:#6b6b80;display:block;">Afiliado</label>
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
                            @if($c->cancel_reason)<br><small style="color:#b91c1c;">{{ $c->cancel_reason }}</small>@endif</td>
                        <td><small>Pago pelo cliente: {{ $c->payment_confirmed_at?->format('d/m/Y') }}<br>
                            @if($c->status === 'a_liberar')Libera em {{ $c->release_at?->format('d/m/Y') }}
                            @elseif($c->status === 'pago')Repassado em {{ $c->paid_at?->format('d/m/Y') }}
                            @elseif($c->status === 'cancelado')Cancelada em {{ $c->cancelled_at?->format('d/m/Y') }}
                            @else Liberada em {{ $c->released_at?->format('d/m/Y') }}@endif</small></td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;color:#6b6b80;padding:1.4rem;">Nenhuma comissão com esse filtro.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-top:12px;">
        <input type="text" name="reference" maxlength="250" placeholder="ID do Pix ou observação (opcional)" style="flex:1;min-width:220px;max-width:360px;height:40px;border:1px solid #e3e3ec;border-radius:10px;padding:0 .8rem;font-size:.9rem;">
        <button class="afa-btn" type="submit" onclick="return confirm('Marcar as comissões escolhidas como pagas? Faça o Pix para o afiliado antes. Vai ser gerado um recibo para cada afiliado.');">Marcar escolhidas como pagas</button>
        <small style="color:#6b6b80;width:100%;">Faça o Pix e depois marque aqui. O Apex gera o recibo para você mandar no WhatsApp.</small>
    </div>
</form>
<div style="margin-top:1rem;">{{ $commissions->links() }}</div>

@php $newPayouts = session('new_payouts', []); @endphp
<h2 id="repasses" style="font-size:1.15rem;font-weight:700;margin:1.6rem 0 .7rem;">Repasses e recibos</h2>
<div class="afa-card afa-table-wrap" style="padding:.6rem 1rem;">
    <table class="afa-table">
        <thead>
            <tr><th>Recibo</th><th>Afiliado</th><th>Comissões</th><th>Total</th><th>Pago em</th><th style="text-align:right;">Recibo</th></tr>
        </thead>
        <tbody>
            @forelse($payouts as $p)
                @php $wa = $p->whatsappUrl(); @endphp
                <tr style="{{ in_array($p->id, $newPayouts, true) ? 'background:#f5f3ff;' : '' }}">
                    <td style="white-space:nowrap;"><b>Nº {{ $p->number }}</b>@if(in_array($p->id, $newPayouts, true))<br><span class="afa-pill disponivel">Novo</span>@endif</td>
                    <td><b>{{ $p->affiliate?->code }}</b><br><small>{{ $p->affiliate?->user?->name }}</small></td>
                    <td>{{ $p->commissions_count }}</td>
                    <td><b>{{ $brl($p->total) }}</b><br><small>Pix{{ $p->reference ? ' · ' . \Illuminate\Support\Str::limit($p->reference, 30) : '' }}</small></td>
                    <td><small>{{ $p->paid_at->format('d/m/Y H:i') }}</small></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <a href="{{ route('admin.affiliates.payouts.pdf', $p) }}" class="btn btn-secondary btn-sm" title="Baixar o recibo em PDF"><i class="fas fa-file-pdf me-1"></i>Baixar recibo</a>
                        @if($wa)
                            <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-sm" style="background:#25d366;color:#fff;border:0;" title="Abre o WhatsApp com a mensagem pronta"><i class="fab fa-whatsapp me-1"></i>Enviar no WhatsApp</a>
                        @else
                            <button type="button" class="btn btn-sm btn-secondary" onclick="navigator.clipboard && navigator.clipboard.writeText('{{ $p->publicUrl() }}'); this.textContent='Link copiado';" title="O afiliado não tem telefone cadastrado"><i class="fas fa-link me-1"></i>Copiar link</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;color:#6b6b80;padding:1.4rem;">Nenhum repasse ainda. Quando você marcar comissões como pagas, o recibo aparece aqui.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div style="margin-top:1rem;">{{ $payouts->fragment('repasses')->links() }}</div>
<script>
    document.getElementById('afa-all')?.addEventListener('change', function (e) {
        document.querySelectorAll('.afa-chk').forEach(function (c) { c.checked = e.target.checked; });
    });
</script>
@endsection
