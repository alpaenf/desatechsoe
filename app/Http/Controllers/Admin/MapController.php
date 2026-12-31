<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MapFeature;
use App\Models\MapLayer;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MapController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('maps.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $layers = MapLayer::orderBy('sort_order')->get();
        $features = MapFeature::with('layer:id,name,color')->latest()->paginate(20);

        return Inertia::render('Admin/Maps/Index', [
            'layers' => $layers,
            'features' => $features,
        ]);
    }

    public function storeLayer(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($request->user()->can('maps.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_public' => ['boolean'],
        ]);

        $slug = Str::slug($validated['name']).'-'.Str::lower(Str::random(3));
        $layer = MapLayer::create([
            'village_id' => $tenantContext->id(),
            'slug' => $slug,
            ...$validated,
            'is_active' => true,
        ]);

        $this->auditLogger->log('map_layer.created', 'Menambahkan layer peta: '.$layer->name, $layer);

        return back()->with('success', 'Layer peta berhasil ditambahkan.');
    }

    public function storeFeature(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($request->user()->can('maps.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'map_layer_id' => ['nullable', 'exists:map_layers,id'],
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
            'geometry_type' => ['required', Rule::in(['Point', 'LineString', 'Polygon'])],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'geojson_text' => ['nullable', 'string', 'max:20000'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_public' => ['boolean'],
        ]);

        $geojson = null;
        if (! empty($validated['geojson_text'])) {
            $decoded = json_decode($validated['geojson_text'], true);
            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                return back()->withErrors(['geojson_text' => 'Format GeoJSON tidak valid.']);
            }
            $geojson = $decoded;
        }
        unset($validated['geojson_text']);

        $feature = MapFeature::create([
            'village_id' => $tenantContext->id(),
            ...$validated,
            'geojson' => $geojson,
        ]);

        $this->auditLogger->log('map_feature.created', 'Menambahkan objek peta: '.$feature->name, $feature);

        return back()->with('success', 'Objek peta berhasil ditambahkan.');
    }

    public function destroyFeature(Request $request, MapFeature $feature): RedirectResponse
    {
        abort_unless($request->user()->can('maps.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        $name = $feature->name;
        $feature->delete();
        $this->auditLogger->log('map_feature.deleted', 'Menghapus objek peta: '.$name, $feature);

        return back()->with('success', 'Objek peta berhasil dihapus.');
    }
}
