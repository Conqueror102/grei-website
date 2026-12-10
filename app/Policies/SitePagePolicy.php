<?php

namespace App\Policies;

use App\Models\SitePage;
use App\Models\User;

class SitePagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAdminPermission('content.edit');
    }

    public function view(User $user, SitePage $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, SitePage $record): bool
    {
        return $this->viewAny($user);
    }

    public function publish(User $user, SitePage $record): bool
    {
        return $user->hasAdminPermission('content.publish');
    }

    public function delete(User $user, SitePage $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, SitePage $record): bool
    {
        return false;
    }
}
