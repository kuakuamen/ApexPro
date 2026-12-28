<?php

namespace Tests\Feature;

use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Busca rápida de aluno na Tela Inicial: só os alunos do próprio personal entram na lista. */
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
        [, $alunoDeOutro] = $this->personalWith('Carlos Deoutro', '(11) 98888-7777');

        $html = $this->actingAs($eu)->get(route('personal.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('Buscar aluno pelo nome ou telefone', $html);
        $this->assertStringContainsString('Joana Meuspassos', $html);
        $this->assertStringContainsString('45999112233', $html);
        $this->assertStringContainsString('/personal/alunos/' . $meuAluno->id . '"', str_replace('\\/', '/', $html));
        $this->assertStringNotContainsString('Carlos Deoutro', $html);
        $this->assertStringNotContainsString('98888', $html);
        $this->assertStringNotContainsString('/personal/alunos/' . $alunoDeOutro->id . '"', str_replace('\\/', '/', $html));
    }
}
