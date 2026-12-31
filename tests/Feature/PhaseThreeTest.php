<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\FinanceItem;
use App\Models\FinanceYear;
use App\Models\GuestbookEntry;
use App\Models\InformationRequest;
use App\Models\LegalDocument;
use App\Models\PublicInformation;
use App\Models\Survey;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PhaseThreeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_phase_three_pages_return_ok(): void
    {
        foreach (['/transparansi', '/ppid', '/jdih', '/pengaduan', '/survei', '/buku-tamu'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_finance_year_and_item_publish_to_public_page(): void
    {
        $sekdes = User::where('email', 'sekdes@ciwuni.test')->firstOrFail();

        $this->actingAs($sekdes)->post('/admin/finance/years', [
            'year' => 2026,
            'title' => 'APBDes 2026',
            'data_source' => 'Dokumen Perdes APBDes',
            'is_published' => true,
            'is_verified' => true,
        ])->assertRedirect();

        $year = FinanceYear::where('year', 2026)->firstOrFail();

        $this->actingAs($sekdes)->post("/admin/finance/years/{$year->id}/items", [
            'type' => 'pendapatan',
            'category' => 'Dana Desa',
            'name' => 'Transfer Dana Desa',
            'budget_amount' => 100000000,
            'realization_amount' => 75000000,
        ])->assertRedirect();

        $item = FinanceItem::firstOrFail();
        $this->actingAs($sekdes)->put("/admin/finance/items/{$item->id}", [
            'type' => 'pendapatan',
            'category' => 'Dana Desa',
            'name' => 'Transfer Dana Desa Tahap I',
            'budget_amount' => 100000000,
            'realization_amount' => 80000000,
        ])->assertRedirect();

        $this->get('/transparansi?tahun=2026')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Transparency/Finance')
                ->where('summary.pendapatan_budget', 100000000)
                ->where('summary.pendapatan_realization', 80000000)
            );
    }

    public function test_ppid_info_request_tracking_and_response(): void
    {
        $ppid = User::where('email', 'ppid@ciwuni.test')->firstOrFail();

        $this->actingAs($ppid)->post('/admin/ppid/info', [
            'title' => 'Profil Anggaran Desa',
            'classification' => 'berkala',
            'year' => 2026,
            'is_published' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('public_information', ['title' => 'Profil Anggaran Desa']);

        $this->post('/ppid/permohonan', [
            'requester_name' => 'Pemohon Informasi',
            'requester_phone' => '081200001111',
            'information_needed' => 'Rincian kegiatan tahun 2026',
            'purpose' => 'Pemantauan warga',
        ])->assertRedirect();

        $req = InformationRequest::firstOrFail();
        $this->assertStringStartsWith('PPID-', $req->ticket_number);

        $this->actingAs($ppid)->patch("/admin/ppid/requests/{$req->id}", [
            'status' => 'answered',
            'response_text' => 'Dokumen tersedia di sekretariat.',
        ])->assertRedirect();

        $this->get('/ppid?tiket='.$req->ticket_number)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Transparency/Ppid')
                ->where('tracked.status', 'answered')
                ->where('tracked.response_text', 'Dokumen tersedia di sekretariat.')
            );

        $info = PublicInformation::firstOrFail();
        $this->actingAs($ppid)->delete("/admin/ppid/info/{$info->id}")->assertRedirect();
    }

    public function test_jdih_create_filter_and_delete(): void
    {
        $sekdes = User::where('email', 'sekdes@ciwuni.test')->firstOrFail();

        $this->actingAs($sekdes)->post('/admin/legal-documents', [
            'type' => 'perdes',
            'number' => '01',
            'year' => 2026,
            'title' => 'Peraturan Desa tentang Ketertiban Umum',
            'status' => 'berlaku',
            'is_published' => true,
        ])->assertRedirect();

        $this->get('/jdih?jenis=perdes&tahun=2026')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Transparency/Jdih')
                ->has('documents.data', 1)
            );

        $doc = LegalDocument::firstOrFail();
        $this->actingAs($sekdes)->delete("/admin/legal-documents/{$doc->id}")->assertRedirect();
    }

    public function test_complaint_anonymous_submission_attachment_and_response(): void
    {
        Storage::fake('local');

        $this->post('/pengaduan', [
            'type' => 'pengaduan',
            'category' => 'infrastruktur',
            'title' => 'Lampu jalan mati di gang timur',
            'description' => 'Dua titik lampu jalan belum menyala sejak minggu lalu.',
            'is_anonymous' => true,
            'reporter_phone' => '089988887777',
            'attachment' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect();

        $complaint = Complaint::firstOrFail();
        $this->assertTrue($complaint->is_anonymous);
        $this->assertNull($complaint->reporter_phone);
        $this->assertStringStartsWith('ADU-', $complaint->ticket_number);
        Storage::disk('local')->assertExists($complaint->attachment_path);

        $this->get('/pengaduan?tiket='.$complaint->ticket_number)
            ->assertOk()
            ->assertDontSee('089988887777')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Participation/Complaints')
                ->where('tracked.ticket_number', $complaint->ticket_number)
            );

        $kades = User::where('email', 'kades@ciwuni.test')->firstOrFail();
        $this->actingAs($kades)->get("/admin/complaints/{$complaint->id}/attachment")->assertOk();

        $this->actingAs($kades)->patch("/admin/complaints/{$complaint->id}", [
            'status' => 'resolved',
            'admin_response' => 'Petugas sudah mengganti lampu jalan.',
        ])->assertRedirect();

        $this->assertDatabaseHas('complaints', ['id' => $complaint->id, 'status' => 'resolved']);
    }

    public function test_survey_and_guestbook_workflows(): void
    {
        $survey = Survey::firstOrFail();

        $this->post("/survei/{$survey->id}", [
            'respondent_name' => 'Warga Responden',
            'rating' => 5,
            'service_aspect' => 'Kecepatan Proses',
            'comment' => 'Pelayanan cepat dan tertib.',
        ])->assertRedirect();

        $sekdes = User::where('email', 'sekdes@ciwuni.test')->firstOrFail();
        $this->actingAs($sekdes)->get('/admin/surveys')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Surveys/Index')
                ->where('surveys.0.responses_count', 1)
            );

        $this->actingAs($sekdes)->patch("/admin/surveys/{$survey->id}/toggle")->assertRedirect();
        $this->assertFalse($survey->fresh()->is_active);

        $this->post('/buku-tamu', [
            'name' => 'Tamu Instansi',
            'institution' => 'Kecamatan',
            'purpose' => 'Koordinasi kegiatan',
            'visit_target' => 'Sekretaris Desa',
            'visit_date' => now()->toDateString(),
        ])->assertRedirect();

        $entry = GuestbookEntry::firstOrFail();
        $this->actingAs($sekdes)->get('/admin/guestbook?q=Koordinasi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Guestbook/Index')
                ->has('entries.data', 1)
            );

        $this->actingAs($sekdes)->delete("/admin/guestbook/{$entry->id}")->assertRedirect();
    }

    public function test_content_admin_is_blocked_from_phase_three_admin_modules(): void
    {
        $konten = User::where('email', 'konten@ciwuni.test')->firstOrFail();

        foreach ([
            '/admin/finance',
            '/admin/ppid',
            '/admin/legal-documents',
            '/admin/complaints',
            '/admin/surveys',
            '/admin/guestbook',
        ] as $url) {
            $this->actingAs($konten)->get($url)->assertForbidden();
        }
    }
}
