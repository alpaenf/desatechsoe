<?php

namespace App\Policies;

use App\Models\Official;
use App\Models\User;

class OfficialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('officials.view');
    }

    public function view(User $user, Official $official): bool
    {
        return $user->belongsToVillage($official->village_id) && $user->can('officials.view');
    }

    public function create(User $user): bool
    {
        return $user->can('officials.manage');
    }

    public function update(User $user, Official $official): bool
    {
        return $user->belongsToVillage($official->village_id) && $user->can('officials.manage');
    }

    public function delete(User $user, Official $official): bool
    {
        return $user->belongsToVillage($official->village_id) && $user->can('officials.manage');
    }
}
