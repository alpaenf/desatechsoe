<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Survey;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SurveyController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('surveys.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $surveys = Survey::withCount('responses')
            ->withAvg('responses', 'rating')
            ->with(['responses' => fn ($q) => $q->latest('created_at')->limit(10)])
            ->latest()
            ->get();

        return Inertia::render('Admin/Surveys/Index', [
            'surveys' => $surveys,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('surveys.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ]);

        $survey = Survey::create($validated);
        $this->auditLogger->log('survey.created', 'Membuat survei: '.$survey->title, $survey);

        return back()->with('success', 'Survei kepuasan berhasil dibuat.');
    }

    public function toggleActive(Request $request, Survey $survey): RedirectResponse
    {
        abort_unless($request->user()->can('surveys.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        $survey->update(['is_active' => ! $survey->is_active]);

        return back()->with('success', 'Status survei diperbarui.');
    }

    public function destroy(Request $request, Survey $survey): RedirectResponse
    {
        abort_unless($request->user()->can('surveys.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        $survey->delete();

        return back()->with('success', 'Survei berhasil dihapus.');
    }
}
