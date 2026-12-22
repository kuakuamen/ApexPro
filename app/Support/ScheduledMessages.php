<?php

namespace App\Support;

use App\Models\ScheduledMessage;
use App\Models\ScheduledMessageSend;
use App\Models\User;
use App\Services\WebPush;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Mensagens programadas do personal para os alunos (pedido do Jardel).
 * Na data e hora marcadas, o aluno com notificação ligada recebe no celular (Web Push, custo zero).
 * Quem não ligou aparece no recado da manhã do personal (BillingDigest), com o link que abre o WhatsApp
 * dele na conversa com o aluno e o texto pronto. Nada sai do número do Apex para o aluno.
 */
class ScheduledMessages
{
    public const MAX_BODY = 500;
    public const FREQUENCIES = [7 => 'Toda semana', 15 => 'A cada 15 dias', 30 => 'A cada 30 dias'];
    public const TEMPLATES = [
        'Oi, {nome}! Passando pra lembrar: constância vence talento. Bora manter o foco nos treinos essa semana! 💪',
        'E aí, {nome}? Como estão os treinos e a dieta? Qualquer dúvida ou dor, me chama que a gente ajusta. 🙂',
        '{nome}, lembra de beber água, dormir bem e não pular as refeições. O resultado vem do conjunto! 🥗💧',
        'Oi, {nome}! Já faz 15 dias desde o último ajuste. Me conta como você está se sentindo pra gente evoluir o treino.',
    ];

    /** Alunos que recebem a mensagem: ativos, ligados ao personal e, se ele escolheu, só os marcados. */
    public static function targets(ScheduledMessage $m): Collection
    {
        $q = User::query()->where('role', 'aluno')->where('is_active', true)
            ->whereIn('id', fn ($s) => $s->select('student_id')->from('professional_students')->where('professional_id', $m->personal_id));
        if ($m->audience === 'selected') {
            $q->whereIn('id', array_map('intval', (array) $m->student_ids) ?: [0]);
        }

        return $q->with('pushSubscriptions')->orderBy('name')->get();
    }

    /** Texto para um aluno: {nome} vira o primeiro nome. */
    public static function text(ScheduledMessage $m, User $student): string
    {
        $first = explode(' ', trim((string) $student->name))[0] ?: '';

        return trim(str_ireplace('{nome}', $first, $m->body));
    }

    /** Mensagens que já deveriam ter saído (dia chegou e passou da hora). */
    public static function due(?Carbon $now = null): Collection
    {
        $now = $now ?? now();
        $today = $now->toDateString();

        return ScheduledMessage::with('personal')->where('is_active', true)
            ->whereDate('next_run_on', '<=', $today)
            ->get()
            ->filter(fn (ScheduledMessage $m) => $m->next_run_on->toDateString() < $today || $now->format('H:i') >= $m->send_time)
            ->values();
    }

    /** Dispara uma mensagem agora e marca a próxima data. Devolve quantos foram por notificação e quantos ficaram para o link. */
    public static function run(ScheduledMessage $m, ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $today = $now->toDateString();
        $personal = $m->personal;
        $pushed = 0;
        $links = 0;

        $ok = $personal && $personal->is_active && $personal->hasActiveSubscription();
        if ($ok) {
            foreach (self::targets($m) as $student) {
                $exists = ScheduledMessageSend::where('scheduled_message_id', $m->id)->where('student_id', $student->id)
                    ->whereDate('run_on', $today)->exists();
                if ($exists) {
                    continue;
                }
                $sent = false;
                foreach ($student->pushSubscriptions as $sub) {
                    $sent = WebPush::send($sub, [
                        'title' => $personal->name,
                        'body' => self::text($m, $student),
                        'url' => '/aluno/dashboard',
                        'tag' => 'apex-msg-' . $m->id,
                    ]) || $sent;
                }
                ScheduledMessageSend::create([
                    'scheduled_message_id' => $m->id, 'student_id' => $student->id,
                    'run_on' => $today, 'channel' => $sent ? 'push' : 'link',
                ]);
                $sent ? $pushed++ : $links++;
            }
        }

        // Próxima data: conta a partir de hoje (se o servidor ficou parado, não dispara atrasado várias vezes)
        $m->forceFill([
            'last_run_on' => $today,
            'next_run_on' => $now->copy()->startOfDay()->addDays(max(1, $m->every_days))->toDateString(),
        ])->save();

        return ['push' => $pushed, 'link' => $links];
    }

    /**
     * Para o recado da manhã do personal: mensagens de hoje e os alunos que precisam do link
     * (sem notificação ligada, ou cuja notificação falhou no envio de hoje).
     *
     * @return Collection<int, array{message: ScheduledMessage, students: Collection}>
     */
    public static function digestItems(User $personal, ?Carbon $now = null): Collection
    {
        $today = ($now ?? now())->toDateString();

        return ScheduledMessage::where('personal_id', $personal->id)
            ->where(fn ($q) => $q->where(fn ($q2) => $q2->where('is_active', true)->whereDate('next_run_on', $today))
                ->orWhereDate('last_run_on', $today))
            ->orderBy('send_time')->get()
            ->map(function (ScheduledMessage $m) use ($today) {
                $sends = ScheduledMessageSend::where('scheduled_message_id', $m->id)->whereDate('run_on', $today)->get()->keyBy('student_id');
                $students = self::targets($m)->filter(fn (User $s) => isset($sends[$s->id])
                    ? $sends[$s->id]->channel === 'link'
                    : $s->pushSubscriptions->isEmpty())->values();

                return ['message' => $m, 'students' => $students];
            })
            ->filter(fn ($r) => $r['students']->isNotEmpty())
            ->values();
    }

    public static function signature(int $messageId, int $studentId): string
    {
        return substr(hash_hmac('sha256', "msg|{$messageId}|{$studentId}", (string) config('app.key')), 0, 12);
    }

    public static function link(ScheduledMessage $m, User $student): string
    {
        return route('scheduled-message.whatsapp', ['message' => $m->id, 'student' => $student->id, 'sig' => self::signature($m->id, $student->id)]);
    }

    /** Link do recado: devolve o wa.me com o texto, ou null se o link for inválido. */
    public static function resolve(int $messageId, int $studentId, string $sig): ?string
    {
        if (! hash_equals(self::signature($messageId, $studentId), $sig)) {
            return null;
        }
        $m = ScheduledMessage::find($messageId);
        $student = User::find($studentId);
        if (! $m || ! $student) {
            return null;
        }

        return 'https://wa.me/' . (BrazilPhone::whatsapp($student->phone) ?? '') . '?text=' . rawurlencode(self::text($m, $student));
    }

    /** Primeira data de envio a partir do dia e da hora escolhidos. Se a hora de hoje já passou, fica para amanhã: não dispara fora do horário. */
    public static function firstRun(string $date, string $time, ?Carbon $now = null): string
    {
        $now = $now ?? now();
        $d = Carbon::parse($date)->startOfDay();

        $first = $now->format('H:i') >= $time ? $now->copy()->addDay() : $now;

        return $d->lt($first->copy()->startOfDay()) ? $first->toDateString() : $d->toDateString();
    }
}
