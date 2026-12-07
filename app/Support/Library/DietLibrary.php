<?php

namespace App\Support\Library;

use App\Support\Nutrition;

/**
 * Biblioteca de dietas prontas do ApexPro (cardápios-modelo de um dia).
 * Alimento: [nome, quantidade, proteína g, carboidrato g, gordura g, observação]; as kcal saem dos macros.
 * São modelos: o personal ajusta porções ao aluno (peso, objetivo, rotina) depois de aplicar.
 */
class DietLibrary
{
    public const CATEGORIES = [
        'low-carb' => 'Low carb',
        'high-carb' => 'High carb',
        'cetogenica' => 'Cetogênica',
        'sem-gluten' => 'Zero glúten',
        'sem-lactose' => 'Zero lactose',
        'vegana' => 'Vegana',
        'vegetariana' => 'Vegetariana',
        'emagrecimento' => 'Emagrecimento',
        'hipertrofia' => 'Hipertrofia',
        'equilibrada' => 'Equilibrada',
    ];

    private static function f(string $name, string $qty, float $p, float $c, float $g, ?string $obs = null): array
    {
        return ['name' => $name, 'quantity' => $qty, 'protein' => $p, 'carbs' => $c, 'fat' => $g, 'observation' => $obs];
    }

    private static function m(string $name, string $time, array $foods): array
    {
        return ['name' => $name, 'time' => $time, 'foods' => $foods];
    }

