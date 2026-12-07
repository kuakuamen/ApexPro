<?php

namespace App\Support;

use App\Models\BodyMeasurement;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Dados da evolução do aluno, usados na tela do personal, no PDF e no assistente do WhatsApp.
 * Inclui todas as medidas (com coxa proximal, medial e distal) e o comparativo entre avaliações.
 */
class EvolutionReport
{
    /**
     * Grupos do comparativo. good: 'down' = diminuir é bom, 'up' = aumentar é bom, null = neutro
     * (circunferências dependem do objetivo do aluno, por isso ficam neutras).
     */
    public const GROUPS = [
        'corpo' => ['title' => 'Composição corporal', 'unit' => '', 'items' => [
            ['weight', 'Peso', 'kg', 'down'],
            ['body_fat', '% de gordura', '%', 'down'],
            ['muscle_mass', 'Massa muscular', 'kg', 'up'],
            ['imc', 'IMC', '', 'down'],
        ]],
        'tronco' => ['title' => 'Tronco', 'unit' => 'cm', 'items' => [
            ['ombro', 'Ombros', 'cm', null],
            ['torax', 'Tórax (peitoral)', 'cm', null],
            ['waist', 'Cintura', 'cm', null],
            ['abdomen', 'Abdômen', 'cm', null],
            ['abdomen_inferior', 'Abdômen inferior', 'cm', null],
            ['hips', 'Quadril', 'cm', null],
        ]],
        'bracos' => ['title' => 'Braços', 'unit' => 'cm', 'items' => [
            ['right_arm', 'Braço direito', 'cm', null],
            ['left_arm', 'Braço esquerdo', 'cm', null],
            ['right_arm_contracted', 'Braço direito contraído', 'cm', null],
            ['left_arm_contracted', 'Braço esquerdo contraído', 'cm', null],
            ['right_forearm', 'Antebraço direito', 'cm', null],
            ['left_forearm', 'Antebraço esquerdo', 'cm', null],
        ]],
        'pernas' => ['title' => 'Pernas', 'unit' => 'cm', 'items' => [
            ['right_thigh', 'Coxa direita', 'cm', null],
            ['left_thigh', 'Coxa esquerda', 'cm', null],
            ['right_thigh_proximal', 'Coxa proximal direita', 'cm', null],
            ['left_thigh_proximal', 'Coxa proximal esquerda', 'cm', null],
            ['right_thigh_medial', 'Coxa medial direita', 'cm', null],
            ['left_thigh_medial', 'Coxa medial esquerda', 'cm', null],
            ['right_thigh_distal', 'Coxa distal direita', 'cm', null],
            ['left_thigh_distal', 'Coxa distal esquerda', 'cm', null],
            ['right_calf', 'Panturrilha direita', 'cm', null],
            ['left_calf', 'Panturrilha esquerda', 'cm', null],
        ]],
        'dobras' => ['title' => 'Dobras cutâneas', 'unit' => 'mm', 'items' => [
            ['subescapular', 'Subescapular', 'mm', 'down'],
            ['tricipital', 'Tricipital', 'mm', 'down'],
            ['bicipital', 'Bicipital', 'mm', 'down'],
            ['toracica', 'Torácica', 'mm', 'down'],
            ['abdominal_fold', 'Abdominal', 'mm', 'down'],
            ['axilar_media', 'Axilar média', 'mm', 'down'],
            ['suprailiaca', 'Supra-ilíaca', 'mm', 'down'],
            ['coxa_fold', 'Coxa', 'mm', 'down'],
            ['panturrilha_fold', 'Panturrilha', 'mm', 'down'],
            ['sum_skinfolds', 'Soma das dobras', 'mm', 'down'],
        ]],
    ];

    /** Linhas do quadro das coxas: [rótulo, campo direito, campo esquerdo]. */
    public const THIGHS = [
        ['Proximal', 'right_thigh_proximal', 'left_thigh_proximal', 'perto do quadril'],
        ['Medial', 'right_thigh_medial', 'left_thigh_medial', 'meio da coxa'],
        ['Distal', 'right_thigh_distal', 'left_thigh_distal', 'perto do joelho'],
        ['Coxa (geral)', 'right_thigh', 'left_thigh', 'medida única'],
    ];

