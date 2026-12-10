<?php

namespace Tests\Feature;

use App\AdminRole;
use App\Models\Property;
use App\Models\User;
use App\Support\ContentManager;
use App\Support\MediaLibrary;
use Filament\Facades\Filament;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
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

    public function test_upload_reencodes_and_private_media_only_becomes_public_when_used_by_published_content(): void
    {
        Storage::fake('local');
        $owner = $this->actor();
        $library = app(MediaLibrary::class);
        $asset = $library->upload($owner, UploadedFile::fake()->image('living-room.png', 400, 300), 'A sunlit room');
        $this->assertSame('image/webp', Storage::disk('local')->mimeType($asset->path));
        $this->assertSame(400, $asset->width);
        $this->get(route('media.show', $asset->uuid))->assertNotFound();
        $record = Property::first();
        $data = ContentManager::snapshot($record);
        $data['gallery'] = ['media:'.$asset->uuid];
        $manager = app(ContentManager::class);
        $draft = $manager->save($owner, $record, $data, 1);
        $this->get(route('media.show', $asset->uuid))->assertNotFound();
        $manager->publish($owner, $draft, 2);
        $this->get(route('media.show', $asset->uuid))->assertOk()->assertHeader('Content-Type', 'image/webp');
        $manager->archive($owner, $record->refresh(), 3);
        $this->get(route('media.show', $asset->uuid))->assertNotFound();
    }

    public function test_forged_svg_and_oversized_pixel_images_are_rejected(): void
    {
        Storage::fake('local');
        $owner = $this->actor();
        $library = app(MediaLibrary::class);
        foreach ([UploadedFile::fake()->createWithContent('room.jpg', '<svg><script>alert(1)</script></svg>'), UploadedFile::fake()->image('room.svg', 30, 20), UploadedFile::fake()->image('too-wide.png', 6001, 2)] as $file) {
            try {
                $library->upload($owner, $file, 'Bad upload');
                $this->fail('Unsafe image accepted.');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
        $this->assertDatabaseCount('media_assets', 0);
    }

    public function test_used_images_cannot_be_trashed_and_unused_images_can_be_restored(): void
    {
        Storage::fake('local');
        $owner = $this->actor();
        $library = app(MediaLibrary::class);
        $asset = $library->upload($owner, UploadedFile::fake()->image('room.png'), 'A room');
        $record = Property::first();
        $data = ContentManager::snapshot($record);
        $data['gallery'] = ['media:'.$asset->uuid];
        app(ContentManager::class)->save($owner, $record, $data, 1);
        try {
            $library->trash($owner, $asset);
            $this->fail('Used image removed.');
        } catch (ValidationException $e) {
            $this->assertFalse($asset->fresh()->trashed());
        }
        $unused = $library->upload($owner, UploadedFile::fake()->image('unused.png'), 'Another room');
        $library->trash($owner, $unused);
        $this->assertSoftDeleted($unused);
        $library->restore($owner, $unused);
        $this->assertFalse($unused->fresh()->trashed());
    }

    public function test_private_previews_require_mfa_permissions_and_a_current_signed_link(): void
    {
        Storage::fake('local');
        $owner = $this->actor();
        $asset = app(MediaLibrary::class)->upload($owner, UploadedFile::fake()->image('room.png'), 'Room');
        $url = URL::temporarySignedRoute('filament.admin.media.preview', now()->addMinute(), ['uuid' => $asset->uuid]);
        $this->get($url)->assertOk();
        $this->get(route('filament.admin.media.preview', $asset->uuid))->assertForbidden();
        $this->actor(AdminRole::Enquiries);
        $this->get($url)->assertForbidden();
        $this->travel(2)->minutes();
        $this->actor();
        $this->get($url)->assertForbidden();
    }

    public function test_storage_failure_does_not_create_a_broken_media_record(): void
    {
        $owner = $this->actor();
        $disk = \Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('put')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('local')->once()->andReturn($disk);
        try {
            app(MediaLibrary::class)->upload($owner, UploadedFile::fake()->image('room.png'), 'A room');
            $this->fail('A failed upload was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('file', $exception->errors());
        }
        $this->assertDatabaseCount('media_assets', 0);
    }
}
