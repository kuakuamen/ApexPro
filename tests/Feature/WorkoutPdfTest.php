<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Models\WorkoutDay;
use App\Models\WorkoutPlan;
use App\Support\ExerciseThumb;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** PDF do treino: foto de cada exercício (1º quadro do GIF), observações, técnicas e série a série. */
class WorkoutPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $p;
    private WorkoutPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        File::deleteDirectory(storage_path('app/pdf-thumbs'));
        $this->p = User::factory()->create(['role' => 'personal', 'name' => 'Eduardo Luiz', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $s = User::factory()->create(['role' => 'aluno', 'name' => 'Celoi Perin', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $s->id, 'type' => 'personal']);

        $this->plan = WorkoutPlan::create(['student_id' => $s->id, 'personal_id' => $this->p->id, 'name' => 'Hipertrofia com foco corretivo', 'goal' => 'Hipertrofia', 'is_active' => true]);
        $d = WorkoutDay::create(['workout_plan_id' => $this->plan->id, 'name' => 'Treino A - Pernas', 'order' => 1]);
        Exercise::create(['workout_day_id' => $d->id, 'name' => 'Stiff com barra', 'sets' => 4, 'reps' => '12/10/10/8', 'load' => '30/35/40/40', 'rest_time' => '90',
            'observation' => 'Na última série faça drop set até a falha.', 'video_url' => 'https://gifs.exemplo.test/stiff.gif', 'order' => 1]);
        Exercise::create(['workout_day_id' => $d->id, 'name' => 'Prancha', 'sets' => 3, 'reps' => '60/60/60', 'exercise_type' => 'seconds', 'load' => '0/0/0', 'group_key' => 'g1', 'order' => 2]);
        Exercise::create(['workout_day_id' => $d->id, 'name' => 'Abdominal infra', 'sets' => 3, 'reps' => '15', 'group_key' => 'g1', 'order' => 3]);
    }

    private function gif(): string
    {
        $im = imagecreatetruecolor(40, 30);
        imagefill($im, 0, 0, imagecolorallocate($im, 200, 30, 30));
        ob_start();
        imagegif($im);
        imagedestroy($im);

        return (string) ob_get_clean();
    }

    public function test_gif_vira_foto_png_embutida_e_fica_guardada(): void
    {
        Http::fake(['gifs.exemplo.test/*' => Http::response($this->gif(), 200, ['Content-Type' => 'image/gif'])]);

        $uri = ExerciseThumb::dataUri('https://gifs.exemplo.test/stiff.gif');
        $this->assertNotNull($uri);
        $this->assertStringStartsWith('data:image/png;base64,', $uri);
        $this->assertNotFalse(@imagecreatefromstring(base64_decode(substr($uri, strlen('data:image/png;base64,')))));

        // segunda vez vem do arquivo guardado, sem baixar de novo
        Http::fake(fn () => throw new \RuntimeException('não deveria baixar de novo'));
        $this->assertSame($uri, ExerciseThumb::dataUri('https://gifs.exemplo.test/stiff.gif'));
    }

    public function test_sem_imagem_ou_endereco_quebrado_nao_atrapalha(): void
    {
        Http::fake(['*' => Http::response('não é imagem', 200)]);
        $this->assertNull(ExerciseThumb::dataUri(null));
        $this->assertNull(ExerciseThumb::dataUri(''));
        $this->assertNull(ExerciseThumb::dataUri('https://gifs.exemplo.test/quebrado.gif'));
        $this->assertNull(ExerciseThumb::dataUri('/media/nao-existe.gif'));
        $this->assertNull(ExerciseThumb::dataUri('file:///etc/passwd'));
    }

    public function test_pdf_baixa_com_foto_observacao_tecnica_e_series(): void
    {
        Http::fake(['gifs.exemplo.test/*' => Http::response($this->gif(), 200)]);

        $this->actingAs($this->p)->get(route('workouts.pdf', $this->plan))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $html = view('workouts.pdf', [
            'workout' => $this->plan->load(['student', 'personal', 'days.exercises']),
            'thumbs' => [Exercise::where('name', 'Stiff com barra')->value('id') => ExerciseThumb::dataUri('https://gifs.exemplo.test/stiff.gif')],
            'generatedAt' => now(),
        ])->render();

        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringContainsString('Obs. do personal:', $html);
        $this->assertStringContainsString('Na última série faça drop set até a falha.', $html);
        $this->assertStringContainsString('>Drop set<', $html);
        $this->assertStringContainsString('>Até a falha<', $html);
        $this->assertStringContainsString('4ª série', $html);
        $this->assertStringContainsString('35 kg', $html);
        $this->assertStringContainsString('Bi-set · fazer em sequência', $html);
        // "60/60/60" vira um valor só e "0/0/0" não aparece como carga
        $this->assertStringContainsString('>60s<', $html);
        $this->assertDoesNotMatchRegularExpression('/>0 kg</', $html);
    }
}
