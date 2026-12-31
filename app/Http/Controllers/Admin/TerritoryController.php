<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dusun;
use App\Models\Rt;
use App\Models\Rw;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TerritoryController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(): Response
    {
        $this->authorize('viewAny', Dusun::class);

        $dusuns = Dusun::with([
            'rws' => fn ($q) => $q->orderBy('number')->with(['rts' => fn ($rt) => $rt->orderBy('number')]),
        ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('Admin/Territory/Index', [
            'dusuns' => $dusuns,
        ]);
    }

    public function storeDusun(Request $request): RedirectResponse
    {
        $this->authorize('create', Dusun::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:32'],
            'head_name' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $dusun = Dusun::create($validated);

        $this->auditLogger->log(
            action: 'dusun.created',
            description: 'Menambahkan wilayah dusun: '.$dusun->name,
            auditable: $dusun,
            newValues: $validated,
        );

        return back()->with('success', 'Data dusun berhasil ditambahkan.');
    }

    public function updateDusun(Request $request, Dusun $dusun): RedirectResponse
    {
        $this->authorize('update', $dusun);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:32'],
            'head_name' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $old = $dusun->only(['name', 'code', 'head_name', 'description', 'sort_order']);
        $dusun->update($validated);

        $this->auditLogger->log(
            action: 'dusun.updated',
            description: 'Memperbarui wilayah dusun: '.$dusun->name,
            auditable: $dusun,
            oldValues: $old,
            newValues: $validated,
        );

        return back()->with('success', 'Data dusun berhasil diperbarui.');
    }

    public function destroyDusun(Dusun $dusun): RedirectResponse
    {
        $this->authorize('delete', $dusun);
        $name = $dusun->name;
        $dusun->delete();

        $this->auditLogger->log(
            action: 'dusun.deleted',
            description: 'Menghapus wilayah dusun: '.$name,
            auditable: $dusun,
            oldValues: ['name' => $name],
        );

        return back()->with('success', 'Data dusun berhasil dihapus.');
    }

    public function storeRw(Request $request, Dusun $dusun, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('update', $dusun);
        $villageId = $tenantContext->id();

        $validated = $request->validate([
            'number' => [
                'required', 'string', 'max:16',
                Rule::unique('rws', 'number')->where('village_id', $villageId)->where('dusun_id', $dusun->id),
            ],
            'head_name' => ['nullable', 'string', 'max:120'],
        ]);

        $rw = Rw::create([
            'village_id' => $dusun->village_id,
            'dusun_id' => $dusun->id,
            'number' => $validated['number'],
            'head_name' => $validated['head_name'] ?? null,
        ]);

        $this->auditLogger->log(
            action: 'rw.created',
            description: 'Menambahkan RW '.$rw->number.' pada '.$dusun->name,
            auditable: $rw,
            newValues: $validated,
        );

        return back()->with('success', 'Data RW berhasil ditambahkan.');
    }

    public function destroyRw(Rw $rw): RedirectResponse
    {
        $this->authorize('update', $rw->dusun);
        $label = 'RW '.$rw->number;
        $rw->delete();

        $this->auditLogger->log(
            action: 'rw.deleted',
            description: 'Menghapus '.$label,
            auditable: $rw,
        );

        return back()->with('success', $label.' berhasil dihapus.');
    }

    public function storeRt(Request $request, Rw $rw, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('update', $rw->dusun);
        $villageId = $tenantContext->id();

        $validated = $request->validate([
            'number' => [
                'required', 'string', 'max:16',
                Rule::unique('rts', 'number')->where('village_id', $villageId)->where('rw_id', $rw->id),
            ],
            'head_name' => ['nullable', 'string', 'max:120'],
        ]);

        $rt = Rt::create([
            'village_id' => $rw->village_id,
            'rw_id' => $rw->id,
            'number' => $validated['number'],
            'head_name' => $validated['head_name'] ?? null,
        ]);

        $this->auditLogger->log(
            action: 'rt.created',
            description: 'Menambahkan RT '.$rt->number.' pada RW '.$rw->number,
            auditable: $rt,
            newValues: $validated,
        );

        return back()->with('success', 'Data RT berhasil ditambahkan.');
    }

    public function destroyRt(Rt $rt): RedirectResponse
    {
        $this->authorize('update', $rt->rw->dusun);
        $label = 'RT '.$rt->number;
        $rt->delete();

        $this->auditLogger->log(
            action: 'rt.deleted',
            description: 'Menghapus '.$label,
            auditable: $rt,
        );

        return back()->with('success', $label.' berhasil dihapus.');
    }
}
