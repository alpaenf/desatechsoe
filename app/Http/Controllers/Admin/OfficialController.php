<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Official;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OfficialController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Official::class);

        $group = trim((string) $request->query('group', ''));

        $officials = Official::query()
            ->when($group !== '', fn ($q) => $q->where('position_group', $group))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Officials/Index', [
            'officials' => $officials,
            'filters' => ['group' => $group],
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('create', Official::class);

        $validated = $this->validateOfficial($request);

        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')->store("villages/{$tenantContext->id()}/officials", 'public');
        }
        unset($validated['photo']);

        $official = Official::create($validated);

        $this->auditLogger->log(
            action: 'official.created',
            description: 'Menambahkan perangkat desa: '.$official->name.' ('.$official->position.')',
            auditable: $official,
            newValues: $official->only(['name', 'position', 'position_group', 'is_active']),
        );

        return back()->with('success', 'Data perangkat desa berhasil ditambahkan.');
    }

    public function update(Request $request, Official $official, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('update', $official);

        $validated = $this->validateOfficial($request);
        $old = $official->only(['name', 'position', 'position_group', 'is_active']);

        if ($request->hasFile('photo')) {
            if ($official->photo_path) {
                Storage::disk('public')->delete($official->photo_path);
            }
            $validated['photo_path'] = $request->file('photo')->store("villages/{$tenantContext->id()}/officials", 'public');
        }
        unset($validated['photo']);

        $official->update($validated);

        $this->auditLogger->log(
            action: 'official.updated',
            description: 'Memperbarui perangkat desa: '.$official->name,
            auditable: $official,
            oldValues: $old,
            newValues: $official->only(['name', 'position', 'position_group', 'is_active']),
        );

        return back()->with('success', 'Data perangkat desa berhasil diperbarui.');
    }

    public function destroy(Official $official): RedirectResponse
    {
        $this->authorize('delete', $official);
        $name = $official->name;
        $official->delete();

        $this->auditLogger->log(
            action: 'official.deleted',
            description: 'Menghapus perangkat desa: '.$name,
            auditable: $official,
            oldValues: ['name' => $name],
        );

        return back()->with('success', 'Data perangkat desa berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateOfficial(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'position' => ['required', 'string', 'max:120'],
            'position_group' => ['required', Rule::in(['kepala_desa', 'sekretaris', 'kasi_kaur', 'kadus', 'bpd', 'staff'])],
            'nip' => ['nullable', 'string', 'max:64'],
            'term_period' => ['nullable', 'string', 'max:64'],
            'term_start' => ['nullable', 'date'],
            'term_end' => ['nullable', 'date'],
            'duties' => ['nullable', 'string', 'max:2000'],
            'career_history' => ['nullable', 'string', 'max:2000'],
            'phone_public' => ['nullable', 'string', 'max:32'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);
    }
}
