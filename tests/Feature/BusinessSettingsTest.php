<?php

namespace Tests\Feature;

use App\AdminRole;
use App\Filament\Pages\BusinessSettings;
use App\Models\SiteSetting;
use App\Models\User;
use App\Notifications\AdminSettingsChanged;
use App\Support\SiteSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class BusinessSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['admin.enabled' => true]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();
        $this->seed();
    }

    private function actor(AdminRole $role = AdminRole::Owner): User
    {
        $user = User::factory()->admin($role)->withMfa()->create(['password' => 'a long test passphrase'])->refresh();
        $this->flushSession();
        $this->actingAs($user)->withSession(['admin_access_version' => $user->admin_access_version, 'admin_started_at' => now()->timestamp, 'admin_seen_at' => now()->timestamp]);

        return $user;
    }

    public function test_owner_can_change_destinations_without_a_redeployment(): void
    {
        Notification::fake();
        $owner = $this->actor();
        app(SiteSettings::class)->save($owner, ['contact.whatsapp' => '+234 803 123 4567', 'contact.email' => 'team@greigroup.test', 'socials.group' => 'https://example.org/grei'], 1);
        $this->get('/contact')->assertOk()->assertSee('https://wa.me/2348031234567')->assertSee('mailto:team@greigroup.test');
        $this->assertDatabaseHas('admin_audit_events', ['event' => 'settings.changed']);
        Notification::assertSentTo($owner, AdminSettingsChanged::class);
    }

    public function test_settings_reject_unsafe_urls_numbers_and_conflicting_saves(): void
    {
        $owner = $this->actor();
        $service = app(SiteSettings::class);
        foreach ([['socials.group' => 'javascript:alert(1)'], ['contact.whatsapp' => '2348031234567?redirect=1'], ['socials.group' => 'https://username:password@example.org']] as $data) {
            try {
                $service->save($owner, $data, 1);
                $this->fail('Unsafe setting accepted.');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
        $this->expectException(ValidationException::class);
        $service->save($owner, [], 99);
    }

    public function test_content_editor_cannot_change_public_contact_details(): void
    {
        $editor = $this->actor(AdminRole::Editor);
        $this->get('/admin/business-settings')->assertForbidden();
        $this->expectException(HttpException::class);
        app(SiteSettings::class)->save($editor, ['contact.whatsapp' => '+2348031234567'], 1);
    }

    public function test_settings_screen_requires_password_confirmation(): void
    {
        $this->actor();
        Livewire::test(BusinessSettings::class)->callAction('editSettings', data: ['current_password' => 'wrong'])->assertHasFormErrors(['current_password']);
        $this->assertSame(1, SiteSetting::find(1)->lock_version);
    }
}
