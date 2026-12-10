<?php

namespace App\Filament\Auth;

use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Forms\Components\Checkbox;
use Filament\Schemas\Components\Component;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

class Login extends \Filament\Auth\Pages\Login
{
    public function authenticate(): ?LoginResponse
    {
        $this->data['remember'] = false;
        $email = $this->data['email'] ?? '';
        $key = 'grei-admin-login:'.hash('sha256', is_string($email) ? strtolower(trim($email)) : '');
        if (! $this->isSubmittingMultiFactorChallenge()) {
            if (RateLimiter::tooManyAttempts($key, 10)) {
                throw ValidationException::withMessages(['data.email' => 'Sign-in is unavailable for these details. Try again later.']);
            }
            RateLimiter::hit($key, 900);
        }
        $response = parent::authenticate();
        if ($response) {
            RateLimiter::clear($key);
        }

        return $response;
    }

    protected function getRememberFormComponent(): Component
    {
        return Checkbox::make('remember')->hidden()->dehydrated(false);
    }

    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        return ['email' => strtolower(trim($data['email'])), 'password' => $data['password']];
    }
}
