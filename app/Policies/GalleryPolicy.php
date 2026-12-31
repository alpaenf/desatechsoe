<?php

namespace App\Policies;

use App\Models\Gallery;
use App\Models\User;

class GalleryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('galleries.view');
    }

    public function view(User $user, Gallery $gallery): bool
    {
        return $user->belongsToVillage($gallery->village_id) && $user->can('galleries.view');
    }

    public function create(User $user): bool
    {
        return $user->can('galleries.manage');
    }

    public function update(User $user, Gallery $gallery): bool
    {
        return $user->belongsToVillage($gallery->village_id) && $user->can('galleries.manage');
    }

    public function delete(User $user, Gallery $gallery): bool
    {
        return $user->belongsToVillage($gallery->village_id) && $user->can('galleries.manage');
    }
}
