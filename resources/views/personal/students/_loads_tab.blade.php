{{--
    Aba Cargas do perfil do aluno: escolhe um treino (ou "Todos os exercícios") e vê a evolução das cargas ali mesmo.
    Variáveis: $student, $loadPlans, $loadsByPlan, $loadsAll
--}}
@php
    $back = '/personal/alunos/' . $student->id . '?aba=cargas';
    $countWith = fn ($rows) => $rows->filter(fn ($r) => $r['points']->isNotEmpty())->count();
    $lastOf = fn ($rows) => $rows->map(fn ($r) => $r['last']['date'] ?? null)->filter()->max();
    // Abre no treino com a anotação mais recente (ou no primeiro, se nenhum tiver carga)
    $first = $loadPlans->sortByDesc(fn ($w) => $lastOf($loadsByPlan[$w->id] ?? collect()) ?? '')->first();
    $first = ($first && $lastOf($loadsByPlan[$first->id] ?? collect())) ? $first : $loadPlans->first();
@endphp
<style>
    .slt-h { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
    .slt-h h3 { margin: 0; font-size: 18px; font-weight: 800; color: #0f172a; }
    .slt-h p { margin: 2px 0 0; font-size: 14px; color: #64748b; }
    .slt-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 10px; margin-bottom: 18px; }
    .slt-item { text-align: left; padding: 13px 14px; border-radius: 16px; background: #fff; border: 1.5px solid #e8e8f0; cursor: pointer; font: inherit; color: #0f172a; transition: border-color .15s, box-shadow .15s; }
    .slt-item:hover { border-color: #c4b5fd; }
    .slt-item.on { border-color: #8b5cf6; box-shadow: 0 8px 20px rgba(139,92,246,.16); }
    .slt-item b { display: block; font-size: 14.5px; font-weight: 800; line-height: 1.25; }
    .slt-item span { display: block; margin-top: 4px; font-size: 12.5px; color: #64748b; }
    .slt-tag { display: inline-block; margin-left: 6px; padding: 1px 7px; border-radius: 999px; font-size: 11px; font-weight: 800; vertical-align: 2px; }
    .slt-tag.on { background: #dcfce7; color: #15803d; }
    .slt-tag.off { background: #f1f5f9; color: #64748b; }
    .slt-item.all b { color: #6d28d9; }
    .slt-open { display: inline-flex; align-items: center; gap: 6px; padding: 8px 12px; border-radius: 12px; border: 1px solid #e2e8f0; background: #fff; color: #334155; font-size: 13.5px; font-weight: 700; text-decoration: none; }
    .slt-open:hover { border-color: #c4b5fd; color: #6d28d9; }
    .slt-empty { padding: 26px 20px; border-radius: 18px; background: #fff; border: 1.5px dashed #d9d3fb; text-align: center; color: #64748b; font-size: 14px; }
</style>

@if($loadPlans->isEmpty())
    <div class="slt-empty">{{ explode(' ', trim($student->name))[0] }} ainda não tem treino. Quando tiver, a evolução das cargas aparece aqui.</div>
@else
    <div x-data="{ sel: @js($first->id) }">
        <div class="slt-h">
            <div>
                <h3>Evolução das cargas</h3>
                <p>Escolha o treino para ver a carga de cada exercício ao longo do tempo.</p>
            </div>
            <template x-if="sel !== 'all'">
                <a :href="'/treinos/' + sel + '?aba=cargas&voltar=' + encodeURIComponent(@js($back))" class="slt-open">Abrir o treino →</a>
            </template>
        </div>

        <div class="slt-list">
            @foreach($loadPlans as $w)
                @php $rows = $loadsByPlan[$w->id] ?? collect(); $n = $countWith($rows); $last = $lastOf($rows); @endphp
                <button type="button" class="slt-item" :class="sel === {{ $w->id }} && 'on'" @click="sel = {{ $w->id }}">
                    <b>{{ $w->name }}<span class="slt-tag {{ $w->is_active ? 'on' : 'off' }}" style="display:inline-block;margin-top:0;">{{ $w->is_active ? 'Ativo' : 'Antigo' }}</span></b>
                    <span>{{ $n ? $n . ' ' . ($n === 1 ? 'exercício com carga' : 'exercícios com carga') : 'sem carga anotada' }}@if($last) · última {{ \Carbon\Carbon::parse($last)->format('d/m') }}@endif</span>
                </button>
            @endforeach
            @if($loadPlans->count() > 1)
                <button type="button" class="slt-item all" :class="sel === 'all' && 'on'" @click="sel = 'all'">
                    <b>Todos os exercícios</b>
                    <span>junta o histórico de todos os treinos pelo nome do exercício</span>
                </button>
            @endif
        </div>

        @foreach($loadPlans as $w)
            <template x-if="activeTab === 'loads' && sel === {{ $w->id }}">
                <div x-data="{ tab: 'cargas' }">
                    @include('workouts.partials.loads', ['loads' => $loadsByPlan[$w->id] ?? collect(), 'isStudent' => false])
                </div>
            </template>
        @endforeach
        @if($loadPlans->count() > 1)
            <template x-if="activeTab === 'loads' && sel === 'all'">
                <div x-data="{ tab: 'cargas' }">
                    @include('workouts.partials.loads', ['loads' => $loadsAll, 'isStudent' => false])
                </div>
            </template>
        @endif
    </div>
@endif
