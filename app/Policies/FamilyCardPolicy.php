<?php

namespace App\Policies;

use App\Models\FamilyCard;
use App\Models\User;

class FamilyCardPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('families.view');
    }

    public function view(User $user, FamilyCard $familyCard): bool
    {
        return $user->belongsToVillage($familyCard->village_id) && $user->can('families.view');
    }

    public function create(User $user): bool
    {
        return $user->can('families.manage');
    }

    public function update(User $user, FamilyCard $familyCard): bool
    {
        return $user->belongsToVillage($familyCard->village_id) && $user->can('families.manage');
    }

    public function delete(User $user, FamilyCard $familyCard): bool
    {
        return $user->belongsToVillage($familyCard->village_id) && $user->can('families.manage');
    }
}
