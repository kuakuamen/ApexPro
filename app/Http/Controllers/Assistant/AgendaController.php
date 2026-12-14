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

    /** Cronograma fixo do personal, ordenado de segunda a domingo e por hora. */
    private function fixedSchedule(): array
    {
        return WeeklySlot::with('student:id,name')
            ->where('personal_id', Auth::id())
            ->orderBy('weekday')->orderBy('start_time')
            ->get()
            ->map(fn (WeeklySlot $s) => [
                'id' => $s->id,
                'weekday' => $s->weekday,
                'weekday_label' => WeeklySlot::DAYS[$s->weekday] ?? (string) $s->weekday,
                'start' => $s->time(),
                'end' => $s->endTime(),
                'person' => $s->personLabel(),
                'student_id' => $s->student_id,
                'notes' => $s->notes,
            ])
            ->values()
            ->all();
    }

    /** POST agenda {"type":"avaliacao","starts_at":"2026-12-08 08:00","student_id":12} (ou "person_name") */
    public function store(Request $request): JsonResponse
    {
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