    public static function all(): array
    {
        $salada = self::f('Salada de folhas, tomate e pepino', 'à vontade', 1, 4, 0, 'Temperar com limão e sal.');
        $legumes = self::f('Legumes cozidos (brócolis, cenoura, abobrinha)', '1 xícara (100 g)', 2, 7, 0.3);
        $azeite = self::f('Azeite de oliva', '1 colher de sopa (10 ml)', 0, 0, 9);

        $diets = [
            [
                'key' => 'low-carb-1600',
                'name' => 'Low carb – Emagrecimento',
                'categories' => ['low-carb', 'emagrecimento'],
                'goal' => 'Emagrecimento',
                'description' => 'Carboidrato reduzido (cerca de 100 g/dia), vindo de frutas, legumes e um pouco de tubérculo. Proteína alta para preservar massa magra.',
                'aliases' => ['low carb', 'lowcarb', 'pouco carboidrato'],
                'meals' => [
                    self::m('Café da manhã', '07:00', [
                        self::f('Ovos mexidos', '3 unidades', 18, 1.5, 15, 'Feitos com fio de azeite.'),
                        self::f('Queijo minas frescal', '1 fatia (30 g)', 5, 1, 6),
                        self::f('Morango', '1 xícara (100 g)', 0.7, 7.7, 0.3),
                        self::f('Café sem açúcar', '1 xícara', 0, 0, 0),
                    ]),
                    self::m('Lanche da manhã', '10:00', [
                        self::f('Castanha-do-pará', '3 unidades', 1.7, 1.5, 8),
                        self::f('Maçã', '1 unidade pequena', 0.3, 15, 0),
                    ]),
                    self::m('Almoço', '12:30', [
                        self::f('Frango grelhado', '120 g', 38, 0, 4),
                        self::f('Abóbora cabotiá cozida', '100 g', 1.4, 10, 0.5),
                        $legumes, $salada, $azeite,
                    ]),
                    self::m('Lanche da tarde', '16:00', [
                        self::f('Iogurte natural integral', '1 pote (170 g)', 6, 8, 5),
                        self::f('Chia', '1 colher de sopa (10 g)', 1.7, 4, 3),
                    ]),
                    self::m('Jantar', '19:30', [
                        self::f('Tilápia grelhada', '150 g', 39, 0, 4),
                        self::f('Purê de couve-flor', '150 g', 3, 7, 3),
                        $salada, $azeite,
                    ]),
                ],
            ],
            [
                'key' => 'high-carb-hipertrofia-2800',
                'name' => 'High carb – Ganho de massa',
                'categories' => ['high-carb', 'hipertrofia'],
                'goal' => 'Hipertrofia',
                'description' => 'Carboidrato alto (cerca de 400 g/dia) concentrado antes e depois do treino, para quem treina pesado e quer ganhar peso.',
                'aliases' => ['high carb', 'ganho de massa', 'bulking', 'ganhar peso'],
                'meals' => [
                    self::m('Café da manhã', '07:00', [
                        self::f('Pão francês', '2 unidades', 8, 58, 3),
                        self::f('Ovos', '2 unidades', 12, 1, 10),
                        self::f('Banana', '1 unidade', 1, 18, 0),
                        self::f('Leite desnatado', '1 copo (200 ml)', 6.6, 10, 0.4),
                    ]),
                    self::m('Lanche da manhã', '10:00', [
                        self::f('Aveia em flocos', '4 colheres de sopa (40 g)', 5.5, 23, 3),
                        self::f('Iogurte natural', '1 pote (170 g)', 6, 8, 5),
                        self::f('Mel', '1 colher de sopa', 0, 12, 0),
                    ]),
                    self::m('Almoço', '12:30', [
                        self::f('Arroz branco', '200 g (5 colheres de servir)', 5, 56, 0.4),
                        self::f('Feijão', '1 concha cheia (140 g)', 6.7, 19.6, 0.7),
                        self::f('Patinho moído', '150 g', 42, 0, 11),
                        $salada, $azeite,
                    ]),
                    self::m('Pré-treino', '16:00', [
                        self::f('Tapioca', '3 colheres de sopa de goma (60 g)', 0, 33, 0),
                        self::f('Frango desfiado', '80 g', 25, 0, 2.7),
                        self::f('Banana', '1 unidade', 1, 18, 0),
                    ]),
                    self::m('Pós-treino', '18:30', [
                        self::f('Whey protein', '1 dose (30 g)', 24, 2, 1.5),
                        self::f('Batata-doce', '200 g', 2.6, 40, 0.1),
                    ]),
                    self::m('Jantar', '20:30', [
                        self::f('Macarrão', '150 g cozido', 7.5, 45, 1.5),
                        self::f('Carne vermelha magra (alcatra)', '120 g', 35, 0, 8),
                        $legumes,
                    ]),
                ],
            ],
            [
                'key' => 'cetogenica-1700',
                'name' => 'Cetogênica (até 30 g de carboidrato)',
                'categories' => ['cetogenica', 'low-carb', 'emagrecimento'],
                'goal' => 'Emagrecimento',
                'description' => 'Cetogênica clássica: gordura alta, proteína moderada e carboidrato muito baixo. Exige acompanhamento; não indicada para diabéticos em uso de insulina, gestantes ou com doença renal sem liberação médica.',
                'aliases' => ['cetogenica', 'keto', 'ceto', 'cetogenica'],
                'meals' => [
                    self::m('Café da manhã', '07:30', [
                        self::f('Ovos mexidos na manteiga', '3 unidades', 18, 1.5, 15),
                        self::f('Manteiga', '1 colher de chá (5 g)', 0, 0, 4),
                        self::f('Bacon', '2 fatias (20 g)', 7, 0, 8),
                        self::f('Café sem açúcar', '1 xícara', 0, 0, 0),
                    ]),
                    self::m('Almoço', '12:30', [
                        self::f('Coxa de frango assada com pele', '150 g', 36, 0, 18),
                        self::f('Abobrinha e brócolis refogados', '150 g', 3, 8, 0.5),
                        self::f('Abacate', '100 g', 1.2, 6, 8.4),
                        $azeite,
                    ]),
                    self::m('Lanche da tarde', '16:00', [
                        self::f('Queijo coalho', '50 g', 12, 1, 11),
                        self::f('Castanha-do-pará', '3 unidades', 1.7, 1.5, 8),
                    ]),
                    self::m('Jantar', '19:30', [
                        self::f('Salmão grelhado', '120 g', 27, 0, 15),
                        self::f('Espinafre refogado no azeite', '100 g', 3, 4, 5),
                        $salada,
                    ]),
                ],
            ],
            [
                'key' => 'zero-gluten-1800',
                'name' => 'Zero glúten',
                'categories' => ['sem-gluten', 'equilibrada'],
                'goal' => 'Alimentação sem glúten',
                'description' => 'Sem trigo, centeio, cevada e aveia comum. Usa tapioca, cuscuz, arroz e aveia certificada sem glúten. Conferir rótulos ("não contém glúten").',
                'aliases' => ['sem gluten', 'zero gluten', 'celiaco', 'gluten free'],
                'meals' => [
                    self::m('Café da manhã', '07:00', [
                        self::f('Tapioca', '2 colheres de sopa de goma (40 g)', 0, 22, 0),
                        self::f('Ovos mexidos', '2 unidades', 12, 1, 10),
                        self::f('Mamão', '1 fatia (150 g)', 0.7, 15, 0.2),
                    ]),
                    self::m('Lanche da manhã', '10:00', [
                        self::f('Iogurte natural', '1 pote (170 g)', 6, 8, 5),
                        self::f('Banana', '1 unidade', 1, 18, 0),
                    ]),
                    self::m('Almoço', '12:30', [
                        self::f('Arroz integral', '150 g', 3.9, 39, 1.5),
                        self::f('Feijão', '1 concha (100 g)', 4.8, 14, 0.5),
                        self::f('Frango grelhado', '120 g', 38, 0, 4),
                        $salada, $azeite,
                    ]),
                    self::m('Lanche da tarde', '16:00', [
                        self::f('Cuscuz de milho', '100 g', 2.2, 25, 0.7),
                        self::f('Queijo minas frescal', '1 fatia (30 g)', 5, 1, 6),
                    ]),
                    self::m('Jantar', '19:30', [
                        self::f('Batata inglesa cozida', '150 g', 3, 27, 0),
                        self::f('Carne moída (patinho)', '120 g', 34, 0, 9),
                        $legumes,
                    ]),
                ],
            ],
            [
                'key' => 'zero-lactose-1800',
                'name' => 'Zero lactose',
                'categories' => ['sem-lactose', 'equilibrada'],
                'goal' => 'Alimentação sem lactose',
                'description' => 'Sem leite e derivados comuns. Usa versões "zero lactose" ou bebidas vegetais. Manteiga e queijos curados em pequena quantidade costumam ser tolerados.',
                'aliases' => ['sem lactose', 'zero lactose', 'intolerancia a lactose', 'lactose'],
                'meals' => [
                    self::m('Café da manhã', '07:00', [
                        self::f('Pão integral', '2 fatias', 6, 24, 2),
                        self::f('Ovos', '2 unidades', 12, 1, 10),
                        self::f('Leite zero lactose desnatado', '1 copo (200 ml)', 6.6, 10, 0.4),
                    ]),
                    self::m('Lanche da manhã', '10:00', [
                        self::f('Banana', '1 unidade', 1, 18, 0),
                        self::f('Pasta de amendoim', '1 colher de sopa (15 g)', 4, 3, 7.5),
                    ]),
                    self::m('Almoço', '12:30', [
                        self::f('Arroz', '120 g', 3, 34, 0.3),
                        self::f('Feijão', '1 concha (100 g)', 4.8, 14, 0.5),
                        self::f('Bife de alcatra grelhado', '120 g', 35, 0, 8),
                        $salada, $azeite,
                    ]),
                    self::m('Lanche da tarde', '16:00', [
                        self::f('Iogurte zero lactose', '1 pote (170 g)', 6, 10, 4),
                        self::f('Granola', '2 colheres de sopa (30 g)', 3, 20, 4),
                    ]),
                    self::m('Jantar', '19:30', [
                        self::f('Filé de frango grelhado', '120 g', 38, 0, 4),
                        self::f('Batata-doce', '150 g', 2, 30, 0.1),
                        $legumes,
                    ]),
                ],
            ],
            [
                'key' => 'vegana-2000',
                'name' => 'Vegana',
                'categories' => ['vegana'],
                'goal' => 'Alimentação 100% vegetal',
                'description' => 'Sem nenhum alimento de origem animal. Proteína de leguminosas, tofu e proteína vegetal. Recomendar suplementação de vitamina B12.',
                'aliases' => ['vegana', 'vegano', 'plant based', 'sem origem animal'],
                'meals' => [
                    self::m('Café da manhã', '07:00', [
                        self::f('Aveia em flocos', '4 colheres de sopa (40 g)', 5.5, 23, 3),
                        self::f('Bebida vegetal de soja', '1 copo (200 ml)', 6, 4, 3.6),
                        self::f('Banana', '1 unidade', 1, 18, 0),
                        self::f('Pasta de amendoim', '1 colher de sopa (15 g)', 4, 3, 7.5),
                    ]),
                    self::m('Lanche da manhã', '10:00', [
                        self::f('Maçã', '1 unidade', 0.3, 18, 0),
                        self::f('Castanha de caju', '20 g', 3.6, 6, 9),
                    ]),
                    self::m('Almoço', '12:30', [
                        self::f('Arroz integral', '120 g', 3.1, 31, 1.2),
                        self::f('Feijão preto', '1 concha cheia (140 g)', 6.7, 19.6, 0.7),
                        self::f('Tofu grelhado', '150 g', 12, 3, 7),
                        $salada, $azeite,
                    ]),
                    self::m('Lanche da tarde', '16:00', [
                        self::f('Proteína vegetal (ervilha/arroz)', '1 dose (30 g)', 24, 1, 2),
                        self::f('Frutas vermelhas', '80 g', 0.6, 7, 0.3),
                    ]),
                    self::m('Jantar', '19:30', [
                        self::f('Grão-de-bico cozido', '120 g', 10.7, 32, 3.1),
                        self::f('Quinoa cozida', '100 g', 4.4, 21, 1.9),
                        self::f('Legumes assados', '150 g', 3, 10, 0.5),
                        self::f('Homus', '2 colheres de sopa (40 g)', 3, 6, 4),
                    ]),
                ],
            ],
            [
                'key' => 'vegetariana-1900',
                'name' => 'Vegetariana – ovolacto',
                'categories' => ['vegetariana'],
                'goal' => 'Alimentação sem carne',
                'description' => 'Sem carnes e peixes, com ovos e laticínios. Boa opção para quem quer tirar a carne sem cortar ovos e queijos.',
                'aliases' => ['vegetariana', 'vegetariano', 'ovolacto', 'sem carne'],
                'meals' => [
                    self::m('Café da manhã', '07:00', [
                        self::f('Pão integral', '2 fatias', 6, 24, 2),
                        self::f('Ovos mexidos', '2 unidades', 12, 1, 10),
                        self::f('Mamão', '1 fatia (150 g)', 0.7, 15, 0.2),
                    ]),
                    self::m('Lanche da manhã', '10:00', [
                        self::f('Iogurte grego natural', '1 pote (100 g)', 10, 4, 0, 'Versão sem gordura.'),
                        self::f('Granola', '2 colheres de sopa (30 g)', 3, 20, 4),
                    ]),
                    self::m('Almoço', '12:30', [
                        self::f('Arroz integral', '120 g', 3.1, 31, 1.2),
                        self::f('Lentilha cozida', '1 concha (100 g)', 9, 20, 0.4),
                        self::f('Omelete de 2 ovos com espinafre', '1 unidade', 13, 2, 11),
                        $salada, $azeite,
                    ]),
                    self::m('Lanche da tarde', '16:00', [
                        self::f('Queijo minas frescal', '2 fatias (60 g)', 10, 2, 12),
                        self::f('Banana', '1 unidade', 1, 18, 0),
                    ]),
                    self::m('Jantar', '19:30', [
                        self::f('Macarrão integral', '120 g cozido', 6, 36, 1.2),
                        self::f('Molho de tomate caseiro', '3 colheres de sopa', 1, 6, 1),
                        self::f('Muçarela de búfala', '50 g', 8, 0.5, 10),
                        $legumes,
                    ]),
                ],
            ],
            [
                'key' => 'hipertrofia-high-protein-2500',
                'name' => 'Hipertrofia – Proteína alta',
                'categories' => ['hipertrofia', 'equilibrada'],
                'goal' => 'Hipertrofia',
                'description' => 'Cerca de 2 g de proteína por kg para um aluno de 80 kg, distribuída em 6 refeições, com carboidrato moderado.',
                'aliases' => ['hipertrofia', 'massa muscular', 'proteica', 'high protein'],
                'meals' => [
                    self::m('Café da manhã', '07:00', [
                        self::f('Ovos', '3 unidades', 18, 1.5, 15),
                        self::f('Pão integral', '2 fatias', 6, 24, 2),
                        self::f('Banana', '1 unidade', 1, 18, 0),
                    ]),
                    self::m('Lanche da manhã', '10:00', [
                        self::f('Iogurte grego natural', '1 pote (100 g)', 10, 4, 0),
                        self::f('Aveia em flocos', '3 colheres de sopa (30 g)', 4, 17, 2.5),
                    ]),
                    self::m('Almoço', '12:30', [
                        self::f('Arroz', '150 g', 3.8, 42, 0.3),
                        self::f('Feijão', '1 concha (100 g)', 4.8, 14, 0.5),
                        self::f('Frango grelhado', '150 g', 47, 0, 5),
                        $salada, $azeite,
                    ]),
                    self::m('Pré-treino', '16:00', [
                        self::f('Batata-doce', '150 g', 2, 30, 0.1),
                        self::f('Atum em água', '1 lata (120 g)', 30, 0, 1),
                    ]),
                    self::m('Pós-treino', '18:30', [
                        self::f('Whey protein', '1 dose (30 g)', 24, 2, 1.5),
                        self::f('Fruta (banana ou manga)', '1 porção', 1, 20, 0),
                    ]),
                    self::m('Jantar', '20:30', [
                        self::f('Patinho grelhado', '150 g', 42, 0, 11),
                        self::f('Arroz integral', '100 g', 2.6, 26, 1),
                        $legumes,
                    ]),
                ],
            ],
            [
                'key' => 'emagrecimento-equilibrada-1500',
                'name' => 'Emagrecimento – Equilibrada',
                'categories' => ['emagrecimento', 'equilibrada'],
                'goal' => 'Emagrecimento',
                'description' => 'Déficit moderado sem cortar grupos de alimentos: arroz, feijão, frutas e proteína magra em porções controladas. Fácil de seguir no dia a dia.',
                'aliases' => ['emagrecer', 'emagrecimento', 'deficit', 'perder peso', 'equilibrada'],
                'meals' => [
                    self::m('Café da manhã', '07:00', [
                        self::f('Pão integral', '2 fatias', 6, 24, 2),
                        self::f('Ovo', '1 unidade + 2 claras', 13, 1, 5),
                        self::f('Café com leite desnatado', '1 xícara (150 ml)', 5, 7.5, 0.3),
                    ]),
                    self::m('Lanche da manhã', '10:00', [
                        self::f('Fruta (maçã, pera ou laranja)', '1 unidade', 0.5, 18, 0),
                    ]),
                    self::m('Almoço', '12:30', [
                        self::f('Arroz', '120 g (3 colheres de servir)', 3, 34, 0.3),
                        self::f('Feijão', '1 concha (100 g)', 4.8, 14, 0.5),
                        self::f('Frango grelhado', '120 g', 38, 0, 4),
                        $salada, $legumes, $azeite,
                    ]),
                    self::m('Lanche da tarde', '16:00', [
                        self::f('Iogurte grego natural', '1 pote (100 g)', 10, 4, 0),
                        self::f('Morango', '1 xícara (100 g)', 0.7, 7.7, 0.3),
                        self::f('Granola', '2 colheres de sopa (30 g)', 3, 20, 4),
                    ]),
                    self::m('Jantar', '19:30', [
                        self::f('Omelete de 2 ovos com legumes', '1 unidade', 13, 4, 10),
                        $salada,
                        self::f('Batata-doce', '150 g', 2, 30, 0.1),
                    ]),
                ],
            ],
            [
                'key' => 'mediterranea-2000',
                'name' => 'Mediterrânea',
                'categories' => ['equilibrada'],
                'goal' => 'Saúde cardiovascular e manutenção',
                'description' => 'Peixes, azeite, grãos integrais, leguminosas, frutas e oleaginosas. Boa para manutenção de peso e saúde do coração.',
                'aliases' => ['mediterranea', 'saudavel', 'coracao', 'manutencao'],
                'meals' => [
                    self::m('Café da manhã', '07:00', [
                        self::f('Pão integral', '2 fatias', 6, 24, 2),
                        self::f('Abacate amassado com tomate', '50 g de abacate', 0.6, 4, 4.2),
                        self::f('Ovo cozido', '1 unidade', 6, 0.5, 5),
                    ]),
                    self::m('Lanche da manhã', '10:00', [
                        self::f('Iogurte natural', '1 pote (170 g)', 6, 8, 5),
                        self::f('Nozes', '15 g', 2.3, 2, 9.8),
                    ]),
                    self::m('Almoço', '12:30', [
                        self::f('Salmão grelhado', '120 g', 27, 0, 15),
                        self::f('Arroz integral', '120 g', 3.1, 31, 1.2),
                        self::f('Grão-de-bico na salada', '60 g', 5.3, 16, 1.6),
                        $salada, $azeite,
                    ]),
                    self::m('Lanche da tarde', '16:00', [
                        self::f('Fruta da estação', '1 porção', 0.5, 18, 0),
                        self::f('Queijo branco', '1 fatia (30 g)', 5, 1, 6),
                    ]),
                    self::m('Jantar', '19:30', [
                        self::f('Sopa de lentilha com legumes', '1 prato fundo (300 ml)', 12, 30, 3),
                        self::f('Torrada integral', '1 unidade', 2, 9, 1),
                        $azeite,
                    ]),
                ],
            ],
            [
                'key' => 'jejum-intermitente-16-8',
                'name' => 'Jejum intermitente 16/8',
                'categories' => ['emagrecimento'],
                'goal' => 'Emagrecimento',
                'description' => 'Janela de alimentação das 12h às 20h, três refeições. Fora da janela: água, café e chá sem açúcar. Não indicado para gestantes, diabéticos em uso de medicação ou histórico de compulsão alimentar.',
                'aliases' => ['jejum', 'jejum intermitente', '16/8', '16 8'],
                'meals' => [
                    self::m('Almoço (abre a janela)', '12:00', [
                        self::f('Arroz', '120 g', 3, 34, 0.3),
                        self::f('Feijão', '1 concha (100 g)', 4.8, 14, 0.5),
                        self::f('Bife de patinho grelhado', '150 g', 42, 0, 11),
                        $salada, $azeite,
                    ]),
                    self::m('Lanche', '16:00', [
                        self::f('Iogurte grego natural', '1 pote (100 g)', 10, 4, 0),
                        self::f('Banana', '1 unidade', 1, 18, 0),
                        self::f('Pasta de amendoim', '1 colher de sopa (15 g)', 4, 3, 7.5),
                        self::f('Castanha de caju', '20 g', 3.6, 6, 9),
                    ]),
                    self::m('Jantar (fecha a janela)', '19:30', [
                        self::f('Frango grelhado', '150 g', 47, 0, 5),
                        self::f('Batata-doce', '200 g', 2.6, 40, 0.1),
                        self::f('Arroz integral', '100 g', 2.6, 26, 1),
                        $legumes, $azeite,
                    ]),
                ],
            ],
            [
                'key' => 'definicao-cutting-1800',
                'name' => 'Definição / Cutting (proteína alta)',
                'categories' => ['emagrecimento', 'hipertrofia', 'low-carb'],
                'goal' => 'Definição muscular',
                'description' => 'Para fase de definição de quem já treina: proteína alta, gordura baixa e carboidrato concentrado no pré e pós-treino.',
                'aliases' => ['definicao', 'cutting', 'secar', 'definir'],
                'meals' => [
                    self::m('Café da manhã', '07:00', [
                        self::f('Claras e ovo mexidos', '1 ovo + 3 claras', 17, 1, 5),
                        self::f('Mamão', '1 fatia (150 g)', 0.7, 15, 0.2),
                    ]),
                    self::m('Lanche da manhã', '10:00', [
                        self::f('Whey protein', '1 dose (30 g)', 24, 2, 1.5),
                        self::f('Morango', '1 xícara (100 g)', 0.7, 7.7, 0.3),
                    ]),
                    self::m('Almoço', '12:30', [
                        self::f('Tilápia grelhada', '150 g', 39, 0, 4),
                        self::f('Arroz integral', '100 g', 2.6, 26, 1),
                        $salada, $legumes,
                    ]),
                    self::m('Pré-treino', '16:00', [
                        self::f('Tapioca', '2 colheres de sopa de goma (40 g)', 0, 22, 0),
                        self::f('Frango desfiado', '80 g', 25, 0, 2.7),
                    ]),
                    self::m('Pós-treino', '18:30', [
                        self::f('Whey protein', '1 dose (30 g)', 24, 2, 1.5),
                        self::f('Banana', '1 unidade', 1, 18, 0),
                    ]),
                    self::m('Jantar', '20:30', [
                        self::f('Patinho moído', '120 g', 34, 0, 9),
                        self::f('Abóbora cabotiá cozida', '150 g', 2, 15, 0.7),
                        $salada, $azeite,
                    ]),
                ],
            ],
        ];

        return array_map(function ($d) {
            $d['type'] = 'dieta';
            $t = Nutrition::sumMeals(collect($d['meals'])->map(fn ($m) => (object) ['foods' => array_map(fn ($f) => $f + ['calories' => null], $m['foods'])]));
            // kcal dos alimentos vêm dos macros (4/4/9)
            $d['kcal'] = (int) round(Nutrition::kcalFromMacros($t['protein'], $t['carbs'], $t['fat']));
            $d['macros'] = ['protein' => (int) round($t['protein']), 'carbs' => (int) round($t['carbs']), 'fat' => (int) round($t['fat'])];

            return $d;
        }, $diets);
    }

    public static function find(string $key): ?array
    {
        foreach (self::all() as $d) {
            if ($d['key'] === $key) {
                return $d;
            }
        }

        return null;
    }
}
