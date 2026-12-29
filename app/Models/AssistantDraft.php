<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssistantDraft extends Model
{
    protected $fillable = [
        'personal_id',
        'student_id',
        'type',
        'input',
        'result',
        'image_paths',
        'status',
        'approved_record_id',
        'expires_at',
    ];

    protected $casts = [
        'input'       => 'array',
        'result'      => 'array',
        'image_paths' => 'array',
        'expires_at'  => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public const CHOOSE = 'Este rascunho tem avaliação postural E treino. Mande o approve de novo com json {"only_assessment":true} para salvar só a avaliação'
        . ' (o treino atual não muda) ou {"only_assessment":false} para salvar a avaliação e trocar o treino ativo. NADA foi salvo. Se o personal não disse qual, pergunte.';

    /** Avaliação postural traz um treino junto: aprovar exige dizer se é só a avaliação ou os dois. */
    public function needsChoice(array $json): bool
    {
        return $this->type === 'ai_assessment' && ! in_array($json['only_assessment'] ?? null, [true, false, 1, 0, '1', '0'], true);
    }

    /** O json exato de cada escolha, para a IA copiar. */
    public function approveOptions(): array
    {
        return $this->type !== 'ai_assessment' ? [] : ['approve_json' => [
            'só a avaliação, treino atual não muda' => '{"only_assessment":true}',
            'avaliação e treino, troca o treino ativo' => '{"only_assessment":false}',
        ]];
    }

    public function isUsable(): bool
    {
        return $this->status === 'pending' && $this->expires_at->isFuture();
    }
}
