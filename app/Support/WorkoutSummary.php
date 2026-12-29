<?php

namespace App\Support;

use App\Models\ScoreEvent;
use App\Models\User;
use App\Models\WorkoutCheckin;
use App\Models\WorkoutDay;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Treinos finalizados pelos alunos: registro ao tocar "Finalizar treino", quadro "Treinos de hoje"
 * no painel do personal e resumo diário no WhatsApp dele, no horário
 * que ele escolher (padrão 5h). Sem IA.
 * Horário antes do meio-dia: o dia anterior inteiro. Do meio-dia em diante: o próprio dia, até aquela hora.
 */
class WorkoutSummary
{
    public const DEFAULT_TIME = '05:00';
    public const LAST_TIME = '23:30';
    public const TIME_HELP = 'O resumo sai em horários de 5 em 5 minutos, de 00:00 até 23:30. Exemplos: 05:00, 07:30, 22:00.';
    /** Robô fora do ar na hora marcada: manda quando voltar, por até 7 horas (5h → meio-dia) e nunca depois das 23h45. */
    private const LATE_HOURS = 7;
    private const LAST_SEND = '23:45';

    /** Registra (ou atualiza) o treino finalizado. Null se o aluno não marcou nenhum exercício da sessão hoje. */
    public static function record(User $student, WorkoutPlan $plan, WorkoutDay $day, ?int $durationSec = null, ?Carbon $now = null): ?WorkoutCheckin
    {
        $date = ($now ?? now())->toDateString();
        $ids = $day->exercises()->pluck('id');
        $done = WorkoutLog::where('student_id', $student->id)->whereDate('date', $date)
            ->whereIn('exercise_id', $ids)->whereNotNull('completed_at')->count();
        if ($done === 0) {
            return null;
        }

        $c = WorkoutCheckin::where('student_id', $student->id)->where('workout_day_id', $day->id)->whereDate('date', $date)->first()
            ?? new WorkoutCheckin(['student_id' => $student->id, 'workout_day_id' => $day->id, 'date' => $date]);
        $c->fill([
            'personal_id' => $plan->personal_id,
            'workout_plan_id' => $plan->id,
            'day_name' => mb_substr((string) $day->name, 0, 120),
            'exercises_done' => $done,
            'exercises_total' => $ids->count(),
            'duration_sec' => $durationSec && $durationSec > 0 && $durationSec < 6 * 3600 ? $durationSec : $c->duration_sec,
        ])->save();

        return $c;
    }

    /** Treinos finalizados hoje pelos alunos do personal (mais recentes primeiro). */
    public static function today(User $personal, ?Carbon $now = null): Collection
    {
        return self::between($personal, $now ?? now(), $now ?? now());
    }

    /** Treinos finalizados no período, do dia mais novo para o mais antigo. */
    public static function between(User $personal, Carbon $from, Carbon $to): Collection
    {
        return WorkoutCheckin::with('student')->where('personal_id', $personal->id)
            ->whereDate('date', '>=', $from->toDateString())->whereDate('date', '<=', $to->toDateString())
            ->orderByDesc('date')->orderByDesc('updated_at')->get()->filter(fn ($c) => $c->student)->values();
    }

    public static function timeOf(User $p): string
    {
        return $p->workout_summary_time ?: self::DEFAULT_TIME;
    }

    /** "22h", "22:30", "7" → "22:00", "22:30", "07:00". Null se o robô não consegue cumprir (ele roda a cada 5 minutos). */
    public static function parseTime(string $text): ?string
    {
        if (! preg_match('/^(\d{1,2})(?:\s*(?::|h|hs|horas)\s*(\d{2})?)?$/iu', trim($text), $m)) {
            return null;
        }
        $time = sprintf('%02d:%02d', $m[1], $m[2] ?? 0);

        return (int) $m[1] <= 23 && (int) ($m[2] ?? 0) <= 59 && (int) ($m[2] ?? 0) % 5 === 0 && $time <= self::LAST_TIME ? $time : null;
    }

