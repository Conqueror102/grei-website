<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdminSettingsChanged extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('GREI business settings changed')->line('An authorised owner updated the website business details. Review the audit log and settings if this was unexpected.')->action('Review settings', url('/admin/business-settings'));
    }
}
