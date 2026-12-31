<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dusun;
use App\Models\FamilyCard;
use App\Models\Resident;
use App\Models\Rt;
use App\Models\Rw;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResidentController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Resident::class);

        $search = trim((string) $request->query('q', ''));
        $dusunId = $request->query('dusun_id');
        $gender = trim((string) $request->query('gender', ''));
        $status = trim((string) $request->query('status', ''));

        $residents = Resident::with(['dusun:id,name', 'rw:id,number', 'rt:id,number', 'familyCard:id,kk_number'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('kk_number', 'like', "%{$search}%");
                });
            })
            ->when($dusunId, fn ($q) => $q->where('dusun_id', (int) $dusunId))
            ->when(in_array($gender, ['L', 'P'], true), fn ($q) => $q->where('gender', $gender))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Population/Residents/Index', [
            'residents' => $residents,
            'dusuns' => Dusun::with(['rws' => fn ($q) => $q->orderBy('number')->with(['rts' => fn ($rt) => $rt->orderBy('number')])])
                ->orderBy('sort_order')
                ->get(['id', 'name']),
            'familyCards' => FamilyCard::orderBy('kk_number')->get(['id', 'kk_number', 'head_name']),
            'filters' => [
                'q' => $search,
                'dusun_id' => $dusunId ? (string) $dusunId : '',
                'gender' => $gender,
                'status' => $status,
            ],
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('create', Resident::class);
        $villageId = $tenantContext->id();

        $validated = $this->validateResident($request, $villageId);

        if (! empty($validated['kk_number']) && empty($validated['family_card_id'])) {
            $card = FamilyCard::where('kk_number', $validated['kk_number'])->first();
            $validated['family_card_id'] = $card?->id;
        }

        $resident = Resident::create($validated);

        $this->auditLogger->log(
            action: 'resident.created',
            description: 'Menambahkan data penduduk: '.$resident->name.' ('.Resident::maskNik($resident->nik).')',
            auditable: $resident,
            newValues: ['name' => $resident->name, 'status' => $resident->status],
        );

        return back()->with('success', 'Data penduduk berhasil ditambahkan.');
    }

    public function update(Request $request, Resident $resident, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('update', $resident);
        $villageId = $tenantContext->id();

        $validated = $this->validateResident($request, $villageId, $resident->id);
        $old = $resident->only(['name', 'status', 'address', 'dusun_id', 'education', 'occupation']);

        if (! empty($validated['kk_number']) && empty($validated['family_card_id'])) {
            $card = FamilyCard::where('kk_number', $validated['kk_number'])->first();
            $validated['family_card_id'] = $card?->id;
        }

        $resident->update($validated);

        $this->auditLogger->log(
            action: 'resident.updated',
            description: 'Memperbarui data penduduk: '.$resident->name,
            auditable: $resident,
            oldValues: $old,
            newValues: $resident->only(['name', 'status', 'address', 'dusun_id', 'education', 'occupation']),
        );

        return back()->with('success', 'Data penduduk berhasil diperbarui.');
    }

    public function destroy(Resident $resident): RedirectResponse
    {
        $this->authorize('delete', $resident);
        $name = $resident->name;
        $resident->delete();

        $this->auditLogger->log(
            action: 'resident.deleted',
            description: 'Menghapus data penduduk: '.$name,
            auditable: $resident,
            oldValues: ['name' => $name],
        );

        return back()->with('success', 'Data penduduk berhasil dihapus.');
    }

    public function exportCsv(): StreamedResponse
    {
        $this->authorize('export', Resident::class);

        $this->auditLogger->log(
            action: 'resident.exported',
            description: 'Mengekspor data penduduk ke CSV.',
        );

        $filename = 'data-penduduk-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'NIK', 'No KK', 'Nama Lengkap', 'Tempat Lahir', 'Tanggal Lahir',
                'Jenis Kelamin', 'Agama', 'Status Perkawinan', 'Pendidikan',
                'Pekerjaan', 'Kewarganegaraan', 'Hubungan Keluarga', 'Alamat',
                'Dusun', 'RW', 'RT', 'No Telepon', 'Status Penduduk',
            ]);

            Resident::with(['dusun:id,name', 'rw:id,number', 'rt:id,number'])
                ->orderBy('name')
                ->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $row) {
                        fputcsv($out, [
                            "'".$row->nik,
                            $row->kk_number ? "'".$row->kk_number : '',
                            $row->name,
                            $row->birth_place,
                            $row->birth_date?->format('Y-m-d') ?? '',
                            $row->gender,
                            $row->religion ?? '',
                            $row->marital_status ?? '',
                            $row->education ?? '',
                            $row->occupation ?? '',
                            $row->nationality,
                            $row->family_role ?? '',
                            $row->address ?? '',
                            $row->dusun?->name ?? '',
                            $row->rw?->number ?? '',
                            $row->rt?->number ?? '',
                            $row->phone ?? '',
                            $row->status,
                        ]);
                    }
                });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function importTemplate(): StreamedResponse
    {
        $this->authorize('import', Resident::class);

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'nik', 'kk_number', 'name', 'birth_place', 'birth_date',
                'gender', 'religion', 'marital_status', 'education',
                'occupation', 'family_role', 'address', 'phone', 'status',
            ]);
            fclose($out);
        }, 'template-import-penduduk.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function importCsv(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('import', Resident::class);
        $villageId = $tenantContext->id();

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if ($handle === false) {
            return back()->with('error', 'Berkas CSV tidak dapat dibaca.');
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);

            return back()->with('error', 'Header berkas CSV kosong.');
        }

        $header = array_map(fn ($col) => strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $col))), $header);

        $imported = 0;
        $errors = [];
        $lineNumber = 1;

        DB::transaction(function () use ($handle, $header, $villageId, &$imported, &$errors, &$lineNumber) {
            while (($row = fgetcsv($handle)) !== false) {
                $lineNumber++;
                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $data = [];
                foreach ($header as $idx => $key) {
                    $data[$key] = trim(ltrim((string) ($row[$idx] ?? ''), "'"));
                }

                $nik = preg_replace('/\D/', '', $data['nik'] ?? '') ?? '';
                if (strlen($nik) !== 16) {
                    $errors[] = "Baris {$lineNumber}: NIK harus 16 digit angka.";

                    continue;
                }

                if (empty($data['name']) || empty($data['birth_place']) || empty($data['birth_date'])) {
                    $errors[] = "Baris {$lineNumber}: Nama, tempat lahir, dan tanggal lahir wajib diisi.";

                    continue;
                }

                $gender = strtoupper($data['gender'] ?? '');
                if (! in_array($gender, ['L', 'P'], true)) {
                    $errors[] = "Baris {$lineNumber}: Kolom gender harus L atau P.";

                    continue;
                }

                if (Resident::withoutGlobalScope('village')->where('village_id', $villageId)->where('nik', $nik)->exists()) {
                    $errors[] = "Baris {$lineNumber}: NIK {$nik} sudah terdaftar.";

                    continue;
                }

                $kkNumber = preg_replace('/\D/', '', $data['kk_number'] ?? '') ?: null;
                $familyCardId = $kkNumber
                    ? FamilyCard::where('kk_number', $kkNumber)->value('id')
                    : null;

                Resident::create([
                    'village_id' => $villageId,
                    'family_card_id' => $familyCardId,
                    'nik' => $nik,
                    'kk_number' => $kkNumber,
                    'name' => $data['name'],
                    'birth_place' => $data['birth_place'],
                    'birth_date' => $data['birth_date'],
                    'gender' => $gender,
                    'religion' => $data['religion'] ?: null,
                    'marital_status' => $data['marital_status'] ?: null,
                    'education' => $data['education'] ?: null,
                    'occupation' => $data['occupation'] ?: null,
                    'nationality' => 'WNI',
                    'family_role' => $data['family_role'] ?: null,
                    'address' => $data['address'] ?: null,
                    'phone' => $data['phone'] ?: null,
                    'status' => in_array($data['status'] ?? '', ['aktif', 'pindah', 'meninggal'], true) ? $data['status'] : 'aktif',
                ]);
                $imported++;
            }
        });

        fclose($handle);

        $this->auditLogger->log(
            action: 'resident.imported',
            description: "Import CSV penduduk: {$imported} data berhasil, ".count($errors).' dilewati.',
            newValues: ['imported' => $imported, 'errors_count' => count($errors)],
        );

        if (count($errors) > 0) {
            return back()
                ->with('success', "{$imported} data penduduk berhasil diimpor, ".count($errors).' baris dilewati.')
                ->with('importErrors', array_slice($errors, 0, 15));
        }

        return back()->with('success', "{$imported} data penduduk berhasil diimpor.");
    }

    public function stats(): Response
    {
        $this->authorize('viewAny', Resident::class);

        $active = Resident::where('status', 'aktif');
        $totalActive = (clone $active)->count();
        $male = (clone $active)->where('gender', 'L')->count();
        $female = (clone $active)->where('gender', 'P')->count();
        $totalKk = FamilyCard::where('status', 'aktif')->count();

        $byDusun = Dusun::orderBy('sort_order')
            ->get(['id', 'name'])
            ->map(fn (Dusun $d) => [
                'label' => $d->name,
                'count' => Resident::where('status', 'aktif')->where('dusun_id', $d->id)->count(),
            ])
            ->values();

        $byEducation = (clone $active)
            ->selectRaw("COALESCE(NULLIF(education, ''), 'Belum diisi') as label, COUNT(*) as count")
            ->groupBy('label')
            ->orderByDesc('count')
            ->get();

        $byOccupation = (clone $active)
            ->selectRaw("COALESCE(NULLIF(occupation, ''), 'Belum diisi') as label, COUNT(*) as count")
            ->groupBy('label')
            ->orderByDesc('count')
            ->limit(10)
            ->get();

        $byReligion = (clone $active)
            ->selectRaw("COALESCE(NULLIF(religion, ''), 'Belum diisi') as label, COUNT(*) as count")
            ->groupBy('label')
            ->orderByDesc('count')
            ->get();

        $byMarital = (clone $active)
            ->selectRaw("COALESCE(NULLIF(marital_status, ''), 'Belum diisi') as label, COUNT(*) as count")
            ->groupBy('label')
            ->orderByDesc('count')
            ->get();

        $ageBuckets = [
            '0-5 tahun' => 0,
            '6-12 tahun' => 0,
            '13-17 tahun' => 0,
            '18-30 tahun' => 0,
            '31-45 tahun' => 0,
            '46-60 tahun' => 0,
            '61+ tahun' => 0,
        ];

        (clone $active)->select('birth_date')->chunk(500, function ($rows) use (&$ageBuckets) {
            foreach ($rows as $row) {
                if (! $row->birth_date) {
                    continue;
                }
                $age = Carbon::parse($row->birth_date)->age;
                if ($age <= 5) {
                    $ageBuckets['0-5 tahun']++;
                } elseif ($age <= 12) {
                    $ageBuckets['6-12 tahun']++;
                } elseif ($age <= 17) {
                    $ageBuckets['13-17 tahun']++;
                } elseif ($age <= 30) {
                    $ageBuckets['18-30 tahun']++;
                } elseif ($age <= 45) {
                    $ageBuckets['31-45 tahun']++;
                } elseif ($age <= 60) {
                    $ageBuckets['46-60 tahun']++;
                } else {
                    $ageBuckets['61+ tahun']++;
                }
            }
        });

        return Inertia::render('Admin/Population/Stats', [
            'summary' => [
                'total' => $totalActive,
                'male' => $male,
                'female' => $female,
                'family_cards' => $totalKk,
                'dusuns' => Dusun::count(),
                'rws' => Rw::count(),
                'rts' => Rt::count(),
            ],
            'byDusun' => $byDusun,
            'byAge' => collect($ageBuckets)->map(fn ($count, $label) => ['label' => $label, 'count' => $count])->values(),
            'byEducation' => $byEducation,
            'byOccupation' => $byOccupation,
            'byReligion' => $byReligion,
            'byMarital' => $byMarital,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateResident(Request $request, int $villageId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nik' => [
                'required', 'digits:16',
                Rule::unique('residents', 'nik')->where('village_id', $villageId)->ignore($ignoreId),
            ],
            'kk_number' => ['nullable', 'digits:16'],
            'family_card_id' => ['nullable', Rule::exists('family_cards', 'id')->where('village_id', $villageId)],
            'name' => ['required', 'string', 'max:150'],
            'birth_place' => ['required', 'string', 'max:120'],
            'birth_date' => ['required', 'date', 'before_or_equal:today'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'religion' => ['nullable', 'string', 'max:40'],
            'marital_status' => ['nullable', 'string', 'max:40'],
            'education' => ['nullable', 'string', 'max:80'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'nationality' => ['nullable', 'string', 'max:16'],
            'family_role' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:500'],
            'dusun_id' => ['nullable', Rule::exists('dusuns', 'id')->where('village_id', $villageId)],
            'rw_id' => ['nullable', Rule::exists('rws', 'id')->where('village_id', $villageId)],
            'rt_id' => ['nullable', Rule::exists('rts', 'id')->where('village_id', $villageId)],
            'phone' => ['nullable', 'string', 'max:32'],
            'status' => ['required', Rule::in(['aktif', 'pindah', 'meninggal'])],
        ]);
    }
}
