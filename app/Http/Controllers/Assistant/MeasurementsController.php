<?php

namespace App\Http\Controllers\Assistant;

use App\Helpers\ImageHelper;
use App\Http\Controllers\Assistant\Concerns\AssistantHelpers;
use App\Http\Controllers\PersonalController;
use App\Models\BodyMeasurement;
use App\Models\User;
use App\Services\BodyCompositionService;
use App\Support\EvolutionReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Avaliação física pelo WhatsApp: medidas, dobras, protocolo de % de gordura, anamnese e fotos.
 * Estende o PersonalController para usar exatamente o mesmo cálculo de composição corporal do painel.
 */
class MeasurementsController extends PersonalController
{
    use AssistantHelpers;

    /** Dobras exigidas por protocolo (Pollock 7 exige as 7 no assistente para não calcular com dobra faltando). */
    private const PROTOCOL_FOLDS = [
        'guedes'   => [
            'M' => ['tricipital', 'suprailiaca', 'abdominal_fold'],
            'F' => ['subescapular', 'suprailiaca', 'coxa_fold'],
        ],
        'pollock3' => [
            'M' => ['toracica', 'abdominal_fold', 'coxa_fold'],
            'F' => ['tricipital', 'suprailiaca', 'coxa_fold'],
        ],
        'pollock7' => ['tricipital', 'subescapular', 'toracica', 'axilar_media', 'abdominal_fold', 'suprailiaca', 'coxa_fold'],
    ];

    private const SKINFOLDS = ['subescapular', 'tricipital', 'bicipital', 'toracica', 'abdominal_fold', 'axilar_media', 'suprailiaca', 'coxa_fold', 'panturrilha_fold'];

    private const PROTOCOLS = ['guedes' => 'Guedes', 'pollock3' => 'Pollock 3', 'pollock7' => 'Pollock 7'];

    private const TEXTS = ['notes' => 'Observações', 'injuries' => 'Lesões', 'medications' => 'Medicamentos', 'surgeries' => 'Cirurgias',
        'pain_points' => 'Dores', 'habits' => 'Hábitos', 'goal' => 'Objetivo'];

    private const PHOTO_SLOTS = ['photo_front', 'photo_side_right', 'photo_side_left', 'photo_back'];

    public function index(int $student)
    {
        $s = $this->ownStudent($student);

        $items = $s->measurements()->latest('date')->latest('id')->limit(30)->get()
            ->map(fn (BodyMeasurement $m) => [
                'id' => $m->id,
                'date' => $m->date?->format('Y-m-d'),
                'weight' => $m->weight,
                'body_fat' => $m->body_fat,
                'lean_mass' => $m->muscle_mass,
                'protocol' => $m->selected_protocol,
                'photos' => $this->photoSlotsPresent($m),
            ]);

        return $this->ok(['student_id' => $s->id, 'measurements' => $items]);
    }

    public function show(int $measurement)
    {
        $m = $this->ownMeasurement($measurement);
        $data = $m->only(array_merge($m->getFillable(), ['id']));
        foreach (array_merge(self::PHOTO_SLOTS, ['photo_side', 'extra_photos']) as $col) {
            unset($data[$col]); // caminhos internos não saem da API
        }
        $data['date'] = $m->date?->format('Y-m-d');
        $data['photos'] = $this->photoSlotsPresent($m);

        return $this->ok(['measurement' => $data]);
    }

    /**
     * Calcula os três protocolos sem salvar, para o personal escolher.
     * Entrada: weight + dobras (mm). Sexo e idade vêm do cadastro do aluno.
     */
    public function preview(Request $request, int $student)
    {
        $s = $this->ownStudent($student);
        $this->normalizeDecimalInput($request);
        $data = $request->validate(['weight' => 'required|numeric|min:20|max:400'] + $this->skinfoldRules());

        if (!$s->birth_date) {
            return $this->fail('missing_birth_date', 'O aluno está sem data de nascimento no cadastro; a idade é necessária para os protocolos.');
        }

        $calc = $data;
        $this->calculateBodyComposition($calc, $s);

        return $this->ok([
            'student' => ['id' => $s->id, 'name' => $s->name, 'gender' => $s->gender, 'age' => $s->birth_date->age],
            'protocols' => $this->protocolTable($calc, $s),
        ]);
    }