    public static function fields(): array
    {
        $fields = [];
        foreach (self::GROUPS as $g) {
            foreach ($g['items'] as $item) {
                $fields[] = $item[0];
            }
        }

        return $fields;
    }

    /** Avaliações do aluno, da mais antiga para a mais recente. */
    public static function measurements(User $student): Collection
    {
        return BodyMeasurement::where('student_id', $student->id)->orderBy('date')->orderBy('id')->get();
    }

    public static function value(BodyMeasurement $m, string $field): ?float
    {
        if ($field === 'imc') {
            $h = (float) $m->height;
            if ($m->weight === null || $h <= 0) {
                return null;
            }
            $h = $h > 3 ? $h / 100 : $h;

            return round((float) $m->weight / ($h * $h), 1);
        }
        // Tórax e peitoral são a mesma medida: o formulário usa "torax"; "chest" é o campo antigo.
        $v = $field === 'torax' ? ($m->torax ?? $m->chest) : $m->{$field};

        return $v === null || $v === '' ? null : round((float) $v, 2);
    }

    /**
     * Tudo o que a tela e o PDF usam.
     * $fromId/$toId: as duas avaliações que o personal escolheu comparar (padrão: anterior → última).
     */
    public static function build(User $student, ?int $fromId = null, ?int $toId = null): array
    {
        $ms = self::measurements($student);
        $dates = $ms->map(fn ($m) => $m->date?->format('d/m/Y'))->values()->all();

        $series = [];
        foreach (self::fields() as $f) {
            $vals = $ms->map(fn ($m) => self::value($m, $f))->values()->all();
            if (count(array_filter($vals, fn ($v) => $v !== null)) > 0) {
                $series[$f] = $vals;
            }
        }

        $count = $ms->count();
        $last = $ms->last();
        $prev = $count >= 2 ? $ms->get($count - 2) : null;
        $first = $count >= 2 ? $ms->first() : null;

        return [
            'count' => $count,
            'dates' => $dates,
            'series' => $series,
            'first' => $first,
            'prev' => $prev,
            'last' => $last,
            'summary' => self::summary($ms),
            'history' => self::history($ms),
            'vs_prev' => ($prev && $last) ? self::compare($prev, $last) : null,
            'vs_first' => ($first && $last && $count > 2) ? self::compare($first, $last) : null,
            'thighs' => ($prev && $last) ? self::thighs($prev, $last) : null,
            'thighs_first' => ($first && $last && $count > 2) ? self::thighs($first, $last) : null,
            'map' => self::map($series, $first, $prev, $last, $count),
            'evaluations' => $ms->map(fn ($m) => ['id' => $m->id, 'date' => $m->date?->format('d/m/Y')])->values()->all(),
            'pair' => self::pair($ms, $series, $fromId, $toId),
        ];
    }

    public static function summary(Collection $ms): ?array
    {
        if ($ms->count() < 2) {
            return null;
        }
        $last = $ms->last();
        $prev = $ms->get($ms->count() - 2);
        $first = $ms->first();
        $out = ['total' => $ms->count()];
        foreach (['weight' => 1, 'muscle_mass' => 1, 'body_fat' => 2, 'imc' => 1] as $f => $dec) {
            $l = self::value($last, $f);
            $p = self::value($prev, $f);
            $fi = self::value($first, $f);
            $out[$f] = [
                'value' => $l,
                'diff' => ($l !== null && $p !== null) ? round($l - $p, $dec) : null,
                'diff_first' => ($l !== null && $fi !== null) ? round($l - $fi, $dec) : null,
            ];
        }

        return $out;
    }

    public static function history(Collection $ms): array
    {
        return $ms->reverse()->map(function ($m) {
            $fmt = fn ($v) => $v !== null ? number_format($v, 1, ',', '.') : null;

            return [
                'date' => $m->date?->format('d/m/Y'),
                'weight' => $fmt(self::value($m, 'weight')),
                'muscle_mass' => $fmt(self::value($m, 'muscle_mass')),
                'body_fat' => $fmt(self::value($m, 'body_fat')),
                'imc' => $fmt(self::value($m, 'imc')),
                'waist' => $fmt(self::value($m, 'waist')),
                'hips' => $fmt(self::value($m, 'hips')),
                'sum_skinfolds' => $fmt(self::value($m, 'sum_skinfolds')),
            ];
        })->values()->all();
    }

