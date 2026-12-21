<?php

namespace App\Support;

use App\Models\Payment;
use App\Models\StudentPlan;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Lembrete diário das mensalidades, mandado no WhatsApp do PRÓPRIO personal (nunca ao aluno).
 * Não usa IA: texto montado aqui, enviado pelo script apex-lembretes.mjs na VPS.
 *
 * Entra no lembrete:
 *  - só quem vence HOJE (o personal pediu: nada de "vence amanhã" nem aviso de atraso, para não ficar chato).
 *    Aluno desativado nunca entra; bloqueado e inativo também não (já venceram, não vencem hoje).
 *    Para voltar a avisar atrasos, basta pôr os dias em LATE_MILESTONES (ex.: [3, 7]); para avisar antes, DAYS_AHEAD = 1.
 * Também entram os alunos ATIVOS sem treinar há 5 e 10 dias (InactiveStudents), se o personal deixou ligado.
 * Uma mensagem só por dia, e só quando tem alguém para avisar.
 * Para cada aluno vai um link curto que abre o WhatsApp do personal na conversa com o aluno, com a mensagem pronta.
 */
class BillingDigest
{
    public const LATE_MILESTONES = [];
    public const DAYS_AHEAD = 0;
    public const SEND_FROM_HOUR = 8;
    private const MAX_ITEMS = 8;

    /** Personais que devem receber o lembrete agora (ligado, com celular, assinatura ativa, ainda não recebeu hoje). */
    public static function due(?Carbon $now = null): Collection
    {
        $now = $now ?? now();
        if ($now->hour < self::SEND_FROM_HOUR) {
            return collect();
        }

        return User::with('professionalSubscription')
            ->where('role', 'personal')
            ->where('is_active', true)
            ->where(fn ($q) => $q->where('billing_digest', true)->orWhere('inactivity_alert', true)
                // Mensagem programada para hoje: os alunos sem notificação vão no recado com o link pronto
                ->orWhereIn('id', fn ($s) => $s->select('personal_id')->from('scheduled_messages')
                    ->where(fn ($w) => $w->where('is_active', true)->whereDate('next_run_on', $now->toDateString()))
                    ->orWhereDate('last_run_on', $now->toDateString())))
            ->where(fn ($q) => $q->whereNull('billing_digest_sent_on')->orWhereDate('billing_digest_sent_on', '<', $now->toDateString()))
            ->get()
            ->filter(fn (User $p) => BrazilPhone::whatsapp($p->phone) !== null && $p->hasActiveSubscription())
            ->map(fn (User $p) => [
                'personal' => $p,
                'items' => $p->billing_digest ? self::items($p, $now) : collect(),
                'inactive' => $p->inactivity_alert ? InactiveStudents::alertsToday($p, $now) : collect(),
                'scheduled' => ScheduledMessages::digestItems($p, $now),
            ])
            ->filter(fn ($r) => $r['items']->isNotEmpty() || $r['inactive']->isNotEmpty() || $r['scheduled']->isNotEmpty())
            ->values();
    }

