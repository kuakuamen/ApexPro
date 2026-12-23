<?php

namespace App\Models;

use App\Support\Library\Library;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Modelo de treino ou dieta salvo pelo personal na Biblioteca. */
class LibraryTemplate extends Model
{
    protected $fillable = ['owner_id', 'type', 'name', 'goal', 'description', 'categories', 'data'];

    protected $casts = [
        'categories' => 'array',
        'data' => 'array',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** No mesmo formato dos modelos prontos do Apex (para listar, mostrar e aplicar igual). */
    public function toItem(): array
    {
        $item = [
            'key' => 'meu-' . $this->id,
            'id' => $this->id,
            'own' => true,
            'type' => $this->type,
            'name' => $this->name,
            'goal' => $this->goal,
            'description' => $this->description ?: 'Modelo salvo por você em ' . $this->created_at?->format('d/m/Y') . '.',
            'categories' => array_values($this->categories ?? []),
            'aliases' => [$this->name],
        ];

        if ($this->type === 'dieta') {
            $item['meals'] = array_map(fn ($m) => ['time' => Library::cleanTime($m['time'] ?? null)] + $m, $this->data['meals'] ?? []);

            return $item + Library::dietTotals($item['meals']);
        }

        $days = $this->data['days'] ?? [];

        return $item + [
            'days' => $days,
            'notes' => $this->data['notes'] ?? null,
            'level' => 'Seu modelo',
            'frequency' => count($days) . ' ' . (count($days) === 1 ? 'dia' : 'dias') . ' de treino',
        ];
    }
}
