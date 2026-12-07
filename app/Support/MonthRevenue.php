<?php

namespace App\Support;

use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;

/**
 * Faturamento do personal no mês atual, para o card da tela inicial.
 * Mesma regra do Financeiro: recebido = pagamentos "paid" com paid_at no mês.
 */
class MonthRevenue
{
    public static function for(User $user, ?Carbon $now = null): array
    {
        $now = ($now ?? now())->copy();
        $start = $now->copy()->startOfMonth();
        $end = $now->copy()->endOfMonth();
        $today = $now->copy()->startOfDay();
        $base = fn () => Payment::where('personal_id', $user->id);

        $received = (float) $base()->where('status', 'paid')
            ->whereDate('paid_at', '>=', $start->toDateString())->whereDate('paid_at', '<=', $end->toDateString())->sum('amount');
        $receivedCount = $base()->where('status', 'paid')
            ->whereDate('paid_at', '>=', $start->toDateString())->whereDate('paid_at', '<=', $end->toDateString())->count();

        // Ainda vai entrar neste mês (vence de hoje até o fim do mês)
        $toReceive = (float) $base()->where('status', 'pending')
            ->whereDate('due_date', '>=', $today->toDateString())->whereDate('due_date', '<=', $end->toDateString())->sum('amount');
        // Venceu neste mês e não foi pago
        $late = (float) $base()->where(fn ($q) => $q->where('status', 'overdue')
                ->orWhere(fn ($q2) => $q2->where('status', 'pending')->whereDate('due_date', '<', $today)))
            ->whereDate('due_date', '>=', $start->toDateString())->whereDate('due_date', '<=', $end->toDateString())->sum('amount');

        // Mês passado até o mesmo dia, para comparar de forma justa
        $prevStart = $start->copy()->subMonthNoOverflow();
        $prevSameDay = $prevStart->copy()->day(min($now->day, $prevStart->daysInMonth));
        $prevSoFar = (float) $base()->where('status', 'paid')
            ->whereDate('paid_at', '>=', $prevStart->toDateString())->whereDate('paid_at', '<=', $prevSameDay->toDateString())->sum('amount');

        $expected = $received + $toReceive + $late;
        $pct = $expected > 0 ? (int) round($received / $expected * 100) : 0;
        $diff = $prevSoFar > 0 ? (int) round(($received - $prevSoFar) / $prevSoFar * 100) : null;

        return [
            'month' => ucfirst($now->locale('pt_BR')->translatedFormat('F')),
            'received' => $received,
            'received_count' => $receivedCount,
            'to_receive' => $toReceive,
            'late' => $late,
            'expected' => $expected,
            'pct' => min(100, $pct),
            'prev_so_far' => $prevSoFar,
            'diff' => $diff,
            'message' => [self::headline($received, $toReceive, $late, $diff), self::phraseOfDay($user, $now)],
        ];
    }

    /** Primeira linha: como está o mês, em poucas palavras (sem valores em dinheiro, para não vazar com o olhinho fechado). */
    private static function headline(float $received, float $toReceive, float $late, ?int $diff): string
    {
        return match (true) {
            $received <= 0 && $toReceive <= 0 && $late <= 0 => 'Mês ainda zerado por aqui.',
            $received <= 0 => 'As primeiras entradas do mês ainda estão por vir.',
            $toReceive <= 0 && $late <= 0 => 'Tudo o que era para entrar este mês já entrou.',
            $late > 0 && $late >= $toReceive => 'Tem pagamento atrasado neste mês.',
            $diff !== null && $diff >= 5 => "Você está {$diff}% acima do mesmo ponto do mês passado.",
            $diff !== null && $diff <= -5 => 'Um pouco abaixo do mês passado até aqui.',
            default => 'Faturamento no ritmo do mês passado.',
        };
    }

    /**
     * Segunda linha: uma frase por dia, sem IA (sem custo). Muda todo dia e varia de um personal para outro.
     */
    public static function phraseOfDay(User $user, ?Carbon $day = null): string
    {
        $day = $day ?? now();
        $i = ((int) $day->format('z') + (int) $day->format('Y') * 7 + $user->id * 13) % count(self::PHRASES);

        return self::PHRASES[$i];
    }

    public const PHRASES = [
        'Continua nessa pegada. 🔥',
        'Bora pra cima. 🚀',
        'Aluno bem atendido é o melhor anúncio que existe. 📣',
        'Cada treino bem passado vale mais que qualquer post. 🏋️',
        'O resultado do aluno é o seu cartão de visita. 🏆',
        'Um aluno indicado por outro fecha mais rápido. Capricha hoje. 🤝',
        'Consistência paga as contas. Segue firme. 💪',
        'O mês se faz um atendimento de cada vez. 🧱',
        'Quem acompanha de perto não perde aluno. 👀',
        'Uma mensagem para o aluno sumido hoje pode virar renovação amanhã. 📲',
        'Avaliação em dia é aluno vendo resultado. E aluno que vê resultado fica. 📈',
        'O detalhe que você corrige hoje é o resultado que ele mostra amanhã. 🎯',
        'Seu tempo vale. Cobra o que ele vale. 💰',
        'Agenda cheia começa com aluno satisfeito. 📅',
        'Faz o simples bem feito, todo dia. ✅',
        'Treino bom é o que o aluno faz. Faz ele querer voltar. 🔁',
        'Hoje é dia de fazer alguém sair melhor do que entrou. ⚡',
        'Quem mede, melhora. Vale para o aluno e para o seu negócio. 📏',
        'Aluno que se sente lembrado não cancela. 💜',
        'Uma foto de antes e depois convence mais que mil palavras. 📸',
        'Crescer também é organizar. Você está no caminho. 🗂️',
        'Não precisa de pressa. Precisa de constância. 🐢',
        'Mais um dia para fazer diferença na rotina de alguém. 🌟',
        'O personal que acompanha vira referência. Segue assim. 🥇',
        'Pequenas melhorias toda semana viram um mês muito melhor. 📊',
        'Bora fazer o próximo mês ainda maior. 🚀',
        'Seu trabalho muda a vida de gente real. Isso também conta. ❤️',
        'Pergunte hoje como o aluno está se sentindo. Faz diferença. 💬',
        'Feedback rápido segura aluno. Responde quem estiver esperando. ⏱️',
        'Um treino novo na hora certa renova a vontade do aluno. ✨',
        'Cuida bem de quem já está com você. O resto vem. 🙌',
        'Você não vende aula. Vende resultado. 💎',
        'Hoje é um bom dia para chamar aquele aluno de volta. 👋',
        'Organização hoje, tranquilidade no fim do mês. 🧘',
        'Quem é lembrado é indicado. Aparece para os seus alunos. 📢',
        'O aluno confia em você. Isso é o seu maior patrimônio. 🤜',
        'Um passo de cada vez. Mas todo dia. 👟',
        'Treino bem montado, aluno motivado, mês fechado. 🏁',
        'Se o aluno evolui, você evolui junto. 🌱',
        'Faz hoje o que você vai agradecer no fim do mês. 🙏',
    ];
}
