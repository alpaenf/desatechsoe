<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    public function index(Request $request): Response
    {
        $category = trim((string) $request->query('kategori', ''));
        $search = trim((string) $request->query('q', ''));

        $announcements = Announcement::published()
            ->with('author:id,name')
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('content', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Public/Announcements/Index', [
            'announcements' => $announcements,
            'filters' => [
                'kategori' => $category,
                'q' => $search,
            ],
        ]);
    }

    public function show(string $slug): Response
    {
        $announcement = Announcement::published()
            ->with('author:id,name')
            ->where('slug', $slug)
            ->firstOrFail();

        return Inertia::render('Public/Announcements/Show', [
            'announcement' => $announcement,
        ]);
    }
}
