<?php

namespace Tests\Feature;

use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Busca rápida de aluno na barra do topo: só os alunos do próprio personal entram na lista. */
class StudentQuickSearchTest extends TestCase
{
    use RefreshDatabase;

    private function personalWith(string $studentName, string $phone): array
    {
        $personal = User::factory()->create(['role' => 'personal', 'is_active' => true]);
        ProfessionalSubscription::create([
            'user_id' => $personal->id, 'plan_id' => 'plan_starter', 'plan_name' => 'Starter', 'max_students' => 15,
            'price' => 3, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth(),
        ]);
        $student = User::factory()->create(['role' => 'aluno', 'is_active' => true, 'name' => $studentName, 'phone' => $phone]);
        ProfessionalStudent::create(['professional_id' => $personal->id, 'student_id' => $student->id, 'type' => 'personal']);

        return [$personal, $student];
    }

    public function test_busca_mostra_so_os_alunos_do_personal(): void
    {
        $this->withoutVite();
        [$eu, $meuAluno] = $this->personalWith('Joana Meuspassos', '(45) 99911-2233');
        $this->personalWith('Carlos Deoutro', '(11) 98888-7777');

        // A barra aparece em qualquer tela do painel, sem carregar os alunos na página.
        foreach (['personal.dashboard', 'personal.agenda.index', 'personal.profile'] as $tela) {
            $this->actingAs($eu)->get(route($tela))->assertOk()
                ->assertSee('Buscar aluno por nome ou telefone')
                ->assertSee('class="tb-bell"', false);
        }

        $this->actingAs($eu)->getJson(route('personal.students.quick-search'))
            ->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Joana Meuspassos')
            ->assertJsonPath('0.digits', '45999112233')
            ->assertJsonPath('0.status', 'ativo')
            ->assertJsonPath('0.url', route('personal.students.show', $meuAluno->id));

        // Aluno não usa a busca do personal.
        $this->assertNotSame(200, $this->actingAs($meuAluno)->getJson(route('personal.students.quick-search'))->getStatusCode());
    }
}
