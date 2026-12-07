<?php

namespace App\Http\Controllers\Assistant;

use App\Http\Controllers\Assistant\Concerns\AssistantHelpers;
use App\Http\Controllers\Controller;
use App\Http\Controllers\PersonalController;
use App\Models\BodyMeasurement;
use App\Services\EvolutionPhotoService;
use Illuminate\Http\Request;

/**
 * Evolução do aluno pelo WhatsApp: números (mesmo cálculo do painel), comparativo de fotos com IA e PDF.
 */
class EvolutionController extends Controller
{
    use AssistantHelpers;

    public function data(int $student)
    {
        $s = $this->ownStudent($student);
        $payload = app(PersonalController::class)->evolutionData($s)->getData(true);

        return $this->ok(['student_id' => $s->id, 'student' => $s->name, 'evolution' => $payload]);
    }

    /**
     * Compara as fotos de duas avaliações.
     * Sem ids: primeira avaliação com foto x última avaliação com foto.
     */
    public function photoCompare(Request $request, int $student, EvolutionPhotoService $service)
    {
        $s = $this->ownStudent($student);
        $v = $request->validate([
            'before_measurement_id' => 'nullable|integer',
            'after_measurement_id' => 'nullable|integer',
        ]);

        $withPhotos = BodyMeasurement::where('student_id', $s->id)
            ->where(fn ($q) => $q->whereNotNull('photo_front')->orWhereNotNull('photo_back')
                ->orWhereNotNull('photo_side_right')->orWhereNotNull('photo_side')->orWhereNotNull('photo_side_left'));

        $before = !empty($v['before_measurement_id'])
            ? (clone $withPhotos)->where('id', $v['before_measurement_id'])->first()
            : (clone $withPhotos)->orderBy('date')->orderBy('id')->first();
        $after = !empty($v['after_measurement_id'])
            ? (clone $withPhotos)->where('id', $v['after_measurement_id'])->first()
            : (clone $withPhotos)->orderByDesc('date')->orderByDesc('id')->first();

        if (!$before || !$after || $before->id === $after->id) {
            return $this->fail('not_enough_photos', 'Preciso de duas avaliações com fotos para comparar.', 422, [
                'measurements_with_photos' => (clone $withPhotos)->count(),
            ]);
        }

        if ($before->date && $after->date && $before->date->gt($after->date)) {
            [$before, $after] = [$after, $before];
        }

        try {
            $comparison = $service->compare($before, $after, ['goal' => $after->goal ?? $before->goal, 'gender' => $s->gender]);
        } catch (\RuntimeException $e) {
            return $this->fail('ai_error', $e->getMessage(), 503);
        }

        return $this->ok([
            'student_id' => $s->id,
            'before' => ['measurement_id' => $before->id, 'date' => $before->date?->format('Y-m-d'), 'weight' => $before->weight, 'body_fat' => $before->body_fat],
            'after' => ['measurement_id' => $after->id, 'date' => $after->date?->format('Y-m-d'), 'weight' => $after->weight, 'body_fat' => $after->body_fat],
            'days_between' => ($before->date && $after->date) ? $before->date->diffInDays($after->date) : null,
            'angles_compared' => $comparison['angles_compared'],
            'comparison' => $comparison['result'],
        ]);
    }

    public function pdf(int $student)
    {
        $s = $this->ownStudent($student);

        return $this->passThroughPdf(app(PersonalController::class)->evolutionExportPdf($s));
    }
}
