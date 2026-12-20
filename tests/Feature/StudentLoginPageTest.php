<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tela de entrada do aluno (/aluno/entrar) e o botão "Sou aluno" no login. */
class StudentLoginPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_login_pages_show_switch_and_student_texts(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee('Sou profissional')->assertSee('Sou aluno')->assertSee(route('login.student'), false)
            ->assertSee('Criar conta de profissional');

        $this->get(route('login.student'))->assertOk()
            ->assertSee('Olá, aluno!')->assertSee('Sua conta é criada pelo seu profissional')
            ->assertDontSee('Criar conta de profissional')->assertDontSee('Gestão para personal trainers');
    }

    public function test_student_logs_in_and_logout_returns_to_student_page(): void
    {
        $s = User::factory()->create(['role' => 'aluno', 'is_active' => true, 'password' => bcrypt('senha-teste-123')]);

        $this->from(route('login.student'))
            ->post(route('login'), ['email' => $s->email, 'password' => 'senha-teste-123'])
            ->assertRedirect();
        $this->assertAuthenticatedAs($s);

        $this->post(route('logout'))->assertRedirect(route('login.student'));
        $this->assertGuest();
    }
}
