<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Compromisso da agenda do personal.
 *
 * @property Carbon $starts_at
 * @property Carbon|null $reminder_sent_at
 */
class AgendaEvent extends Model
{
    public const TYPES = [
        'avaliacao' => 'Avaliação física',
        'aula'      => 'Aula',
        'reposicao' => 'Reposição de aula',
        'consulta'  => 'Consultoria',
        'outro'     => 'Compromisso',
    ];

    protected $fillable = [
        'personal_id', 'student_id', 'person_name', 'type', 'title', 'starts_at',
        'notes', 'status', 'source', 'reminder_sent_at',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'reminder_sent_at' => 'datetime',
    ];

    public function personal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'personal_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function scopeScheduled(Builder $q): Builder
    {
        return $q->where('status', 'scheduled');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? self::TYPES['outro'];
    }

    /** Nome de quem participa: aluno cadastrado ou nome livre. */
    public function personLabel(): ?string
    {
        return $this->student?->name ?? $this->person_name;
    }

    /** Título padrão quando o personal não escreve um: "Avaliação física · Pedro". */
    public static function defaultTitle(string $type, ?string $person): string
    {
        $label = self::TYPES[$type] ?? self::TYPES['outro'];

        return $person ? $label . ' · ' . $person : $label;
    }

    /**
     * Texto do lembrete no WhatsApp, ex.:
     * "⏰ Eduardo, hoje às 15:00 você tem a avaliação física da Ana. Não esqueça!"
     */
    public function reminderText(): string
    {
        $first = trim(strtok((string) $this->personal?->name, ' ') ?: '');
        $hour = $this->starts_at->format('H:i');
        $person = $this->personLabel();

        $article = match (strtoupper(substr((string) $this->student?->gender, 0, 1))) {
            'F' => 'da',
            'M' => 'do',
            default => 'com',
        };

        $what = match ($this->type) {
            'avaliacao' => 'a avaliação física',
            'aula'      => 'a aula',
            'reposicao' => 'a reposição de aula',
            'consulta'  => 'a consultoria',
            default     => null,
        };

        if ($what && $person) {
            $what .= ' ' . $article . ' ' . $person;
        } elseif (! $what) {
            $what = '"' . $this->title . '"';
        }

        $day = $this->starts_at->isToday() ? 'hoje' : 'em ' . $this->starts_at->format('d/m');
        $text = '⏰ ' . ($first !== '' ? $first . ', ' : '') . $day . ' às ' . $hour . ' você tem ' . $what . '. Não esqueça!';

        if ($this->notes) {
            $text .= "\nObs.: " . $this->notes;
        }

        return $text;
    }

    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'type_label' => $this->typeLabel(),
            'title' => $this->title,
            'student_id' => $this->student_id,
            'person' => $this->personLabel(),
            'starts_at' => $this->starts_at->format('Y-m-d H:i'),
            'weekday' => ucfirst($this->starts_at->locale('pt_BR')->translatedFormat('l')),
            'notes' => $this->notes,
            'status' => $this->status,
            'reminder_sent' => $this->reminder_sent_at !== null,
        ];
    }
}
