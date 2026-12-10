<?php

namespace App\Listeners;

use App\Models\User;
use App\Support\AdminAudit;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;

class RecordAdminAuthentication
{
    public function record(Login|Logout|Failed|PasswordReset $event): void
    {
        $user = $event->user;
        if ($event instanceof Failed) {
            AdminAudit::record('auth.failed', null, $user instanceof User ? $user : null, ['email_hash' => hash_hmac('sha256', strtolower((string) ($event->credentials['email'] ?? '')), config('app.key'))]);

            return;
        }
        if (! $user instanceof User || $user->adminRole() === null) {
            return;
        }
        if ($event instanceof PasswordReset) {
            $user->increment('admin_access_version');
            DB::table('sessions')->where('user_id', $user->id)->delete();
            AdminAudit::record('auth.password_reset', $user, $user);

            return;
        }
        if ($event instanceof Login) {
            session()->put(['admin_access_version' => $user->admin_access_version, 'admin_started_at' => now()->timestamp, 'admin_seen_at' => now()->timestamp]);
        }
        AdminAudit::record($event instanceof Login ? 'auth.login' : 'auth.logout', $user, $user);
    }
}
