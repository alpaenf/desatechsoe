<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinanceDocument;
use App\Models\FinanceItem;
use App\Models\FinanceYear;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FinanceController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('finance.view') || $request->user()->isPlatformSuperAdmin(), 403);

        $years = FinanceYear::orderByDesc('year')->get();
        $selectedId = $request->query('year_id');
        $selectedYear = $selectedId
            ? FinanceYear::with(['items', 'documents'])->find((int) $selectedId)
            : ($years->first() ? FinanceYear::with(['items', 'documents'])->find($years->first()->id) : null);

        return Inertia::render('Admin/Finance/Index', [
            'years' => $years,
            'selectedYear' => $selectedYear,
        ]);
    }

    public function storeYear(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($request->user()->can('finance.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        $villageId = $tenantContext->id();

        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100', Rule::unique('finance_years', 'year')->where('village_id', $villageId)],
            'title' => ['nullable', 'string', 'max:180'],
            'data_source' => ['nullable', 'string', 'max:120'],
            'is_published' => ['boolean'],
            'is_verified' => ['boolean'],
        ]);

        $fy = FinanceYear::create([
            ...$validated,
            'data_source' => $validated['data_source'] ?: 'Input manual pemerintah desa',
        ]);

        $this->auditLogger->log('finance_year.created', 'Menambahkan tahun anggaran '.$fy->year, $fy);

        return redirect()->route('admin.finance.index', ['year_id' => $fy->id])
            ->with('success', 'Tahun anggaran '.$fy->year.' berhasil dibuat.');
    }

    public function storeItem(Request $request, FinanceYear $financeYear): RedirectResponse
    {
        abort_unless($request->user()->can('finance.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'type' => ['required', Rule::in(['pendapatan', 'belanja', 'pembiayaan'])],
            'category' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:200'],
            'budget_amount' => ['required', 'numeric', 'min:0'],
            'realization_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $item = FinanceItem::create([
            'village_id' => $financeYear->village_id,
            'finance_year_id' => $financeYear->id,
            ...$validated,
        ]);

        $this->auditLogger->log('finance_item.created', "Menambahkan pos anggaran {$item->name} ({$financeYear->year})", $item);

        return back()->with('success', 'Pos anggaran berhasil ditambahkan.');
    }

    public function updateItem(Request $request, FinanceItem $item): RedirectResponse
    {
        abort_unless($request->user()->can('finance.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'type' => ['required', Rule::in(['pendapatan', 'belanja', 'pembiayaan'])],
            'category' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:200'],
            'budget_amount' => ['required', 'numeric', 'min:0'],
            'realization_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $item->update($validated);
        $this->auditLogger->log('finance_item.updated', "Memperbarui pos anggaran {$item->name}", $item);

        return back()->with('success', 'Pos anggaran berhasil diperbarui.');
    }

    public function destroyItem(Request $request, FinanceItem $item): RedirectResponse
    {
        abort_unless($request->user()->can('finance.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        $name = $item->name;
        $item->delete();
        $this->auditLogger->log('finance_item.deleted', "Menghapus pos anggaran {$name}", $item);

        return back()->with('success', 'Pos anggaran berhasil dihapus.');
    }

    public function storeDocument(Request $request, FinanceYear $financeYear): RedirectResponse
    {
        abort_unless($request->user()->can('finance.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'document_type' => ['required', Rule::in(['apbdes', 'perdes', 'lpj', 'realisasi', 'lainnya'])],
            'file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'is_published' => ['boolean'],
        ]);

        $file = $request->file('file');
        $path = $file->store("villages/{$financeYear->village_id}/finance", 'public');

        $doc = FinanceDocument::create([
            'village_id' => $financeYear->village_id,
            'finance_year_id' => $financeYear->id,
            'title' => $validated['title'],
            'document_type' => $validated['document_type'],
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'is_published' => (bool) ($validated['is_published'] ?? true),
        ]);

        $this->auditLogger->log('finance_document.uploaded', "Mengunggah dokumen APBDes: {$doc->title}", $doc);

        return back()->with('success', 'Dokumen APBDes berhasil diunggah.');
    }

    public function destroyDocument(Request $request, FinanceDocument $document): RedirectResponse
    {
        abort_unless($request->user()->can('finance.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        Storage::disk('public')->delete($document->file_path);
        $title = $document->title;
        $document->delete();
        $this->auditLogger->log('finance_document.deleted', "Menghapus dokumen APBDes: {$title}", $document);

        return back()->with('success', 'Dokumen berhasil dihapus.');
    }
}
