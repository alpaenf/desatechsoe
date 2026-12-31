<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(): Response
    {
        $this->authorize('viewAny', Page::class);

        $pages = Page::orderBy('sort_order')->orderBy('title')->paginate(15);

        return Inertia::render('Admin/Pages/Index', [
            'pages' => $pages,
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('create', Page::class);
        $villageId = $tenantContext->id();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200'],
            'content' => ['required', 'string'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'is_published' => ['boolean'],
            'show_in_menu' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $page = Page::create([
            ...$validated,
            'slug' => $this->uniqueSlug(($validated['slug'] ?? null) ?: $validated['title'], $villageId),
        ]);

        $this->auditLogger->log(
            action: 'page.created',
            description: 'Membuat halaman statis: '.$page->title,
            auditable: $page,
        );

        return back()->with('success', 'Halaman statis berhasil dibuat.');
    }

    public function update(Request $request, Page $page, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('update', $page);
        $villageId = $tenantContext->id();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200'],
            'content' => ['required', 'string'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'is_published' => ['boolean'],
            'show_in_menu' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $page->update([
            ...$validated,
            'slug' => $this->uniqueSlug(($validated['slug'] ?? null) ?: $validated['title'], $villageId, $page->id),
        ]);

        $this->auditLogger->log(
            action: 'page.updated',
            description: 'Memperbarui halaman statis: '.$page->title,
            auditable: $page,
        );

        return back()->with('success', 'Halaman statis berhasil diperbarui.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        $this->authorize('delete', $page);
        $title = $page->title;
        $page->delete();

        $this->auditLogger->log(
            action: 'page.deleted',
            description: 'Menghapus halaman statis: '.$title,
            auditable: $page,
        );

        return back()->with('success', 'Halaman statis berhasil dihapus.');
    }

    private function uniqueSlug(string $source, int $villageId, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'halaman';
        $slug = $base;
        $counter = 2;

        while (
            Page::withoutGlobalScope('village')
                ->withTrashed()
                ->where('village_id', $villageId)
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
