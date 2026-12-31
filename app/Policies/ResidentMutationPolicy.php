<?php

namespace App\Policies;

use App\Models\ResidentMutation;
use App\Models\User;

class ResidentMutationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('mutations.view');
    }

    public function create(User $user): bool
    {
        return $user->can('mutations.manage');
    }

    public function update(User $user, ResidentMutation $mutation): bool
    {
        return $user->belongsToVillage($mutation->village_id) && $user->can('mutations.manage');
    }
}
