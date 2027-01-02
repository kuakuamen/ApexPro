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
    $selectedArray = fn(string $key) => array_filter((array) old("anamnesis.$key", $form[$key] ?? []), 'is_string');

    // O objetivo do cadastro pode ser um texto livre: mantém como opção para não perder.
    $goals = $options['goalOptions'];
    if (is_string($selected('main_goal')) && $selected('main_goal') !== '' && !in_array($selected('main_goal'), $goals, true)) {
        $goals[] = $selected('main_goal');
    }

    // Os valores são gravados sem acento (usados no sistema todo). Aqui só muda o que aparece para o aluno.
    $accents = [
        'Saude geral' => 'Saúde geral', 'Definicao' => 'Definição', 'Hipertensao' => 'Hipertensão', 'Gluten' => 'Glúten',
        'Nao' => 'Não', 'Sem restricao' => 'Sem restrição', 'Cetogenico' => 'Cetogênico', 'Manha' => 'Manhã',
        'As vezes' => 'Às vezes', 'Nao, treino em jejum' => 'Não, treino em jejum', 'Nao costumo' => 'Não costumo',
        'Tentei mas nao consegui manter' => 'Tentei, mas não consegui manter',
    ];
    $show = fn(string $opt) => $accents[$opt] ?? $opt;
@endphp