    /** "05:00" → "5h", "22:30" → "22h30". */
    public static function label(string $time): string
    {
        [$h, $m] = explode(':', $time);

        return (int) $h . 'h' . ($m === '00' ? '' : $m);
    }

    public static function coversToday(string $time): bool
    {
        return $time >= '12:00';
    }

    /** O que o personal recebe, em português. */
    public static function describe(User $p): string
    {
        $time = self::timeOf($p);
        $what = self::coversToday($time) ? 'com os treinos do próprio dia, até essa hora' : 'com os treinos do dia anterior inteiro';

        return $p->workout_summary ? 'resumo ligado, todo dia às ' . self::label($time) . ", {$what}" : 'resumo desligado';
    }

    /** Janela de envio do dia e o dia que ela cobre. @return array{0: Carbon, 1: Carbon, 2: Carbon} início, fim, dia coberto */
    private static function window(User $p, Carbon $date): array
    {
        $time = self::timeOf($p);
        $start = $date->copy()->setTimeFromTimeString($time);
        $end = $start->copy()->addHours(self::LATE_HOURS)->min($date->copy()->setTimeFromTimeString(self::LAST_SEND));

        return [$start, $end, self::coversToday($time) ? $date->copy()->startOfDay() : $date->copy()->subDay()->startOfDay()];
    }

    /** workout_summary_sent_on guarda o dia COBERTO pelo último resumo, não o dia do envio. */
    private static function alreadySent(User $p, Carbon $day): bool
    {
        return $p->workout_summary_sent_on !== null && $p->workout_summary_sent_on->toDateString() >= $day->toDateString();
    }

    /** Próximo envio com a configuração do personal. @return array{0: Carbon, 1: Carbon} quando, dia coberto */
    public static function next(User $p, ?Carbon $now = null): array
    {
        $now = $now ?? now();
        for ($i = 0; ; $i++) {
            [$start, $end, $day] = self::window($p, $now->copy()->addDays($i));
            if ($now->lt($end) && ! self::alreadySent($p, $day)) {
                return [$start->max($now), $day];
            }
        }
    }

    /** Dias que ficariam sem resumo se o personal trocasse o horário agora. @return string[] avisos */
    public static function skippedDays(User $old, User $new, ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $covered = self::next($new, $now)[1];
        $out = [];
        foreach ([$now->copy()->subDay()->startOfDay(), $now->copy()->startOfDay()] as $day) {
            $has = $day->isSameDay($now) || self::between($old, $day, $day)->isNotEmpty() || self::dietsToday($old, $day)->isNotEmpty();
            if ($old->workout_summary && $has && $covered->gt($day) && ! self::alreadySent($old, $day)) {
                $out[] = 'Com esse horário, o resumo do dia ' . $day->format('d/m') . ' não será enviado. Se quiser, pergunte "quem treinou" nesse dia.';
            }
        }

        return $out;
    }

    /** Dia que o resumo recém-enviado cobriu. A folga evita marcar o dia errado se o envio passar da meia-noite. */
    public static function sentDay(User $p, ?Carbon $now = null): Carbon
    {
        $now = $now ?? now();

        return self::coversToday(self::timeOf($p)) ? $now->copy()->subMinutes(20)->startOfDay() : $now->copy()->subDay()->startOfDay();
    }

    /** Personais que devem receber o resumo agora (na hora de cada um, ligado, celular, assinatura ativa, alguém treinou). */
    public static function due(?Carbon $now = null): Collection
    {
        $now = $now ?? now();

        return User::with('professionalSubscription')
            ->where('role', 'personal')->where('is_active', true)->where('workout_summary', true)
            ->get()
            ->map(function (User $p) use ($now) {
                [$start, $end, $day] = self::window($p, $now);

                return $now->gte($start) && $now->lt($end) && ! self::alreadySent($p, $day) ? ['personal' => $p, 'day' => $day] : null;
            })
            ->filter()
            ->filter(fn ($r) => BrazilPhone::whatsapp($r['personal']->phone) !== null && $r['personal']->hasActiveSubscription())
            ->map(fn ($r) => $r + ['checkins' => self::between($r['personal'], $r['day'], $r['day']), 'diets' => self::dietsToday($r['personal'], $r['day'])])
            ->filter(fn ($r) => $r['checkins']->isNotEmpty() || $r['diets']->isNotEmpty())
            ->values();
    }

