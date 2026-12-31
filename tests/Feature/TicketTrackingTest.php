<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\InformationRequest;
use App\Models\LetterRequest;
use App\Models\LetterRequestLog;
use App\Models\LetterType;
use App\Models\TourismDestination;
use App\Models\TourismReservation;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TicketTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_unified_tracker_finds_all_four_ticket_types_without_leaking_pii(): void
    {
        $village = Village::firstOrFail();
        $type = LetterType::firstOrFail();

        $letter = LetterRequest::create([
            'village_id' => $village->id,
            'letter_type_id' => $type->id,
            'ticket_number' => 'SRT-20261230-0001',
            'applicant_name' => 'Pemohon Surat',
            'applicant_nik' => '3302180101909999',
            'applicant_phone' => '081122334455',
            'purpose' => 'Keperluan administrasi',
            'status' => 'under_review',
        ]);

        LetterRequestLog::create([
            'village_id' => $village->id,
            'letter_request_id' => $letter->id,
            'status' => 'under_review',
            'note' => 'Berkas sedang diverifikasi petugas.',
        ]);

        $complaint = Complaint::create([
            'village_id' => $village->id,
            'ticket_number' => 'ADU-20261230-0001',
            'type' => 'pengaduan',
            'category' => 'infrastruktur',
            'title' => 'Saluran air tersumbat',
            'description' => 'Perlu pembersihan.',
            'is_anonymous' => false,
            'reporter_name' => 'Pelapor Privat',
            'reporter_phone' => '089911223344',
            'status' => 'in_progress',
        ]);

        $ppid = InformationRequest::create([
            'village_id' => $village->id,
            'ticket_number' => 'PPID-20261230-0001',
            'requester_name' => 'Pemohon PPID',
            'requester_phone' => '085566778899',
            'information_needed' => 'Dokumen rencana kerja',
            'purpose' => 'Pemantauan warga',
            'status' => 'answered',
            'response_text' => 'Tersedia di sekretariat.',
        ]);

        $dest = TourismDestination::create([
            'village_id' => $village->id,
            'name' => 'Taman Desa',
            'slug' => 'taman-desa',
            'category' => 'Alam',
            'is_published' => true,
        ]);

        $rsv = TourismReservation::create([
            'village_id' => $village->id,
            'tourism_destination_id' => $dest->id,
            'reservation_code' => 'RSV-20261230-0001',
            'visitor_name' => 'Pengunjung Wisata',
            'visitor_phone' => '087788990011',
            'visit_date' => now()->addDays(5)->toDateString(),
            'visitor_count' => 8,
            'status' => 'confirmed',
        ]);

        $this->get('/lacak')->assertOk();

        $this->get('/lacak?tiket='.$letter->ticket_number)
            ->assertOk()
            ->assertDontSee('3302180101909999')
            ->assertDontSee('081122334455')
            ->assertInertia(fn (Assert $p) => $p
                ->component('Public/Track')
                ->where('result.service', 'letter')
                ->where('result.status', 'under_review')
                ->where('result.logs.0.status', 'under_review')
                ->where('result.logs.0.notes', 'Berkas sedang diverifikasi petugas.')
            );

        $this->get('/lacak?tiket='.$complaint->ticket_number)
            ->assertOk()
            ->assertDontSee('089911223344')
            ->assertInertia(fn (Assert $p) => $p->where('result.service', 'complaint'));

        $this->get('/lacak?tiket='.$ppid->ticket_number)
            ->assertOk()
            ->assertDontSee('085566778899')
            ->assertInertia(fn (Assert $p) => $p->where('result.service', 'ppid')->where('result.response_text', 'Tersedia di sekretariat.'));

        $this->get('/lacak?tiket='.$rsv->reservation_code)
            ->assertOk()
            ->assertDontSee('087788990011')
            ->assertInertia(fn (Assert $p) => $p->where('result.service', 'reservation')->where('result.status', 'confirmed'));

        $this->get('/lacak?tiket=SRT-TIDAK-ADA')
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('result', null));
    }
}
