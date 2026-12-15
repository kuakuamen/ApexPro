@extends('layouts.app')
@section('title', 'Recorrências')
@section('theme', 'light')

@section('content')
@php
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $motivo = ['student' => 'cancelada pelo aluno', 'plan_changed' => 'o plano mudou', 'ended' => 'o plano foi encerrado'];
@endphp
@include('personal.apexpay._style')
<div class="wl">
    @include('personal.apexpay._nav', ['current' => 'recurring'])

    @if($isTest)
        <div class="wl-test"><b>Ambiente de testes.</b> Nenhum dinheiro de verdade é movimentado.</div>
    @endif

    <h1>Recorrências</h1>
    <p class="wl-mute">O aluno cadastra o cartão uma vez e a mensalidade é cobrada sozinha em cada vencimento.</p>

    @unless($ready)
        <div class="wl-card" style="margin-top:16px;">
            <h2>Ative sua conta para começar</h2>
            <p class="wl-mute">Seus alunos só podem cadastrar o cartão depois que sua conta de recebimento for aprovada.</p>
            @if($canReceive)<div class="wl-form"><a class="wl-btn" href="{{ route('personal.apexpay.receiving') }}">Ir para Conta</a></div>@endif
        </div>
    @endunless

    <div class="wl-grid">
        <div class="wl-card wl-hero">
            <div class="wl-l">Alunos na recorrência</div>
            <div class="wl-v">{{ $running->count() }}</div>
            <div class="wl-mute">{{ $pastDue === 0 ? 'Nenhum cartão recusado.' : ($pastDue === 1 ? '1 cartão recusado.' : $pastDue . ' cartões recusados.') }}</div>
        </div>
        <div class="wl-card">
            <div class="wl-l">Soma das próximas cobranças</div>
            <div class="wl-v">{{ $brl($running->sum('amount')) }}</div>
            <div class="wl-mute">Uma cobrança de cada aluno, antes das taxas.</div>
        </div>
    </div>

    <div class="wl-card">
        <h2>Cobrança automática</h2>
        @forelse($running as $c)
            <div class="wl-row">
                <div>
                    <b>{{ $c->student?->name ?? 'Aluno' }}</b>
                    <small>{{ $c->studentPlan?->financialPlan?->name ?? 'Mensalidade' }} · {{ $c->cardLabel() }}@if($c->status === 'active' && $c->studentPlan?->due_date) · próxima em {{ $c->studentPlan->due_date->format('d/m/Y') }}@endif</small>
                </div>
                <div class="r"><b>{{ $brl($c->amount) }}</b><span class="wl-pill {{ $c->status === 'active' ? 'ok' : 'bad' }}">{{ $c->status === 'active' ? 'Ativa' : 'Cartão recusado' }}</span></div>
            </div>
        @empty
            <p class="wl-mute">Nenhum aluno cadastrou o cartão ainda.</p>
        @endforelse
    </div>

    <div class="wl-card" style="margin-top:14px;">
        <h2>Alunos sem recorrência</h2>
        <p class="wl-mute" style="margin-bottom:8px;">{{ $ready ? 'Mande o convite. O aluno abre o app dele e cadastra o cartão em Perfil › Financeiro.' : 'Quando sua conta for aprovada, o botão de convite aparece aqui.' }}</p>
        @forelse($invite as $i)
            <div class="wl-row">
                <div>
                    <b>{{ $i['plan']->student?->name ?? 'Aluno' }}</b>
                    <small>{{ $i['plan']->financialPlan?->name ?? 'Mensalidade' }} · {{ $brl($i['plan']->amount()) }}@if($i['changed']){{ " · precisa assinar de novo, o plano mudou" }}@endif</small>
                </div>
                @if($ready)
                    <div class="r">@if($i['url'])<a class="wl-zap" href="{{ $i['url'] }}" target="_blank" rel="noopener">Convidar</a>@else<small>sem celular no cadastro</small>@endif</div>
                @endif
            </div>
        @empty
            <p class="wl-mute">Nenhum aluno para convidar.</p>
        @endforelse
        @if($unsupported > 0)
            <p class="wl-mute" style="margin-top:10px;">{{ $unsupported === 1 ? '1 aluno não aparece' : $unsupported . ' alunos não aparecem' }} aqui porque o plano é por número de dias ou custa menos de {{ $brl(config('apexpay.min_charge')) }}.</p>
        @endif
    </div>

    @if($ended->isNotEmpty())
        <div class="wl-card" style="margin-top:14px;">
            <h2>Canceladas nos últimos 90 dias</h2>
            @foreach($ended as $c)
                <div class="wl-row">
                    <div><b>{{ $c->student?->name ?? 'Aluno' }}</b><small>{{ $c->updated_at->setTimezone('America/Sao_Paulo')->format('d/m/Y') }}@isset($motivo[$c->cancel_reason]) · {{ $motivo[$c->cancel_reason] }}@endisset</small></div>
                    <div class="r"><b>{{ $brl($c->amount) }}</b><span class="wl-pill">Cancelada</span></div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
