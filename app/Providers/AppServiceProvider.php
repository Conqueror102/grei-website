<?php

namespace App\Providers;

use App\Contracts\StayBookingProvider;
use App\Http\Middleware\EnsureAdminEnabled;
use App\Http\Middleware\EnsureAdminSession;
use App\Http\Middleware\EnsureMediaAccess;
use App\Listeners\RecordAdminAuthentication;
use App\Services\Booking\EnquiryBookingProvider;
use App\Support\PageContent;
use Filament\Auth\MultiFactor\Http\Middleware\EnsureMultiFactorAuthenticationIsEnabled;
use Filament\Http\Middleware\SetUpPanel;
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
use Livewire\Features\SupportFileUploads\FilePreviewController;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(PageContent::class);
        // Swap this binding for a booking-engine provider to switch Stays to instant booking.
        $this->app->bind(StayBookingProvider::class, EnquiryBookingProvider::class);
    }

    public function boot(): void
    {
        config([
            'livewire.temporary_file_upload.rules' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'livewire.temporary_file_upload.preview_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
            'livewire.temporary_file_upload.middleware' => ['web', SetUpPanel::class.':admin', EnsureAdminEnabled::class, EnsureAdminSession::class, 'verified:filament.admin.auth.email-verification.prompt', EnsureMultiFactorAuthenticationIsEnabled::class, EnsureMediaAccess::class, 'throttle:20,1'],
        ]);
        FilePreviewController::$middleware = config('livewire.temporary_file_upload.middleware');
        Password::defaults(fn () => Password::min(14));
        foreach ([Login::class, Logout::class, Failed::class, PasswordReset::class] as $event) {
            Event::listen($event, [RecordAdminAuthentication::class, 'record']);
        }
        RateLimiter::for('admin-invitations', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('enquiries', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
    }
}
