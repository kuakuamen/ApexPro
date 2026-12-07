<?php

namespace App\Http\Controllers;

use App\Models\BodyMeasurement;
use App\Models\ProfessionalStudent;
use App\Models\User;
use App\Services\EvolutionPhotoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Aba Comparativo da página do aluno: "Analisar fotos" com IA.
 * O resultado fica guardado por par de avaliações (GET devolve sem gastar o limite de IA).
 */
class StudentPhotoCompareController extends Controller
{
    /** Última análise já feita para este par (não chama a IA). */
    public function cached(Request $request, User $student)
    {
        [$before, $after] = $this->pair($request, $student);
        $hit = Cache::get($this->key($before, $after));

        return response()->json(['analysis' => $hit]);
    }

    /** Chama a IA (conta no limite de IA do personal — middleware ai.quota). */
    public function analyze(Request $request, User $student, EvolutionPhotoService $service)
    {
        [$before, $after] = $this->pair($request, $student);
        if ($before->id === $after->id) {
            return response()->json(['message' => 'Escolha duas avaliações diferentes para comparar.'], 422);
        }

        try {
            $out = $service->compare($before, $after, ['goal' => $after->goal ?? $before->goal, 'gender' => $student->gender]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $analysis = [
            'before' => $before->date?->format('d/m/Y'),
            'after' => $after->date?->format('d/m/Y'),
            'angles' => $out['angles_compared'],
            'result' => $out['result'],
            'created_at' => now()->format('d/m/Y H:i'),
        ];
        Cache::put($this->key($before, $after), $analysis, now()->addDays(60));

        return response()->json(['analysis' => $analysis]);
    }

    /** @return array{0: BodyMeasurement, 1: BodyMeasurement} antes, depois (por data) */
    private function pair(Request $request, User $student): array
    {
        abort_unless(ProfessionalStudent::where('student_id', $student->id)->where('professional_id', Auth::id())->exists(), 403);
        $v = $request->validate(['left' => 'required|integer', 'right' => 'required|integer']);
        $a = BodyMeasurement::where('student_id', $student->id)->findOrFail($v['left']);
        $b = BodyMeasurement::where('student_id', $student->id)->findOrFail($v['right']);
        if ($a->date && $b->date && $a->date->gt($b->date)) {
            [$a, $b] = [$b, $a];
        }

        return [$a, $b];
    }

    private function key(BodyMeasurement $a, BodyMeasurement $b): string
    {
        return 'photo-compare:' . $a->id . ':' . $b->id . ':' . ($a->updated_at?->timestamp ?? 0) . ':' . ($b->updated_at?->timestamp ?? 0);
    }
}
