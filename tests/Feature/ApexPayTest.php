<?php

namespace Tests\Feature;

use App\Http\Controllers\WalletController;
use App\Models\FinancialPlan;
use App\Models\Payment;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\StudentPlan;
use App\Models\User;
use App\Services\ApexPay\AnticipationQuote;
use App\Services\ApexPay\AsaasGateway;
use App\Services\ApexPay\PaymentGateway;
use App\Services\ApexPay\Receivable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Apex Pay: financeiro do aluno, carteira do personal e simulação de antecipação (dados de teste). */
class ApexPayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['apexpay.card_days' => 30]); // os valores esperados abaixo usam 30 dias
        $this->withoutVite();
        Carbon::setTestNow('2026-12-15 10:00:00');
        config(['apexpay.enabled' => true, 'apexpay.driver' => 'fake', 'apexpay.card_fee' => 3.99, 'apexpay.pix_fee' => 1.99,
            'apexpay.anticipation_fee_month' => 2.49, 'apexpay.anticipation_limit' => 1000]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function personal(string $name = 'Eduardo Luiz'): User
    {
        $p = User::factory()->create(['role' => 'personal', 'name' => $name, 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);

        return $p;
    }

    private function student(User $p, string $due = '2027-01-10'): array
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => 'Ana Paula']);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);
        $plan = FinancialPlan::create(['personal_id' => $p->id, 'name' => 'Consultoria', 'price' => 199.90, 'periodicity' => 'monthly', 'active' => true]);
        $sp = StudentPlan::create(['student_id' => $s->id, 'personal_id' => $p->id, 'financial_plan_id' => $plan->id,
            'start_date' => '2025-11-10', 'due_date' => $due, 'periodicity' => 'monthly', 'status' => 'active']);

        return [$s, $sp];
    }

    private function pay(StudentPlan $sp, float $amount, ?string $paidAt, array $extra = []): void
    {
        Payment::create(['student_plan_id' => $sp->id, 'student_id' => $sp->student_id, 'personal_id' => $sp->personal_id, 'amount' => $amount,
            'due_date' => $paidAt ?? '2027-01-10', 'paid_at' => $paidAt, 'status' => $paidAt ? 'paid' : 'pending', 'payment_method' => $paidAt ? 'pix' : null] + $extra);
    }

    private function card(int $gross, int $daysAgo): Receivable
    {
        return Receivable::fromPayment("c{$gross}-{$daysAgo}", 'Aluno', 'Plano', 'card', $gross, Carbon::today()->subDays($daysAgo));
    }

    public function test_aluno_ve_plano_valor_inicio_e_so_pagamentos_feitos(): void
    {
        $p = $this->personal();
        [$s, $sp] = $this->student($p);
        $this->pay($sp, 150, '2025-12-10');
        $this->pay($sp, 199.90, '2026-12-10', ['notes' => 'anotação do personal']);
        $this->pay($sp, 777.77, null);
        [, $other] = $this->student($p);
        $this->pay($other, 888.88, '2026-12-01');

        $this->actingAs($s)->get(route('student.financial'))->assertOk()
            ->assertSee('Consultoria')->assertSee('R$ 199,90')->assertSee('por mês')
            ->assertSee('10/11/2025')->assertSee('10/01/2027')->assertSee('Em dia')
            ->assertSee('R$ 349,90') // total desde o início
            ->assertSee('Direto com Eduardo')
            ->assertDontSee('777,77')->assertDontSee('888,88')->assertDontSee('anotação do personal');
        $this->actingAs($s)->get(route('student.profile'))->assertOk()->assertSee(route('student.financial'));
    }

    public function test_aluno_atrasado_ve_aviso_e_sem_plano_ve_tela_vazia(): void
    {
        $p = $this->personal();
        [$s] = $this->student($p, '2026-12-10');
        $this->actingAs($s)->get(route('student.financial'))->assertOk()->assertSee('Atrasado')->assertSee('Pagar agora');

        $novo = User::factory()->create(['role' => 'aluno']);
        $this->actingAs($novo)->get(route('student.financial'))->assertOk()->assertSee('Você ainda não tem um plano');
    }

    public function test_prazos_e_taxas_do_cartao_e_do_pix(): void
    {
        $card = $this->card(20000, 0);
        $this->assertSame(19202, $card->net());
        $this->assertSame('2027-01-14', $card->availableOn->toDateString());
        $this->assertSame(478, $card->anticipationFee()); // 2,49% de R$ 192,02 por 30 dias
        $this->assertSame(239, $this->card(20000, 15)->anticipationFee()); // metade do prazo
        $this->assertTrue($this->card(20000, 30)->isAvailable());
        $this->assertFalse($this->card(20000, 29)->isAvailable());

        $pix = Receivable::fromPayment('p', 'Aluno', 'Plano', 'pix', 20000, Carbon::today());
        $this->assertSame(19602, $pix->net());
        $this->assertSame('2026-12-16', $pix->availableOn->toDateString());
        $this->assertFalse($pix->canAnticipate());
    }

    public function test_antecipacao_usa_parcelas_inteiras_que_vencem_antes(): void
    {
        $all = collect([$this->card(20000, 2), $this->card(20000, 20), $this->card(20000, 40)]);

        $q = AnticipationQuote::pick($all, 20000);
        $this->assertSame(['c20000-20'], $q->items->map->id->all());
        $this->assertSame($q->amount() - $q->fee(), $q->receives());
        $this->assertTrue(AnticipationQuote::pick($all, 19201)->items->isEmpty());
        $this->assertCount(2, AnticipationQuote::pick($all, 100000)->items); // a já disponível fica de fora
    }

    public function test_carteira_mostra_saldos_e_simula(): void
    {
        $this->actingAs($this->personal());

        // Disponível: cartão 200 (31 dias) + Pix 200 + Pix 220. Futuro: 5 cartões (1.150) + Pix 150 de hoje.
        $this->get(route('personal.apexpay.index'))->assertOk()
            ->assertSee('Dados de teste')
            ->assertSee('R$ 603,66')
            ->assertSee('R$ 1.251,12')
            ->assertDontSee('Você recebe');

        $this->get(route('personal.apexpay.anticipation', ['valor' => '500,00']))->assertOk()
            ->assertSee('Elisa Teste')->assertSee('R$ 499,25')->assertSee('Você recebe');
        $this->get(route('personal.apexpay.anticipation', ['valor' => '1.000,01']))->assertOk()->assertSee('Você pode antecipar até R$ 1.000,00');
        $this->get(route('personal.apexpay.anticipation', ['valor' => '10']))->assertOk()->assertSee('A menor parcela é de R$ 172,82');
        $this->get(route('personal.apexpay.anticipation', ['valor' => 'abc']))->assertOk()->assertSee('Digite um valor válido');
    }

    public function test_leitura_do_valor_digitado(): void
    {
        foreach (['1.000,50' => 100050, '1000,5' => 100050, '1000.50' => 100050, 'R$ 500' => 50000, '1.000' => 100000, '-5' => null, '1,2,3' => null] as $v => $cents) {
            $this->assertSame($cents, WalletController::toCents((string) $v), (string) $v);
        }
    }

    public function test_desligado_some_e_dados_de_teste_nunca_aparecem_em_producao(): void
    {
        $p = $this->personal();
        [$s] = $this->student($p);

        config(['apexpay.enabled' => false]);
        $this->actingAs($p)->get(route('personal.apexpay.index'))->assertNotFound();
        $this->get(route('personal.financial.dashboard'))->assertOk()->assertDontSee('Apex Pay');
        $this->actingAs($s)->get(route('student.financial'))->assertNotFound();
        $this->get(route('student.profile'))->assertOk()->assertDontSee('Seu plano, vencimento e pagamentos');

        config(['apexpay.enabled' => true]);
        $this->app['env'] = 'production';
        $this->actingAs($p)->get(route('personal.apexpay.index'))->assertNotFound();
        $this->get(route('personal.financial.dashboard'))->assertOk()->assertDontSee('Apex Pay');
    }

    public function test_cada_um_so_entra_na_sua_tela(): void
    {
        $p = $this->personal();
        [$s] = $this->student($p);
        $this->assertNotSame(200, $this->actingAs($s)->get(route('personal.apexpay.index'))->status());
        $this->assertNotSame(200, $this->actingAs($p)->get(route('student.financial'))->status());
    }

    public function test_gateway_trocado_por_configuracao(): void
    {
        config(['apexpay.driver' => 'asaas']);
        $this->assertInstanceOf(AsaasGateway::class, app(PaymentGateway::class));
    }
}
