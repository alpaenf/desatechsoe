<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.view');
    }

    public function view(User $user, User $target): bool
    {
        return $user->belongsToVillage($target->village_id) && $user->can('users.view');
    }

    public function create(User $user): bool
    {
        return $user->can('users.manage');
    }

    public function update(User $user, User $target): bool
    {
        if ($target->isPlatformSuperAdmin() && ! $user->isPlatformSuperAdmin()) {
            return false;
        }

        return $user->belongsToVillage($target->village_id) && $user->can('users.manage');
    }

    public function delete(User $user, User $target): bool
    {
        if ($user->id === $target->id) {
            return false;
        }

        if ($target->isPlatformSuperAdmin() && ! $user->isPlatformSuperAdmin()) {
            return false;
        }

        return $user->belongsToVillage($target->village_id) && $user->can('users.manage');
    }
}
