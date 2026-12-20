<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Plano alimentar - {{ $diet->student->name ?? 'Aluno' }}</title>
<style>
    @page { size: A4; margin: 24px 26px 34px; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #14141c; font-size: 10px; line-height: 1.4; }
    table { border-collapse: collapse; width: 100%; }

    .hero { background: #0b0b14; border-radius: 14px; padding: 18px 20px 16px; color: #fff; }
    .hero td { vertical-align: top; }
    .brand { font-size: 13px; font-weight: bold; color: #22d3ee; letter-spacing: .3px; }
    .brand span { color: #c084fc; }
    .eyebrow { margin-top: 10px; font-size: 8.5px; font-weight: bold; letter-spacing: 1.2px; text-transform: uppercase; color: #a78bfa; }
    .hero h1 { margin: 3px 0 3px; font-size: 20px; line-height: 1.2; color: #fff; }
    .hero .goal { color: #a5f3fc; font-size: 10.5px; }
    .hero .meta { text-align: right; font-size: 9.5px; color: #a5a7c4; line-height: 1.7; }
    .hero .meta b { color: #fff; }
    .bar { height: 4px; margin-top: 14px; }
    .bar td { height: 4px; padding: 0; }

    .kpis { margin-top: 12px; }
    .kpis td { width: 25%; padding: 0 4px; vertical-align: top; }
    .kpis td:first-child { padding-left: 0; } .kpis td:last-child { padding-right: 0; }
    .kpi { border: 1px solid #ececf3; border-radius: 10px; padding: 8px 11px; }
    .kpi .l { font-size: 8px; text-transform: uppercase; letter-spacing: .5px; color: #6b6b80; }
    .kpi .v { font-size: 16px; font-weight: bold; color: #14141c; margin-top: 2px; }
    .kpi .v small { font-size: 9px; color: #6b6b80; font-weight: normal; }

    .note { margin-top: 12px; padding: 9px 12px; border-radius: 10px; background: #f6f5ff; border: 1px solid #e4dcfd; font-size: 9.5px; color: #3b3b4f; }
    .note b { color: #6d28d9; }

    .meal { margin-top: 16px; }
    .meal-head { border-radius: 10px; background: #f6f5ff; border: 1px solid #e4dcfd; padding: 8px 12px; page-break-after: avoid; }
    .meal-head td { vertical-align: middle; }
    .meal-num { width: 26px; height: 26px; border-radius: 8px; color: #fff; font-weight: bold; font-size: 12px; text-align: center; line-height: 1; padding-top: 6px; }
    .meal-name { font-size: 13px; font-weight: bold; color: #14141c; padding-left: 9px; }
    .meal-time { display: inline-block; margin-left: 6px; padding: 2px 8px; border-radius: 20px; background: #fff; border: 1px solid #e4dcfd; color: #6d28d9; font-size: 9px; font-weight: bold; }
    .meal-sub { font-size: 9px; color: #6b6b80; text-align: right; white-space: nowrap; }
    .meal-sub b { color: #14141c; }
    .keep { page-break-inside: avoid; }

    .food { margin-top: 6px; border: 1px solid #ececf3; border-radius: 10px; page-break-inside: avoid; }
    .food.sub { border: 1px dashed #a5d8e6; background: #f5fbfd; }
    .sub-head { margin-top: 10px; font-size: 11px; font-weight: bold; color: #0e7490; page-break-after: avoid; }
    .sub-head span { font-weight: normal; color: #4b6b75; }
    .food td { vertical-align: middle; padding: 7px 10px; }
    .food .ico { width: 46px; padding-right: 0; }
    .food .ico img { width: 30px; height: 30px; }
    .food .ico .ph { width: 30px; height: 30px; border-radius: 8px; background: #f3f3f8; }
    .food-name { font-size: 11.5px; font-weight: bold; color: #14141c; }
    .food-qty { margin-top: 1px; font-size: 9.5px; color: #6b6b80; }
    .food-obs { margin-top: 4px; padding: 4px 8px; border-radius: 7px; background: #fffbeb; border: 1px solid #fde68a; color: #3f3a26; font-size: 9px; }
    .food-obs b { color: #92400e; }
    .mac { width: 196px; }
    .mac td { padding: 0 2px; }
    .m { border-radius: 7px; padding: 4px 2px; text-align: center; }
    .m .l { font-size: 7px; text-transform: uppercase; letter-spacing: .4px; color: #6b6b80; }
    .m .v { font-size: 10px; font-weight: bold; color: #14141c; }
    .m.k { background: #ecfeff; } .m.k .v { color: #0e7490; }
    .m.p { background: #f5f3ff; } .m.p .v { color: #6d28d9; }
    .m.c { background: #fff7ed; } .m.c .v { color: #c2410c; }
    .m.g { background: #f0fdf4; } .m.g .v { color: #15803d; }

    .empty { padding: 12px; color: #8a8aa0; }
    .footer { margin-top: 14px; text-align: center; font-size: 8.5px; color: #8a8aa0; }
</style>
</head>
<body>
@php
    $N = \App\Support\Nutrition::class;
    $meals = $diet->meals->values();
    $total = $N::sumMeals($meals);
    $studentName = $diet->student->name ?? 'Aluno';
    $professionalName = $diet->nutritionist->name ?? '—';
    $palette = ['#8b5cf6', '#06b6d4', '#6366f1', '#10b981', '#f59e0b', '#f43f5e', '#3b82f6', '#84cc16'];
    $num = fn ($v) => $v !== null && $v !== '' && is_numeric(str_replace(',', '.', (string) $v));
    $kcalTxt = fn ($v) => $num($v) ? number_format((float) str_replace(',', '.', (string) $v), 0, ',', '.') : ($v ?: '—');
@endphp

<div class="hero">
    <table>
        <tr>
            <td style="width:62%;">
                @include('pdf._brand', ['owner' => $diet->nutritionist])
                <div class="eyebrow">Plano alimentar</div>
                <h1>{{ $diet->name }}</h1>
                @if($diet->goal)<div class="goal">Objetivo: {{ $diet->goal }}</div>@endif
                @if($diet->hasDays())<div class="goal">Dias da semana: {{ $diet->daysLabel() }}</div>@endif
            </td>
            <td class="meta">
                Aluno: <b>{{ $studentName }}</b><br>
                Profissional: <b>{{ $professionalName }}</b><br>
                @if($diet->start_date || $diet->end_date)
                    Período: <b>{{ $diet->start_date?->format('d/m/Y') ?? '—' }}</b> a <b>{{ $diet->end_date?->format('d/m/Y') ?? 'sem data' }}</b><br>
                @endif
                Gerado em: <b>{{ optional($generatedAt)->format('d/m/Y H:i') }}</b>
            </td>
        </tr>
    </table>
    <table class="bar"><tr><td style="background:#22d3ee;"></td><td style="background:#6366f1;"></td><td style="background:#a855f7;"></td></tr></table>
</div>

<table class="kpis">
    <tr>
        <td><div class="kpi"><div class="l">Refeições</div><div class="v">{{ $meals->count() }}</div></div></td>
        <td><div class="kpi"><div class="l">Calorias por dia</div><div class="v">{{ $total['kcal'] > 0 ? number_format($total['kcal'], 0, ',', '.') : '—' }} <small>kcal</small></div></div></td>
        @if($total['has_macros'])
            <td><div class="kpi"><div class="l">Proteína por dia</div><div class="v" style="color:#6d28d9;">{{ $N::g($total['protein']) }}</div></div></td>
            <td><div class="kpi"><div class="l">Carbo · Gordura</div><div class="v">{{ $N::g($total['carbs']) }} <small>·</small> {{ $N::g($total['fat']) }}</div></div></td>
        @else
            <td><div class="kpi"><div class="l">Alimentos</div><div class="v">{{ $meals->sum(fn ($m) => $m->foods->count()) }}</div></div></td>
            <td><div class="kpi"><div class="l">Situação</div><div class="v" style="color:{{ $diet->is_active ? '#059669' : '#6b6b80' }};">{{ $diet->is_active ? 'Ativo' : 'Inativo' }}</div></div></td>
        @endif
    </tr>
</table>

@if(filled($diet->description))
    <div class="note"><b>Orientações:</b> {!! nl2br(e($diet->description)) !!}</div>
@endif

@forelse($meals as $meal)
    @php
        $foods = $meal->foods->values();
        $mt = $N::sumFoods($foods);
        $mc = $palette[$loop->index % count($palette)];
    @endphp
    <div class="meal">
        <div class="keep">
        <div class="meal-head">
            <table>
                <tr>
                    <td style="width:26px;"><div class="meal-num" style="background:{{ $mc }};">{{ $loop->iteration }}</div></td>
                    <td class="meal-name">{{ $meal->name }}@if($meal->time)<span class="meal-time">{{ \Carbon\Carbon::parse($meal->time)->format('H:i') }}</span>@endif</td>
                    <td class="meal-sub">
                        {{ $foods->count() }} {{ $foods->count() === 1 ? 'alimento' : 'alimentos' }}@if($mt['kcal'] > 0) · <b>{{ number_format($mt['kcal'], 0, ',', '.') }} kcal</b>@endif
                        @if($mt['has_macros'])<br>P {{ $N::g($mt['protein']) }} · C {{ $N::g($mt['carbs']) }} · G {{ $N::g($mt['fat']) }}@endif
                    </td>
                </tr>
            </table>
        </div>
        @if($foods->isEmpty())</div>@endif

        @forelse($foods as $food)
            @php $icon = \App\Support\FoodIcon::dataUri($food->name); @endphp
            <table class="food">
                <tr>
                    <td class="ico">
                        @if($icon)<img src="{{ $icon }}" width="30" height="30" alt="">@else<div class="ph"></div>@endif
                    </td>
                    <td>
                        <div class="food-name">{{ $food->name }}</div>
                        @if($food->quantity)<div class="food-qty">{{ $food->quantity }}</div>@endif
                        @if($food->observation)<div class="food-obs"><b>Obs.:</b> {{ $food->observation }}</div>@endif
                    </td>
                    <td class="mac">
                        <table>
                            <tr>
                                <td><div class="m k"><div class="l">Kcal</div><div class="v">{{ $kcalTxt($food->calories) }}</div></div></td>
                                <td><div class="m p"><div class="l">Prot</div><div class="v">{{ $food->protein !== null ? $N::g($food->protein) : '—' }}</div></div></td>
                                <td><div class="m c"><div class="l">Carb</div><div class="v">{{ $food->carbs !== null ? $N::g($food->carbs) : '—' }}</div></div></td>
                                <td><div class="m g"><div class="l">Gord</div><div class="v">{{ $food->fat !== null ? $N::g($food->fat) : '—' }}</div></div></td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
            @if($loop->first)</div>@endif
        @empty
            <div class="empty">Sem alimentos nesta refeição.</div>
        @endforelse

        @foreach($meal->substitutes() as $subFoods)
            @php $st = $N::sumFoods($subFoods); @endphp
            <div class="sub-head">Substituição{{ $meal->substitutes()->count() > 1 ? ' ' . $loop->iteration : '' }} <span>(pode trocar esta refeição por esta opção)@if($st['kcal'] > 0) · {{ number_format($st['kcal'], 0, ',', '.') }} kcal @endif @if($st['has_macros'])· P {{ $N::g($st['protein']) }} · C {{ $N::g($st['carbs']) }} · G {{ $N::g($st['fat']) }}@endif</span></div>
            @foreach($subFoods as $food)
                @php $icon = \App\Support\FoodIcon::dataUri($food->name); @endphp
                <table class="food sub">
                    <tr>
                        <td class="ico">
                            @if($icon)<img src="{{ $icon }}" width="30" height="30" alt="">@else<div class="ph"></div>@endif
                        </td>
                        <td>
                            <div class="food-name">{{ $food->name }}</div>
                            @if($food->quantity)<div class="food-qty">{{ $food->quantity }}</div>@endif
                            @if($food->observation)<div class="food-obs"><b>Obs.:</b> {{ $food->observation }}</div>@endif
                        </td>
                        <td class="mac">
                            <table>
                                <tr>
                                    <td><div class="m k"><div class="l">Kcal</div><div class="v">{{ $kcalTxt($food->calories) }}</div></div></td>
                                    <td><div class="m p"><div class="l">Prot</div><div class="v">{{ $food->protein !== null ? $N::g($food->protein) : '—' }}</div></div></td>
                                    <td><div class="m c"><div class="l">Carb</div><div class="v">{{ $food->carbs !== null ? $N::g($food->carbs) : '—' }}</div></div></td>
                                    <td><div class="m g"><div class="l">Gord</div><div class="v">{{ $food->fat !== null ? $N::g($food->fat) : '—' }}</div></div></td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            @endforeach
        @endforeach
    </div>
@empty
    <p class="empty">Nenhuma refeição cadastrada.</p>
@endforelse

<div class="footer">Plano alimentar gerado pelo ApexPro em {{ optional($generatedAt)->format('d/m/Y') }} às {{ optional($generatedAt)->format('H:i') }}.</div>
</body>
</html>
