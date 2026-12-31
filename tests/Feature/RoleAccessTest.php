<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_is_redirected_to_login_from_admin(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/posts')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');
    }

    public function test_content_admin_cannot_access_users_or_settings(): void
    {
        $konten = User::where('email', 'konten@ciwuni.test')->firstOrFail();

        $this->actingAs($konten)->get('/admin')->assertOk();
        $this->actingAs($konten)->get('/admin/posts')->assertOk();
        $this->actingAs($konten)->get('/admin/users')->assertForbidden();
        $this->actingAs($konten)->get('/admin/settings')->assertForbidden();
    }

    public function test_system_admin_lands_directly_on_village_dashboard(): void
    {
        $admin = User::where('email', 'admin@desaone.test')->firstOrFail();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
        $this->actingAs($admin)->get('/admin/tenants')->assertNotFound();
    }
}