    /** Comparativo entre duas avaliações, por grupo; só entram as medidas com algum valor. */
    public static function compare(BodyMeasurement $a, BodyMeasurement $b): array
    {
        $groups = [];
        foreach (self::GROUPS as $key => $g) {
            $rows = [];
            foreach ($g['items'] as [$field, $label, $unit, $good]) {
                $row = self::row($a, $b, $field, $label, $unit, $good);
                if ($row) {
                    $rows[] = $row;
                }
            }
            if ($rows && $key === 'dobras') {
                // dobras cutâneas: se o aluno tem alguma, mostra todas (as que faltam aparecem com "—")
                $byField = collect($rows)->keyBy('field');
                $rows = array_map(fn ($it) => $byField[$it[0]] ?? self::emptyRow($it[0], $it[1], $it[2]), $g['items']);
            }
            if ($rows) {
                $groups[] = ['key' => $key, 'title' => $g['title'], 'rows' => $rows];
            }
        }

        return [
            'from_date' => $a->date?->format('d/m/Y'),
            'to_date' => $b->date?->format('d/m/Y'),
            'groups' => $groups,
        ];
    }

    public static function emptyRow(string $field, string $label, string $unit): array
    {
        return ['field' => $field, 'label' => $label, 'unit' => $unit, 'prev' => null, 'last' => null, 'delta' => null, 'pct' => null,
            'tone' => 'neutral', 'prev_text' => '—', 'last_text' => '—', 'delta_text' => '—', 'missing' => true];
    }

    /**
     * Comparativo entre as duas avaliações escolhidas (de → até).
     * Sem escolha: a anterior → a última. Se vierem invertidas, troca a ordem.
     */
    public static function pair(Collection $ms, array $series, ?int $fromId, ?int $toId): ?array
    {
        $ms = $ms->values();
        if ($ms->count() < 2) {
            return null;
        }
        $idx = fn (?int $id) => $id ? $ms->search(fn ($m) => $m->id === $id) : false;
        $ti = $idx($toId);
        $ti = $ti === false ? $ms->count() - 1 : $ti;
        $fi = $idx($fromId);
        if ($fi === false || $fi === $ti) {
            $fi = $ti > 0 ? $ti - 1 : 1;
        }
        if ($fi > $ti) {
            [$fi, $ti] = [$ti, $fi];
        }
        $from = $ms[$fi];
        $to = $ms[$ti];

        $kpis = [];
        foreach (['weight' => 1, 'muscle_mass' => 1, 'body_fat' => 2, 'imc' => 1] as $f => $dec) {
            $a = self::value($from, $f);
            $b = self::value($to, $f);
            $kpis[$f] = ['value' => $b, 'from' => $a, 'diff' => ($a !== null && $b !== null) ? round($b - $a, $dec) : null];
        }

        $cmp = self::compare($from, $to);

        return [
            'from_id' => $from->id,
            'to_id' => $to->id,
            'from_index' => $fi,
            'to_index' => $ti,
            'from_date' => $cmp['from_date'],
            'to_date' => $cmp['to_date'],
            'is_default' => $ti === $ms->count() - 1 && $fi === $ti - 1,
            'groups' => $cmp['groups'],
            'kpis' => $kpis,
            'map' => self::mapRows(BodyMap::points($series), $from, $to),
            'since_first' => ($fi > 0) ? self::compare($ms[0], $to) : null,
        ];
    }

    /** Valores de cada ponto do mapa entre duas avaliações. */
    public static function mapRows(array $points, BodyMeasurement $a, BodyMeasurement $b): array
    {
        return array_map(function ($p) use ($a, $b) {
            if ($p['pair']) {
                $p['right'] = self::row($a, $b, $p['fields'][0], $p['label'], 'cm', null);
                $p['left'] = self::row($a, $b, $p['fields'][1], $p['label'], 'cm', null);
            } else {
                $p['value'] = self::row($a, $b, $p['fields'][0], $p['label'], 'cm', null);
            }

            return $p;
        }, $points);
    }

