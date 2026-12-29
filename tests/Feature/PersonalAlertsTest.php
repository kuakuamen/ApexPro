<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\PhotoCheckin;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Support\PersonalAlerts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Sininho da barra do topo: assinatura do personal, pagamentos atrasados e fotos novas. */
class PersonalAlertsTest extends TestCase
{
    use RefreshDatabase;

    private function personal($expires, array $sub = []): User
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true]);
        ProfessionalSubscription::create($sub + [
            'user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => $expires,
        ]);

        return $p;
    }

    private function student(User $personal, string $name): User
    {
        $s = User::factory()->create(['role' => 'aluno', 'is_active' => true, 'name' => $name]);
        ProfessionalStudent::create(['professional_id' => $personal->id, 'student_id' => $s->id, 'type' => 'personal']);

        return $s;
    }

    public function test_sem_nada_pendente_nao_mostra_numero(): void
    {
        $this->withoutVite();
        $p = $this->personal(now()->addMonths(2));

        $this->assertSame([], PersonalAlerts::for($p));
        $this->actingAs($p)->get(route('personal.profile'))->assertOk()
            ->assertSee('Nenhum aviso agora')->assertDontSee('class="tb-badge"', false);
    }

    public function test_assinatura_perto_de_vencer(): void
    {
        $alerts = PersonalAlerts::for($this->personal(now()->addDays(3)));
        $this->assertCount(1, $alerts);
        $this->assertSame('Assinatura vence em 3 dias', $alerts[0]['title']);
        $this->assertSame(route('subscription.renew.checkout', 'plan_mensal'), $alerts[0]['url']);

        // Conta dias do calendário: o número bate com a data, seja qual for a hora do vencimento.
        $this->travelTo(now()->setTime(10, 0));
        $this->assertSame('Assinatura vence em 3 dias', PersonalAlerts::subscriptionTitle($this->personal(now()->addDays(3)->setTime(23, 0))));
        $this->assertSame('Assinatura vence hoje', PersonalAlerts::subscriptionTitle($this->personal(now()->setTime(23, 0))));

        // No cartão renova sozinha: não manda pagar de novo.
        $card = PersonalAlerts::for($this->personal(now()->addDays(3), ['last_payment_method' => 'credit_card', 'asaas_subscription_id' => 'sub_1']));
        $this->assertSame(route('subscription.history'), $card[0]['url']);
        $this->assertStringContainsString('renova sozinha', $card[0]['text']);
    }

    public function test_pagamento_atrasado_e_fotos_novas_so_dos_proprios_alunos(): void
    {
        $eu = $this->personal(now()->addMonths(2));
        $outro = $this->personal(now()->addMonths(2));
        $meu = $this->student($eu, 'Joana Meuspassos');
        $dele = $this->student($outro, 'Carlos Deoutro');

        foreach ([[$eu, $meu], [$outro, $dele]] as [$p, $s]) {
            Payment::create(['personal_id' => $p->id, 'student_id' => $s->id, 'amount' => 150, 'due_date' => today()->subDay(), 'status' => 'pending']);
            PhotoCheckin::create(['personal_id' => $p->id, 'student_id' => $s->id, 'taken_on' => today(), 'sent_by' => 'aluno']);
        }

        $this->assertSame(['1 pagamento de aluno atrasado', 'Joana Meuspassos enviou fotos'], array_column(PersonalAlerts::for($eu), 'title'));

        // Resolveu: os avisos somem.
        Payment::where('personal_id', $eu->id)->update(['status' => 'paid', 'paid_at' => today()]);
        PhotoCheckin::where('personal_id', $eu->id)->update(['seen_at' => now()]);
        $this->assertSame([], PersonalAlerts::for($eu));
    }
}
