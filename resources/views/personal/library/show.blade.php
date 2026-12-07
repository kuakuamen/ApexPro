@extends('layouts.app')

@section('theme', 'light')

@section('content')
@php
    use App\Support\SetPlan;
    use App\Support\Nutrition;

    $isDiet = $type === 'dieta';
    $restLabel = fn ($v) => SetPlan::restLabel($v);
    $isSec = fn ($e) => ($e['exercise_type'] ?? 'reps') === 'seconds';
    $repsLabel = function ($e) use ($isSec) {
        $r = (string) $e['reps'];
        if ($isSec($e)) return $r . ' s';
        return preg_match('/^[\d\/\-+ ]+(drop)?$/i', $r) ? $r . ' reps' : $r;
    };
@endphp

<style>
    .ls { padding: 24px 0 48px; display: grid; gap: 20px; grid-template-columns: minmax(0, 1fr) 340px; align-items: start; }
    @media (max-width: 1024px) { .ls { grid-template-columns: 1fr; } }
    .ls-back { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; color: #6b6b80; }
    .ls-back:hover { color: #7c3aed; }
    .ls-title { margin-top: 6px; font-size: 26px; font-weight: 800; color: #0b0b12; line-height: 1.2; }
    .ls-desc { margin-top: 8px; font-size: 14px; color: #55556a; line-height: 1.55; }
    .ls-tags { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 12px; }
    .ls-tag { font-size: 12px; font-weight: 700; border-radius: 999px; padding: 4px 10px; color: #6d28d9; background: rgba(139, 92, 246, .10); }
    .ls-facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px; }
    .ls-fact { background: #fff; border: 1px solid #ececf3; border-radius: 14px; padding: 12px 14px; }
    .ls-fact span { display: block; font-size: 11.5px; color: #8a8aa0; }
    .ls-fact b { font-size: 15px; color: #0b0b12; }
    .ls-day { background: #fff; border: 1px solid #ececf3; border-radius: 16px; overflow: hidden; }
    .ls-day-h { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 13px 18px; background: #fafaff; border-bottom: 1px solid #f0f0f5; }
    .ls-day-h b { font-size: 15px; color: #0b0b12; }
    .ls-day-h span { font-size: 12px; color: #8a8aa0; }
    .ls-ex { display: grid; grid-template-columns: 28px minmax(0, 1fr) auto; gap: 12px; align-items: start; padding: 12px 18px; border-top: 1px solid #f4f4f8; }
    .ls-ex:first-child { border-top: 0; }
    .ls-n { width: 26px; height: 26px; border-radius: 8px; background: #f3efff; color: #7c3aed; font-weight: 800; font-size: 12px; display: flex; align-items: center; justify-content: center; }
    .ls-ex-name { font-size: 14.5px; font-weight: 700; color: #0b0b12; }
    .ls-ex-obs { font-size: 12.5px; color: #c2410c; margin-top: 3px; line-height: 1.4; }
    .ls-ex-pills { display: flex; flex-wrap: wrap; gap: 5px; justify-content: flex-end; }
    .ls-pill { font-size: 12px; font-weight: 700; border-radius: 8px; padding: 3px 8px; background: #f3f3f8; color: #33334a; white-space: nowrap; }
    .ls-pill.c { background: #ecfeff; color: #0e7490; }
    .ls-pill.v { background: #f3efff; color: #6d28d9; }
    .ls-food { display: flex; justify-content: space-between; gap: 12px; padding: 10px 18px; border-top: 1px solid #f4f4f8; font-size: 14px; }
    .ls-food:first-child { border-top: 0; }
    .ls-side { position: sticky; top: 20px; }
    .ls-form { background: #fff; border: 1px solid #e9e5ff; border-radius: 18px; padding: 18px; box-shadow: 0 14px 34px rgba(99, 102, 241, .10); display: flex; flex-direction: column; gap: 14px; }
    .ls-form h2 { font-size: 16px; font-weight: 800; color: #0b0b12; }
    .ls-check { display: flex; gap: 10px; align-items: flex-start; font-size: 13px; color: #33334a; line-height: 1.4; }
    .ls-check input { margin-top: 2px; width: 16px; height: 16px; accent-color: #7c3aed; }
    .ls-note { font-size: 12px; color: #8a8aa0; line-height: 1.45; }
</style>

<div class="ls">
    <div style="display:flex;flex-direction:column;gap:18px;min-width:0;">
        <div>
            <a href="{{ route('personal.library.index', $section) }}" class="ls-back">← Biblioteca de {{ $isDiet ? 'dietas' : 'treinos' }}</a>
            <h1 class="ls-title">{{ $item['name'] }}</h1>
            <p class="ls-desc">{{ $item['description'] }}</p>
            <div class="ls-tags">
                @if(!empty($item['own']))<span class="ls-tag" style="background:#0b0b12;color:#fff;">Seu modelo</span>@endif
                @foreach($item['categories'] as $c)<span class="ls-tag">{{ $categories[$c] ?? $c }}</span>@endforeach
            </div>
        </div>

        @if($isDiet)
            <div class="ls-facts">
                <div class="ls-fact"><span>Calorias</span><b>{{ number_format($item['kcal'], 0, ',', '.') }} kcal</b></div>
                <div class="ls-fact"><span>Proteína</span><b>{{ $item['macros']['protein'] }} g</b></div>
                <div class="ls-fact"><span>Carboidrato</span><b>{{ $item['macros']['carbs'] }} g</b></div>
                <div class="ls-fact"><span>Gordura</span><b>{{ $item['macros']['fat'] }} g</b></div>
            </div>
            @foreach($item['meals'] as $meal)
                @php $mk = (int) round(\App\Support\Library\Library::mealKcal($meal['foods'])); @endphp
                <div class="ls-day">
                    <div class="ls-day-h"><b>@if(!empty($meal['time'])){{ $meal['time'] }} · @endif{{ $meal['name'] }}</b><span>{{ $mk }} kcal</span></div>
                    @foreach($meal['foods'] as $f)
                        <div class="ls-food">
                            <div style="min-width:0;">
                                <div style="font-weight:600;color:#0b0b12;">{{ $f['name'] }}</div>
                                @if($f['observation'])<div style="font-size:12.5px;color:#8a8aa0;margin-top:2px;">{{ $f['observation'] }}</div>@endif
                            </div>
                            <div style="text-align:right;flex-shrink:0;">
                                <div style="font-weight:700;color:#33334a;">{{ $f['quantity'] }}</div>
                                @if(($f['protein'] ?? null) !== null || ($f['carbs'] ?? null) !== null || ($f['fat'] ?? null) !== null)<div style="font-size:12px;color:#8a8aa0;">P {{ Nutrition::g($f['protein'] ?? 0) }} · C {{ Nutrition::g($f['carbs'] ?? 0) }} · G {{ Nutrition::g($f['fat'] ?? 0) }}</div>@elseif(!empty($f['calories']))<div style="font-size:12px;color:#8a8aa0;">{{ $f['calories'] }} kcal</div>@endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        @else
            <div class="ls-facts">
                <div class="ls-fact"><span>Nível</span><b>{{ $item['level'] }}</b></div>
                <div class="ls-fact"><span>Frequência</span><b>{{ $item['frequency'] }}</b></div>
                <div class="ls-fact"><span>Objetivo</span><b>{{ $item['goal'] }}</b></div>
            </div>
            @foreach($item['days'] as $day)
                @php $groups = collect($day['exercises'])->pluck('group_key')->filter()->countBy(); @endphp
                <div class="ls-day">
                    <div class="ls-day-h"><b>{{ $day['name'] }}</b><span>{{ count($day['exercises']) }} exercícios</span></div>
                    @foreach($day['exercises'] as $i => $e)
                        <div class="ls-ex">
                            <span class="ls-n">{{ $i + 1 }}</span>
                            <div style="min-width:0;">
                                <div class="ls-ex-name">{{ $e['name'] }}</div>
                                @if($e['observation'])<div class="ls-ex-obs">{{ $e['observation'] }}</div>@endif
                            </div>
                            <div class="ls-ex-pills">
                                <span class="ls-pill">{{ $e['sets'] }}× {{ $repsLabel($e) }}</span>
                                @if(!empty($e['load']))<span class="ls-pill">{{ $e['load'] }}{{ preg_match('/^[\d.,\/ ]+$/', (string) $e['load']) ? ' kg' : '' }}</span>@endif
                                @if($restLabel($e['rest_time']))<span class="ls-pill c">{{ $restLabel($e['rest_time']) }}</span>@endif
                                @if($e['group_key'])<span class="ls-pill v">{{ [2 => 'Bi-set', 3 => 'Tri-set'][$groups[$e['group_key']] ?? 0] ?? 'Circuito' }}</span>@endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        @endif
    </div>

    <aside class="ls-side">
        <form method="POST" action="{{ route('personal.library.apply', [$section, $item['key']]) }}" class="ls-form">
            @csrf
            <h2>Usar para um aluno</h2>
            @if($students->isEmpty())
                <p class="ls-note">Você ainda não tem alunos ativos. <a href="{{ route('personal.students.create') }}" style="color:#7c3aed;font-weight:700;">Cadastrar aluno</a></p>
            @else
                <div>
                    <label class="apx-label" for="lib-student">Aluno</label>
                    <select id="lib-student" name="student_id" class="apx-input" required>
                        <option value="">Escolha o aluno…</option>
                        @foreach($students as $s)
                            <option value="{{ $s->id }}" @selected((int) old('student_id', $preselect) === (int) $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                    @error('student_id')<p class="apx-err" style="color:#e11d48;font-size:12.5px;margin-top:6px;">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="apx-label" for="lib-name">Nome {{ $isDiet ? 'da dieta' : 'do treino' }}</label>
                    <input id="lib-name" name="name" class="apx-input" value="{{ old('name', $item['name']) }}" maxlength="255">
                </div>
                <label class="ls-check">
                    <input type="hidden" name="replace_active" value="0">
                    <input type="checkbox" name="replace_active" value="1" checked>
                    <span>{{ $isDiet ? 'Substituir a dieta atual do aluno (a antiga fica guardada como inativa)' : 'Substituir o treino atual do aluno (o antigo fica guardado como inativo)' }}</span>
                </label>
                <button type="submit" class="apx-btn apx-btn-primary" style="width:100%;justify-content:center;">
                    {{ $isDiet ? 'Criar dieta para o aluno' : 'Criar treino para o aluno' }}
                </button>
                <p class="ls-note">
                    @if($isDiet)
                        É um cardápio-modelo: depois de criar, ajuste as porções ao peso e à rotina do aluno.
                    @else
                        Depois de criar, você pode editar séries, cargas e exercícios no treino do aluno.
                    @endif
                </p>
            @endif
        </form>
        @if(!empty($item['own']))
            <form method="POST" action="{{ route('personal.library.destroy', [$section, $item['key']]) }}" style="margin-top:10px;text-align:center;"
                  onsubmit="return confirm('Excluir este modelo da Biblioteca? Os treinos e dietas já criados para alunos continuam.')">
                @csrf @method('DELETE')
                <button type="submit" style="background:none;border:0;color:#e11d48;font-size:13px;font-weight:700;cursor:pointer;">Excluir este modelo</button>
            </form>
        @endif
    </aside>
</div>
@endsection
