<?php

namespace App\Console\Commands;

use App\Support\AdminAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class BackupSite extends Command
{
    protected $signature = 'grei:backup';

    protected $description = 'Create and verify a private database and managed-image backup';

    public function handle(): int
    {
        try {
            return Cache::lock('grei-backup', 600)->block(2, fn () => $this->backup());
        } catch (\Throwable $e) {
            AdminAudit::record('backup.failed');
            $this->error('Backup failed. Check private storage permissions and database backup configuration.');

            return self::FAILURE;
        }
    }

    private function backup(): int
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory('site-backups');
        $id = now()->format('Ymd-His').'-'.Str::lower(Str::random(8));
        $database = $disk->path('site-backups/'.$id.'.sqlite');
        $connection = config('database.default');
        $driver = config('database.connections.'.$connection.'.driver');
        if ($driver === 'sqlite') {
            $source = config('database.connections.'.$connection.'.database');
            if ($source === ':memory:') {
                throw new \RuntimeException('Use an on-disk database for backups.');
            }
            $from = new \SQLite3($source, SQLITE3_OPEN_READONLY);
            $to = new \SQLite3($database);
            try {
                if (! $from->backup($to) || $to->querySingle('PRAGMA integrity_check') !== 'ok') {
                    throw new \RuntimeException('Database verification failed.');
                }
            } finally {
                $to->close();
                $from->close();
            }
        } else {
            throw new \RuntimeException('Configure an engine-specific backup before switching away from SQLite.');
        }
        $path = $disk->path('site-backups/'.$id.'.zip.part');
        $zip = new ZipArchive;
        try {
            if ($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                throw new \RuntimeException('Unable to create backup.');
            }
            $manifest = ['format' => 1, 'created_at' => now()->toIso8601String(), 'database_driver' => $driver, 'files' => ['database.sqlite' => hash_file('sha256', $database)]];
            $zip->addFile($database, 'database.sqlite');
            foreach ($disk->allFiles('managed-media') as $file) {
                $relative = 'uploads/'.basename($file);
                $manifest['files'][$relative] = hash_file('sha256', $disk->path($file));
                $zip->addFile($disk->path($file), $relative);
            }
            $zip->addFromString('manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR));
            $zip->close();
            $zip = new ZipArchive;
            $zip->open($path);
            foreach ($manifest['files'] as $file => $hash) {
                $stream = $zip->getStream($file);
                if (! $stream) {
                    throw new \RuntimeException('Missing backup file.');
                }$context = hash_init('sha256');
                hash_update_stream($context, $stream);
                fclose($stream);
                if (! hash_equals($hash, hash_final($context))) {
                    throw new \RuntimeException('Backup checksum mismatch.');
                }
            }$zip->close();
            $disk->move('site-backups/'.$id.'.zip.part', 'site-backups/'.$id.'.zip');
            $path = $disk->path('site-backups/'.$id.'.zip');
            @chmod($path, 0600);
            AdminAudit::record('backup.verified');
            $this->info('Verified backup: '.$path);

            return self::SUCCESS;
        } finally {
            if (is_file($database)) {
                unlink($database);
            }if (is_file($path) && str_ends_with($path, '.part')) {
                unlink($path);
            }
        }
    }
}