    /** Itens do dia: cada um com aluno, valor, situação e dados para o link. */
    public static function items(User $personal, ?Carbon $now = null): Collection
    {
        $today = ($now ?? now())->copy()->startOfDay();
        $tomorrow = $today->copy()->addDays(self::DAYS_AHEAD);
        $items = collect();

        // Vence hoje (planos ativos)
        $plans = StudentPlan::with('student', 'financialPlan')->charging()
            ->where('personal_id', $personal->id)
            ->where('status', 'active')
            ->whereHas('student', fn ($q) => $q->where('is_active', true)) // aluno desativado não entra
            ->whereDate('due_date', '>=', $today->toDateString())->whereDate('due_date', '<=', $tomorrow->toDateString())
            ->get();
        foreach ($plans as $sp) {
            if (! $sp->student || $sp->amount() <= 0 || CardSubscriptions::covers($sp, $today)) {
                continue;
            }
            $items->push([
                'kind' => 's', 'id' => $sp->id, 'student' => $sp->student, 'amount' => $sp->amount(),
                'due' => $sp->due_date->copy(), 'days_late' => 0,
                'when' => $sp->due_date->isSameDay($today) ? 'hoje' : 'amanha',
            ]);
        }

        // Cobranças avulsas em aberto que vencem hoje/amanhã (sem plano por trás)
        $loose = Payment::with('student', 'studentPlan')
            ->where('personal_id', $personal->id)
            ->where('status', 'pending')
            ->whereHas('student', fn ($q) => $q->where('is_active', true))
            ->whereDate('due_date', '>=', $today->toDateString())->whereDate('due_date', '<=', $tomorrow->toDateString())
            ->get();
        foreach ($loose as $p) {
            if ($p->studentPlan && CardSubscriptions::covers($p->studentPlan, $today)) {
                continue;
            }
            if (! $p->student || $items->contains(fn ($i) => $i['student']->id === $p->student_id && $i['due']->isSameDay($p->due_date))) {
                continue;
            }
            $items->push([
                'kind' => 'p', 'id' => $p->id, 'student' => $p->student, 'amount' => (float) $p->amount,
                'due' => $p->due_date->copy(), 'days_late' => 0,
                'when' => $p->due_date->isSameDay($today) ? 'hoje' : 'amanha',
            ]);
        }

        // Atrasados, só nos dias marco
        $late = Payment::with('student')
            ->where('personal_id', $personal->id)
            ->where(fn ($q) => $q->where('status', 'overdue')
                ->orWhere(fn ($q2) => $q2->where('status', 'pending')->whereDate('due_date', '<', $today)))
            ->whereDate('due_date', '<', $today)
            ->orderBy('due_date')
            ->get();
        foreach ($late as $p) {
            $days = (int) $p->due_date->copy()->startOfDay()->diffInDays($today);
            if (! $p->student || ! in_array($days, self::LATE_MILESTONES, true)) {
                continue;
            }
            $items->push([
                'kind' => 'p', 'id' => $p->id, 'student' => $p->student, 'amount' => (float) $p->amount,
                'due' => $p->due_date->copy(), 'days_late' => $days, 'when' => 'atraso',
            ]);
        }

        $order = ['hoje' => 0, 'amanha' => 1, 'atraso' => 2];

        return $items->sortBy(fn ($i) => [$order[$i['when']], -$i['days_late'], $i['student']->name])->values();
    }

    /** Total de atrasados (todos os dias), para a última linha do lembrete. */
    public static function lateCount(User $personal, ?Carbon $now = null): int
    {
        $today = ($now ?? now())->copy()->startOfDay();

        return Payment::where('personal_id', $personal->id)
            ->where(fn ($q) => $q->where('status', 'overdue')
                ->orWhere(fn ($q2) => $q2->where('status', 'pending')->whereDate('due_date', '<', $today)))
            ->distinct()->count('student_id');
    }

    /** Mensagem que o personal recebe no WhatsApp dele (mensalidades de hoje + alunos sem treinar). */
    public static function message(User $personal, Collection $items, ?Carbon $now = null, ?Collection $inactive = null, ?Collection $scheduled = null): string
    {
        $inactive = $inactive ?? collect();
        $scheduled = $scheduled ?? collect();
        $first = explode(' ', trim($personal->name))[0];
        $lines = ["☀️ Bom dia, {$first}!"];

        if ($items->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '💰 *Mensalidades de hoje*';
            foreach ($items->take(self::MAX_ITEMS) as $i) {
                $situ = match ($i['when']) {
                    'hoje' => 'vence hoje',
                    'amanha' => 'vence amanhã',
                    default => 'atrasada há ' . $i['days_late'] . ($i['days_late'] === 1 ? ' dia' : ' dias'),
                };
                $lines[] = "• *{$i['student']->name}*: " . self::brl($i['amount']) . ", {$situ}";
                $lines[] = '  Mandar mensagem pronta: ' . self::link($i['kind'], $i['id']);
            }
            if ($items->count() > self::MAX_ITEMS) {
                $lines[] = '• e mais ' . ($items->count() - self::MAX_ITEMS) . ' no Financeiro';
            }
            $lines[] = 'Quando alguém pagar, me avise aqui (ex.: "a Ana pagou no Pix") que eu dou baixa.';
            if (! $personal->pix_key) {
                $lines[] = 'Dica: cadastre sua chave Pix no Financeiro do ApexPro para ela ir junto na mensagem.';
            }
        }

        if ($inactive->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '🏃 *Alunos sem treinar*';
            foreach ($inactive->take(self::MAX_ITEMS) as $r) {
                $lines[] = "• *{$r['student']->name}*: {$r['days']} dias sem treinar";
                $lines[] = '  Mandar mensagem pronta: ' . self::link('a', $r['link_id']);
            }
        }

        foreach ($scheduled as $r) {
            $m = $r['message'];
            $lines[] = '';
            $lines[] = '📣 *Mensagem programada de hoje* (' . $m->send_time . ')';
            $lines[] = '"' . mb_strimwidth(str_ireplace('{nome}', '…', $m->body), 0, 90, '…') . '"';
            $lines[] = 'Quem ligou as notificações recebe no app. Estes ainda não ligaram:';
            foreach ($r['students']->take(self::MAX_ITEMS) as $s) {
                $lines[] = "• *{$s->name}*: " . ScheduledMessages::link($m, $s);
            }
            if ($r['students']->count() > self::MAX_ITEMS) {
                $lines[] = '• e mais ' . ($r['students']->count() - self::MAX_ITEMS) . ' na tela Mensagens do ApexPro';
            }
        }

        $lines[] = '';
        $lines[] = 'O link abre a conversa com o aluno e a mensagem já escrita. É só conferir e enviar.';

        return implode("\n", $lines);
    }

