<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\NotificationTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('notifications.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        return Inertia::render('Admin/Notifications/Index', [
            'notifications' => AppNotification::latest()->paginate(20),
            'unreadCount' => AppNotification::where('is_read', false)->count(),
            'templates' => NotificationTemplate::orderBy('event_key')->get(),
        ]);
    }

    public function markRead(Request $request, AppNotification $notification): RedirectResponse
    {
        abort_unless($request->user()->can('notifications.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        $notification->update(['is_read' => true, 'read_at' => now()]);

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('notifications.manage') || $request->user()->isPlatformSuperAdmin(), 403);
        AppNotification::where('is_read', false)->update(['is_read' => true, 'read_at' => now()]);

        return back()->with('success', 'Seluruh notifikasi ditandai sudah dibaca.');
    }

    public function updateTemplate(Request $request, NotificationTemplate $template): RedirectResponse
    {
        abort_unless($request->user()->can('notifications.manage') || $request->user()->isPlatformSuperAdmin(), 403);

        $validated = $request->validate([
            'subject' => ['nullable', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ]);

        $template->update($validated);

        return back()->with('success', 'Template pesan notifikasi berhasil disimpan.');
    }
}
