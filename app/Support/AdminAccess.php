<?php

namespace App\Support;

use App\AdminRole;
use App\Models\AdminInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AdminAccess
{
    public function update(User $actor, User $target, AdminRole $role, bool $active): void
    {
        DB::transaction(function () use ($actor, $target, $role, $active): void {
            $owners = User::where('admin_role', AdminRole::Owner->value)->where('is_active', true)->orderBy('id')->lockForUpdate()->get();
            Gate::forUser($actor->refresh())->authorize('update', $target);
            $target = User::whereKey($target->id)->lockForUpdate()->firstOrFail();
            if ($target->adminRole() === AdminRole::Owner && $target->is_active && ($role !== AdminRole::Owner || ! $active) && $owners->count() <= 1) {
                throw ValidationException::withMessages(['role' => 'Keep at least one active owner account.']);
            }
            $before = ['role_before' => $target->admin_role, 'active_before' => $target->is_active];
            $target->forceFill(['admin_role' => $role->value, 'is_active' => $active, 'admin_access_version' => $target->admin_access_version + 1, 'remember_token' => null])->save();
            DB::table('sessions')->where('user_id', $target->id)->delete();
            AdminInvitation::where('invited_by', $target->id)->whereNull('accepted_at')->whereNull('cancelled_at')->update(['cancelled_at' => now()]);
            AdminAudit::record('staff.access_changed', $actor, $target, $before + ['role_after' => $role->value, 'active_after' => $active]);
        }, 3);
    }

    public function revokeSessions(User $actor, User $target): void
    {
        Gate::forUser($actor->refresh())->authorize('update', $target);
        $target->increment('admin_access_version');
        $target->forceFill(['remember_token' => null])->save();
        DB::table('sessions')->where('user_id', $target->id)->delete();
        AdminAudit::record('staff.sessions_revoked', $actor, $target);
    }
}
