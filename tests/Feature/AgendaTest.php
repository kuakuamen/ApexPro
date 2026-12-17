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

/**
 * Agenda do personal: painel, assessor do WhatsApp e lembrete 1 hora antes.
 */
class AgendaTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-token-0123456789abcdef0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.assistant.token' => self::TOKEN]);
        Carbon::setTestNow(Carbon::parse('2026-12-05 10:00', config('app.timezone'))); // sábado
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function personal(string $phone = '(45) 99999-8888', string $name = 'Eduardo Luiz'): User
    {
        $p = User::factory()->create(['role' => 'personal', 'name' => $name, 'phone' => $phone, 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create([
            'user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth(),
        ]);

        return $p;
    }

    private function student(User $personal, string $name, string $gender = 'M'): User
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => $name, 'gender' => $gender, 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $personal->id, 'student_id' => $s->id, 'type' => 'personal']);

        return $s;
    }

    private function api(string $from = '5545999998888'): self
    {
        return $this->withHeaders([
            'Authorization' => 'Bearer ' . self::TOKEN,
            'X-Whatsapp-From' => $from,
            'Accept' => 'application/json',
        ]);
    }

    private function system(): self
    {
        return $this->withHeaders(['Authorization' => 'Bearer ' . self::TOKEN, 'Accept' => 'application/json']);
    }

    // ── WhatsApp ───────────────────────────────────────────────────────────

    public function test_whatsapp_adds_event_for_student_with_default_title(): void
    {
        $p = $this->personal();
        $pedro = $this->student($p, 'Pedro Henrique');

        $this->api()->getJson('/api/assistant/agenda')
            ->assertOk()->assertJsonPath('now', '2026-12-05 10:00')->assertJsonPath('today_weekday', 'Sábado');

        $this->api()->postJson('/api/assistant/agenda', [
            'type' => 'avaliacao', 'starts_at' => '2026-12-08 08:00', 'student_id' => $pedro->id,
        ])->assertCreated()
            ->assertJsonPath('event.title', 'Avaliação física · Pedro Henrique')
            ->assertJsonPath('event.weekday', 'Terça-feira')
            ->assertJsonPath('event.starts_at', '2026-12-08 08:00');

        $this->assertDatabaseHas('agenda_events', ['personal_id' => $p->id, 'student_id' => $pedro->id, 'source' => 'whatsapp']);
    }

    public function test_whatsapp_accepts_person_without_registration(): void
    {
        $this->personal();

        $this->api()->postJson('/api/assistant/agenda', [
            'type' => 'reposicao', 'starts_at' => '2026-12-20 18:00', 'person_name' => 'Maria',
        ])->assertCreated()->assertJsonPath('event.person', 'Maria')->assertJsonPath('event.title', 'Reposição de aula · Maria');
    }

    public function test_whatsapp_does_not_duplicate_but_books_again_after_panel_deletion(): void
    {
        $p = $this->personal();
        $glaucia = $this->student($p, 'Glaucia Mulinari', 'F');
        $jose = ['type' => 'avaliacao', 'starts_at' => '2026-12-12 08:30', 'person_name' => 'José'];
        $gla = ['type' => 'avaliacao', 'starts_at' => '2026-12-12 08:00', 'student_id' => $glaucia->id];
        $check = fn (array $d) => $this->api()->getJson('/api/assistant/agenda/check?' . http_build_query($d))->assertOk();

        foreach ([$jose, $gla] as $d) {
            $check($d)->assertJsonPath('exists', null);
            $id = $this->api()->postJson('/api/assistant/agenda', $d)->assertCreated()->json('event.id');
            $check($d)->assertJsonPath('exists.id', $id);
            $this->api()->postJson('/api/assistant/agenda', $d)->assertStatus(409)
                ->assertJsonPath('error', 'already_exists')->assertJsonPath('event.id', $id);
        }
        $this->assertSame(2, AgendaEvent::count());
        $check(['person_name' => 'JOSE'] + $jose)->assertJsonPath('exists.person', 'José');

        // Excluídos no painel: pedir de novo agenda de novo.
        foreach (AgendaEvent::all() as $e) {
            $this->flushHeaders()->actingAs($p)->delete('/personal/agenda/' . $e->id)->assertRedirect();
        }
        foreach ([$jose, $gla] as $d) {
            $check($d)->assertJsonPath('exists', null);
            $this->api()->postJson('/api/assistant/agenda', $d)->assertCreated();
        }
        $this->assertSame(2, AgendaEvent::where('status', 'scheduled')->count());
    }

    public function test_check_shows_others_at_same_time_and_never_another_personals(): void
    {
        $p = $this->personal();
        $other = $this->personal('(45) 98888-7777', 'Outro');
        $d = ['type' => 'aula', 'starts_at' => '2026-12-12 08:00', 'person_name' => 'Ana'];
        app(\App\Services\AgendaService::class)->create($other, $d);
        $url = fn (array $x) => '/api/assistant/agenda/check?' . http_build_query($x + $d);

        $this->api()->getJson($url([]))->assertOk()->assertJsonPath('exists', null)->assertJsonCount(0, 'same_time');
        $this->api()->postJson('/api/assistant/agenda', $d)->assertCreated();
        $this->api()->getJson($url(['person_name' => 'Bia']))->assertJsonPath('exists', null)->assertJsonPath('same_time.0.person', 'Ana');
        $this->api()->getJson($url(['starts_at' => '2026-12-01 08:00']))->assertStatus(422);
        $this->assertSame(1, AgendaEvent::where('personal_id', $p->id)->count());
    }

    public function test_past_date_and_foreign_student_are_refused(): void
    {
        $this->personal();
        $other = $this->personal('(45) 98888-7777', 'Outro');
        $theirs = $this->student($other, 'Aluno do outro');

        $this->api()->postJson('/api/assistant/agenda', ['type' => 'aula', 'starts_at' => '2026-12-04 08:00'])
            ->assertStatus(422)->assertJsonValidationErrors('starts_at');
        $this->api()->postJson('/api/assistant/agenda', ['type' => 'aula', 'starts_at' => '2026-12-08 08:00', 'student_id' => $theirs->id])
            ->assertStatus(422)->assertJsonValidationErrors('student_id');

        $this->assertSame(0, AgendaEvent::count());
    }

    public function test_whatsapp_agenda_lists_fixed_weekly_schedule_only_of_own_personal(): void
    {
        $me = $this->personal();
        $ana = $this->student($me, "Ana Souza", "F");
        $other = $this->personal("(45) 98888-7777", "Outro");
        WeeklySlot::create(["personal_id" => $me->id, "person_name" => "Pedro", "weekday" => 3, "start_time" => "18:00", "duration_min" => 60]);
        WeeklySlot::create(["personal_id" => $me->id, "student_id" => $ana->id, "weekday" => 1, "start_time" => "07:30", "duration_min" => 45, "notes" => "costas"]);
        WeeklySlot::create(["personal_id" => $other->id, "person_name" => "Alheio", "weekday" => 1, "start_time" => "06:00"]);

        $this->api()->getJson("/api/assistant/agenda")->assertOk()
            ->assertJsonCount(2, "fixed_schedule")
            ->assertJsonPath("fixed_schedule.0.weekday_label", "Segunda")
            ->assertJsonPath("fixed_schedule.0.start", "07:30")
            ->assertJsonPath("fixed_schedule.0.end", "08:15")
            ->assertJsonPath("fixed_schedule.0.person", "Ana Souza")
            ->assertJsonPath("fixed_schedule.0.notes", "costas")
            ->assertJsonPath("fixed_schedule.1.weekday_label", "Quarta")
            ->assertJsonPath("fixed_schedule.1.person", "Pedro")
            ->assertJsonMissing(["person" => "Alheio"]);
    }

    public function test_whatsapp_moves_student_to_other_days_and_times(): void
    {
        $me = $this->personal();
        $maria = $this->student($me, "Maria Lima", "F");
        $ter = WeeklySlot::create(["personal_id" => $me->id, "student_id" => $maria->id, "weekday" => 2, "start_time" => "15:00", "duration_min" => 60]);
        $qui = WeeklySlot::create(["personal_id" => $me->id, "student_id" => $maria->id, "weekday" => 4, "start_time" => "15:00", "duration_min" => 60]);
        WeeklySlot::create(["personal_id" => $me->id, "person_name" => "Pedro", "weekday" => 3, "start_time" => "18:00"]);

        $this->api()->postJson("/api/assistant/agenda/slots/change", [
            "remove_ids" => [$ter->id, $qui->id],
            "add" => [["student_id" => $maria->id, "weekdays" => [3, 5], "time" => "18:00"]],
        ])->assertOk()
            ->assertJsonCount(2, "removed")->assertJsonCount(2, "added")
            ->assertJsonPath("added.0.weekday_label", "Quarta")->assertJsonPath("added.1.weekday_label", "Sexta")
            ->assertJsonPath("added.0.person", "Maria Lima")
            ->assertJsonPath("same_time_as.0.person", "Pedro")
            ->assertJsonCount(3, "fixed_schedule");

        $this->assertSame([3, 5], WeeklySlot::where("student_id", $maria->id)->orderBy("weekday")->pluck("weekday")->all());
    }

    public function test_whatsapp_swaps_person_and_skips_duplicates(): void
    {
        $me = $this->personal();
        $seg = WeeklySlot::create(["personal_id" => $me->id, "person_name" => "Gabi", "weekday" => 1, "start_time" => "14:00"]);
        $qua = WeeklySlot::create(["personal_id" => $me->id, "person_name" => "Gabi", "weekday" => 3, "start_time" => "14:00"]);
        WeeklySlot::create(["personal_id" => $me->id, "person_name" => "Fernanda", "weekday" => 3, "start_time" => "14:00"]);

        $this->api()->postJson("/api/assistant/agenda/slots/change", [
            "remove_ids" => [$seg->id, $qua->id],
            "add" => [["person_name" => "Fernanda", "weekdays" => [1, 3], "time" => "14:00"]],
        ])->assertOk()->assertJsonCount(1, "added")->assertJsonCount(1, "skipped")
            ->assertJsonPath("skipped.0.reason", "already_there");

        $this->assertSame(0, WeeklySlot::where("person_name", "Gabi")->count());
        $this->assertSame(2, WeeklySlot::where("person_name", "Fernanda")->count());
    }

    public function test_slot_change_is_all_or_nothing_and_never_touches_other_personal(): void
    {
        $me = $this->personal();
        $other = $this->personal("(45) 98888-7777", "Outro");
        $theirStudent = $this->student($other, "Aluno Alheio");
        $mine = WeeklySlot::create(["personal_id" => $me->id, "person_name" => "Gabi", "weekday" => 1, "start_time" => "14:00"]);
        $theirs = WeeklySlot::create(["personal_id" => $other->id, "person_name" => "X", "weekday" => 1, "start_time" => "06:00"]);

        // horário de outro personal: nada é apagado
        $this->api()->postJson("/api/assistant/agenda/slots/change", ["remove_ids" => [$mine->id, $theirs->id]])
            ->assertNotFound()->assertJsonPath("error", "slot_not_found")->assertJsonPath("missing_ids.0", $theirs->id);
        // aluno de outro personal
        $this->api()->postJson("/api/assistant/agenda/slots/change", [
            "remove_ids" => [$mine->id], "add" => [["student_id" => $theirStudent->id, "weekdays" => [1], "time" => "14:00"]],
        ])->assertNotFound()->assertJsonPath("error", "student_not_found");
        // sem nada / sem pessoa / hora inválida
        $this->api()->postJson("/api/assistant/agenda/slots/change", [])->assertStatus(422)->assertJsonPath("error", "nothing_to_change");
        $this->api()->postJson("/api/assistant/agenda/slots/change", ["add" => [["weekdays" => [1], "time" => "14:00"]]])
            ->assertStatus(422)->assertJsonPath("error", "person_required");
        $this->api()->postJson("/api/assistant/agenda/slots/change", ["add" => [["person_name" => "A", "weekdays" => [9], "time" => "25:00"]]])
            ->assertStatus(422);

        $this->assertSame(2, WeeklySlot::count());
    }

    public function test_cannot_touch_another_personals_event(): void
    {
        $this->personal();
        $other = $this->personal('(45) 98888-7777', 'Outro');
        $event = AgendaEvent::create(['personal_id' => $other->id, 'type' => 'aula', 'title' => 'Aula', 'starts_at' => now()->addDay()]);

        $this->api()->patchJson("/api/assistant/agenda/{$event->id}/done")->assertNotFound()->assertJsonPath('error', 'event_not_found');
        $this->api()->getJson('/api/assistant/agenda')->assertOk()->assertJsonCount(0, 'events');
    }

    public function test_reschedule_resets_reminder_and_cancel_hides_event(): void
    {
        $p = $this->personal();
        $event = AgendaEvent::create(['personal_id' => $p->id, 'type' => 'aula', 'title' => 'Aula', 'starts_at' => now()->addMinutes(30), 'reminder_sent_at' => now()]);

        $this->api()->patchJson("/api/assistant/agenda/{$event->id}", ['starts_at' => '2026-12-06 09:00'])
            ->assertOk()->assertJsonPath('event.starts_at', '2026-12-06 09:00')->assertJsonPath('event.reminder_sent', false);

        $this->api()->deleteJson("/api/assistant/agenda/{$event->id}")->assertOk()->assertJsonPath('event.status', 'cancelled');
        $this->api()->getJson('/api/assistant/agenda')->assertJsonCount(0, 'events');
    }

    // ── Lembrete 1 hora antes ──────────────────────────────────────────────

    public function test_reminder_is_due_within_one_hour_and_sent_only_once(): void
    {
        $p = $this->personal();
        $ana = $this->student($p, 'Ana', 'F');
        $soon = AgendaEvent::create(['personal_id' => $p->id, 'student_id' => $ana->id, 'type' => 'avaliacao', 'title' => 'Avaliação física · Ana', 'starts_at' => '2026-12-05 10:50']);
        AgendaEvent::create(['personal_id' => $p->id, 'type' => 'aula', 'title' => 'Mais tarde', 'starts_at' => '2026-12-05 15:00']);
        AgendaEvent::query()->update(['created_at' => now()->subDay()]);

        $this->system()->getJson('/api/assistant/system/reminders/due')
            ->assertOk()
            ->assertJsonCount(1, 'reminders')
            ->assertJsonPath('reminders.0.id', $soon->id)
            ->assertJsonPath('reminders.0.to', '554599998888')
            ->assertJsonPath('reminders.0.message', '⏰ Eduardo, hoje às 10:50 você tem a avaliação física da Ana. Não esqueça!');

        $this->system()->postJson("/api/assistant/system/reminders/{$soon->id}/sent")->assertOk()->assertJsonPath('updated', true);
        $this->system()->getJson('/api/assistant/system/reminders/due')->assertJsonCount(0, 'reminders');
    }

    public function test_no_reminder_for_done_just_created_or_without_subscription(): void
    {
        $p = $this->personal();
        AgendaEvent::create(['personal_id' => $p->id, 'type' => 'aula', 'title' => 'Concluída', 'starts_at' => now()->addMinutes(30), 'status' => 'done', 'created_at' => now()->subDay()]);
        AgendaEvent::create(['personal_id' => $p->id, 'type' => 'aula', 'title' => 'Acabou de marcar', 'starts_at' => now()->addMinutes(40)]);

        $lapsed = $this->personal('(45) 97777-6666', 'Sem assinatura');
        $lapsed->professionalSubscription->update(['status' => 'suspended', 'expires_at' => now()->subDays(10)]);
        AgendaEvent::create(['personal_id' => $lapsed->id, 'type' => 'aula', 'title' => 'Aula', 'starts_at' => now()->addMinutes(30), 'created_at' => now()->subDay()]);
        AgendaEvent::where('title', '!=', 'Acabou de marcar')->update(['created_at' => now()->subDay()]);

        $this->system()->getJson('/api/assistant/system/reminders/due')->assertOk()->assertJsonCount(0, 'reminders');
    }

    public function test_reminder_routes_require_token(): void
    {
        $this->getJson('/api/assistant/system/reminders/due')->assertStatus(401);
    }

    // ── Painel ─────────────────────────────────────────────────────────────

    public function test_panel_creates_event_and_dashboard_shows_it(): void
    {
        $p = $this->personal();
        $lucas = $this->student($p, 'Lucas');

        $this->actingAs($p)->post(route('personal.agenda.store'), [
            'type' => 'aula', 'student_id' => $lucas->id, 'date' => '2026-12-05', 'time' => '15:00',
        ])->assertRedirect(route('personal.agenda.index'));

        $this->actingAs($p)->get(route('personal.agenda.index'))->assertOk()->assertSee('Aula · Lucas');
        $this->actingAs($p)->get(route('personal.dashboard'))->assertOk()
            ->assertSee('Agenda de hoje')->assertSee('Próximo: 15:00 · Lucas')->assertSee('Pagamentos atrasados');
    }

    public function test_panel_cannot_delete_another_personals_event(): void
    {
        $p = $this->personal();
        $other = $this->personal('(45) 98888-7777', 'Outro');
        $event = AgendaEvent::create(['personal_id' => $other->id, 'type' => 'aula', 'title' => 'Aula', 'starts_at' => now()->addDay()]);

        $this->actingAs($p)->delete(route('personal.agenda.destroy', $event))->assertNotFound();
        $this->assertDatabaseHas('agenda_events', ['id' => $event->id]);
    }
}
