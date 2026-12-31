<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $staticPaths = [
            '/',
            '/profil',
            '/pemerintahan',
            '/layanan-surat',
            '/layanan-surat/lacak',
            '/lacak',
            '/transparansi',
            '/ppid',
            '/jdih',
            '/pengaduan',
            '/survei',
            '/buku-tamu',
            '/peta',
            '/pembangunan',
            '/ekonomi',
            '/wisata',
            '/komoditas',
            '/lowongan',
            '/program-sosial',
            '/kesehatan',
            '/perpustakaan',
            '/berita',
            '/pengumuman',
            '/agenda',
            '/galeri',
        ];

        $urls = [];
        foreach ($staticPaths as $path) {
            $urls[] = [
                'loc' => url($path),
                'lastmod' => null,
            ];
        }

        foreach (Post::published()->get(['slug', 'updated_at']) as $post) {
            $urls[] = [
                'loc' => url('/berita/'.$post->slug),
                'lastmod' => $post->updated_at?->toAtomString(),
            ];
        }

        foreach (Announcement::published()->get(['slug', 'updated_at']) as $item) {
            $urls[] = [
                'loc' => url('/pengumuman/'.$item->slug),
                'lastmod' => $item->updated_at?->toAtomString(),
            ];
        }

        foreach (Event::whereIn('status', ['upcoming', 'ongoing', 'completed'])->get(['slug', 'updated_at']) as $event) {
            $urls[] = [
                'loc' => url('/agenda/'.$event->slug),
                'lastmod' => $event->updated_at?->toAtomString(),
            ];
        }

        foreach (Gallery::where('is_published', true)->get(['slug', 'updated_at']) as $gallery) {
            $urls[] = [
                'loc' => url('/galeri/'.$gallery->slug),
                'lastmod' => $gallery->updated_at?->toAtomString(),
            ];
        }

        foreach (Page::where('is_published', true)->get(['slug', 'updated_at']) as $page) {
            $urls[] = [
                'loc' => url('/halaman/'.$page->slug),
                'lastmod' => $page->updated_at?->toAtomString(),
            ];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as $entry) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>'.e($entry['loc'])."</loc>\n";
            if ($entry['lastmod']) {
                $xml .= '    <lastmod>'.e($entry['lastmod'])."</lastmod>\n";
            }
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>';

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
