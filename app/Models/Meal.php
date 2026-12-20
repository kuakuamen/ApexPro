<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meal extends Model
{
    protected $fillable = [
        'diet_plan_id',
        'name',
        'time',
        'order',
    ];

    protected $casts = [
        'time' => 'datetime:H:i',
    ];

    /** Alimentos da refeição (sem os das refeições substitutas). */
    public function foods(): HasMany
    {
        return $this->hasMany(DietFood::class)->where('substitute', 0);
    }

    /** Alimentos das refeições substitutas (campo substitute = 1, 2, 3...). Não entram no total do dia. */
    public function substituteFoods(): HasMany
    {
        return $this->hasMany(DietFood::class)->where('substitute', '>', 0)->orderBy('substitute')->orderBy('id');
    }

    /** Substitutas agrupadas: [ [alimentos da 1], [alimentos da 2], ... ]. */
    public function substitutes(): \Illuminate\Support\Collection
    {
        return $this->substituteFoods->groupBy('substitute')->values();
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(DietPlan::class, 'diet_plan_id');
    }
}
