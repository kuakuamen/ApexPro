<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Celular de um aluno que ligou as notificações do app (Web Push). */
class PushSubscription extends Model
{
    protected $fillable = ['user_id', 'endpoint', 'endpoint_hash', 'p256dh', 'auth', 'user_agent', 'last_success_at'];

    protected $casts = ['last_success_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
