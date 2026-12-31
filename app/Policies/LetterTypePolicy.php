<?php

namespace App\Policies;

use App\Models\LetterType;
use App\Models\User;

class LetterTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('letters.manage_types') || $user->can('letters.view');
    }

    public function create(User $user): bool
    {
        return $user->can('letters.manage_types');
    }

    public function update(User $user, LetterType $letterType): bool
    {
        return $user->belongsToVillage($letterType->village_id) && $user->can('letters.manage_types');
    }

    public function delete(User $user, LetterType $letterType): bool
    {
        return $user->belongsToVillage($letterType->village_id) && $user->can('letters.manage_types');
    }
}
