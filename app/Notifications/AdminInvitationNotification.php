<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

class AdminInvitationNotification extends Notification
{
    public function __construct(#[SensitiveParameter] private readonly string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Your invitation to GREI Administration')
            ->line('You have been invited to manage GREI. Set your password using this private invitation.')
            ->action('Accept invitation', route('admin.invitation.show', ['token' => $this->token]))
            ->line('This invitation expires in '.config('admin.invitation_hours').' hours. After signing in, you must set up two-factor authentication.')
            ->line('If you were not expecting this invitation, you can ignore it.');
    }
}
