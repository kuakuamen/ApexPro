{{-- Dieta vista pelo aluno (visual claro do app do aluno) --}}
@php
    use App\Support\StIcon;
    use App\Support\Nutrition;
    use Carbon\Carbon;

    $total = Nutrition::sumMeals($diet->meals);
    $kcal = (int) round($total['kcal']);
    $split = $total['has_macros'] ? Nutrition::split($total) : null;
    $mealsCount = $diet->meals->count();
    $weight = (float) str_replace(',', '.', (string) ($diet->anamnesis['weight_kg'] ?? ''));
    $perKg = fn ($v) => $weight > 0 ? number_format($v / $weight, 1, ',', '') . ' g/kg' : null;

    // Próxima refeição (pelo horário de agora)
    $nowHm = Carbon::now('America/Sao_Paulo')->format('H:i');
    $nextMealId = $diet->meals->first(fn ($m) => $m->time && Carbon::parse($m->time)->format('H:i') >= $nowHm)?->id;
    $colors = ['g', 'o', 'c', 'p', 'v'];
@endphp

<style>
    .dt-food { display: flex; justify-content: space-between; gap: 12px; padding: 11px 0; border-top: 1px solid var(--st-line); }
    .dt-food:first-child { border-top: 0; }
    .dt-sub { margin-top: 10px; padding: 8px 12px 2px; border: 1.5px dashed #a5d8e6; border-radius: 12px; background: #f5fbfd; }
    .dt-sub-title { font-size: 13px; font-weight: 800; color: #0e7490; }
    .dt-sub-title span { display: block; font-size: 12px; font-weight: 500; color: #4b6b75; margin-top: 2px; }
    .dt-sub .dt-food:first-of-type { border-top: 0; }
    .dt-mcard { margin-top: 14px; background: #fff; border-radius: 16px; padding: 14px 16px; color: #0b0b12; box-shadow: 0 6px 18px rgba(4, 80, 56, .18); }
    .dt-mwrap { display: flex; align-items: center; gap: 18px; }
    .dt-donut { width: 104px; height: 104px; border-radius: 50%; flex-shrink: 0; position: relative; }
    .dt-donut::after { content: ""; position: absolute; inset: 16px; border-radius: 50%; background: #fff; }
    .dt-donut span { position: absolute; inset: 0; z-index: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; font-size: 15px; font-weight: 800; color: #0b0b12; }
    .dt-donut small { font-size: 9.5px; font-weight: 600; color: #8a8aa0; }
    .dt-mrow { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #55556a; margin-bottom: 8px; }
    .dt-mrow i { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }
    .dt-mrow b { color: #0b0b12; }
    .dt-mkg { margin-top: 10px; font-size: 12.5px; color: #6b6b80; }
    .dt-mkg strong { color: #0b0b12; }
    @media (max-width: 420px) { .dt-mcard { padding: 12px; } .dt-mwrap { gap: 12px; } .dt-donut { width: 90px; height: 90px; } .dt-donut::after { inset: 14px; } .dt-donut span { font-size: 14px; } .dt-mrow { font-size: 12.5px; gap: 6px; } }
    .dt-subs { margin-top: 8px; }
    .dt-subs > summary { list-style: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; padding: 8px 2px; font-size: 13px; font-weight: 700; color: #0e7490; -webkit-tap-highlight-color: transparent; }
    .dt-subs > summary::-webkit-details-marker { display: none; }
    .dt-subs > summary svg { width: 14px; height: 14px; transition: transform .15s; }
    .dt-subs[open] > summary svg { transform: rotate(90deg); }
    .dt-subs .when-open, .dt-subs[open] .when-closed { display: none; }
    .dt-subs[open] .when-open { display: inline; }
    .dt-subs .dt-sub:first-of-type { margin-top: 2px; }
</style>

<div class="st">
    <a href="{{ route('diets.index') }}" class="st-back" aria-label="Voltar">{!! StIcon::svg('arrow-left') !!}</a>

    @if(!empty($week) && $weekDay)
        @include('diets.partials.week-strip', ['week' => $week, 'selected' => $weekDay, 'today' => \App\Models\DietPlan::today()])
    @endif

    <div class="st-hero" style="background:linear-gradient(135deg,#10b981,#059669);">
        <div class="st-eyebrow" style="color:#d1fae5;">@if(!empty($week) && $weekDay){{ $weekDay === \App\Models\DietPlan::today() ? 'Dieta de hoje' : 'Dieta de ' . \App\Models\DietPlan::DAYS_LONG[$weekDay] }}@else Plano alimentar @endif</div>
        <div class="st-hero-title">{{ $diet->name }}</div>
        <div class="st-hero-sub" style="color:#d1fae5;">
            {{ $mealsCount }} {{ $mealsCount === 1 ? 'refeição' : 'refeições' }}@if(!$split && $kcal > 0) · {{ number_format($kcal, 0, ',', '.') }} kcal por dia @endif
            @if($diet->goal)<br>Objetivo: {{ $diet->goal }}@endif
        </div>
        @if($split)
            {{-- Macros do dia (mesmo visual da página da dieta do personal), dentro do cartão verde --}}
            <div class="dt-mcard">
                <div class="dt-mwrap">
                    <div class="dt-donut" style="background: conic-gradient(#f43f5e 0 {{ $split['protein'] }}%, #3b82f6 {{ $split['protein'] }}% {{ $split['protein'] + $split['carbs'] }}%, #10b981 {{ $split['protein'] + $split['carbs'] }}% 100%);">
                        <span>{{ number_format($kcal, 0, ',', '.') }}<small>kcal por dia</small></span>
                    </div>
                    <div>
                        <p class="dt-mrow"><i style="background:#f43f5e"></i>Proteína <b>{{ Nutrition::g($total['protein']) }}</b> {{ $split['protein'] }}%</p>
                        <p class="dt-mrow"><i style="background:#3b82f6"></i>Carboidrato <b>{{ Nutrition::g($total['carbs']) }}</b> {{ $split['carbs'] }}%</p>
                        <p class="dt-mrow"><i style="background:#10b981"></i>Gordura <b>{{ Nutrition::g($total['fat']) }}</b> {{ $split['fat'] }}%</p>
                    </div>
                </div>
                @if($perKg($total['protein']))
                    <p class="dt-mkg">Proteína: <strong>{{ $perKg($total['protein']) }}</strong> · Carbo: {{ $perKg($total['carbs']) }} · Gordura: {{ $perKg($total['fat']) }}</p>
                @endif
            </div>
        @endif
    </div>

    @if($diet->description)
        <div class="st-note">{!! StIcon::svg('message', 'st-i') !!}<span>{{ $diet->description }}</span></div>
    @endif

    @forelse($diet->meals as $meal)
        @php $mealKcal = (int) round(Nutrition::sumFoods($meal->foods)['kcal']); $isNext = $meal->id === $nextMealId; @endphp
        <section class="st-card" @if($isNext) style="border:2px solid var(--st-g);" @endif>
            <div class="st-row" style="margin-bottom:6px;">
                <div class="st-ic {{ $colors[$loop->index % count($colors)] }}" style="font-weight:800;font-size:13px;">
                    {{ $meal->time ? Carbon::parse($meal->time)->format('H:i') : $loop->iteration }}
                </div>
                <div style="flex:1;min-width:0;">
                    <div class="st-row-title">{{ $meal->name }}</div>
                    <div class="st-row-sub">{{ $meal->foods->count() }} {{ $meal->foods->count() === 1 ? 'item' : 'itens' }}@if($mealKcal > 0) · {{ number_format($mealKcal, 0, ',', '.') }} kcal @endif</div>
                </div>
                @if($isNext)<span class="st-pill g">Próxima</span>@endif
            </div>
            <div>
                @forelse($meal->foods as $food)
                    <div class="dt-food">
                        <div style="min-width:0;">
                            <div style="font-weight:600;font-size:15px;">{{ $food->name }}</div>
                            @if(!empty($food->observation))
                                <div class="st-mut" style="font-size:13px;margin-top:2px;">{{ $food->observation }}</div>
                            @endif
                        </div>
                        <div style="text-align:right;flex-shrink:0;">
                            @if(!empty($food->quantity))<div style="font-weight:700;font-size:14px;">{{ $food->quantity }}</div>@endif
                            @if(Nutrition::number($food->calories) > 0)<div style="font-size:12px;color:var(--st-g-dk);font-weight:600;">{{ number_format(Nutrition::number($food->calories), 0, ',', '.') }} kcal</div>@endif
                        </div>
                    </div>
                @empty
                    <div class="st-mut" style="font-size:14px;padding:6px 0;">Sem alimentos nesta refeição.</div>
                @endforelse
            </div>
            @php $subsCount = $meal->substitutes()->count(); @endphp
            @if($subsCount)
            {{-- Substituições ficam recolhidas: só abrem ao tocar em "Exibir". --}}
            <details class="dt-subs">
                <summary>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M9 5l7 7-7 7"/></svg>
                    <span class="when-closed">Exibir</span><span class="when-open">Ocultar</span>
                    ({{ $subsCount }} {{ $subsCount === 1 ? 'refeição substituta' : 'refeições substitutas' }})
                </summary>
            @foreach($meal->substitutes() as $subFoods)
                @php $subKcal = (int) round(Nutrition::sumFoods($subFoods)['kcal']); @endphp
                <div class="dt-sub">
                    <div class="dt-sub-title">Substituição{{ $meal->substitutes()->count() > 1 ? ' ' . $loop->iteration : '' }}<span>Pode trocar esta refeição por esta opção @if($subKcal > 0)· {{ number_format($subKcal, 0, ',', '.') }} kcal @endif</span></div>
                    @foreach($subFoods as $food)
                        <div class="dt-food">
                            <div style="min-width:0;">
                                <div style="font-weight:600;font-size:15px;">{{ $food->name }}</div>
                                @if(!empty($food->observation))
                                    <div class="st-mut" style="font-size:13px;margin-top:2px;">{{ $food->observation }}</div>
                                @endif
                            </div>
                            <div style="text-align:right;flex-shrink:0;">
                                @if(!empty($food->quantity))<div style="font-weight:700;font-size:14px;">{{ $food->quantity }}</div>@endif
                                @if(Nutrition::number($food->calories) > 0)<div style="font-size:12px;color:var(--st-g-dk);font-weight:600;">{{ number_format(Nutrition::number($food->calories), 0, ',', '.') }} kcal</div>@endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
            </details>
            @endif
        </section>
    @empty
        <div class="st-card st-empty">
            <div class="st-ic g">{!! StIcon::svg('salad') !!}</div>
            <div class="st-row-title">Nenhuma refeição ainda</div>
            <div class="st-row-sub">Seu profissional ainda está montando este plano.</div>
        </div>
    @endforelse
</div>
