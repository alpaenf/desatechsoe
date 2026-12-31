<?php

namespace App\Policies;

use App\Models\Institution;
use App\Models\User;

class InstitutionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('institutions.view');
    }

    public function view(User $user, Institution $institution): bool
    {
        return $user->belongsToVillage($institution->village_id) && $user->can('institutions.view');
    }

    public function create(User $user): bool
    {
        return $user->can('institutions.manage');
    }

    public function update(User $user, Institution $institution): bool
    {
        return $user->belongsToVillage($institution->village_id) && $user->can('institutions.manage');
    }

    public function delete(User $user, Institution $institution): bool
    {
        return $user->belongsToVillage($institution->village_id) && $user->can('institutions.manage');
    }
}
