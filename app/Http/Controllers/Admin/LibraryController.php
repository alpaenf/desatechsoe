<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LibraryBook;
use App\Models\LibraryLoan;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class LibraryController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('library.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        return Inertia::render('Admin/Library/Index', [
            'books' => LibraryBook::orderBy('title')->get(),
            'loans' => LibraryLoan::with('book:id,title')->latest()->paginate(20),
        ]);
    }

    public function storeBook(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($request->user()->can('library.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:220'],
            'author' => ['nullable', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:100'],
            'publisher' => ['nullable', 'string', 'max:150'],
            'published_year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'shelf_location' => ['nullable', 'string', 'max:80'],
            'stock_total' => ['required', 'integer', 'min:1', 'max:10000'],
            'description' => ['nullable', 'string', 'max:1500'],
            'is_published' => ['boolean'],
            'ebook' => ['nullable', 'file', 'mimes:pdf', 'max:15360'],
        ]);

        $path = null;
        if ($request->hasFile('ebook')) {
            $path = $request->file('ebook')->store("villages/{$tenantContext->id()}/library", 'public');
        }
        unset($validated['ebook']);

        $book = LibraryBook::create([
            'village_id' => $tenantContext->id(),
            'stock_available' => $validated['stock_total'],
            'ebook_path' => $path,
            ...$validated,
        ]);

        $this->auditLogger->log('library.book_created', 'Menambahkan buku: '.$book->title, $book);

        return back()->with('success', 'Koleksi buku berhasil ditambahkan.');
    }

    public function destroyBook(Request $request, LibraryBook $book): RedirectResponse
    {
        abort_unless($request->user()->can('library.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        if ($book->ebook_path) {
            Storage::disk('public')->delete($book->ebook_path);
        }
        $book->delete();

        return back()->with('success', 'Buku berhasil dihapus dari katalog.');
    }

    public function storeLoan(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($request->user()->can('library.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'library_book_id' => ['required', 'exists:library_books,id'],
            'borrower_name' => ['required', 'string', 'max:150'],
            'borrower_phone' => ['nullable', 'string', 'max:32'],
            'borrowed_at' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:borrowed_at'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $created = DB::transaction(function () use ($validated, $tenantContext) {
            $book = LibraryBook::lockForUpdate()->findOrFail($validated['library_book_id']);
            if ($book->stock_available <= 0) {
                return false;
            }
            $book->decrement('stock_available');

            LibraryLoan::create([
                'village_id' => $tenantContext->id(),
                'status' => 'borrowed',
                ...$validated,
            ]);

            return true;
        });

        if (! $created) {
            return back()->withErrors(['library_book_id' => 'Stok buku sedang habis untuk dipinjam.']);
        }

        return back()->with('success', 'Peminjaman buku berhasil dicatat.');
    }

    public function returnLoan(Request $request, LibraryLoan $loan): RedirectResponse
    {
        abort_unless($request->user()->can('library.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        DB::transaction(function () use ($loan) {
            if ($loan->status === 'returned') {
                return;
            }
            $loan->update([
                'status' => 'returned',
                'returned_at' => now()->toDateString(),
            ]);
            LibraryBook::whereKey($loan->library_book_id)->increment('stock_available');
        });

        return back()->with('success', 'Pengembalian buku berhasil dicatat.');
    }
}
