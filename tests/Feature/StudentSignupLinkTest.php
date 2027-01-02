<?php

namespace Tests\Feature;

use App\Models\AppCharge;
use App\Models\FinancialPlan;
use App\Models\Payment;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\StudentPlan;
use App\Models\User;
use App\Services\ApexPay\FakeGateway;
use App\Services\ApexPay\GatewayException;
use App\Services\ApexPay\PaymentGateway;
use App\Support\PersonalAlerts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Link de cadastro do aluno: descrição dos planos e aviso ao personal pelo WhatsApp. Nada sai para a internet. */
class StudentSignupLinkTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'linkteste1';

    private User $personal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
        config(['apexpay.enabled' => true, 'apexpay.driver' => 'fake', 'apexpay.only_personals' => []]);
        $this->personal = User::factory()->create(['role' => 'personal', 'name' => 'Carlos Souza', 'phone' => '(45) 99999-1234',
            'is_active' => true, 'max_students' => 0]);
        $this->personal->forceFill(['signup_token' => self::TOKEN])->save();
    }

    /** Assinatura em dia, para o personal poder abrir o painel. */
    private function subscribed(User $personal): User
    {
        ProfessionalSubscription::create(['user_id' => $personal->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonths(2)]);

        return $personal->fresh();
    }

    private function plan(array $extra = []): FinancialPlan
    {
        return FinancialPlan::create($extra + ['personal_id' => $this->personal->id, 'name' => 'Consultoria Pro', 'price' => 199.90,
            'periodicity' => 'monthly', 'active' => true]);
    }

    private function signUp(array $extra = [])
    {
        return $this->post(route('student-signup.store', self::TOKEN), $extra + [
            'name' => 'Maria Teste', 'email' => 'maria@teste.com', 'phone' => '(45) 98888-7777', 'cpf' => '529.982.247-25',
            'birth_date' => '1995-05-10', 'gender' => 'F', 'password' => 'segredo99', 'password_confirmation' => 'segredo99',
            'address_cep' => '', 'address_state' => '', 'address_city' => '', 'address_street' => '', 'address_neighborhood' => '', 'address_number' => '',
        ]);
    }

    /** Gateway que aceita pagamento; $error simula o Asaas fora do ar. */
    private function gateway(?string $error = null): void
    {
        $this->app->instance(PaymentGateway::class, new class($error) extends FakeGateway
        {
            public function __construct(private ?string $error) {}

            public function accepts(int $personalId): bool
            {
                return true;
            }

            public function payWithPix(Payment $payment): AppCharge
            {
                if ($this->error) {
                    throw new GatewayException($this->error);
                }

                return new AppCharge(['checkout_url' => 'https://pagamento.test/pix']);
            }
        });
    }

    /** [telefone, mensagem] do link do WhatsApp na página, ou null. */
    private function whatsapp($response): ?array
    {
        if (! preg_match('~href="https://wa\.me/(\d+)\?text=([^"]*)"~', $response->getContent(), $m)) {
            return null;
        }

        return [$m[1], rawurldecode(html_entity_decode($m[2]))];
    }

    public function test_plan_description_shows_one_line_per_item_and_stays_escaped(): void
    {
        $this->plan(['description' => "Para quem quer acompanhamento.\r\n\r\nIncluso:\r\n✅ Treino\n- Dieta\n-10% de desconto\n✅ <script>alert(1)</script>"]);

        $html = $this->get(route('student-signup.show', self::TOKEN))->assertOk()->getContent();

        $item = fn (string $mark, string $text) => '<span class="flex-none">' . $mark . '</span><span class="min-w-0 break-words">' . $text . '</span>';
        $this->assertStringContainsString($item('✅', 'Treino'), $html);
        $this->assertStringContainsString($item('-', 'Dieta'), $html);
        $this->assertStringContainsString($item('✅', '&lt;script&gt;alert(1)&lt;/script&gt;'), $html);
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertMatchesRegularExpression('~<span class="block[^"]*">Para quem quer acompanhamento\.</span>~', $html);
        $this->assertMatchesRegularExpression('~<span class="block[^"]*font-semibold[^"]*">Incluso:</span>~', $html);
        $this->assertMatchesRegularExpression('~<span class="block[^"]*">-10% de desconto</span>~', $html); // o sinal de menos não é marcador
    }

    public function test_paying_directly_shows_whatsapp_button_with_the_summary(): void
    {
        $plan = $this->plan();

        $this->signUp(['plan_id' => $plan->id, 'pay_method' => 'manual'])->assertRedirect(route('student-signup.done'));
        $page = $this->get(route('student-signup.done'))->assertOk()->assertSee('Avisar Carlos no WhatsApp');

        [$phone, $text] = $this->whatsapp($page);
        $this->assertSame('5545999991234', $phone);
        $this->assertSame("Olá, Carlos! Acabei de fazer meu cadastro pelo seu link e já escolhi meu plano.\n\n*Nome:* Maria Teste\n"
            . "*Plano:* Consultoria Pro\n*Valor:* R$ 199,90 " . StudentPlan::sole()->periodText() . "\n*Pagamento:* direto com você\n\n"
            . 'Como faço para acertar o pagamento? E quais são os próximos passos para começar?', $text);
        foreach (['529', '982', 'maria@teste.com', 'segredo99', '98888'] as $private) {
            $this->assertStringNotContainsString($private, $text);
        }
    }

    public function test_financial_page_offers_the_button_after_returning_from_pix(): void
    {
        $this->gateway();
        $plan = $this->plan();

        $this->signUp(['plan_id' => $plan->id, 'pay_method' => 'pix'])->assertRedirect('https://pagamento.test/pix');
        $page = $this->get(route('student.financial', ['pagamento' => 'ok']))->assertOk()->assertSee('Avise Carlos do seu cadastro');

        [$phone, $text] = $this->whatsapp($page);
        $this->assertSame('5545999991234', $phone);
        $this->assertStringContainsString('*Plano:* Consultoria Pro', $text);
        $this->assertStringContainsString('*Pagamento:* Pix, pelo app', $text);
        $this->assertStringNotContainsString('acertar o pagamento', $text);

        $this->travel(25)->hours();
        $this->get(route('student.financial'))->assertOk()->assertDontSee('do seu cadastro');
    }

    public function test_when_payment_does_not_open_the_message_says_to_be_arranged_even_after_reload(): void
    {
        $this->gateway('fora do ar');
        $plan = $this->plan();

        $this->signUp(['plan_id' => $plan->id, 'pay_method' => 'pix'])->assertRedirect(route('student-signup.done'));
        foreach ([1, 2] as $visit) {
            $text = $this->whatsapp($this->get(route('student-signup.done'))->assertOk())[1];
            $this->assertStringContainsString('*Pagamento:* a combinar', $text, "visita $visit");
        }
    }

    public function test_financial_page_has_no_notice_for_a_regular_student(): void
    {
        $student = User::factory()->create(['role' => 'aluno', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->personal->id, 'student_id' => $student->id, 'type' => 'personal']);
        StudentPlan::create(['student_id' => $student->id, 'personal_id' => $this->personal->id, 'financial_plan_id' => $this->plan()->id,
            'start_date' => now(), 'due_date' => now()->addMonth(), 'periodicity' => 'monthly', 'status' => 'active']);

        $page = $this->actingAs($student)->get(route('student.financial'))->assertOk()->assertDontSee('do seu cadastro');
        $this->assertNull($this->whatsapp($page));
    }

    public function test_personal_without_phone_gets_no_button_and_nothing_breaks(): void
    {
        $this->personal->update(['phone' => null]);
        $plan = $this->plan();

        $this->signUp(['plan_id' => $plan->id, 'pay_method' => 'manual'])->assertRedirect(route('student-signup.done'));
        $this->assertNull($this->whatsapp($this->get(route('student-signup.done'))->assertOk()->assertSee('Abrir o app')));
        $this->assertNull($this->whatsapp($this->get(route('student.financial'))->assertOk()));
    }

    public function test_signup_without_plans_works(): void
    {
        $this->signUp()->assertRedirect(route('student-signup.done'));

        $text = $this->whatsapp($this->get(route('student-signup.done'))->assertOk())[1];
        $this->assertSame("Olá, Carlos! Acabei de fazer meu cadastro pelo seu link.\n\n*Nome:* Maria Teste\n\nQuais são os próximos passos para começar?", $text);
        $this->assertSame(0, StudentPlan::count());
    }

    // ── Aviso no sininho do personal ──────────────────────────────────────────

    /** Avisos de novo cadastro deste personal. */
    private function signupAlerts(?User $personal = null): array
    {
        return array_values(array_filter(PersonalAlerts::for(($personal ?? $this->personal)->fresh()), fn ($a) => $a['icon'] === 'user-plus'));
    }

    public function test_bell_shows_the_new_student_with_plan_and_price(): void
    {
        $this->travelTo('2027-01-02 14:13:00');
        $plan = $this->plan();
        $other = User::factory()->create(['role' => 'personal', 'is_active' => true]);

        $this->signUp(['name' => 'João Miguel', 'gender' => 'M', 'plan_id' => $plan->id, 'pay_method' => 'manual']);
        $student = User::where('email', 'maria@teste.com')->sole();

        $alerts = $this->signupAlerts();
        $this->assertCount(1, $alerts);
        $this->assertSame('Aluno João Miguel acabou de contratar o plano Consultoria Pro', $alerts[0]['title']);
        $this->assertSame('02/01 às 14:13 · R$ 199,90 por mês · pagamento em aberto. Toque para abrir.', $alerts[0]['text']);
        $this->assertSame(route('personal.students.show', $student), $alerts[0]['url']);
        $this->assertSame([], $this->signupAlerts($other));

        Payment::query()->update(['status' => 'paid', 'paid_at' => now()]);
        $this->assertStringNotContainsString('em aberto', $this->signupAlerts()[0]['text']);
    }

    public function test_bell_notice_disappears_when_the_owner_opens_the_student(): void
    {
        $this->signUp();
        $student = User::where('email', 'maria@teste.com')->sole();
        $this->assertSame('Aluna Maria Teste acabou de se cadastrar', $this->signupAlerts()[0]['title']); // sem plano

        $other = User::factory()->create(['role' => 'personal', 'is_active' => true]);
        $this->actingAs($this->subscribed($other))->get(route('personal.students.show', $student))->assertForbidden();
        $this->assertCount(1, $this->signupAlerts());

        $this->actingAs($this->subscribed($this->personal))->get(route('personal.students.show', $student))->assertOk()->assertDontSee('acabou de se cadastrar');
        $this->assertSame([], $this->signupAlerts());
    }

    public function test_bell_notice_disappears_after_seven_days(): void
    {
        $this->signUp();
        $this->travel(6)->days();
        $this->assertCount(1, $this->signupAlerts());
        $this->travel(25)->hours();
        $this->assertSame([], $this->signupAlerts());
    }

    public function test_bell_ignores_students_registered_by_hand(): void
    {
        $student = User::factory()->create(['role' => 'aluno', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->personal->id, 'student_id' => $student->id, 'type' => 'personal']);

        $this->assertSame([], $this->signupAlerts());
    }

    public function test_bell_shows_five_most_recent_without_a_query_per_student_and_escapes_names(): void
    {
        $plan = $this->plan();
        $add = function (int $i) use ($plan) {
            $s = User::factory()->create(['role' => 'aluno', 'name' => "<b>Aluno $i</b>", 'gender' => 'O']);
            ProfessionalStudent::create(['professional_id' => $this->personal->id, 'student_id' => $s->id, 'type' => 'personal', 'signup_alert_at' => now()->subMinutes(10 - $i)]);
            \App\Support\StudentBilling::assign($this->personal->id, $s->id, $plan, ['paid_now' => false]);
        };
        $queries = function () {
            $p = $this->personal->fresh();
            \Illuminate\Support\Facades\DB::enableQueryLog();
            \Illuminate\Support\Facades\DB::flushQueryLog();
            PersonalAlerts::for($p);

            return count(\Illuminate\Support\Facades\DB::getQueryLog());
        };
        $add(1);
        $one = $queries();
        foreach (range(2, 6) as $i) {
            $add($i);
        }
        $this->assertSame($one, $queries());

        $titles = array_column($this->signupAlerts(), 'title');
        $this->assertCount(5, $titles);
        $this->assertStringContainsString('Aluno 6', $titles[0]);
        $this->assertStringContainsString('Aluno 2', $titles[4]);

        $this->actingAs($this->subscribed($this->personal))->get(route('personal.profile'))->assertOk()
            ->assertSee('&lt;b&gt;Aluno 6&lt;/b&gt;', false)->assertDontSee('<b>Aluno 6</b>', false);
    }
}
