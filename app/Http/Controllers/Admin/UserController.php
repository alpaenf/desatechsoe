<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request, TenantContext $tenantContext): Response
    {
        $this->authorize('viewAny', User::class);
        $tenantId = $tenantContext->id();

        $users = User::with('roles:id,name')
            ->where('village_id', $tenantId)
            ->orderBy('name')
            ->paginate(15);

        $availableRoles = Role::where('name', '!=', 'platform_super_admin')
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'roles' => $availableRoles,
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $this->authorize('create', User::class);
        $tenantId = $tenantContext->id();

        $allowedRoles = Role::where('name', '!=', 'platform_super_admin')->pluck('name')->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:32'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in($allowedRoles)],
            'is_active' => ['boolean'],
        ]);

        $user = User::create([
            'village_id' => $tenantId,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        $user->syncRoles([$validated['role']]);

        $this->auditLogger->log(
            action: 'user.created',
            description: 'Menambahkan pengguna: '.$user->name.' ('.$validated['role'].')',
            auditable: $user,
            newValues: ['name' => $user->name, 'email' => $user->email, 'role' => $validated['role'], 'is_active' => $user->is_active],
        );

        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $allowedRoles = Role::where('name', '!=', 'platform_super_admin')->pluck('name')->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:32'],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in($allowedRoles)],
            'is_active' => ['boolean'],
        ]);

        $old = [
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,
            'role' => $user->getRoleNames()->first(),
        ];

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? $user->is_active),
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);
        $user->syncRoles([$validated['role']]);

        $this->auditLogger->log(
            action: 'user.updated',
            description: 'Memperbarui pengguna: '.$user->name,
            auditable: $user,
            oldValues: $old,
            newValues: ['name' => $user->name, 'email' => $user->email, 'role' => $validated['role'], 'is_active' => $user->is_active],
        );

        return back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);
        $name = $user->name;
        $user->delete();

        $this->auditLogger->log(
            action: 'user.deleted',
            description: 'Menghapus pengguna: '.$name,
            auditable: $user,
            oldValues: ['name' => $name],
        );

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }
}
