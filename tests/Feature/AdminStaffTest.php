<?php

namespace Tests\Feature;

use App\AdminRole;
use App\Filament\Pages\Staff;
use App\Models\AdminAuditEvent;
use App\Models\User;
use App\Notifications\AdminInvitationNotification;
use App\Support\AdminAccess;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminStaffTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['admin.enabled' => true]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();
    }

    public function test_owner_can_change_access_and_revoke_existing_sessions(): void
    {
        $owner = User::factory()->admin(AdminRole::Owner)->create();
        $staff = User::factory()->admin()->create();
        app(AdminAccess::class)->update($owner, $staff, AdminRole::Enquiries, false);
        $this->assertFalse($staff->fresh()->is_active);
        $this->assertSame('enquiries', $staff->fresh()->admin_role);
        $this->assertSame(2, $staff->fresh()->admin_access_version);
        $this->assertDatabaseHas('admin_audit_events', ['event' => 'staff.access_changed', 'actor_id' => $owner->id, 'target_id' => $staff->id]);
    }

    #[TestWith(['editor', true])]
    #[TestWith(['owner', false])]
    public function test_last_owner_cannot_be_suspended_or_demoted(string $role, bool $active): void
    {
        $owner = User::factory()->admin(AdminRole::Owner)->create();
        try {
            app(AdminAccess::class)->update($owner, $owner, AdminRole::from($role), $active);
            $this->fail('Last owner lost access.');
        } catch (ValidationException $exception) {
            $this->assertSame(['role' => ['Keep at least one active owner account.']], $exception->errors());
        }
        $this->assertSame('owner', $owner->fresh()->admin_role);
        $this->assertTrue($owner->fresh()->is_active);
    }

    public function test_editor_cannot_change_staff_access(): void
    {
        $editor = User::factory()->admin()->create();
        $target = User::factory()->admin()->create();
        try {
            app(AdminAccess::class)->update($editor, $target, AdminRole::Owner, true);
            $this->fail('Editor changed staff access.');
        } catch (AuthorizationException $exception) {
            $this->assertSame('editor', $target->fresh()->admin_role);
        }
        $this->assertDatabaseCount('admin_audit_events', 0);
    }

    public function test_password_reset_invalidates_sessions_and_records_one_audit_event(): void
    {
        $user = User::factory()->admin()->create();
        event(new PasswordReset($user));
        $this->assertSame(2, $user->fresh()->admin_access_version);
        $this->assertSame('auth.password_reset', AdminAuditEvent::sole()->event);
    }

    public function test_authentication_audit_does_not_duplicate_events(): void
    {
        $user = User::factory()->admin()->create();
        event(new Login('web', $user, false));
        $this->assertSame('auth.login', AdminAuditEvent::sole()->event);
    }

    public function test_mfa_changes_invalidate_other_sessions_without_logging_secrets(): void
    {
        $user = User::factory()->admin()->withMfa()->create()->refresh();
        $this->actingAs($user)->withSession(['admin_access_version' => 1, 'admin_started_at' => now()->timestamp, 'admin_seen_at' => now()->timestamp]);
        $this->get('/admin')->assertOk();
        $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXQ');
        $this->assertSame(2, $user->fresh()->admin_access_version);
        $this->assertSame(2, session('admin_access_version'));
        $this->assertSame('mfa.enabled_or_replaced', AdminAuditEvent::sole()->event);
        $this->assertStringNotContainsString('JBSWY3DP', AdminAuditEvent::sole()->toJson());
    }

    public function test_owner_invite_action_requires_password_confirmation(): void
    {
        Notification::fake();
        $owner = User::factory()->admin(AdminRole::Owner)->withMfa()->create(['password' => 'a long test passphrase']);
        $this->actingAs($owner)->withSession(['admin_access_version' => 1, 'admin_started_at' => now()->timestamp, 'admin_seen_at' => now()->timestamp]);
        Livewire::test(Staff::class)->callAction('invite', data: ['email' => 'staff@greigroup.test', 'role' => 'editor', 'current_password' => 'wrong'])->assertHasFormErrors(['current_password']);
        $this->assertDatabaseCount('admin_invitations', 0);
        Notification::assertNothingSent();
        Livewire::test(Staff::class)->callAction('invite', data: ['email' => 'staff@greigroup.test', 'role' => 'editor', 'current_password' => 'a long test passphrase'])->assertHasNoFormErrors();
        $this->assertDatabaseHas('admin_invitations', ['email' => 'staff@greigroup.test', 'role' => 'editor', 'delivery_status' => 'sent']);
        Notification::assertSentOnDemand(AdminInvitationNotification::class);
    }
}
