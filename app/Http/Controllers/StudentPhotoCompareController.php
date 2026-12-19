<?php

namespace App\Http\Controllers;

use App\Models\BodyMeasurement;
use App\Models\ProfessionalStudent;
use App\Models\User;
use App\Services\EvolutionPhotoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Aba Comparativo da página do aluno: "Analisar fotos" com IA.
 * O resultado fica guardado por par de avaliações (GET devolve sem gastar o limite de IA).
 * Também guarda a identidade visual do personal usada na "Imagem para postar" (cores, fontes, logo).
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

    /** Fontes oferecidas na "Imagem para postar" (precisam bater com a lista do _comparison_tab). */
    public const POST_FONTS = ['Inter', 'Montserrat', 'Poppins', 'Raleway', 'Oswald', 'Bebas Neue', 'Anton', 'Barlow Condensed', 'Archivo Black', 'Playfair Display'];

    /** Guarda cores, fontes, posição da logo e textos do rodapé (vale para todos os alunos). */
    public function saveStyle(Request $request)
    {
        $hex = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $v = $request->validate([
            'preset' => ['nullable', 'string', 'max:30'],
            'bg' => $hex, 'bg2' => $hex, 'accent' => $hex, 'accent2' => $hex, 'text' => $hex,
            'bgMode' => ['required', 'in:solid,gradient'],
            'glow' => ['boolean'],
            'numColor' => ['required', 'in:traffic,brand'],
            'titleFont' => ['required', 'in:' . implode(',', self::POST_FONTS)],
            'bodyFont' => ['required', 'in:' . implode(',', self::POST_FONTS)],
            'upper' => ['boolean'],
            'logo' => ['boolean'],
            'logoPos' => ['required', 'in:tr,tc,bc'],
            'logoSize' => ['required', 'in:s,m,l'],
            'footer' => ['nullable', 'string', 'max:60'],
            'handle' => ['nullable', 'string', 'max:40'],
        ]);

        $request->user()->forceFill(['post_style' => $v])->save();

        return response()->json(['ok' => true]);
    }

    /** Envia/troca a logo do personal sem sair da tela (é a mesma logo do Perfil e dos PDFs). */
    public function uploadLogo(Request $request)
    {
        $request->validate(['logo' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096']]);
        $user = $request->user();
        if (! empty($user->brand_logo_path)) {
            Storage::disk('public')->delete($user->brand_logo_path);
        }
        $user->forceFill(['brand_logo_path' => $request->file('logo')->store('brand-logos', 'public')])->save();

        return response()->json(['url' => self::logoPath($user)]);
    }

    /** Caminho da logo sem domínio (mesma origem da página, para o canvas poder exportar a imagem). */
    public static function logoPath(?User $user): ?string
    {
        if (! $user || empty($user->brand_logo_path)) {
            return null;
        }

        return (parse_url(asset('storage/' . $user->brand_logo_path), PHP_URL_PATH) ?: '/storage/' . $user->brand_logo_path)
            . '?v=' . ($user->updated_at?->timestamp ?? 0);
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
