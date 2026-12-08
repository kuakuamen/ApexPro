<?php

namespace Tests\Feature;

use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Models\WorkoutPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Personal apaga aluno (cadastros de teste) pelo perfil, digitando APAGAR. */
class DeleteStudentTest extends TestCase
{
    use RefreshDatabase;

    private function personal(): User
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonth()]);

        return $p;
    }

    private function student(User $p): User
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => 'Aluno Teste', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);

        return $s;
    }

    public function test_apaga_aluno_e_dados_so_com_a_palavra_apagar(): void
    {
        $this->withoutVite();
        $p = $this->personal();
        $s = $this->student($p);
        WorkoutPlan::create(['student_id' => $s->id, 'personal_id' => $p->id, 'name' => 'Treino', 'is_active' => true]);

        $this->actingAs($p)->get(route('personal.students.show', $s))->assertOk()->assertSee('Apagar aluno');

        $this->actingAs($p)->delete(route('personal.students.destroy', $s), ['confirm' => 'sim'])->assertSessionHasErrors('confirm');
        $this->assertNotNull($s->fresh());

        $this->actingAs($p)->delete(route('personal.students.destroy', $s), ['confirm' => 'apagar'])
            ->assertRedirect(route('personal.students.index'));
        $this->assertNull($s->fresh());
        $this->assertSame(0, WorkoutPlan::where('student_id', $s->id)->count());
    }

    public function test_nao_apaga_aluno_de_outro_personal(): void
    {
        $p = $this->personal();
        $s = $this->student($this->personal());

        $this->actingAs($p)->delete(route('personal.students.destroy', $s), ['confirm' => 'APAGAR'])->assertForbidden();
        $this->assertNotNull($s->fresh());
    }

    public function test_aluno_com_outro_profissional_so_sai_da_lista(): void
    {
        $p = $this->personal();
        $s = $this->student($p);
        $nutri = User::factory()->create(['role' => 'nutri']);
        ProfessionalStudent::create(['professional_id' => $nutri->id, 'student_id' => $s->id, 'type' => 'nutri']);

        $this->actingAs($p)->delete(route('personal.students.destroy', $s), ['confirm' => 'APAGAR'])->assertRedirect();
        $this->assertNotNull($s->fresh());
        $this->assertFalse(ProfessionalStudent::where('professional_id', $p->id)->where('student_id', $s->id)->exists());
        $this->assertTrue(ProfessionalStudent::where('professional_id', $nutri->id)->where('student_id', $s->id)->exists());
    }
}
