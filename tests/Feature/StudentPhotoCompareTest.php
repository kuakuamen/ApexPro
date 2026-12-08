<?php

namespace Tests\Feature;

use App\Models\BodyMeasurement;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Services\EvolutionPhotoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Aba Comparativo: zoom livre, Postar e Analisar fotos com IA. */
class StudentPhotoCompareTest extends TestCase
{
    use RefreshDatabase;

    private User $p;
    private User $s;
    private BodyMeasurement $a;
    private BodyMeasurement $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->s = User::factory()->create(['role' => 'aluno', 'name' => 'Lucas Teste', 'is_active' => true, 'gender' => 'M']);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $this->s->id, 'type' => 'personal']);
        $this->a = BodyMeasurement::forceCreate(['student_id' => $this->s->id, 'professional_id' => $this->p->id, 'date' => now()->subDays(90)->toDateString(), 'weight' => 84, 'photo_front' => 'x/a.jpg']);
        $this->b = BodyMeasurement::forceCreate(['student_id' => $this->s->id, 'professional_id' => $this->p->id, 'date' => now()->subDays(2)->toDateString(), 'weight' => 80, 'photo_front' => 'x/b.jpg']);
    }

    private function fakeAi(): void
    {
        $this->mock(EvolutionPhotoService::class, function ($m) {
            $m->shouldReceive('compare')->once()->andReturn([
                'angles_compared' => ['frente'],
                'result' => ['summary' => 'Coxas com mais volume e cintura mais fina.', 'by_angle' => [['angle' => 'frente', 'changes' => ['cintura mais fina']]]],
            ]);
        });
    }

    public function test_aba_mostra_novo_comparativo(): void
    {
        $this->actingAs($this->p)->get(route('personal.students.show', [$this->s, 'aba' => 'comparativo']))->assertOk()
            ->assertSee('cmpTab()', false)
            ->assertSee('Analisar fotos')
            ->assertSee('Postar')
            ->assertSee('Mexer nas duas juntas')
            ->assertSee('1080×1920')
            ->assertDontSee('function imageZoom', false);
    }

    public function test_analisar_fotos_devolve_resumo_guarda_e_conta_no_limite(): void
    {
        $this->fakeAi();
        $this->actingAs($this->p)->postJson(route('personal.students.compare.analyze', $this->s), ['left' => $this->b->id, 'right' => $this->a->id])
            ->assertOk()
            ->assertJsonPath('analysis.result.summary', 'Coxas com mais volume e cintura mais fina.')
            ->assertJsonPath('analysis.before', $this->a->date->format('d/m/Y'));

        $this->assertSame(1, DB::table('ai_usages')->where('user_id', $this->p->id)->count());

        // GET devolve a análise guardada sem chamar a IA de novo
        $this->actingAs($this->p)->getJson(route('personal.students.compare.cached', [$this->s, 'left' => $this->a->id, 'right' => $this->b->id]))
            ->assertOk()->assertJsonPath('analysis.angles.0', 'frente');
        $this->assertSame(1, DB::table('ai_usages')->where('user_id', $this->p->id)->count());
    }

    public function test_nao_analisa_aluno_de_outro_personal(): void
    {
        $other = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $other->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->actingAs($other)->postJson(route('personal.students.compare.analyze', $this->s), ['left' => $this->a->id, 'right' => $this->b->id])
            ->assertStatus(403);
    }

    public function test_mesma_avaliacao_nos_dois_lados_nao_chama_ia(): void
    {
        $this->actingAs($this->p)->postJson(route('personal.students.compare.analyze', $this->s), ['left' => $this->a->id, 'right' => $this->a->id])
            ->assertStatus(422);
        $this->assertSame(0, DB::table('ai_usages')->count());
    }
}
