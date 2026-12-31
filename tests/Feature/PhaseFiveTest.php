<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\HealthMeasurement;
use App\Models\LibraryBook;
use App\Models\LibraryLoan;
use App\Models\NotificationTemplate;
use App\Models\PosyanduActivity;
use App\Models\TourismDestination;
use App\Models\TourismReservation;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PhaseFiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_health_page_never_exposes_private_measurements(): void
    {
        $kades = User::where('email', 'kades@ciwuni.test')->firstOrFail();

        $this->actingAs($kades)->post('/admin/health/activities', [
            'title' => 'Posyandu Balita Melati',
            'activity_date' => now()->addDays(3)->toDateString(),
            'is_published' => true,
        ])->assertRedirect();

        $this->actingAs($kades)->post('/admin/health/measurements', [
            'subject_code' => 'PSY-PRIV-001',
            'subject_name' => 'Rahasia Medis Internal',
            'weight_kg' => 11.2,
            'height_cm' => 84.5,
            'measured_at' => now()->toDateString(),
        ])->assertRedirect();

        $this->get('/kesehatan')
            ->assertOk()
            ->assertSee('Posyandu Balita Melati')
            ->assertDontSee('PSY-PRIV-001')
            ->assertDontSee('Rahasia Medis Internal');

        $konten = User::where('email', 'konten@ciwuni.test')->firstOrFail();
        $this->actingAs($konten)->get('/admin/health')->assertForbidden();
        $this->actingAs($konten)->get('/admin/notifications')->assertForbidden();
        $this->actingAs($konten)->get('/admin/analytics')->assertForbidden();

        $this->assertDatabaseHas('health_measurements', ['subject_code' => 'PSY-PRIV-001']);
    }

    public function test_library_book_loan_and_return_sync_stock(): void
    {
        $operator = User::where('email', 'operator@ciwuni.test')->firstOrFail();

        $this->actingAs($operator)->post('/admin/library/books', [
            'title' => 'Panduan Pertanian Organik',
            'category' => 'Pertanian',
            'stock_total' => 2,
            'is_published' => true,
        ])->assertRedirect();

        $book = LibraryBook::firstOrFail();
        $this->assertEquals(2, $book->stock_available);

        $this->get('/perpustakaan?q=Organik')
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->has('books.data', 1));

        $this->actingAs($operator)->post('/admin/library/loans', [
            'library_book_id' => $book->id,
            'borrower_name' => 'Peminjam Warga',
            'borrowed_at' => now()->toDateString(),
        ])->assertRedirect();

        $this->assertEquals(1, $book->fresh()->stock_available);

        $loan = LibraryLoan::firstOrFail();
        $this->actingAs($operator)->patch("/admin/library/loans/{$loan->id}/return")->assertRedirect();

        $this->assertEquals(2, $book->fresh()->stock_available);
        $this->assertEquals('returned', $loan->fresh()->status);
    }

    public function test_tourism_reservation_creates_notification_and_updates_status(): void
    {
        $village = Village::firstOrFail();
        $dest = TourismDestination::create([
            'village_id' => $village->id,
            'name' => 'Curug Ciwuni',
            'slug' => 'curug-ciwuni',
            'category' => 'Alam',
            'is_published' => true,
        ]);

        $this->post("/wisata/{$dest->id}/reservasi", [
            'visitor_name' => 'Rombongan Wisatawan',
            'visitor_phone' => '081233334444',
            'visit_date' => now()->addDays(2)->toDateString(),
            'visitor_count' => 10,
        ])->assertRedirect();

        $res = TourismReservation::firstOrFail();
        $this->assertStringStartsWith('RSV-', $res->reservation_code);
        $this->assertEquals(1, AppNotification::where('is_read', false)->count());

        $sekdes = User::where('email', 'sekdes@ciwuni.test')->firstOrFail();
        $this->actingAs($sekdes)->patch("/admin/tourism/reservations/{$res->id}", [
            'status' => 'confirmed',
        ])->assertRedirect();
        $this->assertEquals('confirmed', $res->fresh()->status);

        $this->actingAs($sekdes)->get('/admin/notifications')->assertOk();
        $this->actingAs($sekdes)->patch('/admin/notifications/read-all')->assertRedirect();
        $this->assertEquals(0, AppNotification::where('is_read', false)->count());

        $tpl = NotificationTemplate::firstOrFail();
        $this->actingAs($sekdes)->put("/admin/notifications/templates/{$tpl->id}", [
            'body' => 'Pesan diperbarui untuk tiket {ticket}',
            'is_active' => true,
        ])->assertRedirect();

        $this->actingAs($sekdes)->get('/admin/analytics')
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p
                ->component('Admin/Analytics/Index')
                ->where('modules.tourism_reservations', 1)
            );
    }
}
