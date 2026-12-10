<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Desenho do alimento para o PDF da dieta: acha pelo nome ("Peito de frango grelhado" → 🍗) e devolve a
 * imagem pronta (data URI). Ícones em resources/pdf/food-icons (Twemoji, ver CREDITOS.md).
 */
class FoodIcon
{
    /** Palavra-chave (sem acento, minúsculas) => ícone. A ordem importa: o mais específico vem antes. */
    private const RULES = [
        'batata doce' => '1f360', 'batata-doce' => '1f360', 'inhame' => '1f360', 'mandioca' => '1f360', 'aipim' => '1f360', 'macaxeira' => '1f360', 'abobora' => '1f360', 'cara ' => '1f360',
        'pao de queijo' => '1f9c0', 'leite de coco' => '1f965', 'agua de coco' => '1f965', 'pasta de amendoim' => '1f95c',
        'peito de peru' => '1f953', 'presunto' => '1f953', 'bacon' => '1f953', 'linguica' => '1f953', 'salsicha' => '1f953', 'blanquet' => '1f953',
        'creme de arroz' => '1f963', 'arroz' => '1f35a', 'feijao' => '1fad8', 'lentilha' => '1fad8', 'grao de bico' => '1fad8', 'ervilha' => '1fad8', 'soja' => '1fad8',
        'frango' => '1f357', 'sobrecoxa' => '1f357', 'coxa' => '1f357', 'galinha' => '1f357',
        'camarao' => '1f364', 'sushi' => '1f363', 'peixe' => '1f41f', 'tilapia' => '1f41f', 'salmao' => '1f41f', 'atum' => '1f41f', 'sardinha' => '1f41f', 'merluza' => '1f41f', 'pescada' => '1f41f', 'bacalhau' => '1f41f',
        'hamburguer' => '1f354', 'carne' => '1f969', 'patinho' => '1f969', 'alcatra' => '1f969', 'file mignon' => '1f969', 'bife' => '1f969', 'contrafile' => '1f969', 'picanha' => '1f969', 'maminha' => '1f969', 'musculo' => '1f969', 'acem' => '1f969', 'lombo' => '1f969', 'suino' => '1f969', 'figado' => '1f969', 'coxao' => '1f969', 'fraldinha' => '1f969',
        'omelete' => '1f95a', 'ovo' => '1f95a', 'clara' => '1f95a', 'gema' => '1f95a',
        'panqueca' => '1f95e', 'crepioca' => '1f95e', 'waffle' => '1f9c7', 'tapioca' => '1fad3', 'wrap' => '1fad3', 'rap10' => '1fad3', 'tortilha' => '1fad3', 'cuscuz' => '1f33d',
        'sanduiche' => '1f96a', 'torrada' => '1f35e', 'pao' => '1f35e', 'bisnaguinha' => '1f35e', 'biscoito' => '1f35e', 'bolacha' => '1f35e', 'cream cracker' => '1f35e', 'rosquinha' => '1f35e', 'bolo' => '1f370',
        'batata' => '1f954', 'pure' => '1f954',
        'macarrao' => '1f35d', 'massa' => '1f35d', 'espaguete' => '1f35d', 'lasanha' => '1f35d', 'nhoque' => '1f35d', 'macadamia' => '1f330',
        'banana' => '1f34c', 'maca' => '1f34e', 'laranja' => '1f34a', 'tangerina' => '1f34a', 'mexerica' => '1f34a', 'bergamota' => '1f34a', 'morango' => '1f353', 'uva' => '1f347', 'abacaxi' => '1f34d', 'manga' => '1f96d', 'mamao' => '1f96d', 'papaya' => '1f96d', 'melancia' => '1f349', 'melao' => '1f348', 'pera' => '1f350', 'kiwi' => '1f95d', 'abacate' => '1f951', 'limao' => '1f34b', 'coco' => '1f965', 'mirtilo' => '1fad0', 'blueberry' => '1fad0', 'acai' => '1fad0', 'frutas vermelhas' => '1f352', 'cereja' => '1f352', 'pessego' => '1f351', 'goiaba' => '1f350', 'fruta' => '1f34e',
        'whey' => '1f964', 'proteina em po' => '1f964', 'albumina' => '1f964', 'shake' => '1f964', 'vitamina' => '1f964', 'smoothie' => '1f964', 'creatina' => '1f48a', 'capsula' => '1f48a', 'suplemento' => '1f48a', 'multivitaminico' => '1f48a', 'omega' => '1f48a', 'cafeina' => '1f48a', 'medicac' => '1f48a', 'remedio' => '1f48a', 'tirzepatida' => '1f48a', 'tizerpatida' => '1f48a',
        'requeijao' => '1f9c0', 'queijo' => '1f9c0', 'ricota' => '1f9c0', 'cottage' => '1f9c0', 'mussarela' => '1f9c0', 'muçarela' => '1f9c0', 'manteiga' => '1f9c8', 'margarina' => '1f9c8', 'ghee' => '1f9c8',
        'iogurte' => '1f95b', 'leite' => '1f95b', 'kefir' => '1f95b', 'coalhada' => '1f95b',
        'cafe' => '2615', 'cha ' => '1f375', 'cha de' => '1f375', 'mel' => '1f36f', 'geleia' => '1f36f',
        'aveia' => '1f963', 'granola' => '1f963', 'cereal' => '1f963', 'chia' => '1f963', 'linhaca' => '1f963', 'farelo' => '1f963', 'mingau' => '1f963', 'psyllium' => '1f963', 'quinoa' => '1f963',
        'amendoim' => '1f95c', 'castanha' => '1f330', 'nozes' => '1f330', 'amendoa' => '1f330', 'avela' => '1f330', 'mix de' => '1f330', 'oleaginosa' => '1f330',
        'chocolate' => '1f36b', 'cacau' => '1f36b', 'sorvete' => '1f366', 'pipoca' => '1f37f', 'barra de proteina' => '1f36b', 'barrinha' => '1f36b',
        'salada' => '1f957', 'alface' => '1f957', 'rucula' => '1f957', 'agriao' => '1f957', 'couve' => '1f957', 'espinafre' => '1f957', 'repolho' => '1f957', 'folhas' => '1f957', 'verdura' => '1f957', 'legume' => '1f966', 'vegeta' => '1f966',
        'brocolis' => '1f966', 'couve-flor' => '1f966', 'couve flor' => '1f966', 'vagem' => '1f966', 'chuchu' => '1f966', 'cenoura' => '1f955', 'beterraba' => '1f955', 'tomate' => '1f345', 'pepino' => '1f952', 'abobrinha' => '1f952', 'quiabo' => '1f952', 'milho' => '1f33d', 'cebola' => '1f9c5', 'alho' => '1f9c4', 'cogumelo' => '1f344', 'champignon' => '1f344', 'pimentao' => '1fad1', 'berinjela' => '1f346',
        'azeite' => '1fad2', 'azeitona' => '1fad2', 'oleo' => '1fad2',
        'sopa' => '1f372', 'caldo' => '1f372', 'escondidinho' => '1f372', 'taco' => '1f32e',
        'suco' => '1f9c3', 'agua' => '1f4a7', 'isotonico' => '1f9c3', 'refrigerante' => '1f9c3',
    ];

