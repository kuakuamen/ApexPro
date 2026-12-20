{{-- Lista de dietas do aluno (visual claro do app do aluno) --}}
@php use App\Support\StIcon; use App\Support\Nutrition; @endphp
<style>.st-dl { display: flex; align-items: center; justify-content: center; gap: 7px; margin-top: 12px; padding: 10px 14px; border-radius: 12px; border: 1.5px solid var(--st-line); color: var(--st-tx); font-size: 14px; font-weight: 700; text-decoration: none; } .st-dl .st-i { width: 18px; height: 18px; color: var(--st-v); } .st-dl:active { transform: scale(.99); }</style>
<div class="st">
    <div>
        <h1 class="st-h1">Meus Planos Alimentares</h1>
        <div class="st-sub">Toque para ver as refeições do dia</div>
    </div>

    @if(!empty($week))
        {{-- Dietas por dia da semana: dieta de hoje + a semana --}}
        @php $todayDiet = $week[$today] ?? null; @endphp
        @if($todayDiet)
            @php $tk = (int) round(Nutrition::sumMeals($todayDiet->meals)['kcal']); @endphp
            <a href="{{ route('diets.show', ['diet' => $todayDiet, 'dia' => $today]) }}" class="st-hero" style="display:block;text-decoration:none;background:linear-gradient(135deg,#10b981,#059669);">
                <div class="st-eyebrow" style="color:#d1fae5;">Dieta de hoje · {{ \App\Models\DietPlan::DAYS_LONG[$today] }}</div>
                <div class="st-hero-title">{{ $todayDiet->name }}</div>
                <div class="st-hero-sub" style="color:#d1fae5;">{{ $todayDiet->meals->count() }} {{ $todayDiet->meals->count() === 1 ? 'refeição' : 'refeições' }}@if($tk > 0) · {{ number_format($tk, 0, ',', '.') }} kcal @endif · Toque para ver</div>
            </a>
        @else
            <div class="st-card st-empty">
                <div class="st-row-title">Hoje não tem dieta marcada</div>
                <div class="st-row-sub">Toque em outro dia para ver a dieta dele.</div>
            </div>
        @endif
        @include('diets.partials.week-strip', ['week' => $week, 'selected' => $today, 'today' => $today])
        <div class="st-sub" style="margin-top:4px;">Todas as suas dietas</div>
    @endif

    @forelse($diets as $diet)
        @php $kcal = (int) round(Nutrition::sumMeals($diet->meals)['kcal']); $meals = $diet->meals->count(); @endphp
        <div class="st-card">
        <a href="{{ route('diets.show', $diet) }}" class="st-row">
            <div class="st-ic {{ $diet->is_active ? 'g' : 'n' }}">{!! StIcon::svg('salad') !!}</div>
            <div style="flex:1;min-width:0;">
                <div class="st-row-title">{{ $diet->name }}</div>
                <div class="st-row-sub">
                    {{ $meals }} {{ $meals === 1 ? 'refeição' : 'refeições' }}@if($kcal > 0) · {{ number_format($kcal, 0, ',', '.') }} kcal/dia @endif
                    @if($diet->goal) · {{ $diet->goal }} @endif
                    @if($diet->hasDays())<br><b style="color:#6d28d9;">{{ $diet->daysLabel() }}</b>@endif
                </div>
            </div>
            @if($diet->is_active)<span class="st-pill g">Ativa</span>@else<span class="st-pill n">Antiga</span>@endif
        </a>
        <a href="{{ route('diets.pdf', $diet) }}" class="st-dl">{!! StIcon::svg('download', 'st-i') !!} Baixar dieta em PDF</a>
        </div>
    @empty
        <div class="st-card st-empty">
            <div class="st-ic g">{!! StIcon::svg('salad') !!}</div>
            <div class="st-row-title">Sua dieta está a caminho</div>
            <div class="st-row-sub">Quando seu profissional montar o plano alimentar, ele aparece aqui.</div>
        </div>
    @endforelse
</div>
