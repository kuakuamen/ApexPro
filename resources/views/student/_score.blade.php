{{-- Início do aluno: "Como foi sua dieta hoje?" (se tem dieta) + atalho do ranking do mês. Parâmetro: $activeDiet --}}
@php
    $scMe = auth()->user();
    $scDiet = $activeDiet ? \App\Support\Ranking::dietAnswerToday($scMe) : null;
    $scRank = \App\Support\Ranking::forStudent($scMe);
    $scPts = \App\Support\Ranking::DIET_POINTS;
@endphp
<style>
    .sc-opts { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; margin-top: 12px; }
    .sc-opt { display: flex; flex-direction: column; align-items: center; gap: 3px; padding: 11px 6px; border-radius: 14px; border: 1.5px solid var(--st-line); background: #fff; font-size: 13px; font-weight: 700; color: #0b0b12; cursor: pointer; }
    .sc-opt span { font-size: 22px; line-height: 1; }
    .sc-opt small { font-size: 11.5px; font-weight: 600; color: #8a8aa0; }
    .sc-opt.on { border-color: var(--st-v); background: var(--st-vbg); }
</style>

@if($activeDiet)
    <div class="st-card">
        <div style="display:flex;align-items:center;gap:10px;">
            <div class="st-ic g">{!! \App\Support\StIcon::svg('salad', 'st-i') !!}</div>
            <div>
                <div class="st-row-title">Como foi sua dieta hoje?</div>
                <div class="st-sub" style="font-size:13px;">{{ $scDiet ? 'Respondido. Dá para trocar até o fim do dia.' : 'Vale pontos no ranking do mês.' }}</div>
            </div>
        </div>
        <form method="POST" action="{{ route('student.diet.checkin') }}" class="sc-opts">
            @csrf
            @foreach([['tudo', '✅'], ['parte', '🙂'], ['nao', '❌']] as [$k, $emo])
                <button type="submit" name="answer" value="{{ $k }}" class="sc-opt {{ $scDiet === $k ? 'on' : '' }}">
                    <span>{{ $emo }}</span>{{ \App\Support\Ranking::DIET_LABELS[$k] }}
                    <small>{{ $scPts[$k] ? '+' . $scPts[$k] . ' pts' : '0 pts' }}</small>
                </button>
            @endforeach
        </form>
    </div>
@endif

@if($scRank['rows']->count() > 1)
    <a href="{{ route('student.ranking') }}" class="st-card st-row">
        <div class="st-ic o">{!! \App\Support\StIcon::svg('trophy', 'st-i') !!}</div>
        <div style="flex:1;min-width:0;">
            <div class="st-row-title">Ranking do mês</div>
            <div class="st-sub" style="font-size:13px;">
                @if($scRank['me'] && $scRank['me']['points'] > 0)
                    Você está em <b>{{ $scRank['me']['position'] }}º</b> com {{ $scRank['me']['points'] }} pontos
                @else
                    Treine e responda a dieta para pontuar
                @endif
            </div>
        </div>
        {!! \App\Support\StIcon::svg('chevron-right', 'st-i') !!}
    </a>
@endif
