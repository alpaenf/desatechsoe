<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\DevelopmentProject;
use App\Models\Dusun;
use App\Models\Event;
use App\Models\FinanceYear;
use App\Models\Gallery;
use App\Models\Institution;
use App\Models\JobVacancy;
use App\Models\LegalDocument;
use App\Models\LibraryBook;
use App\Models\Official;
use App\Models\Page;
use App\Models\Post;
use App\Models\PosyanduActivity;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\SocialProgram;
use App\Models\TourismDestination;
use App\Models\Umkm;
use App\Support\TenantContext;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(TenantContext $tenantContext): Response
    {
        $village = $tenantContext->village();
        abort_if(! $village, 404, 'Belum ada desa aktif yang terdaftar.');

        $featuredPost = Post::published()
            ->with(['category:id,name,slug', 'author:id,name'])
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->first();

        $latestPosts = Post::published()
            ->with(['category:id,name,slug'])
            ->when($featuredPost, fn ($q) => $q->where('id', '!=', $featuredPost->id))
            ->orderByDesc('published_at')
            ->limit(4)
            ->get();

        $announcements = Announcement::published()
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->limit(4)
            ->get();

        $upcomingEvents = Event::whereIn('status', ['upcoming', 'ongoing'])
            ->orderBy('start_date')
            ->limit(4)
            ->get();

        $officials = Official::where('is_active', true)
            ->orderBy('sort_order')
            ->limit(4)
            ->get();

        $galleries = Gallery::where('is_published', true)
            ->withCount('items')
            ->latest()
            ->limit(4)
            ->get();

        $stats = [
            'dusuns' => Dusun::count(),
            'rws' => Rw::count(),
            'rts' => Rt::count(),
            'officials' => Official::where('is_active', true)->count(),
            'institutions' => Institution::where('is_active', true)->count(),
            'posts' => Post::published()->count(),
        ];

        $latestFinanceYear = FinanceYear::where('is_published', true)
            ->with('items')
            ->orderByDesc('year')
            ->first();

        $financeSummary = null;
        if ($latestFinanceYear) {
            $pendapatanBudget = 0.0;
            $pendapatanReal = 0.0;
            $belanjaBudget = 0.0;
            $belanjaReal = 0.0;

            foreach ($latestFinanceYear->items as $item) {
                if ($item->type === 'pendapatan') {
                    $pendapatanBudget += (float) $item->budget_amount;
                    $pendapatanReal += (float) $item->realization_amount;
                } elseif ($item->type === 'belanja') {
                    $belanjaBudget += (float) $item->budget_amount;
                    $belanjaReal += (float) $item->realization_amount;
                }
            }

            $financeSummary = [
                'year' => $latestFinanceYear->year,
                'data_source' => $latestFinanceYear->data_source,
                'is_verified' => (bool) $latestFinanceYear->is_verified,
                'pendapatan_budget' => $pendapatanBudget,
                'pendapatan_realization' => $pendapatanReal,
                'belanja_budget' => $belanjaBudget,
                'belanja_realization' => $belanjaReal,
            ];
        }

        $recentProjects = DevelopmentProject::where('is_published', true)
            ->orderByDesc('fiscal_year')
            ->latest()
            ->limit(3)
            ->get(['id', 'title', 'sector', 'fiscal_year', 'progress_percent', 'status', 'budget_amount']);

        $umkms = Umkm::where('is_published', true)
            ->orderByDesc('is_verified')
            ->latest()
            ->limit(4)
            ->get(['id', 'name', 'category', 'featured_products', 'photo_path', 'is_verified']);

        $tourism = TourismDestination::where('is_published', true)
            ->latest()
            ->limit(3)
            ->get(['id', 'name', 'category', 'location', 'ticket_price', 'photo_path']);

        $posyanduActivities = PosyanduActivity::where('is_published', true)
            ->orderByDesc('activity_date')
            ->limit(3)
            ->get(['id', 'title', 'activity_date', 'activity_time', 'location']);

        $portalCounts = [
            'open_jobs' => JobVacancy::where('is_published', true)->where('status', 'open')->count(),
            'library_books' => LibraryBook::where('is_published', true)->count(),
            'social_programs' => SocialProgram::where('is_published', true)->count(),
            'legal_docs' => LegalDocument::where('is_published', true)->count(),
        ];

        return Inertia::render('Public/Home', [
            'village' => $village->only([
                'id', 'name', 'slug', 'code', 'district', 'regency', 'province',
                'tagline', 'address', 'phone', 'whatsapp_number', 'email',
                'service_hours', 'welcome_title', 'welcome_message',
                'village_head_name', 'village_head_photo_url', 'banner_url',
                'office_lat', 'office_lng', 'website_title', 'meta_description',
            ]),
            'featuredPost' => $featuredPost,
            'latestPosts' => $latestPosts,
            'announcements' => $announcements,
            'upcomingEvents' => $upcomingEvents,
            'officials' => $officials,
            'galleries' => $galleries,
            'stats' => $stats,
            'financeSummary' => $financeSummary,
            'recentProjects' => $recentProjects,
            'umkms' => $umkms,
            'tourism' => $tourism,
            'posyanduActivities' => $posyanduActivities,
            'portalCounts' => $portalCounts,
        ]);
    }

    public function profile(TenantContext $tenantContext): Response
    {
        $village = $tenantContext->village();
        abort_if(! $village, 404);

        $dusuns = Dusun::with(['rws' => fn ($q) => $q->orderBy('number')->with(['rts' => fn ($rt) => $rt->orderBy('number')])])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('Public/Profile', [
            'village' => $village,
            'dusuns' => $dusuns,
            'counts' => [
                'dusuns' => $dusuns->count(),
                'rws' => Rw::count(),
                'rts' => Rt::count(),
            ],
        ]);
    }

    public function government(TenantContext $tenantContext): Response
    {
        $village = $tenantContext->village();
        abort_if(! $village, 404);

        $officials = Official::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $institutions = Institution::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('Public/Government', [
            'officials' => $officials,
            'institutions' => $institutions,
        ]);
    }

    public function page(string $slug, TenantContext $tenantContext): Response
    {
        $village = $tenantContext->village();
        abort_if(! $village, 404);

        $page = Page::where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        return Inertia::render('Public/Page', [
            'page' => $page,
        ]);
    }
}
