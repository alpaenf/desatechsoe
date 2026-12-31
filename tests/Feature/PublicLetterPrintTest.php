<?php

namespace Tests\Feature;

use App\Models\LetterArchive;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicLetterPrintTest extends TestCase
{
    use RefreshDatabase;

    private Village $village;

    private LetterType $letterType;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed(DatabaseSeeder::class);
        $this->village = Village::firstOrFail();

        $sigPath = "private/villages/{$this->village->id}/signatures/ttd.png";
        Storage::disk('local')->put($sigPath, 'fake-png-content');

        $this->letterType = LetterType::create([
            'village_id' => $this->village->id,
            'name' => 'Surat Keterangan Domisili',
            'slug' => 'keterangan-domisili',
            'category' => 'keterangan',
            'code' => '470',
            'template_body' => '<p>Menerangkan bahwa <strong>{{nama}}</strong> benar berdomisili di {{nama_desa}}.</p>',
            'is_html' => true,
            'signer_title' => 'Kepala Desa Ciwuni',
            'signer_name' => 'Kepala Desa Uji',
            'signature_image_path' => $sigPath,
            'estimated_days' => 1,
            'is_active' => true,
        ]);
    }

    private function createLetter(string $status, string $ticket = 'SRT-20261230-0099'): LetterRequest
    {
        return LetterRequest::create([
            'village_id' => $this->village->id,
            'letter_type_id' => $this->letterType->id,
            'ticket_number' => $ticket,
            'applicant_name' => 'Warga Penguji',
            'applicant_nik' => '3301011505900042',
            'applicant_phone' => '081234567890',
            'applicant_address' => 'Dusun Krajan RT 01/01',
            'purpose' => 'Administrasi bank',
            'status' => $status,
            'letter_number' => in_array($status, ['approved', 'completed'], true) ? '470/001/XII/2026' : null,
            'verification_code' => in_array($status, ['approved', 'completed'], true) ? 'ABCD1234EFGH' : null,
        ]);
    }

    public function test_track_page_hides_last_four_nik_digits_and_does_not_leak_code(): void
    {
        $this->createLetter('completed');

        $this->get('/layanan-surat/lacak?tiket=SRT-20261230-0099')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Letters/Track')
                ->where('result.masked_nik', '3301************')
                ->where('isPrintUnlocked', false)
            );
    }

    public function test_unapproved_letter_cannot_be_verified_or_printed(): void
    {
        $this->createLetter('submitted');

        $this->post('/layanan-surat/lacak/verifikasi', [
            'ticket_number' => 'SRT-20261230-0099',
            'nik_last4' => '0042',
        ])->assertSessionHasErrors('nik_last4');

        $this->get('/layanan-surat/surat/SRT-20261230-0099')
            ->assertRedirect('/layanan-surat/lacak?tiket=SRT-20261230-0099');
    }

    public function test_wrong_nik_last4_is_rejected(): void
    {
        $this->createLetter('completed');

        $this->post('/layanan-surat/lacak/verifikasi', [
            'ticket_number' => 'SRT-20261230-0099',
            'nik_last4' => '9999',
        ])->assertSessionHasErrors('nik_last4');

        $this->get('/layanan-surat/surat/SRT-20261230-0099')
            ->assertRedirect('/layanan-surat/lacak?tiket=SRT-20261230-0099');
    }

    public function test_verified_citizen_can_open_print_view_and_signed_signature(): void
    {
        $letter = $this->createLetter('completed');
        LetterArchive::create([
            'village_id' => $this->village->id,
            'letter_request_id' => $letter->id,
            'letter_type_id' => $this->letterType->id,
            'letter_number' => '470/001/XII/2026',
            'recipient_name' => $letter->applicant_name,
            'subject' => 'Surat Keterangan Domisili',
            'rendered_content' => '<p>Menerangkan <strong>Warga Penguji</strong></p><script>alert(1)</script>',
            'issued_date' => now()->toDateString(),
            'signed_by_name' => 'Kepala Desa Uji',
            'verification_code' => 'ABCD1234EFGH',
        ]);

        $this->post('/layanan-surat/lacak/verifikasi', [
            'ticket_number' => $letter->ticket_number,
            'nik_last4' => '0042',
        ])->assertRedirect('/layanan-surat/surat/SRT-20261230-0099');

        $signatureUrl = null;
        $this->get('/layanan-surat/surat/SRT-20261230-0099')
            ->assertOk()
            ->assertInertia(function (Assert $page) use (&$signatureUrl) {
                $page->component('Public/Letters/Print')
                    ->where('letter.ticket_number', 'SRT-20261230-0099')
                    ->where('content', '<p>Menerangkan <strong>Warga Penguji</strong></p>alert(1)');

                $props = $page->toArray()['props'];
                $signatureUrl = $props['letter']['letter_type']['signature_url'];
                $this->assertNotNull($signatureUrl);
                $this->assertStringContainsString('/layanan-surat/surat/SRT-20261230-0099/tanda-tangan', $signatureUrl);
                $this->assertStringNotContainsString('/admin/', $signatureUrl);
            });

        $this->get($signatureUrl)->assertOk();

        // Unsigned request is rejected even with verified session
        $this->get('/layanan-surat/surat/SRT-20261230-0099/tanda-tangan')->assertForbidden();

        // Valid signed URL without session is rejected
        $otherSigned = URL::temporarySignedRoute('letters.public.signature', now()->addMinutes(5), ['ticket' => $letter->ticket_number]);
        $this->flushSession();
        $this->get($otherSigned)->assertForbidden();
    }
}
