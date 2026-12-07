<?php

namespace App\Http\Controllers;

use App\Models\AgendaEvent;
use App\Models\User;
use App\Models\WeeklySlot;
use Illuminate\Support\Carbon;
use App\Services\AgendaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Agenda do personal no painel.
 */
class AgendaController extends Controller
{
    public function __construct(private AgendaService $agenda) {}

    public function index()
    {
        /** @var User $user */
        $user = Auth::user();

        $upcoming = $this->agenda->between($user, now()->startOfDay(), now()->addMonths(3), false)
            ->where('status', '!=', 'cancelled')
            ->groupBy(fn (AgendaEvent $e) => $e->starts_at->format('Y-m-d'));

        $students = $user->students()->orderBy('name')->get(['users.id', 'users.name']);

        // Horários fixos da semana + compromissos avulsos desta semana, para a grade
        $slots = WeeklySlot::with('student:id,name')->where('personal_id', $user->id)
            ->orderBy('start_time')->get();
        $weekStart = now()->startOfWeek(Carbon::MONDAY);
        $weekEvents = $this->agenda->between($user, $weekStart->copy(), $weekStart->copy()->endOfWeek(Carbon::SUNDAY), false)
            ->where('status', '!=', 'cancelled');

        return view('personal.agenda.index', [
            'days' => $upcoming,
            'students' => $students,
            'types' => AgendaEvent::TYPES,
            'slots' => $slots,
            'weekStart' => $weekStart,
            'weekEvents' => $weekEvents,
            'view' => request('ver') === 'compromissos' ? 'compromissos' : 'semana',
        ]);
    }

    public function store(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $input = $request->only(['type', 'student_id', 'person_name', 'title', 'notes']);
        $input['starts_at'] = trim($request->input('date') . ' ' . $request->input('time'));
        if (empty($input['student_id'])) {
            unset($input['student_id']);
        }

        $event = $this->agenda->create($user, $input, 'painel');

        if ($request->input('voltar') === 'avaliacoes') {
            return back()->with('success', 'Avaliação marcada para ' . $event->starts_at->format('d/m') . ' às ' . $event->starts_at->format('H:i') . '. Está na agenda.');
        }

        return redirect()->route('personal.agenda.index')->with('success', 'Compromisso anotado na agenda.');
    }

    public function toggleDone(AgendaEvent $event)
    {
        $this->authorizeEvent($event);
        $event->update(['status' => $event->status === 'done' ? 'scheduled' : 'done']);

        return back()->with('success', $event->status === 'done' ? 'Compromisso concluído.' : 'Compromisso reaberto.');
    }

    public function destroy(AgendaEvent $event)
    {
        $this->authorizeEvent($event);
        $event->delete();

        return back()->with('success', 'Compromisso excluído da agenda.');
    }

    // ─── Horários fixos da semana ───────────────────────────────────────────

    /** Um aluno em vários dias no mesmo horário: cria um horário por dia marcado. */
    public function storeSlot(Request $request)
    {
        $data = $this->validateSlot($request);
        $user = Auth::user();

        foreach ($data['weekdays'] as $d) {
            WeeklySlot::create([
                'personal_id' => $user->id,
                'student_id' => $data['student_id'] ?? null,
                'person_name' => empty($data['student_id']) ? $data['person_name'] : null,
                'weekday' => (int) $d,
                'start_time' => $data['time'],
                'duration_min' => $data['duration_min'] ?? 60,
                'notes' => $data['notes'] ?? null,
            ]);
        }

        $n = count($data['weekdays']);

        return redirect()->route('personal.agenda.index')
            ->with('success', $n === 1 ? 'Horário adicionado.' : "{$n} horários adicionados.");
    }

    /** Muda o horário de um dia (e, se pedido, dos outros dias do mesmo aluno no mesmo horário). */
    public function updateSlot(Request $request, WeeklySlot $slot)
    {
        $this->authorizeSlot($slot);
        $data = $request->validate([
            'time' => ['required', 'date_format:H:i'],
            'duration_min' => ['nullable', 'integer', 'min:15', 'max:300'],
            'weekday' => ['required', 'integer', 'between:1,7'],
            'notes' => ['nullable', 'string', 'max:200'],
            'all_days' => ['nullable', 'boolean'],
        ]);

        $group = $request->boolean('all_days') ? $this->sameGroup($slot) : collect([$slot]);
        foreach ($group as $g) {
            $g->update([
                'start_time' => $data['time'],
                'duration_min' => $data['duration_min'] ?? $g->duration_min,
                'notes' => $data['notes'] ?? null,
                'weekday' => $g->is($slot) ? (int) $data['weekday'] : $g->weekday,
            ]);
        }

        return redirect()->route('personal.agenda.index')->with('success', 'Horário atualizado.');
    }

    public function destroySlot(Request $request, WeeklySlot $slot)
    {
        $this->authorizeSlot($slot);
        $group = $request->boolean('all_days') ? $this->sameGroup($slot) : collect([$slot]);
        $n = $group->count();
        $group->each->delete();

        return redirect()->route('personal.agenda.index')
            ->with('success', $n === 1 ? 'Horário removido.' : "{$n} horários removidos.");
    }

    private function validateSlot(Request $request): array
    {
        $data = $request->validate([
            'student_id' => ['nullable', 'integer'],
            'person_name' => ['nullable', 'string', 'max:120', 'required_without:student_id'],
            'weekdays' => ['required', 'array', 'min:1'],
            'weekdays.*' => ['integer', 'between:1,7'],
            'time' => ['required', 'date_format:H:i'],
            'duration_min' => ['nullable', 'integer', 'min:15', 'max:300'],
            'notes' => ['nullable', 'string', 'max:200'],
        ], [
            'weekdays.required' => 'Marque pelo menos um dia da semana.',
            'person_name.required_without' => 'Escolha o aluno ou escreva o nome.',
            'time.date_format' => 'Hora inválida.',
        ]);
        if (! empty($data['student_id'])) {
            abort_unless(Auth::user()->students()->where('users.id', $data['student_id'])->exists(), 403);
        }
        $data['weekdays'] = array_values(array_unique(array_map('intval', $data['weekdays'])));

        return $data;
    }

    /** Os outros dias do mesmo aluno no mesmo horário (o "seg/qua/sex às 07:00"). */
    private function sameGroup(WeeklySlot $slot)
    {
        return WeeklySlot::where('personal_id', $slot->personal_id)
            ->where('start_time', $slot->start_time)
            ->when($slot->student_id, fn ($q) => $q->where('student_id', $slot->student_id),
                fn ($q) => $q->whereNull('student_id')->where('person_name', $slot->person_name))
            ->get();
    }

    private function authorizeSlot(WeeklySlot $slot): void
    {
        abort_unless($slot->personal_id === Auth::id(), 404);
    }

    private function authorizeEvent(AgendaEvent $event): void
    {
        abort_unless($event->personal_id === Auth::id(), 404);
    }
}
