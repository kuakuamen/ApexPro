@extends('layouts.app')
@section('title', 'Planos')
@section('theme', 'light')

@section('content')
@php
    $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $per = fn ($p) => match ($p->periodicity) {
        'monthly' => 'por mês', 'quarterly' => 'por trimestre', 'semiannual' => 'por semestre',
        'annual' => 'por ano', 'custom' => 'a cada ' . ($p->custom_days ?? 30) . ' dias', default => '',
    };
    $inicial = fn ($n) => mb_strtoupper(mb_substr(trim($n ?? '?'), 0, 1));
    $ativos = $plans->where('active', true);
    $inativos = $plans->where('active', false);
@endphp
<style>
    .pl { --line: #ececf3; --mute: #6b6b80; --soft: #f6f7fb; --vio: #8b5cf6; --grad: linear-gradient(135deg, #22d3ee, #a855f7); padding: 14px 0 30px; color: #14141c; }
    .pl-head { display: flex; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; }
    .pl-eyebrow { font-size: 11px; letter-spacing: .14em; color: var(--vio); font-weight: 700; text-transform: uppercase; }
    .pl-title { font-size: 28px; font-weight: 800; margin: 4px 0; }
    .pl-sub { color: var(--mute); font-size: 14.5px; max-width: 620px; }
    .pl-new { margin-left: auto; display: inline-flex; align-items: center; gap: 8px; padding: 11px 17px; border-radius: 12px; font-size: 14px; font-weight: 700; color: #fff; background: var(--grad); box-shadow: 0 6px 16px -6px rgba(139, 92, 246, .55); }
    .pl-new:hover { filter: brightness(1.05); }
    .pl-ok { background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; border-radius: 12px; padding: 10px 14px; font-size: 13.5px; margin-bottom: 14px; }

    .pl-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 14px; }
    .pl-card { background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 20px 20px 18px; box-shadow: 0 1px 2px rgba(20, 20, 40, .03); display: flex; flex-direction: column; position: relative; overflow: hidden; }
    .pl-card::before { content: ""; position: absolute; inset: 0 0 auto 0; height: 4px; background: var(--grad); }
    .pl-card.off { background: #fafafc; }
    .pl-card.off::before { background: #e4e4ec; }
    .pl-card h3 { font-size: 17px; font-weight: 700; padding-right: 76px; }
    .pl-card .desc { font-size: 13px; color: var(--mute); margin-top: 3px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .pl-tag { position: absolute; right: 16px; top: 20px; font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 99px; background: #f3efff; color: #6d28d9; }
    .pl-card.off .pl-tag { background: #eef0f6; color: #4b4b63; }
    .pl-price { margin: 14px 0 12px; display: flex; align-items: baseline; gap: 6px; }
    .pl-price b { font-size: 28px; font-weight: 800; letter-spacing: -.02em; }
    .pl-price span { font-size: 13px; color: var(--mute); }
    .pl-card.off .pl-price b { color: #6b6b80; }
    .pl-who { display: flex; align-items: center; gap: 10px; padding: 11px 12px; border-radius: 12px; background: var(--soft); margin-bottom: 14px; min-height: 54px; }
    .pl-avs { display: flex; flex-shrink: 0; }
    .pl-avs span, .pl-avs img { width: 28px; height: 28px; border-radius: 50%; border: 2px solid #fff; margin-left: -8px; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; color: #fff; background: var(--grad); object-fit: cover; }
    .pl-avs > :first-child { margin-left: 0; }
    .pl-avs .more { background: #e4dcfd; color: #5b21b6; }
    .pl-who p { font-size: 13px; line-height: 1.3; }
    .pl-who p b { font-weight: 700; }
    .pl-who p small { display: block; color: var(--mute); font-size: 12px; }
    .pl-who .warn { color: #be123c; }
    .pl-acts { margin-top: auto; display: flex; gap: 8px; }
    .pl-btn { flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 9px 10px; border-radius: 11px; font-size: 13px; font-weight: 600; border: 1px solid var(--line); background: #fff; color: #2a2a38; width: 100%; }
    .pl-btn:hover { border-color: #c4b5fd; color: #5b21b6; }
    .pl-btn.del:hover { border-color: #fecdd3; color: #be123c; }
    .pl-acts form { flex: 1; display: flex; }

    .pl-sec { display: flex; align-items: center; gap: 10px; margin: 26px 0 12px; font-size: 12px; font-weight: 700; color: var(--mute); text-transform: uppercase; letter-spacing: .1em; }
    .pl-sec:first-of-type { margin-top: 0; }
    .pl-sec::after { content: ""; flex: 1; height: 1px; background: var(--line); }

    .pl-empty { background: #fff; border: 1px dashed #d8d0fb; border-radius: 18px; padding: 34px 24px; text-align: center; }
    .pl-empty h3 { font-size: 18px; font-weight: 700; margin-top: 10px; }
    .pl-empty p { color: var(--mute); font-size: 14px; margin: 4px auto 18px; max-width: 460px; }
    .pl-models { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
    .pl-model { padding: 10px 14px; border: 1px solid var(--line); border-radius: 12px; font-size: 13.5px; font-weight: 600; background: #fff; }
    .pl-model:hover { border-color: #c4b5fd; background: #faf8ff; color: #5b21b6; }
    .pl-model small { display: block; font-size: 11.5px; font-weight: 500; color: var(--mute); }
    @media (max-width: 560px) { .pl-title { font-size: 23px; } .pl-new { margin-left: 0; } }
</style>

<div class="pl">
    @include('personal.financial._nav', ['activeTab' => 'plans', 'light' => true])

    @if(session('success'))<div class="pl-ok">{{ session('success') }}</div>@endif

    <div class="pl-head">
        <div>
            <div class="pl-eyebrow">Financeiro</div>
            <h1 class="pl-title">Seus planos</h1>
            <p class="pl-sub">Os serviços que você vende e quanto cobra por cada um.</p>
        </div>
        <a href="{{ route('personal.financial.plans.create') }}" class="pl-new">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
            Novo plano
        </a>
    </div>

    @if($plans->isEmpty())
        <div class="pl-empty">
            <svg width="40" height="40" fill="none" stroke="#a78bfa" stroke-width="1.6" viewBox="0 0 24 24" style="margin:0 auto"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
            <h3>Crie seu primeiro plano</h3>
            <p>Comece por um modelo e ajuste o nome e o valor do seu jeito.</p>
            <div class="pl-models">
                @foreach(\App\Http\Controllers\FinancialController::PLAN_MODELS as $key => $m)
                    <a class="pl-model" href="{{ route('personal.financial.plans.create', ['modelo' => $key]) }}">{{ $m['name'] }}<small>{{ $m['hint'] }}</small></a>
                @endforeach
            </div>
        </div>
    @endif

    @foreach([['Ativos', $ativos, false], ['Desativados', $inativos, true]] as [$titulo, $lista, $off])
        @continue($lista->isEmpty())
        @if($inativos->isNotEmpty())<div class="pl-sec">{{ $titulo }} · {{ $lista->count() }}</div>@endif
        <div class="pl-grid">
            @foreach($lista as $plan)
                @php $alunos = $plan->studentPlans->pluck('student')->filter(); @endphp
                <div class="pl-card {{ $off ? 'off' : '' }}">
                    <span class="pl-tag">{{ $off ? 'Desativado' : $plan->periodicityLabel() }}</span>
                    <h3>{{ $plan->name }}</h3>
                    @if($plan->description)<p class="desc">{{ $plan->description }}</p>@endif

                    <div class="pl-price"><b>{{ $brl($plan->price) }}</b><span>{{ $per($plan) }}</span></div>

                    <div class="pl-who">
                        @if($alunos->isNotEmpty())
                            <div class="pl-avs">
                                @foreach($alunos->take(4) as $st)
                                    @if($st->profile_photo_url)
                                        <img src="{{ $st->profile_photo_url }}" alt="{{ $st->name }}" title="{{ $st->name }}">
                                    @else
                                        <span title="{{ $st->name }}">{{ $inicial($st->name) }}</span>
                                    @endif
                                @endforeach
                                @if($plan->active_count > 4)<span class="more">+{{ $plan->active_count - 4 }}</span>@endif
                            </div>
                        @endif
                        <p>
                            @if($plan->active_count)
                                <b>{{ $plan->active_count }} {{ $plan->active_count === 1 ? 'aluno em dia' : 'alunos em dia' }}</b>
                            @else
                                <b>Nenhum aluno em dia</b>
                            @endif
                            @if($plan->blocked_count || $plan->inactive_count)
                                <small class="warn">{{ implode(' · ', array_filter([
                                    $plan->blocked_count ? $plan->blocked_count . ' ' . ($plan->blocked_count === 1 ? 'bloqueado' : 'bloqueados') : null,
                                    $plan->inactive_count ? $plan->inactive_count . ' ' . ($plan->inactive_count === 1 ? 'inativo' : 'inativos') : null,
                                ])) }} por falta de pagamento</small>
                            @elseif(! $plan->student_plans_count)
                                <small>Ainda ninguém neste plano</small>
                            @endif
                        </p>
                    </div>

                    <div class="pl-acts">
                        <a href="{{ route('personal.financial.plans.edit', $plan) }}" class="pl-btn">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            Editar
                        </a>
                        <form method="POST" action="{{ route('personal.financial.plans.toggle', $plan) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="pl-btn">{{ $plan->active ? 'Desativar' : 'Reativar' }}</button>
                        </form>
                        @if(! $plan->student_plans_count)
                            <form method="POST" action="{{ route('personal.financial.plans.destroy', $plan) }}" onsubmit="return confirm('Excluir este plano? Não dá para desfazer.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="pl-btn del" title="Excluir plano">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    Excluir
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>
@endsection
