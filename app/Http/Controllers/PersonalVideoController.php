<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Models\PersonalVideo;
use App\Models\LibraryTemplate;
use App\Models\WorkoutPlan;
use App\Services\ExerciseCatalogService;
use App\Support\Library\DietLibrary;
use App\Support\Library\WorkoutLibrary;
use App\Support\VideoProcessor;
use Illuminate\Http\Request;

/** Biblioteca > Meus vídeos: o personal envia os vídeos dele dos exercícios. */
class PersonalVideoController extends Controller
{
    public function index(Request $request, ExerciseCatalogService $catalog)
    {
        $me = $request->user();
        $videos = PersonalVideo::where('user_id', $me->id)->latest()->get();

        // Exercícios do catálogo + exercícios só do personal (vídeo com nome que não está no catálogo)
        $items = collect($catalog->getCatalogItemsWithGroups())->map(fn ($i) => [
            'name' => $i['name'], 'key' => PersonalVideo::keyFor($i['name']), 'group' => $i['group'], 'gif' => $i['media_url'],
        ]);
        $known = $items->pluck('key')->flip();
        foreach ($videos as $v) {
            if (! $known->has($v->name_key)) {
                $items->push(['name' => $v->name, 'key' => $v->name_key, 'group' => $v->muscle_group, 'gif' => null]);
                $known[$v->name_key] = true;
            }
        }

        // Grupos na ordem da academia (peito, costas, pernas primeiro); os outros depois, por ordem alfabética.
        $order = ['Peitoral', 'Costas', 'Pernas', 'Glúteos', 'Ombros', 'Bíceps', 'Tríceps', 'Panturrilhas', 'Trapézio', 'Antebraços', 'Eretor Lombar', 'Abdômen', 'Funcional e HIT', 'Calistenia', 'Crossfit', 'Mobilidade', 'Cardio'];
        $groups = $items->pluck('group')->filter()->unique()
            ->sortBy(fn ($g) => ($i = array_search($g, $order, true)) === false ? 100 . $g : str_pad((string) $i, 3, '0', STR_PAD_LEFT))
            ->values();

        return view('personal.library.videos', [
            'items' => $items->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values(),
            'videos' => $videos->map->toItem()->values(),
            'groups' => $groups,
            'counts' => [
                'treinos' => count(WorkoutLibrary::all()) + LibraryTemplate::where('owner_id', $me->id)->where('type', 'treino')->count(),
                'dietas' => count(DietLibrary::all()) + LibraryTemplate::where('owner_id', $me->id)->where('type', 'dieta')->count(),
                'videos' => $videos->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'group' => 'nullable|string|max:40',
            'seconds' => 'nullable|numeric|min:0|max:3600',
            'video' => 'required|file|max:204800|mimetypes:video/mp4,video/quicktime,video/webm,video/x-m4v,video/3gpp,video/x-matroska,video/mpeg,video/x-msvideo,application/octet-stream',
        ], [
            'video.required' => 'Escolha o vídeo.',
            'video.max' => 'O vídeo passa de 200 MB. Grave em resolução menor ou corte o vídeo.',
            'video.mimetypes' => 'Esse arquivo não é um vídeo.',
            'video.uploaded' => 'O vídeo não chegou inteiro. Confira a internet e tente de novo.',
        ]);

        $me = $request->user();
        $stored = VideoProcessor::store($request->file('video'), 'personal-videos/' . $me->id, isset($data['seconds']) ? (float) $data['seconds'] : null);

        $video = PersonalVideo::create([
            'user_id' => $me->id,
            'name' => trim($data['name']),
            'name_key' => PersonalVideo::keyFor($data['name']),
            'muscle_group' => $data['group'] ?? null,
            'path' => $stored['path'],
            'poster_path' => $stored['poster_path'],
            'duration_seconds' => $stored['duration'],
            'size_bytes' => $stored['size'],
        ]);

        // "Trocar vídeo": os treinos que usavam o vídeo antigo passam a usar o novo, e o antigo é apagado.
        $replaced = null;
        if ($request->filled('replace_id')) {
            $old = PersonalVideo::where('user_id', $me->id)->find((int) $request->input('replace_id'));
            if ($old) {
                Exercise::where('video_url', $old->url)
                    ->whereHas('day', fn ($q) => $q->whereIn('workout_plan_id', WorkoutPlan::where('personal_id', $me->id)->select('id')))
                    ->update(['video_url' => $video->url]);
                $replaced = $old->id;
                $old->delete();
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['video' => $video->toItem(), 'replaced' => $replaced]);
        }

        return back()->with('success', 'Vídeo salvo em Meus vídeos.');
    }

    public function destroy(Request $request, PersonalVideo $video, ExerciseCatalogService $catalog)
    {
        abort_unless($video->user_id === $request->user()->id, 403);

        // Os exercícios que usavam esse vídeo voltam para o GIF da plataforma (ou ficam sem vídeo).
        $exercises = Exercise::where('video_url', $video->url)
            ->whereHas('day', fn ($q) => $q->whereIn('workout_plan_id', WorkoutPlan::where('personal_id', $video->user_id)->select('id')))
            ->get();
        foreach ($exercises as $ex) {
            $ex->update(['video_url' => $catalog->getMediaUrlForName($ex->name)]);
        }

        $video->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'reverted' => $exercises->count()]);
        }

        return back()->with('success', $exercises->count()
            ? 'Vídeo removido. ' . $exercises->count() . ' exercício(s) nos treinos dos seus alunos voltaram para o GIF da plataforma.'
            : 'Vídeo removido.');
    }
}
