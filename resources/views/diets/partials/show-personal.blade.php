{{-- Dieta por dentro, visão do personal (tema claro). Variáveis do DietPlanController@show. --}}
@php
    // "150 kcal" -> 150; "1.200" -> 1200; "12,5" -> 12.5
    $kcal = static function ($value): float {
        if (! preg_match('/\d[\d.,]*/', (string) $value, $m)) return 0.0;
        $n = rtrim($m[0], '.,');
        $n = preg_match('/^\d{1,3}(\.\d{3})+$/', $n) ? str_replace('.', '', $n) : str_replace(',', '.', $n);
        return max(0, (float) $n);
    };
    $fmt = fn ($v) => number_format((int) round($v), 0, ',', '.');

    $meals = $diet->meals;
    $mealKcal = $meals->mapWithKeys(fn ($m) => [$m->id => $m->foods->sum(fn ($f) => $kcal($f->calories))]);
    $dailyKcal = $mealKcal->sum();
    $maxMeal = max(1, $mealKcal->max() ?? 1);
    $foodsCount = $meals->sum(fn ($m) => $m->foods->count());
    $studentName = $diet->student->name ?? 'Aluno';
    $dayTotals = \App\Support\Nutrition::sumMeals($meals);
    $split = \App\Support\Nutrition::split($dayTotals);
    $g = fn ($v) => \App\Support\Nutrition::g($v);
    $weight = (float) str_replace(',', '.', (string) ($diet->anamnesis['weight_kg'] ?? ''));
    $perKg = fn ($v) => $weight > 0 ? number_format($v / $weight, 1, ',', '') . ' g/kg' : null;
    $palette = ['#22d3ee', '#6366f1', '#a855f7', '#f59e0b', '#10b981', '#f43f5e', '#3b82f6', '#84cc16'];
@endphp

