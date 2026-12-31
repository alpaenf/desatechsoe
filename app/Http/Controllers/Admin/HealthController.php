<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\HealthMeasurement;
use App\Models\PosyanduActivity;
use App\Models\PosyanduCadre;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HealthController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('health.view') || $request->user()->isPlatformSuperAdmin(), 403);

        return Inertia::render('Admin/Health/Index', [
            'activities' => PosyanduActivity::orderByDesc('activity_date')->get(),
            'cadres' => PosyanduCadre::orderBy('name')->get(),
            'measurements' => HealthMeasurement::with('activity:id,title')
                ->orderByDesc('measured_at')
                ->paginate(20),
        ]);
    }

    public function storeActivity(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($request->user()->can('health.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'location' => ['nullable', 'string', 'max:180'],
            'activity_date' => ['required', 'date'],
            'activity_time' => ['nullable', 'string', 'max:60'],
            'target_group' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1500'],
            'attendance_count' => ['nullable', 'integer', 'min:0'],
            'is_published' => ['boolean'],
            'publish_announcement' => ['boolean'],
        ]);

        $publishAnnouncement = (bool) ($validated['publish_announcement'] ?? true);
        unset($validated['publish_announcement']);

        $act = PosyanduActivity::create(['village_id' => $tenantContext->id(), ...$validated]);
        $this->syncPosyanduAnnouncement($act, $request->user()->id, $publishAnnouncement);
        $this->auditLogger->log('posyandu.activity_created', 'Menambahkan jadwal Posyandu: '.$act->title, $act);

        return back()->with(
            'success',
            $act->is_published && $publishAnnouncement
                ? 'Jadwal Posyandu berhasil ditambahkan dan ditayangkan di Pengumuman.'
                : 'Jadwal kegiatan Posyandu berhasil ditambahkan.'
        );
    }

    public function updateActivity(Request $request, PosyanduActivity $activity): RedirectResponse
    {
        abort_unless($request->user()->can('health.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'location' => ['nullable', 'string', 'max:180'],
            'activity_date' => ['required', 'date'],
            'activity_time' => ['nullable', 'string', 'max:60'],
            'target_group' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1500'],
            'attendance_count' => ['nullable', 'integer', 'min:0'],
            'is_published' => ['boolean'],
            'publish_announcement' => ['boolean'],
        ]);

        $publishAnnouncement = (bool) ($validated['publish_announcement'] ?? true);
        unset($validated['publish_announcement']);

        $activity->update($validated);
        $this->syncPosyanduAnnouncement($activity->fresh(), $request->user()->id, $publishAnnouncement);
        $this->auditLogger->log('posyandu.activity_updated', 'Memperbarui jadwal Posyandu: '.$activity->title, $activity);

        return back()->with('success', 'Jadwal kegiatan Posyandu berhasil diperbarui.');
    }

    private function syncPosyanduAnnouncement(PosyanduActivity $act, int $authorId, bool $publishAnnouncement): void
    {
        $slug = 'posyandu-'.$act->id;

        if (! $act->is_published || ! $publishAnnouncement) {
            Announcement::withoutGlobalScope('village')
                ->where('village_id', $act->village_id)
                ->where('slug', $slug)
                ->delete();

            return;
        }

        $lines = array_filter([
            $act->activity_date ? 'Tanggal: '.$act->activity_date->translatedFormat('d F Y') : null,
            $act->activity_time ? 'Waktu: '.$act->activity_time : null,
            $act->location ? 'Lokasi: '.$act->location : null,
            $act->target_group ? 'Sasaran: '.$act->target_group : null,
            $act->description ? "\n".$act->description : null,
        ]);

        $existing = Announcement::withTrashed()
            ->withoutGlobalScope('village')
            ->where('village_id', $act->village_id)
            ->where('slug', $slug)
            ->first();

        $payload = [
            'author_id' => $authorId,
            'title' => 'Jadwal Posyandu: '.$act->title,
            'category' => 'kegiatan',
            'content' => implode("\n", $lines) ?: 'Kegiatan Posyandu dijadwalkan untuk masyarakat desa.',
            'is_pinned' => false,
            'status' => 'published',
            'published_at' => $existing?->published_at ?? now(),
            'expires_at' => $act->activity_date?->toDateString(),
        ];

        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            $existing->update($payload);
        } else {
            Announcement::create([
                'village_id' => $act->village_id,
                'slug' => $slug,
                ...$payload,
            ]);
        }
    }

    public function destroyActivity(Request $request, PosyanduActivity $activity): RedirectResponse
    {
        abort_unless($request->user()->can('health.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        Announcement::withoutGlobalScope('village')
            ->where('village_id', $activity->village_id)
            ->where('slug', 'posyandu-'.$activity->id)
            ->delete();
        $activity->delete();

        return back()->with('success', 'Jadwal kegiatan Posyandu berhasil dihapus.');
    }

    public function storeCadre(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($request->user()->can('health.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'role_title' => ['required', 'string', 'max:120'],
            'unit_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:32'],
            'is_active' => ['boolean'],
        ]);

        PosyanduCadre::create(['village_id' => $tenantContext->id(), ...$validated]);

        return back()->with('success', 'Data kader Posyandu berhasil ditambahkan.');
    }

    public function destroyCadre(Request $request, PosyanduCadre $cadre): RedirectResponse
    {
        abort_unless($request->user()->can('health.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        $cadre->delete();

        return back()->with('success', 'Data kader Posyandu berhasil dihapus.');
    }

    public function storeMeasurement(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($request->user()->can('health.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'posyandu_activity_id' => ['nullable', 'exists:posyandu_activities,id'],
            'subject_code' => ['required', 'string', 'max:64'],
            'subject_name' => ['required', 'string', 'max:150'],
            'age_months' => ['nullable', 'integer', 'min:0', 'max:240'],
            'gender' => ['nullable', 'in:L,P'],
            'weight_kg' => ['nullable', 'numeric', 'min:0', 'max:250'],
            'height_cm' => ['nullable', 'numeric', 'min:0', 'max:250'],
            'nutrition_status' => ['nullable', 'string', 'max:60'],
            'measured_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $m = HealthMeasurement::create([
            'village_id' => $tenantContext->id(),
            'recorded_by' => $request->user()->id,
            ...$validated,
        ]);

        $this->auditLogger->log('health.measurement_recorded', 'Mencatat pengukuran Posyandu kode '.$m->subject_code, $m);

        return back()->with('success', 'Data pengukuran kesehatan (privat) berhasil dicatat.');
    }

    public function destroyMeasurement(Request $request, HealthMeasurement $measurement): RedirectResponse
    {
        abort_unless($request->user()->can('health.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        $measurement->delete();

        return back()->with('success', 'Data pengukuran berhasil dihapus.');
    }
}
