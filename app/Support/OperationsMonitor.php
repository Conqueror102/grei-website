<?php

namespace App\Support;

use App\Models\AdminAuditEvent;
use App\Models\Enquiry;
use App\Models\MediaAsset;
use App\Models\User;
use App\Notifications\OperationsAlert;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class OperationsMonitor
{
    public function issues(): array
    {
        $issues = [];
        if (DB::table('failed_jobs')->count()) {
            $issues[] = 'Background jobs need attention.';
        }
        if (Enquiry::whereIn('notification_status', ['failed', 'unconfigured'])->exists()) {
            $issues[] = 'Some team enquiry notifications have not been delivered.';
        }
        $free = @disk_free_space(storage_path());
        if ($free !== false && $free < 1024 * 1024 * 1024) {
            $issues[] = 'Less than 1 GB of free storage remains.';
        }
        $files = Storage::disk('local')->files('site-backups');
        $latest = 0;
        foreach ($files as $file) {
            if (str_ends_with($file, '.zip')) {
                $latest = max($latest, Storage::disk('local')->lastModified($file));
            }
        }
        if ($latest < now()->subHours(30)->timestamp) {
            $issues[] = 'No recent site backup is available.';
        }
        if (AdminAuditEvent::where('event', 'auth.failed')->where('created_at', '>', now()->subMinutes(15))->count() >= 25) {
            $issues[] = 'A high number of failed sign-in attempts was recorded.';
        }
        $missing = false;
        foreach (MediaAsset::cursor() as $asset) {
            if (! Storage::disk('local')->exists($asset->path)) {
                $missing = true;
                break;
            }
        }if ($missing) {
            $issues[] = 'An image file is missing from private storage.';
        }
        if (app()->environment('production') && ! in_array(config('mail.mailers.'.config('mail.default').'.transport'), ['smtp', 'ses', 'postmark', 'resend', 'mailgun', 'sendmail'], true)) {
            $issues[] = 'Production email delivery is not configured.';
        }

        return $issues;
    }

    public function alert(array $issues): void
    {
        if (! $issues || ! Cache::add('grei-operations-alert', true, 3600)) {
            return;
        }
        foreach (User::where('admin_role', 'owner')->where('is_active', true)->whereNotNull('email_verified_at')->get() as $owner) {
            try {
                $owner->notify(new OperationsAlert($issues));
            } catch (\Throwable $e) {
                AdminAudit::record('operations.alert_delivery_failed', null, $owner);
            }
        }
        AdminAudit::record('operations.attention_required');
    }
}
