<?php

namespace App\Support;

use App\Models\SiteSetting;
use App\Models\User;
use App\Notifications\AdminSettingsChanged;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SiteSettings
{
    public const KEYS = ['contact.email', 'contact.phone', 'contact.whatsapp', 'contact.address', 'contact.hours', 'enquiries_to', 'socials.group', 'socials.design', 'socials.instagram', 'socials.linkedin', 'socials.tiktok', 'currency.code', 'currency.symbol'];

    public function data(): array
    {
        return SiteSetting::find(1)?->data ?? [];
    }

    public function apply(): void
    {
        foreach ($this->data() as $key => $value) {
            if (in_array($key, self::KEYS, true)) {
                config(['grei.'.$key => $value]);
            }
        }
    }

    public function save(User $actor, array $data, int $version): void
    {
        abort_unless($actor->refresh()->hasAdminPermission('settings.manage'), 403);
        $data = Arr::only($data, self::KEYS);
        foreach ($data as $key => $value) {
            if (! is_string($value) && $value !== null) {
                throw ValidationException::withMessages(['settings' => 'Enter valid text.']);
            }$data[$key] = strip_tags(trim($value ?? ''));
            if (mb_strlen($data[$key]) > 500) {
                throw ValidationException::withMessages(['settings' => 'Keep each setting under 500 characters.']);
            }
        }
        foreach (['contact.email', 'enquiries_to'] as $key) {
            if (! empty($data[$key]) && ! filter_var($data[$key], FILTER_VALIDATE_EMAIL)) {
                throw ValidationException::withMessages(['settings' => 'Enter a valid email address.']);
            }
        }
        foreach (['contact.phone', 'contact.whatsapp'] as $key) {
            if (! empty($data[$key])) {
                if (! preg_match('/^\+?[0-9\s().-]+$/D', $data[$key]) || ! preg_match('/^[1-9][0-9]{6,14}$/D', preg_replace('/\D/', '', $data[$key]))) {
                    throw ValidationException::withMessages(['settings' => 'Use an international phone number with its country code.']);
                }$data[$key] = '+'.preg_replace('/\D/', '', $data[$key]);
            }
        }
        foreach (['socials.group', 'socials.design', 'socials.instagram', 'socials.linkedin', 'socials.tiktok'] as $key) {
            if (! empty($data[$key]) && (! filter_var($data[$key], FILTER_VALIDATE_URL) || parse_url($data[$key], PHP_URL_SCHEME) !== 'https' || parse_url($data[$key], PHP_URL_USER) || parse_url($data[$key], PHP_URL_PASS))) {
                throw ValidationException::withMessages(['settings' => 'Social links must be full HTTPS addresses without credentials.']);
            }
        }
        if (isset($data['currency.code']) && ! preg_match('/^[A-Z]{3}$/D', $data['currency.code'])) {
            throw ValidationException::withMessages(['settings' => 'Currency codes use three uppercase letters.']);
        }
        if (isset($data['currency.symbol']) && (mb_strlen($data['currency.symbol']) < 1 || mb_strlen($data['currency.symbol']) > 8)) {
            throw ValidationException::withMessages(['settings' => 'Use a currency symbol up to 8 characters.']);
        }
        DB::transaction(function () use ($actor, $data, $version): void {
            $row = SiteSetting::whereKey(1)->lockForUpdate()->firstOrFail();
            if ($row->lock_version !== $version) {
                throw ValidationException::withMessages(['settings' => 'Settings changed. Reload before saving.']);
            }$row->update(['data' => $data, 'lock_version' => $version + 1]);
            AdminAudit::record('settings.changed', $actor);
        });
        $this->apply();
        foreach (User::where('admin_role', 'owner')->where('is_active', true)->whereNotNull('email_verified_at')->get() as $owner) {
            try {
                $owner->notify(new AdminSettingsChanged);
            } catch (\Throwable $e) {
                AdminAudit::record('settings.owner_notification_failed', $actor, $owner);
            }
        }
    }
}
