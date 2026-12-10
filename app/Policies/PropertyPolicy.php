<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;

class PropertyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAdminPermission('content.edit');
    }

    public function view(User $user, Property $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Property $record): bool
    {
        return $this->viewAny($user);
    }

    public function publish(User $user, Property $record): bool
    {
        return $user->hasAdminPermission('content.publish');
    }

    public function delete(User $user, Property $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, Property $record): bool
    {
        return false;
    }
}
