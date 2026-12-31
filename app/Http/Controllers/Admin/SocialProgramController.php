<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SocialProgram;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SocialProgramController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('social.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        return Inertia::render('Admin/Social/Index', [
            'programs' => SocialProgram::latest()->paginate(15),
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($request->user()->can('social.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'kind' => ['required', Rule::in(['bantuan', 'csr', 'sosial'])],
            'title' => ['required', 'string', 'max:200'],
            'source' => ['nullable', 'string', 'max:180'],
            'period' => ['nullable', 'string', 'max:100'],
            'target_criteria' => ['nullable', 'string', 'max:1500'],
            'location' => ['nullable', 'string', 'max:180'],
            'assistance_value' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['planned', 'ongoing', 'completed'])],
            'notes' => ['nullable', 'string', 'max:1500'],
            'is_published' => ['boolean'],
            'document' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $path = null;
        if ($request->hasFile('document')) {
            $path = $request->file('document')->store("villages/{$tenantContext->id()}/social", 'public');
        }
        unset($validated['document']);

        $program = SocialProgram::create([
            'village_id' => $tenantContext->id(),
            'document_path' => $path,
            ...$validated,
        ]);

        $this->auditLogger->log('social_program.created', 'Menambahkan program sosial/CSR: '.$program->title, $program);

        return back()->with('success', 'Program sosial/CSR berhasil ditambahkan.');
    }

    public function destroy(Request $request, SocialProgram $socialProgram): RedirectResponse
    {
        abort_unless($request->user()->can('social.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        if ($socialProgram->document_path) {
            Storage::disk('public')->delete($socialProgram->document_path);
        }
        $socialProgram->delete();

        return back()->with('success', 'Program sosial/CSR berhasil dihapus.');
    }
}
