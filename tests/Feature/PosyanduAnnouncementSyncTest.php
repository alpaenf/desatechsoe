<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\PosyanduActivity;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosyanduAnnouncementSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_creating_published_posyandu_activity_creates_and_deletes_linked_announcement(): void
    {
        $admin = User::where('email', 'admin@desaone.test')->firstOrFail();

        $this->actingAs($admin)->post('/admin/health/activities', [
            'title' => 'Posyandu Melati RW 02',
            'location' => 'Balai Dusun Krajan',
            'activity_date' => now()->addDays(3)->toDateString(),
            'activity_time' => '08.00 - 11.00 WIB',
            'target_group' => 'Balita & Ibu Hamil',
            'is_published' => true,
            'publish_announcement' => true,
        ])->assertRedirect();

        $activity = PosyanduActivity::where('title', 'Posyandu Melati RW 02')->firstOrFail();
        $announcement = Announcement::where('slug', 'posyandu-'.$activity->id)->first();

        $this->assertNotNull($announcement);
        $this->assertSame('kegiatan', $announcement->category);
        $this->assertSame('published', $announcement->status);
        $this->assertStringContainsString('Balai Dusun Krajan', $announcement->content);

        $this->actingAs($admin)->put("/admin/health/activities/{$activity->id}", [
            'title' => 'Posyandu Melati RW 02 (Revisi)',
            'location' => 'Aula Balai Desa Ciwuni',
            'activity_date' => now()->addDays(4)->toDateString(),
            'activity_time' => '09.00 - 11.30 WIB',
            'target_group' => 'Balita & Ibu Hamil',
            'is_published' => true,
            'publish_announcement' => true,
        ])->assertRedirect();

        $announcement->refresh();
        $this->assertSame('Jadwal Posyandu: Posyandu Melati RW 02 (Revisi)', $announcement->title);
        $this->assertStringContainsString('Aula Balai Desa Ciwuni', $announcement->content);

        $this->actingAs($admin)->delete("/admin/health/activities/{$activity->id}")->assertRedirect();

        $this->assertSoftDeleted('announcements', ['id' => $announcement->id]);
    }
}
