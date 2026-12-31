<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ComplaintController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('complaints.view') || $request->user()->isPlatformSuperAdmin(), 403);

        $status = trim((string) $request->query('status', ''));
        $type = trim((string) $request->query('type', ''));

        $complaints = Complaint::with('responder:id,name')
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($type !== '', fn ($q) => $q->where('type', $type))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'all' => Complaint::count(),
            'submitted' => Complaint::where('status', 'submitted')->count(),
            'in_progress' => Complaint::where('status', 'in_progress')->count(),
            'resolved' => Complaint::where('status', 'resolved')->count(),
        ];

        return Inertia::render('Admin/Complaints/Index', [
            'complaints' => $complaints,
            'counts' => $counts,
            'filters' => [
                'status' => $status,
                'type' => $type,
            ],
        ]);
    }

    public function update(Request $request, Complaint $complaint): RedirectResponse
    {
        abort_unless($request->user()->can('complaints.respond') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['verified', 'assigned', 'in_progress', 'resolved', 'rejected', 'closed'])],
            'admin_response' => ['nullable', 'string', 'max:3000'],
        ]);

        $complaint->update([
            'status' => $validated['status'],
            'admin_response' => $validated['admin_response'] ?? $complaint->admin_response,
            'responded_by' => $request->user()->id,
            'responded_at' => now(),
        ]);

        $this->auditLogger->log('complaint.responded', "Menanggapi laporan {$complaint->ticket_number} ({$validated['status']})", $complaint);

        return back()->with('success', 'Status dan tanggapan laporan berhasil disimpan.');
    }

    public function downloadAttachment(Request $request, Complaint $complaint): StreamedResponse
    {
        abort_unless($request->user()->can('complaints.view') || $request->user()->isPlatformSuperAdmin(), 403);
        abort_unless($complaint->attachment_path && Storage::disk('local')->exists($complaint->attachment_path), 404);

        return Storage::disk('local')->download($complaint->attachment_path, $complaint->attachment_name ?: 'lampiran');
    }
}
