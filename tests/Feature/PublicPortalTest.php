<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_public_routes_render_successfully(): void
    {
        $post = Post::published()->firstOrFail();

        $this->get('/')->assertOk();
        $this->get('/profil')->assertOk();
        $this->get('/pemerintahan')->assertOk();
        $this->get('/berita')->assertOk();
        $this->get('/berita/'.$post->slug)->assertOk();
        $this->get('/pengumuman')->assertOk();
        $this->get('/agenda')->assertOk();
        $this->get('/galeri')->assertOk();
        $this->get('/halaman/maklumat-pelayanan')->assertOk();
        $this->get('/login')->assertOk();
    }

    public function test_draft_posts_are_not_visible_on_public_portal(): void
    {
        $village = Village::firstOrFail();
        $author = User::firstOrFail();

        $draft = Post::create([
            'village_id' => $village->id,
            'author_id' => $author->id,
            'title' => 'Berita Draft Internal',
            'slug' => 'berita-draft-internal',
            'content' => 'Belum dipublikasikan.',
            'status' => 'draft',
        ]);

        $this->get('/')->assertOk()->assertDontSee($draft->title);
        $this->get('/berita/'.$draft->slug)->assertNotFound();
    }

    public function test_only_single_village_is_seeded(): void
    {
        $this->assertSame(1, Village::count());
        $this->assertDatabaseHas('villages', ['slug' => 'ciwuni']);
    }
}
