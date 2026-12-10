<?php

namespace Tests\Feature;

use App\AdminRole;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupSiteTest extends TestCase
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

    public function test_backup_restores_to_an_isolated_directory_with_matching_database_and_media(): void
    {
        Storage::fake('local');
        $disk = Storage::disk('local');
        $source = $disk->path('source.sqlite');
        $db = new \SQLite3($source);
        $db->exec('CREATE TABLE restore_example (id INTEGER PRIMARY KEY, value TEXT)');
        $db->exec("INSERT INTO restore_example VALUES (1, 'preserved data')");
        $db->close();
        config(['database.connections.sqlite.database' => $source]);
        $uuid = 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa';
        $disk->put('managed-media/'.$uuid.'.webp', 'example-image-bytes');
        $this->artisan('grei:backup')->assertSuccessful();
        $files = $disk->files('site-backups');
        $this->assertCount(1, $files);
        $this->artisan('grei:restore-backup', ['archive' => basename($files[0])])->assertSuccessful();
        $restored = collect($disk->allFiles('backup-restores'))->first(fn ($path) => str_ends_with($path, 'database.sqlite'));
        $restoredDb = new \SQLite3($disk->path($restored), SQLITE3_OPEN_READONLY);
        $this->assertSame('preserved data', $restoredDb->querySingle('SELECT value FROM restore_example'));
        $restoredDb->close();
        $this->assertTrue(is_file($source));
        $this->assertSame('example-image-bytes', $disk->get(dirname($restored).'/uploads/'.$uuid.'.webp'));
    }
}
