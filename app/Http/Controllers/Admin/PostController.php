<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostCategory;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Post::class);

        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        $posts = Post::with(['category:id,name,slug', 'author:id,name'])
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $categories = PostCategory::withCount('posts')->orderBy('name')->get();

        return Inertia::render('Admin/Posts/Index', [
            'posts' => $posts,
            'categories' => $categories,
            'filters' => [
                'q' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Post::class);

        return Inertia::render('Admin/Posts/Form', [
            'post' => null,
            'categories' => PostCategory::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('create', Post::class);
        $villageId = $tenantContext->id();

        $validated = $this->validatePost($request, $villageId);
        $slug = $this->uniqueSlug(($validated['slug'] ?? null) ?: $validated['title'], $villageId);

        if ($validated['status'] === 'published' && empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        if ($validated['status'] === 'published' && ! $request->user()->can('posts.publish') && ! $request->user()->isPlatformSuperAdmin()) {
            $validated['status'] = 'draft';
        }

        if ($request->hasFile('thumbnail')) {
            $validated['thumbnail_path'] = $request->file('thumbnail')->store("villages/{$villageId}/posts", 'public');
        }
        unset($validated['thumbnail']);

        $post = Post::create([
            ...$validated,
            'slug' => $slug,
            'author_id' => $request->user()->id,
        ]);

        $this->auditLogger->log(
            action: 'post.created',
            description: 'Membuat berita: '.$post->title,
            auditable: $post,
            newValues: $post->only(['title', 'slug', 'status', 'is_featured']),
        );

        return redirect()->route('admin.posts.index')->with('success', 'Berita berhasil disimpan.');
    }

    public function edit(Post $post): Response
    {
        $this->authorize('update', $post);

        return Inertia::render('Admin/Posts/Form', [
            'post' => $post,
            'categories' => PostCategory::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Post $post, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('update', $post);
        $villageId = $tenantContext->id();

        $validated = $this->validatePost($request, $villageId, $post->id);
        $old = $post->only(['title', 'slug', 'status', 'is_featured']);
        $slug = $this->uniqueSlug(($validated['slug'] ?? null) ?: $validated['title'], $villageId, $post->id);

        if ($validated['status'] === 'published' && ! $request->user()->can('posts.publish') && ! $request->user()->isPlatformSuperAdmin()) {
            $validated['status'] = $post->status === 'published' ? 'published' : 'draft';
        }

        if ($validated['status'] === 'published' && empty($validated['published_at'])) {
            $validated['published_at'] = $post->published_at ?? now();
        }

        if ($request->hasFile('thumbnail')) {
            if ($post->thumbnail_path) {
                Storage::disk('public')->delete($post->thumbnail_path);
            }
            $validated['thumbnail_path'] = $request->file('thumbnail')->store("villages/{$villageId}/posts", 'public');
        }
        unset($validated['thumbnail']);

        $post->update([
            ...$validated,
            'slug' => $slug,
        ]);

        $this->auditLogger->log(
            action: 'post.updated',
            description: 'Memperbarui berita: '.$post->title,
            auditable: $post,
            oldValues: $old,
            newValues: $post->only(['title', 'slug', 'status', 'is_featured']),
        );

        return redirect()->route('admin.posts.index')->with('success', 'Berita berhasil diperbarui.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $this->authorize('delete', $post);
        $title = $post->title;
        $post->delete();

        $this->auditLogger->log(
            action: 'post.deleted',
            description: 'Menghapus berita: '.$title,
            auditable: $post,
            oldValues: ['title' => $title],
        );

        return back()->with('success', 'Berita berhasil dihapus.');
    }

    public function storeCategory(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('create', Post::class);
        $villageId = $tenantContext->id();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $slug = Str::slug($validated['name']);
        $exists = PostCategory::where('slug', $slug)->exists();
        if ($exists) {
            return back()->withErrors(['name' => 'Kategori dengan nama tersebut sudah ada.']);
        }

        $category = PostCategory::create([
            'village_id' => $villageId,
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
        ]);

        $this->auditLogger->log(
            action: 'post_category.created',
            description: 'Menambahkan kategori berita: '.$category->name,
            auditable: $category,
        );

        return back()->with('success', 'Kategori berita berhasil ditambahkan.');
    }

    public function destroyCategory(PostCategory $category): RedirectResponse
    {
        $this->authorize('create', Post::class);
        abort_unless(auth()->user()->belongsToVillage($category->village_id), 403);

        $name = $category->name;
        $category->delete();

        $this->auditLogger->log(
            action: 'post_category.deleted',
            description: 'Menghapus kategori berita: '.$name,
            auditable: $category,
        );

        return back()->with('success', 'Kategori berita berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePost(Request $request, int $villageId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220'],
            'post_category_id' => [
                'nullable',
                Rule::exists('post_categories', 'id')->where('village_id', $villageId),
            ],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'status' => ['required', Rule::in(['draft', 'published', 'scheduled'])],
            'is_featured' => ['boolean'],
            'published_at' => ['nullable', 'date'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'thumbnail' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
        ]);
    }

    private function uniqueSlug(string $source, int $villageId, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'berita';
        $slug = $base;
        $counter = 2;

        while (
            Post::withoutGlobalScope('village')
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
