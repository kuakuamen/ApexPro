<?php

namespace App\Http\Controllers\Assistant;

use App\Http\Controllers\Assistant\Concerns\AssistantHelpers;
use App\Http\Controllers\Controller;
use App\Http\Controllers\PersonalController;
use App\Models\BodyMeasurement;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use App\Services\EvolutionPhotoService;
use App\Support\LoadProgress;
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
     * Evolução das cargas anotadas pelo aluno (mesma conta da aba Cargas do treino).
     * Sem "exercise": resumo de todos os exercícios. Com "exercise": também o histórico dia a dia.
     */
    public function loads(Request $request, int $student)
    {
        $s = $this->ownStudent($student);
        $v = $request->validate(['exercise' => 'nullable|string|max:100']);

        $plans = WorkoutPlan::with('days.exercises')
            ->where('student_id', $s->id)
            ->where('personal_id', $this->me()->id)
            ->orderByDesc('is_active')->orderByDesc('id')
            ->get();
        $rows = LoadProgress::forPlans($s->id, $plans);

        $words = array_filter(explode(' ', LoadProgress::key($v['exercise'] ?? '')));
        if ($words) {
            $rows = $rows->filter(function ($r) use ($words) {
                $name = LoadProgress::key($r['name']);

                return collect($words)->every(fn ($w) => str_contains($name, $w));
            })->values();
            if ($rows->isEmpty()) {
                return $this->fail('exercise_not_found', 'Nenhum exercício com esse nome nos treinos do aluno.', 404);
            }
        }

        [$with, $without] = $rows->partition(fn ($r) => $r['points']->isNotEmpty());

        return $this->ok([
            'student_id' => $s->id,
            'student' => $s->name,
            'unit' => 'kg',
            'workout_records' => WorkoutLog::where('student_id', $s->id)->count(),
            'exercises' => $with->map(fn ($r) => [
                'name' => $r['name'],
                'workout' => $r['day'],
                'first' => ['date' => $r['first']['date'], 'kg' => $r['first']['top'], 'reps' => $r['first']['reps']],
                'last' => ['date' => $r['last']['date'], 'kg' => $r['last']['top'], 'reps' => $r['last']['reps']],
                'best_kg' => $r['best'],
                'change_kg' => $r['delta'],
                'change_percent' => $r['pct'],
                'last_record_date' => $r['last_up'],
                'days_recorded' => $r['points']->count(),
            ] + ($words ? ['history' => $r['points']->map(fn ($p) => [
                'date' => $p['date'], 'kg' => $p['top'], 'reps' => $p['reps'], 'sets' => $p['sets'], 'volume_kg' => $p['volume'],
            ])->all()] : []))->values()->all(),
            'without_load' => $without->pluck('name')->values()->all(),
        ]);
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
