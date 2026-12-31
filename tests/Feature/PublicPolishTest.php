<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicPolishTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_sitemap_xml_returns_valid_public_urls(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));
        $response->assertSee('<urlset', false);
        $response->assertSee('/layanan-surat', false);
        $response->assertSee('/berita/pembukaan-portal-resmi-ciwuni', false);
    }

    public function test_unknown_route_renders_indonesian_inertia_error_page(): void
    {
        $this->get('/halaman-yang-tidak-ada-xyz')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', 404)
            );
    }

    public function test_demo_accounts_visibility_respects_config_flag(): void
    {
        config(['app.show_demo_accounts' => true]);

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->has('demoAccounts', 9)
            );
    }
}
