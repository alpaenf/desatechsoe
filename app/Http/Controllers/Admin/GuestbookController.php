<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GuestbookEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GuestbookController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('guestbook.view') || $request->user()->isPlatformSuperAdmin(), 403);

        $search = trim((string) $request->query('q', ''));

        $entries = GuestbookEntry::when($search !== '', function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('institution', 'like', "%{$search}%")
                    ->orWhere('purpose', 'like', "%{$search}%");
            });
        })
            ->latest('visit_date')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Guestbook/Index', [
            'entries' => $entries,
            'filters' => ['q' => $search],
        ]);
    }

    public function destroy(Request $request, GuestbookEntry $entry): RedirectResponse
    {
        abort_unless($request->user()->can('guestbook.view') || $request->user()->isPlatformSuperAdmin(), 403);
        $entry->delete();

        return back()->with('success', 'Entri buku tamu berhasil dihapus.');
    }
}