    /**
     * Registra a avaliação (mesmos campos do formulário web) + protocolo escolhido + fotos opcionais.
     * protocol: guedes | pollock3 | pollock7 | none
     */
    public function store(Request $request, int $student)
    {
        $s = $this->ownStudent($student);
        $this->normalizeDecimalInput($request);

        $validated = $request->validate([
            'date' => 'nullable|date',
            'protocol' => 'required|in:guedes,pollock3,pollock7,none',
            'weight' => 'nullable|numeric|min:20|max:400',
            'height' => 'nullable|numeric|min:80|max:260',
            'chest' => 'nullable|numeric', 'left_arm' => 'nullable|numeric', 'right_arm' => 'nullable|numeric',
            'waist' => 'nullable|numeric', 'abdomen' => 'nullable|numeric', 'hips' => 'nullable|numeric',
            'left_thigh' => 'nullable|numeric', 'right_thigh' => 'nullable|numeric',
            'left_calf' => 'nullable|numeric', 'right_calf' => 'nullable|numeric',
            'ombro' => 'nullable|numeric', 'torax' => 'nullable|numeric', 'abdomen_inferior' => 'nullable|numeric',
            'left_arm_contracted' => 'nullable|numeric', 'right_arm_contracted' => 'nullable|numeric',
            'left_forearm' => 'nullable|numeric', 'right_forearm' => 'nullable|numeric',
            'left_thigh_proximal' => 'nullable|numeric', 'left_thigh_medial' => 'nullable|numeric', 'left_thigh_distal' => 'nullable|numeric',
            'right_thigh_proximal' => 'nullable|numeric', 'right_thigh_medial' => 'nullable|numeric', 'right_thigh_distal' => 'nullable|numeric',
            'notes' => 'nullable|string|max:2000',
            // Anamnese (mesmos campos do painel; usada pela avaliação com IA)
            'injuries' => 'nullable|string|max:2000',
            'medications' => 'nullable|string|max:2000',
            'surgeries' => 'nullable|string|max:2000',
            'pain_points' => 'nullable|string|max:2000',
            'habits' => 'nullable|string|max:2000',
            'goal' => 'nullable|string|max:255',
            // Fotos (multipart)
            'photo_front' => 'nullable|image|max:5120',
            'photo_side_right' => 'nullable|image|max:5120',
            'photo_side_left' => 'nullable|image|max:5120',
            'photo_back' => 'nullable|image|max:5120',
            'photo_extra' => 'nullable|array|max:5',
            'photo_extra.*' => 'nullable|image|max:5120',
        ] + $this->skinfoldRules());

        $protocol = $validated['protocol'];
        unset($validated['protocol']);
        $data = collect($validated)->except(array_merge(self::PHOTO_SLOTS, ['photo_extra']))->all();
        $data['date'] = $data['date'] ?? now('America/Sao_Paulo')->toDateString();
        $data['student_id'] = $s->id;
        $data['professional_id'] = Auth::id();

        $sum = 0;
        foreach (self::SKINFOLDS as $k) {
            $sum += (float) ($data[$k] ?? 0);
        }
        if ($sum > 0) {
            $data['sum_skinfolds'] = $sum;
        }

        if ($protocol !== 'none') {
            if (empty($data['weight'])) {
                return $this->fail('missing_weight', 'Informe o peso para calcular o percentual de gordura.');
            }
            if (!$s->birth_date) {
                return $this->fail('missing_birth_date', 'O aluno está sem data de nascimento; cadastre antes de calcular.');
            }

            $missing = $this->missingFolds($protocol, $data, $s);
            if (!empty($missing)) {
                return $this->fail('missing_skinfolds', 'Faltam dobras para o protocolo escolhido.', 422, [
                    'protocol' => $protocol,
                    'missing' => $missing,
                ]);
            }

            $this->calculateBodyComposition($data, $s);

            $fat = $data["{$protocol}_fat_pct"] ?? null;
            $lean = $data["{$protocol}_lean_mass"] ?? null;
            if ($fat === null) {
                return $this->fail('protocol_unavailable', 'Não foi possível calcular esse protocolo com os dados do aluno (confira o sexo no cadastro).');
            }

            $data['selected_protocol'] = $protocol;
            $data['body_fat'] = round((float) $fat, 2);
            $data['muscle_mass'] = $lean !== null ? round((float) $lean, 2) : null;
        } else {
            $data['selected_protocol'] = null;
        }

        foreach (self::PHOTO_SLOTS as $slot) {
            if ($request->hasFile($slot)) {
                $data[$slot] = ImageHelper::compressAndStore($request->file($slot), 'assessments', 'private');
            }
        }
        if ($request->hasFile('photo_extra')) {
            $data['extra_photos'] = collect($request->file('photo_extra'))
                ->map(fn ($f) => ImageHelper::compressAndStore($f, 'assessments', 'private'))
                ->values()
                ->all();
        }

        $m = BodyMeasurement::create($data);

        return $this->ok([
            'measurement_id' => $m->id,
            'date' => $m->date?->format('Y-m-d'),
            'protocol' => $m->selected_protocol,
            'body_fat' => $m->body_fat,
            'lean_mass' => $m->muscle_mass,
            'fat_mass' => $protocol !== 'none' ? ($data["{$protocol}_fat_mass"] ?? null) : null,
            'all_protocols' => $protocol !== 'none' ? $this->protocolTable($data, $s) : null,
            'photos' => $this->photoSlotsPresent($m),
        ], 201);
    }

