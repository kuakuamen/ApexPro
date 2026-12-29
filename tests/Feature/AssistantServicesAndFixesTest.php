<?php

namespace Tests\Feature;

use App\Models\BodyMeasurement;
use App\Models\DietPlan;
use App\Models\FinancialPlan;
use App\Models\Payment;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\Service;
use App\Models\StudentPlan;
use App\Models\User;
use App\Services\Assessor\AssessorApi;
use App\Services\Assessor\AssessorStore;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Assessor: serviços (catálogo, lançar, cancelar), corrigir avaliação gravada e excluir dieta. */
class AssistantServicesAndFixesTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-token-0123456789abcdef0123456789abcdef';

    private User $p;
    private User $s;
    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 29)->setTime(10, 0));
        config(['services.assistant.token' => self::TOKEN]);
        Http::fake(); // qualquer chamada para fora (Asaas) apareceria aqui
        $this->p = $this->personal('(45) 99999-8888');
        $this->other = $this->personal('(45) 98888-7777');
        $this->s = $this->student($this->p, 'Fernanda Lima');
    }

    private function personal(string $phone): User
    {
        $p = User::factory()->create(['role' => 'personal', 'phone' => $phone, 'is_active' => true]);
        ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);

        return $p;
    }

    private function student(User $p, string $name): User
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => $name, 'is_active' => true, 'gender' => 'F', 'birth_date' => '1996-05-10']);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);

        return $s;
    }

    private function ask(string $method, string $path, array $body = [], string $from = '5545999998888')
    {
        return $this->withHeaders(['Authorization' => 'Bearer ' . self::TOKEN, 'X-Whatsapp-From' => $from])->json($method, "/api/assistant/{$path}", $body);
    }

    private function service(array $a = []): Service
    {
        return Service::create($a + ['personal_id' => $this->p->id, 'name' => 'Aula avulsa', 'price' => 80, 'active' => true]);
    }

    // ─── Serviços ───────────────────────────────────────────────────────────

    public function test_catalogo_criar_mudar_e_listar(): void
    {
        $this->ask('POST', 'services/preview', ['name' => 'Avaliação física', 'price' => '1.150,00'])->assertOk()
            ->assertJson(['title' => 'Avaliação física', 'changes' => ['Valor: R$ 1.150,00'], 'warnings' => []]);
        $this->assertSame(0, Service::count());

        $id = $this->ask('POST', 'services', ['name' => 'Avaliação física', 'price' => '150,00'])->assertStatus(201)->json('service.id');
        $this->ask('PUT', "services/{$id}", ['price' => 170])->assertOk()->assertJson(['service' => ['name' => 'Avaliação física', 'price' => 170, 'active' => true]]);
        $this->ask('POST', "services/{$id}/preview", ['active' => false])->assertOk()->assertJson(['changes' => ['Desativar: não aparece mais na hora de lançar']]);
        $this->assertTrue(Service::find($id)->active);
        $this->ask('PUT', "services/{$id}", ['active' => false])->assertOk()->assertJson(['service' => ['price' => 170, 'active' => false]]);
        $this->ask('POST', "services/{$id}/preview", ['price' => 170])->assertStatus(422)->assertJson(['error' => 'no_changes']);
        $this->ask('POST', 'services', ['name' => 'X', 'price' => 10, 'valor' => 1])->assertStatus(422)->assertJson(['error' => 'unknown_field']);
        $this->ask('POST', "students/{$this->s->id}/services", ['service_id' => $id, 'paid' => false])->assertStatus(409)->assertJson(['error' => 'service_inactive']);

        $this->service(['personal_id' => $this->other->id, 'name' => 'De outro']);
        $this->assertSame(['Avaliação física'], array_column($this->ask('GET', 'services')->assertOk()->json('services'), 'name'));
    }

    public function test_lancar_grava_igual_ao_painel_e_nao_mexe_no_plano(): void
    {
        $svc = $this->service();
        $plan = FinancialPlan::create(['personal_id' => $this->p->id, 'name' => 'Mensal', 'price' => 200, 'periodicity' => 'monthly', 'active' => true]);
        $sp = StudentPlan::create(['student_id' => $this->s->id, 'personal_id' => $this->p->id, 'financial_plan_id' => $plan->id, 'status' => 'active', 'start_date' => today(), 'due_date' => today()->addMonth()]);
        $before = $sp->fresh()->getAttributes();

        foreach ([
            [['paid' => true, 'payment_method' => 'pix'], ['service_paid' => '1', 'service_method' => 'pix', 'service_price' => '80', 'service_date' => '2026-12-29']],
            [['paid' => false, 'amount' => '70,50', 'date' => '2027-01-05'], ['service_paid' => '0', 'service_price' => '70,50', 'service_date' => '2027-01-05']],
            [['paid' => false, 'date' => '2026-12-20'], ['service_paid' => '0', 'service_price' => '80', 'service_date' => '2026-12-20']],
        ] as [$api, $panel]) {
            $this->ask('POST', "students/{$this->s->id}/services", $api + ['service_id' => $svc->id])->assertStatus(201);
            $a = Payment::latest('id')->first();
            $this->actingAs($this->p)->post(route('personal.students.services.store', $this->s), $panel + ['service_id' => $svc->id])->assertSessionHasNoErrors();
            $b = Payment::latest('id')->first();
            $this->assertNotSame($a->id, $b->id);
            $skip = array_flip(['id', 'created_at', 'updated_at']);
            $this->assertEquals(array_diff_key($b->getAttributes(), $skip), array_diff_key($a->getAttributes(), $skip));
        }
        $this->assertSame(['paid', 'pending', 'overdue'], Payment::orderBy('id')->get()->pluck('status')->unique()->values()->all());
        $this->assertEquals($before, $sp->fresh()->getAttributes());
        Http::assertNothingSent();
        $this->assertSame(0, DB::table('app_charges')->count());
    }

    public function test_resumo_do_lancamento_diz_o_efeito_no_financeiro(): void
    {
        $svc = $this->service();
        $path = "students/{$this->s->id}/services";
        $r = $this->ask('POST', "{$path}/preview", ['service_id' => $svc->id, 'paid' => true, 'payment_method' => 'pix'])->assertOk()->json();
        $this->assertSame('Aula avulsa, para Fernanda Lima', $r['title']);
        $this->assertSame(['Valor: R$ 80,00', 'Já pago, em Pix: entra como recebido HOJE (29/12/2026) no Financeiro',
            'O plano do aluno não muda, nada é cobrado pelo Apex Pay e o aluno não é avisado'], $r['changes']);
        $this->assertSame([], $r['warnings']);
        $this->assertSame(0, Payment::count());

        $this->ask('POST', $path, ['service_id' => $svc->id, 'paid' => false, 'date' => '2026-12-20'])->assertStatus(201);
        $r = $this->ask('POST', "{$path}/preview", ['service_id' => $svc->id, 'paid' => false, 'date' => '2026-12-20', 'amount' => 70])->assertOk()->json();
        $this->assertSame('Valor: R$ 70,00 (no catálogo é R$ 80,00)', $r['changes'][0]);
        $this->assertStringContainsString('já entra como ATRASADO', $r['changes'][1]);
        $this->assertStringContainsString('já foi lançado', $r['warnings'][0]);

        $this->ask('POST', $path, ['service_id' => $svc->id])->assertStatus(422);
        $this->ask('POST', $path, ['service_id' => $svc->id, 'paid' => true])->assertStatus(422);
    }

    public function test_cancelar_e_estornar(): void
    {
        $svc = $this->service();
        $pay = $svc->charge($this->s->id, 80, '2026-12-29', true, 'pix');
        $path = "students/{$this->s->id}/services/{$pay->id}";

        $this->assertSame($svc->id, $this->ask('GET', "financial/payments?student_id={$this->s->id}")->json('payments.0.service_id'));
        $r = $this->ask('GET', "financial/payments/{$pay->id}/reverse-preview")->assertOk()->json();
        $this->assertSame('Aula avulsa, de Fernanda Lima, R$ 80,00', $r['title']);
        $this->ask('PATCH', "financial/payments/{$pay->id}/reverse")->assertOk();
        $this->assertSame(['pending', null], [$pay->fresh()->status, $pay->fresh()->paid_at]);
        $this->ask('GET', "financial/payments/{$pay->id}/reverse-preview")->assertStatus(409)->assertJson(['error' => 'not_paid']);

        $this->assertStringContainsString('cobrança em aberto', $this->ask('GET', "{$path}/preview")->assertOk()->json('changes.0'));
        $this->ask('DELETE', $path)->assertOk();
        $this->assertNull($pay->fresh());
        $this->ask('DELETE', $path)->assertStatus(404);

        // Pago pelo app e mensalidade não saem por aqui.
        $app = $svc->charge($this->s->id, 80, '2026-12-29', true, 'pix');
        $app->update(['gateway_payment_id' => 'pay_1']);
        $this->ask('DELETE', "students/{$this->s->id}/services/{$app->id}")->assertStatus(409)->assertJson(['error' => 'paid_in_app']);
        $loose = Payment::create(['student_id' => $this->s->id, 'personal_id' => $this->p->id, 'amount' => 10, 'due_date' => today(), 'status' => 'pending', 'notes' => 'Avulso']);
        $this->ask('DELETE', "students/{$this->s->id}/services/{$loose->id}")->assertStatus(404);
        $this->assertSame(2, Payment::count());
    }

    // ─── Avaliação ──────────────────────────────────────────────────────────

    private function measurement(): BodyMeasurement
    {
        $id = $this->ask('POST', "students/{$this->s->id}/measurements", ['date' => '2026-12-10', 'protocol' => 'pollock3', 'weight' => 62.4, 'height' => 165,
            'waist' => 72, 'hips' => 98, 'tricipital' => 18, 'suprailiaca' => 16, 'coxa_fold' => 24, 'notes' => 'Boa evolução'])->assertStatus(201)->json('measurement_id');
        $m = BodyMeasurement::find($id);
        $m->update(['photo_front' => 'assessments/frente.jpg', 'extra_photos' => ['assessments/x.jpg']]);

        return $m->fresh();
    }

    public function test_corrige_so_o_citado_e_recalcula_igual_ao_painel(): void
    {
        $m = $this->measurement();
        $orig = $m->getAttributes();

        $r = $this->ask('POST', "measurements/{$m->id}/edit-preview", ['coxa_fold' => 14])->assertOk()->json();
        $this->assertSame('Fernanda Lima, avaliação de 10/12/2026', $r['title']);
        $this->assertContains('Dobra coxa: 24 mm → 14 mm', $r['changes']);
        $this->assertStringContainsString('% de gordura: ', implode('|', $r['changes']));
        $this->assertSame($orig, $m->fresh()->getAttributes()); // a prévia não grava

        $saved = $this->ask('PATCH', "measurements/{$m->id}", ['coxa_fold' => '14,0'])->assertOk()->json();
        $this->assertSame($r['changes'], $saved['changes']);
        $m->refresh();

        // Mesmo resultado de uma avaliação nova com a dobra certa.
        $new = BodyMeasurement::find($this->ask('POST', "students/{$this->s->id}/measurements", ['date' => '2026-12-10', 'protocol' => 'pollock3', 'weight' => 62.4, 'height' => 165,
            'waist' => 72, 'hips' => 98, 'tricipital' => 18, 'suprailiaca' => 16, 'coxa_fold' => 14, 'notes' => 'Boa evolução'])->json('measurement_id'));
        $skip = array_flip(['id', 'created_at', 'updated_at', 'photo_front', 'extra_photos']);
        $this->assertEquals(array_diff_key($new->getAttributes(), $skip), array_diff_key($m->getAttributes(), $skip));
        $this->assertSame(['assessments/frente.jpg', ['assessments/x.jpg']], [$m->photo_front, $m->extra_photos]);

        // Só a cintura: o % nem é refeito.
        $fat = $m->body_fat;
        $this->assertSame(['Cintura: 72 cm → 70,5 cm'], $this->ask('PATCH', "measurements/{$m->id}", ['waist' => '70,5'])->assertOk()->json('changes'));
        $this->assertSame([$fat, 'Boa evolução'], [$m->fresh()->body_fat, $m->fresh()->notes]);
        $this->assertSame(['Altura: 165 cm → 170 cm'], $this->ask('PATCH', "measurements/{$m->id}", ['height' => '1,70'])->assertOk()->json('changes'));
    }

    public function test_avaliacao_feita_no_painel_descobre_o_protocolo_e_digitada_a_mao_fica(): void
    {
        $m = $this->measurement();
        $m->update(['selected_protocol' => null]); // o painel não guarda qual foi escolhido
        $r = $this->ask('PATCH', "measurements/{$m->id}", ['coxa_fold' => 14])->assertOk()->json();
        $this->assertSame('pollock3', $r['protocol']);
        $m->refresh();
        $this->assertEquals($m->pollock3_fat_pct, $m->body_fat);
        $this->assertNull($m->selected_protocol);

        $m->update(['body_fat' => 31.7]);
        $r = $this->ask('PATCH', "measurements/{$m->id}", ['weight' => 60])->assertOk()->json();
        $this->assertSame(['Peso: 62,4 kg → 60 kg'], $r['changes']);
        $this->assertStringContainsString('fica como está', $r['warnings'][0]);
        $this->assertEquals(31.7, (float) $m->fresh()->body_fat);
    }

    public function test_correcao_impossivel_nao_grava(): void
    {
        $m = $this->measurement();
        $orig = $m->getAttributes();
        $edit = fn (array $b) => $this->ask('PATCH', "measurements/{$m->id}", $b);
        $edit(['coxa_fold' => null])->assertStatus(422)->assertJson(['error' => 'missing_skinfolds', 'missing' => ['coxa_fold']]);
        $edit(['weight' => null])->assertStatus(422)->assertJson(['error' => 'missing_weight']);
        $edit(['protocol' => 'pollock7'])->assertStatus(422)->assertJson(['error' => 'missing_skinfolds']);
        $edit(['body_fat' => 12])->assertStatus(422)->assertJson(['error' => 'unknown_field']);
        $edit(['photo_front' => 'x'])->assertStatus(422)->assertJson(['error' => 'unknown_field']);
        $edit(['weight' => 900])->assertStatus(422);
        $this->ask('POST', "measurements/{$m->id}/edit-preview", ['waist' => 72])->assertStatus(422)->assertJson(['error' => 'no_changes']);
        $this->assertSame($orig, $m->fresh()->getAttributes());
    }

    // ─── Dieta ──────────────────────────────────────────────────────────────

    private function diet(string $name = 'Emagrecimento', array $a = []): DietPlan
    {
        $d = DietPlan::create($a + ['student_id' => $this->s->id, 'nutritionist_id' => $this->p->id, 'name' => $name, 'is_active' => true]);
        $meal = $d->meals()->create(['name' => 'Almoço', 'time' => '12:00', 'order' => 1]);
        $meal->foods()->create(['name' => 'Arroz', 'quantity' => '100 g', 'calories' => 128]);

        return $d;
    }

    public function test_excluir_dieta_avisa_o_que_se_perde(): void
    {
        $d = $this->diet('Emagrecimento', ['anamnesis' => ['main_goal' => 'Emagrecer']]);
        $keep = $this->diet('Antiga', ['is_active' => false]);
        $r = $this->ask('GET', "diets/{$d->id}/delete-preview")->assertOk()->json();
        $this->assertSame('"Emagrecimento", de Fernanda Lima', $r['title']);
        $this->assertSame(['Apaga a dieta inteira: 1 refeição e 1 alimento, cerca de 128 kcal, todos os dias'], $r['changes']);
        $text = implode('|', $r['warnings']);
        foreach (['NÃO dá para desfazer', 'fica SEM dieta', 'anamnese', 'INATIVAR'] as $t) {
            $this->assertStringContainsString($t, $text);
        }
        $this->assertSame(2, DietPlan::count());

        $week = $this->diet('Seg e ter', ['weekdays' => [1, 2]]);
        $this->assertStringContainsString('sem dieta em: quarta, quinta, sexta, sábado, domingo', implode('|', $this->ask('GET', "diets/{$d->id}/delete-preview")->json('warnings')));
        $this->assertStringContainsString('Continua ativa: "Emagrecimento"', implode('|', $this->ask('GET', "diets/{$week->id}/delete-preview")->json('warnings')));
        $this->assertStringContainsString('já está inativa', implode('|', $this->ask('GET', "diets/{$keep->id}/delete-preview")->json('warnings')));

        $this->ask('DELETE', "diets/{$d->id}")->assertOk()->assertJson(['name' => 'Emagrecimento']);
        $this->assertSame([2, 2, 2], [DietPlan::count(), DB::table('meals')->count(), DB::table('diet_foods')->count()]);
    }

    // ─── Dono e confirmação ─────────────────────────────────────────────────

    public function test_outro_personal_nao_alcanca_nada(): void
    {
        $svc = $this->service();
        $pay = $svc->charge($this->s->id, 80, '2026-12-29', true, 'pix');
        $m = $this->measurement();
        $d = $this->diet();
        $mine = $this->student($this->other, 'Aluno do outro');
        $count = fn () => [Service::count(), Payment::count(), DietPlan::count(), $m->fresh()->getAttributes(), $svc->fresh()->getAttributes(), $pay->fresh()->getAttributes()];
        $before = $count();

        foreach ([
            ['PUT', "services/{$svc->id}", ['price' => 1]], ['POST', "services/{$svc->id}/preview", ['price' => 1]],
            ['POST', "students/{$this->s->id}/services", ['service_id' => $svc->id, 'paid' => false]],
            ['POST', "students/{$mine->id}/services", ['service_id' => $svc->id, 'paid' => false]], // aluno próprio, serviço alheio
            ['POST', "students/{$mine->id}/services/preview", ['service_id' => $svc->id, 'paid' => false]],
            ['DELETE', "students/{$this->s->id}/services/{$pay->id}", []], ['DELETE', "students/{$mine->id}/services/{$pay->id}", []],
            ['GET', "students/{$mine->id}/services/{$pay->id}/preview", []],
            ['GET', "financial/payments/{$pay->id}/reverse-preview", []], ['PATCH', "financial/payments/{$pay->id}/reverse", []],
            ['PATCH', "measurements/{$m->id}", ['waist' => 1]], ['POST', "measurements/{$m->id}/edit-preview", ['waist' => 1]],
            ['DELETE', "diets/{$d->id}", []], ['GET', "diets/{$d->id}/delete-preview", []],
        ] as [$method, $path, $body]) {
            $this->ask($method, $path, $body, '5545988887777')->assertStatus(404);
        }
        $this->assertSame($before, $count());

        ProfessionalStudent::where('student_id', $this->s->id)->delete(); // aluno desvinculado também não
        $this->ask('PATCH', "measurements/{$m->id}", ['waist' => 1])->assertStatus(404);
        $this->ask('DELETE', "diets/{$d->id}")->assertStatus(404);
        $this->ask('DELETE', "students/{$this->s->id}/services/{$pay->id}")->assertStatus(404);
        $this->assertSame($before, $count());
    }

    public function test_assessor_do_painel_mostra_o_resumo_e_so_grava_depois_do_sim(): void
    {
        $svc = $this->service();
        $paid = $svc->charge($this->s->id, 80, '2026-12-28', true, 'pix');
        $m = $this->measurement();
        $d = $this->diet();
        $this->app->make(Kernel::class);
        $this->actingAs($this->p);
        $api = new AssessorApi($this->p, new AssessorStore($this->p));
        $data = ['pending' => [], 'attachments' => []];

        foreach ([
            ['POST', 'services', ['name' => 'Consultoria', 'price' => 90], 'Criar serviço no catálogo: Consultoria', fn () => Service::count() === 2],
            ['PUT', "services/{$svc->id}", ['price' => 85], 'Alterar serviço do catálogo: Aula avulsa', fn () => (float) $svc->fresh()->price === 85.0],
            ['POST', "students/{$this->s->id}/services", ['service_id' => $svc->id, 'paid' => false], 'Lançar serviço: Aula avulsa, para Fernanda Lima', fn () => Payment::count() === 2],
            ['PATCH', "financial/payments/{$paid->id}/reverse", [], 'ESTORNAR o pagamento: Aula avulsa, de Fernanda Lima', fn () => $paid->fresh()->status !== 'paid'],
            ['DELETE', "students/{$this->s->id}/services/{$paid->id}", [], 'CANCELAR o serviço lançado', fn () => $paid->fresh() === null],
            ['PATCH', "measurements/{$m->id}", ['waist' => 70], 'Corrigir a avaliação física: Fernanda Lima', fn () => (float) $m->fresh()->waist === 70.0],
            ['DELETE', "diets/{$d->id}", [], 'EXCLUIR a dieta (não dá para desfazer): "Emagrecimento"', fn () => $d->fresh() === null],
        ] as [$method, $path, $json, $label, $done]) {
            [$r, $cards] = $api->run(['method' => $method, 'path' => $path, 'json' => $json], $data);
            $this->assertSame('needs_confirmation', $r['error'], json_encode($r));
            $this->assertStringContainsString($label, $cards[0]['label']);
            $this->assertStringContainsString("\n- ", $cards[0]['label']);
            $this->assertNotEmpty($r['summary']['changes']);
            $this->assertArrayNotHasKey('data', $r['summary']);
            $this->assertFalse($done(), "{$path} gravou antes do sim");
            $ran = $api->runPending(array_key_first($data['pending']), $data);
            $this->assertTrue($ran['result']['ok'], json_encode($ran));
            $this->assertTrue($done(), $path);
        }

        [$r] = $api->run(['method' => 'DELETE', 'path' => "diets/{$d->id}"], $data); // já excluída: nem pede confirmação
        $this->assertSame(['diet_not_found', false], [$r['error'], $r['executed']]);
        $this->assertSame([], $data['pending']);
    }
}
