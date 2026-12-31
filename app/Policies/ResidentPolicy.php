<?php

namespace App\Policies;

use App\Models\Resident;
use App\Models\User;

class ResidentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('population.view');
    }

    public function view(User $user, Resident $resident): bool
    {
        return $user->belongsToVillage($resident->village_id) && $user->can('population.view');
    }

    public function create(User $user): bool
    {
        return $user->can('population.create');
    }

    public function update(User $user, Resident $resident): bool
    {
        return $user->belongsToVillage($resident->village_id) && $user->can('population.update');
    }

    public function delete(User $user, Resident $resident): bool
    {
        return $user->belongsToVillage($resident->village_id) && $user->can('population.delete');
    }

    public function export(User $user): bool
    {
        return $user->can('population.export');
    }

    public function import(User $user): bool
    {
        return $user->can('population.import');
    }
}
