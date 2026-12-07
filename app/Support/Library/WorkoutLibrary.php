<?php

namespace App\Support\Library;

/**
 * Biblioteca de treinos prontos do ApexPro.
 * O personal escolhe um modelo e o sistema cria uma cópia para o aluno (que ele pode editar depois).
 *
 * Exercício: [nome, séries, reps (ou segundos), descanso em segundos, observação, carga, grupo (bi-set), tipo]
 */
class WorkoutLibrary
{
    public const CATEGORIES = [
        'iniciante' => 'Iniciante',
        'feminino' => 'Feminino',
        'masculino' => 'Masculino',
        'gluteos' => 'Glúteos',
        'quadriceps' => 'Quadríceps',
        'peito' => 'Peito',
        'costas' => 'Costas',
        'emagrecimento' => 'Emagrecimento',
        'funcional' => 'Funcional',
        'reabilitacao' => 'Reabilitação',
        'casa' => 'Em casa',
        'terceira-idade' => '60+',
    ];

    private static function ex(string $name, $sets, $reps, $rest = 60, ?string $obs = null, ?string $load = null, ?string $group = null, string $type = 'reps'): array
    {
        return [
            'name' => $name, 'sets' => (string) $sets, 'reps' => (string) $reps, 'rest_time' => (string) $rest,
            'observation' => $obs, 'load' => $load, 'group_key' => $group, 'exercise_type' => $type,
        ];
    }

    private static function sec(string $name, $sets, $seconds, $rest = 30, ?string $obs = null, ?string $group = null): array
    {
        return self::ex($name, $sets, $seconds, $rest, $obs, null, $group, 'seconds');
    }

