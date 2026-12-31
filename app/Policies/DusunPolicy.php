<?php

namespace App\Policies;

use App\Models\Dusun;
use App\Models\User;

class DusunPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('territory.view');
    }

    public function view(User $user, Dusun $dusun): bool
    {
        return $user->belongsToVillage($dusun->village_id) && $user->can('territory.view');
    }

    public function create(User $user): bool
    {
        return $user->can('territory.manage');
    }

    public function update(User $user, Dusun $dusun): bool
    {
        return $user->belongsToVillage($dusun->village_id) && $user->can('territory.manage');
    }

    public function delete(User $user, Dusun $dusun): bool
    {
        return $user->belongsToVillage($dusun->village_id) && $user->can('territory.manage');
    }
}