    /** Acrescenta fotos a uma avaliação já registrada (o personal costuma mandar as fotos depois das medidas). */
    public function addPhotos(Request $request, int $measurement)
    {
        $m = $this->ownMeasurement($measurement);
        $request->validate([
            'photo_front' => 'nullable|image|max:5120',
            'photo_side_right' => 'nullable|image|max:5120',
            'photo_side_left' => 'nullable|image|max:5120',
            'photo_back' => 'nullable|image|max:5120',
            'photo_extra' => 'nullable|array|max:5',
            'photo_extra.*' => 'nullable|image|max:5120',
        ]);

        $updates = [];
        foreach (self::PHOTO_SLOTS as $slot) {
            if ($request->hasFile($slot)) {
                $updates[$slot] = ImageHelper::compressAndStore($request->file($slot), 'assessments', 'private');
            }
        }
        if ($request->hasFile('photo_extra')) {
            $extras = is_array($m->extra_photos) ? $m->extra_photos : [];
            foreach ($request->file('photo_extra') as $f) {
                $extras[] = ImageHelper::compressAndStore($f, 'assessments', 'private');
            }
            if (count($extras) > 9) {
                return $this->fail('too_many_photos', 'Limite de 9 fotos extras por avaliação.');
            }
            $updates['extra_photos'] = $extras;
        }

        if (empty($updates)) {
            return $this->fail('no_photos', 'Nenhuma foto recebida.');
        }

        $m->update($updates);

        return $this->ok(['measurement_id' => $m->id, 'photos' => $this->photoSlotsPresent($m->fresh())]);
    }

    /**
     * Corrige uma avaliação já gravada: só os campos citados mudam (null apaga o valor). As fotos não são tocadas.
     * Mudou peso, dobra ou protocolo: o % de gordura é refeito com o cálculo do painel.
     */
    public function edit(Request $request, int $measurement)
    {
        return $this->ok($this->correct($request, $measurement, true));
    }

    public function previewEdit(Request $request, int $measurement)
    {
        return $this->ok($this->correct($request, $measurement, false));
    }

