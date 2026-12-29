<?php

namespace Tests\Feature;

use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\PushSubscription;
use App\Models\ScheduledMessage;
use App\Models\ScheduledMessageSend;
use App\Models\ScoreEvent;
use App\Models\User;
use App\Services\WebPush;
use App\Support\BillingDigest;
use App\Support\ScheduledMessages;
use App\Support\WorkoutSummary;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Mensagens programadas do personal: notificação no app (quem ligou) e link pronto no recado da manhã (quem não ligou). */
class ScheduledMessagesTest extends TestCase
{
    use RefreshDatabase;

    private User $p;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.webpush.private_key' => WebPush::generatePrivateKey()]);
        Carbon::setTestNow('2026-12-21 07:00:00');
        $this->p = User::factory()->create(['role' => 'personal', 'name' => 'Jardel Souza', 'phone' => '(45) 99999-8888', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function student(string $name, bool $push = false, bool $active = true): User
    {
        $s = User::factory()->create(['role' => 'aluno', 'name' => $name, 'is_active' => $active, 'phone' => '(45) 98888-7777']);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $s->id, 'type' => 'personal']);
        if ($push) {
            [$pub, $auth] = $this->browserKeys();
            PushSubscription::create(['user_id' => $s->id, 'endpoint' => 'https://fcm.googleapis.com/fcm/send/' . $s->id,
                'endpoint_hash' => hash('sha256', 'e' . $s->id), 'p256dh' => $pub, 'auth' => $auth]);
        }

        return $s;
    }

