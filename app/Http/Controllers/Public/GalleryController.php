<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    public function index(Request $request): Response
    {
        $category = trim((string) $request->query('kategori', ''));

        $galleries = Gallery::where('is_published', true)
            ->withCount('items')
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Public/Galleries/Index', [
            'galleries' => $galleries,
            'filters' => [
                'kategori' => $category,
            ],
        ]);
    }

    public function show(string $slug): Response
    {
        $gallery = Gallery::where('is_published', true)
            ->with('items')
            ->where('slug', $slug)
            ->firstOrFail();

        return Inertia::render('Public/Galleries/Show', [
            'gallery' => $gallery,
        ]);
    }
}
