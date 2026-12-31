<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\LibraryBook;
use App\Models\PosyanduActivity;
use App\Models\TourismDestination;
use App\Models\TourismReservation;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CommunityServicesController extends Controller
{
    public function health(): Response
    {
        $activities = PosyanduActivity::where('is_published', true)
            ->orderByDesc('activity_date')
            ->get(['id', 'title', 'location', 'activity_date', 'activity_time', 'target_group', 'description']);

        return Inertia::render('Public/Community/Health', [
            'activities' => $activities,
        ]);
    }

    public function library(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('kategori', ''));

        $books = LibraryBook::where('is_published', true)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%");
                });
            })
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->orderBy('title')
            ->paginate(12)
            ->withQueryString();

        $categories = LibraryBook::where('is_published', true)
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return Inertia::render('Public/Community/Library', [
            'books' => $books,
            'categories' => $categories,
            'filters' => [
                'q' => $search,
                'kategori' => $category,
            ],
        ]);
    }

    public function storeReservation(Request $request, TourismDestination $destination, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($destination->is_published, 404);
        $villageId = $tenantContext->id();

        $validated = $request->validate([
            'visitor_name' => ['required', 'string', 'max:150'],
            'visitor_phone' => ['required', 'string', 'max:32'],
            'visit_date' => ['required', 'date', 'after_or_equal:today'],
            'visitor_count' => ['required', 'integer', 'min:1', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $prefix = 'RSV-'.now()->format('Ymd').'-';
        $count = TourismReservation::withoutGlobalScope('village')
            ->where('village_id', $villageId)
            ->where('reservation_code', 'like', $prefix.'%')
            ->count();
        $code = $prefix.str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);

        TourismReservation::create([
            'village_id' => $villageId,
            'tourism_destination_id' => $destination->id,
            'reservation_code' => $code,
            ...$validated,
            'status' => 'pending',
        ]);

        AppNotification::create([
            'village_id' => $villageId,
            'category' => 'wisata',
            'title' => "Reservasi wisata baru ({$code})",
            'message' => "{$validated['visitor_name']} mengajukan kunjungan ke {$destination->name} pada {$validated['visit_date']}.",
            'link_url' => '/admin/tourism',
        ]);

        return back()->with('success', "Permintaan reservasi terkirim dengan kode {$code}. Konfirmasi dan pembayaran dilakukan langsung bersama pengelola wisata.");
    }
}
