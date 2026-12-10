<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAdminPermission('content.edit');
    }

    public function view(User $user, Project $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Project $record): bool
    {
        return $this->viewAny($user);
    }

    public function publish(User $user, Project $record): bool
    {
        return $user->hasAdminPermission('content.publish');
    }

    public function delete(User $user, Project $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, Project $record): bool
    {
        return false;
    }
}
