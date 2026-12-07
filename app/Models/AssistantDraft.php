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

    public function isUsable(): bool
    {
        return $this->status === 'pending' && $this->expires_at->isFuture();
    }
}
