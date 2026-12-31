<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DevelopmentProject;
use App\Models\Dusun;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DevelopmentProjectController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('development.view') || $request->user()->isPlatformSuperAdmin(), 403);

        $projects = DevelopmentProject::with('dusun:id,name')
            ->orderByDesc('fiscal_year')
            ->latest()
            ->paginate(15);

        $dusuns = Dusun::orderBy('sort_order')->get(['id', 'name']);

        return Inertia::render('Admin/Development/Index', [
            'projects' => $projects,
            'dusuns' => $dusuns,
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($request->user()->can('development.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $this->validateProject($request);
        $villageId = $tenantContext->id();

        foreach (['photo_before', 'photo_process', 'photo_after'] as $field) {
            if ($request->hasFile($field)) {
                $validated[$field] = $request->file($field)->store("villages/{$villageId}/development", 'public');
            } else {
                unset($validated[$field]);
            }
        }

        $project = DevelopmentProject::create($validated);
        $this->auditLogger->log('development.created', 'Menambahkan kegiatan pembangunan: '.$project->title, $project);

        return back()->with('success', 'Kegiatan pembangunan berhasil ditambahkan.');
    }

    public function update(Request $request, DevelopmentProject $developmentProject): RedirectResponse
    {
        abort_unless($request->user()->can('development.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $this->validateProject($request);

        foreach (['photo_before', 'photo_process', 'photo_after'] as $field) {
            if ($request->hasFile($field)) {
                if ($developmentProject->{$field}) {
                    Storage::disk('public')->delete($developmentProject->{$field});
                }
                $validated[$field] = $request->file($field)->store("villages/{$developmentProject->village_id}/development", 'public');
            } else {
                unset($validated[$field]);
            }
        }

        $developmentProject->update($validated);
        $this->auditLogger->log('development.updated', 'Memperbarui kegiatan pembangunan: '.$developmentProject->title, $developmentProject);

        return back()->with('success', 'Kegiatan pembangunan berhasil diperbarui.');
    }

    public function destroy(Request $request, DevelopmentProject $developmentProject): RedirectResponse
    {
        abort_unless($request->user()->can('development.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $title = $developmentProject->title;
        $developmentProject->delete();
        $this->auditLogger->log('development.deleted', 'Menghapus kegiatan pembangunan: '.$title, $developmentProject);

        return back()->with('success', 'Kegiatan pembangunan berhasil dihapus.');
    }

    private function validateProject(Request $request): array
    {
        return $request->validate([
            'dusun_id' => ['nullable', 'exists:dusuns,id'],
            'plan_type' => ['required', Rule::in(['rpjmdes', 'rkpdes', 'usulan', 'fisik'])],
            'title' => ['required', 'string', 'max:200'],
            'sector' => ['required', 'string', 'max:100'],
            'fiscal_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'location' => ['nullable', 'string', 'max:255'],
            'person_in_charge' => ['nullable', 'string', 'max:150'],
            'budget_amount' => ['required', 'numeric', 'min:0'],
            'funding_source' => ['nullable', 'string', 'max:120'],
            'target_output' => ['nullable', 'string', 'max:255'],
            'realization_output' => ['nullable', 'string', 'max:255'],
            'progress_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'status' => ['required', Rule::in(['planned', 'ongoing', 'completed', 'cancelled'])],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_published' => ['boolean'],
            'photo_before' => ['nullable', 'image', 'max:4096'],
            'photo_process' => ['nullable', 'image', 'max:4096'],
            'photo_after' => ['nullable', 'image', 'max:4096'],
        ]);
    }
}
