<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\FinanceYear;
use App\Models\InformationRequest;
use App\Models\LegalDocument;
use App\Models\PublicInformation;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TransparencyController extends Controller
{
    public function finance(Request $request): Response
    {
        $years = FinanceYear::where('is_published', true)
            ->orderByDesc('year')
            ->get(['id', 'year', 'title', 'data_source', 'is_verified', 'updated_at']);

        $selectedYearNum = $request->query('tahun');
        $selectedYear = $selectedYearNum
            ? $years->firstWhere('year', (int) $selectedYearNum)
            : $years->first();

        $items = [];
        $documents = [];
        $summary = [
            'pendapatan_budget' => 0,
            'pendapatan_realization' => 0,
            'belanja_budget' => 0,
            'belanja_realization' => 0,
            'pembiayaan_budget' => 0,
            'pembiayaan_realization' => 0,
        ];

        if ($selectedYear) {
            $yearModel = FinanceYear::with(['items', 'documents' => fn ($q) => $q->where('is_published', true)])
                ->find($selectedYear->id);

            $items = $yearModel?->items->sortBy('type')->values()->all() ?? [];
            $documents = $yearModel?->documents->values()->all() ?? [];

            foreach ($yearModel?->items ?? [] as $item) {
                $typeKey = in_array($item->type, ['pendapatan', 'belanja', 'pembiayaan'], true) ? $item->type : 'belanja';
                $summary[$typeKey.'_budget'] += (float) $item->budget_amount;
                $summary[$typeKey.'_realization'] += (float) $item->realization_amount;
            }
        }

        return Inertia::render('Public/Transparency/Finance', [
            'years' => $years,
            'selectedYear' => $selectedYear,
            'items' => $items,
            'documents' => $documents,
            'summary' => $summary,
        ]);
    }

    public function ppid(Request $request): Response
    {
        $classification = trim((string) $request->query('kategori', ''));
        $ticket = strtoupper(trim((string) $request->query('tiket', '')));

        $dipItems = PublicInformation::where('is_published', true)
            ->where('classification', '!=', 'dikecualikan')
            ->when($classification !== '' && $classification !== 'dikecualikan', fn ($q) => $q->where('classification', $classification))
            ->orderByDesc('year')
            ->latest()
            ->get(['id', 'title', 'classification', 'summary', 'responsible_unit', 'year', 'file_path']);

        $dikSummary = PublicInformation::where('is_published', true)
            ->where('classification', 'dikecualikan')
            ->orderByDesc('year')
            ->get(['id', 'title', 'exclusion_basis', 'exclusion_period', 'responsible_unit', 'year']);

        $tracked = null;
        if ($ticket !== '') {
            $found = InformationRequest::where('ticket_number', $ticket)->first();
            if ($found) {
                $tracked = [
                    'ticket_number' => $found->ticket_number,
                    'status' => $found->status,
                    'information_needed' => $found->information_needed,
                    'response_text' => $found->response_text,
                    'created_at' => $found->created_at?->toISOString(),
                    'responded_at' => $found->responded_at?->toISOString(),
                ];
            }
        }

        return Inertia::render('Public/Transparency/Ppid', [
            'dipItems' => $dipItems,
            'dikSummary' => $dikSummary,
            'tracked' => $tracked,
            'filters' => [
                'kategori' => $classification,
                'tiket' => $ticket,
            ],
        ]);
    }

    public function storeInfoRequest(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $villageId = $tenantContext->id();
        abort_if(! $villageId, 404);

        $validated = $request->validate([
            'requester_name' => ['required', 'string', 'max:150'],
            'requester_email' => ['nullable', 'email', 'max:150'],
            'requester_phone' => ['required', 'string', 'max:32'],
            'information_needed' => ['required', 'string', 'max:2000'],
            'purpose' => ['required', 'string', 'max:1000'],
        ]);

        $prefix = 'PPID-'.now()->format('Ymd').'-';
        $count = InformationRequest::withoutGlobalScope('village')
            ->where('village_id', $villageId)
            ->where('ticket_number', 'like', $prefix.'%')
            ->count();
        $ticket = $prefix.str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);

        InformationRequest::create([
            'village_id' => $villageId,
            'ticket_number' => $ticket,
            ...$validated,
            'status' => 'submitted',
        ]);

        return redirect()
            ->route('ppid.index', ['tiket' => $ticket])
            ->with('success', "Permohonan informasi berhasil dikirim dengan nomor tiket {$ticket}.");
    }

    public function jdih(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $type = trim((string) $request->query('jenis', ''));
        $year = trim((string) $request->query('tahun', ''));

        $documents = LegalDocument::where('is_published', true)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('number', 'like', "%{$search}%");
                });
            })
            ->when($type !== '', fn ($q) => $q->where('type', $type))
            ->when($year !== '', fn ($q) => $q->where('year', (int) $year))
            ->orderByDesc('year')
            ->orderByDesc('enacted_date')
            ->paginate(12)
            ->withQueryString();

        $years = LegalDocument::where('is_published', true)
            ->select('year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');

        return Inertia::render('Public/Transparency/Jdih', [
            'documents' => $documents,
            'years' => $years,
            'filters' => [
                'q' => $search,
                'jenis' => $type,
                'tahun' => $year,
            ],
        ]);
    }
}
