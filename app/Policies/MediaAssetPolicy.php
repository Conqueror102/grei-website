<?php

namespace App\Policies;

use App\Models\MediaAsset;
use App\Models\User;

class MediaAssetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAdminPermission('media.manage');
    }

    public function view(User $user, MediaAsset $asset): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, MediaAsset $asset): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, MediaAsset $asset): bool
    {
        return $this->viewAny($user);
    }

    public function restore(User $user, MediaAsset $asset): bool
    {
        return $this->viewAny($user);
    }

    public function forceDelete(User $user, MediaAsset $asset): bool
    {
        return false;
    }
}
