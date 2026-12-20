<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DietPlan extends Model
{
    protected $fillable = [
        'student_id',
        'nutritionist_id',
        'name',
        'goal',
        'weekdays',
        'description',
        'anamnesis',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'anamnesis' => 'array',
        'weekdays' => 'array',
        'is_active' => 'boolean',
    ];

    /** Dias da semana (1 = segunda ... 7 = domingo). */
    public const DAYS = [1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 7 => 'Dom'];
    public const DAYS_LONG = [1 => 'segunda', 2 => 'terça', 3 => 'quarta', 4 => 'quinta', 5 => 'sexta', 6 => 'sábado', 7 => 'domingo'];

    /** Dias marcados, em ordem; vazio = todos os dias. */
    public function days(): array
    {
        $days = array_values(array_unique(array_filter(array_map('intval', (array) ($this->weekdays ?? [])), fn ($d) => $d >= 1 && $d <= 7)));
        sort($days);

        return count($days) === 7 ? [] : $days;
    }

    public function hasDays(): bool
    {
        return $this->days() !== [];
    }

    public function appliesOn(int $day): bool
    {
        return ! $this->hasDays() || in_array($day, $this->days(), true);
    }

    /** Ex.: "Seg, Qua, Sex" ou "Todos os dias". */
    public function daysLabel(): string
    {
        $days = $this->days();

        return $days === [] ? 'Todos os dias' : implode(', ', array_map(fn ($d) => self::DAYS[$d], $days));
    }

    /** Limpa a lista de dias (1 a 7, sem repetir, em ordem); nenhum ou todos = null (vale todos os dias). */
    public static function cleanDays($days): ?array
    {
        $days = array_values(array_unique(array_filter(array_map('intval', (array) ($days ?? [])), fn ($d) => $d >= 1 && $d <= 7)));
        sort($days);

        return ($days === [] || count($days) === 7) ? null : $days;
    }

    /** Contexto curto para a IA: "esta dieta vale so em segunda, quarta e sexta (...)"; todos os dias = ''. */
    public static function weekdaysPromptText(?array $days): string
    {
        $days = self::cleanDays($days);
        if (! $days) {
            return '';
        }
        $names = array_map(fn ($d) => self::DAYS_LONG[$d], $days);
        $last = array_pop($names);
        $list = $names ? implode(', ', $names) . ' e ' . $last : $last;

        return "esta dieta vale so em {$list} (nos outros dias o aluno segue outra dieta)";
    }

    /** Dia de hoje (1 a 7) no fuso de São Paulo. */
    public static function today(): int
    {
        return (int) Carbon::now('America/Sao_Paulo')->isoWeekday();
    }

    /**
     * Dieta de um dia entre as ativas: primeiro a que tem esse dia marcado; se nenhuma, a que vale todos os dias.
     * Em empate, a mais recente.
     */
    public static function forDay(Collection $diets, int $day): ?self
    {
        $sorted = $diets->sortByDesc('id')->values();

        return $sorted->first(fn ($d) => $d->hasDays() && in_array($day, $d->days(), true))
            ?? $sorted->first(fn ($d) => ! $d->hasDays());
    }

    /**
     * Semana do aluno: [1 => dieta de segunda, ..., 7 => dieta de domingo] entre as dietas ativas.
     * Só quando alguma dieta ativa tem dias marcados (senão null: tela fica como sempre).
     */
    public static function week(Collection $activeDiets): ?array
    {
        if (! $activeDiets->contains(fn ($d) => $d->hasDays())) {
            return null;
        }
        $week = [];
        foreach (array_keys(self::DAYS) as $day) {
            $week[$day] = self::forDay($activeDiets, $day);
        }

        return $week;
    }

    public function meals(): HasMany
    {
        return $this->hasMany(Meal::class)->orderBy('order');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function nutritionist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nutritionist_id');
    }
}
