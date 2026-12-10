<?php

namespace Tests\Feature;

use App\Models\BodyMeasurement;
use App\Models\ProfessionalStudent;
use App\Models\ProfessionalSubscription;
use App\Models\User;
use App\Models\WorkoutDay;
use App\Models\WorkoutPlan;
use App\Support\AssessmentResult;
use App\Support\BrandLogo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Logotipo do personal: sobe no perfil e aparece no topo dos PDFs (treino, avaliação, evolução, dieta). */
class BrandLogoTest extends TestCase
{
    use RefreshDatabase;

    private User $p;
    private User $s;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        Storage::fake('private');
        $this->p = User::factory()->create(['role' => 'personal', 'name' => 'Eduardo Luiz', 'is_active' => true, 'max_students' => 0]);
        ProfessionalSubscription::create(['user_id' => $this->p->id, 'plan_id' => 'plan_mensal', 'plan_name' => 'Mensal', 'max_students' => 0,
            'price' => 97, 'status' => 'active', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonth()]);
        $this->s = User::factory()->create(['role' => 'aluno', 'name' => 'Ana Souza', 'gender' => 'Feminino', 'is_active' => true]);
        ProfessionalStudent::create(['professional_id' => $this->p->id, 'student_id' => $this->s->id, 'type' => 'personal']);
    }

    private function logoFile(int $w = 800, int $h = 300): UploadedFile
    {
        $im = imagecreatetruecolor($w, $h);
        imagesavealpha($im, true);
        imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
        imagefilledrectangle($im, 50, 50, 300, 200, imagecolorallocate($im, 220, 30, 90));
        $tmp = tempnam(sys_get_temp_dir(), 'logo') . '.png';
        imagepng($im, $tmp);
        imagedestroy($im);

        return new UploadedFile($tmp, 'minha-logo.png', 'image/png', null, true);
    }

    private function profileData(array $extra = []): array
    {
        return array_merge(['name' => $this->p->name, 'email' => $this->p->email], $extra);
    }

    public function test_perfil_tem_o_campo_e_salva_troca_e_remove_a_logo(): void
    {
        $this->actingAs($this->p)->get(route('personal.profile'))->assertOk()
            ->assertSee('Sua logotipo')
            ->assertSee('name="brand_logo"', false)
            ->assertSee('Assim fica o topo do PDF');

        $this->actingAs($this->p)->put(route('personal.profile.update'), $this->profileData(['brand_logo' => $this->logoFile()]))
            ->assertRedirect(route('personal.profile'))->assertSessionHasNoErrors();
        $first = $this->p->fresh()->brand_logo_path;
        $this->assertNotNull($first);
        Storage::disk('public')->assertExists($first);

        // trocar apaga a antiga
        $this->actingAs($this->p)->put(route('personal.profile.update'), $this->profileData(['brand_logo' => $this->logoFile()]));
        $second = $this->p->fresh()->brand_logo_path;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);

        $this->actingAs($this->p)->get(route('personal.profile'))->assertSee('Remover logotipo');

        $this->actingAs($this->p)->put(route('personal.profile.update'), $this->profileData(['remove_brand_logo' => 1]));
        $this->assertNull($this->p->fresh()->brand_logo_path);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_so_aceita_imagem(): void
    {
        $pdf = UploadedFile::fake()->create('logo.pdf', 100, 'application/pdf');
        $this->actingAs($this->p)->put(route('personal.profile.update'), $this->profileData(['brand_logo' => $pdf]))
            ->assertSessionHasErrors('brand_logo');
        $this->assertNull($this->p->fresh()->brand_logo_path);
    }

    public function test_logo_entra_reduzida_e_proporcional_no_pdf(): void
    {
        $this->assertNull(BrandLogo::forPdf($this->p));

        $this->p->update(['brand_logo_path' => $this->logoFile(1600, 400)->store('brand-logos', 'public')]);
        $logo = BrandLogo::forPdf($this->p);

        $this->assertStringStartsWith('data:image/png;base64,', $logo['src']);
        $this->assertSame(150, $logo['w']);   // 4:1 cabe na caixa 150 × 40 pela largura
        $this->assertSame(38, $logo['h']);
        $size = getimagesizefromstring(base64_decode(substr($logo['src'], strlen('data:image/png;base64,'))));
        $this->assertLessThanOrEqual(480, $size[0]); // não embute a imagem gigante
    }

    public function test_pdfs_usam_a_logo_do_personal_e_sem_logo_mostram_apexpro(): void
    {
        $m = BodyMeasurement::create(['student_id' => $this->s->id, 'professional_id' => $this->p->id, 'date' => now()->toDateString(), 'weight' => 68, 'height' => 165, 'body_fat' => 28]);
        $render = fn () => view('personal.measurements.result-pdf', ['r' => AssessmentResult::build($m, $this->p->id), 'professional' => $this->p->fresh(), 'generatedAt' => now()])->render();

        $html = $render();
        $this->assertStringContainsString('Apex<span>Pro</span>', $html);
        $this->assertStringNotContainsString('data:image/png;base64,', $html);

        $this->p->update(['brand_logo_path' => $this->logoFile()->store('brand-logos', 'public')]);
        $html = $render();
        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringContainsString('alt="Eduardo Luiz"', $html);

        // todos os PDFs entregues ao aluno usam a logo
        foreach (['workouts/pdf', 'personal/measurements/result-pdf', 'personal/evolution/pdf'] as $v) {
            $this->assertStringContainsString("@include('pdf._brand'", file_get_contents(resource_path("views/$v.blade.php")), $v);
        }
        $this->assertStringContainsString("@include('pdf._brand', ['owner' => \$diet->nutritionist])", file_get_contents(resource_path('views/diets/pdf.blade.php')));

        // e os PDFs continuam saindo com a logo
        $plan = WorkoutPlan::create(['student_id' => $this->s->id, 'personal_id' => $this->p->id, 'name' => 'Treino A', 'is_active' => true]);
        WorkoutDay::create(['workout_plan_id' => $plan->id, 'name' => 'A', 'order' => 1]);
        $this->actingAs($this->p)->get(route('workouts.pdf', $plan))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->p)->get(route('personal.measurements.result-pdf', $m))->assertOk();
        $this->actingAs($this->p)->get(route('personal.evolution.export-pdf', $this->s))->assertOk();
    }
}
