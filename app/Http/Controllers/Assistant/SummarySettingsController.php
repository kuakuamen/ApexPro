<?php

namespace App\Http\Controllers\Assistant;

use App\Http\Controllers\Assistant\Concerns\AssistantHelpers;
use App\Http\Controllers\Controller;
use App\Support\BrazilPhone;
use App\Support\WorkoutSummary;
use Illuminate\Http\Request;

/** O próprio personal muda o horário, liga ou desliga o resumo dos treinos. Vale só para quem pediu. */
class SummarySettingsController extends Controller
{
    use AssistantHelpers;

    public function show()
    {
        $me = $this->me();

        return $this->ok(['on' => (bool) $me->workout_summary, 'time' => WorkoutSummary::timeOf($me), 'description' => WorkoutSummary::describe($me)]);
    }

    /** Resumo do que vai mudar. Não grava. */
    public function preview(Request $request)
    {
        $me = $this->me();
        [$on, $time] = $this->wanted($request);
        $new = (clone $me)->forceFill(['workout_summary' => $on, 'workout_summary_time' => $time]);

        $warnings = $on ? WorkoutSummary::skippedDays($me, $new) : [];
        if ($on && BrazilPhone::whatsapp($me->phone) === null) {
            $warnings[] = 'Seu cadastro está sem um celular válido: o resumo só chega depois de corrigir o número no perfil.';
        }
        if (! $on && $request->has('time')) {
            $warnings[] = 'O resumo está desligado: o horário fica guardado, mas nada é enviado até você ligar.';
        }

        return $this->ok([
            'title' => $on ? 'todo dia às ' . WorkoutSummary::label($time) : 'desligado',
            'changes' => ['Hoje: ' . WorkoutSummary::describe($me), 'Vai ficar: ' . WorkoutSummary::describe($new)],
            'warnings' => $warnings,
        ]);
    }

    public function update(Request $request)
    {
        [$on, $time] = $this->wanted($request);
        $me = $this->me();
        $me->forceFill(['workout_summary' => $on, 'workout_summary_time' => $time])->save();

        return $this->ok(['on' => $on, 'time' => $time, 'description' => WorkoutSummary::describe($me)]);
    }

    /** @return array{0: bool, 1: string} */
    private function wanted(Request $request): array
    {
        $this->onlyFields($request, ['on', 'time']);
        $data = $request->validate(['on' => 'nullable|boolean', 'time' => 'nullable|string|max:20']);
        if (! isset($data['on']) && ! isset($data['time'])) {
            abort($this->fail('missing_fields', 'Diga o horário (ex.: 22:00) ou se é para ligar ou desligar.'));
        }
        $time = WorkoutSummary::timeOf($this->me());
        if (isset($data['time'])) {
            $time = WorkoutSummary::parseTime($data['time']);
            if ($time === null) {
                abort($this->fail('bad_time', WorkoutSummary::TIME_HELP));
            }
        }

        return [isset($data['on']) ? $request->boolean('on') : (bool) $this->me()->workout_summary, $time];
    }
}