    private function correct(Request $request, int $id, bool $save): array
    {
        $m = $this->ownMeasurement($id);
        $s = $m->student;
        $labels = $this->fieldLabels();
        $numeric = array_diff(array_keys($labels), ['body_fat', 'muscle_mass', 'sum_skinfolds']);
        $this->onlyFields($request, array_merge($numeric, array_keys(self::TEXTS), ['date', 'protocol']));
        $this->normalizeDecimalInput($request);
        if (is_numeric($h = $request->input('height')) && $h > 0 && $h < 3) {
            $request->merge(['height' => round($h * 100, 1)]); // 1,75 quer dizer 175 cm, como no painel
        }
        $v = $request->validate(['date' => 'sometimes|required|date', 'protocol' => 'sometimes|required|in:guedes,pollock3,pollock7',
            'weight' => 'nullable|numeric|min:20|max:400', 'height' => 'nullable|numeric|min:80|max:260', 'goal' => 'nullable|string|max:255']
            + $this->skinfoldRules()
            + array_fill_keys(array_keys(self::TEXTS), 'nullable|string|max:2000')
            + array_fill_keys($numeric, 'nullable|numeric|min:1|max:300'));

        $protocol = $v['protocol'] ?? $this->usedProtocol($m);
        $data = array_diff_key($v, ['protocol' => 1]);
        $warnings = [];

        if (array_intersect(array_keys($v), array_merge(self::SKINFOLDS, ['weight', 'protocol']))) {
            $all = $data + $m->only(array_merge(self::SKINFOLDS, ['weight']));
            if (array_intersect(array_keys($v), self::SKINFOLDS)) {
                $data['sum_skinfolds'] = array_sum(array_map(fn ($k) => (float) $all[$k], self::SKINFOLDS)) ?: null;
            }
            if ($protocol) {
                if (empty($all['weight'])) {
                    abort($this->fail('missing_weight', 'Sem o peso não dá para refazer o percentual de gordura.'));
                }
                if (! $s->birth_date) {
                    abort($this->fail('missing_birth_date', 'O aluno está sem data de nascimento; cadastre antes de recalcular.'));
                }
                if ($missing = $this->missingFolds($protocol, $all, $s)) {
                    abort($this->fail('missing_skinfolds', 'Faltam dobras para o protocolo ' . self::PROTOCOLS[$protocol] . '.', 422, ['protocol' => $protocol, 'missing' => $missing]));
                }
            }
            $calc = $all;
            $this->calculateBodyComposition($calc, $s);
            foreach (array_keys(self::PROTOCOLS) as $p) {
                foreach (['density', 'fat_pct', 'fat_mass', 'lean_mass'] as $c) {
                    $data["{$p}_{$c}"] = $calc["{$p}_{$c}"] ?? null; // dobra que faltou não deixa resultado antigo
                }
            }
            if ($protocol) {
                if ($data["{$protocol}_fat_pct"] === null) {
                    abort($this->fail('protocol_unavailable', 'Não foi possível calcular esse protocolo com os dados do aluno (confira o sexo no cadastro).'));
                }
                $data['body_fat'] = $data["{$protocol}_fat_pct"];
                $data['muscle_mass'] = $data["{$protocol}_lean_mass"];
                if (isset($v['protocol'])) {
                    $data['selected_protocol'] = $protocol;
                }
                if ($s->birth_date->age !== (int) $s->birth_date->diffInYears($v['date'] ?? $m->date)) {
                    $warnings[] = 'O aluno fez aniversário depois desta avaliação: o cálculo usa a idade de hoje, como no painel';
                }
            } elseif ($m->body_fat !== null) {
                $warnings[] = 'O % de gordura desta avaliação não veio de um protocolo do sistema e fica como está. Para recalcular, diga o protocolo';
            }
        }

        // Grava e lê de volta para mostrar o que realmente fica no banco; na prévia, desfaz.
        $before = $m->replicate();
        DB::beginTransaction();
        try {
            $m->update($data);
            $after = $m->fresh();
        } finally {
            $save ? DB::commit() : DB::rollBack();
        }

        $changes = [];
        if ($before->date?->toDateString() !== $after->date?->toDateString()) {
            $changes[] = 'Data: ' . $before->date?->format('d/m/Y') . ' → ' . $after->date?->format('d/m/Y');
        }
        foreach ($labels as $f => [$label, $unit]) {
            if (round((float) $before->$f, 2) !== round((float) $after->$f, 2)) {
                $changes[] = "{$label}: " . $this->number($before->$f, $unit) . ' → ' . $this->number($after->$f, $unit);
            }
        }
        foreach (self::TEXTS as $f => $label) {
            if ((string) $before->$f !== (string) $after->$f) {
                $changes[] = "{$label}: " . ($before->$f ?: 'vazio') . ' → ' . ($after->$f ?: 'vazio');
            }
        }
        if (isset($v['protocol']) && $before->selected_protocol !== $protocol) {
            $changes[] = 'Protocolo: ' . self::PROTOCOLS[$protocol];
        }
        if (! $changes && ! $save) {
            abort($this->fail('no_changes', 'Nada mudaria: a avaliação já está com esses valores.'));
        }

        return [
            'measurement_id' => $m->id,
            'title' => "{$s->name}, avaliação de " . $before->date?->format('d/m/Y'),
            'changes' => $changes,
            'warnings' => array_merge($warnings, $save ? [] : ['As fotos e as outras medidas ficam como estão']),
            'protocol' => $protocol,
        ];
    }

