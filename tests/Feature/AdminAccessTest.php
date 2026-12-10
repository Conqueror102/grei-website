<?php

namespace Tests\Feature;

use App\AdminRole;
use App\Filament\Auth\Login;
use App\Filament\Auth\RequestPasswordReset;
use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Filament\Auth\Pages\PasswordReset\ResetPassword;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['admin.enabled' => true]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();
    }

    public function test_guests_are_redirected_and_public_registration_does_not_exist(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/staff')->assertRedirect('/admin/login');
        $this->get('/admin/register')->assertNotFound();
        $response = $this->get('/admin/login')->assertOk()->assertHeader('X-Frame-Options', 'DENY');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_disabled_admin_is_unavailable_even_to_an_owner(): void
    {
        config(['admin.enabled' => false]);
        $owner = User::factory()->admin(AdminRole::Owner)->withMfa()->create();
        $this->actingAs($owner)->get('/admin/login')->assertNotFound();
        $this->get('/admin/staff')->assertNotFound();
    }

    public function test_admin_rejects_an_unconfigured_host(): void
    {
        $this->get('http://attacker.example/admin/login')->assertBadRequest();
    }

    public function test_password_login_requires_mfa_enrolment_before_dashboard_access(): void
    {
        $user = User::factory()->admin(AdminRole::Owner)->create(['password' => 'a long test passphrase']);
        Livewire::test(Login::class)->fillForm(['email' => $user->email, 'password' => 'a long test passphrase'])->call('authenticate')->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($user);
        $this->get('/admin')->assertRedirect(route('filament.admin.auth.multi-factor-authentication.set-up-required'));
    }

    public function test_an_enrolled_account_cannot_sign_in_with_password_alone(): void
    {
        $user = User::factory()->admin()->withMfa()->create(['password' => 'a long test passphrase']);
        Livewire::test(Login::class)->fillForm(['email' => $user->email, 'password' => 'a long test passphrase'])->call('authenticate')->assertHasNoFormErrors();
        $this->assertGuest();
    }

    public function test_an_enrolled_account_can_finish_sign_in_with_a_recovery_code(): void
    {
        $user = User::factory()->admin()->withMfa()->create(['password' => 'a long test passphrase']);
        AppAuthentication::make()->recoverable()->saveRecoveryCodes($user, ['login-recovery-code']);
        $component = Livewire::test(Login::class)->fillForm(['email' => $user->email, 'password' => 'a long test passphrase'])->call('authenticate');
        $this->assertGuest();
        $component->set('data.multiFactor.app.useRecoveryCode', true)->set('data.multiFactor.app.recoveryCode', 'login-recovery-code')->call('authenticate')->assertHasNoErrors();
        $this->assertAuthenticatedAs($user);
        $this->get('/admin')->assertOk();
        $this->assertSame([], $user->fresh()->getAppAuthenticationRecoveryCodes());
    }

    public function test_ordinary_and_suspended_users_cannot_sign_in(): void
    {
        $user = User::factory()->create(['password' => 'a long test passphrase']);
        Livewire::test(Login::class)->fillForm(['email' => $user->email, 'password' => 'a long test passphrase'])->call('authenticate')->assertHasFormErrors(['email']);
        $this->assertGuest();
        $user->forceFill(['admin_role' => 'owner', 'is_active' => false])->save();
        Livewire::test(Login::class)->fillForm(['email' => $user->email, 'password' => 'a long test passphrase'])->call('authenticate')->assertHasFormErrors(['email']);
        $this->assertGuest();
    }

    public function test_unverified_staff_cannot_enter_the_dashboard(): void
    {
        $user = User::factory()->admin()->withMfa()->unverified()->create();
        $this->signIn($user);
        $this->get('/admin')->assertRedirect(route('filament.admin.auth.email-verification.prompt'));
    }

    #[TestWith(['editor', false])]
    #[TestWith(['enquiries', false])]
    #[TestWith(['owner', true])]
    public function test_staff_and_audit_pages_enforce_role_permissions(string $role, bool $allowed): void
    {
        $user = User::factory()->admin(AdminRole::from($role))->withMfa()->create();
        $this->signIn($user);
        foreach (['/admin/staff', '/admin/invitations', '/admin/audit-log'] as $url) {
            $this->get($url)->assertStatus($allowed ? 200 : 403);
        }
    }

    #[TestWith(['version'])]
    #[TestWith(['idle'])]
    #[TestWith(['absolute'])]
    #[TestWith(['suspended'])]
    public function test_stale_expired_and_suspended_sessions_are_revoked(string $reason): void
    {
        $this->freezeTime();
        $user = User::factory()->admin()->withMfa()->create();
        $this->signIn($user);
        if ($reason === 'version') {
            $user->increment('admin_access_version');
        }
        if ($reason === 'idle') {
            $this->withSession(['admin_seen_at' => now()->subMinutes(31)->timestamp]);
        }
        if ($reason === 'absolute') {
            $this->withSession(['admin_started_at' => now()->subHours(9)->timestamp]);
        }
        if ($reason === 'suspended') {
            $user->forceFill(['is_active' => false])->save();
        }
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_mfa_secrets_are_encrypted_hidden_and_recovery_codes_are_single_use(): void
    {
        $user = User::factory()->admin()->withMfa()->create();
        $provider = AppAuthentication::make()->recoverable();
        $provider->saveRecoveryCodes($user, ['recovery-test-code']);
        $this->assertStringNotContainsString('JBSWY3DP', $user->getRawOriginal('app_authentication_secret'));
        $this->assertStringNotContainsString('recovery-test-code', $user->getRawOriginal('app_authentication_recovery_codes'));
        $this->assertArrayNotHasKey('app_authentication_secret', $user->toArray());
        $this->assertArrayNotHasKey('app_authentication_recovery_codes', $user->toArray());
        $this->assertTrue($provider->verifyRecoveryCode('recovery-test-code', $user));
        $this->assertFalse($provider->verifyRecoveryCode('recovery-test-code', $user));
    }

    public function test_account_rate_limit_blocks_sign_in(): void
    {
        $user = User::factory()->admin()->create(['password' => 'a long test passphrase']);
        $key = 'grei-admin-login:'.hash('sha256', $user->email);
        RateLimiter::increment($key, 900, 10);
        Livewire::test(Login::class)->fillForm(['email' => $user->email, 'password' => 'a long test passphrase'])->call('authenticate')->assertHasFormErrors(['email']);
        $this->assertGuest();
        Cache::flush();
    }

    public function test_password_reset_request_does_not_reveal_unknown_accounts(): void
    {
        Notification::fake();
        Livewire::test(RequestPasswordReset::class)->fillForm(['email' => 'unknown@greigroup.test'])
            ->call('request')->assertHasNoFormErrors()->assertSet('data.email', null)->assertNotified('Check your email');
        Notification::assertNothingSent();
    }

    public function test_active_staff_can_request_password_recovery(): void
    {
        Notification::fake();
        $user = User::factory()->admin()->create();
        Livewire::test(RequestPasswordReset::class)->fillForm(['email' => $user->email])
            ->call('request')->assertHasNoFormErrors()->assertSet('data.email', null)->assertNotified('Check your email');
        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_reset_changes_password_revokes_sessions_and_keeps_mfa_enabled(): void
    {
        $user = User::factory()->admin()->withMfa()->create();
        $token = Password::broker()->createToken($user);
        Livewire::test(ResetPassword::class, ['email' => $user->email, 'token' => $token])
            ->fillForm(['email' => $user->email, 'password' => 'another long passphrase', 'passwordConfirmation' => 'another long passphrase'])
            ->call('resetPassword')->assertHasNoFormErrors();
        $user->refresh();
        $this->assertTrue(Hash::check('another long passphrase', $user->password));
        $this->assertSame(2, $user->admin_access_version);
        $this->assertNotNull($user->getAppAuthenticationSecret());
        $this->assertFalse(Password::broker()->tokenExists($user, $token));
        $this->assertGuest();
    }

    private function signIn(User $user): void
    {
        $user->refresh();
        $this->actingAs($user)->withSession(['admin_access_version' => $user->admin_access_version, 'admin_started_at' => now()->timestamp, 'admin_seen_at' => now()->timestamp]);
    }
}
