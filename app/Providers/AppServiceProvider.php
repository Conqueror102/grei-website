<?php

namespace App\Providers;

use App\Contracts\StayBookingProvider;
use App\Listeners\RecordAdminAuthentication;
use App\Services\Booking\EnquiryBookingProvider;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Swap this binding for a booking-engine provider to switch Stays to instant booking.
        $this->app->bind(StayBookingProvider::class, EnquiryBookingProvider::class);
    }

    public function boot(): void
    {
        Password::defaults(fn () => Password::min(14));
        foreach ([Login::class, Logout::class, Failed::class, PasswordReset::class] as $event) {
            Event::listen($event, [RecordAdminAuthentication::class, 'record']);
        }
        RateLimiter::for('admin-invitations', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('enquiries', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
    }
}
