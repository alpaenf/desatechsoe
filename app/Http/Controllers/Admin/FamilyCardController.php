<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dusun;
use App\Models\FamilyCard;
use App\Models\Resident;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FamilyCardController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', FamilyCard::class);

        $search = trim((string) $request->query('q', ''));

        $cards = FamilyCard::with(['dusun:id,name', 'rw:id,number', 'rt:id,number'])
            ->withCount('members')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('kk_number', 'like', "%{$search}%")
                        ->orWhere('head_name', 'like', "%{$search}%");
                });
            })
            ->orderBy('kk_number')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Population/Families/Index', [
            'cards' => $cards,
            'dusuns' => Dusun::with(['rws' => fn ($q) => $q->orderBy('number')->with(['rts' => fn ($rt) => $rt->orderBy('number')])])
                ->orderBy('sort_order')
                ->get(['id', 'name']),
            'filters' => ['q' => $search],
        ]);
    }

    public function show(FamilyCard $familyCard): Response
    {
        $this->authorize('view', $familyCard);

        $familyCard->load(['dusun:id,name', 'rw:id,number', 'rt:id,number', 'members']);

        $availableResidents = Resident::where(function ($q) use ($familyCard) {
            $q->whereNull('family_card_id')->orWhere('family_card_id', '!=', $familyCard->id);
        })
            ->where('status', 'aktif')
            ->orderBy('name')
            ->limit(100)
            ->get(['id', 'nik', 'name', 'gender']);

        return Inertia::render('Admin/Population/Families/Show', [
            'card' => $familyCard,
            'availableResidents' => $availableResidents,
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('create', FamilyCard::class);
        $villageId = $tenantContext->id();

        $validated = $request->validate([
            'kk_number' => [
                'required', 'digits:16',
                Rule::unique('family_cards', 'kk_number')->where('village_id', $villageId),
            ],
            'head_name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'dusun_id' => ['nullable', Rule::exists('dusuns', 'id')->where('village_id', $villageId)],
            'rw_id' => ['nullable', Rule::exists('rws', 'id')->where('village_id', $villageId)],
            'rt_id' => ['nullable', Rule::exists('rts', 'id')->where('village_id', $villageId)],
            'issued_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $card = FamilyCard::create($validated);

        $this->auditLogger->log(
            action: 'family_card.created',
            description: 'Menambahkan KK: '.$card->head_name.' ('.Resident::maskNik($card->kk_number).')',
            auditable: $card,
        );

        return back()->with('success', 'Data Kartu Keluarga berhasil ditambahkan.');
    }

    public function update(Request $request, FamilyCard $familyCard, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('update', $familyCard);
        $villageId = $tenantContext->id();

        $validated = $request->validate([
            'kk_number' => [
                'required', 'digits:16',
                Rule::unique('family_cards', 'kk_number')->where('village_id', $villageId)->ignore($familyCard->id),
            ],
            'head_name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'dusun_id' => ['nullable', Rule::exists('dusuns', 'id')->where('village_id', $villageId)],
            'rw_id' => ['nullable', Rule::exists('rws', 'id')->where('village_id', $villageId)],
            'rt_id' => ['nullable', Rule::exists('rts', 'id')->where('village_id', $villageId)],
            'issued_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $familyCard->update($validated);

        $this->auditLogger->log(
            action: 'family_card.updated',
            description: 'Memperbarui KK: '.$familyCard->head_name,
            auditable: $familyCard,
        );

        return back()->with('success', 'Data Kartu Keluarga berhasil diperbarui.');
    }

    public function destroy(FamilyCard $familyCard): RedirectResponse
    {
        $this->authorize('delete', $familyCard);
        $name = $familyCard->head_name;
        Resident::where('family_card_id', $familyCard->id)->update(['family_card_id' => null]);
        $familyCard->delete();

        $this->auditLogger->log(
            action: 'family_card.deleted',
            description: 'Menghapus KK: '.$name,
            auditable: $familyCard,
        );

        return redirect()->route('admin.families.index')->with('success', 'Data Kartu Keluarga berhasil dihapus.');
    }

    public function attachMember(Request $request, FamilyCard $familyCard, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('update', $familyCard);

        $validated = $request->validate([
            'resident_id' => ['required', Rule::exists('residents', 'id')->where('village_id', $tenantContext->id())],
            'family_role' => ['required', 'string', 'max:60'],
        ]);

        $resident = Resident::findOrFail($validated['resident_id']);
        $resident->update([
            'family_card_id' => $familyCard->id,
            'kk_number' => $familyCard->kk_number,
            'family_role' => $validated['family_role'],
        ]);

        if ($validated['family_role'] === 'Kepala Keluarga') {
            $familyCard->update(['head_name' => $resident->name]);
        }

        $this->auditLogger->log(
            action: 'family_card.member_added',
            description: "Menambahkan {$resident->name} sebagai {$validated['family_role']} pada KK {$familyCard->head_name}.",
            auditable: $familyCard,
        );

        return back()->with('success', 'Anggota keluarga berhasil ditambahkan.');
    }

    public function detachMember(FamilyCard $familyCard, Resident $resident): RedirectResponse
    {
        $this->authorize('update', $familyCard);
        abort_if($resident->family_card_id !== $familyCard->id, 404);

        $resident->update([
            'family_card_id' => null,
            'family_role' => null,
        ]);

        $this->auditLogger->log(
            action: 'family_card.member_removed',
            description: "Mengeluarkan {$resident->name} dari KK {$familyCard->head_name}.",
            auditable: $familyCard,
        );

        return back()->with('success', 'Anggota keluarga berhasil dikeluarkan dari KK.');
    }
}
