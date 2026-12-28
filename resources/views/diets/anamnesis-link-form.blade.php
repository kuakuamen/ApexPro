<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anamnese Nutricional</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Montserrat', system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
        .apx-bar { height: 5px; background: linear-gradient(90deg, #22d3ee, #6366f1 50%, #a855f7); }
        .apx-brand { display: inline-flex; align-items: center; gap: 9px; font-weight: 800; font-size: 18px; letter-spacing: -.02em; color: #0b0b12; }
        .apx-brand i { width: 30px; height: 30px; border-radius: 9px; background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7); display: grid; place-items: center; }
        .apx-brand i img { width: 64%; height: 64%; }
        .apx-brand b { background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .apx-btn { background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7); color: #fff; border-radius: 999px; box-shadow: 0 12px 30px -10px rgba(99,102,241,.65); }
        input[type=checkbox] { accent-color: #7c3aed; width: 16px; height: 16px; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #8b5cf6 !important; box-shadow: 0 0 0 4px rgba(139,92,246,.12); }
    </style>
    <link rel="stylesheet" href="{{ asset('css/ano-novo.css') }}?v=1">{{-- enfeite de Ano Novo na logo --}}
</head>
<body class="bg-[#f6f6fb] text-[#0b0b12] min-h-screen">
<div class="apx-bar"></div>
@php
    $form = old('anamnesis', $anamnesis ?? []);
    $selected = fn(string $key) => old("anamnesis.$key", $form[$key] ?? '');
    $selectedArray = fn(string $key) => old("anamnesis.$key", $form[$key] ?? []);
@endphp

<div class="max-w-4xl mx-auto px-4 py-8">
    <div class="mb-5"><span class="apx-brand"><i><img src="{{ asset('img/apex-a-branco.svg') }}" alt=""></i><span>Apex<b>Pro</b></span></span></div>
    <div class="bg-white border border-[#e7e6f0] rounded-3xl shadow-[0_12px_32px_-14px_rgba(16,12,40,.18)] overflow-hidden">
        <div class="px-6 py-5 border-b border-[#e7e6f0] bg-white">
            <h1 class="text-2xl font-extrabold tracking-tight">Anamnese Nutricional</h1>
            <p class="text-slate-600 text-sm mt-1">Aluno: <strong>{{ $student->name }}</strong></p>
            <p class="text-slate-500 text-xs mt-1">Preencha este formulário para que {{ $professional->name }} monte seu plano alimentar com mais precisão.</p>
        </div>

        <form method="POST" action="{{ request()->fullUrl() }}" class="p-6 space-y-7">
            @csrf

            @if($errors->any())
                <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    Corrija os campos obrigatórios e tente novamente.
                </div>
            @endif

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-violet-700">Objetivo e corpo</h2>
                <div class="rounded-lg border border-violet-200 bg-violet-50 px-4 py-3 text-sm text-violet-900">
                    Esses dados já são puxados automaticamente do cadastro e histórico do aluno.
                </div>

                <input type="hidden" name="anamnesis[main_goal]" value="{{ $selected('main_goal') }}">
                <input type="hidden" name="anamnesis[weight_kg]" value="{{ $selected('weight_kg') }}">
                <input type="hidden" name="anamnesis[height_cm]" value="{{ $selected('height_cm') }}">
                <input type="hidden" name="anamnesis[target_weight_kg]" value="{{ $selected('target_weight_kg') }}">
            </section>

            <section class="space-y-4">
                <h2 class="text-lg font-semibold text-violet-700">Saúde</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <p class="text-sm text-slate-600 mb-2">Doença diagnosticada</p>
                        <div class="grid grid-cols-2 gap-2 text-sm">
                            @foreach($options['diseaseOptions'] as $opt)
                                <label class="inline-flex items-center gap-2">
                                    <input type="checkbox" name="anamnesis[diagnosed_conditions][]" value="{{ $opt }}"
                                        {{ in_array($opt, $selectedArray('diagnosed_conditions'), true) ? 'checked' : '' }}>
                                    <span>{{ $opt }}</span>
                                </label>
                            @endforeach
                        </div>
                        <input type="text" name="anamnesis[diagnosed_conditions_other]" value="{{ $selected('diagnosed_conditions_other') }}" placeholder="Outra doença" class="mt-2 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="text-sm text-slate-600">Medicamento contínuo</label>
                        <textarea name="anamnesis[continuous_medication]" rows="5" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">{{ $selected('continuous_medication') }}</textarea>
                    </div>
                </div>
            </section>

            <section class="space-y-4">
                <h2 class="text-lg font-semibold text-violet-700">Restrições e alergias</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <p class="text-sm text-slate-600 mb-2">Restrição/intolerância</p>
                        <div class="grid grid-cols-2 gap-2 text-sm">
                            @foreach($options['restrictionOptions'] as $opt)
                                <label class="inline-flex items-center gap-2">
                                    <input type="checkbox" name="anamnesis[food_restrictions][]" value="{{ $opt }}"
                                        {{ in_array($opt, $selectedArray('food_restrictions'), true) ? 'checked' : '' }}>
                                    <span>{{ $opt }}</span>
                                </label>
                            @endforeach
                        </div>
                        <input type="text" name="anamnesis[food_restrictions_other]" value="{{ $selected('food_restrictions_other') }}" placeholder="Outra restrição" class="mt-2 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <p class="text-sm text-slate-600 mb-2">Alergia alimentar</p>
                        <div class="grid grid-cols-2 gap-2 text-sm">
                            @foreach($options['allergyOptions'] as $opt)
                                <label class="inline-flex items-center gap-2">
                                    <input type="checkbox" name="anamnesis[food_allergies][]" value="{{ $opt }}"
                                        {{ in_array($opt, $selectedArray('food_allergies'), true) ? 'checked' : '' }}>
                                    <span>{{ $opt }}</span>
                                </label>
                            @endforeach
                        </div>
                        <input type="text" name="anamnesis[food_allergies_other]" value="{{ $selected('food_allergies_other') }}" placeholder="Outra alergia" class="mt-2 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                    </div>
                </div>
            </section>

            <section class="space-y-4">
                <h2 class="text-lg font-semibold text-violet-700">Alimentação e rotina</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="text-sm text-slate-600">Refeições por dia</label>
                        <input type="number" name="anamnesis[meals_per_day]" value="{{ $selected('meals_per_day') }}" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="text-sm text-slate-600">Água por dia (L)</label>
                        <input type="number" step="0.1" name="anamnesis[water_liters_per_day]" value="{{ $selected('water_liters_per_day') }}" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="text-sm text-slate-600">Kcal/dia (opcional)</label>
                        <input type="number" name="anamnesis[kcal_day]" value="{{ $selected('kcal_day') }}" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm text-slate-600">Come fora com frequencia?</label>
                        <select name="anamnesis[eats_out_frequency]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['eatsOutOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('eats_out_frequency') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-slate-600">Bebida alcoólica</label>
                        <select name="anamnesis[alcohol_frequency]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['alcoholOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('alcohol_frequency') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm text-slate-600">Estilo alimentar</label>
                        <select name="anamnesis[food_style]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['foodStyleOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('food_style') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-slate-600">Outro estilo (se houver)</label>
                        <input type="text" name="anamnesis[food_style_other]" value="{{ $selected('food_style_other') }}" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm" placeholder="Descreva aqui">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm text-slate-600">Alimentos que não consegue comer</label>
                        <textarea name="anamnesis[disliked_foods]" rows="3" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">{{ $selected('disliked_foods') }}</textarea>
                    </div>
                    <div>
                        <label class="text-sm text-slate-600">Alimentos favoritos</label>
                        <textarea name="anamnesis[favorite_foods]" rows="3" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">{{ $selected('favorite_foods') }}</textarea>
                    </div>
                </div>
            </section>

            <section class="space-y-4">
                <h2 class="text-lg font-semibold text-violet-700">Treino e comportamento</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="text-sm text-slate-600">Período de treino</label>
                        <select name="anamnesis[training_period]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['trainingPeriodOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('training_period') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-slate-600">Come antes do treino?</label>
                        <select name="anamnesis[pre_workout_meal]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['preWorkoutOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('pre_workout_meal') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-slate-600">Come após o treino?</label>
                        <select name="anamnesis[post_workout_meal]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['postWorkoutOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('post_workout_meal') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm text-slate-600">Come por ansiedade/estresse?</label>
                        <select name="anamnesis[emotional_eating]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['emotionalEatingOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('emotional_eating') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-slate-600">Histórico com dieta</label>
                        <select name="anamnesis[diet_history]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['dietHistoryOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('diet_history') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm text-slate-600">Horário com mais fome</label>
                        <input type="time" name="anamnesis[most_hungry_time]" value="{{ $selected('most_hungry_time') }}" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="text-sm text-slate-600">Horário com menos fome</label>
                        <input type="time" name="anamnesis[least_hungry_time]" value="{{ $selected('least_hungry_time') }}" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 apx-btn px-7 py-3.5 text-sm font-bold">
                    Enviar respostas
                </button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
