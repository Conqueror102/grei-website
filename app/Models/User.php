<?php

namespace App\Models;

use App\AdminRole;
use App\Support\AdminAudit;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes', 'admin_access_version'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasAvatar, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use InteractsWithAppAuthentication;
    use InteractsWithAppAuthenticationRecovery;
    use Notifiable;

    protected static function booted(): void
    {
        static::updated(function (self $user): void {
            $secretChanged = $user->wasChanged('app_authentication_secret');
            $codesChanged = $user->wasChanged('app_authentication_recovery_codes');
            $emailChanged = $user->wasChanged('email');
            if ($user->adminRole() === null || (! $secretChanged && ! $codesChanged && ! $emailChanged)) {
                return;
            }
            $user->incrementQuietly('admin_access_version');
            $user->forceFill(['remember_token' => null])->saveQuietly();
            $sessions = DB::table('sessions')->where('user_id', $user->id);
            if (auth()->id() === $user->id && request()->hasSession()) {
                session()->put('admin_access_version', $user->admin_access_version);
                $sessions->where('id', '!=', session()->getId());
            }
            $sessions->delete();
            if ($secretChanged) {
                AdminAudit::record($user->getAppAuthenticationSecret() ? 'mfa.enabled_or_replaced' : 'mfa.disabled', $user, $user);
            }
            if ($codesChanged) {
                AdminAudit::record('mfa.recovery_codes_changed', $user, $user);
            }
            if ($emailChanged) {
                AdminAudit::record('account.email_changed', $user, $user);
            }
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean', 'admin_access_version' => 'integer'];
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return asset('images/brand/grei-mark-dark-tight.png');
    }

    public function adminRole(): ?AdminRole
    {
        return AdminRole::tryFrom($this->admin_role ?? '');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin' && $this->is_active && $this->adminRole() !== null;
    }

    public function hasAdminPermission(string $permission): bool
    {
        return $this->is_active && $this->hasVerifiedEmail() && in_array($permission, $this->adminRole()?->permissions() ?? [], true);
    }
}
