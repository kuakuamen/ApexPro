<?php

namespace App\Services;

use App\Models\AgendaEvent;
use App\Models\ProfessionalStudent;
use App\Models\User;
use App\Support\BrazilPhone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Regras da agenda do personal, usadas pelo painel e pelo assessor do WhatsApp.
 */
class AgendaService
{
    /** Minutos antes do compromisso em que o lembrete sai. */
    public const REMINDER_MINUTES = 60;

    /**
     * Valida e normaliza os dados (starts_at no formato "AAAA-MM-DD HH:MM").
     *
     * @throws ValidationException
     */
    public function validate(User $personal, array $input, bool $creating = true): array
    {
        $req = $creating ? 'required' : 'sometimes';

        $data = Validator::make($input, [
            'type'        => [$req, 'in:' . implode(',', array_keys(AgendaEvent::TYPES))],
            'starts_at'   => [$req, 'date_format:Y-m-d H:i'],
            'student_id'  => ['nullable', 'integer'],
            'person_name' => ['nullable', 'string', 'max:120'],
            'title'       => ['nullable', 'string', 'max:160'],
            'notes'       => ['nullable', 'string', 'max:500'],
        ], [
            'starts_at.required'    => 'Informe a data e a hora.',
            'starts_at.date_format' => 'Data e hora inválidas (use AAAA-MM-DD HH:MM).',
            'type.in'               => 'Tipo de compromisso inválido.',
        ])->validate();

        if (isset($data['starts_at'])) {
            $when = Carbon::createFromFormat('Y-m-d H:i', $data['starts_at'], config('app.timezone'));
            if ($when->lt(now()->subMinutes(5))) {
                throw ValidationException::withMessages(['starts_at' => 'Essa data e hora já passaram.']);
            }
            $data['starts_at'] = $when;
        }

        if (! empty($data['student_id'])) {
            $belongs = ProfessionalStudent::where('professional_id', $personal->id)
                ->where('student_id', (int) $data['student_id'])->exists();
            if (! $belongs) {
                throw ValidationException::withMessages(['student_id' => 'Aluno não encontrado entre os seus alunos.']);
            }
            $data['person_name'] = null;
        }

        foreach (['person_name', 'title', 'notes'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = trim((string) $data[$field]) ?: null;
            }
        }

        return $data;
    }

    /**
     * O que já está marcado na mesma data e hora, lido do banco neste momento.
     * "exists" é o mesmo compromisso (mesmo tipo e mesma pessoa); "same_time" são os outros do horário.
     *
     * @return array{exists: ?AgendaEvent, same_time: Collection}
     *
     * @throws ValidationException
     */
    public function conflicts(User $personal, array $input): array
    {
        $data = $this->validate($personal, $input);
        $key = fn (?string $s) => Str::lower(Str::ascii(trim((string) $s)));
        $person = $key($data['person_name'] ?? null);
        $title = $key($data['title'] ?? null);

        $same = AgendaEvent::with('student')->scheduled()
            ->where('personal_id', $personal->id)
            ->whereBetween('starts_at', [$data['starts_at']->copy()->startOfMinute(), $data['starts_at']->copy()->endOfMinute()])
            ->get();

        $exists = $same->first(fn (AgendaEvent $e) => $e->type === $data['type'] && match (true) {
            ! empty($data['student_id']) => (int) $e->student_id === (int) $data['student_id'],
            $person !== '' => $key($e->personLabel()) === $person,
            default => $e->personLabel() === null && $key($e->title) === ($title ?: $key(AgendaEvent::defaultTitle($data['type'], null))),
        });

        return ['exists' => $exists, 'same_time' => $same->reject(fn (AgendaEvent $e) => $e->is($exists))->values()];
    }

    public function create(User $personal, array $input, string $source = 'painel'): AgendaEvent
    {
        $data = $this->validate($personal, $input);
        $person = ! empty($data['student_id'])
            ? User::find($data['student_id'])?->name
            : ($data['person_name'] ?? null);

        return AgendaEvent::create([
            'personal_id' => $personal->id,
            'student_id'  => $data['student_id'] ?? null,
            'person_name' => $data['person_name'] ?? null,
            'type'        => $data['type'],
            'title'       => $data['title'] ?? AgendaEvent::defaultTitle($data['type'], $person),
            'starts_at'   => $data['starts_at'],
            'notes'       => $data['notes'] ?? null,
            'status'      => 'scheduled',
            'source'      => $source,
        ]);
    }

    public function update(User $personal, AgendaEvent $event, array $input): AgendaEvent
    {
        $data = $this->validate($personal, $input, false);

        if (isset($data['starts_at']) && ! $data['starts_at']->equalTo($event->starts_at)) {
            $data['reminder_sent_at'] = null; // remarcou: novo lembrete
        }

        $event->fill($data);
        if (array_key_exists('student_id', $data) || array_key_exists('person_name', $data) || array_key_exists('type', $data)) {
            if (! array_key_exists('title', $data) || $data['title'] === null) {
                $event->title = AgendaEvent::defaultTitle($event->type, $event->student_id ? User::find($event->student_id)?->name : $event->person_name);
            }
        }
        $event->save();

        return $event->fresh(['student', 'personal']);
    }

    /** Compromissos do personal num intervalo (padrão: hoje até daqui 14 dias). */
    public function between(User $personal, Carbon $from, Carbon $to, bool $onlyScheduled = true): Collection
    {
        return AgendaEvent::with('student')
            ->where('personal_id', $personal->id)
            ->when($onlyScheduled, fn ($q) => $q->where('status', 'scheduled'))
            ->whereBetween('starts_at', [$from, $to])
            ->orderBy('starts_at')
            ->get();
    }

    /**
     * Lembretes que devem sair agora: compromisso marcado para daqui a até 60 minutos,
     * ainda sem lembrete, de personal ativo com assinatura válida e telefone cadastrado.
     * Compromissos criados nos últimos 5 minutos não geram lembrete (o personal acabou de marcar).
     */
    public function dueReminders(): Collection
    {
        return AgendaEvent::with(['personal.professionalSubscription', 'student'])
            ->where('status', 'scheduled')
            ->whereNull('reminder_sent_at')
            ->where('starts_at', '>', now())
            ->where('starts_at', '<=', now()->addMinutes(self::REMINDER_MINUTES))
            ->where('created_at', '<=', now()->subMinutes(5))
            ->orderBy('starts_at')
            ->get()
            ->filter(fn (AgendaEvent $e) => $e->personal
                && $e->personal->is_active
                && $e->personal->hasActiveSubscription()
                && BrazilPhone::whatsapp($e->personal->phone) !== null)
            ->values();
    }
}