    /**
     * Protocolo usado no % gravado. O formulário do painel não guarda a escolha, só o resultado:
     * vale o protocolo cujo resultado é igual ao % da avaliação.
     */
    private function usedProtocol(BodyMeasurement $m): ?string
    {
        if (isset(self::PROTOCOLS[$m->selected_protocol])) {
            return $m->selected_protocol;
        }
        if ($m->body_fat === null) {
            return null;
        }
        $same = array_filter(array_keys(self::PROTOCOLS), fn ($p) => $m->{"{$p}_fat_pct"} !== null && abs((float) $m->{"{$p}_fat_pct"} - (float) $m->body_fat) < 0.006);

        return count($same) === 1 ? reset($same) : null;
    }

    /** @return array<string, array{0: string, 1: string}> campo => [nome em português, unidade] */
    private function fieldLabels(): array
    {
        $out = ['weight' => ['Peso', 'kg'], 'height' => ['Altura', 'cm'], 'chest' => ['Peito', 'cm'], 'body_fat' => ['% de gordura', '%'], 'muscle_mass' => ['Massa magra', 'kg']];
        foreach (EvolutionReport::GROUPS as $key => $g) {
            foreach ($key === 'corpo' ? [] : $g['items'] as [$f, $label, $unit]) {
                $out[$f] = [$key === 'dobras' && $f !== 'sum_skinfolds' ? 'Dobra ' . mb_strtolower($label) : $label, $unit];
            }
        }

        return $out;
    }

    private function number(mixed $v, string $unit): string
    {
        return $v === null ? 'vazio' : rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',') . ($unit === '%' ? '%' : " {$unit}");
    }

    public function destroy(int $measurement)
    {
        $m = $this->ownMeasurement($measurement);
        $this->destroyMeasurement($m); // mesma rotina do painel (apaga o registro)

        return $this->ok(['deleted_measurement_id' => $measurement]);
    }

    private function ownMeasurement(int $id): BodyMeasurement
    {
        $m = BodyMeasurement::find($id);
        if (!$m) {
            abort(response()->json(['ok' => false, 'error' => 'measurement_not_found', 'message' => 'Avaliação não encontrada.'], 404));
        }
        $this->ownStudent($m->student_id);

        return $m;
    }

    private function skinfoldRules(): array
    {
        return collect(self::SKINFOLDS)->mapWithKeys(fn ($k) => [$k => 'nullable|numeric|min:1|max:90'])->all();
    }

    private function genderKey(User $s): string
    {
        return in_array(mb_strtolower((string) $s->gender), ['m', 'masculino', 'male', 'homem'], true) ? 'M' : 'F';
    }

    private function requiredFolds(string $protocol, User $s): array
    {
        $req = self::PROTOCOL_FOLDS[$protocol];

        return isset($req['M']) ? $req[$this->genderKey($s)] : $req;
    }

    private function missingFolds(string $protocol, array $data, User $s): array
    {
        return array_values(array_filter(
            $this->requiredFolds($protocol, $s),
            fn ($k) => empty($data[$k]) || (float) $data[$k] <= 0
        ));
    }

    private function protocolTable(array $calc, User $s): array
    {
        $out = [];
        foreach (['guedes' => 'Guedes (3 dobras)', 'pollock3' => 'Pollock 3 dobras', 'pollock7' => 'Pollock 7 dobras'] as $key => $label) {
            $missing = $this->missingFolds($key, $calc, $s);
            $fat = $calc["{$key}_fat_pct"] ?? null;
            $out[$key] = [
                'label' => $label,
                'required_folds' => $this->requiredFolds($key, $s),
                'missing_folds' => $missing,
                'available' => empty($missing) && $fat !== null,
                'density' => empty($missing) ? ($calc["{$key}_density"] ?? null) : null,
                'fat_pct' => empty($missing) ? $fat : null,
                'fat_mass' => empty($missing) ? ($calc["{$key}_fat_mass"] ?? null) : null,
                'lean_mass' => empty($missing) ? ($calc["{$key}_lean_mass"] ?? null) : null,
            ];
        }

        return $out;
    }

    private function photoSlotsPresent(BodyMeasurement $m): array
    {
        return [
            'front' => (bool) $m->photo_front,
            'side_right' => (bool) ($m->photo_side_right ?: $m->photo_side),
            'side_left' => (bool) $m->photo_side_left,
            'back' => (bool) $m->photo_back,
            'extras' => is_array($m->extra_photos) ? count($m->extra_photos) : 0,
        ];
    }
}
