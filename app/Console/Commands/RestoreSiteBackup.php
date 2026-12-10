<?php

namespace App\Console\Commands;

use App\Support\AdminAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class RestoreSiteBackup extends Command
{
    protected $signature = 'grei:restore-backup {archive : A filename from the private site-backups directory}';

    protected $description = 'Restore and verify a backup in a new isolated private directory, leaving the running site intact';

    public function handle(): int
    {
        $name = $this->argument('archive');
        if (basename($name) !== $name || ! preg_match('/^[a-zA-Z0-9-]+\.zip$/D', $name)) {
            $this->error('Choose a backup filename, not a path.');

            return self::FAILURE;
        }
        $disk = Storage::disk('local');
        $zip = new ZipArchive;
        if ($zip->open($disk->path('site-backups/'.$name)) !== true) {
            $this->error('Backup not found.');

            return self::FAILURE;
        }
        try {
            $manifest = json_decode($zip->getFromName('manifest.json') ?: '', true, flags: JSON_THROW_ON_ERROR);
            if (($manifest['format'] ?? null) !== 1 || count($manifest['files'] ?? []) > 100000) {
                throw new \RuntimeException('Invalid manifest.');
            }
            $dir = 'backup-restores/'.Str::uuid();
            $disk->makeDirectory($dir);
            foreach ($manifest['files'] as $relative => $hash) {
                if (! preg_match('#^(database\.sqlite|uploads/[a-f0-9-]{36}\.webp)$#D', $relative)) {
                    throw new \RuntimeException('Invalid archive entry.');
                }$stream = $zip->getStream($relative);
                if (! $stream) {
                    throw new \RuntimeException('Missing archive entry.');
                }$disk->put($dir.'/'.$relative, $stream);
                fclose($stream);
                if (! hash_equals($hash, hash_file('sha256', $disk->path($dir.'/'.$relative)))) {
                    throw new \RuntimeException('Checksum mismatch.');
                }
            }
            $db = new \SQLite3($disk->path($dir.'/database.sqlite'), SQLITE3_OPEN_READONLY);
            try {
                if ($db->querySingle('PRAGMA integrity_check') !== 'ok') {
                    throw new \RuntimeException('Database integrity failed.');
                }
            } finally {
                $db->close();
            }
            $this->info('Verified isolated restore: '.$disk->path($dir));
            AdminAudit::record('backup.restore_verified');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Restore verification failed. The running site was not modified.');

            return self::FAILURE;
        } finally {
            $zip->close();
        }
    }
}
