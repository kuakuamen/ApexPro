<?php

namespace App\Http\Controllers;

use App\Support\BillingDigest;
use App\Support\WorkoutSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Lembrete das mensalidades no WhatsApp do personal: configuração e link "mandar mensagem pronta". */
class BillingReminderController extends Controller
{
    /** POST /personal/financeiro/lembrete: liga/desliga e salva a chave Pix. */
    public function settings(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->role === 'personal', 403);

        $v = $request->validate([
            'pix_key' => 'nullable|string|max:140',
            'billing_digest' => 'nullable|boolean',
        ]);
        $user->forceFill([
            'pix_key' => trim((string) ($v['pix_key'] ?? '')) ?: null,
            'billing_digest' => $request->boolean('billing_digest'),
        ])->save();

        return back()->with('success', $user->billing_digest
            ? 'Lembrete das mensalidades ligado. No dia do vencimento de cada aluno, o Apex te avisa de manhã no WhatsApp.'
            : 'Lembrete das mensalidades desligado.');
    }

    /** POST /personal/financeiro/treino-travado: quando travar o treino de quem não pagou. */
    public function blockSettings(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->role === 'personal', 403);
        $v = $request->validate(['block' => 'required|in:0,1,2,3,5,never']);
        $never = $v['block'] === 'never';
        $user->forceFill(['block_students' => ! $never, 'block_after_days' => $never ? 0 : (int) $v['block']])->save();

        if ($never) {
            // Ninguém fica travado: libera quem estava bloqueado só pela mensalidade.
            \App\Models\StudentPlan::where('personal_id', $user->id)->where('status', 'suspended')->update(['status' => 'overdue']);
        }

        return back()->with('success', match (true) {
            $never => 'Pronto: o treino e a dieta dos alunos não serão mais travados.',
            $user->block_after_days === 0 => 'Pronto: o treino e a dieta travam no dia seguinte ao vencimento, se o aluno não pagar.',
            default => 'Pronto: o treino e a dieta travam depois de ' . $user->block_after_days . ($user->block_after_days === 1 ? ' dia' : ' dias') . ' de tolerância.',
        });
    }

    /** POST /personal/aviso-sem-treinar: liga/desliga o aviso de aluno sem treinar no WhatsApp. */
    public function inactivityAlert(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->role === 'personal', 403);
        $user->forceFill(['inactivity_alert' => $request->boolean('on')])->save();

        return back()->with('success', $user->inactivity_alert
            ? 'Aviso ligado: quando um aluno ativo ficar 5 e 10 dias sem treinar, o Apex te avisa no WhatsApp de manhã.'
            : 'Aviso de aluno sem treinar desligado.');
    }

    /** POST /personal/resumo-treinos: liga/desliga o resumo dos treinos e muda o horário dele. */
    public function workoutSummary(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->role === 'personal', 403);
        if ($request->has('time')) {
            $time = WorkoutSummary::parseTime((string) $request->input('time'));
            if ($time === null) {
                return back()->with('error', WorkoutSummary::TIME_HELP);
            }
            $user->workout_summary_time = $time;
        }
        if ($request->has('on')) {
            $user->workout_summary = $request->boolean('on');
        }
        $user->save();

        return back()->with('success', 'No seu WhatsApp: ' . WorkoutSummary::describe($user) . '.');
    }

    /** GET /cobrar/{kind}/{id}/{sig}: abre o WhatsApp na conversa com o aluno, com a mensagem pronta. */
    public function message(string $kind, int $id, string $sig)
    {
        $url = BillingDigest::resolve($kind, $id, $sig);
        abort_unless($url, 404);

        return redirect()->away($url);
    }
}