    /** Par de chaves "do navegador" (p256dh e auth em base64url). */
    private function browserKeys(?\OpenSSLAsymmetricKey &$priv = null): array
    {
        $cnf = dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf';
        $priv = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC] + (is_file($cnf) ? ['config' => $cnf] : []));
        $d = openssl_pkey_get_details($priv);
        $pub = "\x04" . str_pad($d['ec']['x'], 32, "\x00", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\x00", STR_PAD_LEFT);

        return [WebPush::b64u($pub), WebPush::b64u(random_bytes(16))];
    }

    private function message(array $attrs = []): ScheduledMessage
    {
        return ScheduledMessage::create($attrs + ['personal_id' => $this->p->id, 'body' => 'Oi, {nome}! Bora treinar 💪',
            'audience' => 'all', 'every_days' => 15, 'send_time' => '09:00', 'next_run_on' => '2026-12-21', 'is_active' => true]);
    }

    public function test_criptografia_do_push_abre_do_lado_do_navegador(): void
    {
        [$pub, $auth] = $this->browserKeys($uaPriv);
        $body = WebPush::encrypt('{"title":"Jardel","body":"Olá"}', $pub, $auth);

        // Faz o caminho inverso (o que o navegador faz, RFC 8291)
        $salt = substr($body, 0, 16);
        $idlen = ord($body[20]);
        $asPublic = substr($body, 21, $idlen);
        $cipher = substr($body, 21 + $idlen);
        $peerPem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $asPublic), 64, "\n") . "-----END PUBLIC KEY-----\n";
        $ecdh = openssl_pkey_derive(openssl_pkey_get_public($peerPem), $uaPriv, 32);
        $ikm = hash_hkdf('sha256', $ecdh, 32, "WebPush: info\0" . WebPush::b64uDecode($pub) . $asPublic, WebPush::b64uDecode($auth));
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
        $plain = openssl_decrypt(substr($cipher, 0, -16), 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, substr($cipher, -16));

        $this->assertSame('{"title":"Jardel","body":"Olá"}' . "\x02", $plain);
        $this->assertSame(4096, unpack('N', substr($body, 16, 4))[1]);
    }

    public function test_dispara_na_hora_push_para_quem_ligou_e_link_para_os_outros(): void
    {
        Http::fake(['fcm.googleapis.com/*' => Http::response('', 201)]);
        $ana = $this->student('Ana Paula', push: true);
        $bruno = $this->student('Bruno Lima');
        $this->student('Carla Inativa', push: true, active: false);
        $m = $this->message();

        $this->assertCount(0, ScheduledMessages::due()); // 7h: ainda não é a hora

        Carbon::setTestNow('2026-12-21 09:02:00');
        $this->artisan('messages:send-scheduled')->assertSuccessful();

        $this->assertSame('push', ScheduledMessageSend::where('student_id', $ana->id)->value('channel'));
        $this->assertSame('link', ScheduledMessageSend::where('student_id', $bruno->id)->value('channel'));
        $this->assertSame(2, ScheduledMessageSend::count());
        $this->assertSame('2027-01-05', $m->fresh()->next_run_on->toDateString());

        Http::assertSent(function ($req) {
            return str_starts_with($req->header('Authorization')[0], 'vapid t=')
                && $req->header('Content-Encoding')[0] === 'aes128gcm';
        });

        // Rodar de novo não repete
        $this->artisan('messages:send-scheduled')->assertSuccessful();
        $this->assertSame(2, ScheduledMessageSend::count());
    }

    public function test_inscricao_que_sumiu_e_apagada_e_vai_pelo_link(): void
    {
        Http::fake(['fcm.googleapis.com/*' => Http::response('', 410)]);
        $ana = $this->student('Ana Paula', push: true);
        $this->message();
        Carbon::setTestNow('2026-12-21 10:00:00');
        $this->artisan('messages:send-scheduled');

        $this->assertSame(0, PushSubscription::count());
        $this->assertSame('link', ScheduledMessageSend::where('student_id', $ana->id)->value('channel'));
    }

    public function test_recado_da_manha_traz_link_so_de_quem_nao_ligou(): void
    {
        $this->student('Ana Paula', push: true);
        $bruno = $this->student('Bruno Lima');
        $m = $this->message(['send_time' => '18:00']);

        Carbon::setTestNow('2026-12-21 08:05:00');
        $due = BillingDigest::due();
        $this->assertCount(1, $due);
        $msg = BillingDigest::message($due[0]['personal'], $due[0]['items'], null, $due[0]['inactive'], $due[0]['scheduled']);

        $this->assertStringContainsString('Mensagem programada de hoje', $msg);
        $this->assertStringContainsString('Bruno Lima', $msg);
        $this->assertStringNotContainsString('Ana Paula', $msg);

        // O link abre o WhatsApp do personal com o nome do aluno no texto
        $link = ScheduledMessages::link($m, $bruno);
        $this->get(parse_url($link, PHP_URL_PATH))->assertRedirect('https://wa.me/5545988887777?text=' . rawurlencode('Oi, Bruno! Bora treinar 💪'));
        $this->get('/mensagem/' . $m->id . '/' . $bruno->id . '/000000000000')->assertNotFound();
    }

    public function test_personal_programa_mensagem_e_aluno_liga_notificacao(): void
    {
        $ana = $this->student('Ana Paula');
        $outro = User::factory()->create(['role' => 'aluno', 'is_active' => true]);

        $this->actingAs($this->p)->get(route('personal.messages.index'))->assertOk()->assertSee('Mensagens programadas')->assertSee('0 de 1 aluno ligou');

        $this->actingAs($this->p)->post(route('personal.messages.store'), [
            'body' => 'Oi, {nome}!', 'audience' => 'selected', 'student_ids' => [$ana->id, $outro->id],
            'frequency' => 'custom', 'every_days' => 10, 'start_on' => '2026-12-22', 'send_time' => '08:30',
        ])->assertRedirect(route('personal.messages.index'));

        $m = ScheduledMessage::firstOrFail();
        $this->assertSame([$ana->id], $m->student_ids); // aluno de outro personal fica de fora
        $this->assertSame(10, $m->every_days);
        $this->assertSame('2026-12-22', $m->next_run_on->toDateString());

        $this->actingAs($this->p)->patch(route('personal.messages.toggle', $m))->assertRedirect();
        $this->assertFalse($m->fresh()->is_active);

        // Outro personal não mexe
        $intruso = User::factory()->create(['role' => 'personal', 'is_active' => true]);
        ProfessionalSubscription::create(['user_id' => $intruso->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->actingAs($intruso)->delete(route('personal.messages.destroy', $m))->assertNotFound();

        // Aluno liga as notificações
        [$pub, $auth] = $this->browserKeys();
        $this->actingAs($ana)->postJson(route('student.push.subscribe'), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'keys' => ['p256dh' => $pub, 'auth' => $auth],
        ])->assertOk();
        $this->assertSame(1, $ana->pushSubscriptions()->count());
    }

    public function test_resumo_das_5h_traz_a_dieta_do_dia_anterior(): void
    {
        $this->p->forceFill(['workout_summary' => true])->save();
        $ana = $this->student('Ana Paula');
        Carbon::setTestNow('2026-12-22 05:10:00');
        ScoreEvent::create(['student_id' => $ana->id, 'type' => 'dieta', 'date' => '2026-12-21', 'points' => 5, 'detail' => 'tudo']);

        $due = WorkoutSummary::due();
        $this->assertCount(1, $due); // ninguém treinou, mas marcou a dieta
        $msg = WorkoutSummary::message($due[0]['personal'], $due[0]['checkins'], $due[0]['diets']);
        $this->assertStringContainsString('Dieta de ontem', $msg);
        $this->assertStringContainsString('*Ana Paula*: ✅ seguiu toda a dieta', $msg);
    }

    public function test_hora_que_ja_passou_hoje_sai_no_dia_seguinte(): void
    {
        $this->student('Ana Paula');
        Carbon::setTestNow('2026-12-21 20:02:00');
        $form = ['body' => 'Oi, {nome}!', 'audience' => 'all', 'frequency' => '15', 'start_on' => '2026-12-21'];

        // Programada às 20:02 para as 07:00: não pode sair às 20:05
        $this->actingAs($this->p)->post(route('personal.messages.store'), $form + ['send_time' => '07:00'])->assertSessionHasNoErrors();
        $m = ScheduledMessage::sole();
        $this->assertSame('2026-12-22', $m->next_run_on->toDateString());
        $this->assertCount(0, ScheduledMessages::due());

        // Hora que ainda vai chegar: sai hoje mesmo
        $this->post(route('personal.messages.store'), $form + ['send_time' => '21:00'])->assertSessionHasNoErrors();
        $this->assertSame('2026-12-21', ScheduledMessage::latest('id')->first()->next_run_on->toDateString());

        // Pausada e religada depois da hora: também espera o próximo horário
        $m->update(['is_active' => false, 'next_run_on' => '2026-12-21']);
        $this->patch(route('personal.messages.toggle', $m));
        $this->assertSame(['2026-12-22', true], [$m->fresh()->next_run_on->toDateString(), $m->fresh()->is_active]);
    }
}
