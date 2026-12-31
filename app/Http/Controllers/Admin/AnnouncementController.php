<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Announcement::class);

        $search = trim((string) $request->query('q', ''));
        $announcements = Announcement::with('author:id,name')
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->orderByDesc('is_pinned')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Admin/Announcements/Index', [
            'announcements' => $announcements,
            'filters' => ['q' => $search],
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('create', Announcement::class);
        $villageId = $tenantContext->id();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', Rule::in(['pemerintahan', 'bantuan', 'pelayanan', 'kegiatan', 'darurat'])],
            'content' => ['required', 'string'],
            'is_pinned' => ['boolean'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'expires_at' => ['nullable', 'date'],
        ]);

        $announcement = Announcement::create([
            ...$validated,
            'slug' => $this->uniqueSlug($validated['title'], $villageId),
            'author_id' => $request->user()->id,
            'published_at' => $validated['status'] === 'published' ? now() : null,
        ]);

        $this->auditLogger->log(
            action: 'announcement.created',
            description: 'Membuat pengumuman: '.$announcement->title,
            auditable: $announcement,
            newValues: $validated,
        );

        return back()->with('success', 'Pengumuman berhasil ditambahkan.');
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->authorize('update', $announcement);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', Rule::in(['pemerintahan', 'bantuan', 'pelayanan', 'kegiatan', 'darurat'])],
            'content' => ['required', 'string'],
            'is_pinned' => ['boolean'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'expires_at' => ['nullable', 'date'],
        ]);

        $old = $announcement->only(['title', 'category', 'is_pinned', 'status', 'expires_at']);

        $announcement->update([
            ...$validated,
            'published_at' => $validated['status'] === 'published'
                ? ($announcement->published_at ?? now())
                : null,
        ]);

        $this->auditLogger->log(
            action: 'announcement.updated',
            description: 'Memperbarui pengumuman: '.$announcement->title,
            auditable: $announcement,
            oldValues: $old,
            newValues: $validated,
        );

        return back()->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $this->authorize('delete', $announcement);
        $title = $announcement->title;
        $announcement->delete();

        $this->auditLogger->log(
            action: 'announcement.deleted',
            description: 'Menghapus pengumuman: '.$title,
            auditable: $announcement,
            oldValues: ['title' => $title],
        );

        return back()->with('success', 'Pengumuman berhasil dihapus.');
    }

    private function uniqueSlug(string $title, int $villageId): string
    {
        $base = Str::slug($title) ?: 'pengumuman';
        $slug = $base;
        $counter = 2;

        while (Announcement::withoutGlobalScope('village')->withTrashed()->where('village_id', $villageId)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
