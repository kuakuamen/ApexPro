{{-- Dieta vista pelo aluno (visual claro do app do aluno) --}}
@php
    use App\Support\StIcon;
    use App\Support\Nutrition;
    use Carbon\Carbon;

    $total = Nutrition::sumMeals($diet->meals);
    $kcal = (int) round($total['kcal']);
    $split = $total['has_macros'] ? Nutrition::split($total) : null;
    $mealsCount = $diet->meals->count();

    // Próxima refeição (pelo horário de agora)
    $nowHm = Carbon::now('America/Sao_Paulo')->format('H:i');
    $nextMealId = $diet->meals->first(fn ($m) => $m->time && Carbon::parse($m->time)->format('H:i') >= $nowHm)?->id;
    $colors = ['g', 'o', 'c', 'p', 'v'];
@endphp

<style>
    .dt-food { display: flex; justify-content: space-between; gap: 12px; padding: 11px 0; border-top: 1px solid var(--st-line); }
    .dt-food:first-child { border-top: 0; }
    .dt-macros { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 12px; }
    .dt-macros div { background: rgba(255, 255, 255, .16); border-radius: 12px; padding: 8px; text-align: center; }
    .dt-macros b { display: block; font-size: 16px; }
    .dt-macros span { font-size: 11px; opacity: .85; }
    .dt-sub { margin-top: 10px; padding: 8px 12px 2px; border: 1.5px dashed #a5d8e6; border-radius: 12px; background: #f5fbfd; }
    .dt-sub-title { font-size: 13px; font-weight: 800; color: #0e7490; }
    .dt-sub-title span { display: block; font-size: 12px; font-weight: 500; color: #4b6b75; margin-top: 2px; }
    .dt-sub .dt-food:first-of-type { border-top: 0; }
</style>

<div class="st">
    <a href="{{ route('diets.index') }}" class="st-back" aria-label="Voltar">{!! StIcon::svg('arrow-left') !!}</a>

    <div class="st-hero" style="background:linear-gradient(135deg,#10b981,#059669);">
        <div class="st-eyebrow" style="color:#d1fae5;">Plano alimentar</div>
        <div class="st-hero-title">{{ $diet->name }}</div>
        <div class="st-hero-sub" style="color:#d1fae5;">
            {{ $mealsCount }} {{ $mealsCount === 1 ? 'refeição' : 'refeições' }}@if($kcal > 0) · {{ number_format($kcal, 0, ',', '.') }} kcal por dia @endif
            @if($diet->goal)<br>Objetivo: {{ $diet->goal }}@endif
        </div>
        @if($split)
            <div class="dt-macros">
                <div><b>{{ Nutrition::g($total['protein']) }}</b><span>proteína</span></div>
                <div><b>{{ Nutrition::g($total['carbs']) }}</b><span>carboidrato</span></div>
                <div><b>{{ Nutrition::g($total['fat']) }}</b><span>gordura</span></div>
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
        </section>
    @empty
        <div class="st-card st-empty">
            <div class="st-ic g">{!! StIcon::svg('salad') !!}</div>
            <div class="st-row-title">Nenhuma refeição ainda</div>
            <div class="st-row-sub">Seu profissional ainda está montando este plano.</div>
        </div>
    @endforelse
</div>
