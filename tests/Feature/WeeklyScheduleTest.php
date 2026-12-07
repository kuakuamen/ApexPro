<?php

namespace Tests\Feature;

use App\Models\AgendaEvent;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Models\WeeklySlot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Agenda → Horários da semana (a planilha de horários fixos dos alunos). */
class WeeklyScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $p;
    private User $joao;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-12-02 09:00:00'); // quarta
        $this->p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->joao = User::factory()->create(['role' => 'aluno', 'name' => 'João Silva']);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $this->joao->id, 'type' => 'personal']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_adiciona_aluno_em_varios_dias_e_mostra_na_grade(): void
    {
        $this->actingAs($this->p)->post(route('personal.agenda.slots.store'), [
            'student_id' => $this->joao->id, 'weekdays' => [1, 3, 5], 'time' => '07:00', 'duration_min' => 60,
        ])->assertRedirect(route('personal.agenda.index'))->assertSessionHas('success', '3 horários adicionados.');
        $this->actingAs($this->p)->post(route('personal.agenda.slots.store'), [
            'student_id' => '', 'person_name' => 'Maria Avulsa', 'weekdays' => [2, 4], 'time' => '18:30',
        ]);
        AgendaEvent::create(['personal_id' => $this->p->id, 'type' => 'avaliacao', 'title' => 'Avaliação · Pedro', 'person_name' => 'Pedro',
            'starts_at' => '2026-12-04 10:00:00']);

        $this->assertSame(5, WeeklySlot::count());
        $this->actingAs($this->p)->get(route('personal.agenda.index'))->assertOk()
            ->assertSee('Horários da semana')->assertSee('João Silva')->assertSee('Maria Avulsa')
            ->assertSee('07:00')->assertSee('18:30')->assertSee('até 08:00')
            ->assertSee('2 alunos · 5 aulas por semana')
            ->assertSee('Pedro')->assertSee('só nesta semana');

        // a lista de compromissos continua na outra aba
        $this->actingAs($this->p)->get(route('personal.agenda.index', ['ver' => 'compromissos']))->assertOk()
            ->assertSee('Próximos compromissos')->assertDontSee('Adicionar horário fixo');
    }

    public function test_mudar_e_remover_um_dia_ou_todos(): void
    {
        foreach ([1, 3, 5] as $d) {
            WeeklySlot::create(['personal_id' => $this->p->id, 'student_id' => $this->joao->id, 'weekday' => $d, 'start_time' => '07:00']);
        }
        $seg = WeeklySlot::where('weekday', 1)->first();

        $this->actingAs($this->p)->put(route('personal.agenda.slots.update', $seg), ['weekday' => 2, 'time' => '08:00'])->assertRedirect();
        $this->assertSame(['08:00', 2], [substr($seg->fresh()->start_time, 0, 5), $seg->fresh()->weekday]);
        $this->assertSame(2, WeeklySlot::where('start_time', 'like', '07:00%')->count());

        $qua = WeeklySlot::where('weekday', 3)->first();
        $this->actingAs($this->p)->put(route('personal.agenda.slots.update', $qua), ['weekday' => 3, 'time' => '06:30', 'all_days' => 1])->assertRedirect();
        $this->assertSame(2, WeeklySlot::where('start_time', 'like', '06:30%')->count());

        $this->actingAs($this->p)->delete(route('personal.agenda.slots.destroy', $qua), ['all_days' => 1])
            ->assertSessionHas('success', '2 horários removidos.');
        $this->assertSame(1, WeeklySlot::count());
    }

    public function test_validacoes_e_dono(): void
    {
        $this->actingAs($this->p)->post(route('personal.agenda.slots.store'), ['student_id' => $this->joao->id, 'time' => '07:00'])
            ->assertSessionHasErrors('weekdays');
        $this->actingAs($this->p)->post(route('personal.agenda.slots.store'), ['weekdays' => [1], 'time' => '07:00'])
            ->assertSessionHasErrors('person_name');

        $alheio = User::factory()->create(['role' => 'aluno']);
        $this->actingAs($this->p)->post(route('personal.agenda.slots.store'), ['student_id' => $alheio->id, 'weekdays' => [1], 'time' => '07:00'])
            ->assertForbidden();

        $slot = WeeklySlot::create(['personal_id' => $this->p->id, 'person_name' => 'X', 'weekday' => 1, 'start_time' => '07:00']);
        $outro = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $outro->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->actingAs($outro)->delete(route('personal.agenda.slots.destroy', $slot))->assertNotFound();
        $this->assertTrue($slot->exists());
    }
}
