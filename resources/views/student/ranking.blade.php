@extends('layouts.app')

@section('content')
@php
    use App\Support\Ranking;
    use App\Support\StIcon;
    $top = $rows->take(3);
    $medal = [1 => '🥇', 2 => '🥈', 3 => '🥉'];
    $ahead = $me ? $rows->filter(fn ($r) => $r['points'] > $me['points'])->last() : null;
@endphp
<style>
    .rk-me { background: linear-gradient(135deg, #7c3aed, #a855f7); color: #fff; border: 0; }
    .rk-me .st-sub { color: rgba(255,255,255,.85); }
    .rk-pos { font-size: 40px; font-weight: 800; line-height: 1; }
    .rk-pod { display: grid; grid-template-columns: 1fr 1.15fr 1fr; gap: 8px; align-items: end; }
    .rk-p { text-align: center; background: #fff; border: 1px solid var(--st-line); border-radius: 16px; padding: 12px 6px; }
    .rk-p.first { padding-top: 18px; border-color: #fcd34d; background: linear-gradient(180deg, #fffbeb, #fff); }
    .rk-p .m { font-size: 28px; line-height: 1; }
    .rk-p b { display: block; margin-top: 6px; font-size: 13.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .rk-p small { font-size: 12px; color: #6b6b80; font-weight: 700; }
    .rk-row { display: flex; align-items: center; gap: 12px; padding: 11px 0; border-bottom: 1px solid var(--st-line); }
    .rk-row:last-child { border-bottom: 0; }
    .rk-row.me { background: var(--st-vbg); margin: 0 -16px; padding: 11px 16px; border-radius: 12px; }
    .rk-n { width: 28px; font-weight: 800; color: #8a8aa0; text-align: center; }
    .rk-av { width: 34px; height: 34px; border-radius: 50%; background: var(--st-vbg); color: var(--st-v); display: grid; place-items: center; font-weight: 800; font-size: 14px; flex-shrink: 0; }
    .rk-pts { margin-left: auto; font-weight: 800; white-space: nowrap; }
</style>

<div class="st">
    <div>
        <div class="st-h1">Ranking de {{ $month }} 🏆</div>
        <div class="st-sub">Zera todo mês. Treino finalizado vale {{ Ranking::WORKOUT_POINTS }} pontos e a dieta do dia até {{ Ranking::DIET_POINTS['tudo'] }}.</div>
    </div>

    @if($me)
        <div class="st-card rk-me">
            <div style="display:flex;align-items:center;gap:14px;">
                <div class="rk-pos">{{ $me['points'] > 0 ? $me['position'] . 'º' : '–' }}</div>
                <div>
                    <div style="font-size:17px;font-weight:800;">{{ $me['points'] }} pontos</div>
                    <div class="st-sub" style="font-size:13px;">
                        {{ $me['treinos'] }} {{ $me['treinos'] === 1 ? 'treino' : 'treinos' }} · {{ $me['dietas'] }} {{ $me['dietas'] === 1 ? 'dia' : 'dias' }} de dieta
                    </div>
                </div>
            </div>
            <div class="st-sub" style="margin-top:10px;font-size:13.5px;">
                @if($me['points'] === 0)
                    Finalize um treino ou responda a dieta de hoje para entrar no ranking.
                @elseif(! $ahead)
                    Você está na frente! Segue firme para fechar o mês em 1º 💪
                @else
                    Faltam {{ $ahead['points'] - $me['points'] }} pontos para alcançar o {{ $ahead['position'] }}º lugar.
                @endif
            </div>
        </div>
    @endif

    @if($hasDiet)
        <form method="POST" action="{{ route('student.diet.checkin') }}" class="st-card" style="display:flex;align-items:center;gap:8px;">
            @csrf
            <div style="flex:1;min-width:0;">
                <div class="st-row-title">Dieta de hoje</div>
                <div class="st-sub" style="font-size:13px;">{{ $dietToday ? 'Você respondeu: ' . Ranking::DIET_LABELS[$dietToday] : 'Ainda não respondeu' }}</div>
            </div>
            @foreach([['tudo', '✅'], ['parte', '🙂'], ['nao', '❌']] as [$k, $emo])
                <button type="submit" name="answer" value="{{ $k }}" title="{{ Ranking::DIET_LABELS[$k] }}"
                        style="font-size:20px;width:42px;height:42px;flex-shrink:0;border-radius:13px;border:1.5px solid {{ $dietToday === $k ? 'var(--st-v)' : 'var(--st-line)' }};background:{{ $dietToday === $k ? 'var(--st-vbg)' : '#fff' }};cursor:pointer;">{{ $emo }}</button>
            @endforeach
        </form>
    @endif

    @if($rows->where('points', '>', 0)->count() >= 2)
        <div class="rk-pod">
            @foreach([1, 0, 2] as $i)
                @php $r = $top->get($i); @endphp
                @if($r && $r['points'] > 0)
                    <div class="rk-p {{ $i === 0 ? 'first' : '' }}">
                        <div class="m">{{ $medal[$r['position']] ?? $r['position'] . 'º' }}</div>
                        <b>{{ $r['student']->id === $meUser->id ? 'Você' : Ranking::shortName($r['student']) }}</b>
                        <small>{{ $r['points'] }} pts</small>
                    </div>
                @else
                    <div></div>
                @endif
            @endforeach
        </div>
    @endif

    <div class="st-card">
        @forelse($rows as $r)
            @php $isMe = $r['student']->id === $meUser->id; @endphp
            <div class="rk-row {{ $isMe ? 'me' : '' }}">
                <div class="rk-n">{{ $r['points'] > 0 ? $r['position'] . 'º' : '–' }}</div>
                <div class="rk-av">{{ mb_strtoupper(mb_substr($r['student']->name, 0, 1)) }}</div>
                <div style="min-width:0;">
                    <div style="font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $isMe ? 'Você' : Ranking::shortName($r['student']) }}</div>
                    <div class="st-sub" style="font-size:12px;">{{ $r['treinos'] }} {{ $r['treinos'] === 1 ? 'treino' : 'treinos' }} · {{ $r['dietas'] }} {{ $r['dietas'] === 1 ? 'dia' : 'dias' }} de dieta</div>
                </div>
                <div class="rk-pts">{{ $r['points'] }} <span style="font-size:12px;color:#8a8aa0;font-weight:700;">pts</span></div>
            </div>
        @empty
            <div class="st-empty">
                <div class="st-ic o">{!! StIcon::svg('trophy', 'st-i') !!}</div>
                O ranking aparece quando você tiver um personal no ApexPro.
            </div>
        @endforelse
    </div>
</div>
@endsection
