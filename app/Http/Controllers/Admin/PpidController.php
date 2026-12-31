<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InformationRequest;
use App\Models\PublicInformation;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PpidController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('ppid.view') || $request->user()->isPlatformSuperAdmin(), 403);

        $infoItems = PublicInformation::orderByDesc('year')->latest()->get();
        $infoRequests = InformationRequest::with('handler:id,name')->latest()->paginate(15);

        return Inertia::render('Admin/Ppid/Index', [
            'infoItems' => $infoItems,
            'infoRequests' => $infoRequests,
        ]);
    }

    public function storeInfo(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($request->user()->can('ppid.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'classification' => ['required', Rule::in(['berkala', 'serta_merta', 'setiap_saat', 'dikecualikan'])],
            'summary' => ['nullable', 'string', 'max:500'],
            'responsible_unit' => ['nullable', 'string', 'max:120'],
            'exclusion_basis' => ['nullable', 'string', 'max:255'],
            'exclusion_period' => ['nullable', 'string', 'max:120'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'is_published' => ['boolean'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'max:10240'],
        ]);

        $path = null;
        if ($request->hasFile('file')) {
            $path = $request->file('file')->store("villages/{$tenantContext->id()}/ppid", 'public');
        }
        unset($validated['file']);

        $item = PublicInformation::create([
            ...$validated,
            'file_path' => $path,
        ]);

        $this->auditLogger->log('ppid_info.created', 'Menambahkan daftar informasi publik: '.$item->title, $item);

        return back()->with('success', 'Informasi publik berhasil ditambahkan.');
    }

    public function destroyInfo(Request $request, PublicInformation $info): RedirectResponse
    {
        abort_unless($request->user()->can('ppid.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        if ($info->file_path) {
            Storage::disk('public')->delete($info->file_path);
        }
        $title = $info->title;
        $info->delete();
        $this->auditLogger->log('ppid_info.deleted', 'Menghapus informasi publik: '.$title, $info);

        return back()->with('success', 'Informasi publik berhasil dihapus.');
    }

    public function respondRequest(Request $request, InformationRequest $infoRequest): RedirectResponse
    {
        abort_unless($request->user()->can('ppid.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['verified', 'processed', 'answered', 'rejected'])],
            'response_text' => ['nullable', 'string', 'max:3000'],
        ]);

        $infoRequest->update([
            'status' => $validated['status'],
            'response_text' => $validated['response_text'] ?? $infoRequest->response_text,
            'handled_by' => $request->user()->id,
            'responded_at' => in_array($validated['status'], ['answered', 'rejected'], true) ? now() : $infoRequest->responded_at,
        ]);

        $this->auditLogger->log('ppid_request.updated', "Memperbarui permohonan informasi {$infoRequest->ticket_number} ke {$validated['status']}", $infoRequest);

        return back()->with('success', 'Tanggapan permohonan informasi berhasil disimpan.');
    }
}
