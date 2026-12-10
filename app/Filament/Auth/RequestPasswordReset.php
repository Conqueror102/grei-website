<?php

namespace App\Filament\Auth;

use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Password;

class RequestPasswordReset extends \Filament\Auth\Pages\PasswordReset\RequestPasswordReset
{
    protected function getSentNotification(string $status): ?Notification
    {
        return Notification::make()->title('Check your email')
            ->body('If an active staff account matches, a password reset link has been sent.')
            ->success();
    }

    protected function getFailureNotification(string $status): ?Notification
    {
        $this->form->fill();

        return $this->getSentNotification(Password::RESET_LINK_SENT);
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        return ['email' => strtolower(trim($data['email']))];
    }
}
