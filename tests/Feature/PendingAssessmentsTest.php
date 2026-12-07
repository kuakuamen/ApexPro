<?php

namespace Tests\Feature;

use App\Models\AgendaEvent;
use App\Models\BodyMeasurement;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Tela de avaliações: atrasadas, vencendo em 7 dias, sem avaliação; marcar na agenda. */
class PendingAssessmentsTest extends TestCase
{
    use RefreshDatabase;

    private User $p;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-12-15 10:00:00');
        $this->p = User::factory()->create(['role' => 'personal', 'name' => 'Eduardo Luiz', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function aluno(string $name, ?int $lastDaysAgo, int $freq = 30, ?string $phone = '(45) 99911-2233'): User
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => $name, 'phone' => $phone, 'is_active' => true, 'assessment_frequency' => $freq, 'created_at' => now()->subDays(40)]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $s->id, 'type' => 'personal']);
        if ($lastDaysAgo !== null) {
            BodyMeasurement::forceCreate(['student_id' => $s->id, 'professional_id' => $this->p->id, 'date' => now()->subDays($lastDaysAgo)->toDateString(), 'weight' => 80.5]);
        }

        return $s;
    }

    public function test_separa_atrasadas_vencendo_e_sem_avaliacao_pelo_prazo_de_cada_aluno(): void
    {
        $this->aluno('Ana Atrasada', 50);            // 30 dias → 20 de atraso
        $this->aluno('Bruno Quinzenal', 20, 15);     // 15 dias → 5 de atraso
        $this->aluno('Carla Vencendo', 26);          // vence em 4 dias
        $this->aluno('Davi Em Dia', 5);
        $this->aluno('Eva Nova', null);

        $this->actingAs($this->p)->get(route('personal.assessments.pending', ['type' => 'overdue']))
            ->assertOk()
            ->assertSeeInOrder(['Ana Atrasada', 'Bruno Quinzenal'])
            ->assertSee('20 dias de atraso')->assertSee('5 dias de atraso')
            ->assertDontSee('Carla Vencendo')->assertDontSee('Davi Em Dia')->assertDontSee('Eva Nova')
            ->assertSee('1 de 5 com a avaliação no prazo')
            ->assertSee('wa.me/5545999112233', false);

        $this->actingAs($this->p)->get(route('personal.assessments.pending', ['type' => 'soon']))
            ->assertOk()->assertSee('Carla Vencendo')->assertSee('vence em 4 dias')->assertDontSee('Ana Atrasada');

        $this->actingAs($this->p)->get(route('personal.assessments.pending', ['type' => 'missing']))
            ->assertOk()->assertSee('Eva Nova')->assertSee('Nunca avaliado')->assertDontSee('Ana Atrasada');
    }

    public function test_marcar_avaliacao_volta_para_a_lista_e_mostra_marcada(): void
    {
        $ana = $this->aluno('Ana Atrasada', 50);

        $this->actingAs($this->p)->from(route('personal.assessments.pending', ['type' => 'overdue']))
            ->post(route('personal.agenda.store'), ['type' => 'avaliacao', 'student_id' => $ana->id, 'date' => '2026-12-17', 'time' => '15:00', 'voltar' => 'avaliacoes'])
            ->assertRedirect(route('personal.assessments.pending', ['type' => 'overdue']));

        $this->assertDatabaseHas('agenda_events', ['student_id' => $ana->id, 'type' => 'avaliacao', 'status' => 'scheduled']);
        $this->actingAs($this->p)->get(route('personal.assessments.pending', ['type' => 'overdue']))
            ->assertSee('Marcada 17/12 às 15:00')->assertSee('1 já marcado na agenda');
    }

    public function test_busca_e_tipo_antigo(): void
    {
        $this->aluno('Ana Atrasada', 50);
        $this->aluno('Bia Atrasada', 60);

        $this->actingAs($this->p)->get(route('personal.assessments.pending', ['type' => 'overdue', 'search' => 'bia']))
            ->assertOk()->assertSee('Bia Atrasada')->assertDontSee('Ana Atrasada');
        $this->actingAs($this->p)->get(route('personal.assessments.pending', ['type' => 'all']))->assertOk()->assertSee('Ana Atrasada');
    }

    public function test_menu_tem_um_item_so_e_a_tela_abre_na_primeira_aba_com_alunos(): void
    {
        $this->aluno('Carla Vencendo', 26);
        $this->aluno('Davi Em Dia', 5);

        // sem atrasados: abre direto em "Vencem em 7 dias"
        $r = $this->actingAs($this->p)->get(route('personal.assessments.pending'))->assertOk();
        $r->assertSee('Carla Vencendo')->assertDontSee('Davi Em Dia')->assertDontSee('Avaliações atrasadas');

        $this->actingAs($this->p)->get(route('personal.assessments.pending', ['type' => 'ok']))
            ->assertOk()->assertSee('Davi Em Dia')->assertSee('próxima em 09/01')->assertDontSee('wa.me', false);
    }
}