<div class="max-w-4xl mx-auto px-4 py-8">
    <div class="mb-5"><span class="apx-brand"><i><img src="{{ asset('img/apex-a-branco.svg') }}" alt=""></i><span>Apex<b>Pro</b></span></span></div>
    <div class="bg-white border border-[#e7e6f0] rounded-3xl shadow-[0_12px_32px_-14px_rgba(16,12,40,.18)] overflow-hidden">
        <div class="px-6 py-5 border-b border-[#e7e6f0] bg-white">
            <h1 class="text-2xl font-extrabold tracking-tight">Anamnese Nutricional</h1>
            <p class="text-slate-600 text-sm mt-1">Aluno: <strong>{{ $student->name }}</strong></p>
            <p class="text-slate-500 text-xs mt-1">Preencha este formulário para que {{ $professional->name }} monte seu protocolo com mais precisão. Os campos com <span class="text-rose-600">*</span> são obrigatórios.</p>
        </div>

        <form method="POST" action="{{ request()->fullUrl() }}" class="p-6 space-y-7">
            @csrf

            @if($errors->any())
                <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    <p class="font-semibold">Falta pouco. Confira:</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="space-y-4">
                <h2 class="text-lg font-semibold text-violet-700">Objetivo e corpo</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="f_main_goal" class="text-sm text-slate-600">Objetivo principal <span class="text-rose-600">*</span></label>
                        <select id="f_main_goal" name="anamnesis[main_goal]" required class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($goals as $opt)
                                <option value="{{ $opt }}" {{ $selected('main_goal') === $opt ? 'selected' : '' }}>{{ $show($opt) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="f_age" class="text-sm text-slate-600">Idade</label>
                        <input id="f_age" type="number" min="5" max="110" name="anamnesis[age]" value="{{ $selected('age') }}" placeholder="Ex: 32" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="f_sex" class="text-sm text-slate-600">Sexo</label>
                        <select id="f_sex" name="anamnesis[sex]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['sexOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('sex') === $opt ? 'selected' : '' }}>{{ $show($opt) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="f_weight_kg" class="text-sm text-slate-600">Peso atual (kg) <span class="text-rose-600">*</span></label>
                        <input id="f_weight_kg" type="text" inputmode="decimal" name="anamnesis[weight_kg]" value="{{ $selected('weight_kg') }}" placeholder="Ex: 72,5" required class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="f_height_cm" class="text-sm text-slate-600">Altura (cm) <span class="text-rose-600">*</span></label>
                        <input id="f_height_cm" type="text" inputmode="decimal" name="anamnesis[height_cm]" value="{{ $selected('height_cm') }}" placeholder="Ex: 172" required class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="f_target_weight_kg" class="text-sm text-slate-600">Peso desejado (kg)</label>
                        <input id="f_target_weight_kg" type="text" inputmode="decimal" name="anamnesis[target_weight_kg]" value="{{ $selected('target_weight_kg') }}" placeholder="Ex: 68" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label for="f_body_measures" class="text-sm text-slate-600">Possui medidas? (opcional)</label>
                    <textarea id="f_body_measures" name="anamnesis[body_measures]" rows="3" placeholder="Ex: cintura 84 cm, quadril 98 cm, braço 35 cm" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">{{ $selected('body_measures') }}</textarea>
                    <p class="mt-1 text-xs text-slate-500">Se não souber, deixe em branco. Seu personal pode medir na avaliação.</p>
                </div>
            </section>

            <section class="space-y-4">
                <h2 class="text-lg font-semibold text-violet-700">Treino</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="f_trains_now" class="text-sm text-slate-600">Você treina hoje? <span class="text-rose-600">*</span></label>
                        <select id="f_trains_now" name="anamnesis[trains_now]" required class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['trainsNowOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('trains_now') === $opt ? 'selected' : '' }}>{{ $show($opt) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div data-trained>
                        <label for="f_training_level" class="text-sm text-slate-600">Nível de treino</label>
                        <select id="f_training_level" name="anamnesis[training_level]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['trainingLevelOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('training_level') === $opt ? 'selected' : '' }}>{{ $show($opt) }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Iniciante: menos de 6 meses. Intermediário: de 6 meses a 2 anos. Avançado: mais de 2 anos.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div data-trained>
                        <label for="f_training_days_per_week" class="text-sm text-slate-600">Dias de treino por semana</label>
                        <input id="f_training_days_per_week" type="number" min="0" max="7" name="anamnesis[training_days_per_week]" value="{{ $selected('training_days_per_week') }}" placeholder="Ex: 4" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                    </div>
                    <div data-trained>
                        <label for="f_training_duration" class="text-sm text-slate-600">Duração de cada treino</label>
                        <select id="f_training_duration" name="anamnesis[training_duration]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['trainingDurationOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('training_duration') === $opt ? 'selected' : '' }}>{{ $show($opt) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="f_training_place" class="text-sm text-slate-600">Onde treina ou vai treinar</label>
                        <select id="f_training_place" name="anamnesis[training_place]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['trainingPlaceOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('training_place') === $opt ? 'selected' : '' }}>{{ $show($opt) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div data-trained>
                    <p class="text-sm text-slate-600 mb-2">O que você pratica ou praticava</p>
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-2 text-sm">
                        @foreach($options['trainingTypeOptions'] as $opt)
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" name="anamnesis[training_types][]" value="{{ $opt }}"
                                    {{ in_array($opt, $selectedArray('training_types'), true) ? 'checked' : '' }}>
                                <span>{{ $show($opt) }}</span>
                            </label>
                        @endforeach
                    </div>
                    <input type="text" name="anamnesis[training_types_other]" value="{{ $selected('training_types_other') }}" placeholder="Outra modalidade" class="mt-2 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="text-sm text-slate-600">Período em que treina ou pode treinar</label>
                        <select name="anamnesis[training_period]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['trainingPeriodOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('training_period') === $opt ? 'selected' : '' }}>{{ $show($opt) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div data-trained>
                        <label class="text-sm text-slate-600">Come antes do treino?</label>
                        <select name="anamnesis[pre_workout_meal]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['preWorkoutOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('pre_workout_meal') === $opt ? 'selected' : '' }}>{{ $show($opt) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div data-trained>
                        <label class="text-sm text-slate-600">Come após o treino?</label>
                        <select name="anamnesis[post_workout_meal]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['postWorkoutOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('post_workout_meal') === $opt ? 'selected' : '' }}>{{ $show($opt) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </section>

            <section class="space-y-4">
                <h2 class="text-lg font-semibold text-violet-700">Rotina</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="f_daily_activity" class="text-sm text-slate-600">Como é seu dia fora do treino?</label>
                        <select id="f_daily_activity" name="anamnesis[daily_activity]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['dailyActivityOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('daily_activity') === $opt ? 'selected' : '' }}>{{ $show($opt) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="f_wake_time" class="text-sm text-slate-600">Acorda às</label>
                        <input id="f_wake_time" type="time" name="anamnesis[wake_time]" value="{{ $selected('wake_time') }}" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="f_sleep_time" class="text-sm text-slate-600">Dorme às</label>
                        <input id="f_sleep_time" type="time" name="anamnesis[sleep_time]" value="{{ $selected('sleep_time') }}" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                    </div>
                </div>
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
                                    <span>{{ $show($opt) }}</span>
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
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="f_injuries" class="text-sm text-slate-600">Tem alguma lesão ou dor?</label>
                        <textarea id="f_injuries" name="anamnesis[injuries]" rows="3" placeholder="Ex: dor no joelho direito" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">{{ $selected('injuries') }}</textarea>
                    </div>
                    <div>
                        <label for="f_supplements" class="text-sm text-slate-600">Usa algum suplemento?</label>
                        <textarea id="f_supplements" name="anamnesis[supplements]" rows="3" placeholder="Ex: whey, creatina" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">{{ $selected('supplements') }}</textarea>
                    </div>
                </div>
                <div data-pregnancy class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="f_pregnancy" class="text-sm text-slate-600">Está grávida ou amamentando?</label>
                        <select id="f_pregnancy" name="anamnesis[pregnancy]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['pregnancyOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('pregnancy') === $opt ? 'selected' : '' }}>{{ $show($opt) }}</option>
                            @endforeach
                        </select>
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
                                    <span>{{ $show($opt) }}</span>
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
                                    <span>{{ $show($opt) }}</span>
                                </label>
                            @endforeach
                        </div>
                        <input type="text" name="anamnesis[food_allergies_other]" value="{{ $selected('food_allergies_other') }}" placeholder="Outra alergia" class="mt-2 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                    </div>
                </div>
            </section>

            <section class="space-y-4">
                <h2 class="text-lg font-semibold text-violet-700">Alimentação</h2>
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
                        <label class="text-sm text-slate-600">Come fora com frequência?</label>
                        <select name="anamnesis[eats_out_frequency]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['eatsOutOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('eats_out_frequency') === $opt ? 'selected' : '' }}>{{ $show($opt) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-slate-600">Bebida alcoólica</label>
                        <select name="anamnesis[alcohol_frequency]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['alcoholOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('alcohol_frequency') === $opt ? 'selected' : '' }}>{{ $show($opt) }}</option>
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
                                <option value="{{ $opt }}" {{ $selected('food_style') === $opt ? 'selected' : '' }}>{{ $show($opt) }}</option>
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
                <div>
                    <label for="f_usual_day_meals" class="text-sm text-slate-600">O que você come em um dia normal?</label>
                    <textarea id="f_usual_day_meals" name="anamnesis[usual_day_meals]" rows="4" placeholder="Ex: café da manhã: pão com ovo. Almoço: arroz, feijão e frango..." class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">{{ $selected('usual_day_meals') }}</textarea>
                </div>
            </section>

            <section class="space-y-4">
                <h2 class="text-lg font-semibold text-violet-700">Comportamento</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm text-slate-600">Come por ansiedade/estresse?</label>
                        <select name="anamnesis[emotional_eating]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['emotionalEatingOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('emotional_eating') === $opt ? 'selected' : '' }}>{{ $show($opt) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-slate-600">Histórico com dieta</label>
                        <select name="anamnesis[diet_history]" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">
                            <option value="">Selecione...</option>
                            @foreach($options['dietHistoryOptions'] as $opt)
                                <option value="{{ $opt }}" {{ $selected('diet_history') === $opt ? 'selected' : '' }}>{{ $show($opt) }}</option>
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
                <div>
                    <label for="f_extra_notes" class="text-sm text-slate-600">Quer contar mais alguma coisa?</label>
                    <textarea id="f_extra_notes" name="anamnesis[extra_notes]" rows="3" placeholder="Algo que ajude a montar o seu protocolo" class="mt-1 w-full rounded-lg border border-[#e2e2ea] bg-white px-3 py-2 text-sm">{{ $selected('extra_notes') }}</textarea>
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
<script>
    // Mostra só o que faz sentido para cada resposta. Sem JavaScript, tudo continua visível.
    (function () {
        const field = (name) => document.querySelector('[name="anamnesis[' + name + ']"]');
        const toggle = (el, on) => { if (el) el.style.display = on ? '' : 'none'; };

        const trains = field('trains_now');
        const sex = field('sex');
        const style = field('food_style');
        const refresh = () => {
            document.querySelectorAll('[data-trained]').forEach((el) => toggle(el, trains.value !== @json('Nunca treinei')));
            toggle(document.querySelector('[data-pregnancy]'), sex.value !== 'Masculino');
            toggle(field('food_style_other').closest('div'), style.value === 'Outro');
        };
        [trains, sex, style].forEach((el) => el.addEventListener('change', refresh));
        refresh();

        // "Outra": o campo de texto só aparece com a opção marcada.
        ['diagnosed_conditions', 'food_restrictions', 'food_allergies', 'training_types'].forEach((name) => {
            const box = document.querySelector('[name="anamnesis[' + name + '][]"][value="Outra"]');
            const text = field(name + '_other');
            const sync = () => {
                toggle(text, box.checked);
                if (!box.checked) text.value = '';
            };
            if (text.value.trim() !== '') box.checked = true;
            box.addEventListener('change', sync);
            sync();
        });
    })();
</script>
</body>
</html>
