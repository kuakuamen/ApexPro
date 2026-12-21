<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancialPlan extends Model
{
    protected $fillable = [
        'personal_id',
        'name',
        'description',
        'price',
        'periodicity',
        'custom_days',
        'duration_cycles',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'price'  => 'decimal:2',
            'active' => 'boolean',
        ];
    }

    public function personal()
    {
        return $this->belongsTo(User::class, 'personal_id');
    }

    public function studentPlans()
    {
        return $this->hasMany(StudentPlan::class);
    }

    public function periodicityLabel(): string
    {
        return match($this->periodicity) {
            'monthly'    => 'Mensal',
            'quarterly'  => 'Trimestral',
            'semiannual' => 'Semestral',
            'annual'     => 'Anual',
            'custom'     => 'Personalizado ('.$this->custom_days.' dias)',
            default      => $this->periodicity,
        };
    }

    /** Texto do preço: "por mês", "uma vez só, vale por 1 mês" ou "por mês, durante 3 meses". */
    public function periodText(): string
    {
        return self::periodTextFor($this->periodicity, $this->custom_days, $this->duration_cycles);
    }

    public static function periodTextFor(?string $periodicity, ?int $customDays, ?int $cycles): string
    {
        $days = $customDays ?: 30;
        $per = match ($periodicity) {
            'quarterly' => 'por trimestre', 'semiannual' => 'por semestre', 'annual' => 'por ano',
            'custom' => 'a cada ' . $days . ($days === 1 ? ' dia' : ' dias'),
            default => 'por mês',
        };
        if (! $cycles) {
            return $per;
        }
        $n = $cycles * (['quarterly' => 3, 'semiannual' => 6, 'annual' => 12, 'custom' => $days][$periodicity] ?? 1);
        $length = match (true) {
            $periodicity === 'custom' => $n . ($n === 1 ? ' dia' : ' dias'),
            $n % 12 === 0 => ($n / 12) . ($n === 12 ? ' ano' : ' anos'),
            default => $n . ($n === 1 ? ' mês' : ' meses'),
        };

        return $cycles === 1 ? 'uma vez só, vale por ' . $length : $per . ', durante ' . $length;
    }

    public function nextDueDate(\Carbon\Carbon $from): \Carbon\Carbon
    {
        return match($this->periodicity) {
            'monthly'    => $from->copy()->addMonth(),
            'quarterly'  => $from->copy()->addMonths(3),
            'semiannual' => $from->copy()->addMonths(6),
            'annual'     => $from->copy()->addYear(),
            'custom'     => $from->copy()->addDays($this->custom_days ?? 30),
            default      => $from->copy()->addMonth(),
        };
    }
}
