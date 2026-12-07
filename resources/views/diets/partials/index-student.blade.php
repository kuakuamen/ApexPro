{{-- Lista de dietas do aluno (visual claro do app do aluno) --}}
@php use App\Support\StIcon; use App\Support\Nutrition; @endphp
<div class="st">
    <div>
        <h1 class="st-h1">Meus Planos Alimentares</h1>
        <div class="st-sub">Toque para ver as refeições do dia</div>
    </div>

    @forelse($diets as $diet)
        @php $kcal = (int) round(Nutrition::sumMeals($diet->meals)['kcal']); $meals = $diet->meals->count(); @endphp
        <a href="{{ route('diets.show', $diet) }}" class="st-card st-row">
            <div class="st-ic {{ $diet->is_active ? 'g' : 'n' }}">{!! StIcon::svg('salad') !!}</div>
            <div style="flex:1;min-width:0;">
                <div class="st-row-title">{{ $diet->name }}</div>
                <div class="st-row-sub">
                    {{ $meals }} {{ $meals === 1 ? 'refeição' : 'refeições' }}@if($kcal > 0) · {{ number_format($kcal, 0, ',', '.') }} kcal/dia @endif
                    @if($diet->goal) · {{ $diet->goal }} @endif
                </div>
            </div>
            @if($diet->is_active)<span class="st-pill g">Ativa</span>@else<span class="st-pill n">Antiga</span>@endif
        </a>
    @empty
        <div class="st-card st-empty">
            <div class="st-ic g">{!! StIcon::svg('salad') !!}</div>
            <div class="st-row-title">Sua dieta está a caminho</div>
            <div class="st-row-sub">Quando seu profissional montar o plano alimentar, ele aparece aqui.</div>
        </div>
    @endforelse
</div>
