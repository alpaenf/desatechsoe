<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Dusun;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_kades_can_create_update_and_delete_post_with_audit_log(): void
    {
        $kades = User::where('email', 'kades@ciwuni.test')->firstOrFail();

        $this->actingAs($kades)
            ->post('/admin/posts', [
                'title' => 'Pengumuman Musrenbang Desa',
                'content' => 'Jadwal musyawarah perencanaan pembangunan desa.',
                'status' => 'published',
                'is_featured' => true,
            ])
            ->assertRedirect('/admin/posts');

        $post = Post::withoutGlobalScope('village')
            ->where('slug', 'pengumuman-musrenbang-desa')
            ->firstOrFail();

        $this->assertEquals($kades->village_id, $post->village_id);
        $this->assertTrue(AuditLog::where('action', 'post.created')->where('auditable_id', $post->id)->exists());

        $this->actingAs($kades)
            ->put('/admin/posts/'.$post->id, [
                'title' => 'Pengumuman Musrenbang Desa Diperbarui',
                'content' => 'Konten baru musyawarah desa.',
                'status' => 'published',
                'is_featured' => false,
            ])
            ->assertRedirect('/admin/posts');

        $this->assertDatabaseHas('posts', ['id' => $post->id, 'title' => 'Pengumuman Musrenbang Desa Diperbarui']);

        $this->actingAs($kades)
            ->delete('/admin/posts/'.$post->id)
            ->assertRedirect();

        $this->assertSoftDeleted('posts', ['id' => $post->id]);
    }

    public function test_kades_can_manage_territory_and_settings(): void
    {
        $kades = User::where('email', 'kades@ciwuni.test')->firstOrFail();

        $this->actingAs($kades)
            ->post('/admin/wilayah/dusuns', [
                'name' => 'Dusun IV',
                'code' => 'DSN-04',
                'head_name' => 'Kadus Empat',
                'sort_order' => 4,
            ])
            ->assertRedirect();

        $dusun = Dusun::withoutGlobalScope('village')->where('code', 'DSN-04')->firstOrFail();

        $this->actingAs($kades)
            ->post('/admin/wilayah/dusuns/'.$dusun->id.'/rws', [
                'number' => '04',
                'head_name' => 'Ketua RW 04',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('rws', ['dusun_id' => $dusun->id, 'number' => '04', 'village_id' => $kades->village_id]);

        $this->actingAs($kades)
            ->post('/admin/settings', [
                'name' => 'Desa Ciwuni',
                'district' => 'Kesugihan Kidul',
                'regency' => 'Kabupaten Cilacap',
                'province' => 'Jawa Tengah',
                'tagline' => 'Transparan dan Melayani',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('villages', [
            'id' => $kades->village_id,
            'tagline' => 'Transparan dan Melayani',
        ]);
    }

    public function test_admin_dashboard_loads_for_authenticated_kades(): void
    {
        $kades = User::where('email', 'kades@ciwuni.test')->firstOrFail();

        $this->actingAs($kades)
            ->get('/admin')
            ->assertOk();
    }
}
