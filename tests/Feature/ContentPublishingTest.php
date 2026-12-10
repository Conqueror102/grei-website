<?php

namespace Tests\Feature;

use App\AdminRole;
use App\Models\ContentRevision;
use App\Models\Project;
use App\Models\Property;
use App\Models\SitePage;
use App\Models\Stay;
use App\Models\User;
use App\Support\ContentManager;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ContentPublishingTest extends TestCase
{
    use RefreshDatabase;

    public function test_content_rejects_file_paths_and_strips_executable_markup(): void
    {
        $owner = $this->actor();
        $record = Property::first();
        $data = ContentManager::snapshot($record);
        foreach (['../.env', 'javascript:alert(1)', 'https://untrusted.example/image.jpg'] as $unsafe) {
            $invalid = $data;
            $invalid['gallery'] = [$unsafe];
            try {
                app(ContentManager::class)->save($owner, $record, $invalid, 1);
                $this->fail('An unsafe image reference was accepted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('gallery', $exception->errors());
            }
        }
        $data['title'] = '<script>alert(1)</script>A revised residence';
        $draft = app(ContentManager::class)->save($owner, $record, $data, 1);
        app(ContentManager::class)->publish($owner, $draft, 2);
        $this->get('/real-estate/'.$record->slug)->assertOk()->assertDontSee('<script>alert(1)</script>', false);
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

    public function test_draft_edits_do_not_change_live_pages_until_owner_publishes(): void
    {
        $owner = $this->actor();
        $record = Property::first();
        $old = $record->title;
        $data = ContentManager::snapshot($record);
        $data['title'] = 'A carefully revised residence';
        $manager = app(ContentManager::class);
        $draft = $manager->save($owner, $record, $data, 1);
        $this->get('/real-estate/'.$record->slug)->assertOk()->assertSee($old)->assertDontSee($data['title']);
        $this->get(route('filament.admin.content.preview', ['kind' => 'property', 'id' => $record->id]))->assertOk()->assertSee($data['title']);
        $manager->publish($owner, $draft, 2);
        $this->get('/real-estate/'.$record->slug)->assertOk()->assertSee($data['title']);
        $this->assertDatabaseCount('content_revisions', 3);
    }

    public function test_new_drafts_and_archived_stays_are_not_public_or_available_for_requests(): void
    {
        $owner = $this->actor();
        $manager = app(ContentManager::class);
        $stay = Stay::first();
        $data = ContentManager::snapshot($stay);
        $data['slug'] = 'a-private-new-stay';
        $data['title'] = 'Private new stay';
        $new = $manager->create($owner, 'stay', $data);
        $this->get('/stays/'.$new->slug)->assertNotFound();
        $this->get('/stays')->assertDontSee($new->title);
        $this->get('/')->assertDontSee($new->title);
        $this->post('/stays/'.$new->slug.'/request', [])->assertNotFound();
        $manager->archive($owner, $stay, 1);
        $this->get('/stays/'.$stay->slug)->assertNotFound();
        $this->post('/stays/'.$stay->slug.'/request', [])->assertNotFound();
        $this->get('/stays')->assertDontSee($stay->title);
    }

    public function test_editor_can_save_but_cannot_publish_and_stale_edits_are_rejected(): void
    {
        $editor = $this->actor(AdminRole::Editor);
        $record = Project::first();
        $data = ContentManager::snapshot($record);
        $data['title'] = 'Saved by editor';
        $manager = app(ContentManager::class);
        $draft = $manager->save($editor, $record, $data, 1);
        try {
            $manager->save($editor, $record, $data, 1);
            $this->fail('A stale save succeeded.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('lock_version', $e->errors());
        }
        $this->expectException(AuthorizationException::class);
        $manager->publish($editor, $draft, 2);
    }

    public function test_slug_changes_keep_a_canonical_redirect_and_history_can_be_restored_as_draft(): void
    {
        $owner = $this->actor();
        $manager = app(ContentManager::class);
        $record = Property::first();
        $oldSlug = $record->slug;
        $original = $record->title;
        $data = ContentManager::snapshot($record);
        $data['slug'] = 'a-new-residence-address';
        $data['title'] = 'A new title';
        $draft = $manager->save($owner, $record, $data, 1);
        $manager->publish($owner, $draft, 2);
        $this->get('/real-estate/'.$oldSlug)->assertRedirect('/real-estate/a-new-residence-address')->assertStatus(301);
        $revision = ContentRevision::where('event', 'published.previous')->firstOrFail();
        $record->refresh();
        $manager->restoreRevision($owner, $record, $revision->id, $record->lock_version);
        $this->assertSame($original, $record->fresh()->draft_data['title']);
        $this->assertSame('A new title', $record->fresh()->title);
    }

    public function test_page_copy_uses_the_same_draft_and_publish_workflow(): void
    {
        $owner = $this->actor();
        $page = SitePage::where('slug', 'home')->firstOrFail();
        $data = ContentManager::snapshot($page);
        $data['content'] = ['copy_001' => 'A distinctive new homepage'];
        $manager = app(ContentManager::class);
        $draft = $manager->save($owner, $page, $data, 1);
        $this->get('/')->assertDontSee('A distinctive new homepage');
        $manager->publish($owner, $draft, 2);
        app()->forgetScopedInstances();
        $this->get('/')->assertSee('A distinctive new homepage');
    }

    public function test_enquiries_cannot_attach_to_an_unpublished_listing(): void
    {
        $record = Property::first();
        $record->update(['is_published' => false]);
        $this->post('/enquiries', ['type' => 'property', 'subject_id' => $record->id, 'name' => 'Ada Test', 'email' => 'ada@example.org', 'message' => 'Please advise'])->assertNotFound();
        $this->assertDatabaseCount('enquiries', 0);
    }
}
