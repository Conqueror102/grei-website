<?php

namespace Tests\Feature;

use App\AdminRole;
use App\Models\AdminInvitation;
use App\Models\User;
use App\Notifications\AdminInvitationNotification;
use App\Support\AdminInvitations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminInvitationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['admin.enabled' => true]);
    }

    public function test_owner_invitation_creates_no_default_account_and_can_be_accepted_once(): void
    {
        Notification::fake();
        $this->artisan('grei:invite-owner', ['email' => 'owner@greigroup.test'])->assertSuccessful();
        $invitation = AdminInvitation::sole();
        $this->assertDatabaseCount('users', 0);
        $token = $this->invitationToken();
        $this->assertSame(hash('sha256', $token), $invitation->token_hash);
        $this->assertArrayNotHasKey('token_hash', $invitation->toArray());
        $this->get(route('admin.invitation.show', $token))->assertOk()->assertSee('owner@greigroup.test');
        $this->post(route('admin.invitation.store', $token), ['name' => 'GREI Owner', 'password' => 'a long new passphrase', 'password_confirmation' => 'a long new passphrase', 'admin_role' => 'enquiries'])
            ->assertRedirect('/admin/login');
        $user = User::sole();
        $this->assertSame('owner', $user->admin_role);
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertTrue(Hash::check('a long new passphrase', $user->password));
        $this->assertGuest();
        $this->post(route('admin.invitation.store', $token))->assertNotFound();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_first_owner_bootstrap_cannot_issue_a_second_pending_owner_invitation(): void
    {
        Notification::fake();
        $this->artisan('grei:invite-owner', ['email' => 'one@greigroup.test'])->assertSuccessful();
        $this->artisan('grei:invite-owner', ['email' => 'two@greigroup.test'])->assertFailed();
        $this->assertDatabaseCount('admin_invitations', 1);
        Notification::assertSentOnDemandTimes(AdminInvitationNotification::class, 1);
    }

    #[TestWith(['expired'])]
    #[TestWith(['cancelled'])]
    #[TestWith(['accepted'])]
    public function test_unusable_invitations_cannot_be_opened_or_accepted(string $state): void
    {
        $this->freezeTime();
        $token = str_repeat('a', 64);
        $attributes = match ($state) {
            'expired' => ['expires_at' => now()->subMinute()], 'cancelled' => ['cancelled_at' => now()], 'accepted' => ['accepted_at' => now()],
        };
        AdminInvitation::factory()->create(['token_hash' => hash('sha256', $token)] + $attributes);
        $this->get(route('admin.invitation.show', $token))->assertNotFound();
        $this->post(route('admin.invitation.store', $token))->assertNotFound();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_invitation_requires_a_strong_confirmed_password(): void
    {
        $token = str_repeat('a', 64);
        AdminInvitation::factory()->create(['token_hash' => hash('sha256', $token)]);
        $this->post(route('admin.invitation.store', $token), ['name' => 'Ada', 'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 0);
        $this->assertNull(AdminInvitation::sole()->accepted_at);
    }

    public function test_revoked_inviter_cannot_grant_future_access(): void
    {
        Notification::fake();
        $owner = User::factory()->admin(AdminRole::Owner)->create();
        app(AdminInvitations::class)->issue('staff@greigroup.test', AdminRole::Editor, $owner);
        $token = $this->invitationToken();
        $owner->forceFill(['is_active' => false])->save();
        $this->post(route('admin.invitation.store', $token))->assertNotFound();
        $this->assertDatabaseCount('users', 1);
    }

    private function invitationToken(): string
    {
        $token = '';
        Notification::assertSentOnDemand(AdminInvitationNotification::class, function ($notification) use (&$token): bool {
            $token = basename($notification->toMail(new AnonymousNotifiable)->actionUrl);

            return true;
        });

        return $token;
    }

    public function test_first_owner_can_retry_delivery_to_the_same_email_after_mail_failure(): void
    {
        Notification::fake();
        $invitation = AdminInvitation::factory()->create(['email' => 'owner@greigroup.test', 'role' => 'owner', 'delivery_status' => 'failed']);
        $oldHash = $invitation->token_hash;
        $this->artisan('grei:invite-owner', ['email' => 'owner@greigroup.test'])->assertSuccessful();
        $this->assertDatabaseCount('admin_invitations', 1);
        $this->assertNotSame($oldHash, $invitation->fresh()->token_hash);
        $this->assertSame('sent', $invitation->fresh()->delivery_status);
        $this->assertDatabaseCount('users', 0);
    }
}
