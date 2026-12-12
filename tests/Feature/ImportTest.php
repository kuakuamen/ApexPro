<?php

namespace Tests\Feature;

use App\Models\BodyMeasurement;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Models\WorkoutPlan;
use App\Services\ImportAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Importações: alunos por planilha/PDF, treino e avaliação por PDF/foto, sempre com revisão. */
class ImportTest extends TestCase
{
    use RefreshDatabase;

    private function personal(int $max = 0): User
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => $max]);
        ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => $max,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonth()]);

        return $p;
    }

    private function student(User $p, string $email = 'ja@meu.com'): User
    {
        $s = User::factory()->create(['role' => 'aluno', 'email' => $email, 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);

        return $s;
    }

    private function fakeAi(array $data): void
    {
        $mock = $this->createMock(ImportAiService::class);
        $mock->method('extract')->willReturn($data);
        $this->app->instance(ImportAiService::class, $mock);
    }

    public function test_paginas_abrem_e_menu_mostra_importacoes(): void
    {
        $this->withoutVite();
        $p = $this->personal();
        $this->student($p);

        $this->actingAs($p)->get(route('personal.imports.index'))->assertOk()
            ->assertSee('Cadastro de alunos')->assertSee('Treinos')->assertSee('Avaliações físicas')
            ->assertSee('Sempre revise antes de usar')->assertSee('Importações');
        $this->actingAs($p)->get(route('personal.imports.students'))->assertOk()->assertSee('Baixar planilha modelo');
        $this->actingAs($p)->get(route('personal.imports.workout'))->assertOk()->assertSee('Importar treino');
        $this->actingAs($p)->get(route('personal.imports.assessment'))->assertOk()->assertSee('Importar avaliação física');
        $this->actingAs($p)->get(route('personal.imports.students.template'))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_planilha_csv_com_ponto_e_virgula_vai_para_revisao_e_cadastra(): void
    {
        $this->withoutVite();
        $p = $this->personal();
        $this->student($p, 'ja@meu.com');
        User::factory()->create(['email' => 'outro@apex.com']);

        $csv = "Relatório de alunos\nNOME;E-mail;Celular;Data de nascimento;Sexo\n"
            . "MARIA DA SILVA;Maria@Email.com;(11) 98888-7777;15/03/1995;Feminino\n"
            . "João Souza;;21977776666;02/11/1988;M\n"
            . "Ana Já;ja@meu.com;;;\n"
            . "Bia Outra;outro@apex.com;;;\n";
        $file = UploadedFile::fake()->createWithContent('alunos.csv', $csv);

        $this->actingAs($p)->post(route('personal.imports.students.read'), ['file' => $file])
            ->assertRedirect(route('personal.imports.students.review'));

        $this->actingAs($p)->get(route('personal.imports.students.review'))->assertOk()
            ->assertSee('Maria Da Silva')->assertSee('maria@email.com')
            ->assertSee('Falta o e-mail')->assertSee('Já é seu aluno')->assertSee('E-mail já usado no Apex');

        $rows = [
            ['include' => 1, 'name' => 'Maria da Silva', 'email' => 'maria@email.com', 'phone' => '11988887777', 'birth_date' => '1995-03-15', 'gender' => 'F'],
            ['include' => 1, 'name' => 'João Souza', 'email' => 'joao@email.com', 'phone' => '', 'birth_date' => '', 'gender' => 'M'],
            ['include' => 1, 'name' => 'Bia Outra', 'email' => 'outro@apex.com', 'phone' => '', 'birth_date' => '', 'gender' => ''],
        ];
        $this->actingAs($p)->post(route('personal.imports.students.save'), ['rows_json' => json_encode($rows)])
            ->assertRedirect(route('personal.imports.students.done'));

        $maria = User::where('email', 'maria@email.com')->first();
        $this->assertNotNull($maria);
        $this->assertSame('aluno', $maria->role);
        $this->assertSame('1995-03-15', $maria->birth_date?->format('Y-m-d') ?? (string) $maria->birth_date);
        $this->assertTrue(ProfessionalStudent::where('professional_id', $p->id)->where('student_id', $maria->id)->exists());
        $this->assertTrue(User::where('email', 'joao@email.com')->exists());
        $this->assertSame(3, $p->students()->count()); // ja@meu + Maria + João (Bia pulada)

        $this->actingAs($p)->get(route('personal.imports.students.done'))->assertOk()
            ->assertSee('2 alunos cadastrados')->assertSee('e-mail já usado no Apex');
    }

    public function test_respeita_limite_de_alunos_do_plano(): void
    {
        $p = $this->personal(2);
        $this->student($p);
        $rows = [
            ['include' => 1, 'name' => 'Um', 'email' => 'um@x.com'],
            ['include' => 1, 'name' => 'Dois', 'email' => 'dois@x.com'],
        ];
        $this->actingAs($p)->post(route('personal.imports.students.save'), ['rows_json' => json_encode($rows)]);

        $this->assertTrue(User::where('email', 'um@x.com')->exists());
        $this->assertFalse(User::where('email', 'dois@x.com')->exists());
    }

    public function test_lista_de_alunos_por_pdf_usa_a_ia(): void
    {
        $p = $this->personal();
        $this->fakeAi(['students' => [['name' => 'Carla Dias', 'email' => 'carla@x.com', 'phone' => null, 'birth_date' => null, 'gender' => 'F']]]);

        $this->actingAs($p)->post(route('personal.imports.students.read'), ['file' => UploadedFile::fake()->create('lista.pdf', 50, 'application/pdf')])
            ->assertRedirect(route('personal.imports.students.review'));
        $this->assertSame('Carla Dias', session('import.students')[0]['name']);
    }

    public function test_treino_importado_vira_rascunho_desativado(): void
    {
        $this->withoutVite();
        $p = $this->personal();
        $s = $this->student($p);
        $this->fakeAi(['name' => 'Hipertrofia', 'goal' => 'Ganho de massa', 'days' => [
            ['name' => 'Treino A - Peito', 'exercises' => [
                ['name' => 'Supino reto', 'sets' => '4', 'reps' => '10', 'rest_time' => '60s', 'observation' => null],
                ['name' => 'Crucifixo', 'sets' => '3', 'reps' => '12', 'rest_time' => null, 'observation' => 'lento'],
            ]],
            ['name' => 'Treino B - Costas', 'exercises' => [['name' => 'Remada curvada', 'sets' => '4', 'reps' => '8']]],
        ]]);

        $res = $this->actingAs($p)->post(route('personal.imports.workout.read'), [
            'student_id' => $s->id, 'files' => [UploadedFile::fake()->image('treino.jpg')],
        ]);

        $plan = WorkoutPlan::where('student_id', $s->id)->first();
        $this->assertNotNull($plan);
        $res->assertRedirect(route('workouts.edit', $plan))->assertSessionHas('import_review');
        $this->assertFalse((bool) $plan->is_active);
        $this->assertStringContainsString('(importado)', $plan->name);
        $this->assertSame(2, $plan->days()->count());
        $this->assertSame(3, $plan->days->sum(fn ($d) => $d->exercises()->count()));
    }

    public function test_avaliacao_importada_converte_altura_e_ignora_lixo(): void
    {
        $p = $this->personal();
        $s = $this->student($p);
        $this->fakeAi(['date' => '2026-05-10', 'weight' => '82,5 kg', 'height' => 1.78, 'body_fat' => '18%', 'waist' => 'abc', 'chest' => null, 'notes' => 'Aluno com dor lombar']);

        $res = $this->actingAs($p)->post(route('personal.imports.assessment.read'), [
            'student_id' => $s->id, 'files' => [UploadedFile::fake()->create('aval.pdf', 40, 'application/pdf')],
        ]);

        $m = BodyMeasurement::where('student_id', $s->id)->first();
        $this->assertNotNull($m);
        $res->assertRedirect(route('personal.measurements.edit', $m))->assertSessionHas('import_review');
        $this->assertEquals(82.5, (float) $m->weight);
        $this->assertEquals(178, (float) $m->height);
        $this->assertEquals(18, (float) $m->body_fat);
        $this->assertNull($m->waist);
        $this->assertSame('2026-05-10', \Carbon\Carbon::parse($m->date)->toDateString());
        $this->assertStringContainsString('dor lombar', $m->notes);
    }

    public function test_nao_importa_para_aluno_de_outro_personal(): void
    {
        $p = $this->personal();
        $alheio = $this->student($this->personal(), 'alheio@x.com');
        $this->fakeAi(['weight' => 80]);

        $this->actingAs($p)->post(route('personal.imports.assessment.read'), [
            'student_id' => $alheio->id, 'files' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')],
        ])->assertForbidden();
        $this->assertSame(0, BodyMeasurement::count());
    }

    public function test_aluno_nao_acessa_importacoes(): void
    {
        $aluno = User::factory()->create(['role' => 'aluno']);
        $this->actingAs($aluno)->get(route('personal.imports.index'))->assertStatus(403);
    }
    private function xlsx(): string
    {
        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sh = $book->getActiveSheet();
        $sh->setTitle('Avaliação');
        $sh->fromArray([
            ['Avaliação física', null, null],
            ['Medida', '10/03/2026', '12/05/2026'],
            ['Peso (kg)', 80.4, 78.9],
            ['Cintura (cm)', 92, '=B4-3'],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'av') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($path);

        return $path;
    }

    public function test_planilha_excel_vira_texto_para_a_ia(): void
    {
        $text = ImportAiService::sheetToText($this->xlsx(), 'xlsx');
        $this->assertStringContainsString('### Aba: Avaliação', $text);
        $this->assertStringContainsString('Peso (kg) | 80.4 | 78.9', $text);
        $this->assertStringContainsString('Cintura (cm) | 92 | 89', $text); // fórmula calculada
        $this->assertStringContainsString('MAIS RECENTE', $text);
    }

    public function test_avaliacao_aceita_planilha_excel(): void
    {
        $p = $this->personal();
        $s = $this->student($p);
        $sent = null;
        $mock = $this->createMock(ImportAiService::class);
        $mock->method('extract')->willReturnCallback(function ($kind, $files) use (&$sent) { $sent = $files; return ['weight' => 78.9]; });
        $this->app->instance(ImportAiService::class, $mock);

        $file = new UploadedFile($this->xlsx(), 'avaliacao-ana.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->actingAs($p)->post(route('personal.imports.assessment.read'), ['student_id' => $s->id, 'files' => [$file]])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('xlsx', $sent[0][2]);
        $this->assertEquals(78.9, (float) BodyMeasurement::where('student_id', $s->id)->value('weight'));
    }
}