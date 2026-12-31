<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobVacancy;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class JobVacancyController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('jobs.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        return Inertia::render('Admin/Jobs/Index', [
            'jobs' => JobVacancy::latest()->paginate(15),
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($request->user()->can('jobs.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'kind' => ['required', Rule::in(['lowongan', 'pelatihan'])],
            'title' => ['required', 'string', 'max:200'],
            'organizer' => ['required', 'string', 'max:180'],
            'location' => ['nullable', 'string', 'max:180'],
            'requirements' => ['nullable', 'string', 'max:2000'],
            'contact_info' => ['nullable', 'string', 'max:180'],
            'quota' => ['nullable', 'integer', 'min:1'],
            'deadline' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['open', 'closed'])],
            'is_published' => ['boolean'],
        ]);

        $job = JobVacancy::create([
            'village_id' => $tenantContext->id(),
            ...$validated,
        ]);

        $this->auditLogger->log('job_vacancy.created', 'Menambahkan info kerja/pelatihan: '.$job->title, $job);

        return back()->with('success', 'Informasi berhasil ditambahkan.');
    }

    public function toggleStatus(Request $request, JobVacancy $job): RedirectResponse
    {
        abort_unless($request->user()->can('jobs.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        $job->update(['status' => $job->status === 'open' ? 'closed' : 'open']);

        return back()->with('success', 'Status informasi diperbarui.');
    }

    public function destroy(Request $request, JobVacancy $job): RedirectResponse
    {
        abort_unless($request->user()->can('jobs.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        $job->delete();

        return back()->with('success', 'Informasi berhasil dihapus.');
    }
}
