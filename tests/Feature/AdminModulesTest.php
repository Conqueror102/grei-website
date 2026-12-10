<?php

namespace Tests\Feature;

use App\AdminRole;
use App\Filament\Pages\BusinessSettings;
use App\Filament\Resources\Properties\Pages\ManageProperties;
use App\Filament\Resources\SitePages\Pages\ManageSitePages;
use App\Models\Property;
use App\Models\SitePage;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\ContentManager;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class AdminModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_mutations_require_csrf_outside_the_test_bypass(): void
    {
        $this->app['env'] = 'production';
        try {
            $this->post('/enquiries', ['type' => 'general', 'name' => 'Ada', 'email' => 'ada@example.org', 'message' => 'Please advise'])->assertStatus(419);
            $this->assertDatabaseCount('enquiries', 0);
        } finally {
            $this->app['env'] = 'testing';
        }
    }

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

    public function test_every_owner_screen_renders_and_nonowners_are_limited_to_their_modules(): void
    {
        $this->actor();
        $this->withoutExceptionHandling();
        foreach (['/admin', '/admin/properties', '/admin/projects', '/admin/stays', '/admin/site-pages', '/admin/media-assets', '/admin/enquiries', '/admin/business-settings'] as $url) {
            $response = $this->get($url)->assertOk();
            if ($directory = getenv('GREI_PREVIEW_OUTPUT')) {
                file_put_contents($directory.'/'.(trim(str_replace('/', '-', $url), '-') ?: 'overview').'.html', $response->getContent());
            }
        }
        $this->withExceptionHandling();
        $this->actor(AdminRole::Editor);
        foreach (['/admin/properties', '/admin/projects', '/admin/stays', '/admin/site-pages', '/admin/media-assets'] as $url) {
            $this->get($url)->assertOk();
        }foreach (['/admin/enquiries', '/admin/business-settings'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->actor(AdminRole::Enquiries);
        $this->get('/admin/enquiries')->assertOk();
        foreach (['/admin/properties', '/admin/media-assets', '/admin/site-pages'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_editor_can_edit_a_draft_through_the_actual_form(): void
    {
        $this->actor(AdminRole::Editor);
        $record = Property::first();
        $data = ContentManager::snapshot($record);
        $data['title'] = 'Edited through admin';
        $data['lock_version'] = 1;
        $data['gallery'] = array_map(fn ($image) => ['image' => $image], $data['gallery']);
        Livewire::test(ManageProperties::class)->callTableAction('edit', $record, data: $data)->assertHasNoFormErrors();
        $this->assertSame('Edited through admin', $record->fresh()->draft_data['title']);
        $this->assertNotSame('Edited through admin', $record->fresh()->title);
    }

    public function test_unverified_or_mfa_incomplete_users_cannot_reach_custom_preview_routes(): void
    {
        $owner = $this->actor();
        $owner->saveAppAuthenticationSecret(null);
        $this->withSession(['admin_access_version' => $owner->fresh()->admin_access_version]);
        $this->get(route('filament.admin.content.preview', ['kind' => 'property', 'id' => Property::first()->id]))->assertRedirect(route('filament.admin.auth.multi-factor-authentication.set-up-required'));
    }

    public function test_owner_can_publish_with_password_confirmation_and_edit_page_copy(): void
    {
        $owner = $this->actor();
        $record = Property::first();
        $data = ContentManager::snapshot($record);
        $data['title'] = 'Ready for owner approval';
        $draft = app(ContentManager::class)->save($owner, $record, $data, 1);
        Livewire::test(ManageProperties::class)->callTableAction('publish', $draft, data: ['lock_version' => 2, 'current_password' => 'wrong'])->assertHasFormErrors(['current_password']);
        $this->assertNotNull($draft->fresh()->draft_data);
        Livewire::test(ManageProperties::class)->callTableAction('publish', $draft, data: ['lock_version' => 2, 'current_password' => 'a long test passphrase'])->assertHasNoFormErrors();
        $this->assertSame('Ready for owner approval', $draft->fresh()->title);
        $page = SitePage::where('slug', 'home')->firstOrFail();
        $data = ContentManager::snapshot($page);
        $data['content'] = ['copy_001' => 'A new home headline'];
        $data['lock_version'] = 1;
        Livewire::test(ManageSitePages::class)->callTableAction('edit', $page, data: $data)->assertHasNoFormErrors();
        $this->assertSame('A new home headline', $page->fresh()->draft_data['content']['copy_001']);
    }

    public function test_owner_can_save_business_details_using_the_settings_form(): void
    {
        Notification::fake();
        $this->actor();
        Livewire::test(BusinessSettings::class)->callAction('editSettings', data: ['contact_whatsapp' => '+2348031234567', 'current_password' => 'a long test passphrase'])->assertHasNoFormErrors();
        $this->assertSame('+2348031234567', SiteSetting::find(1)->data['contact.whatsapp']);
    }

    public function test_upload_endpoint_is_not_available_to_guests_or_enquiry_staff(): void
    {
        Storage::fake('local');
        $url = URL::temporarySignedRoute('livewire.upload-file', now()->addMinute(), absolute: false);
        $this->post($url)->assertRedirect('/admin/login');
        $this->actor(AdminRole::Enquiries);
        $this->post($url)->assertForbidden();
    }

    public function test_unpublished_records_do_not_appear_in_the_sitemap_and_withdrawn_properties_are_hidden(): void
    {
        $record = Property::first();
        $record->update(['status' => 'withdrawn']);
        $this->get('/real-estate/'.$record->slug)->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/real-estate/'.$record->slug);
    }
}
