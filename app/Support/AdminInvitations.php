<?php

namespace App\Support;

use App\AdminRole;
use App\Models\AdminInvitation;
use App\Models\User;
use App\Notifications\AdminInvitationNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;
use Throwable;

class AdminInvitations
{
    public function issue(string $email, AdminRole $role, ?User $actor = null): AdminInvitation
    {
        if (! config('admin.enabled')) {
            throw ValidationException::withMessages(['email' => 'Enable the configured admin environment before sending invitations.']);
        }
        $email = strtolower(trim($email));
        validator(['email' => $email], ['email' => ['required', 'email', 'max:255']])->validate();
        if ($actor) {
            abort_unless($actor->refresh()->hasAdminPermission('staff.manage'), 403);
        }
        if (app()->environment('production') && ! in_array(config('mail.mailers.'.config('mail.default').'.transport'), ['smtp', 'ses', 'postmark', 'resend', 'mailgun', 'sendmail'], true)) {
            throw ValidationException::withMessages(['email' => 'Configure production email delivery before sending staff invitations.']);
        }
        $token = Str::random(64);
        $invitation = Cache::lock('grei-admin-invitations', 15)->block(5, function () use ($email, $role, $actor, $token): AdminInvitation {
            return DB::transaction(function () use ($email, $role, $actor, $token): AdminInvitation {
                if (! $actor && ($role !== AdminRole::Owner || User::where('admin_role', 'owner')->where('is_active', true)->exists()
                    || AdminInvitation::where('role', 'owner')->whereNull('accepted_at')->whereNull('cancelled_at')->where('expires_at', '>', now())
                        ->where(fn (Builder $query) => $query->where('email', '!=', $email)->orWhere('delivery_status', '!=', 'failed'))->exists())) {
                    throw ValidationException::withMessages(['email' => 'An owner account or pending owner invitation already exists. Use the owner account to manage staff.']);
                }
                if (User::where('email', $email)->exists()) {
                    throw ValidationException::withMessages(['email' => 'This account already exists. Manage its access from Staff.']);
                }
                $invitation = AdminInvitation::updateOrCreate(['email' => $email], [
                    'role' => $role->value, 'token_hash' => hash('sha256', $token), 'invited_by' => $actor?->id,
                    'expires_at' => now()->addHours(config('admin.invitation_hours')), 'accepted_at' => null, 'cancelled_at' => null, 'delivery_status' => 'pending',
                ]);
                AdminAudit::record('invitation.created', $actor, null, ['invitation_id' => $invitation->id, 'role_after' => $role->value]);

                return $invitation;
            });
        });
        try {
            Notification::route('mail', $email)->notify(new AdminInvitationNotification($token));
            $invitation->update(['delivery_status' => 'sent']);
        } catch (Throwable $exception) {
            $invitation->update(['delivery_status' => 'failed']);
            AdminAudit::record('invitation.delivery_failed', $actor, null, ['invitation_id' => $invitation->id]);
            throw ValidationException::withMessages(['email' => 'The invitation could not be delivered. Check the mail service and try again.']);
        }

        return $invitation;
    }

    public function pending(#[SensitiveParameter] string $token): AdminInvitation
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{64}$/', $token), 404);
        $invitation = AdminInvitation::where('token_hash', hash('sha256', $token))->whereNull('accepted_at')->whereNull('cancelled_at')->where('expires_at', '>', now())->firstOrFail();
        if ($invitation->invited_by) {
            abort_unless(User::find($invitation->invited_by)?->hasAdminPermission('staff.manage'), 404);
        }

        return $invitation;
    }

    public function accept(#[SensitiveParameter] string $token, string $name, #[SensitiveParameter] string $password): User
    {
        return Cache::lock('grei-admin-invitations', 15)->block(5, function () use ($token, $name, $password): User {
            return DB::transaction(function () use ($token, $name, $password): User {
                $invitation = $this->pending($token);
                if ($invitation->invited_by) {
                    $inviter = User::whereKey($invitation->invited_by)->lockForUpdate()->first();
                    abort_unless($inviter?->hasAdminPermission('staff.manage'), 404);
                }
                abort_if(User::where('email', $invitation->email)->exists(), 404);
                $user = new User(['name' => $name, 'email' => $invitation->email, 'password' => $password]);
                $user->forceFill(['admin_role' => AdminRole::from($invitation->role)->value, 'is_active' => true, 'email_verified_at' => now()])->save();
                $invitation->update(['accepted_at' => now()]);
                AdminAudit::record('invitation.accepted', $user, $user, ['invitation_id' => $invitation->id, 'role_after' => $invitation->role]);

                return $user;
            });
        });
    }

    public function cancel(User $actor, AdminInvitation $invitation): void
    {
        abort_unless($actor->refresh()->hasAdminPermission('staff.manage'), 403);
        Cache::lock('grei-admin-invitations', 15)->block(5, function () use ($actor, $invitation): void {
            $invitation->refresh();
            if ($invitation->accepted_at) {
                throw ValidationException::withMessages(['invitation' => 'This invitation was already accepted. Manage the account from Staff.']);
            }
            $invitation->update(['cancelled_at' => now()]);
            AdminAudit::record('invitation.cancelled', $actor, null, ['invitation_id' => $invitation->id]);
        });
    }
}
