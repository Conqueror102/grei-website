<?php

namespace App\Support;

use App\Jobs\DeliverEnquiryNotification;
use App\Models\Enquiry;
use App\Models\EnquiryNote;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EnquiryManager
{
    public const STATES = ['new' => 'New', 'in_progress' => 'In progress', 'waiting' => 'Waiting', 'closed' => 'Closed', 'spam' => 'Spam'];

    public function save(User $actor, Enquiry $enquiry, array $data, int $version): void
    {
        Gate::forUser($actor->refresh())->authorize('update', $enquiry->refresh());
        $data = validator($data, ['status' => ['required', Rule::in(array_keys(self::STATES))], 'assigned_to' => ['nullable', 'integer'], 'follow_up_at' => ['nullable', 'date'], 'note' => ['nullable', 'string', 'max:5000']])->validate();
        DB::transaction(function () use ($actor, $enquiry, $data, $version): void {
            $enquiry = Enquiry::whereKey($enquiry->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor->refresh())->authorize('update', $enquiry);
            if ($enquiry->lock_version !== $version) {
                throw ValidationException::withMessages(['lock_version' => 'This enquiry changed. Reopen it before saving.']);
            }
            $changes = Arr::only($data, ['status', 'follow_up_at']);
            if ($actor->hasAdminPermission('enquiries.view')) {
                if ($data['assigned_to'] ?? null) {
                    $assignee = User::find($data['assigned_to']);
                    if (! $assignee || ! $assignee->hasAdminPermission('enquiries.assigned')) {
                        throw ValidationException::withMessages(['assigned_to' => 'Choose active enquiry staff or an owner.']);
                    }
                }$changes['assigned_to'] = $data['assigned_to'] ?? null;
            }
            $enquiry->update($changes + ['lock_version' => $version + 1]);
            if (trim($data['note'] ?? '') !== '') {
                EnquiryNote::create(['enquiry_id' => $enquiry->id, 'user_id' => $actor->id, 'body' => strip_tags($data['note'])]);
            }
            AdminAudit::record('enquiry.updated', $actor, null, ['enquiry_id' => $enquiry->id]);
        });
    }

    public function notify(Enquiry $enquiry): void
    {
        app(SiteSettings::class)->apply();
        if (! filter_var(config('grei.enquiries_to'), FILTER_VALIDATE_EMAIL) || (app()->environment('production') && ! in_array(config('mail.mailers.'.config('mail.default').'.transport'), ['smtp', 'ses', 'postmark', 'resend', 'mailgun', 'sendmail'], true))) {
            $enquiry->update(['notification_status' => 'unconfigured']);

            return;
        }
        try {
            DeliverEnquiryNotification::dispatch($enquiry->id);
        } catch (\Throwable $e) {
            $enquiry->update(['notification_status' => 'failed']);
            AdminAudit::record('enquiry.notification_failed', null, null, ['enquiry_id' => $enquiry->id]);
        }
    }

    public function retry(User $actor, Enquiry $enquiry): void
    {
        Gate::forUser($actor->refresh())->authorize('retry', $enquiry);
        abort_if($enquiry->notification_status === 'sent', 422);
        $this->notify($enquiry);
        AdminAudit::record('enquiry.notification_retried', $actor, null, ['enquiry_id' => $enquiry->id]);
    }
}
