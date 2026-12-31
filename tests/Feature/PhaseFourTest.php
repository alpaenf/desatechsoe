<?php

namespace Tests\Feature;

use App\Models\Commodity;
use App\Models\DevelopmentProject;
use App\Models\JobVacancy;
use App\Models\MapFeature;
use App\Models\SocialProgram;
use App\Models\TourismDestination;
use App\Models\Umkm;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PhaseFourTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_smart_village_pages_return_ok(): void
    {
        foreach (['/peta', '/pembangunan', '/ekonomi', '/wisata', '/komoditas', '/lowongan', '/program-sosial'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_development_and_map_feature_workflows(): void
    {
        $sekdes = User::where('email', 'sekdes@ciwuni.test')->firstOrFail();

        $this->actingAs($sekdes)->post('/admin/development', [
            'plan_type' => 'fisik',
            'title' => 'Perbaikan Jalan Lingkungan',
            'sector' => 'Infrastruktur',
            'fiscal_year' => 2026,
            'budget_amount' => 150000000,
            'progress_percent' => 60,
            'status' => 'ongoing',
            'latitude' => -7.6035,
            'longitude' => 109.0795,
            'is_published' => true,
        ])->assertRedirect();

        $this->get('/pembangunan?tahun=2026')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/SmartVillage/Development')
                ->has('projects.data', 1)
            );

        $project = DevelopmentProject::firstOrFail();
        $this->actingAs($sekdes)->post('/admin/maps/features', [
            'name' => 'Balai Desa',
            'category' => 'fasilitas_umum',
            'geometry_type' => 'Point',
            'latitude' => -7.3901,
            'longitude' => 109.1401,
            'is_public' => true,
        ])->assertRedirect();

        $this->get('/peta')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/SmartVillage/Map')
                ->has('projectPoints', 1)
                ->has('features', 1)
            );

        $feature = MapFeature::firstOrFail();
        $this->actingAs($sekdes)->delete("/admin/maps/features/{$feature->id}")->assertRedirect();
        $this->actingAs($sekdes)->delete("/admin/development/{$project->id}")->assertRedirect();
    }

    public function test_economy_bumdes_and_commodity_workflows(): void
    {
        $bumdes = User::where('email', 'bumdes@ciwuni.test')->firstOrFail();

        $this->actingAs($bumdes)->post('/admin/economy/umkms', [
            'name' => 'Usaha Olahan Pangan',
            'category' => 'Kuliner',
            'featured_products' => 'Keripik singkong',
            'is_verified' => true,
            'is_published' => true,
        ])->assertRedirect();

        $this->actingAs($bumdes)->post('/admin/economy/bumdes', [
            'name' => 'Unit Air Bersih Desa',
            'sector' => 'Layanan Dasar',
            'is_active' => true,
            'is_published' => true,
        ])->assertRedirect();

        $this->actingAs($bumdes)->post('/admin/economy/commodities', [
            'name' => 'Beras Medium',
            'category' => 'pertanian',
            'unit' => 'kg',
            'price' => 14000,
            'recorded_at' => now()->toDateString(),
            'is_published' => true,
        ])->assertRedirect();

        $this->get('/ekonomi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/SmartVillage/Economy')
                ->has('umkms.data', 1)
                ->has('bumdesUnits', 1)
            );

        $this->get('/komoditas')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/SmartVillage/Commodities')
                ->has('commodities', 1)
            );

        $umkm = Umkm::firstOrFail();
        $commodity = Commodity::firstOrFail();
        $this->actingAs($bumdes)->delete("/admin/economy/umkms/{$umkm->id}")->assertRedirect();
        $this->actingAs($bumdes)->delete("/admin/economy/commodities/{$commodity->id}")->assertRedirect();
    }

    public function test_tourism_jobs_and_social_programs_workflows(): void
    {
        $kades = User::where('email', 'kades@ciwuni.test')->firstOrFail();

        $this->actingAs($kades)->post('/admin/tourism', [
            'name' => 'Wisata Alam Bukit',
            'category' => 'Alam',
            'ticket_price' => 'Rp 5.000',
            'is_published' => true,
        ])->assertRedirect();

        $this->actingAs($kades)->post('/admin/jobs', [
            'kind' => 'pelatihan',
            'title' => 'Pelatihan Pengemasan Produk UMKM',
            'organizer' => 'Pemerintah Desa',
            'status' => 'open',
            'is_published' => true,
        ])->assertRedirect();

        $this->actingAs($kades)->post('/admin/social-programs', [
            'kind' => 'csr',
            'title' => 'Penghijauan Lingkungan Dusun',
            'status' => 'ongoing',
            'is_published' => true,
        ])->assertRedirect();

        $this->get('/wisata')->assertOk()->assertInertia(fn (Assert $p) => $p->has('destinations.data', 1));
        $this->get('/lowongan?jenis=pelatihan')->assertOk()->assertInertia(fn (Assert $p) => $p->has('items.data', 1));
        $this->get('/program-sosial?jenis=csr')->assertOk()->assertInertia(fn (Assert $p) => $p->has('programs.data', 1));

        $this->actingAs($kades)->delete('/admin/tourism/'.TourismDestination::firstOrFail()->id)->assertRedirect();
        $this->actingAs($kades)->delete('/admin/jobs/'.JobVacancy::firstOrFail()->id)->assertRedirect();
        $this->actingAs($kades)->delete('/admin/social-programs/'.SocialProgram::firstOrFail()->id)->assertRedirect();
    }

    public function test_role_restrictions_on_smart_village_admin_routes(): void
    {
        $konten = User::where('email', 'konten@ciwuni.test')->firstOrFail();
        $this->actingAs($konten)->get('/admin/development')->assertForbidden();
        $this->actingAs($konten)->get('/admin/maps')->assertForbidden();
        $this->actingAs($konten)->get('/admin/economy')->assertForbidden();
        $this->actingAs($konten)->get('/admin/jobs')->assertForbidden();
        $this->actingAs($konten)->get('/admin/social-programs')->assertForbidden();
        $this->actingAs($konten)->get('/admin/tourism')->assertOk();
    }
}
