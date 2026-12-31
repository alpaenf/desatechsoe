<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Village;

class VillagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPlatformSuperAdmin();
    }

    public function view(User $user, Village $village): bool
    {
        return $user->belongsToVillage($village->id) && $user->can('settings.view');
    }

    public function create(User $user): bool
    {
        return $user->isPlatformSuperAdmin();
    }

    public function update(User $user, Village $village): bool
    {
        return $user->belongsToVillage($village->id) && $user->can('settings.manage');
    }

    public function delete(User $user, Village $village): bool
    {
        return $user->isPlatformSuperAdmin();
    }
}