<style>
    .ds { padding: 24px 0 48px; display: flex; flex-direction: column; gap: 20px; }
    .ds-back { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: #6b6b80; }
    .ds-back:hover { color: #7c3aed; }
    .ds-hero-top { position: relative; display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 16px; }
    .ds-who { display: flex; align-items: center; gap: 14px; }
    .ds-avatar { width: 54px; height: 54px; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 22px; font-weight: 800; color: #fff; background: var(--apx-grad); box-shadow: 0 0 24px rgba(139, 92, 246, .45); }
    .ds-name { font-size: 26px; font-weight: 800; color: #fff; line-height: 1.15; }
    .ds-plan { margin-top: 4px; font-size: 14px; color: rgba(255, 255, 255, .7); }
    .ds-days { color: #ddd6fe; background: rgba(139, 92, 246, .16); border-color: rgba(139, 92, 246, .35); margin-left: 4px; }
    .ds-goal { display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; font-size: 12px; font-weight: 700; color: #a5f3fc; background: rgba(34, 211, 238, .12); border: 1px solid rgba(34, 211, 238, .3); border-radius: 999px; padding: 4px 10px; }
    .ds-actions { position: relative; display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; }
    .ds-wa { background: #16a34a; color: #fff; box-shadow: 0 8px 22px rgba(22, 163, 74, .35); }
    .ds-wa:hover { background: #15803d; }
    .ds-layout { display: grid; gap: 20px; grid-template-columns: 1fr; }
    @media (min-width: 1100px) { .ds-layout { grid-template-columns: minmax(0, 1fr) 320px; align-items: start; } .ds-side { position: sticky; top: 20px; } }
    .ds-meals { display: flex; flex-direction: column; gap: 14px; }
    .ds-meal { background: #fff; border: 1px solid #ececf3; border-radius: 16px; overflow: hidden; box-shadow: 0 6px 20px rgba(17, 17, 34, .04); }
    .ds-meal-head { display: flex; align-items: center; gap: 12px; padding: 14px 18px; border-bottom: 1px solid #f0f0f5; }
    .ds-num { width: 34px; height: 34px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 800; color: #fff; background: var(--mc); flex-shrink: 0; }
    .ds-meal-name { font-size: 16px; font-weight: 700; color: #0b0b12; }
    .ds-meal-meta { margin-left: auto; display: flex; align-items: center; gap: 8px; }
    .ds-time { display: inline-flex; align-items: center; gap: 5px; font-size: 12.5px; font-weight: 600; color: #55556a; background: #f3f3f8; border-radius: 8px; padding: 4px 9px; }
    .ds-kcal { font-size: 12.5px; font-weight: 700; color: var(--mc); background: color-mix(in srgb, var(--mc) 12%, transparent); border-radius: 8px; padding: 4px 9px; }
    .ds-food { display: grid; grid-template-columns: minmax(0, 1fr) auto auto; align-items: center; gap: 14px; padding: 11px 18px; border-bottom: 1px solid #f5f5f9; }
    .ds-food:last-child { border-bottom: 0; }
    .ds-food-name { font-size: 14.5px; font-weight: 500; color: #0b0b12; }
    .ds-food-obs { margin-top: 2px; font-size: 12.5px; color: #8a8aa0; }
    .ds-qty { font-size: 13px; color: #55556a; white-space: nowrap; }
    .ds-fkcal { min-width: 72px; text-align: right; font-size: 13px; font-weight: 700; color: #33334a; white-space: nowrap; }
    .ds-empty { padding: 16px 18px; font-size: 13.5px; color: #8a8aa0; }
    .ds-sub { margin: 4px 14px 14px; border: 1.5px dashed #a5d8e6; border-radius: 12px; background: #f5fbfd; overflow: hidden; }
    .ds-sub .ds-food { border-bottom-color: #e4f1f5; padding: 9px 14px; }
    .ds-sub .ds-food:last-child { border-bottom: 0; }
    .ds-sub-title { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 6px; padding: 10px 14px 4px; font-size: 13px; font-weight: 800; color: #0e7490; }
    .ds-sub-title span { font-weight: 600; color: #4b6b75; font-size: 12px; }
    .ds-side-card { background: #fff; border: 1px solid #ececf3; border-radius: 16px; padding: 18px; box-shadow: 0 6px 20px rgba(17, 17, 34, .04); }
    .ds-side-title { font-size: 14px; font-weight: 700; color: #0b0b12; margin-bottom: 14px; }
    .ds-bar-row { margin-bottom: 12px; }
    .ds-bar-label { display: flex; justify-content: space-between; font-size: 12.5px; color: #55556a; margin-bottom: 5px; }
    .ds-bar-label b { color: #0b0b12; font-weight: 700; }
    .ds-bar { height: 8px; border-radius: 99px; background: #f0f0f5; overflow: hidden; }
    .ds-bar i { display: block; height: 100%; border-radius: 99px; background: var(--mc); }
    .ds-macros { display: flex; align-items: center; gap: 18px; }
    .ds-donut { width: 104px; height: 104px; border-radius: 50%; flex-shrink: 0; position: relative; }
    .ds-donut::after { content: ""; position: absolute; inset: 16px; border-radius: 50%; background: #fff; }
    .ds-donut span { position: absolute; inset: 0; z-index: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; font-size: 15px; font-weight: 800; color: #0b0b12; }
    .ds-donut small { font-size: 10px; font-weight: 600; color: #8a8aa0; }
    .ds-mrow { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #55556a; margin-bottom: 8px; }
    .ds-mrow i { width: 10px; height: 10px; border-radius: 3px; }
    .ds-mrow b { color: #0b0b12; }
    .ds-fmac { display: block; margin-top: 2px; font-size: 11.5px; color: #8a8aa0; white-space: nowrap; }
    .ds-note { font-size: 13.5px; line-height: 1.55; color: #33334a; white-space: pre-line; }
    .ds-anam { background: #fff; border: 1px solid #ececf3; border-radius: 16px; box-shadow: 0 6px 20px rgba(17, 17, 34, .04); }
    .ds-anam > summary { cursor: pointer; list-style: none; display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 20px; }
    .ds-anam > summary::-webkit-details-marker { display: none; }
    .ds-anam-title { font-size: 16px; font-weight: 700; color: #0b0b12; }
    .ds-anam-sub { margin-top: 2px; font-size: 12.5px; color: #8a8aa0; }
    .ds-anam-toggle { font-size: 12.5px; font-weight: 600; color: #7c3aed; white-space: nowrap; }
    .ds-anam[open] .ds-anam-toggle .is-closed, .ds-anam:not([open]) .ds-anam-toggle .is-open { display: none; }
    .ds-anam-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px 20px; padding: 4px 20px 20px; border-top: 1px solid #f0f0f5; padding-top: 16px; }
    .ds-anam-item dt { font-size: 11.5px; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; color: #8a8aa0; }
    .ds-anam-item dd { margin-top: 3px; font-size: 14px; color: #0b0b12; white-space: pre-line; }
</style>

@php $dsBack = \App\Support\BackUrl::resolve(route('diets.index', [], false), ['/dietas/' . $diet->id]); @endphp
<div class="ds">
    <a href="{{ $dsBack }}" class="ds-back">
        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M15 19l-7-7 7-7"/></svg>
        {{ \App\Support\BackUrl::label($dsBack, '/dietas', 'Voltar para dietas') }}
    </a>

    <div class="apx-hero">
        <div class="ds-hero-top">
            <div class="ds-who">
                <div class="ds-avatar">{{ mb_strtoupper(mb_substr($studentName, 0, 1)) }}</div>
                <div>
                    <span class="apx-eyebrow">Plano alimentar</span>
                    <h1 class="ds-name">{{ $studentName }}</h1>
                    <p class="ds-plan">{{ $diet->name }}</p>
                </div>
            </div>
            <span class="apx-pill {{ $diet->is_active ? 'apx-pill-ativo' : 'apx-pill-inativo' }}">{{ $diet->is_active ? 'Ativa' : 'Inativa' }}</span>
        </div>
        @if($diet->goal)
            <span class="ds-goal">🎯 {{ $diet->goal }}</span>
        @endif
        @if($diet->hasDays())
            <span class="ds-goal ds-days">📅 {{ $diet->daysLabel() }}</span>
        @endif

        @if($canManageDiet ?? false)
            <div class="ds-actions">
                <a href="{{ route('diets.edit', ['diet' => $diet, 'voltar' => $dsBack]) }}" class="apx-btn apx-btn-primary">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    Editar dieta
                </a>
                @if(!empty($dietWhatsappShareUrl))
                    <a href="{{ $dietWhatsappShareUrl }}" target="_blank" rel="noopener noreferrer" class="apx-btn ds-wa">
                        <svg fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.5-3.9-4.7-4.1-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.3 0 .5l-.4.6-.3.4c.1.2.6 1 1.3 1.6.9.8 1.6 1 1.9 1.2.2.1.4.1.5-.1l.7-.9c.2-.2.4-.2.6-.1l1.9.9c.3.1.4.2.5.3.1.2.1.7-.1 1.3z"/></svg>
                        Enviar ao aluno no WhatsApp
                    </a>
                @else
                    <span class="apx-btn apx-btn-ghost" style="opacity:.6;cursor:not-allowed;" title="Cadastre o telefone do aluno para enviar pelo WhatsApp">WhatsApp: aluno sem telefone</span>
                @endif
                @if(!empty($dietPdfDownloadUrl))
                    <a href="{{ $dietPdfDownloadUrl }}" class="apx-btn apx-btn-ghost">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 16v-8m0 8l-3-3m3 3l3-3M5 20h14"/></svg>
                        Baixar PDF
                    </a>
                @endif
                @include('personal.library._save', ['action' => route('personal.library.save-diet', $diet), 'defaultName' => $diet->name, 'type' => 'dieta', 'btnClass' => 'apx-btn apx-btn-ghost'])
                @if($diet->student)
                    <a href="{{ route('diets.create', ['student_id' => $diet->student_id]) }}" class="apx-btn apx-btn-ghost">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2.4" d="M12 5v14m7-7H5"/></svg>
                        Nova dieta para {{ \Illuminate\Support\Str::of($studentName)->explode(' ')->first() }}
                    </a>
                @endif
            </div>
        @endif
    </div>

    <div class="apx-stats">
        <div class="apx-stat">
            <div class="apx-stat-top"><p class="apx-stat-label">Calorias por dia</p><span class="apx-chip c-amber"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.66 17.66A8 8 0 016.34 6.34C7 9 8.5 10 10 10c-1-3 .5-6 3-8 .5 2.5 2 4.5 4 6a8 8 0 01.66 9.66z"/></svg></span></div>
            <p class="apx-stat-value v-amber">{{ $dailyKcal > 0 ? $fmt($dailyKcal) : '—' }}</p>
            <p class="apx-stat-sub">kcal somando os alimentos</p>
        </div>
        <div class="apx-stat">
            <div class="apx-stat-top"><p class="apx-stat-label">Refeições</p><span class="apx-chip c-violet"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></span></div>
            <p class="apx-stat-value v-violet">{{ $meals->count() }}</p>
            <p class="apx-stat-sub">{{ $foodsCount }} {{ $foodsCount === 1 ? 'alimento' : 'alimentos' }} no total</p>
        </div>
        <div class="apx-stat">
            <div class="apx-stat-top"><p class="apx-stat-label">Criada em</p><span class="apx-chip c-cyan"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></span></div>
            <p class="apx-stat-value" style="color:#0891b2;font-size:26px;">{{ $diet->created_at?->format('d/m/Y') }}</p>
            <p class="apx-stat-sub">{{ $diet->created_at?->diffForHumans() }}</p>
        </div>
    </div>

    @if(!empty($dietAnamnesis))
        @php
            $anamJoin = function (string $listKey, string $otherKey) use ($dietAnamnesis): string {
                $items = array_values(array_filter((array) ($dietAnamnesis[$listKey] ?? []), fn ($v) => $v !== 'Outra'));
                $other = trim((string) ($dietAnamnesis[$otherKey] ?? ''));
                if ($other !== '') $items[] = $other;
                return implode(', ', $items);
            };
            $foodStyle = (string) ($dietAnamnesis['food_style'] ?? '');
            if ($foodStyle === 'Outro' && trim((string) ($dietAnamnesis['food_style_other'] ?? '')) !== '') {
                $foodStyle = trim((string) $dietAnamnesis['food_style_other']);
            }
            $anamRows = [
                'Objetivo' => $dietAnamnesis['main_goal'] ?? '',
                'Idade' => ($dietAnamnesis['age'] ?? '') !== '' ? $dietAnamnesis['age'] . ' anos' : '',
                'Sexo' => $dietAnamnesis['sex'] ?? '',
                'Meta de kcal/dia' => ($dietAnamnesis['kcal_day'] ?? '') !== '' ? $dietAnamnesis['kcal_day'] . ' kcal' : '',
                'Peso atual' => ($dietAnamnesis['weight_kg'] ?? '') !== '' ? str_replace('.', ',', $dietAnamnesis['weight_kg']) . ' kg' : '',
                'Altura' => ($dietAnamnesis['height_cm'] ?? '') !== '' ? str_replace('.', ',', $dietAnamnesis['height_cm']) . ' cm' : '',
                'Peso desejado' => ($dietAnamnesis['target_weight_kg'] ?? '') !== '' ? str_replace('.', ',', $dietAnamnesis['target_weight_kg']) . ' kg' : '',
                'Medidas' => $dietAnamnesis['body_measures'] ?? '',
                'Treina hoje' => $dietAnamnesis['trains_now'] ?? '',
                'Nível de treino' => $dietAnamnesis['training_level'] ?? '',
                'Dias de treino por semana' => $dietAnamnesis['training_days_per_week'] ?? '',
                'Duração do treino' => $dietAnamnesis['training_duration'] ?? '',
                'Modalidades' => $anamJoin('training_types', 'training_types_other'),
                'Onde treina' => $dietAnamnesis['training_place'] ?? '',
                'Lesões ou dores' => $dietAnamnesis['injuries'] ?? '',
                'Grávida ou amamentando' => $dietAnamnesis['pregnancy'] ?? '',
                'Rotina fora do treino' => $dietAnamnesis['daily_activity'] ?? '',
                'Acorda às' => $dietAnamnesis['wake_time'] ?? '',
                'Dorme às' => $dietAnamnesis['sleep_time'] ?? '',
                'O que come em um dia normal' => $dietAnamnesis['usual_day_meals'] ?? '',
                'Suplementos' => $dietAnamnesis['supplements'] ?? '',
                'Doenças diagnosticadas' => $anamJoin('diagnosed_conditions', 'diagnosed_conditions_other'),
                'Medicação contínua' => $dietAnamnesis['continuous_medication'] ?? '',
                'Restrições alimentares' => $anamJoin('food_restrictions', 'food_restrictions_other'),
                'Alergias alimentares' => $anamJoin('food_allergies', 'food_allergies_other'),
                'Refeições por dia' => $dietAnamnesis['meals_per_day'] ?? '',
                'Água por dia' => ($dietAnamnesis['water_liters_per_day'] ?? '') !== '' ? str_replace('.', ',', $dietAnamnesis['water_liters_per_day']) . ' L' : '',
                'Come fora' => $dietAnamnesis['eats_out_frequency'] ?? '',
                'Bebida alcoólica' => $dietAnamnesis['alcohol_frequency'] ?? '',
                'Estilo alimentar' => $foodStyle,
                'Não gosta de' => $dietAnamnesis['disliked_foods'] ?? '',
                'Alimentos favoritos' => $dietAnamnesis['favorite_foods'] ?? '',
                'Período de treino' => $dietAnamnesis['training_period'] ?? '',
                'Come antes do treino' => $dietAnamnesis['pre_workout_meal'] ?? '',
                'Come após o treino' => $dietAnamnesis['post_workout_meal'] ?? '',
                'Come por ansiedade/estresse' => $dietAnamnesis['emotional_eating'] ?? '',
                'Histórico com dieta' => $dietAnamnesis['diet_history'] ?? '',
                'Horário com mais fome' => $dietAnamnesis['most_hungry_time'] ?? '',
                'Horário com menos fome' => $dietAnamnesis['least_hungry_time'] ?? '',
                'Observações do aluno' => $dietAnamnesis['extra_notes'] ?? '',
            ];
            $anamRows = array_filter($anamRows, fn ($v) => trim((string) $v) !== '');
        @endphp
        @if(count($anamRows))
            <details class="ds-anam">
                <summary>
                    <div>
                        <p class="ds-anam-title">Anamnese nutricional</p>
                        <p class="ds-anam-sub">Só você vê. O aluno não vê a anamnese no app.</p>
                    </div>
                    <span class="ds-anam-toggle"><span class="is-closed">Ver anamnese</span><span class="is-open">Fechar</span></span>
                </summary>
                <dl class="ds-anam-grid">
                    @foreach($anamRows as $label => $value)
                        <div class="ds-anam-item">
                            <dt>{{ $label }}</dt>
                            <dd>{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </details>
        @endif
    @endif

    <div class="ds-layout">
        <div class="ds-meals">
            @forelse($meals as $meal)
                @php $mc = $palette[$loop->index % count($palette)]; @endphp
                <section class="ds-meal" style="--mc: {{ $mc }};">
                    <div class="ds-meal-head">
                        <span class="ds-num">{{ $loop->iteration }}</span>
                        <h2 class="ds-meal-name">{{ $meal->name }}</h2>
                        <div class="ds-meal-meta">
                            @if($meal->time)
                                <span class="ds-time">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    {{ \Carbon\Carbon::parse($meal->time)->format('H:i') }}
                                </span>
                            @endif
                            @if($mealKcal[$meal->id] > 0)
                                <span class="ds-kcal">{{ $fmt($mealKcal[$meal->id]) }} kcal</span>
                            @endif
                            @php $mt = \App\Support\Nutrition::sumFoods($meal->foods); @endphp
                            @if($mt['has_macros'])
                                <span class="ds-time" title="Proteína · Carboidrato · Gordura">P {{ $g($mt['protein']) }} · C {{ $g($mt['carbs']) }} · G {{ $g($mt['fat']) }}</span>
                            @endif
                        </div>
                    </div>
                    @forelse($meal->foods as $food)
                        <div class="ds-food">
                            <div style="min-width:0;">
                                <p class="ds-food-name">{{ $food->name }}</p>
                                @if(!empty($food->observation))
                                    <p class="ds-food-obs">{{ $food->observation }}</p>
                                @endif
                            </div>
                            <span class="ds-qty">{{ $food->quantity }}@if($food->protein !== null || $food->carbs !== null || $food->fat !== null)<span class="ds-fmac">P {{ $g($food->protein) }} · C {{ $g($food->carbs) }} · G {{ $g($food->fat) }}</span>@endif</span>
                            <span class="ds-fkcal">{{ $kcal($food->calories) > 0 ? $fmt($kcal($food->calories)) . ' kcal' : '—' }}</span>
                        </div>
                    @empty
                        <p class="ds-empty">Sem alimentos nesta refeição.</p>
                    @endforelse
                    @foreach($meal->substitutes() as $subFoods)
                        @php $st = \App\Support\Nutrition::sumFoods($subFoods); @endphp
                        <div class="ds-sub">
                            <p class="ds-sub-title">Substituição{{ $meal->substitutes()->count() > 1 ? ' ' . $loop->iteration : '' }}
                                <span>@if($st['kcal'] > 0){{ $fmt($st['kcal']) }} kcal @endif @if($st['has_macros'])· P {{ $g($st['protein']) }} · C {{ $g($st['carbs']) }} · G {{ $g($st['fat']) }}@endif</span>
                            </p>
                            @foreach($subFoods as $food)
                                <div class="ds-food">
                                    <div style="min-width:0;">
                                        <p class="ds-food-name">{{ $food->name }}</p>
                                        @if(!empty($food->observation))
                                            <p class="ds-food-obs">{{ $food->observation }}</p>
                                        @endif
                                    </div>
                                    <span class="ds-qty">{{ $food->quantity }}@if($food->protein !== null || $food->carbs !== null || $food->fat !== null)<span class="ds-fmac">P {{ $g($food->protein) }} · C {{ $g($food->carbs) }} · G {{ $g($food->fat) }}</span>@endif</span>
                                    <span class="ds-fkcal">{{ $kcal($food->calories) > 0 ? $fmt($kcal($food->calories)) . ' kcal' : '—' }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </section>
            @empty
                <div class="ds-meal"><p class="ds-empty" style="text-align:center;padding:36px;">Esta dieta ainda não tem refeições.</p></div>
            @endforelse
        </div>

        <aside class="ds-side" style="display:flex;flex-direction:column;gap:16px;">
            <div class="ds-side-card">
                <p class="ds-side-title">Macros do dia</p>
                @if($dayTotals['has_macros'])
                    <div class="ds-macros">
                        <div class="ds-donut" style="background: conic-gradient(#f43f5e 0 {{ $split['protein'] }}%, #3b82f6 {{ $split['protein'] }}% {{ $split['protein'] + $split['carbs'] }}%, #10b981 {{ $split['protein'] + $split['carbs'] }}% 100%);">
                            <span>{{ $fmt($dayTotals['kcal']) }}<small>kcal</small></span>
                        </div>
                        <div>
                            <p class="ds-mrow"><i style="background:#f43f5e"></i>Proteína <b>{{ $g($dayTotals['protein']) }}</b> {{ $split['protein'] }}%</p>
                            <p class="ds-mrow"><i style="background:#3b82f6"></i>Carboidrato <b>{{ $g($dayTotals['carbs']) }}</b> {{ $split['carbs'] }}%</p>
                            <p class="ds-mrow"><i style="background:#10b981"></i>Gordura <b>{{ $g($dayTotals['fat']) }}</b> {{ $split['fat'] }}%</p>
                        </div>
                    </div>
                    @if($perKg($dayTotals['protein']))
                        <p class="apx-stat-sub" style="margin-top:10px;">Proteína: <strong style="color:#0b0b12;">{{ $perKg($dayTotals['protein']) }}</strong> · Carbo: {{ $perKg($dayTotals['carbs']) }} · Gordura: {{ $perKg($dayTotals['fat']) }}</p>
                    @endif
                @else
                    <p class="ds-note" style="color:#6b6b80;">Esta dieta foi criada antes dos macros. Clique em <strong>Editar dieta</strong> e use "Calcular kcal e macros que faltam".</p>
                @endif
            </div>
            @if($dailyKcal > 0)
                <div class="ds-side-card">
                    <p class="ds-side-title">Calorias por refeição</p>
                    @foreach($meals as $meal)
                        @php $mc = $palette[$loop->index % count($palette)]; $v = $mealKcal[$meal->id]; @endphp
                        <div class="ds-bar-row" style="--mc: {{ $mc }};">
                            <div class="ds-bar-label"><span>{{ $meal->name }}</span><b>{{ $v > 0 ? $fmt($v) : '—' }}</b></div>
                            <div class="ds-bar"><i style="width: {{ $v > 0 ? max(3, round($v / $maxMeal * 100)) : 0 }}%;"></i></div>
                        </div>
                    @endforeach
                    <p class="apx-stat-sub" style="margin-top:4px;">Total: <strong style="color:#0b0b12;">{{ $fmt($dailyKcal) }} kcal</strong></p>
                </div>
            @endif
            @if(!empty($diet->description))
                <div class="ds-side-card">
                    <p class="ds-side-title">Orientações gerais</p>
                    <p class="ds-note">{{ $diet->description }}</p>
                </div>
            @endif
        </aside>
    </div>
</div>
