<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Models\ScheduledMessage;
use App\Models\ScheduledMessageSend;
use App\Models\User;
use App\Support\ScheduledMessages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Tela "Mensagens" do personal: mensagens programadas para os alunos (notificação no app + link no recado da manhã). */
class ScheduledMessageController extends Controller
{
    public function index(Request $request)
    {
        $personal = Auth::user();
        $students = $personal->students()->where('role', 'aluno')->where('is_active', true)
            ->withCount('pushSubscriptions')->orderBy('name')->get(['users.id', 'users.name', 'users.phone']);

        $messages = ScheduledMessage::where('personal_id', $personal->id)->orderByDesc('is_active')->orderBy('next_run_on')->get();
        $last = ScheduledMessageSend::whereIn('scheduled_message_id', $messages->pluck('id'))
            ->selectRaw('scheduled_message_id, run_on, channel, count(*) c')
            ->groupBy('scheduled_message_id', 'run_on', 'channel')->get()
            ->groupBy('scheduled_message_id')
            ->map(function ($rows) {
                $day = $rows->max(fn ($r) => (string) $r->run_on);
                $rows = $rows->filter(fn ($r) => (string) $r->run_on === $day);

                return ['day' => \Illuminate\Support\Carbon::parse($day), 'push' => (int) $rows->where('channel', 'push')->sum('c'), 'link' => (int) $rows->where('channel', 'link')->sum('c')];
            });

        $edit = $request->filled('editar') ? $messages->firstWhere('id', (int) $request->query('editar')) : null;

        return view('personal.messages.index', [
            'messages' => $messages,
            'students' => $students,
            'withPush' => $students->where('push_subscriptions_count', '>', 0)->count(),
            'last' => $last,
            'edit' => $edit,
            'pushReady' => \App\Services\WebPush::enabled(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        ScheduledMessage::create($data + ['personal_id' => Auth::id(), 'is_active' => true]);

        return redirect()->route('personal.messages.index')->with('success', 'Mensagem programada! Ela sai em ' . \Illuminate\Support\Carbon::parse($data['next_run_on'])->format('d/m') . ' às ' . $data['send_time'] . '.');
    }

    public function update(Request $request, ScheduledMessage $message)
    {
        $this->own($message);
        $message->update($this->validated($request));

        return redirect()->route('personal.messages.index')->with('success', 'Mensagem atualizada.');
    }

    public function toggle(ScheduledMessage $message)
    {
        $this->own($message);
        $on = ! $message->is_active;
        $data = ['is_active' => $on];
        if ($on) {
            // Ficou pausada e a data ou a hora passou: volta no próximo horário, sem disparar o atrasado
            $data['next_run_on'] = ScheduledMessages::firstRun($message->next_run_on->toDateString(), $message->send_time);
        }
        $message->update($data);

        return back()->with('success', $on ? 'Mensagem ligada de novo.' : 'Mensagem pausada. Nada será enviado até você ligar de novo.');
    }

    public function destroy(ScheduledMessage $message)
    {
        $this->own($message);
        $message->delete();

        return redirect()->route('personal.messages.index')->with('success', 'Mensagem apagada.');
    }

    private function own(ScheduledMessage $message): void
    {
        abort_unless($message->personal_id === Auth::id(), 404);
    }

    private function validated(Request $request): array
    {
        $v = $request->validate([
            'body' => 'required|string|max:' . ScheduledMessages::MAX_BODY,
            'audience' => 'required|in:all,selected',
            'student_ids' => 'array|required_if:audience,selected',
            'student_ids.*' => 'integer',
            'frequency' => 'required|in:7,15,30,custom',
            'every_days' => 'nullable|required_if:frequency,custom|integer|min:1|max:180',
            'start_on' => 'required|date',
            'send_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
        ], [
            'body.required' => 'Escreva a mensagem.',
            'student_ids.required_if' => 'Marque pelo menos um aluno.',
            'every_days.required_if' => 'Diga de quantos em quantos dias.',
            'send_time.regex' => 'Hora inválida.',
        ]);

        // Só alunos do próprio personal
        $mine = Auth::user()->students()->pluck('users.id')->all();
        $ids = array_values(array_intersect(array_map('intval', $v['student_ids'] ?? []), $mine));
        if ($v['audience'] === 'selected' && ! $ids) {
            throw \Illuminate\Validation\ValidationException::withMessages(['student_ids' => 'Marque pelo menos um aluno.']);
        }

        return [
            'body' => trim($v['body']),
            'audience' => $v['audience'],
            'student_ids' => $v['audience'] === 'selected' ? $ids : null,
            'every_days' => $v['frequency'] === 'custom' ? (int) $v['every_days'] : (int) $v['frequency'],
            'send_time' => $v['send_time'],
            'next_run_on' => ScheduledMessages::firstRun($v['start_on'], $v['send_time']),
        ];
    }

    /** GET /mensagem/{message}/{student}/{sig}: link do recado, abre o WhatsApp do personal com o texto pronto. */
    public function whatsapp(int $message, int $student, string $sig)
    {
        $url = ScheduledMessages::resolve($message, $student, $sig);
        abort_unless($url, 404);

        return redirect()->away($url);
    }

    /** POST /aluno/notificacoes: o aluno ligou as notificações neste celular. */
    public function subscribe(Request $request)
    {
        $v = $request->validate([
            'endpoint' => 'required|url|max:1000|starts_with:https://',
            'keys.p256dh' => 'required|string|max:200',
            'keys.auth' => 'required|string|max:100',
        ]);
        $hash = hash('sha256', $v['endpoint']);
        PushSubscription::updateOrCreate(['endpoint_hash' => $hash], [
            'user_id' => Auth::id(),
            'endpoint' => $v['endpoint'],
            'p256dh' => $v['keys']['p256dh'],
            'auth' => $v['keys']['auth'],
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
        ]);

        return response()->json(['ok' => true]);
    }

    /** POST /aluno/notificacoes/desligar */
    public function unsubscribe(Request $request)
    {
        $endpoint = (string) $request->input('endpoint');
        PushSubscription::where('user_id', Auth::id())->where('endpoint_hash', hash('sha256', $endpoint))->delete();

        return response()->json(['ok' => true]);
    }
}
