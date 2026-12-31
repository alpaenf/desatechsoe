<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(): Response
    {
        $this->authorize('viewAny', Gallery::class);

        $galleries = Gallery::withCount('items')
            ->latest()
            ->paginate(12);

        return Inertia::render('Admin/Galleries/Index', [
            'galleries' => $galleries,
        ]);
    }

    public function show(Gallery $gallery): Response
    {
        $this->authorize('view', $gallery);
        $gallery->load('items');

        return Inertia::render('Admin/Galleries/Show', [
            'gallery' => $gallery,
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('create', Gallery::class);
        $villageId = $tenantContext->id();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', Rule::in(['kegiatan', 'pembangunan', 'wisata', 'pemerintahan'])],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_published' => ['boolean'],
            'cover' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
        ]);

        if ($request->hasFile('cover')) {
            $validated['cover_path'] = $request->file('cover')->store("villages/{$villageId}/galleries", 'public');
        }
        unset($validated['cover']);

        $gallery = Gallery::create([
            ...$validated,
            'slug' => $this->uniqueSlug($validated['title'], $villageId),
        ]);

        $this->auditLogger->log(
            action: 'gallery.created',
            description: 'Membuat album galeri: '.$gallery->title,
            auditable: $gallery,
        );

        return back()->with('success', 'Album galeri berhasil dibuat.');
    }

    public function update(Request $request, Gallery $gallery, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('update', $gallery);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', Rule::in(['kegiatan', 'pembangunan', 'wisata', 'pemerintahan'])],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_published' => ['boolean'],
            'cover' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
        ]);

        if ($request->hasFile('cover')) {
            if ($gallery->cover_path) {
                Storage::disk('public')->delete($gallery->cover_path);
            }
            $validated['cover_path'] = $request->file('cover')->store("villages/{$tenantContext->id()}/galleries", 'public');
        }
        unset($validated['cover']);

        $gallery->update($validated);

        $this->auditLogger->log(
            action: 'gallery.updated',
            description: 'Memperbarui album galeri: '.$gallery->title,
            auditable: $gallery,
        );

        return back()->with('success', 'Album galeri berhasil diperbarui.');
    }

    public function destroy(Gallery $gallery): RedirectResponse
    {
        $this->authorize('delete', $gallery);
        $title = $gallery->title;
        $gallery->delete();

        $this->auditLogger->log(
            action: 'gallery.deleted',
            description: 'Menghapus album galeri: '.$title,
            auditable: $gallery,
        );

        return redirect()->route('admin.galleries.index')->with('success', 'Album galeri berhasil dihapus.');
    }

    public function storeItem(Request $request, Gallery $gallery): RedirectResponse
    {
        $this->authorize('update', $gallery);

        $validated = $request->validate([
            'media_type' => ['required', Rule::in(['photo', 'video'])],
            'file' => ['required_if:media_type,photo', 'nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'video_url' => ['required_if:media_type,video', 'nullable', 'url', 'max:255'],
            'caption' => ['nullable', 'string', 'max:255'],
        ]);

        $filePath = null;
        if ($validated['media_type'] === 'photo' && $request->hasFile('file')) {
            $filePath = $request->file('file')->store("villages/{$gallery->village_id}/galleries/{$gallery->id}", 'public');

            if (! $gallery->cover_path) {
                $gallery->update(['cover_path' => $filePath]);
            }
        }

        $item = GalleryItem::create([
            'village_id' => $gallery->village_id,
            'gallery_id' => $gallery->id,
            'media_type' => $validated['media_type'],
            'file_path' => $filePath,
            'video_url' => $validated['video_url'] ?? null,
            'caption' => $validated['caption'] ?? null,
            'sort_order' => $gallery->items()->count() + 1,
        ]);

        $this->auditLogger->log(
            action: 'gallery_item.added',
            description: 'Menambahkan media ke album '.$gallery->title,
            auditable: $item,
        );

        return back()->with('success', 'Media berhasil ditambahkan ke album.');
    }

    public function destroyItem(Gallery $gallery, GalleryItem $item): RedirectResponse
    {
        $this->authorize('update', $gallery);
        abort_if($item->gallery_id !== $gallery->id, 404);

        if ($item->file_path) {
            Storage::disk('public')->delete($item->file_path);
        }
        $item->delete();

        $this->auditLogger->log(
            action: 'gallery_item.deleted',
            description: 'Menghapus media dari album '.$gallery->title,
            auditable: $gallery,
        );

        return back()->with('success', 'Media berhasil dihapus.');
    }

    private function uniqueSlug(string $title, int $villageId): string
    {
        $base = Str::slug($title) ?: 'galeri';
        $slug = $base;
        $counter = 2;

        while (Gallery::withoutGlobalScope('village')->withTrashed()->where('village_id', $villageId)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
