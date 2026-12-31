<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function edit(Request $request): Response
    {
        return Inertia::render('Admin/Profile/Edit', [
            'user' => $request->user()->only(['id', 'name', 'email', 'phone', 'last_login_at']),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        $old = $user->only(['name', 'email', 'phone']);
        $user->update($validated);

        $this->auditLogger->log(
            action: 'profile.updated',
            description: $user->name.' memperbarui profil akun.',
            auditable: $user,
            oldValues: $old,
            newValues: $validated,
        );

        return back()->with('success', 'Profil akun berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = $request->user();
        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->auditLogger->log(
            action: 'profile.password_updated',
            description: $user->name.' memperbarui kata sandi akun.',
            auditable: $user,
        );

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }
}
