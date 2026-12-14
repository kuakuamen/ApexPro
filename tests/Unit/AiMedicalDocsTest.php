<?php

namespace Tests\Unit;

use App\Services\AiAnalysisService;
use App\Services\ExerciseCatalogService;
use Gemini\Data\Blob;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** A IA recebe os exames escolhidos: texto explicando cada um + o arquivo (PDF/foto), com limite de quantidade. */
class AiMedicalDocsTest extends TestCase
{
    private function priv(string $method, array $studentData)
    {
        $svc = new AiAnalysisService(app(ExerciseCatalogService::class));
        $m = new \ReflectionMethod($svc, $method);

        return $m->invoke($svc, $studentData);
    }

    public function test_monta_texto_e_anexos_dos_exames(): void
    {
        Storage::fake('private');
        Storage::disk('private')->put('student-documents/1/2/a.pdf', '%PDF-1.4 teste');
        Storage::disk('private')->put('student-documents/1/2/b.jpg', 'jpg');
        $data = ['medical_documents' => [
            ['path' => 'student-documents/1/2/a.pdf', 'mime' => 'application/pdf', 'title' => 'Laudo joelho', 'kind' => 'Laudo médico', 'date' => '10/12/2026', 'notes' => 'evitar impacto'],
            ['path' => 'student-documents/1/2/b.jpg', 'mime' => 'image/jpeg', 'title' => 'Hemograma', 'kind' => 'Exame', 'date' => null, 'notes' => null],
            ['path' => 'student-documents/1/2/sumiu.pdf', 'mime' => 'application/pdf', 'title' => 'Sumiu', 'kind' => 'Exame'],
        ]];

        $text = $this->priv('medicalDocsBlock', $data);
        $this->assertStringContainsString('Laudo médico "Laudo joelho" de 10/12/2026', $text);
        $this->assertStringContainsString('evitar impacto', $text);
        $this->assertStringContainsString('Hemograma', $text);
        $this->assertStringNotContainsString('Sumiu', $text);
        $this->assertStringContainsString('respeitar as restrições do médico', $text);
        $this->assertStringContainsString('medical_restrictions', $text);
        $this->assertStringContainsString('RESTRIÇÃO MÉDICA:', $text);

        $parts = $this->priv('medicalDocParts', $data);
        $this->assertCount(2, $parts);
        $this->assertContainsOnlyInstancesOf(Blob::class, $parts);
    }

    public function test_sem_exames_nao_muda_nada(): void
    {
        $this->assertSame('', $this->priv('medicalDocsBlock', []));
        $this->assertSame([], $this->priv('medicalDocParts', []));
    }
}
