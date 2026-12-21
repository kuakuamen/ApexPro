<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Um envio de mensagem programada a um aluno: por notificação (push) ou pelo link pronto no WhatsApp do personal (link). */
class ScheduledMessageSend extends Model
{
    protected $fillable = ['scheduled_message_id', 'student_id', 'run_on', 'channel'];

    protected $casts = ['run_on' => 'date'];

    public function message()
    {
        return $this->belongsTo(ScheduledMessage::class, 'scheduled_message_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
