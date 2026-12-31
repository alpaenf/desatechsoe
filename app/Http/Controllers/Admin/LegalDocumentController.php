<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LegalDocument;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LegalDocumentController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('legal.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $documents = LegalDocument::orderByDesc('year')->orderByDesc('enacted_date')->paginate(15);

        return Inertia::render('Admin/Legal/Index', [
            'documents' => $documents,
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($request->user()->can('legal.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'type' => ['required', Rule::in(['perdes', 'perkades', 'sk_kades'])],
            'number' => ['required', 'string', 'max:80'],
            'year' => ['required', 'integer', 'min:1990', 'max:2100'],
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['berlaku', 'dicabut'])],
            'enacted_date' => ['nullable', 'date'],
            'is_published' => ['boolean'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $path = null;
        if ($request->hasFile('file')) {
            $path = $request->file('file')->store("villages/{$tenantContext->id()}/jdih", 'public');
        }
        unset($validated['file']);

        $doc = LegalDocument::create([
            ...$validated,
            'file_path' => $path,
        ]);

        $this->auditLogger->log('legal_document.created', 'Menambahkan produk hukum JDIH: '.$doc->title, $doc);

        return back()->with('success', 'Produk hukum berhasil ditambahkan.');
    }

    public function destroy(Request $request, LegalDocument $legalDocument): RedirectResponse
    {
        abort_unless($request->user()->can('legal.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        if ($legalDocument->file_path) {
            Storage::disk('public')->delete($legalDocument->file_path);
        }
        $title = $legalDocument->title;
        $legalDocument->delete();
        $this->auditLogger->log('legal_document.deleted', 'Menghapus produk hukum JDIH: '.$title, $legalDocument);

        return back()->with('success', 'Produk hukum berhasil dihapus.');
    }
}
