<?php

namespace Tests\Feature;

use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\User;
use App\Models\Village;
use App\Services\LetterService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LetterTemplateEditorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_rich_letter_template_sanitizes_html_stores_private_signature_and_auto_replaces_name(): void
    {
        Storage::fake('local');

        $kades = User::where('email', 'kades@ciwuni.test')->firstOrFail();
        $konten = User::where('email', 'konten@ciwuni.test')->firstOrFail();

        $this->actingAs($kades)->post('/admin/letter-types', [
            'name' => 'Surat Keterangan Word Test',
            'category' => 'keterangan',
            'code' => '470',
            'number_format' => '{code}/{seq}/{month_roman}/{year}',
            'template_body' => '<p>Menerangkan bahwa <b>{{nama}}</b> ({{nik}})</p><script>alert(1)</script>',
            'signer_title' => 'Kepala Desa Ciwuni',
            'signer_name' => 'Pejabat Resmi Uji',
            'is_html' => true,
            'estimated_days' => 2,
            'requires_kades_approval' => true,
            'is_active' => true,
            'signature_image' => UploadedFile::fake()->image('ttd.png'),
        ])->assertRedirect();

        $type = LetterType::where('name', 'Surat Keterangan Word Test')->firstOrFail();
        $this->assertTrue($type->is_html);
        $this->assertStringNotContainsString('<script>', $type->template_body);
        $this->assertStringContainsString('<b>{{nama}}</b>', $type->template_body);
        $this->assertNotNull($type->signature_image_path);
        Storage::disk('local')->assertExists($type->signature_image_path);

        $this->actingAs($konten)->get("/admin/letter-types/{$type->id}/signature")->assertForbidden();
        $this->actingAs($kades)->get("/admin/letter-types/{$type->id}/signature")->assertOk();

        $village = Village::firstOrFail();
        $req = LetterRequest::create([
            'village_id' => $village->id,
            'letter_type_id' => $type->id,
            'ticket_number' => 'SRT-20261230-9999',
            'applicant_name' => 'Warga <b>Uji</b>',
            'applicant_nik' => '3301010101900001',
            'purpose' => 'Administrasi',
            'status' => 'submitted',
        ]);

        $rendered = app(LetterService::class)->renderTemplate($type, $req, $village);
        $this->assertStringContainsString('Warga &lt;b&gt;Uji&lt;/b&gt;', $rendered);
        $this->assertStringNotContainsString('{{nama}}', $rendered);
    }
}
