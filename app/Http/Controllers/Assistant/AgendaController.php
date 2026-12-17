<?php

namespace App\Http\Controllers\Assistant;

use App\Http\Controllers\Assistant\Concerns\AssistantHelpers;
use App\Http\Controllers\Controller;
use App\Models\AgendaEvent;
use App\Models\WeeklySlot;
use App\Services\AgendaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Agenda do personal pelo WhatsApp:
 * "Apex, anota uma avaliação física do Pedro terça às 08:00".
 */
class AgendaController extends Controller
{
    use AssistantHelpers;

    public function __construct(private AgendaService $agenda) {}

    /** GET agenda?from=AAAA-MM-DD&to=AAAA-MM-DD (padrão: hoje + 14 dias). Traz "now" para o agente calcular datas. */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to'   => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : now()->startOfDay();
        $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : now()->addDays(14)->endOfDay();

        $events = $this->agenda->between($this->me(), $from, $to);

        return $this->ok([
            'now' => now()->format('Y-m-d H:i'),
            'today_weekday' => ucfirst(now()->locale('pt_BR')->translatedFormat('l')),
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'events' => $events->map->toApi()->values(),
            // Horários fixos da semana (aba "Horários da semana" da Agenda): repetem toda semana.
            'fixed_schedule' => $this->fixedSchedule(),
        ]);
    }

    /**
     * POST agenda/slots/change — muda o cronograma fixo numa tacada só (tudo ou nada):
     * {"remove_ids":[12,13], "add":[{"student_id":5,"weekdays":[3,5],"time":"18:00","duration_min":60}]}
     * Serve para mover ("Maria de ter/qui 15h para qua/sex 18h"), trocar ("tira a Gabi e põe a Fernanda"),
     * só incluir ou só tirar. Em "add" use student_id (aluno cadastrado) ou person_name (sem cadastro).
     */
    public function changeSlots(Request $request): JsonResponse
    {
        $data = $request->validate([
            'remove_ids' => ['nullable', 'array', 'max:50'],
            'remove_ids.*' => ['integer'],
            'add' => ['nullable', 'array', 'max:20'],
            'add.*.student_id' => ['nullable', 'integer'],
            'add.*.person_name' => ['nullable', 'string', 'max:120'],
            'add.*.weekdays' => ['required', 'array', 'min:1', 'max:7'],
            'add.*.weekdays.*' => ['integer', 'between:1,7'],
            'add.*.time' => ['required', 'date_format:H:i'],
            'add.*.duration_min' => ['nullable', 'integer', 'min:15', 'max:300'],
            'add.*.notes' => ['nullable', 'string', 'max:200'],
        ]);

        $removeIds = array_values(array_unique(array_map('intval', $data['remove_ids'] ?? [])));
        $adds = $data['add'] ?? [];

        if (! $removeIds && ! $adds) {
            return $this->fail('nothing_to_change', 'Diga quais horários tirar (remove_ids) e/ou quais incluir (add).');
        }

        $toRemove = WeeklySlot::with('student:id,name')->where('personal_id', Auth::id())->whereIn('id', $removeIds)->get();
        if ($toRemove->count() !== count($removeIds)) {
            return $this->fail('slot_not_found', 'Algum horário fixo não foi encontrado. Consulte GET agenda (fixed_schedule) de novo.', 404, [
                'missing_ids' => array_values(array_diff($removeIds, $toRemove->pluck('id')->all())),
            ]);
        }

        foreach ($adds as $i => $a) {
            if (empty($a['student_id']) && trim((string) ($a['person_name'] ?? '')) === '') {
                return $this->fail('person_required', 'Em add[' . $i . '] informe student_id (aluno cadastrado) ou person_name.');
            }
            if (! empty($a['student_id'])) {
                $this->ownStudent($a['student_id']);
            }
        }

        $removed = $toRemove->map(fn (WeeklySlot $s) => $this->slotApi($s))->values()->all();
        $added = [];
        $skipped = [];

        DB::transaction(function () use ($toRemove, $adds, &$added, &$skipped) {
            $toRemove->each->delete();

            foreach ($adds as $a) {
                $studentId = ! empty($a['student_id']) ? (int) $a['student_id'] : null;
                $name = $studentId ? null : trim((string) $a['person_name']);

                foreach (array_unique(array_map('intval', $a['weekdays'])) as $day) {
                    $exists = WeeklySlot::where('personal_id', Auth::id())
                        ->where('weekday', $day)->whereIn('start_time', [$a['time'], $a['time'] . ':00'])
                        ->when($studentId, fn ($q) => $q->where('student_id', $studentId),
                            fn ($q) => $q->whereNull('student_id')->where('person_name', $name))
                        ->exists();
                    if ($exists) {
                        $skipped[] = ['weekday_label' => WeeklySlot::DAYS[$day], 'start' => $a['time'], 'reason' => 'already_there'];
                        continue;
                    }

                    $slot = WeeklySlot::create([
                        'personal_id' => Auth::id(),
                        'student_id' => $studentId,
                        'person_name' => $name,
                        'weekday' => $day,
                        'start_time' => $a['time'],
                        'duration_min' => $a['duration_min'] ?? 60,
                        'notes' => $a['notes'] ?? null,
                    ]);
                    $added[] = $this->slotApi($slot->load('student:id,name'));
                }
            }
        });

        // Quem mais já está no mesmo dia e hora dos horários novos (só aviso; o personal pode atender em grupo).
        $sameTime = [];
        foreach ($added as $n) {
            $others = WeeklySlot::with('student:id,name')->where('personal_id', Auth::id())
                ->where('weekday', $n['weekday'])->whereIn('start_time', [$n['start'], $n['start'] . ':00'])
                ->where('id', '!=', $n['id'])->get();
            foreach ($others as $o) {
                $sameTime[] = ['weekday_label' => $n['weekday_label'], 'start' => $n['start'], 'person' => $o->personLabel()];
            }
        }

        return $this->ok([
            'removed' => $removed,
            'added' => $added,
            'skipped' => $skipped,
            'same_time_as' => $sameTime,
            'fixed_schedule' => $this->fixedSchedule(),
        ]);
    }

    private function slotApi(WeeklySlot $s): array
    {
        return [
            'id' => $s->id,
            'weekday' => $s->weekday,
            'weekday_label' => WeeklySlot::DAYS[$s->weekday] ?? (string) $s->weekday,
            'start' => $s->time(),
            'end' => $s->endTime(),
            'person' => $s->personLabel(),
            'student_id' => $s->student_id,
            'notes' => $s->notes,
        ];
    }

    /** Cronograma fixo do personal, ordenado de segunda a domingo e por hora. */
    private function fixedSchedule(): array
    {
        return WeeklySlot::with('student:id,name')
            ->where('personal_id', Auth::id())
            ->orderBy('weekday')->orderBy('start_time')
            ->get()
            ->map(fn (WeeklySlot $s) => $this->slotApi($s))
            ->values()
            ->all();
    }

    /** GET agenda/check — os mesmos campos do POST: diz se o compromisso já existe agora. Não grava nada. */
    public function check(Request $request): JsonResponse
    {
        $found = $this->agenda->conflicts($this->me(), $request->all());

        return $this->ok([
            'exists' => $found['exists']?->toApi(),
            'same_time' => $found['same_time']->map->toApi()->values(),
        ]);
    }

    /** POST agenda {"type":"avaliacao","starts_at":"2026-12-08 08:00","student_id":12} (ou "person_name") */
    public function store(Request $request): JsonResponse
    {
        if ($existing = $this->agenda->conflicts($this->me(), $request->all())['exists']) {
            return $this->fail('already_exists', 'Esse compromisso já está na agenda. Nada foi duplicado.', 409, ['event' => $existing->toApi()]);
        }

        $event = $this->agenda->create($this->me(), $request->all(), 'whatsapp');

        return $this->ok([
            'event' => $event->load('student')->toApi(),
            'reminder' => 'O personal recebe um lembrete no WhatsApp 1 hora antes.',
        ], 201);
    }

    /** PATCH agenda/{id} — remarcar ou corrigir (mesmos campos do POST, todos opcionais). */
    public function update(Request $request, int $event): JsonResponse
    {
        $model = $this->ownEvent($event);
        $model = $this->agenda->update($this->me(), $model, $request->all());

        return $this->ok(['event' => $model->toApi()]);
    }

    /** PATCH agenda/{id}/done */
    public function done(int $event): JsonResponse
    {
        $model = $this->ownEvent($event);
        $model->update(['status' => 'done']);

        return $this->ok(['event' => $model->fresh('student')->toApi()]);
    }

    /** DELETE agenda/{id} — desmarca (fica como cancelado, sem lembrete). */
    public function destroy(int $event): JsonResponse
    {
        $model = $this->ownEvent($event);
        $model->update(['status' => 'cancelled']);

        return $this->ok(['event' => $model->fresh('student')->toApi()]);
    }

    private function ownEvent(int $id): AgendaEvent
    {
        $event = AgendaEvent::with('student')->where('id', $id)->where('personal_id', Auth::id())->first();

        if (! $event) {
            abort(response()->json([
                'ok' => false,
                'error' => 'event_not_found',
                'message' => 'Compromisso não encontrado na sua agenda.',
            ], 404));
        }

        return $event;
    }
}
