<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request, TenantContext $tenantContext): Response
    {
        $this->authorize('viewAny', AuditLog::class);

        $search = trim((string) $request->query('q', ''));
        $action = trim((string) $request->query('action', ''));
        $tenantId = $tenantContext->id();

        $query = AuditLog::with(['user:id,name,email', 'village:id,name'])
            ->when($tenantId !== null, fn ($q) => $q->where('village_id', $tenantId))
            ->when($search !== '', fn ($q) => $q->where('description', 'like', "%{$search}%"))
            ->when($action !== '', fn ($q) => $q->where('action', $action))
            ->latest('created_at');

        $logs = $query->paginate(20)->withQueryString();

        $actions = AuditLog::query()
            ->when($tenantId !== null, fn ($q) => $q->where('village_id', $tenantId))
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return Inertia::render('Admin/AuditLogs/Index', [
            'logs' => $logs,
            'actions' => $actions,
            'filters' => [
                'q' => $search,
                'action' => $action,
            ],
        ]);
    }
}
