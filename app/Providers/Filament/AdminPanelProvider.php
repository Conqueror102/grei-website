<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Auth\RequestPasswordReset;
use App\Http\Controllers\ContentPreviewController;
use App\Http\Controllers\EnquiryExportController;
use App\Http\Controllers\ManagedMediaController;
use App\Http\Middleware\AdminSecurityHeaders;
use App\Http\Middleware\EnsureAdminEnabled;
use App\Http\Middleware\EnsureAdminSession;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Http\Middleware\EnsureMultiFactorAuthenticationIsEnabled;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('GREI Administration')
            ->brandLogo(asset('images/brand/grei-mark-dark-tight.png'))
            ->brandLogoHeight('2.5rem')
            ->login(Login::class)
            ->passwordReset(RequestPasswordReset::class)
            ->emailVerification()
            ->emailChangeVerification()
            ->profile()
            ->strictAuthorization()
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable()->codeWindow(1),
            ], isRequired: true)
            ->colors([
                'primary' => Color::Zinc,
            ])
            ->authenticatedRoutes(function (): void {
                Route::middleware(['verified:filament.admin.auth.email-verification.prompt', EnsureMultiFactorAuthenticationIsEnabled::class])->group(function (): void {
                    Route::get('preview/{kind}/{id}', ContentPreviewController::class)->name('content.preview');
                    Route::get('media-preview/{uuid}', [ManagedMediaController::class, 'preview'])->middleware('signed')->name('media.preview');
                    Route::get('enquiry-export', EnquiryExportController::class)->middleware('signed')->name('enquiries.export');
                });
            })
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([

            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->middleware([
                EnsureAdminEnabled::class,
                AdminSecurityHeaders::class,
            ], isPersistent: true)
            ->authMiddleware([
                EnsureAdminSession::class,
            ], isPersistent: true);
    }
}
