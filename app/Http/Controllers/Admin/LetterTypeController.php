<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LetterType;
use App\Services\AuditLogger;
use App\Services\LetterService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterTypeController extends Controller
{
    public function __construct(
        private AuditLogger $auditLogger,
        private LetterService $letterService,
    ) {}

    public function index(TenantContext $tenantContext): Response
    {
        $this->authorize('viewAny', LetterType::class);

        $types = LetterType::withCount('requests')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $village = $tenantContext->village();

        return Inertia::render('Admin/Letters/Types', [
            'letterTypes' => $types,
            'village' => $village?->only([
                'name', 'district', 'regency', 'province', 'address', 'postal_code', 'phone', 'email', 'village_head_name', 'logo_url',
            ]),
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('create', LetterType::class);
        $villageId = $tenantContext->id();

        $validated = $this->validateType($request);
        $isHtml = (bool) ($validated['is_html'] ?? false);
        $validated['template_body'] = $isHtml
            ? $this->letterService->sanitizeTemplateHtml($validated['template_body'])
            : $validated['template_body'];

        $sigPath = null;
        if ($request->hasFile('signature_image')) {
            $sigPath = $request->file('signature_image')->store("private/villages/{$villageId}/signatures", 'local');
        }
        unset($validated['signature_image'], $validated['remove_signature']);

        $type = LetterType::create([
            ...$validated,
            'is_html' => $isHtml,
            'signature_image_path' => $sigPath,
            'slug' => $this->uniqueSlug($validated['name'], $villageId),
        ]);

        $this->auditLogger->log(
            action: 'letter_type.created',
            description: 'Menambahkan jenis surat: '.$type->name,
            auditable: $type,
        );

        return back()->with('success', 'Jenis surat berhasil ditambahkan.');
    }

    public function update(Request $request, LetterType $letterType): RedirectResponse
    {
        $this->authorize('update', $letterType);

        $validated = $this->validateType($request);
        $isHtml = (bool) ($validated['is_html'] ?? false);
        $validated['template_body'] = $isHtml
            ? $this->letterService->sanitizeTemplateHtml($validated['template_body'])
            : $validated['template_body'];

        $sigPath = $letterType->signature_image_path;
        if (! empty($validated['remove_signature']) && $sigPath) {
            Storage::disk('local')->delete($sigPath);
            $sigPath = null;
        }
        if ($request->hasFile('signature_image')) {
            if ($sigPath) {
                Storage::disk('local')->delete($sigPath);
            }
            $sigPath = $request->file('signature_image')->store("private/villages/{$letterType->village_id}/signatures", 'local');
        }
        unset($validated['signature_image'], $validated['remove_signature']);

        $letterType->update([
            ...$validated,
            'is_html' => $isHtml,
            'signature_image_path' => $sigPath,
        ]);

        $this->auditLogger->log(
            action: 'letter_type.updated',
            description: 'Memperbarui jenis surat: '.$letterType->name,
            auditable: $letterType,
        );

        return back()->with('success', 'Template jenis surat berhasil diperbarui.');
    }

    public function signature(LetterType $letterType): StreamedResponse
    {
        $this->authorize('viewAny', LetterType::class);
        abort_unless($letterType->signature_image_path && Storage::disk('local')->exists($letterType->signature_image_path), 404);

        return Storage::disk('local')->response($letterType->signature_image_path);
    }

    public function destroy(LetterType $letterType): RedirectResponse
    {
        $this->authorize('delete', $letterType);
        $name = $letterType->name;
        $letterType->delete();

        $this->auditLogger->log(
            action: 'letter_type.deleted',
            description: 'Menghapus jenis surat: '.$name,
            auditable: $letterType,
        );

        return back()->with('success', 'Jenis surat berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateType(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(['keterangan', 'pengantar', 'administrasi'])],
            'code' => ['required', 'string', 'max:24'],
            'number_format' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'requirements' => ['nullable', 'string', 'max:2000'],
            'template_body' => ['required', 'string'],
            'signer_title' => ['nullable', 'string', 'max:150'],
            'signer_name' => ['nullable', 'string', 'max:150'],
            'signature_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_signature' => ['nullable', 'boolean'],
            'is_html' => ['nullable', 'boolean'],
            'estimated_days' => ['required', 'integer', 'min:1', 'max:30'],
            'requires_kades_approval' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);
    }

    private function uniqueSlug(string $name, int $villageId): string
    {
        $base = Str::slug($name) ?: 'surat';
        $slug = $base;
        $counter = 2;

        while (LetterType::withoutGlobalScope('village')->withTrashed()->where('village_id', $villageId)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
