<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\LetterRequest;
use App\Models\LetterRequestDocument;
use App\Models\LetterRequestLog;
use App\Models\LetterType;
use App\Models\Resident;
use App\Services\LetterService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterServiceController extends Controller
{
    public function __construct(private LetterService $letterService) {}

    public function index(): Response
    {
        $letterTypes = LetterType::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get([
                'id', 'name', 'slug', 'category', 'description',
                'requirements', 'estimated_days', 'requires_kades_approval',
            ]);

        return Inertia::render('Public/Letters/Index', [
            'letterTypes' => $letterTypes,
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $village = $tenantContext->village();
        abort_if(! $village, 404);

        $validated = $request->validate([
            'letter_type_id' => [
                'required',
                Rule::exists('letter_types', 'id')->where('village_id', $village->id)->where('is_active', true),
            ],
            'applicant_name' => ['required', 'string', 'max:150'],
            'applicant_nik' => ['required', 'digits:16'],
            'applicant_phone' => ['required', 'string', 'max:32'],
            'applicant_birth_place' => ['nullable', 'string', 'max:120'],
            'applicant_birth_date' => ['nullable', 'date'],
            'applicant_gender' => ['nullable', Rule::in(['L', 'P'])],
            'applicant_occupation' => ['nullable', 'string', 'max:120'],
            'applicant_address' => ['required', 'string', 'max:500'],
            'purpose' => ['required', 'string', 'max:255'],
            'additional_notes' => ['nullable', 'string', 'max:1000'],
            'attachments' => ['nullable', 'array', 'max:3'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
        ]);

        $ticket = DB::transaction(function () use ($request, $validated, $village) {
            $resident = Resident::where('nik', $validated['applicant_nik'])->first();
            $ticketNumber = $this->letterService->generateTicketNumber($village->id);

            $letterRequest = LetterRequest::create([
                'village_id' => $village->id,
                'letter_type_id' => $validated['letter_type_id'],
                'resident_id' => $resident?->id,
                'user_id' => $request->user()?->id,
                'ticket_number' => $ticketNumber,
                'applicant_name' => $validated['applicant_name'],
                'applicant_nik' => $validated['applicant_nik'],
                'applicant_phone' => $validated['applicant_phone'],
                'applicant_birth_place' => $validated['applicant_birth_place'] ?? $resident?->birth_place,
                'applicant_birth_date' => $validated['applicant_birth_date'] ?? $resident?->birth_date,
                'applicant_gender' => $validated['applicant_gender'] ?? $resident?->gender,
                'applicant_occupation' => $validated['applicant_occupation'] ?? $resident?->occupation,
                'applicant_address' => $validated['applicant_address'],
                'purpose' => $validated['purpose'],
                'additional_notes' => $validated['additional_notes'] ?? null,
                'status' => 'submitted',
            ]);

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store("private/villages/{$village->id}/letters/{$letterRequest->id}", 'local');
                    LetterRequestDocument::create([
                        'village_id' => $village->id,
                        'letter_request_id' => $letterRequest->id,
                        'original_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                    ]);
                }
            }

            LetterRequestLog::create([
                'village_id' => $village->id,
                'letter_request_id' => $letterRequest->id,
                'user_id' => $request->user()?->id,
                'status' => 'submitted',
                'note' => 'Permohonan surat dikirim oleh warga.',
            ]);

            return $ticketNumber;
        });

        return redirect()
            ->route('letters.track', ['tiket' => $ticket])
            ->with('success', "Permohonan berhasil dikirim dengan nomor tiket {$ticket}. Simpan nomor tiket ini untuk memantau status.");
    }

    public function track(Request $request): Response
    {
        $ticket = strtoupper(trim((string) $request->query('tiket', '')));
        $letter = null;
        $result = null;

        if ($ticket !== '') {
            $letter = LetterRequest::with(['letterType:id,name,estimated_days', 'logs' => fn ($q) => $q->orderByDesc('created_at')])
                ->where('ticket_number', $ticket)
                ->first();

            if ($letter) {
                $result = [
                    'ticket_number' => $letter->ticket_number,
                    'letter_type' => $letter->letterType->name,
                    'estimated_days' => $letter->letterType->estimated_days,
                    'applicant_name' => $letter->applicant_name,
                    'masked_nik' => $this->maskNikForPublicTracking($letter->applicant_nik),
                    'letter_number' => $letter->letter_number,
                    'status' => $letter->status,
                    'staff_notes' => $letter->staff_notes,
                    'created_at' => $letter->created_at?->toISOString(),
                    'completed_at' => $letter->completed_at?->toISOString(),
                    'logs' => $letter->logs->map(fn ($log) => [
                        'status' => $log->status,
                        'note' => $log->note,
                        'created_at' => $log->created_at?->toISOString(),
                    ])->values(),
                ];
            }
        }

        return Inertia::render('Public/Letters/Track', [
            'ticketQuery' => $ticket,
            'result' => $result,
            'isPrintUnlocked' => $letter !== null
                && in_array($letter->status, ['approved', 'completed'], true)
                && $this->hasValidPrintSession($request, $letter),
        ]);
    }

    public function verifyForPrint(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ticket_number' => ['required', 'string', 'max:64'],
            'nik_last4' => ['required', 'digits:4'],
        ], [
            'nik_last4.required' => 'Masukkan 4 digit terakhir NIK pemohon.',
            'nik_last4.digits' => 'Harus berupa tepat 4 angka terakhir dari NIK.',
        ]);

        $ticket = strtoupper(trim($validated['ticket_number']));
        $letter = LetterRequest::where('ticket_number', $ticket)->first();

        if (! $letter || ! in_array($letter->status, ['approved', 'completed'], true)) {
            return back()->withErrors([
                'nik_last4' => 'Surat untuk nomor tiket ini belum tersedia untuk diunduh.',
            ]);
        }

        $actualLast4 = substr((string) $letter->applicant_nik, -4);
        if (strlen($actualLast4) !== 4 || ! hash_equals($actualLast4, $validated['nik_last4'])) {
            return back()->withErrors([
                'nik_last4' => '4 digit terakhir NIK tidak cocok dengan data pemohon.',
            ]);
        }

        $request->session()->put("verified_letter_ids.{$letter->id}", now()->addMinutes(30)->timestamp);

        return redirect()->route('letters.public.print', ['ticket' => $letter->ticket_number]);
    }

    public function publicPrint(Request $request, string $ticket, TenantContext $tenantContext): Response|RedirectResponse
    {
        $normalized = strtoupper(trim($ticket));
        $letter = LetterRequest::with(['letterType', 'archive'])
            ->where('ticket_number', $normalized)
            ->firstOrFail();

        if (! in_array($letter->status, ['approved', 'completed'], true)) {
            return redirect()
                ->route('letters.track', ['tiket' => $normalized])
                ->with('error', 'Surat belum selesai diproses dan belum dapat diunduh.');
        }

        if (! $this->hasValidPrintSession($request, $letter)) {
            return redirect()
                ->route('letters.track', ['tiket' => $normalized])
                ->with('error', 'Masukkan 4 digit terakhir NIK terlebih dahulu untuk membuka salinan surat.');
        }

        $village = $tenantContext->village();
        $rawContent = $letter->archive?->rendered_content
            ?? $this->letterService->renderTemplate($letter->letterType, $letter, $village);
        $content = $letter->letterType->is_html
            ? $this->letterService->sanitizeTemplateHtml($rawContent)
            : $rawContent;

        $signatureUrl = null;
        if ($letter->letterType->signature_image_path && Storage::disk('local')->exists($letter->letterType->signature_image_path)) {
            $signatureUrl = URL::temporarySignedRoute(
                'letters.public.signature',
                now()->addMinutes(15),
                ['ticket' => $letter->ticket_number]
            );
        }

        return Inertia::render('Public/Letters/Print', [
            'letter' => [
                'ticket_number' => $letter->ticket_number,
                'letter_number' => $letter->letter_number,
                'verification_code' => $letter->verification_code,
                'approved_at' => $letter->approved_at?->toISOString(),
                'status' => $letter->status,
                'letter_type' => [
                    'name' => $letter->letterType->name,
                    'is_html' => (bool) $letter->letterType->is_html,
                    'signer_title' => $letter->letterType->signer_title,
                    'signer_name' => $letter->letterType->signer_name,
                    'signature_url' => $signatureUrl,
                ],
                'archive' => $letter->archive ? [
                    'issued_date' => $letter->archive->issued_date?->toDateString() ?? now()->toDateString(),
                    'signed_by_name' => $letter->archive->signed_by_name,
                    'verification_code' => $letter->archive->verification_code,
                ] : null,
            ],
            'village' => $village->only([
                'name', 'district', 'regency', 'province', 'address',
                'postal_code', 'phone', 'email', 'village_head_name', 'logo_url', 'service_hours',
            ]),
            'content' => $content,
        ]);
    }

    public function publicSignature(Request $request, string $ticket): StreamedResponse
    {
        $normalized = strtoupper(trim($ticket));
        $letter = LetterRequest::with('letterType')
            ->where('ticket_number', $normalized)
            ->firstOrFail();

        abort_unless(in_array($letter->status, ['approved', 'completed'], true), 403);
        abort_unless($this->hasValidPrintSession($request, $letter), 403);
        abort_unless(
            $letter->letterType->signature_image_path
            && Storage::disk('local')->exists($letter->letterType->signature_image_path),
            404
        );

        return Storage::disk('local')->response($letter->letterType->signature_image_path);
    }

    private function hasValidPrintSession(Request $request, LetterRequest $letter): bool
    {
        $expiresAt = (int) $request->session()->get("verified_letter_ids.{$letter->id}", 0);

        return $expiresAt > now()->timestamp;
    }

    private function maskNikForPublicTracking(?string $nik): string
    {
        if (! $nik || strlen($nik) < 4) {
            return '****************';
        }

        return substr($nik, 0, 4).str_repeat('*', max(4, strlen($nik) - 4));
    }
}