    public static function row(BodyMeasurement $a, BodyMeasurement $b, string $field, string $label, string $unit, ?string $good): ?array
    {
        $p = self::value($a, $field);
        $l = self::value($b, $field);
        if ($p === null && $l === null) {
            return null;
        }
        $d = ($p !== null && $l !== null) ? round($l - $p, 2) : null;
        $pct = ($d !== null && $p) ? round($d / $p * 100, 1) : null;

        $tone = 'neutral';
        if ($d !== null && abs($d) >= 0.05 && $good) {
            $tone = (($good === 'down') === ($d < 0)) ? 'good' : 'bad';
        }

        return [
            'field' => $field,
            'label' => $label,
            'unit' => $unit,
            'prev' => $p,
            'last' => $l,
            'delta' => $d,
            'pct' => $pct,
            'tone' => $tone,
            'prev_text' => self::num($p),
            'last_text' => self::num($l),
            'delta_text' => self::delta($d),
        ];
    }

    /**
     * Mapa de medidas do corpo: desenho com os pontos numerados + valores de cada ponto
     * (tronco = valor único; braços e pernas = direito e esquerdo), vs. anterior e vs. primeira.
     */
    public static function map(array $series, ?BodyMeasurement $first, ?BodyMeasurement $prev, ?BodyMeasurement $last, int $count): ?array
    {
        $points = BodyMap::points($series);
        if (! $points || ! $prev || ! $last) {
            return null;
        }
        $rows = function (BodyMeasurement $a, BodyMeasurement $b) use ($points) {
            return array_map(function ($p) use ($a, $b) {
                $r = $p;
                if ($p['pair']) {
                    $r['right'] = self::row($a, $b, $p['fields'][0], $p['label'], 'cm', null);
                    $r['left'] = self::row($a, $b, $p['fields'][1], $p['label'], 'cm', null);
                } else {
                    $r['value'] = self::row($a, $b, $p['fields'][0], $p['label'], 'cm', null);
                }

                return $r;
            }, $points);
        };

        return [
            'svg' => BodyMap::svg($points),
            'groups' => BodyMap::GROUP_TITLES,
            'prev' => $rows($prev, $last),
            'first' => ($first && $count > 2) ? $rows($first, $last) : null,
        ];
    }

    /** Quadro das coxas: direita e esquerda, proximal/medial/distal. */
    public static function thighs(BodyMeasurement $a, BodyMeasurement $b): ?array
    {
        $rows = [];
        foreach (self::THIGHS as [$label, $right, $left, $hint]) {
            $r = self::row($a, $b, $right, $label, 'cm', null);
            $l = self::row($a, $b, $left, $label, 'cm', null);
            if ($r || $l) {
                $rows[] = ['label' => $label, 'hint' => $hint, 'right' => $r, 'left' => $l];
            }
        }

        return $rows ?: null;
    }

    public static function num(?float $v): string
    {
        return $v === null ? '—' : number_format($v, 1, ',', '.');
    }

    public static function delta(?float $d): string
    {
        if ($d === null) {
            return '—';
        }
        if (abs($d) < 0.05) {
            return '=';
        }

        return ($d > 0 ? '+' : '−') . number_format(abs($d), 1, ',', '.');
    }

    /** Formato antigo do comparativo (chaves prev/last por campo), mantido para o assistente do WhatsApp. */
    public static function legacyComparison(array $report): ?array
    {
        if (! $report['prev'] || ! $report['last']) {
            return null;
        }
        $prev = $last = [];
        foreach (self::fields() as $f) {
            if ($f === 'imc') {
                continue;
            }
            $prev[$f] = self::value($report['prev'], $f);
            $last[$f] = self::value($report['last'], $f);
        }
        $prev['chest'] = $report['prev']->chest !== null ? (float) $report['prev']->chest : null;
        $last['chest'] = $report['last']->chest !== null ? (float) $report['last']->chest : null;

        return [
            'prev_date' => $report['prev']->date?->format('d/m/Y'),
            'last_date' => $report['last']->date?->format('d/m/Y'),
            'prev' => $prev,
            'last' => $last,
        ];
    }
}
