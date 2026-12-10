<?php

namespace App\Jobs;

use App\Models\Enquiry;
use App\Notifications\NewEnquiry;
use App\Support\AdminAudit;
use App\Support\SiteSettings;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

class DeliverEnquiryNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $enquiryId) {}

    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(): void
    {
        Cache::lock('enquiry-notification-'.$this->enquiryId, 60)->block(5, function (): void {
            $enquiry = Enquiry::find($this->enquiryId);
            if (! $enquiry || $enquiry->notification_status === 'sent') {
                return;
            }
            app(SiteSettings::class)->apply();
            $address = config('grei.enquiries_to');
            if (! filter_var($address, FILTER_VALIDATE_EMAIL)) {
                $enquiry->update(['notification_status' => 'unconfigured']);

                return;
            }
            $enquiry->increment('notification_attempts');
            try {
                Notification::route('mail', $address)->notify(new NewEnquiry($enquiry));
                $enquiry->update(['notification_status' => 'sent', 'notification_sent_at' => now()]);
            } catch (\Throwable $e) {
                $enquiry->update(['notification_status' => 'failed']);
                AdminAudit::record('enquiry.notification_failed', null, null, ['enquiry_id' => $enquiry->id]);
                throw $e;
            }
        });
    }
}
