<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LetterArchive;
use App\Models\LetterRequest;
use App\Models\LetterRequestDocument;
use App\Models\LetterRequestLog;
use App\Services\AuditLogger;
use App\Services\LetterService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterRequestController extends Controller
{
    public function __construct(
        private AuditLogger $auditLogger,
        private LetterService $letterService,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', LetterRequest::class);

        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        $requests = LetterRequest::with(['letterType:id,name,category', 'processor:id,name', 'approver:id,name'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('ticket_number', 'like', "%{$search}%")
                        ->orWhere('applicant_name', 'like', "%{$search}%")
                        ->orWhere('applicant_nik', 'like', "%{$search}%")
                        ->orWhere('letter_number', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'all' => LetterRequest::count(),
            'submitted' => LetterRequest::where('status', 'submitted')->count(),
            'under_review' => LetterRequest::where('status', 'under_review')->count(),
            'need_revision' => LetterRequest::where('status', 'need_revision')->count(),
            'approved' => LetterRequest::where('status', 'approved')->count(),
            'completed' => LetterRequest::where('status', 'completed')->count(),
        ];

        $archives = LetterArchive::with('letterType:id,name')
            ->latest('issued_date')
            ->limit(10)
            ->get(['id', 'letter_request_id', 'letter_number', 'recipient_name', 'subject', 'issued_date']);

        return Inertia::render('Admin/Letters/Index', [
            'requests' => $requests,
            'counts' => $counts,
            'archives' => $archives,
            'filters' => [
                'q' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function show(LetterRequest $letter, TenantContext $tenantContext): Response
    {
        $this->authorize('view', $letter);

        $letter->load([
            'letterType',
            'resident:id,name,nik,kk_number,status',
            'documents',
            'logs.user:id,name',
            'processor:id,name',
            'approver:id,name',
            'archive',
        ]);

        $previewBody = $this->letterService->renderTemplate(
            $letter->letterType,
            $letter,
            $tenantContext->village()
        );

        return Inertia::render('Admin/Letters/Show', [
            'letter' => $letter,
            'previewBody' => $previewBody,
        ]);
    }

    public function updateStatus(Request $request, LetterRequest $letter, TenantContext $tenantContext): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['under_review', 'need_revision', 'approved', 'rejected', 'completed', 'cancelled'])],
            'staff_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $nextStatus = $validated['status'];

        if (in_array($nextStatus, ['approved', 'completed'], true) && $letter->letterType->requires_kades_approval) {
            if ($nextStatus === 'approved') {
                $this->authorize('approve', $letter);
            } else {
                $this->authorize('process', $letter);
                if (! in_array($letter->status, ['approved', 'completed'], true)) {
                    $this->authorize('approve', $letter);
                }
            }
        } else {
            $this->authorize('process', $letter);
        }

        $village = $tenantContext->village();
        $oldStatus = $letter->status;

        DB::transaction(function () use ($request, $letter, $nextStatus, $validated, $village) {
            $updates = [
                'status' => $nextStatus,
                'staff_notes' => $validated['staff_notes'] ?? $letter->staff_notes,
            ];

            if (in_array($nextStatus, ['under_review', 'need_revision', 'rejected', 'cancelled'], true)) {
                $updates['processed_by'] = $request->user()->id;
            }

            if ($nextStatus === 'approved') {
                $updates['approved_by'] = $request->user()->id;
                $updates['approved_at'] = now();
                $updates['letter_number'] = $letter->letter_number ?: $this->letterService->issueLetterNumber($letter);
            }

            if ($nextStatus === 'completed') {
                if (! $letter->approved_by) {
                    $updates['approved_by'] = $request->user()->id;
                    $updates['approved_at'] = now();
                }
                $updates['letter_number'] = $letter->letter_number ?: $this->letterService->issueLetterNumber($letter);
                $updates['completed_at'] = now();
            }

            $letter->update($updates);

            LetterRequestLog::create([
                'village_id' => $letter->village_id,
                'letter_request_id' => $letter->id,
                'user_id' => $request->user()->id,
                'status' => $nextStatus,
                'note' => $validated['staff_notes'] ?? null,
            ]);

            if (in_array($nextStatus, ['approved', 'completed'], true) && $village) {
                $letter->refresh();
                $this->letterService->archive($letter, $village, $request->user()->name);
            }
        });

        $this->auditLogger->log(
            action: 'letter.status_updated',
            description: "Status permohonan {$letter->ticket_number} diubah dari {$oldStatus} menjadi {$nextStatus}.",
            auditable: $letter,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $nextStatus, 'letter_number' => $letter->fresh()->letter_number],
        );

        return back()->with('success', 'Status permohonan surat berhasil diperbarui.');
    }

    public function printView(LetterRequest $letter, TenantContext $tenantContext): Response
    {
        $this->authorize('print', $letter);

        $letter->load(['letterType', 'archive', 'approver:id,name']);
        $village = $tenantContext->village();

        $content = $letter->archive?->rendered_content
            ?? $this->letterService->renderTemplate($letter->letterType, $letter, $village);

        return Inertia::render('Admin/Letters/Print', [
            'letter' => $letter,
            'village' => $village->only(['name', 'district', 'regency', 'province', 'address', 'postal_code', 'phone', 'email', 'village_head_name', 'logo_url']),
            'content' => $content,
        ]);
    }

    public function downloadDocument(LetterRequest $letter, LetterRequestDocument $document): StreamedResponse
    {
        $this->authorize('view', $letter);
        abort_if($document->letter_request_id !== $letter->id, 404);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404, 'Berkas tidak ditemukan.');

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }
}
