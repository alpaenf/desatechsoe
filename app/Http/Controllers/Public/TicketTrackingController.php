<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\InformationRequest;
use App\Models\LetterRequest;
use App\Models\TourismReservation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TicketTrackingController extends Controller
{
    public function index(Request $request): Response
    {
        $ticket = strtoupper(trim((string) $request->query('tiket', '')));
        $result = null;

        if ($ticket !== '') {
            if (str_starts_with($ticket, 'SRT-')) {
                $result = $this->findLetter($ticket);
            } elseif (str_starts_with($ticket, 'ADU-')) {
                $result = $this->findComplaint($ticket);
            } elseif (str_starts_with($ticket, 'PPID-')) {
                $result = $this->findPpid($ticket);
            } elseif (str_starts_with($ticket, 'RSV-')) {
                $result = $this->findReservation($ticket);
            } else {
                $result = $this->findLetter($ticket)
                    ?? $this->findComplaint($ticket)
                    ?? $this->findPpid($ticket)
                    ?? $this->findReservation($ticket);
            }
        }

        return Inertia::render('Public/Track', [
            'ticketQuery' => $ticket,
            'result' => $result,
        ]);
    }

    private function findLetter(string $ticket): ?array
    {
        $letter = LetterRequest::with([
            'letterType:id,name,estimated_days',
            'logs' => fn ($q) => $q->select(['id', 'letter_request_id', 'status', 'note', 'created_at'])->orderByDesc('created_at'),
        ])
            ->where('ticket_number', $ticket)
            ->first();

        if (! $letter) {
            return null;
        }

        return [
            'service' => 'letter',
            'service_label' => 'Layanan Surat',
            'ticket_number' => $letter->ticket_number,
            'title' => $letter->letterType?->name ?? 'Permohonan Surat',
            'status' => $letter->status,
            'summary' => $letter->purpose,
            'meta' => array_values(array_filter([
                $letter->letter_number ? 'Nomor Surat: '.$letter->letter_number : null,
                $letter->letterType?->estimated_days ? 'Estimasi SOP: '.$letter->letterType->estimated_days.' hari kerja' : null,
            ])),
            'response_title' => 'Catatan Petugas',
            'response_text' => $letter->staff_notes,
            'created_at' => $letter->created_at?->toISOString(),
            'updated_at' => $letter->completed_at?->toISOString() ?? $letter->updated_at?->toISOString(),
            'logs' => $letter->logs->map(fn ($log) => [
                'status' => $log->status,
                'notes' => $log->note,
                'created_at' => $log->created_at?->toISOString(),
            ])->values()->all(),
        ];
    }

    private function findComplaint(string $ticket): ?array
    {
        $item = Complaint::where('ticket_number', $ticket)->first();
        if (! $item) {
            return null;
        }

        return [
            'service' => 'complaint',
            'service_label' => $item->type === 'aspirasi' ? 'Aspirasi Warga' : 'Pengaduan Warga',
            'ticket_number' => $item->ticket_number,
            'title' => $item->title,
            'status' => $item->status,
            'summary' => 'Kategori: '.ucfirst($item->category),
            'meta' => array_values(array_filter([
                $item->location ? 'Lokasi: '.$item->location : null,
            ])),
            'response_title' => 'Tanggapan Pemerintah Desa',
            'response_text' => $item->admin_response,
            'created_at' => $item->created_at?->toISOString(),
            'updated_at' => $item->responded_at?->toISOString() ?? $item->updated_at?->toISOString(),
            'logs' => [],
        ];
    }

    private function findPpid(string $ticket): ?array
    {
        $item = InformationRequest::where('ticket_number', $ticket)->first();
        if (! $item) {
            return null;
        }

        return [
            'service' => 'ppid',
            'service_label' => 'Permohonan PPID',
            'ticket_number' => $item->ticket_number,
            'title' => $item->information_needed,
            'status' => $item->status,
            'summary' => $item->purpose,
            'meta' => [],
            'response_title' => 'Tanggapan PPID',
            'response_text' => $item->response_text,
            'created_at' => $item->created_at?->toISOString(),
            'updated_at' => $item->responded_at?->toISOString() ?? $item->updated_at?->toISOString(),
            'logs' => [],
        ];
    }

    private function findReservation(string $ticket): ?array
    {
        $item = TourismReservation::with('destination:id,name')
            ->where('reservation_code', $ticket)
            ->first();

        if (! $item) {
            return null;
        }

        return [
            'service' => 'reservation',
            'service_label' => 'Reservasi Wisata',
            'ticket_number' => $item->reservation_code,
            'title' => $item->destination?->name ?? 'Kunjungan Wisata',
            'status' => $item->status,
            'summary' => 'Tanggal kunjungan: '.$item->visit_date?->format('Y-m-d').' ('.$item->visitor_count.' pengunjung)',
            'meta' => [
                'Konfirmasi dan pembayaran dilakukan langsung bersama pengelola wisata.',
            ],
            'response_title' => 'Catatan Pengelola',
            'response_text' => $item->admin_notes,
            'created_at' => $item->created_at?->toISOString(),
            'updated_at' => $item->updated_at?->toISOString(),
            'logs' => [],
        ];
    }
}
