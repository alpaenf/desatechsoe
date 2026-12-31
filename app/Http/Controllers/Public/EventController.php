<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(Request $request): Response
    {
        $status = trim((string) $request->query('status', ''));

        $events = Event::query()
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'ongoing' THEN 0 WHEN status = 'upcoming' THEN 1 ELSE 2 END")
            ->orderBy('start_date')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Public/Events/Index', [
            'events' => $events,
            'filters' => [
                'status' => $status,
            ],
        ]);
    }

    public function show(string $slug): Response
    {
        $event = Event::with('author:id,name')->where('slug', $slug)->firstOrFail();

        return Inertia::render('Public/Events/Show', [
            'event' => $event,
        ]);
    }
}
