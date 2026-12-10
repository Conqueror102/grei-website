<?php

namespace App\Policies;

use App\Models\Enquiry;
use App\Models\User;

class EnquiryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAdminPermission('enquiries.view') || $user->hasAdminPermission('enquiries.assigned');
    }

    public function view(User $user, Enquiry $enquiry): bool
    {
        return $user->hasAdminPermission('enquiries.view') || ($user->hasAdminPermission('enquiries.assigned') && $enquiry->assigned_to === $user->id);
    }

    public function update(User $user, Enquiry $enquiry): bool
    {
        return $this->view($user, $enquiry);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, Enquiry $enquiry): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function export(User $user): bool
    {
        return $user->hasAdminPermission('enquiries.export');
    }

    public function retry(User $user, Enquiry $enquiry): bool
    {
        return $user->hasAdminPermission('enquiries.view');
    }
}
