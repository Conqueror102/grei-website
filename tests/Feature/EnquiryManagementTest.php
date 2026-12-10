<?php

namespace Tests\Feature;

use App\AdminRole;
use App\Filament\Resources\Enquiries\Pages\ManageEnquiries;
use App\Jobs\DeliverEnquiryNotification;
use App\Models\Enquiry;
use App\Models\User;
use App\Notifications\NewEnquiry;
use App\Support\EnquiryManager;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class EnquiryManagementTest extends TestCase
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

    private function enquiry(array $data = []): Enquiry
    {
        return Enquiry::create($data + ['type' => 'general', 'name' => 'Ada Test', 'email' => 'ada@example.org', 'message' => 'A private enquiry']);
    }

    public function test_mail_failure_preserves_the_enquiry_and_marks_it_for_retry(): void
    {
        config(['grei.enquiries_to' => 'team@greigroup.test']);
        Notification::shouldReceive('send')->once()->andThrow(new \RuntimeException('Mail service failed'));
        $this->post('/enquiries', ['type' => 'general', 'name' => 'Ada', 'email' => 'ada@example.org', 'message' => 'Please call'])->assertSessionHas('enquiry_sent');
        $this->assertDatabaseHas('enquiries', ['name' => 'Ada', 'notification_status' => 'failed']);
    }

    public function test_notification_job_delivers_and_records_attempts(): void
    {
        config(['grei.enquiries_to' => 'team@greigroup.test']);
        Notification::fake();
        $enquiry = $this->enquiry();
        (new DeliverEnquiryNotification($enquiry->id))->handle();
        Notification::assertSentOnDemand(NewEnquiry::class);
        $this->assertSame('sent', $enquiry->fresh()->notification_status);
    }

    public function test_assignment_limits_record_and_private_note_access(): void
    {
        $owner = $this->actor();
        $staff = User::factory()->admin(AdminRole::Enquiries)->withMfa()->create();
        $mine = $this->enquiry();
        $other = $this->enquiry(['name' => 'Other person']);
        $manager = app(EnquiryManager::class);
        $manager->save($owner, $mine, ['status' => 'in_progress', 'assigned_to' => $staff->id, 'note' => 'A private owner note'], 1);
        $this->actingAs($staff)->withSession(['admin_access_version' => 1, 'admin_started_at' => now()->timestamp, 'admin_seen_at' => now()->timestamp]);
        $this->get('/admin/enquiries')->assertOk()->assertSee('Ada Test')->assertDontSee('Other person');
        $this->assertTrue($staff->can('view', $mine->fresh()));
        $this->assertFalse($staff->can('view', $other));
        $manager->save($staff, $mine->refresh(), ['status' => 'waiting', 'assigned_to' => $owner->id, 'note' => 'Follow up tomorrow'], 2);
        $this->assertSame($staff->id, $mine->fresh()->assigned_to);
        $this->assertDatabaseCount('enquiry_notes', 2);
        $this->expectException(AuthorizationException::class);
        $manager->save($staff, $other, ['status' => 'closed'], 1);
    }

    public function test_csv_export_requires_owner_password_confirmation_and_neutralizes_formulas(): void
    {
        $this->actor();
        $this->enquiry(['name' => '=HYPERLINK("https://evil.example")', 'message' => "\t+SUM(1,2)"]);
        $url = URL::temporarySignedRoute('filament.admin.enquiries.export', now()->addMinutes(5));
        $this->get($url)->assertForbidden();
        $response = $this->withSession(['enquiry_export_confirmed_at' => now()->timestamp])->get($url)->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'\t+SUM", $csv);
        $this->actor(AdminRole::Enquiries);
        $this->get($url)->assertForbidden();
    }

    public function test_enquiry_edit_form_shows_original_details_and_saves_only_workflow_fields(): void
    {
        $owner = $this->actor();
        $record = $this->enquiry();
        Livewire::test(ManageEnquiries::class)->callTableAction('edit', $record, data: ['status' => 'waiting', 'assigned_to' => $owner->id, 'lock_version' => 1, 'note' => 'A helpful note', 'email' => 'attacker@example.org'])->assertHasNoFormErrors();
        $this->assertSame('ada@example.org', $record->fresh()->email);
        $this->assertSame('waiting', $record->fresh()->status);
    }
}
