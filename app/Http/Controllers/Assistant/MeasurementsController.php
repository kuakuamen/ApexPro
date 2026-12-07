<?php

namespace App\Http\Controllers\Assistant;

use App\Helpers\ImageHelper;
use App\Http\Controllers\Assistant\Concerns\AssistantHelpers;
use App\Http\Controllers\PersonalController;
use App\Models\BodyMeasurement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
