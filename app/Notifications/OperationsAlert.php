<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OperationsAlert extends Notification
{
    public function __construct(public array $issues) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject('GREI website needs attention');
        foreach ($this->issues as $issue) {
            $mail->line($issue);
        }

        return $mail->action('Open administration', url('/admin'));
    }
}
