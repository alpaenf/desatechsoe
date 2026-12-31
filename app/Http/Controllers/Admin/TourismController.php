<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TourismDestination;
use App\Models\TourismReservation;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TourismController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('tourism.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        return Inertia::render('Admin/Tourism/Index', [
            'destinations' => TourismDestination::latest()->paginate(15),
            'reservations' => TourismReservation::with('destination:id,name')->latest()->paginate(15, ['*'], 'res_page'),
        ]);
    }

    public function updateReservation(Request $request, TourismReservation $reservation): RedirectResponse
    {
        abort_unless($request->user()->can('tourism.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['pending', 'confirmed', 'cancelled', 'completed'])],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $reservation->update($validated);
        $this->auditLogger->log('tourism_reservation.updated', "Memperbarui reservasi {$reservation->reservation_code} ke {$validated['status']}", $reservation);

        return back()->with('success', 'Status reservasi wisata diperbarui.');
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($request->user()->can('tourism.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
            'location' => ['nullable', 'string', 'max:255'],
            'operating_hours' => ['nullable', 'string', 'max:120'],
            'ticket_price' => ['nullable', 'string', 'max:100'],
            'facilities' => ['nullable', 'string', 'max:1000'],
            'contact_info' => ['nullable', 'string', 'max:120'],
            'manager_name' => ['nullable', 'string', 'max:150'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_published' => ['boolean'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $path = null;
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store("villages/{$tenantContext->id()}/tourism", 'public');
        }
        unset($validated['photo']);

        $dest = TourismDestination::create([
            'village_id' => $tenantContext->id(),
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
            'photo_path' => $path,
            ...$validated,
        ]);

        $this->auditLogger->log('tourism.created', 'Menambahkan destinasi wisata: '.$dest->name, $dest);

        return back()->with('success', 'Destinasi wisata berhasil ditambahkan.');
    }

    public function destroy(Request $request, TourismDestination $tourism): RedirectResponse
    {
        abort_unless($request->user()->can('tourism.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        if ($tourism->photo_path) {
            Storage::disk('public')->delete($tourism->photo_path);
        }
        $tourism->delete();

        return back()->with('success', 'Destinasi wisata berhasil dihapus.');
    }
}
