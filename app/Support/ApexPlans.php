<?php

namespace App\Support;

/**
 * Plano único do Apex Pro: mensal ou anual, alunos ilimitados.
 * Única fonte de verdade para ciclo de cobrança e duração do acesso.
 */
class ApexPlans
{
    public const MONTHLY = 'plan_mensal';
    public const YEARLY = 'plan_anual';

    /** max_students = 0 significa alunos ilimitados. */
    public const UNLIMITED = 0;

    public const FEATURES = [
        'Alunos ilimitados',
        'Assessor Apex no WhatsApp',
        'Avaliação postural por foto com IA',
        'Treino e dieta montados pela IA',
        'Medidas e % de gordura (Guedes, Pollock 3 e 7)',
        'Comparativo de evolução com fotos',
        'Controle financeiro dos alunos',
        'Área do aluno no celular ou computador',
        'PDFs de avaliação, treino e dieta',
    ];

    public static function defaults(): array
    {
        return [
            self::MONTHLY => self::decorate([
                'id' => self::MONTHLY,
                'name' => 'Mensal',
                'price' => 97.00,
                'original_price' => 97.00,
                'max_students' => self::UNLIMITED,
                'color' => '#14b8a6',
                'features' => self::FEATURES,
                'discount_percent' => null,
            ]),
            self::YEARLY => self::decorate([
                'id' => self::YEARLY,
                'name' => 'Anual',
                'price' => 970.00,
                'original_price' => 970.00,
                'max_students' => self::UNLIMITED,
                'color' => '#f59e0b',
                'features' => array_merge(['2 meses grátis (equivale a R$ 80,83/mês)'], self::FEATURES),
                'discount_percent' => null,
            ]),
        ];
    }

    public static function isYearly(?string $planId): bool
    {
        return $planId === self::YEARLY;
    }

    /** Ciclo da assinatura recorrente no Asaas. */
    public static function cycle(?string $planId): string
    {
        return self::isYearly($planId) ? 'YEARLY' : 'MONTHLY';
    }

    /** Dias de acesso liberados por pagamento avulso (Pix). */
    public static function periodDays(?string $planId): int
    {
        return self::isYearly($planId) ? 365 : 30;
    }

    public static function isUnlimited(?int $maxStudents): bool
    {
        return (int) $maxStudents <= 0;
    }

    /** Acrescenta os campos usados pelas telas (período, rótulo de alunos). */
    public static function decorate(array $plan): array
    {
        $yearly = self::isYearly($plan['id'] ?? null);

        return array_merge($plan, [
            'cycle' => $yearly ? 'YEARLY' : 'MONTHLY',
            'period_days' => $yearly ? 365 : 30,
            'period_label' => $yearly ? '/ano' : '/mês',
            'cycle_label' => $yearly ? 'anual' : 'mensal',
            'students_label' => self::isUnlimited($plan['max_students'] ?? 0)
                ? 'Alunos ilimitados'
                : 'Até ' . (int) $plan['max_students'] . ' alunos',
        ]);
    }
}
