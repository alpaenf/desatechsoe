<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\GuestbookEntry;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ParticipationController extends Controller
{
    public function complaints(Request $request): Response
    {
        $ticket = strtoupper(trim((string) $request->query('tiket', '')));
        $tracked = null;

        if ($ticket !== '') {
            $found = Complaint::where('ticket_number', $ticket)->first();
            if ($found) {
                $tracked = [
                    'ticket_number' => $found->ticket_number,
                    'type' => $found->type,
                    'category' => $found->category,
                    'title' => $found->title,
                    'status' => $found->status,
                    'admin_response' => $found->admin_response,
                    'created_at' => $found->created_at?->toISOString(),
                    'responded_at' => $found->responded_at?->toISOString(),
                ];
            }
        }

        return Inertia::render('Public/Participation/Complaints', [
            'ticketQuery' => $ticket,
            'tracked' => $tracked,
        ]);
    }

    public function storeComplaint(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $villageId = $tenantContext->id();
        abort_if(! $villageId, 404);

        $validated = $request->validate([
            'type' => ['required', Rule::in(['pengaduan', 'aspirasi'])],
            'category' => ['required', Rule::in(['infrastruktur', 'pelayanan', 'kebersihan', 'keamanan', 'sosial', 'pembangunan', 'lainnya'])],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:3000'],
            'location' => ['nullable', 'string', 'max:200'],
            'is_anonymous' => ['boolean'],
            'reporter_name' => ['required_unless:is_anonymous,true', 'nullable', 'string', 'max:150'],
            'reporter_phone' => ['nullable', 'string', 'max:32'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $path = null;
        $origName = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $path = $file->store("private/villages/{$villageId}/complaints", 'local');
            $origName = $file->getClientOriginalName();
        }

        $prefix = 'ADU-'.now()->format('Ymd').'-';
        $count = Complaint::withoutGlobalScope('village')
            ->withTrashed()
            ->where('village_id', $villageId)
            ->where('ticket_number', 'like', $prefix.'%')
            ->count();
        $ticket = $prefix.str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);

        $isAnon = (bool) ($validated['is_anonymous'] ?? false);

        Complaint::create([
            'village_id' => $villageId,
            'ticket_number' => $ticket,
            'type' => $validated['type'],
            'category' => $validated['category'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'location' => $validated['location'] ?? null,
            'is_anonymous' => $isAnon,
            'reporter_name' => $isAnon ? null : ($validated['reporter_name'] ?? null),
            'reporter_phone' => $isAnon ? null : ($validated['reporter_phone'] ?? null),
            'attachment_path' => $path,
            'attachment_name' => $origName,
            'status' => 'submitted',
        ]);

        return redirect()
            ->route('complaints.index', ['tiket' => $ticket])
            ->with('success', "Laporan berhasil dikirim dengan nomor tiket {$ticket}.");
    }

    public function surveys(): Response
    {
        $survey = Survey::where('is_active', true)->latest()->first();

        $stats = null;
        if ($survey) {
            $total = $survey->responses()->count();
            $avg = $total > 0 ? round((float) $survey->responses()->avg('rating'), 2) : 0;
            $satisfied = $total > 0 ? $survey->responses()->where('rating', '>=', 4)->count() : 0;

            $stats = [
                'total' => $total,
                'average' => $avg,
                'satisfaction_pct' => $total > 0 ? round(($satisfied / $total) * 100) : 0,
            ];
        }

        return Inertia::render('Public/Participation/Surveys', [
            'survey' => $survey,
            'stats' => $stats,
        ]);
    }

    public function storeSurveyResponse(Request $request, Survey $survey, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($survey->is_active, 404);

        $validated = $request->validate([
            'respondent_name' => ['nullable', 'string', 'max:120'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'service_aspect' => ['nullable', 'string', 'max:100'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        SurveyResponse::create([
            'village_id' => $tenantContext->id(),
            'survey_id' => $survey->id,
            ...$validated,
        ]);

        return back()->with('success', 'Terima kasih, penilaian kepuasan Anda sudah kami catat.');
    }

    public function guestbook(): Response
    {
        return Inertia::render('Public/Participation/Guestbook');
    }

    public function storeGuestbook(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'institution' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:32'],
            'purpose' => ['required', 'string', 'max:255'],
            'visit_target' => ['nullable', 'string', 'max:150'],
            'visit_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        GuestbookEntry::create([
            'village_id' => $tenantContext->id(),
            ...$validated,
        ]);

        return back()->with('success', 'Terima kasih, kunjungan Anda sudah tercatat di buku tamu kantor desa.');
    }
}
