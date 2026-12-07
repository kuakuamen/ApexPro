<?php

namespace Tests\Feature;

use App\Models\FinancialPlan;
use App\Models\Payment;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\StudentPlan;
use App\Models\User;
use App\Support\BillingDigest;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Lembrete diário das mensalidades no WhatsApp do personal (o Apex nunca escreve ao aluno). */
class BillingDigestTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-token-0123456789abcdef0123456789abcdef';

    private User $p;
    private FinancialPlan $fp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.assistant.token' => self::TOKEN]);
        Carbon::setTestNow('2026-12-15 09:00:00');
        $this->p = User::factory()->create(['role' => 'personal', 'name' => 'Eduardo Luiz', 'phone' => '(45) 99999-8888',
            'is_active' => true, 'max_students' => 0, 'pix_key' => 'eduardo@pix.com']);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->fp = FinancialPlan::create(['personal_id' => $this->p->id, 'name' => 'Mensal', 'price' => 250, 'periodicity' => 'monthly', 'active' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function student(string $name, string $due, string $status = 'active', ?string $phone = '(45) 98888-7777'): StudentPlan
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => $name, 'is_active' => true, 'phone' => $phone]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $s->id, 'type' => 'personal']);

        return StudentPlan::create(['student_id' => $s->id, 'personal_id' => $this->p->id, 'financial_plan_id' => $this->fp->id,
            'start_date' => '2026-10-01', 'due_date' => $due, 'periodicity' => 'monthly', 'status' => $status]);
    }

    private function late(StudentPlan $sp, string $due): Payment
    {
        return Payment::create(['student_plan_id' => $sp->id, 'student_id' => $sp->student_id, 'personal_id' => $this->p->id,
            'amount' => 180, 'status' => 'overdue', 'due_date' => $due]);
    }

    private function system(): self
    {
        return $this->withHeaders(['Authorization' => 'Bearer ' . self::TOKEN, 'Accept' => 'application/json']);
    }

    public function test_lembrete_avisa_so_no_dia_do_vencimento(): void
    {
        $this->student('Ana Paula', '2026-12-15');
        $this->student('Bruno Lima', '2026-12-16');                         // amanhã: fora
        $this->student('Carla Dias', '2026-12-20');                         // longe: fora
        $this->late($this->student('João Miguel', '2026-12-12', 'suspended'), '2026-12-12'); // atrasado: fora

        $items = BillingDigest::items($this->p);
        $this->assertSame(['Ana Paula'], $items->map(fn ($i) => $i['student']->name)->all());

        $msg = BillingDigest::message($this->p, $items);
        $this->assertStringContainsString('Bom dia, Eduardo!', $msg);
        $this->assertStringContainsString('*Ana Paula*: R$ 250,00, vence hoje', $msg);
        $this->assertStringContainsString('/cobrar/s/', $msg);
        foreach (['Bruno', 'Carla', 'João', 'Alunos sem treinar'] as $no) {
            $this->assertStringNotContainsString($no, $msg);
        }
    }

    private function trainee(string $name, string $planCreated, ?string $lastLog = null, bool $active = true): User
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => $name, 'is_active' => $active, 'phone' => '(45) 97777-6666']);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $s->id, 'type' => 'personal']);
        $w = \App\Models\WorkoutPlan::create(['student_id' => $s->id, 'personal_id' => $this->p->id, 'name' => 'Treino', 'is_active' => true]);
        $w->forceFill(['created_at' => $planCreated])->save();
        if ($lastLog) {
            $d = \App\Models\WorkoutDay::create(['workout_plan_id' => $w->id, 'name' => 'A', 'order' => 1]);
            $ex = \App\Models\Exercise::create(['workout_day_id' => $d->id, 'name' => 'Agachamento', 'sets' => 3, 'reps' => '12', 'order' => 1]);
            \App\Models\WorkoutLog::create(['student_id' => $s->id, 'exercise_id' => $ex->id, 'date' => $lastLog, 'completed_at' => $lastLog . ' 10:00:00']);
        }

        return $s;
    }

    public function test_aluno_ativo_sem_treinar_avisa_com_5_e_10_dias(): void
    {
        $this->trainee('Paulo Cinco', '2026-11-01', '2026-12-10');          // 5 dias: aviso
        $this->trainee('Dani Dez', '2026-11-01', '2026-12-05');             // 10 dias: aviso
        $this->trainee('Sete Silva', '2026-11-01', '2026-12-08');           // 7 dias: só no painel
        $this->trainee('Treinou Ontem', '2026-11-01', '2026-12-14');        // em dia: fora
        $this->trainee('Novo Plano', '2026-12-13', '2026-11-20');           // treino novo há 2 dias: conta dele
        $this->trainee('Desativado', '2026-11-01', '2026-12-10', false);    // inativo: fora
        $bloq = $this->trainee('Bloqueado', '2026-11-01', '2026-12-10');    // venceu e não pagou: fora
        StudentPlan::create(['student_id' => $bloq->id, 'personal_id' => $this->p->id, 'financial_plan_id' => $this->fp->id,
            'start_date' => '2026-10-01', 'due_date' => '2026-12-01', 'periodicity' => 'monthly', 'status' => 'suspended']);

        $all = \App\Support\InactiveStudents::for($this->p);
        $this->assertSame(['Dani Dez', 'Sete Silva', 'Paulo Cinco'], $all->map(fn ($r) => $r['student']->name)->all());
        $this->assertSame(['Dani Dez', 'Paulo Cinco'], \App\Support\InactiveStudents::alertsToday($this->p)->map(fn ($r) => $r['student']->name)->all());

        // Vai no lembrete da manhã mesmo sem mensalidade no dia
        $res = $this->system()->getJson('/api/assistant/system/billing/due')->assertOk()->assertJsonCount(1, 'digests');
        $msg = $res->json('digests.0.message');
        $this->assertStringContainsString('Alunos sem treinar', $msg);
        $this->assertStringContainsString('*Dani Dez*: 10 dias sem treinar', $msg);
        $this->assertStringContainsString('*Paulo Cinco*: 5 dias sem treinar', $msg);
        $this->assertStringNotContainsString('Mensalidades de hoje', $msg);
        $this->assertStringNotContainsString('Sete', $msg);

        // Link: mensagem pronta para o aluno
        $link = collect(explode("\n", $msg))->first(fn ($l) => str_contains($l, '/cobrar/a/'));
        $url = $this->get(trim(substr($link, strpos($link, 'http'))))->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/5545977776666?text=', $url);
        $this->assertStringContainsString(rawurlencode('Oi, Dani!'), $url);

        // Painel do personal mostra o quadro
        $this->actingAs($this->p)->get(route('personal.dashboard'))->assertOk()
            ->assertSee('Alunos sem treinar')->assertSee('Sete Silva')->assertSee('7 dias sem treinar');

        // Desligado: some do WhatsApp
        $this->actingAs($this->p)->post(route('personal.inactivity-alert'), ['on' => 0])->assertRedirect();
        $this->assertFalse($this->p->fresh()->inactivity_alert);
        $this->system()->getJson('/api/assistant/system/billing/due')->assertJsonCount(0, 'digests');
    }

    public function test_robo_recebe_um_lembrete_por_dia_a_partir_das_8h(): void
    {
        $this->student('Ana Paula', '2026-12-15');

        Carbon::setTestNow('2026-12-15 07:30:00');
        $this->system()->getJson('/api/assistant/system/billing/due')->assertOk()->assertJsonCount(0, 'digests');

        Carbon::setTestNow('2026-12-15 08:05:00');
        $this->system()->getJson('/api/assistant/system/billing/due')->assertOk()
            ->assertJsonCount(1, 'digests')
            ->assertJsonPath('digests.0.to', '5545999998888')
            ->assertJsonPath('digests.0.count', 1);

        $this->system()->postJson("/api/assistant/system/billing/{$this->p->id}/sent")->assertOk()->assertJsonPath('updated', true);
        $this->system()->getJson('/api/assistant/system/billing/due')->assertJsonCount(0, 'digests');

        // No dia seguinte volta, se alguém vence nesse dia
        Carbon::setTestNow('2026-12-16 08:05:00');
        $this->student('Bruno Lima', '2026-12-16');
        $this->system()->getJson('/api/assistant/system/billing/due')->assertJsonCount(1, 'digests');

        // Desligado: não manda; sem token: 401
        $this->p->update(['billing_digest' => false]);
        $this->system()->getJson('/api/assistant/system/billing/due')->assertJsonCount(0, 'digests');
        $this->flushHeaders()->getJson('/api/assistant/system/billing/due')->assertStatus(401);
    }

    public function test_link_abre_whatsapp_com_mensagem_pronta_para_o_aluno(): void
    {
        $sp = $this->student('Ana Paula', '2026-12-15');
        $link = BillingDigest::link('s', $sp->id);

        $res = $this->get($link)->assertRedirect();
        $url = $res->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/5545988887777?text=', $url);
        $text = rawurldecode(substr($url, strpos($url, '=') + 1));
        $this->assertStringContainsString('Oi, Ana!', $text);
        $this->assertStringContainsString('R$ 250,00 vence hoje', $text);
        $this->assertStringContainsString('Pix: eduardo@pix.com', $text);

        $pay = $this->late($this->student('João Miguel', '2026-12-12', 'suspended'), '2026-12-12');
        $url2 = $this->get(BillingDigest::link('p', $pay->id))->headers->get('Location');
        $this->assertStringContainsString(rawurlencode('venceu em 12/12'), $url2);

        // Assinatura errada ou trocada de tipo: 404
        $this->get("/cobrar/s/{$sp->id}/000000000000")->assertNotFound();
        $this->get('/cobrar/p/' . $sp->id . '/' . BillingDigest::signature('s', $sp->id))->assertNotFound();
    }

    public function test_personal_liga_desliga_e_salva_chave_pix(): void
    {
        $this->actingAs($this->p)->get(route('personal.financial.dashboard'))->assertOk()
            ->assertSee('Lembrete das mensalidades no seu WhatsApp')->assertSee('eduardo@pix.com');

        $this->actingAs($this->p)->post(route('personal.financial.billing-settings'), ['pix_key' => ' 45999998888 ', 'billing_digest' => '0'])
            ->assertRedirect()->assertSessionHas('success');
        $this->p->refresh();
        $this->assertSame('45999998888', $this->p->pix_key);
        $this->assertFalse($this->p->billing_digest);

        $aluno = User::factory()->create(['role' => 'aluno']);
        $this->actingAs($aluno)->post(route('personal.financial.billing-settings'), ['pix_key' => 'x'])->assertForbidden();
    }
}
