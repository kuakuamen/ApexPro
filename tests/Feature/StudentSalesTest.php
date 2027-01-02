<?php

namespace Tests\Feature;

use App\Models\FinancialPlan;
use App\Models\Payment;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\Sale;
use App\Models\StudentPlan;
use App\Models\User;
use App\Support\StudentBilling;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Vendas e Financeiro no perfil do aluno (modelo Next Fit):
 * venda = contrato novo; renovar não gera venda; excluir venda não tira do caixa; só o estorno tira.
 */
class StudentSalesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function personal(): User
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create([
            'user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subYear(), 'expires_at' => now()->addYears(2),
        ]);

        return $p;
    }

    private function plan(User $p, string $name = 'Consultoria', float $price = 200): FinancialPlan
    {
        return FinancialPlan::create(['personal_id' => $p->id, 'name' => $name, 'price' => $price, 'periodicity' => 'monthly', 'active' => true]);
    }

    private function student(User $p): User
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => 'Aluno Vendas', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);

        return $s;
    }

    private function received(User $p): float
    {
        return (float) Payment::where('personal_id', $p->id)->where('status', 'paid')->sum('amount');
    }

    public function test_new_sale_creates_contract_sale_and_receipt(): void
    {
        Carbon::setTestNow('2026-05-05 10:00');
        $p = $this->personal();
        $s = $this->student($p);
        $plan = $this->plan($p);

        $this->actingAs($p)->post(route('personal.students.sales.store', $s), [
            'sale_plan_id' => $plan->id, 'sale_price' => '200,00', 'sale_start' => '2026-05-05', 'sale_paid' => '1', 'sale_method' => 'pix',
        ])->assertRedirect(route('personal.students.show', ['student' => $s, 'aba' => 'vendas']));

        $sale = Sale::where('student_id', $s->id)->sole();
        $this->assertSame('Consultoria', $sale->plan_name);
        $this->assertSame('2026-05-05', $sale->sold_at->toDateString());
        $this->assertTrue($sale->isCurrent());
        $this->assertSame(200.0, $this->received($p));
        $this->assertSame(1, Payment::where('student_id', $s->id)->where('status', 'pending')->whereDate('due_date', '2026-06-05')->count());
    }

    public function test_renewing_blocked_student_does_not_create_sale(): void
    {
        Carbon::setTestNow('2026-05-05 10:00');
        $p = $this->personal();
        $s = $this->student($p);
        StudentBilling::assign($p->id, $s->id, $this->plan($p), ['start_date' => '2026-05-05', 'paid_now' => true, 'payment_method' => 'pix']);

        Carbon::setTestNow('2026-06-07 10:00');
        StudentPlan::applyOverdueRules();
        $june = Payment::where('student_id', $s->id)->whereDate('due_date', '2026-06-05')->first();
        $this->actingAs($p)->patch(route('personal.financial.payments.mark-paid', $june), ['payment_method' => 'pix'])->assertRedirect();

        $this->assertSame(1, Sale::where('student_id', $s->id)->count(), 'renovar não gera venda');
        $this->assertSame('active', StudentPlan::where('student_id', $s->id)->sole()->status);
    }

    public function test_baixa_e_nova_venda_desbloqueiam_aluno_desativado(): void
    {
        $p = $this->personal();
        $plan = $this->plan($p);
        $situacao = fn (User $s) => \App\Support\StudentStatus::forStudents($p, collect([$s->fresh()]))[$s->id]['status'];

        Carbon::setTestNow('2026-05-05 10:00');
        [$a, $b] = [$this->student($p), $this->student($p)];
        foreach ([$a, $b] as $s) {
            StudentBilling::assign($p->id, $s->id, $plan, ['start_date' => '2026-05-05', 'paid_now' => true, 'payment_method' => 'pix']);
        }
        Carbon::setTestNow('2026-09-10 10:00');
        StudentPlan::applyOverdueRules();
        User::whereIn('id', [$a->id, $b->id])->update(['is_active' => false]);

        // cobrança avulsa paga não desbloqueia
        $avulsa = Payment::create(['student_id' => $a->id, 'personal_id' => $p->id, 'amount' => 50, 'due_date' => '2026-09-10', 'status' => 'pending', 'notes' => 'Aula']);
        $this->actingAs($p)->patch(route('personal.financial.payments.mark-paid', $avulsa), ['payment_method' => 'pix'])->assertRedirect();
        $this->assertSame('inativo', $situacao($a));

        // uma baixa só na mensalidade antiga: volta para ativo, próximo vencimento um mês depois de hoje
        $junho = Payment::where('student_id', $a->id)->where('status', 'overdue')->sole();
        $this->actingAs($p)->patch(route('personal.financial.payments.mark-paid', $junho), ['payment_method' => 'pix'])->assertRedirect();
        $this->assertSame('ativo', $situacao($a));
        $this->assertSame('2026-10-10', StudentPlan::where('student_id', $a->id)->sole()->due_date->toDateString());
        $this->assertSame('inativo', $situacao($b), 'não mexe em outro aluno');

        // nova venda também desbloqueia
        $this->actingAs($p)->post(route('personal.students.sales.store', $b), [
            'sale_plan_id' => $plan->id, 'sale_start' => '2026-09-10', 'sale_paid' => '1', 'sale_method' => 'pix', 'sale_reason' => 'Retorno após inatividade',
        ])->assertRedirect();
        $this->assertSame('ativo', $situacao($b));
    }

    public function test_inactive_student_returns_with_new_sale_and_old_debt_is_cleared(): void
    {
        Carbon::setTestNow('2026-05-05 10:00');
        $p = $this->personal();
        $s = $this->student($p);
        StudentBilling::assign($p->id, $s->id, $this->plan($p), ['start_date' => '2026-05-05', 'paid_now' => true, 'payment_method' => 'pix']);

        // parou em junho: vira inativo
        Carbon::setTestNow('2026-08-20 10:00');
        StudentPlan::applyOverdueRules();
        $this->assertSame(1, Payment::where('student_id', $s->id)->where('status', 'overdue')->count());

        // sem motivo não deixa cancelar o contrato atual
        $this->actingAs($p)->post(route('personal.students.sales.store', $s), [
            'sale_plan_id' => $this->plan($p, 'Particular 2x', 350)->id, 'sale_start' => '2026-08-20', 'sale_paid' => '1', 'sale_method' => 'pix',
        ])->assertSessionHasErrors('sale_reason');

        $novo = FinancialPlan::where('name', 'Particular 2x')->first();
        $this->actingAs($p)->post(route('personal.students.sales.store', $s), [
            'sale_plan_id' => $novo->id, 'sale_start' => '2026-08-20', 'sale_paid' => '1', 'sale_method' => 'pix', 'sale_reason' => 'Retorno após inatividade',
        ])->assertRedirect();

        $sales = Sale::where('student_id', $s->id)->orderBy('id')->get();
        $this->assertCount(2, $sales);
        $this->assertSame('Retorno após inatividade', $sales[0]->end_reason);
        $this->assertSame('2026-08-20', $sales[0]->ended_at->toDateString());
        $this->assertTrue($sales[1]->isCurrent());
        $this->assertSame('Particular 2x', $sales[1]->plan_name);

        $this->assertSame(0, Payment::where('student_id', $s->id)->where('status', 'overdue')->count(), 'dívida parada limpa');
        $this->assertSame(550.0, $this->received($p), 'maio (200) continua no caixa + agosto (350)');
        $sp = StudentPlan::where('student_id', $s->id)->sole();
        $this->assertSame('2026-09-20', $sp->due_date->toDateString());
        $this->actingAs($s)->get(route('student.dashboard'))->assertOk();
    }

    public function test_delete_current_sale_keeps_received_money_in_cash(): void
    {
        Carbon::setTestNow('2026-05-05 10:00');
        $p = $this->personal();
        $s = $this->student($p);
        StudentBilling::assign($p->id, $s->id, $this->plan($p), ['start_date' => '2026-05-05', 'paid_now' => true, 'payment_method' => 'pix']);
        $sale = Sale::where('student_id', $s->id)->sole();

        $this->actingAs($p)->delete(route('personal.students.sales.destroy', [$s, $sale]))->assertRedirect();

        $this->assertSame(0, Sale::count());
        $this->assertSame(0, StudentPlan::where('student_id', $s->id)->count(), 'contrato sai junto');
        $this->assertSame(0, Payment::where('student_id', $s->id)->whereIn('status', ['pending', 'overdue'])->count(), 'cobranças em aberto saem');
        $this->assertSame(200.0, $this->received($p), 'o recebido continua no caixa');

        // só o estorno tira do caixa
        $paid = Payment::where('student_id', $s->id)->where('status', 'paid')->sole();
        $this->actingAs($p)->patch(route('personal.financial.payments.reverse', $paid))->assertRedirect();
        $this->assertSame(0.0, $this->received($p));
    }

    public function test_excluir_venda_lancada_errado_reabre_o_contrato_anterior(): void
    {
        Carbon::setTestNow('2026-05-08 10:00');
        $p = $this->personal();
        $s = $this->student($p);
        $sp = StudentBilling::assign($p->id, $s->id, $this->plan($p), ['start_date' => '2026-05-08', 'paid_now' => true, 'payment_method' => 'pix']);
        $teste = $this->plan($p, 'teste', 5);
        $foto = fn () => [
            DB::table('student_plans')->where('student_id', $s->id)->get()->toArray(),
            DB::table('payments')->where('student_id', $s->id)->orderBy('id')->get()->map(fn ($r) => collect($r)->except('updated_at'))->toArray(),
            DB::table('sales')->where('student_id', $s->id)->get()->map(fn ($r) => collect($r)->except('updated_at'))->toArray(),
        ];
        $antes = $foto();
        Carbon::setTestNow('2026-05-20 10:00');
        $apagar = fn () => $this->actingAs($p)->delete(route('personal.students.sales.destroy', [$s, Sale::whereNull('ended_at')->sole()]));

        // Nova venda por cima do contrato
        $venda = ['sale_plan_id' => $teste->id, 'sale_start' => '2026-05-20', 'sale_reason' => 'Mudança de contrato'];
        $this->actingAs($p)->post(route('personal.students.sales.store', $s), $venda + ['sale_paid' => ''])->assertSessionHasErrors('sale_paid');
        $this->assertEquals($antes, $foto());
        $this->post(route('personal.students.sales.store', $s), $venda + ['sale_paid' => '0'])->assertSessionHasNoErrors();
        $this->assertSame('teste', StudentPlan::where('student_id', $s->id)->sole()->financialPlan->name);
        $apagar()->assertSessionHas('success', fn ($m) => str_contains($m, 'contrato anterior reaberto'));
        $this->assertEquals($antes, $foto());

        // Troca pela aba Plano
        $this->put(route('personal.students.plan.update', $s), ['plan_id' => $teste->id])->assertSessionHasNoErrors();
        $apagar()->assertSessionHas('success', fn ($m) => str_contains($m, 'contrato anterior reaberto'));
        $this->assertEquals($antes, $foto());

        // A mensalidade foi paga depois da troca: não volta para não cobrar de novo
        $this->put(route('personal.students.plan.update', $s), ['plan_id' => $teste->id]);
        $aberta = Payment::where('student_id', $s->id)->where('status', 'pending')->sole();
        $this->patch(route('personal.financial.payments.mark-paid', $aberta), ['payment_method' => 'pix']);
        $apagar()->assertSessionHas('success', fn ($m) => ! str_contains($m, 'reaberto'));
        $this->assertSame(0, StudentPlan::where('student_id', $s->id)->count());
        $this->assertSame(205.0, $this->received($p));
    }

    public function test_excluir_venda_nao_reativa_aluno_inativo(): void
    {
        Carbon::setTestNow('2026-05-08 10:00');
        $p = $this->personal();
        $status = fn ($s) => \App\Support\StudentStatus::forStudents($p, collect([$s->fresh()]))[$s->id]['status'];
        $apagar = fn ($s) => $this->actingAs($p)->delete(route('personal.students.sales.destroy', [$s, Sale::where('student_id', $s->id)->whereNull('ended_at')->sole()]))->assertRedirect();
        $plan = $this->plan($p);
        [$so, $volta, $antiga, $ativo] = [$this->student($p), $this->student($p), $this->student($p), $this->student($p)];
        foreach ([$so, $volta, $antiga, $ativo] as $s) {
            StudentBilling::assign($p->id, $s->id, $plan, ['start_date' => '2026-05-08', 'paid_now' => true, 'payment_method' => 'pix']);
        }
        $venda = ['sale_plan_id' => $plan->id, 'sale_paid' => '0', 'sale_reason' => 'x'];
        $apagar($ativo);
        $this->assertSame('ativo', $status($ativo));
        $this->post(route('personal.students.sales.store', $antiga), $venda + ['sale_start' => '2026-05-08'])->assertSessionHasNoErrors();

        Carbon::setTestNow('2026-08-20 10:00');
        StudentPlan::applyOverdueRules();
        $this->assertSame(['inativo', 'inativo', 'inativo'], [$status($so), $status($volta), $status($antiga)]);

        // Única venda: o contrato sai e ele continua inativo
        $apagar($so);
        $this->assertSame('inativo', $status($so));
        // Venda antiga por cima de outra: não ressuscita um contrato de meses atrás
        $apagar($antiga);
        $this->assertSame(0, StudentPlan::where('student_id', $antiga->id)->count());
        $this->assertSame('inativo', $status($antiga));
        // Venda de retorno lançada errado: volta ao contrato atrasado de antes, inativo
        $this->post(route('personal.students.sales.store', $volta), $venda + ['sale_start' => '2026-08-20'])->assertSessionHasNoErrors();
        $this->assertSame('ativo', $status($volta));
        $apagar($volta);
        $this->assertSame('inativo', $status($volta));
        $this->assertTrue((bool) $volta->fresh()->is_active);
        $this->assertSame(1, Payment::where('student_id', $volta->id)->where('status', 'overdue')->count());
    }

    public function test_forma_de_pagamento_separa_o_apex_pay_da_baixa_manual(): void
    {
        $p = $this->personal();
        $s = $this->student($p);
        $aba = fn (string $a) => $this->actingAs($p)->get(route('personal.students.show', $s) . '?aba=' . $a)->assertOk();
        StudentBilling::assign($p->id, $s->id, $this->plan($p), ['start_date' => today()->toDateString(), 'paid_now' => true, 'payment_method' => 'cartao']);
        $pago = Payment::where('student_id', $s->id)->where('status', 'paid')->sole();
        $venda = Sale::where('student_id', $s->id)->sole();
        $todos = fn () => Payment::where('student_id', $s->id)->get();

        $aba('financeiro')->assertSee('Forma de pagamento')->assertSee('Cartão manual')->assertDontSee('Apex Pay · ');
        $this->assertNull(Payment::where('student_id', $s->id)->where('status', 'pending')->sole()->methodLabel());

        $pago->update(['gateway_payment_id' => 'pay_1']);
        $aba('financeiro')->assertSee('Apex Pay · Recorrência');
        $this->assertSame('Apex Pay · Recorrência', $venda->lastPayment($todos())->methodLabel());
        $pago->update(['payment_method' => 'pix']);
        $this->assertSame('Apex Pay · Pix', $venda->lastPayment($todos())->methodLabel());

        // Contrato encerrado continua dizendo como foi pago; lançamento avulso não conta
        StudentBilling::end($venda->studentPlan, 'Parou de treinar');
        Payment::create(['student_id' => $s->id, 'personal_id' => $p->id, 'amount' => 50, 'due_date' => today(), 'paid_at' => today(), 'status' => 'paid', 'payment_method' => 'dinheiro', 'notes' => 'Avaliação']);
        $this->assertSame('Apex Pay · Pix', $venda->fresh()->lastPayment($todos())->methodLabel());
        $aba('vendas')->assertSee('Forma de pagamento')->assertSee('Apex Pay · Pix');
    }

    public function test_vincular_plano_sem_dizer_se_pagou_nao_lanca_recebimento(): void
    {
        $p = $this->personal();
        $s = $this->student($p);
        $plan = $this->plan($p);
        $this->actingAs($p)->put(route('personal.students.plan.update', $s), ['plan_id' => $plan->id, 'plan_paid' => ''])->assertSessionHasErrors('plan_paid');
        $this->assertSame(0, Payment::count());
        $this->put(route('personal.students.plan.update', $s), ['plan_id' => $plan->id, 'plan_paid' => '0'])->assertSessionHasNoErrors();
        $this->assertSame(0.0, $this->received($p));
        // Já tem plano: a pergunta não aparece e não é exigida
        $this->put(route('personal.students.plan.update', $s), ['plan_id' => $plan->id, 'plan_paid' => '', 'plan_price' => '5,00'])->assertSessionHasNoErrors();
    }

    public function test_delete_old_sale_only_removes_history_line(): void
    {
        Carbon::setTestNow('2026-05-05 10:00');
        $p = $this->personal();
        $s = $this->student($p);
        $sp = StudentBilling::assign($p->id, $s->id, $this->plan($p), ['start_date' => '2026-05-05', 'paid_now' => true, 'payment_method' => 'pix']);
        Carbon::setTestNow('2026-06-01 10:00');
        StudentBilling::change($sp, $this->plan($p, 'Particular 2x', 350), null, null, 'Mudança de contrato');

        $old = Sale::where('student_id', $s->id)->whereNotNull('ended_at')->sole();
        $this->assertSame('Mudança de contrato', $old->end_reason);
        $this->actingAs($p)->delete(route('personal.students.sales.destroy', [$s, $old]))->assertRedirect();

        $this->assertSame(1, Sale::where('student_id', $s->id)->count());
        $this->assertSame(1, StudentPlan::where('student_id', $s->id)->count(), 'contrato atual fica');
    }

    public function test_plan_change_in_plan_tab_records_sales_with_reason(): void
    {
        Carbon::setTestNow('2026-05-05 10:00');
        $p = $this->personal();
        $s = $this->student($p);
        StudentBilling::assign($p->id, $s->id, $this->plan($p), ['start_date' => '2026-05-05', 'paid_now' => true, 'payment_method' => 'pix']);
        $novo = $this->plan($p, 'Particular 2x', 350);

        $this->actingAs($p)->put(route('personal.students.plan.update', $s), ['plan_id' => $novo->id, 'plan_reason' => 'Quer treinar presencial'])->assertRedirect();

        $sales = Sale::where('student_id', $s->id)->orderBy('id')->get();
        $this->assertCount(2, $sales);
        $this->assertSame('Quer treinar presencial', $sales[0]->end_reason);
        $this->assertSame('Particular 2x', $sales[1]->plan_name);

        // encerrar o plano encerra a venda
        $this->actingAs($p)->put(route('personal.students.plan.update', $s), ['plan_id' => '', 'plan_reason' => 'Parou de treinar'])->assertRedirect();
        $this->assertSame('Parou de treinar', $sales[1]->fresh()->end_reason);
        $this->assertFalse($sales[1]->fresh()->isCurrent());
    }

    public function test_reverse_after_student_returned_undoes_new_cycle(): void
    {
        Carbon::setTestNow('2026-05-01 09:00');
        $p = $this->personal();
        $s = $this->student($p);
        $sp = StudentBilling::assign($p->id, $s->id, $this->plan($p), ['start_date' => '2026-04-10', 'paid_now' => true, 'payment_method' => 'pix']);
        $may = Payment::where('student_plan_id', $sp->id)->whereDate('due_date', '2026-05-10')->sole();

        Carbon::setTestNow('2026-08-15 10:00');
        StudentPlan::applyOverdueRules();
        $this->actingAs($p)->patch(route('personal.financial.payments.mark-paid', $may->fresh()), ['payment_method' => 'pix'])->assertRedirect();
        $this->assertSame('2026-09-15', $sp->fresh()->due_date->toDateString());

        $this->actingAs($p)->patch(route('personal.financial.payments.reverse', $may))->assertRedirect();
        $this->assertSame('overdue', $may->fresh()->status);
        $this->assertSame('2026-05-10', $sp->fresh()->due_date->toDateString());
        $this->assertSame(0, Payment::where('student_plan_id', $sp->id)->whereDate('due_date', '2026-09-15')->count());
    }

    public function test_student_page_shows_sales_and_finance_tabs(): void
    {
        Carbon::setTestNow('2026-05-05 10:00');
        $p = $this->personal();
        $s = $this->student($p);
        StudentBilling::assign($p->id, $s->id, $this->plan($p), ['start_date' => '2026-05-05', 'paid_now' => true, 'payment_method' => 'pix']);

        $res = $this->actingAs($p)->get(route('personal.students.show', ['student' => $s, 'aba' => 'vendas']))->assertOk();
        $res->assertSee('Nova venda')->assertSee('Vendido em 05/05/2026')->assertSee('Contrato atual')->assertSee('Excluir venda')
            ->assertSee('Estornar recebimento?')->assertSee('Confirmar recebimento')->assertSee('Recebido em');
    }

    /** Venda recusada pela validação: a aba Vendas abre com o aviso, sem gravar nada, e dá para corrigir e lançar. */
    public function test_refused_sale_shows_the_reason_in_the_sales_tab(): void
    {
        Carbon::setTestNow('2026-05-05 10:00');
        $p = $this->personal();
        $s = $this->student($p);
        $plan = $this->plan($p);
        StudentBilling::assign($p->id, $s->id, $plan, ['start_date' => '2026-05-01', 'paid_now' => true, 'payment_method' => 'pix']);
        $tab = route('personal.students.show', ['student' => $s, 'aba' => 'vendas']);
        $launch = fn (array $data) => $this->actingAs($p)->from($tab)->followingRedirects()->post(route('personal.students.sales.store', $s), $data + [
            'sale_plan_id' => $plan->id, 'sale_price' => '200,00', 'sale_start' => '2026-05-05', 'sale_paid' => '1', 'sale_method' => 'pix', 'sale_reason' => 'Mudança de contrato',
        ]);

        $launch(['sale_reason' => ''])->assertOk()->assertSee('Este aluno já possui um plano ativo: Consultoria.');
        $launch(['sale_plan_id' => ''])->assertOk()->assertSee('Escolha o plano vendido.');
        $this->assertSame(1, Sale::where('student_id', $s->id)->count());
        $this->assertSame(200.0, $this->received($p));

        $launch([])->assertOk()->assertSee(': Consultoria. O recebimento');
        $this->assertSame(2, Sale::where('student_id', $s->id)->count());
    }

    /** Clique duplo: a segunda venda foi preenchida vendo o contrato de antes, então não entra, com ou sem motivo. */
    public function test_double_click_launches_the_sale_once(): void
    {
        Carbon::setTestNow('2026-05-05 10:00');
        $p = $this->personal();
        $s = $this->student($p);
        $sale = ['sale_plan_id' => $this->plan($p)->id, 'sale_start' => '2026-05-05', 'sale_paid' => '1', 'sale_method' => 'pix'];
        $post = fn (array $d) => $this->actingAs($p)->post(route('personal.students.sales.store', $s), $d + $sale);

        // Sem contrato
        $post(['sale_current' => ''])->assertSessionHasNoErrors();
        $post(['sale_current' => ''])->assertSessionHasErrors('sale_reason');
        $this->assertSame(1, Sale::where('student_id', $s->id)->count());
        $this->assertSame(200.0, $this->received($p));

        // Trocando de contrato, com motivo
        $seen = StudentPlan::where('student_id', $s->id)->sole()->id;
        $post(['sale_current' => $seen, 'sale_reason' => 'Mudança de contrato'])->assertSessionHasNoErrors();
        $post(['sale_current' => $seen, 'sale_reason' => 'Mudança de contrato'])->assertSessionHasErrors('sale_reason');
        $this->assertSame(2, Sale::where('student_id', $s->id)->count());
        $this->assertSame(1, StudentPlan::where('student_id', $s->id)->count());
        $this->assertSame(400.0, $this->received($p));
    }

    /** O aviso não barra o serviço avulso nem a renovação, e quem venceu vê a situação certa. */
    public function test_active_plan_warning_does_not_block_service_renewal_or_return(): void
    {
        Carbon::setTestNow('2026-05-05 10:00');
        $p = $this->personal();
        $s = $this->student($p);
        $plan = $this->plan($p);
        $sp = StudentBilling::assign($p->id, $s->id, $plan, ['start_date' => '2026-05-05', 'paid_now' => true, 'payment_method' => 'pix']);
        $service = \App\Models\Service::create(['personal_id' => $p->id, 'name' => 'Aula avulsa', 'price' => 40, 'active' => true]);

        $this->actingAs($p)->post(route('personal.students.services.store', $s), ['service_id' => $service->id, 'service_price' => '40,00', 'service_date' => '2026-05-05', 'service_paid' => '1', 'service_method' => 'pix'])->assertSessionHasNoErrors();
        $this->assertSame(240.0, $this->received($p));
        $june = Payment::where('student_plan_id', $sp->id)->where('status', 'pending')->sole();
        $this->patch(route('personal.financial.payments.mark-paid', $june), ['payment_method' => 'pix'])->assertSessionHasNoErrors();
        $this->assertSame(440.0, $this->received($p));
        $this->assertSame(1, Sale::where('student_id', $s->id)->count());

        Carbon::setTestNow('2026-10-20 10:00');
        StudentPlan::applyOverdueRules();
        $sale = ['sale_current' => $sp->id, 'sale_plan_id' => $plan->id, 'sale_start' => '2026-10-20', 'sale_paid' => '0'];
        $this->post(route('personal.students.sales.store', $s), $sale);
        $this->assertStringContainsString('já possui um contrato inativo: Consultoria.', session('errors')->first('sale_reason'));
        $this->post(route('personal.students.sales.store', $s), $sale + ['sale_reason' => 'Retorno após inatividade'])->assertSessionHasNoErrors();
        $this->assertSame(2, Sale::where('student_id', $s->id)->count());
    }

    public function test_refused_service_shows_the_reason_in_the_sales_tab(): void
    {
        $p = $this->personal();
        $s = $this->student($p);

        $this->actingAs($p)->from(route('personal.students.show', ['student' => $s, 'aba' => 'vendas']))->followingRedirects()
            ->post(route('personal.students.services.store', $s), ['service_price' => '40,00', 'service_date' => '2026-05-05', 'service_paid' => '0'])
            ->assertOk()->assertSee('Escolha o serviço.');
        $this->assertSame(0, Payment::where('student_id', $s->id)->count());
    }
}
