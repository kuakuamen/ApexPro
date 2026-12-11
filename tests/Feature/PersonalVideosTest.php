<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\PersonalVideo;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Models\WorkoutDay;
use App\Models\WorkoutPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Biblioteca > Meus vídeos e "Substituir vídeo" no treino do aluno. */
class PersonalVideosTest extends TestCase
{
    use RefreshDatabase;

    private User $p;
    private User $s;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        config(['services.ffmpeg.ffmpeg' => '', 'services.ffmpeg.ffprobe' => '']); // testes sem conversão
        $this->p = $this->personal();
        $this->s = User::factory()->create(['role' => 'aluno', 'name' => 'Ana Souza', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $this->s->id, 'type' => 'personal']);
    }

    private function personal(): User
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);

        return $p;
    }

    private function upload(User $who, string $name, float $seconds = 12, array $extra = [])
    {
        return $this->actingAs($who)->postJson(route('personal.videos.store'), [
            'name' => $name, 'group' => 'Peitoral', 'seconds' => $seconds,
            'video' => UploadedFile::fake()->create('meu.mp4', 800, 'video/mp4'),
        ] + $extra);
    }

    private function ex(string $name, string $video = ''): array
    {
        return ['name' => $name, 'custom_exercise' => 1, 'video_url' => $video, 'sets' => '3', 'exercise_type' => 'reps', 'reps' => '10', 'load' => '', 'rest_time' => '60', 'observation' => '', 'group_key' => ''];
    }

    public function test_pagina_meus_videos_e_menu_da_biblioteca(): void
    {
        $this->actingAs($this->p)->get(route('personal.videos.index'))->assertOk()
            ->assertSee('Meus vídeos')->assertSee('Você ainda não enviou vídeos')->assertSee('+ Enviar vídeo', false);
        $this->actingAs($this->p)->get(route('personal.library.index', 'treinos'))->assertOk()
            ->assertSee(route('personal.videos.index'));
    }

    public function test_envia_video_e_ele_fica_salvo(): void
    {
        $r = $this->upload($this->p, 'Supino inclinado com barra')->assertOk();
        $v = PersonalVideo::firstOrFail();
        $this->assertSame($this->p->id, $v->user_id);
        $this->assertSame('supino inclinado com barra', $v->name_key);
        $this->assertSame(12, $v->duration_seconds);
        Storage::disk('public')->assertExists($v->path);
        $r->assertJsonPath('video.url', $v->url);
    }

    public function test_video_com_mais_de_30_segundos_e_recusado(): void
    {
        $this->upload($this->p, 'Supino', 45)->assertStatus(422)->assertJsonFragment(['O vídeo tem 45 segundos. O limite é 30 segundos: corte o vídeo no celular e envie de novo.']);
        $this->assertSame(0, PersonalVideo::count());
    }

    public function test_treino_guarda_o_video_do_personal_mas_nao_o_de_outro(): void
    {
        $mine = PersonalVideo::find($this->upload($this->p, 'Flexão')->json('video.id'));
        $other = $this->personal();
        $theirs = PersonalVideo::find($this->upload($other, 'Flexão')->json('video.id'));

        $this->actingAs($this->p)->post(route('workouts.store'), [
            'student_id' => $this->s->id, 'name' => 'Treino com vídeo',
            'days' => [['name' => 'A', 'exercises' => [$this->ex('Flexão', $mine->url), $this->ex('Remada', $theirs->url)]]],
        ])->assertRedirect();

        $ex = Exercise::orderBy('order')->get();
        $this->assertSame($mine->url, $ex[0]->video_url);
        $this->assertNull($ex[1]->video_url); // vídeo de outro personal não entra
    }

    public function test_remover_video_tira_dos_treinos_e_so_o_dono_remove(): void
    {
        $v = PersonalVideo::find($this->upload($this->p, 'Flexão')->json('video.id'));
        $w = WorkoutPlan::create(['student_id' => $this->s->id, 'personal_id' => $this->p->id, 'name' => 'T', 'is_active' => true]);
        $d = WorkoutDay::create(['workout_plan_id' => $w->id, 'name' => 'A', 'order' => 1]);
        $e = Exercise::create(['workout_day_id' => $d->id, 'name' => 'Flexão', 'sets' => 3, 'reps' => '10', 'order' => 1, 'video_url' => $v->url]);

        $this->actingAs($this->personal())->deleteJson(route('personal.videos.destroy', $v))->assertForbidden();
        $this->actingAs($this->p)->deleteJson(route('personal.videos.destroy', $v))->assertOk();

        $this->assertNull(PersonalVideo::find($v->id));
        Storage::disk('public')->assertMissing($v->path);
        $this->assertNotSame($v->url, $e->fresh()->video_url);
    }

    public function test_trocar_video_atualiza_os_treinos(): void
    {
        $old = PersonalVideo::find($this->upload($this->p, 'Flexão')->json('video.id'));
        $w = WorkoutPlan::create(['student_id' => $this->s->id, 'personal_id' => $this->p->id, 'name' => 'T', 'is_active' => true]);
        $d = WorkoutDay::create(['workout_plan_id' => $w->id, 'name' => 'A', 'order' => 1]);
        $e = Exercise::create(['workout_day_id' => $d->id, 'name' => 'Flexão', 'sets' => 3, 'reps' => '10', 'order' => 1, 'video_url' => $old->url]);

        $new = $this->upload($this->p, 'Flexão', 10, ['replace_id' => $old->id])->assertOk()->json('video');

        $this->assertNull(PersonalVideo::find($old->id));
        $this->assertSame($new['url'], $e->fresh()->video_url);
    }

    public function test_editor_mostra_substituir_video(): void
    {
        $w = WorkoutPlan::create(['student_id' => $this->s->id, 'personal_id' => $this->p->id, 'name' => 'T', 'is_active' => true]);
        $d = WorkoutDay::create(['workout_plan_id' => $w->id, 'name' => 'A', 'order' => 1]);
        Exercise::create(['workout_day_id' => $d->id, 'name' => 'Flexão', 'sets' => 3, 'reps' => '10', 'order' => 1]);

        $this->actingAs($this->p)->get(route('workouts.edit', $w))->assertOk()
            ->assertSee('Substituir vídeo')->assertSee('apxVideo', false);
    }

    public function test_treino_novo_usa_o_video_do_personal_quando_ele_tem(): void
    {
        $mine = PersonalVideo::find($this->upload($this->p, 'Flexão')->json('video.id'));

        // treino novo sem escolher vídeo: entra o do personal; sem vídeo dele continua sem (ou GIF)
        $this->actingAs($this->p)->post(route('workouts.store'), [
            'student_id' => $this->s->id, 'name' => 'Auto',
            'days' => [['name' => 'A', 'exercises' => [$this->ex('Flexão'), $this->ex('Remada')]]],
        ])->assertRedirect();
        $ex = Exercise::orderBy('order')->get();
        $this->assertSame($mine->url, $ex[0]->video_url);
        $this->assertNull($ex[1]->video_url);
    }

    public function test_personal_que_escolheu_o_gif_continua_com_o_gif(): void
    {
        $this->upload($this->p, 'Flexão');

        $this->actingAs($this->p)->post(route('workouts.store'), [
            'student_id' => $this->s->id, 'name' => 'Com GIF',
            'days' => [['name' => 'A', 'exercises' => [$this->ex('Flexão') + ['keep_gif' => 1]]]],
        ])->assertRedirect();
        $this->assertNull(Exercise::first()->video_url);
    }

    public function test_pick_mantem_video_do_personal_e_troca_gif(): void
    {
        $byKey = ['supino reto' => '/storage/personal-videos/1/a.mp4'];
        $this->assertSame('/storage/personal-videos/1/a.mp4', PersonalVideo::pick($byKey, 'Supino Reto', 'https://x/gif/1.gif'));
        $this->assertSame('https://x/gif/2.gif', PersonalVideo::pick($byKey, 'Agachamento', 'https://x/gif/2.gif'));
        $this->assertSame('/storage/personal-videos/1/b.mp4', PersonalVideo::pick($byKey, 'Supino reto', '/storage/personal-videos/1/b.mp4'));
    }
}