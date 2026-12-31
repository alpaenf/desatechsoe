<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Event;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Event::class);

        $status = trim((string) $request->query('status', ''));

        $events = Event::when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('start_date')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Admin/Events/Index', [
            'events' => $events,
            'filters' => ['status' => $status],
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('create', Event::class);
        $villageId = $tenantContext->id();

        $validated = $this->validateEvent($request);
        $publishAnnouncement = (bool) ($validated['publish_announcement'] ?? false);
        unset($validated['publish_announcement']);

        $event = Event::create([
            ...$validated,
            'slug' => $this->uniqueSlug($validated['title'], $villageId),
            'author_id' => $request->user()->id,
        ]);
        $this->syncEventAnnouncement($event, $request->user()->id, $publishAnnouncement);

        $this->auditLogger->log(
            action: 'event.created',
            description: 'Menambahkan agenda: '.$event->title,
            auditable: $event,
            newValues: $validated,
        );

        return back()->with(
            'success',
            $publishAnnouncement
                ? 'Agenda kegiatan berhasil ditambahkan dan ditayangkan di Pengumuman.'
                : 'Agenda kegiatan berhasil ditambahkan.'
        );
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('update', $event);

        $validated = $this->validateEvent($request);
        $publishAnnouncement = (bool) ($validated['publish_announcement'] ?? false);
        unset($validated['publish_announcement']);

        $old = $event->only(['title', 'location', 'start_date', 'status']);
        $event->update($validated);
        $this->syncEventAnnouncement($event->fresh(), $request->user()->id, $publishAnnouncement);

        $this->auditLogger->log(
            action: 'event.updated',
            description: 'Memperbarui agenda: '.$event->title,
            auditable: $event,
            oldValues: $old,
            newValues: $validated,
        );

        return back()->with('success', 'Agenda kegiatan berhasil diperbarui.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        $this->authorize('delete', $event);
        $title = $event->title;
        Announcement::withoutGlobalScope('village')
            ->where('village_id', $event->village_id)
            ->where('slug', 'agenda-'.$event->id)
            ->delete();
        $event->delete();

        $this->auditLogger->log(
            action: 'event.deleted',
            description: 'Menghapus agenda: '.$title,
            auditable: $event,
            oldValues: ['title' => $title],
        );

        return back()->with('success', 'Agenda kegiatan berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateEvent(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'location' => ['required', 'string', 'max:200'],
            'person_in_charge' => ['nullable', 'string', 'max:120'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'start_time' => ['nullable', 'string', 'max:10'],
            'end_time' => ['nullable', 'string', 'max:10'],
            'status' => ['required', Rule::in(['upcoming', 'ongoing', 'completed', 'cancelled'])],
            'publish_announcement' => ['boolean'],
        ]);
    }

    private function syncEventAnnouncement(Event $event, int $authorId, bool $publishAnnouncement): void
    {
        $slug = 'agenda-'.$event->id;
        $isActive = in_array($event->status, ['upcoming', 'ongoing'], true);

        if (! $publishAnnouncement || ! $isActive) {
            Announcement::withoutGlobalScope('village')
                ->where('village_id', $event->village_id)
                ->where('slug', $slug)
                ->delete();

            return;
        }

        $lines = array_filter([
            $event->start_date ? 'Tanggal: '.$event->start_date->translatedFormat('d F Y') : null,
            $event->start_time ? 'Waktu: '.substr((string) $event->start_time, 0, 5).' WIB' : null,
            $event->location ? 'Lokasi: '.$event->location : null,
            $event->person_in_charge ? 'Penanggung jawab: '.$event->person_in_charge : null,
            $event->description ? "\n".$event->description : null,
        ]);

        $existing = Announcement::withTrashed()
            ->withoutGlobalScope('village')
            ->where('village_id', $event->village_id)
            ->where('slug', $slug)
            ->first();

        $payload = [
            'author_id' => $authorId,
            'title' => 'Agenda: '.$event->title,
            'category' => 'kegiatan',
            'content' => implode("\n", $lines),
            'is_pinned' => false,
            'status' => 'published',
            'published_at' => $existing?->published_at ?? now(),
            'expires_at' => ($event->end_date ?? $event->start_date)?->toDateString(),
        ];

        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            $existing->update($payload);
        } else {
            Announcement::create([
                'village_id' => $event->village_id,
                'slug' => $slug,
                ...$payload,
            ]);
        }
    }

    private function uniqueSlug(string $title, int $villageId): string
    {
        $base = Str::slug($title) ?: 'agenda';
        $slug = $base;
        $counter = 2;

        while (Event::withoutGlobalScope('village')->withTrashed()->where('village_id', $villageId)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
