<?php

namespace Tests\Feature;

use App\Models\FamilyCard;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\Resident;
use App\Models\ResidentMutation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PhaseTwoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_each_role_renders_its_own_dashboard_component(): void
    {
        $cases = [
            'kades@ciwuni.test' => 'Admin/Dashboards/ExecutiveDashboard',
            'sekdes@ciwuni.test' => 'Admin/Dashboards/SecretaryDashboard',
            'operator@ciwuni.test' => 'Admin/Dashboards/OperatorDashboard',
            'konten@ciwuni.test' => 'Admin/Dashboards/ContentDashboard',
            'kadus@ciwuni.test' => 'Admin/Dashboards/DusunDashboard',
            'kasi@ciwuni.test' => 'Admin/Dashboards/SectionDashboard',
            'ppid@ciwuni.test' => 'Admin/Dashboards/PpidDashboard',
            'bumdes@ciwuni.test' => 'Admin/Dashboards/BumdesDashboard',
        ];

        foreach ($cases as $email => $component) {
            $user = User::where('email', $email)->firstOrFail();

            $this->actingAs($user)
                ->get('/admin')
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component($component));
        }
    }

    public function test_resident_family_and_mutation_workflow(): void
    {
        $operator = User::where('email', 'operator@ciwuni.test')->firstOrFail();

        $this->actingAs($operator)->post('/admin/family-cards', [
            'kk_number' => '3302180101200001',
            'head_name' => 'Kepala Keluarga Uji',
            'status' => 'aktif',
        ])->assertRedirect();

        $kk = FamilyCard::where('kk_number', '3302180101200001')->firstOrFail();

        $this->actingAs($operator)->post('/admin/residents', [
            'nik' => '3302180101900001',
            'kk_number' => $kk->kk_number,
            'name' => 'Warga Uji Satu',
            'birth_place' => 'Cilacap',
            'birth_date' => '1990-01-01',
            'gender' => 'L',
            'status' => 'aktif',
        ])->assertRedirect();

        $resident = Resident::where('nik', '3302180101900001')->firstOrFail();
        $this->assertEquals($kk->id, $resident->family_card_id);

        $this->actingAs($operator)->post('/admin/mutations', [
            'resident_id' => $resident->id,
            'mutation_type' => 'pindah',
            'event_date' => now()->toDateString(),
            'resident_name_snapshot' => $resident->name,
        ])->assertRedirect();

        $mutation = ResidentMutation::where('resident_id', $resident->id)->firstOrFail();
        $this->actingAs($operator)->patch('/admin/mutations/'.$mutation->id.'/verify')->assertRedirect();

        $this->assertDatabaseHas('residents', ['id' => $resident->id, 'status' => 'pindah']);
        $this->actingAs($operator)->get('/admin/population/stats')->assertOk();
    }

    public function test_public_letter_submission_tracking_and_approval_flow(): void
    {
        $type = LetterType::firstOrFail();

        $this->get('/layanan-surat')->assertOk();

        $this->post('/layanan-surat', [
            'letter_type_id' => $type->id,
            'applicant_name' => 'Pemohon Uji',
            'applicant_nik' => '3302180202950002',
            'applicant_phone' => '081234567890',
            'applicant_address' => 'Dusun I RT 01 RW 01',
            'purpose' => 'Administrasi pendaftaran pendidikan',
        ])->assertRedirect();

        $letter = LetterRequest::firstOrFail();
        $this->assertStringStartsWith('SRT-', $letter->ticket_number);

        $this->get('/layanan-surat/lacak?tiket='.$letter->ticket_number)
            ->assertOk()
            ->assertSee($letter->ticket_number)
            ->assertDontSee('3302180202950002');

        $operator = User::where('email', 'operator@ciwuni.test')->firstOrFail();
        $this->actingAs($operator)
            ->patch('/admin/letters/'.$letter->id.'/status', [
                'status' => 'approved',
                'staff_notes' => 'Disetujui operator',
            ])
            ->assertForbidden();

        $kades = User::where('email', 'kades@ciwuni.test')->firstOrFail();
        $this->actingAs($kades)
            ->patch('/admin/letters/'.$letter->id.'/status', [
                'status' => 'approved',
                'staff_notes' => 'Disetujui kepala desa',
            ])
            ->assertRedirect();

        $letter->refresh();
        $this->assertNotNull($letter->letter_number);
        $this->assertDatabaseHas('letter_archives', ['letter_request_id' => $letter->id, 'letter_number' => $letter->letter_number]);

        $this->actingAs($kades)->get('/admin/letters/'.$letter->id.'/print')->assertOk();
    }

    public function test_content_admin_is_blocked_from_population_and_letters(): void
    {
        $konten = User::where('email', 'konten@ciwuni.test')->firstOrFail();

        $this->actingAs($konten)->get('/admin/residents')->assertForbidden();
        $this->actingAs($konten)->get('/admin/family-cards')->assertForbidden();
        $this->actingAs($konten)->get('/admin/mutations')->assertForbidden();
        $this->actingAs($konten)->get('/admin/letters')->assertForbidden();
    }
}
