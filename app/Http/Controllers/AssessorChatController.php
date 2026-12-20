<?php

namespace App\Http\Controllers;

use App\Services\Assessor\AssessorChat;
use App\Services\Assessor\AssessorStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Aba "Meu assessor": conversa com o assessor dentro do painel (texto, fotos e áudio ditado).
 */
class AssessorChatController extends Controller
{
    public function index()
    {
        $data = (new AssessorStore(Auth::user()))->load();
        $pending = array_keys($data['pending'] ?? []);

        return view('personal.assessor', [
            'assessorTranscript' => $data['transcript'] ?? [],
            'assessorPending' => $pending,
        ]);
    }

    public function send(Request $request): JsonResponse
    {
        $request->validate([
            'message' => 'nullable|string|max:8000',
            'photos' => 'nullable|array|max:8',
            'photos.*' => 'image|max:8192',
        ]);

        $text = (string) $request->input('message', '');
        $photos = $request->file('photos', []);
        if (trim($text) === '' && !$photos) {
            return response()->json(['message' => 'Escreva, fale ou anexe uma foto.'], 422);
        }

        @set_time_limit(600);

        return response()->json(['messages' => (new AssessorChat(Auth::user()))->send($text, $photos)]);
    }

    public function confirm(string $pending): JsonResponse
    {
        @set_time_limit(600);

        return response()->json(['messages' => (new AssessorChat(Auth::user()))->decide($pending, true)]);
    }

    public function cancel(string $pending): JsonResponse
    {
        return response()->json(['messages' => (new AssessorChat(Auth::user()))->decide($pending, false)]);
    }

    public function reset(): JsonResponse
    {
        (new AssessorStore(Auth::user()))->reset();

        return response()->json(['ok' => true]);
    }

    public function file(string $file)
    {
        $path = (new AssessorStore(Auth::user()))->filePath($file);
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, basename($path));
    }
}
