<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BumdesUnit;
use App\Models\Commodity;
use App\Models\Umkm;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class EconomyController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('economy.view') || $request->user()->isPlatformSuperAdmin(), 403);

        return Inertia::render('Admin/Economy/Index', [
            'umkms' => Umkm::latest()->paginate(15, ['*'], 'umkm_page'),
            'bumdesUnits' => BumdesUnit::latest()->get(),
            'commodities' => Commodity::orderByDesc('recorded_at')->orderBy('name')->get(),
        ]);
    }

    public function storeUmkm(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($request->user()->can('economy.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'owner_name' => ['nullable', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1500'],
            'featured_products' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'whatsapp' => ['nullable', 'string', 'max:32'],
            'operating_hours' => ['nullable', 'string', 'max:120'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_verified' => ['boolean'],
            'is_published' => ['boolean'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $path = null;
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store("villages/{$tenantContext->id()}/umkm", 'public');
        }
        unset($validated['photo']);

        $umkm = Umkm::create([
            'village_id' => $tenantContext->id(),
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
            'photo_path' => $path,
            ...$validated,
        ]);

        $this->auditLogger->log('umkm.created', 'Menambahkan UMKM: '.$umkm->name, $umkm);

        return back()->with('success', 'Data UMKM berhasil ditambahkan.');
    }

    public function destroyUmkm(Request $request, Umkm $umkm): RedirectResponse
    {
        abort_unless($request->user()->can('economy.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        if ($umkm->photo_path) {
            Storage::disk('public')->delete($umkm->photo_path);
        }
        $umkm->delete();

        return back()->with('success', 'Data UMKM berhasil dihapus.');
    }

    public function storeBumdes(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($request->user()->can('economy.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'sector' => ['required', 'string', 'max:100'],
            'manager_name' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1500'],
            'products_services' => ['nullable', 'string', 'max:1000'],
            'contact_phone' => ['nullable', 'string', 'max:32'],
            'report_summary' => ['nullable', 'string', 'max:1500'],
            'is_active' => ['boolean'],
            'is_published' => ['boolean'],
        ]);

        $unit = BumdesUnit::create([
            'village_id' => $tenantContext->id(),
            ...$validated,
        ]);

        $this->auditLogger->log('bumdes.created', 'Menambahkan unit BUMDes: '.$unit->name, $unit);

        return back()->with('success', 'Unit BUMDes berhasil ditambahkan.');
    }

    public function destroyBumdes(Request $request, BumdesUnit $bumdesUnit): RedirectResponse
    {
        abort_unless($request->user()->can('economy.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        $bumdesUnit->delete();

        return back()->with('success', 'Unit BUMDes berhasil dihapus.');
    }

    public function storeCommodity(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($request->user()->can('economy.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'unit' => ['required', 'string', 'max:40'],
            'price' => ['required', 'numeric', 'min:0'],
            'source' => ['nullable', 'string', 'max:120'],
            'recorded_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
            'is_published' => ['boolean'],
        ]);

        $commodity = Commodity::create([
            'village_id' => $tenantContext->id(),
            ...$validated,
        ]);

        $this->auditLogger->log('commodity.created', 'Menambahkan harga komoditas: '.$commodity->name, $commodity);

        return back()->with('success', 'Harga komoditas berhasil ditambahkan.');
    }

    public function destroyCommodity(Request $request, Commodity $commodity): RedirectResponse
    {
        abort_unless($request->user()->can('economy.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        $commodity->delete();

        return back()->with('success', 'Harga komoditas berhasil dihapus.');
    }
}
