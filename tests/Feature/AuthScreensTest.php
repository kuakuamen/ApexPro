<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Telas de acesso no visual novo: login, recuperar senha e nova senha. */
class AuthScreensTest extends TestCase
{
    use RefreshDatabase;

    public function test_tela_de_login_nova(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee('Bem-vindo de volta')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="remember"', false)
            ->assertSee('data-toggle-password="password"', false)
            ->assertSee(route('password.request'), false)
            ->assertSee(route('register'), false);
    }

    public function test_senha_errada_mostra_mensagem_clara_e_mantem_email(): void
    {
        User::factory()->create(['email' => 'p@teste.com', 'password' => bcrypt('certa123'), 'role' => 'personal', 'is_active' => true]);

        $this->from(route('login'))->post(route('login'), ['email' => 'p@teste.com', 'password' => 'errada'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos. Confira e tente de novo.']);

        $this->get(route('login'))->assertSee('E-mail ou senha incorretos')->assertSee('p@teste.com');
    }

    public function test_login_certo_continua_entrando(): void
    {
        $u = User::factory()->create(['email' => 'p@teste.com', 'password' => bcrypt('certa123'), 'role' => 'aluno', 'is_active' => true]);

        $this->post(route('login'), ['email' => 'p@teste.com', 'password' => 'certa123'])
            ->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticatedAs($u);
    }

    public function test_recuperar_e_redefinir_senha_no_visual_novo(): void
    {
        $this->get(route('password.request'))->assertOk()
            ->assertSee('Esqueceu a senha?')
            ->assertSee('Enviar link de recuperação');

        $this->get(route('password.reset', ['token' => 'abc', 'email' => 'p@teste.com']))->assertOk()
            ->assertSee('Crie sua nova senha')
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('value="abc"', false)
            ->assertSee('p@teste.com');
    }

    public function test_esqueci_a_senha_avisa_quando_o_email_nao_sai(): void
    {
        $user = \App\Models\User::factory()->create(['email' => 'aluna@teste.com']);
        // Servidor de e-mail que não responde
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 2]);

        $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))->assertSessionHasErrors('email');
        $this->assertStringContainsString('peça ao seu personal', session('errors')->first('email'));
        $this->assertDatabaseCount('password_reset_tokens', 0); // pode tentar de novo na hora
    }
}