    private const FALLBACK = '1f37d';

    private static array $cache = [];

    /** Código do ícone para o nome do alimento (sempre devolve um; sem palavra conhecida, o prato com talheres). */
    public static function code(?string $name): string
    {
        $n = ' ' . Str::lower(Str::ascii((string) $name)) . ' ';
        $n = preg_replace('/[^a-z0-9\- ]+/', ' ', $n);
        foreach (self::RULES as $word => $code) {
            $w = Str::lower(Str::ascii($word));
            // começa no início de uma palavra (evita "pera" em "operacao", "ovo" em "novo")
            if (preg_match('/(?<![a-z])' . preg_quote(rtrim($w), '/') . (str_ends_with($w, ' ') ? '(?![a-z])' : '') . '/', $n)) {
                return $code;
            }
        }

        return self::FALLBACK;
    }

    /** Imagem do ícone pronta para o <img> do PDF. */
    public static function dataUri(?string $name): ?string
    {
        $code = self::code($name);
        if (! array_key_exists($code, self::$cache)) {
            $path = resource_path('pdf/food-icons/' . $code . '.png');
            self::$cache[$code] = is_file($path) ? 'data:image/png;base64,' . base64_encode(file_get_contents($path)) : null;
        }

        return self::$cache[$code];
    }
}
