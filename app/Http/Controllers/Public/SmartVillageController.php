<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\BumdesUnit;
use App\Models\Commodity;
use App\Models\DevelopmentProject;
use App\Models\JobVacancy;
use App\Models\MapFeature;
use App\Models\MapLayer;
use App\Models\SocialProgram;
use App\Models\TourismDestination;
use App\Models\Umkm;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SmartVillageController extends Controller
{
    public function map(): Response
    {
        $layers = MapLayer::where('is_public', true)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'color']);

        $features = MapFeature::where('is_public', true)
            ->with('layer:id,name,slug,color')
            ->get(['id', 'map_layer_id', 'name', 'category', 'description', 'geometry_type', 'geojson', 'latitude', 'longitude', 'address']);

        $projects = DevelopmentProject::where('is_published', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get(['id', 'title', 'sector', 'fiscal_year', 'progress_percent', 'status', 'location', 'latitude', 'longitude']);

        $umkms = Umkm::where('is_published', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get(['id', 'name', 'category', 'address', 'whatsapp', 'latitude', 'longitude']);

        $tourism = TourismDestination::where('is_published', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get(['id', 'name', 'category', 'location', 'ticket_price', 'latitude', 'longitude']);

        return Inertia::render('Public/SmartVillage/Map', [
            'layers' => $layers,
            'features' => $features,
            'projectPoints' => $projects,
            'umkmPoints' => $umkms,
            'tourismPoints' => $tourism,
        ]);
    }

    public function development(Request $request): Response
    {
        $year = trim((string) $request->query('tahun', ''));
        $status = trim((string) $request->query('status', ''));

        $projects = DevelopmentProject::with('dusun:id,name')
            ->where('is_published', true)
            ->when($year !== '', fn ($q) => $q->where('fiscal_year', (int) $year))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('fiscal_year')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $years = DevelopmentProject::where('is_published', true)
            ->select('fiscal_year')
            ->distinct()
            ->orderByDesc('fiscal_year')
            ->pluck('fiscal_year');

        $summary = [
            'total_projects' => DevelopmentProject::where('is_published', true)->count(),
            'total_budget' => (float) DevelopmentProject::where('is_published', true)->sum('budget_amount'),
            'completed' => DevelopmentProject::where('is_published', true)->where('status', 'completed')->count(),
            'avg_progress' => round((float) (DevelopmentProject::where('is_published', true)->avg('progress_percent') ?? 0)),
        ];

        return Inertia::render('Public/SmartVillage/Development', [
            'projects' => $projects,
            'years' => $years,
            'summary' => $summary,
            'filters' => [
                'tahun' => $year,
                'status' => $status,
            ],
        ]);
    }

    public function economy(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('kategori', ''));

        $umkms = Umkm::where('is_published', true)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('featured_products', 'like', "%{$search}%");
                });
            })
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->orderByDesc('is_verified')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $categories = Umkm::where('is_published', true)
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $bumdesUnits = BumdesUnit::where('is_published', true)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return Inertia::render('Public/SmartVillage/Economy', [
            'umkms' => $umkms,
            'categories' => $categories,
            'bumdesUnits' => $bumdesUnits,
            'filters' => [
                'q' => $search,
                'kategori' => $category,
            ],
        ]);
    }

    public function tourism(Request $request): Response
    {
        $category = trim((string) $request->query('kategori', ''));

        $destinations = TourismDestination::where('is_published', true)
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $categories = TourismDestination::where('is_published', true)
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return Inertia::render('Public/SmartVillage/Tourism', [
            'destinations' => $destinations,
            'categories' => $categories,
            'filters' => ['kategori' => $category],
        ]);
    }

    public function commodities(Request $request): Response
    {
        $category = trim((string) $request->query('kategori', ''));

        $commodities = Commodity::where('is_published', true)
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->orderByDesc('recorded_at')
            ->orderBy('name')
            ->get();

        $categories = Commodity::where('is_published', true)
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return Inertia::render('Public/SmartVillage/Commodities', [
            'commodities' => $commodities,
            'categories' => $categories,
            'filters' => ['kategori' => $category],
        ]);
    }

    public function jobs(Request $request): Response
    {
        $kind = trim((string) $request->query('jenis', ''));

        $items = JobVacancy::where('is_published', true)
            ->when($kind !== '', fn ($q) => $q->where('kind', $kind))
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Public/SmartVillage/Jobs', [
            'items' => $items,
            'filters' => ['jenis' => $kind],
        ]);
    }

    public function socialPrograms(Request $request): Response
    {
        $kind = trim((string) $request->query('jenis', ''));

        $programs = SocialProgram::where('is_published', true)
            ->when($kind !== '', fn ($q) => $q->where('kind', $kind))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Public/SmartVillage/SocialPrograms', [
            'programs' => $programs,
            'filters' => ['jenis' => $kind],
        ]);
    }
}
