<?php

namespace App\Policies;

use App\Models\LetterRequest;
use App\Models\User;

class LetterRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('letters.view');
    }

    public function view(User $user, LetterRequest $letterRequest): bool
    {
        return $user->belongsToVillage($letterRequest->village_id) && $user->can('letters.view');
    }

    public function process(User $user, LetterRequest $letterRequest): bool
    {
        return $user->belongsToVillage($letterRequest->village_id) && $user->can('letters.process');
    }

    public function approve(User $user, LetterRequest $letterRequest): bool
    {
        return $user->belongsToVillage($letterRequest->village_id) && $user->can('letters.approve');
    }

    public function print(User $user, LetterRequest $letterRequest): bool
    {
        return $user->belongsToVillage($letterRequest->village_id) && $user->can('letters.print');
    }
}
