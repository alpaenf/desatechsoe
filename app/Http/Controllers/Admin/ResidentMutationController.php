<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Resident;
use App\Models\ResidentMutation;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ResidentMutationController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', ResidentMutation::class);

        $type = trim((string) $request->query('type', ''));

        $mutations = ResidentMutation::with(['resident:id,name,nik,status', 'recorder:id,name', 'verifier:id,name'])
            ->when($type !== '', fn ($q) => $q->where('mutation_type', $type))
            ->latest('event_date')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Population/Mutations/Index', [
            'mutations' => $mutations,
            'residents' => Resident::orderBy('name')->limit(200)->get(['id', 'name', 'nik', 'status']),
            'filters' => ['type' => $type],
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('create', ResidentMutation::class);
        $villageId = $tenantContext->id();

        $validated = $request->validate([
            'resident_id' => ['nullable', Rule::exists('residents', 'id')->where('village_id', $villageId)],
            'mutation_type' => ['required', Rule::in(['lahir', 'meninggal', 'datang', 'pindah', 'perubahan_data'])],
            'event_date' => ['required', 'date'],
            'resident_name_snapshot' => ['required', 'string', 'max:150'],
            'resident_nik_snapshot' => ['nullable', 'digits:16'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);

        $docPath = null;
        if ($request->hasFile('document')) {
            $docPath = $request->file('document')->store("private/villages/{$villageId}/mutations", 'local');
        }

        $prefix = 'MUT-'.now()->format('Ym').'-';
        $count = ResidentMutation::withoutGlobalScope('village')
            ->where('village_id', $villageId)
            ->where('registration_number', 'like', $prefix.'%')
            ->count();

        $mutation = ResidentMutation::create([
            'village_id' => $villageId,
            'resident_id' => $validated['resident_id'] ?? null,
            'registration_number' => $prefix.str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT),
            'mutation_type' => $validated['mutation_type'],
            'event_date' => $validated['event_date'],
            'resident_name_snapshot' => $validated['resident_name_snapshot'],
            'resident_nik_snapshot' => $validated['resident_nik_snapshot'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'document_path' => $docPath,
            'verification_status' => 'tercatat',
            'recorded_by' => $request->user()->id,
        ]);

        $this->auditLogger->log(
            action: 'mutation.created',
            description: 'Mencatat mutasi penduduk ('.$mutation->mutation_type.'): '.$mutation->resident_name_snapshot,
            auditable: $mutation,
        );

        return back()->with('success', 'Data mutasi penduduk berhasil dicatat.');
    }

    public function verify(Request $request, ResidentMutation $mutation): RedirectResponse
    {
        $this->authorize('update', $mutation);

        if ($mutation->verification_status === 'terverifikasi') {
            return back();
        }

        DB::transaction(function () use ($request, $mutation) {
            $mutation->update([
                'verification_status' => 'terverifikasi',
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            if ($mutation->resident_id && in_array($mutation->mutation_type, ['meninggal', 'pindah'], true)) {
                Resident::where('id', $mutation->resident_id)->update([
                    'status' => $mutation->mutation_type,
                ]);
            }
        });

        $this->auditLogger->log(
            action: 'mutation.verified',
            description: 'Memverifikasi mutasi '.$mutation->registration_number,
            auditable: $mutation,
        );

        return back()->with('success', 'Mutasi penduduk berhasil diverifikasi.');
    }
}