    public static function all(): array
    {
        return array_map(fn ($w) => $w + ['type' => 'treino'], [
            [
                'key' => 'iniciante-adaptacao-ab',
                'name' => 'Iniciante – Adaptação (Treino A e B)',
                'categories' => ['iniciante'],
                'level' => 'Iniciante',
                'frequency' => '3x por semana (alternar A e B)',
                'goal' => 'Adaptação e técnica',
                'description' => 'Primeiras 4 a 6 semanas na academia. Corpo todo em cada treino, máquinas guiadas e cargas leves para aprender a execução.',
                'aliases' => ['treino a iniciante', 'treino b iniciante', 'iniciante', 'adaptacao', 'comecando'],
                'days' => [
                    ['name' => 'Treino A – Corpo todo', 'exercises' => [
                        self::ex('Leg press 45°', 3, 12, 60, 'Pés na largura do quadril, desça até 90° no joelho.'),
                        self::ex('Cadeira extensora', 3, 12, 60),
                        self::ex('Supino máquina', 3, 12, 60),
                        self::ex('Puxada frontal', 3, 12, 60, 'Puxe até a altura do queixo, sem balançar o tronco.'),
                        self::ex('Desenvolvimento máquina', 3, 12, 60),
                        self::sec('Prancha frontal', 3, 20, 30, 'Barriga contraída, sem deixar o quadril cair.'),
                    ]],
                    ['name' => 'Treino B – Corpo todo', 'exercises' => [
                        self::ex('Agachamento no smith', 3, 12, 60, 'Desça devagar (3 segundos).'),
                        self::ex('Mesa flexora', 3, 12, 60),
                        self::ex('Remada baixa', 3, 12, 60, 'Junte as escápulas no final do movimento.'),
                        self::ex('Crucifixo máquina', 3, 12, 60),
                        self::ex('Elevação pélvica', 3, 12, 60),
                        self::ex('Abdominal supra', 3, 15, 30),
                    ]],
                ],
            ],
            [
                'key' => 'iniciante-feminino-abc',
                'name' => 'Iniciante Feminino – ABC',
                'categories' => ['iniciante', 'feminino'],
                'level' => 'Iniciante',
                'frequency' => '3x por semana',
                'goal' => 'Tonificação e condicionamento',
                'description' => 'Para alunas começando: dois treinos de pernas e glúteos e um de superiores, com volume moderado.',
                'aliases' => ['iniciante mulher', 'feminino iniciante', 'mulher iniciante'],
                'days' => [
                    ['name' => 'Treino A – Pernas e glúteos', 'exercises' => [
                        self::ex('Agachamento livre', 3, 12, 60, 'Pode usar só o peso do corpo nas 2 primeiras semanas.'),
                        self::ex('Leg press 45°', 3, 12, 60),
                        self::ex('Cadeira extensora', 3, 15, 45),
                        self::ex('Cadeira abdutora', 3, 15, 45),
                        self::ex('Elevação pélvica', 3, 12, 60),
                    ]],
                    ['name' => 'Treino B – Superiores e abdômen', 'exercises' => [
                        self::ex('Puxada frontal', 3, 12, 60),
                        self::ex('Remada baixa', 3, 12, 60),
                        self::ex('Supino máquina', 3, 12, 60),
                        self::ex('Elevação lateral', 3, 12, 45),
                        self::ex('Tríceps polia', 3, 12, 45),
                        self::sec('Prancha frontal', 3, 25, 30),
                    ]],
                    ['name' => 'Treino C – Posterior e glúteos', 'exercises' => [
                        self::ex('Stiff com halteres', 3, 12, 60, 'Coluna reta, desça até sentir alongar atrás da coxa.'),
                        self::ex('Mesa flexora', 3, 12, 60),
                        self::ex('Glúteo na polia (coice)', 3, 12, 45),
                        self::ex('Afundo', 3, 10, 60, '10 repetições por perna.'),
                        self::ex('Panturrilha em pé', 3, 15, 45),
                    ]],
                ],
            ],
            [
                'key' => 'feminino-inferiores-abcd',
                'name' => 'Feminino Intermediário – ABCD (ênfase inferiores)',
                'categories' => ['feminino', 'gluteos'],
                'level' => 'Intermediário',
                'frequency' => '4x por semana',
                'goal' => 'Hipertrofia de glúteos e pernas',
                'description' => 'Dois dias de inferiores (quadríceps e posterior/glúteos), dois de superiores. Bi-sets para ganhar tempo.',
                'aliases' => ['feminino intermediario', 'mulher intermediario', 'abcd feminino'],
                'days' => [
                    ['name' => 'Treino A – Quadríceps e glúteos', 'exercises' => [
                        self::ex('Agachamento livre', 4, '12/10/10/8', 90, null, '20/25/30/30'),
                        self::ex('Leg press 45°', 4, 12, 75),
                        self::ex('Afundo búlgaro', 3, 10, 60, 'Cada perna.'),
                        self::ex('Cadeira extensora', 3, 15, 30, null, null, 'bi1'),
                        self::ex('Cadeira abdutora', 3, 20, 60, null, null, 'bi1'),
                    ]],
                    ['name' => 'Treino B – Costas, ombros e bíceps', 'exercises' => [
                        self::ex('Puxada frontal', 4, 12, 60),
                        self::ex('Remada curvada', 3, 10, 60),
                        self::ex('Desenvolvimento com halteres', 3, 12, 60),
                        self::ex('Elevação lateral', 3, 15, 45),
                        self::ex('Rosca direta', 3, 12, 45),
                    ]],
                    ['name' => 'Treino C – Posterior e glúteos', 'exercises' => [
                        self::ex('Elevação pélvica', 4, '12/10/10/8', 90, 'Segure 2 segundos no alto.'),
                        self::ex('Stiff', 4, 10, 75),
                        self::ex('Mesa flexora', 3, 12, 60),
                        self::ex('Glúteo na polia (coice)', 3, 15, 30, null, null, 'bi1'),
                        self::ex('Abdução na polia', 3, 15, 60, null, null, 'bi1'),
                        self::ex('Panturrilha sentada', 4, 15, 45),
                    ]],
                    ['name' => 'Treino D – Peito, tríceps e core', 'exercises' => [
                        self::ex('Supino inclinado com halteres', 3, 12, 60),
                        self::ex('Crucifixo máquina', 3, 12, 60),
                        self::ex('Tríceps polia', 3, 12, 45),
                        self::ex('Tríceps francês', 3, 12, 45),
                        self::sec('Prancha lateral', 3, 30, 30, 'Cada lado.'),
                        self::ex('Abdominal infra', 3, 15, 30),
                    ]],
                ],
            ],
            [
                'key' => 'masculino-hipertrofia-abc',
                'name' => 'Masculino Hipertrofia – ABC (empurrar, puxar, pernas)',
                'categories' => ['masculino'],
                'level' => 'Intermediário',
                'frequency' => '3 a 6x por semana (ABC 1 ou 2 vezes)',
                'goal' => 'Hipertrofia',
                'description' => 'Divisão clássica: peito/ombro/tríceps, costas/bíceps e pernas. Pode rodar ABC duas vezes na semana.',
                'aliases' => ['homem', 'masculino', 'push pull legs', 'abc masculino', 'hipertrofia'],
                'days' => [
                    ['name' => 'Treino A – Peito, ombros e tríceps', 'exercises' => [
                        self::ex('Supino reto com barra', 4, '10/8/8/6', 120),
                        self::ex('Supino inclinado com halteres', 3, 10, 90),
                        self::ex('Crucifixo máquina', 3, 12, 60),
                        self::ex('Desenvolvimento com halteres', 3, 10, 90),
                        self::ex('Elevação lateral', 3, 15, 45),
                        self::ex('Tríceps polia', 3, 12, 60),
                        self::ex('Tríceps testa', 3, 10, 60),
                    ]],
                    ['name' => 'Treino B – Costas e bíceps', 'exercises' => [
                        self::ex('Barra fixa', 4, 'máx', 120, 'Se não fizer 6, use a puxada frontal.'),
                        self::ex('Remada curvada', 4, 10, 90),
                        self::ex('Remada unilateral (serrote)', 3, 10, 60, 'Cada lado.'),
                        self::ex('Pulldown com corda', 3, 12, 60),
                        self::ex('Rosca direta', 3, 10, 60),
                        self::ex('Rosca martelo', 3, 12, 60),
                    ]],
                    ['name' => 'Treino C – Pernas completas', 'exercises' => [
                        self::ex('Agachamento livre', 4, '10/8/8/6', 120),
                        self::ex('Leg press 45°', 4, 12, 90),
                        self::ex('Cadeira extensora', 3, 12, 60),
                        self::ex('Stiff', 3, 10, 90),
                        self::ex('Mesa flexora', 3, 12, 60),
                        self::ex('Panturrilha em pé', 4, 15, 45),
                    ]],
                ],
            ],
            [
                'key' => 'gluteos-foco-ab',
                'name' => 'Foco em Glúteos – A e B',
                'categories' => ['gluteos', 'feminino'],
                'level' => 'Intermediário',
                'frequency' => '2x por semana (somar a outro treino) ou 4x alternando',
                'goal' => 'Hipertrofia de glúteos',
                'description' => 'Elevação pélvica pesada, abdução e trabalho unilateral. Pode ser somado a um treino de superiores.',
                'aliases' => ['gluteo', 'gluteos', 'bumbum'],
                'days' => [
                    ['name' => 'Glúteos A – Força', 'exercises' => [
                        self::ex('Elevação pélvica', 5, '10/8/8/6/6', 120, 'Segure 2 segundos no alto, queixo para baixo.'),
                        self::ex('Agachamento sumô', 4, 10, 90),
                        self::ex('Afundo búlgaro', 3, 10, 75, 'Tronco levemente inclinado para frente.'),
                        self::ex('Cadeira abdutora', 4, 15, 45, 'Tronco inclinado à frente para pegar mais glúteo.'),
                    ]],
                    ['name' => 'Glúteos B – Volume', 'exercises' => [
                        self::ex('Stiff', 4, 10, 90),
                        self::ex('Glúteo na polia (coice)', 4, 12, 30, null, null, 'bi1'),
                        self::ex('Abdução na polia', 4, 15, 60, null, null, 'bi1'),
                        self::ex('Subida no banco (step-up)', 3, 10, 60, 'Cada perna.'),
                        self::ex('Elevação pélvica unilateral', 3, 12, 45),
                    ]],
                ],
            ],
            [
                'key' => 'quadriceps-foco',
                'name' => 'Foco em Quadríceps',
                'categories' => ['quadriceps'],
                'level' => 'Intermediário',
                'frequency' => '1 a 2x por semana',
                'goal' => 'Hipertrofia de quadríceps',
                'description' => 'Agachamentos com amplitude, hack e extensora com séries de falha controlada.',
                'aliases' => ['quadriceps', 'coxa', 'perna anterior'],
                'days' => [
                    ['name' => 'Quadríceps', 'exercises' => [
                        self::ex('Agachamento livre', 4, '10/8/8/6', 120, 'Calcanhar no chão, desça abaixo de 90° se tiver mobilidade.'),
                        self::ex('Agachamento hack', 4, 10, 90),
                        self::ex('Leg press 45°', 3, 15, 75, 'Pés mais baixos na plataforma.'),
                        self::ex('Afundo', 3, 12, 60, 'Cada perna, passada curta.'),
                        self::ex('Cadeira extensora', 4, '15/12/10/10+drop', 45, 'Última série com drop-set.'),
                        self::ex('Panturrilha no leg press', 4, 15, 45),
                    ]],
                ],
            ],
            [
                'key' => 'peito-foco',
                'name' => 'Foco em Peito',
                'categories' => ['peito', 'masculino'],
                'level' => 'Intermediário',
                'frequency' => '1 a 2x por semana',
                'goal' => 'Hipertrofia de peitoral',
                'description' => 'Ângulos reto, inclinado e declinado, com crucifixo para alongamento e tríceps no final.',
                'aliases' => ['peito', 'peitoral', 'supino'],
                'days' => [
                    ['name' => 'Peito e tríceps', 'exercises' => [
                        self::ex('Supino reto com barra', 4, '10/8/8/6', 120),
                        self::ex('Supino inclinado com halteres', 4, 10, 90),
                        self::ex('Supino declinado', 3, 10, 90),
                        self::ex('Crucifixo com halteres', 3, 12, 60, 'Cotovelos levemente flexionados.'),
                        self::ex('Crossover', 3, 15, 45),
                        self::ex('Paralelas (mergulho)', 3, 'máx', 90),
                        self::ex('Tríceps polia', 3, 12, 45),
                    ]],
                ],
            ],
            [
                'key' => 'costas-postura',
                'name' => 'Foco em Costas e Postura',
                'categories' => ['costas'],
                'level' => 'Todos os níveis',
                'frequency' => '1 a 2x por semana',
                'goal' => 'Costas largas e postura',
                'description' => 'Puxadas verticais e horizontais, trabalho de escápulas e face pull para ombros e postura.',
                'aliases' => ['costas', 'dorsal', 'postura'],
                'days' => [
                    ['name' => 'Costas e bíceps', 'exercises' => [
                        self::ex('Puxada frontal', 4, 12, 75, 'Peito aberto, puxe com os cotovelos.'),
                        self::ex('Remada curvada', 4, 10, 90),
                        self::ex('Remada baixa', 3, 12, 60, 'Junte as escápulas no final.'),
                        self::ex('Pulldown com corda', 3, 12, 60),
                        self::ex('Face pull', 3, 15, 45, 'Puxe a corda em direção à testa, cotovelos altos.'),
                        self::ex('Hiperextensão lombar', 3, 12, 45),
                        self::ex('Rosca direta', 3, 12, 45),
                    ]],
                ],
            ],
            [
                'key' => 'reabilitacao-pos-cirurgia-joelho',
                'name' => 'Recuperação pós-cirurgia de joelho (LCA/menisco) – fase de fortalecimento',
                'categories' => ['reabilitacao'],
                'level' => 'Reabilitação',
                'frequency' => '3x por semana',
                'goal' => 'Fortalecer e devolver a função do joelho',
                'description' => 'Para depois da liberação do médico/fisioterapeuta (em geral a partir da 6ª–8ª semana). Sem impacto e sem dor: se doer acima de 3 de 10, pare e reduza.',
                'aliases' => ['joelho', 'pos cirurgia', 'lca', 'menisco', 'reabilitacao', 'recuperacao'],
                'days' => [
                    ['name' => 'Treino A – Ativação e força', 'exercises' => [
                        self::ex('Bicicleta ergométrica', 1, '10 min', 0, 'Aquecimento leve, banco alto.'),
                        self::ex('Isometria de quadríceps (toalha sob o joelho)', 3, 15, 30, 'Segure 5 segundos cada.'),
                        self::ex('Elevação de perna estendida', 3, 12, 45),
                        self::ex('Leg press 45°', 3, 12, 60, 'Amplitude de 0° a 60° no começo; aumente conforme liberação.'),
                        self::ex('Cadeira extensora', 3, 12, 60, 'De 90° até 45° (arco protegido) nas primeiras semanas.'),
                        self::ex('Elevação pélvica', 3, 12, 45),
                        self::ex('Panturrilha em pé', 3, 15, 30),
                    ]],
                    ['name' => 'Treino B – Estabilidade e equilíbrio', 'exercises' => [
                        self::ex('Bicicleta ergométrica', 1, '10 min', 0),
                        self::ex('Mini agachamento na parede', 3, 12, 45, 'Até 45° de flexão.'),
                        self::ex('Mesa flexora', 3, 12, 60, 'Carga leve.'),
                        self::ex('Cadeira abdutora', 3, 15, 45),
                        self::ex('Subida no banco (step-up)', 3, 10, 60, 'Degrau baixo, joelho alinhado com o pé.'),
                        self::sec('Equilíbrio unipodal', 3, 30, 30, 'Cada perna; progrida para superfície instável.'),
                        self::sec('Prancha frontal', 3, 30, 30),
                    ]],
                ],
            ],
            [
                'key' => 'funcional-circuito',
                'name' => 'Funcional – Circuito corpo todo',
                'categories' => ['funcional', 'emagrecimento'],
                'level' => 'Todos os níveis',
                'frequency' => '2 a 3x por semana',
                'goal' => 'Condicionamento e força funcional',
                'description' => 'Circuitos de 40 segundos de trabalho por 20 de descanso. Fazer o circuito inteiro e repetir de 3 a 4 vezes.',
                'aliases' => ['funcional', 'circuito', 'hiit', 'condicionamento'],
                'days' => [
                    ['name' => 'Circuito A', 'exercises' => [
                        self::sec('Polichinelo', 4, 40, 20, 'Aquecimento dentro do circuito.', 'c1'),
                        self::sec('Agachamento com salto', 4, 40, 20, null, 'c1'),
                        self::sec('Flexão de braço', 4, 40, 20, 'Pode apoiar os joelhos.', 'c1'),
                        self::sec('Kettlebell swing', 4, 40, 20, null, 'c1'),
                        self::sec('Remada com elástico', 4, 40, 20, null, 'c1'),
                        self::sec('Prancha frontal', 4, 40, 90, 'Descanse 1min30 ao final de cada volta.', 'c1'),
                    ]],
                    ['name' => 'Circuito B', 'exercises' => [
                        self::sec('Corda naval', 4, 40, 20, null, 'c2'),
                        self::sec('Afundo alternado', 4, 40, 20, null, 'c2'),
                        self::sec('Burpee', 4, 40, 20, null, 'c2'),
                        self::sec('Escalador (mountain climber)', 4, 40, 20, null, 'c2'),
                        self::sec('Desenvolvimento com halteres', 4, 40, 20, null, 'c2'),
                        self::sec('Abdominal bicicleta', 4, 40, 90, 'Descanse 1min30 ao final de cada volta.', 'c2'),
                    ]],
                ],
            ],
            [
                'key' => 'emagrecimento-metabolico',
                'name' => 'Emagrecimento – Metabólico com cardio',
                'categories' => ['emagrecimento'],
                'level' => 'Iniciante a intermediário',
                'frequency' => '4x por semana',
                'goal' => 'Perda de gordura mantendo massa magra',
                'description' => 'Musculação em bi-sets com pouco descanso e cardio no final. Mantém a força e aumenta o gasto calórico.',
                'aliases' => ['emagrecer', 'emagrecimento', 'perder peso', 'secar', 'definicao'],
                'days' => [
                    ['name' => 'Treino A – Inferiores + cardio', 'exercises' => [
                        self::ex('Agachamento livre', 3, 15, 15, null, null, 'bi1'),
                        self::ex('Cadeira extensora', 3, 15, 60, null, null, 'bi1'),
                        self::ex('Leg press 45°', 3, 15, 15, null, null, 'bi2'),
                        self::ex('Mesa flexora', 3, 15, 60, null, null, 'bi2'),
                        self::ex('Elevação pélvica', 3, 15, 45),
                        self::ex('Esteira', 1, '20 min', 0, 'Caminhada inclinada (8–12%), ritmo em que dá para falar com esforço.'),
                    ]],
                    ['name' => 'Treino B – Superiores + cardio', 'exercises' => [
                        self::ex('Puxada frontal', 3, 15, 15, null, null, 'bi1'),
                        self::ex('Supino máquina', 3, 15, 60, null, null, 'bi1'),
                        self::ex('Remada baixa', 3, 15, 15, null, null, 'bi2'),
                        self::ex('Desenvolvimento máquina', 3, 15, 60, null, null, 'bi2'),
                        self::sec('Prancha frontal', 3, 30, 30),
                        self::ex('Bicicleta ergométrica', 1, '15 min', 0, 'Intervalado: 30s forte / 60s leve.'),
                    ]],
                ],
            ],
            [
                'key' => 'casa-peso-corporal',
                'name' => 'Em casa – Peso do corpo (sem equipamento)',
                'categories' => ['casa', 'iniciante', 'funcional'],
                'level' => 'Iniciante a intermediário',
                'frequency' => '3x por semana',
                'goal' => 'Manter a forma sem academia',
                'description' => 'Para viagem ou dias sem academia. Só precisa de um espaço de 2 metros e uma cadeira.',
                'aliases' => ['casa', 'sem equipamento', 'viagem', 'home'],
                'days' => [
                    ['name' => 'Treino A – Corpo todo', 'exercises' => [
                        self::ex('Agachamento livre', 4, 20, 45, 'Só o peso do corpo.'),
                        self::ex('Flexão de braço', 4, 'máx', 60, 'Pode apoiar os joelhos.'),
                        self::ex('Afundo alternado', 3, 12, 45, 'Cada perna.'),
                        self::ex('Tríceps no banco', 3, 12, 45, 'Use uma cadeira firme.'),
                        self::ex('Elevação pélvica', 3, 20, 45),
                        self::sec('Prancha frontal', 3, 40, 30),
                    ]],
                    ['name' => 'Treino B – Cardio e core', 'exercises' => [
                        self::sec('Polichinelo', 4, 45, 15, null, 'c1'),
                        self::sec('Burpee', 4, 30, 15, null, 'c1'),
                        self::sec('Escalador (mountain climber)', 4, 30, 15, null, 'c1'),
                        self::sec('Abdominal bicicleta', 4, 30, 60, null, 'c1'),
                        self::ex('Subida no banco (step-up)', 3, 12, 45, 'Cada perna, numa cadeira ou degrau.'),
                        self::sec('Prancha lateral', 3, 30, 30, 'Cada lado.'),
                    ]],
                ],
            ],
            [
                'key' => 'terceira-idade-forca-equilibrio',
                'name' => '60+ – Força e equilíbrio',
                'categories' => ['terceira-idade', 'iniciante'],
                'level' => 'Iniciante',
                'frequency' => '2 a 3x por semana',
                'goal' => 'Força, equilíbrio e autonomia',
                'description' => 'Para alunos acima de 60 anos ou muito destreinados. Movimentos do dia a dia (sentar e levantar, subir degrau) e equilíbrio.',
                'aliases' => ['idoso', 'terceira idade', '60', 'equilibrio'],
                'days' => [
                    ['name' => 'Treino A – Força e equilíbrio', 'exercises' => [
                        self::ex('Bicicleta ergométrica', 1, '8 min', 0, 'Aquecimento leve.'),
                        self::ex('Sentar e levantar da cadeira', 3, 10, 60, 'Sem usar as mãos, se conseguir.'),
                        self::ex('Leg press 45°', 3, 12, 60),
                        self::ex('Remada baixa', 3, 12, 60),
                        self::ex('Supino máquina', 3, 12, 60),
                        self::ex('Panturrilha em pé', 3, 12, 45, 'Apoie as mãos numa barra.'),
                        self::sec('Equilíbrio unipodal', 3, 20, 30, 'Cada perna, perto de um apoio.'),
                    ]],
                    ['name' => 'Treino B – Mobilidade e marcha', 'exercises' => [
                        self::ex('Esteira', 1, '10 min', 0, 'Caminhada em ritmo confortável.'),
                        self::ex('Subida no banco (step-up)', 3, 10, 60, 'Degrau baixo, com apoio.'),
                        self::ex('Cadeira abdutora', 3, 12, 45),
                        self::ex('Puxada frontal', 3, 12, 60),
                        self::ex('Elevação lateral', 2, 12, 45, 'Halteres leves.'),
                        self::ex('Marcha estacionária', 3, 20, 30, '20 passos, joelhos altos.'),
                    ]],
                ],
            ],
            [
                'key' => 'lombar-core-mobilidade',
                'name' => 'Dor lombar – Core e mobilidade',
                'categories' => ['reabilitacao', 'costas'],
                'level' => 'Todos os níveis',
                'frequency' => '3x por semana (pode somar ao treino normal)',
                'goal' => 'Estabilidade do tronco e alívio de dor lombar',
                'description' => 'Exercícios de estabilização (McGill) e mobilidade de quadril. Sem dor durante a execução; se houver dor irradiada para a perna, encaminhar ao médico.',
                'aliases' => ['lombar', 'coluna', 'dor nas costas', 'core'],
                'days' => [
                    ['name' => 'Core e mobilidade', 'exercises' => [
                        self::ex('Gato-camelo (mobilidade)', 2, 10, 30, 'Movimento lento, sem forçar.'),
                        self::ex('Abdominal McGill (curl-up)', 3, 8, 30, 'Segure 8 segundos cada.'),
                        self::sec('Prancha lateral', 3, 20, 30, 'Cada lado; pode apoiar os joelhos.'),
                        self::ex('Perdigueiro (bird dog)', 3, 8, 30, 'Segure 8 segundos, cada lado.'),
                        self::ex('Elevação pélvica', 3, 12, 45),
                        self::ex('Dead bug', 3, 10, 30, 'Lombar colada no chão.'),
                        self::sec('Alongamento de flexores do quadril', 2, 30, 15, 'Cada lado.'),
                    ]],
                ],
            ],
        ]);
    }

    public static function find(string $key): ?array
    {
        foreach (self::all() as $w) {
            if ($w['key'] === $key) {
                return $w;
            }
        }

        return null;
    }
}
