<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Dusun;
use App\Models\Event;
use App\Models\FamilyCard;
use App\Models\Gallery;
use App\Models\Institution;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\Official;
use App\Models\Page;
use App\Models\Post;
use App\Models\Resident;
use App\Models\ResidentMutation;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\User;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, TenantContext $tenantContext): Response
    {
        $user = $request->user();
        $tenant = $tenantContext->village();

        abort_if(! $tenant, 404, 'Profil desa belum dikonfigurasi.');

        $primaryRole = $user->getRoleNames()->first() ?? 'pengunjung';

        $commonContent = [
            'posts_published' => Post::published()->count(),
            'posts_draft' => Post::where('status', 'draft')->count(),
            'announcements_active' => Announcement::published()->count(),
            'events_upcoming' => Event::whereIn('status', ['upcoming', 'ongoing'])->count(),
            'galleries' => Gallery::count(),
            'pages' => Page::count(),
        ];

        $populationStats = [
            'residents_active' => Resident::where('status', 'aktif')->count(),
            'residents_male' => Resident::where('status', 'aktif')->where('gender', 'L')->count(),
            'residents_female' => Resident::where('status', 'aktif')->where('gender', 'P')->count(),
            'family_cards' => FamilyCard::where('status', 'aktif')->count(),
            'mutations_pending' => ResidentMutation::where('verification_status', 'tercatat')->count(),
        ];

        $letterStats = [
            'submitted' => LetterRequest::where('status', 'submitted')->count(),
            'under_review' => LetterRequest::where('status', 'under_review')->count(),
            'need_revision' => LetterRequest::where('status', 'need_revision')->count(),
            'approved' => LetterRequest::where('status', 'approved')->count(),
            'completed' => LetterRequest::where('status', 'completed')->count(),
            'awaiting_kades' => LetterRequest::whereIn('status', ['submitted', 'under_review'])
                ->whereHas('letterType', fn ($q) => $q->where('requires_kades_approval', true))
                ->count(),
        ];

        $upcomingEvents = Event::whereIn('status', ['upcoming', 'ongoing'])
            ->orderBy('start_date')
            ->limit(5)
            ->get(['id', 'title', 'slug', 'start_date', 'start_time', 'location', 'status']);

        $recentPosts = Post::with('category:id,name')
            ->latest()
            ->limit(5)
            ->get(['id', 'title', 'slug', 'post_category_id', 'status', 'views_count', 'published_at', 'created_at']);

        $pendingLetters = LetterRequest::with('letterType:id,name')
            ->whereIn('status', ['submitted', 'under_review', 'need_revision'])
            ->latest()
            ->limit(6)
            ->get(['id', 'ticket_number', 'applicant_name', 'letter_type_id', 'status', 'purpose', 'created_at']);

        return match ($primaryRole) {
            'platform_super_admin', 'kepala_desa' => Inertia::render('Admin/Dashboards/ExecutiveDashboard', [
                'role' => $primaryRole,
                'stats' => [
                    ...$commonContent,
                    ...$populationStats,
                    'letters_pending' => $letterStats['submitted'] + $letterStats['under_review'],
                    'letters_awaiting_kades' => $letterStats['awaiting_kades'],
                    'letters_completed' => $letterStats['completed'],
                    'officials' => Official::where('is_active', true)->count(),
                    'institutions' => Institution::where('is_active', true)->count(),
                    'dusuns' => Dusun::count(),
                    'rws' => Rw::count(),
                    'rts' => Rt::count(),
                    'users' => User::count(),
                ],
                'chart' => $this->contentChartSeries(),
                'pendingLetters' => $pendingLetters,
                'upcomingEvents' => $upcomingEvents,
                'recentLogs' => AuditLog::where('village_id', $tenant->id)
                    ->with('user:id,name')
                    ->latest('created_at')
                    ->limit(6)
                    ->get(['id', 'user_id', 'action', 'description', 'created_at']),
            ]),

            'sekretaris_desa' => Inertia::render('Admin/Dashboards/SecretaryDashboard', [
                'stats' => [
                    ...$populationStats,
                    ...$letterStats,
                    'officials' => Official::where('is_active', true)->count(),
                    'institutions' => Institution::where('is_active', true)->count(),
                    'events_upcoming' => $commonContent['events_upcoming'],
                    'announcements_active' => $commonContent['announcements_active'],
                ],
                'pendingLetters' => $pendingLetters,
                'upcomingEvents' => $upcomingEvents,
                'recentLogs' => AuditLog::where('village_id', $tenant->id)
                    ->with('user:id,name')
                    ->latest('created_at')
                    ->limit(6)
                    ->get(['id', 'user_id', 'action', 'description', 'created_at']),
            ]),

            'operator_desa' => Inertia::render('Admin/Dashboards/OperatorDashboard', [
                'stats' => [
                    ...$populationStats,
                    ...$letterStats,
                    'letter_types' => LetterType::where('is_active', true)->count(),
                ],
                'pendingLetters' => $pendingLetters,
                'recentMutations' => ResidentMutation::latest('event_date')
                    ->limit(6)
                    ->get(['id', 'registration_number', 'mutation_type', 'resident_name_snapshot', 'event_date', 'verification_status']),
            ]),

            'admin_konten' => Inertia::render('Admin/Dashboards/ContentDashboard', [
                'stats' => $commonContent,
                'chart' => $this->contentChartSeries(),
                'draftPosts' => Post::with('category:id,name')
                    ->where('status', 'draft')
                    ->latest()
                    ->limit(6)
                    ->get(['id', 'title', 'post_category_id', 'created_at']),
                'topPosts' => Post::published()
                    ->orderByDesc('views_count')
                    ->limit(5)
                    ->get(['id', 'title', 'slug', 'views_count', 'published_at']),
            ]),

            'kepala_dusun' => Inertia::render('Admin/Dashboards/DusunDashboard', [
                'stats' => [
                    'dusuns' => Dusun::count(),
                    'rws' => Rw::count(),
                    'rts' => Rt::count(),
                    'residents_active' => $populationStats['residents_active'],
                    'events_upcoming' => $commonContent['events_upcoming'],
                    'announcements_active' => $commonContent['announcements_active'],
                ],
                'dusuns' => Dusun::withCount(['rws'])
                    ->orderBy('sort_order')
                    ->get(['id', 'name', 'head_name'])
                    ->map(fn (Dusun $d) => [
                        'id' => $d->id,
                        'name' => $d->name,
                        'head_name' => $d->head_name,
                        'rws_count' => $d->rws_count,
                        'residents_count' => Resident::where('status', 'aktif')->where('dusun_id', $d->id)->count(),
                    ]),
                'upcomingEvents' => $upcomingEvents,
                'announcements' => Announcement::published()
                    ->orderByDesc('is_pinned')
                    ->orderByDesc('published_at')
                    ->limit(5)
                    ->get(['id', 'title', 'slug', 'category', 'published_at']),
            ]),

            'kasi_kaur' => Inertia::render('Admin/Dashboards/SectionDashboard', [
                'stats' => [
                    'letters_submitted' => $letterStats['submitted'],
                    'letters_under_review' => $letterStats['under_review'],
                    'letters_completed' => $letterStats['completed'],
                    'events_upcoming' => $commonContent['events_upcoming'],
                    'posts_published' => $commonContent['posts_published'],
                    'announcements_active' => $commonContent['announcements_active'],
                ],
                'pendingLetters' => $pendingLetters,
                'upcomingEvents' => $upcomingEvents,
                'recentPosts' => $recentPosts,
            ]),

            'petugas_ppid' => Inertia::render('Admin/Dashboards/PpidDashboard', [
                'stats' => [
                    'announcements_active' => $commonContent['announcements_active'],
                    'pages_published' => Page::where('is_published', true)->count(),
                    'pages_draft' => Page::where('is_published', false)->count(),
                ],
                'announcements' => Announcement::latest('published_at')
                    ->limit(6)
                    ->get(['id', 'title', 'category', 'status', 'is_pinned', 'published_at']),
                'pages' => Page::orderBy('sort_order')
                    ->limit(8)
                    ->get(['id', 'title', 'slug', 'is_published', 'show_in_menu', 'updated_at']),
            ]),

            'admin_bumdes' => Inertia::render('Admin/Dashboards/BumdesDashboard', [
                'stats' => [
                    'my_posts' => Post::where('author_id', $user->id)->count(),
                    'posts_published' => $commonContent['posts_published'],
                    'posts_draft' => $commonContent['posts_draft'],
                ],
                'recentPosts' => Post::where('author_id', $user->id)
                    ->latest()
                    ->limit(6)
                    ->get(['id', 'title', 'status', 'created_at']),
            ]),

            default => Inertia::render('Admin/Dashboards/ExecutiveDashboard', [
                'role' => $primaryRole,
                'stats' => [
                    ...$commonContent,
                    ...$populationStats,
                    'letters_pending' => $letterStats['submitted'] + $letterStats['under_review'],
                    'letters_awaiting_kades' => $letterStats['awaiting_kades'],
                    'letters_completed' => $letterStats['completed'],
                    'officials' => Official::where('is_active', true)->count(),
                    'institutions' => Institution::where('is_active', true)->count(),
                    'dusuns' => Dusun::count(),
                    'rws' => Rw::count(),
                    'rts' => Rt::count(),
                    'users' => User::count(),
                ],
                'chart' => $this->contentChartSeries(),
                'pendingLetters' => [],
                'upcomingEvents' => $upcomingEvents,
                'recentLogs' => [],
            ]),
        };
    }

    /**
     * @return array{labels: array<int, string>, posts: array<int, int>, announcements: array<int, int>, events: array<int, int>}
     */
    private function contentChartSeries(): array
    {
        $months = collect(range(5, 0))->map(fn (int $offset) => Carbon::now()->subMonths($offset)->startOfMonth());
        $labels = [];
        $posts = [];
        $announcements = [];
        $events = [];

        foreach ($months as $month) {
            $start = $month->copy()->startOfMonth();
            $end = $month->copy()->endOfMonth();
            $labels[] = $month->translatedFormat('M Y');
            $posts[] = Post::whereBetween('created_at', [$start, $end])->count();
            $announcements[] = Announcement::whereBetween('created_at', [$start, $end])->count();
            $events[] = Event::whereBetween('created_at', [$start, $end])->count();
        }

        return compact('labels', 'posts', 'announcements', 'events');
    }
}
