<?php

namespace Tests\Feature;

use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\StudentDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Exames e laudos do aluno: guardar no disco privado, só o personal do aluno abre, apagar, e enviar junto da avaliação. */
class StudentDocumentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('private');
    }

    private function personalWithStudent(): array
    {
        $p = User::factory()->create(['role' => 'personal', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $s = User::factory()->create(['role' => 'aluno']);
        ProfessionalStudent::create(['professional_id' => $p->id, 'student_id' => $s->id, 'type' => 'personal']);

        return [$p, $s];
    }

    public function test_personal_guarda_abre_e_apaga_laudo(): void
    {
        [$p, $s] = $this->personalWithStudent();

        $this->actingAs($p)->post(route('personal.students.documents.store', $s), [
            'doc_file' => UploadedFile::fake()->create('laudo-joelho.pdf', 300, 'application/pdf'),
            'doc_kind' => 'laudo',
            'doc_title' => 'Laudo do ortopedista',
            'doc_date' => now()->subDays(3)->toDateString(),
            'doc_notes' => 'Condromalácia, evitar impacto',
        ])->assertRedirect(route('personal.students.show', ['student' => $s, 'aba' => 'exames']));

        $d = StudentDocument::firstOrFail();
        $this->assertSame('laudo', $d->kind);
        Storage::disk('private')->assertExists($d->path);
        $this->assertStringStartsWith("student-documents/{$p->id}/{$s->id}/", $d->path);

        $this->actingAs($p)->get(route('personal.students.show', $s))->assertOk()
            ->assertSee('Exames e laudos')->assertSee('Laudo do ortopedista')->assertSee('Condromalácia, evitar impacto');

        $this->actingAs($p)->get(route('personal.students.documents.show', [$s, $d->id]))->assertOk();

        $this->actingAs($p)->delete(route('personal.students.documents.destroy', [$s, $d->id]))->assertRedirect();
        $this->assertDatabaseCount('student_documents', 0);
        Storage::disk('private')->assertMissing($d->path);
    }

    public function test_outro_personal_e_o_proprio_aluno_nao_abrem(): void
    {
        [$p, $s] = $this->personalWithStudent();
        [$outro] = $this->personalWithStudent();
        $this->actingAs($p)->post(route('personal.students.documents.store', $s), [
            'doc_file' => UploadedFile::fake()->image('exame.jpg'), 'doc_kind' => 'exame', 'doc_title' => 'Hemograma',
        ]);
        $d = StudentDocument::firstOrFail();

        $this->actingAs($outro)->get(route('personal.students.documents.show', [$s, $d->id]))->assertForbidden();
        $this->actingAs($outro)->delete(route('personal.students.documents.destroy', [$s, $d->id]))->assertForbidden();
        $this->actingAs($outro)->get(route('personal.ai-assessment.documents', $s->id))->assertForbidden();
        $this->actingAs($s)->get(route('personal.students.documents.show', [$s, $d->id]))->assertForbidden();
        $this->assertDatabaseCount('student_documents', 1);
    }

    public function test_recusa_arquivo_que_nao_e_pdf_nem_foto(): void
    {
        [$p, $s] = $this->personalWithStudent();

        $this->actingAs($p)->post(route('personal.students.documents.store', $s), [
            'doc_file' => UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream'),
            'doc_kind' => 'exame', 'doc_title' => 'X',
        ])->assertSessionHasErrors('doc_file');
        $this->assertDatabaseCount('student_documents', 0);
    }

    public function test_lista_para_a_avaliacao_com_ia(): void
    {
        [$p, $s] = $this->personalWithStudent();
        $this->actingAs($p)->post(route('personal.students.documents.store', $s), [
            'doc_file' => UploadedFile::fake()->create('a.pdf', 50, 'application/pdf'), 'doc_kind' => 'indicacao', 'doc_title' => 'Liberação cardiologista',
        ]);

        $this->actingAs($p)->getJson(route('personal.ai-assessment.documents', $s->id))->assertOk()
            ->assertJsonPath('0.title', 'Liberação cardiologista')
            ->assertJsonPath('0.kind', 'Indicação / receita');
    }

    public function test_exame_enviado_na_avaliacao_fisica_vai_para_o_perfil(): void
    {
        [$p, $s] = $this->personalWithStudent();

        $this->actingAs($p)->postJson(route('personal.measurements.store', $s), [
            'date' => now()->toDateString(),
            'weight' => 80,
            'exam_files' => [UploadedFile::fake()->create('Hemograma.pdf', 100, 'application/pdf')],
        ])->assertOk();

        $d = StudentDocument::firstOrFail();
        $this->assertSame('Hemograma', $d->title);
        $this->assertSame($s->id, $d->student_id);
        Storage::disk('private')->assertExists($d->path);
    }
}
