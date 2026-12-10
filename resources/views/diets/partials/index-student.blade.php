{{-- Lista de dietas do aluno (visual claro do app do aluno) --}}
@php use App\Support\StIcon; use App\Support\Nutrition; @endphp
<style>.st-dl { display: flex; align-items: center; justify-content: center; gap: 7px; margin-top: 12px; padding: 10px 14px; border-radius: 12px; border: 1.5px solid var(--st-line); color: var(--st-tx); font-size: 14px; font-weight: 700; text-decoration: none; } .st-dl .st-i { width: 18px; height: 18px; color: var(--st-v); } .st-dl:active { transform: scale(.99); }</style>
<div class="st">
    <div>
        <h1 class="st-h1">Meus Planos Alimentares</h1>
        <div class="st-sub">Toque para ver as refeições do dia</div>
    </div>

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
