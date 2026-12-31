<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Institution;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InstitutionController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(): Response
    {
        $this->authorize('viewAny', Institution::class);

        $institutions = Institution::orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15);

        return Inertia::render('Admin/Institutions/Index', [
            'institutions' => $institutions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Institution::class);

        $validated = $this->validateInstitution($request);
        $institution = Institution::create($validated);

        $this->auditLogger->log(
            action: 'institution.created',
            description: 'Menambahkan lembaga: '.$institution->name,
            auditable: $institution,
            newValues: $validated,
        );

        return back()->with('success', 'Data lembaga berhasil ditambahkan.');
    }

    public function update(Request $request, Institution $institution): RedirectResponse
    {
        $this->authorize('update', $institution);

        $validated = $this->validateInstitution($request);
        $old = $institution->only(['name', 'acronym', 'type', 'head_name', 'is_active']);
        $institution->update($validated);

        $this->auditLogger->log(
            action: 'institution.updated',
            description: 'Memperbarui lembaga: '.$institution->name,
            auditable: $institution,
            oldValues: $old,
            newValues: $institution->only(['name', 'acronym', 'type', 'head_name', 'is_active']),
        );

        return back()->with('success', 'Data lembaga berhasil diperbarui.');
    }

    public function destroy(Institution $institution): RedirectResponse
    {
        $this->authorize('delete', $institution);
        $name = $institution->name;
        $institution->delete();

        $this->auditLogger->log(
            action: 'institution.deleted',
            description: 'Menghapus lembaga: '.$name,
            auditable: $institution,
            oldValues: ['name' => $name],
        );

        return back()->with('success', 'Data lembaga berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateInstitution(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'acronym' => ['nullable', 'string', 'max:32'],
            'type' => ['required', Rule::in(['bpd', 'lpmd', 'pkk', 'karang_taruna', 'rt_rw', 'posyandu', 'linmas', 'poktan', 'kwt', 'pokdarwis', 'adat', 'lainnya'])],
            'head_name' => ['nullable', 'string', 'max:120'],
            'member_count' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
            'work_program' => ['nullable', 'string'],
            'contact_info' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);
    }
}