    /** Dieta do dia marcada pelos alunos do personal (pergunta "fez a dieta hoje?" do app): aluno => tudo|parte|nao. */
    public static function dietsToday(User $personal, ?Carbon $now = null): Collection
    {
        return ScoreEvent::with('student')->where('type', 'dieta')
            ->whereDate('date', ($now ?? now())->toDateString())
            ->whereIn('student_id', fn ($q) => $q->select('student_id')->from('professional_students')->where('professional_id', $personal->id))
            ->get()->filter(fn ($e) => $e->student)->sortBy(fn ($e) => $e->student->name)->values();
    }

    /** Mensagem do resumo sobre $day (ontem ou hoje). Quem precisa de atenção (achou pesado ou deixou recado) vem primeiro. Depois, a dieta do dia. */
    public static function message(User $personal, Collection $checkins, ?Collection $diets = null, ?Carbon $day = null, ?Carbon $now = null): string
    {
        $diets = $diets ?? collect();
        $now = $now ?? now();
        $day = $day ?? $now->copy()->subDay();
        $today = $day->isSameDay($now);
        $date = $day->format('d/m');
        $hi = $now->hour < 12 ? '☀️ Bom dia' : ($now->hour < 18 ? '👋 Boa tarde' : '🌙 Boa noite');
        $when = $today ? "hoje, {$date}, até " . self::label($now->format('H:i')) : "ontem, {$date}";
        $first = explode(' ', trim($personal->name))[0];
        $students = $checkins->pluck('student_id')->unique()->count();
        $lines = $students > 0
            ? ["{$hi}, {$first}! Treinos de {$when}: " . ($students === 1 ? '1 aluno treinou' : "{$students} alunos treinaram") . '.', '']
            : ["{$hi}, {$first}! " . ucfirst($when) . ', ninguém finalizou treino no app.'];

        $sorted = $checkins->sortBy(fn ($c) => [$c->needsAttention() ? 0 : 1, $c->student->name])->values();
        foreach ($sorted->take(25) as $c) {
            $bits = ["{$c->exercises_done} de {$c->exercises_total} exercícios"];
            if ($c->minutes()) {
                $bits[] = $c->minutes() . ' min';
            }
            if ($c->rating) {
                $bits[] = 'achou ' . mb_strtolower(WorkoutCheckin::RATINGS[$c->rating][1]) . ' ' . WorkoutCheckin::RATINGS[$c->rating][0];
            }
            $lines[] = ($c->needsAttention() ? '⚠️ ' : '• ') . "*{$c->student->name}*: {$c->day_name}";
            $lines[] = '  ' . implode(' · ', $bits);
            if (trim((string) $c->note) !== '') {
                $lines[] = '  Recado: "' . trim($c->note) . '"';
            }
        }
        if ($sorted->count() > 25) {
            $lines[] = '• e mais ' . ($sorted->count() - 25) . ' no painel do ApexPro';
        }

        if ($diets->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '🥗 *Dieta de ' . ($today ? 'hoje' : 'ontem') . '*';
            $label = ['tudo' => '✅ seguiu toda a dieta', 'parte' => '🟡 seguiu parte', 'nao' => '❌ não seguiu'];
            foreach ($diets->take(25) as $e) {
                $lines[] = "• *{$e->student->name}*: " . ($label[$e->detail] ?? $e->detail);
            }
        }
        $lines[] = '';
        $lines[] = $today ? 'Amanhã tem mais 💪' : 'Bom dia de treinos! 💪';

        return implode("\n", $lines);
    }
}