    /** Texto que o personal manda ao aluno (gerado na hora do clique, com os dados atuais). */
    public static function studentText(User $personal, User $student, float $amount, Carbon $due, int $daysLate): string
    {
        $name = explode(' ', trim($student->name))[0];
        $today = now()->startOfDay();
        $valor = self::brl($amount);
        $pix = $personal->pix_key ? "\nPix: {$personal->pix_key}" : '';

        if ($daysLate > 0) {
            return "Oi, {$name}! Tudo bem? Vi aqui que a mensalidade de {$valor}, que venceu em {$due->format('d/m')}, ainda está em aberto. "
                . "Consegue ver pra mim?{$pix}\nSe já pagou, me manda o comprovante que eu atualizo aqui. Obrigado! 🙂";
        }
        $quando = $due->isSameDay($today) ? 'vence hoje' : ($due->isSameDay($today->copy()->addDay()) ? 'vence amanhã' : 'vence em ' . $due->format('d/m'));

        return "Oi, {$name}! Passando pra lembrar que sua mensalidade de {$valor} {$quando} ({$due->format('d/m')}).{$pix}\n"
            . 'Qualquer coisa me chama. Obrigado! 🙂';
    }

    public static function signature(string $kind, int $id): string
    {
        return substr(hash_hmac('sha256', "cobrar|{$kind}|{$id}", (string) config('app.key')), 0, 12);
    }

    public static function link(string $kind, int $id): string
    {
        return route('billing.message', ['kind' => $kind, 'id' => $id, 'sig' => self::signature($kind, $id)]);
    }

    /** Resolve o link curto: devolve a URL do wa.me com o texto, ou null se o link for inválido. */
    public static function resolve(string $kind, int $id, string $sig): ?string
    {
        if (! hash_equals(self::signature($kind, $id), $sig)) {
            return null;
        }
        $today = now()->startOfDay();

        if ($kind === 'a') {
            $l = \App\Models\ProfessionalStudent::with('student')->find($id);
            if (! $l || ! $l->student) {
                return null;
            }
            $days = InactiveStudents::for(\App\Models\User::find($l->professional_id))->firstWhere('link_id', $l->id)['days'] ?? InactiveStudents::MIN_DAYS;

            return 'https://wa.me/' . (BrazilPhone::whatsapp($l->student->phone) ?? '') . '?text=' . rawurlencode(InactiveStudents::studentText($l->student, $days));
        }

        if ($kind === 's') {
            $sp = StudentPlan::with('student', 'personal', 'financialPlan')->find($id);
            if (! $sp || ! $sp->student || ! $sp->personal) {
                return null;
            }
            $late = $sp->due_date->lt($today) ? (int) $sp->due_date->copy()->startOfDay()->diffInDays($today) : 0;
            $text = self::studentText($sp->personal, $sp->student, $sp->amount(), $sp->due_date->copy(), $late);
            $phone = BrazilPhone::whatsapp($sp->student->phone);
        } else {
            $p = Payment::with('student', 'personal')->find($id);
            if (! $p || ! $p->student || ! $p->personal) {
                return null;
            }
            $late = $p->due_date->lt($today) ? (int) $p->due_date->copy()->startOfDay()->diffInDays($today) : 0;
            $text = self::studentText($p->personal, $p->student, (float) $p->amount, $p->due_date->copy(), $late);
            $phone = BrazilPhone::whatsapp($p->student->phone);
        }

        // Sem celular do aluno: o WhatsApp abre a lista de contatos com o texto pronto
        return 'https://wa.me/' . ($phone ?? '') . '?text=' . rawurlencode($text);
    }

    private static function brl(float $v): string
    {
        return 'R$ ' . number_format($v, 2, ',', '.');
    }
}
