<?php

use App\Http\Controllers\AdminInvitationController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\InteriorController;
use App\Http\Controllers\ManagedMediaController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StayController;
use App\Http\Middleware\AdminSecurityHeaders;
use App\Http\Middleware\EnsureAdminEnabled;
use App\Models\Project;
use App\Models\Property;
use App\Models\SlugRedirect;
use App\Models\Stay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/book', [PageController::class, 'book'])->name('book');
Route::get('/sell-rent', [PageController::class, 'sellRent'])->name('sell-rent');

Route::get('/real-estate', [PropertyController::class, 'index'])->name('real-estate.index');
Route::get('/real-estate/{property:slug}', [PropertyController::class, 'show'])->name('real-estate.show')->missing(function (Request $request) {
    $redirect = SlugRedirect::where('content_type', 'property')->where('slug', $request->route('property'))->first();
    $record = $redirect ? Property::published()->find($redirect->content_id) : null;
    abort_unless($record, 404);

    return redirect()->route('real-estate.show', $record, 301);
});

Route::get('/interiors', [InteriorController::class, 'index'])->name('interiors.index');
Route::get('/interiors/projects/{project:slug}', [InteriorController::class, 'show'])->name('interiors.show')->missing(function (Request $request) {
    $redirect = SlugRedirect::where('content_type', 'project')->where('slug', $request->route('project'))->first();
    $record = $redirect ? Project::published()->find($redirect->content_id) : null;
    abort_unless($record, 404);

    return redirect()->route('interiors.show', $record, 301);
});

Route::get('/stays', [StayController::class, 'index'])->name('stays.index');
Route::get('/stays/list-your-property', [PageController::class, 'staysOwner'])->name('stays.list-property');
Route::get('/stays/{stay:slug}', [StayController::class, 'show'])->name('stays.show')->missing(function (Request $request) {
    $redirect = SlugRedirect::where('content_type', 'stay')->where('slug', $request->route('stay'))->first();
    $record = $redirect ? Stay::published()->find($redirect->content_id) : null;
    abort_unless($record, 404);

    return redirect()->route('stays.show', $record, 301);
});

Route::middleware('throttle:enquiries')->group(function () {
    Route::post('/enquiries', [EnquiryController::class, 'store'])->name('enquiries.store');
    Route::post('/stays/{stay:slug}/request', [StayController::class, 'request'])->name('stays.request');
});

Route::prefix('admin/invitations')->middleware([EnsureAdminEnabled::class, AdminSecurityHeaders::class, 'throttle:admin-invitations'])->group(function () {
    Route::get('/{token}', [AdminInvitationController::class, 'show'])->where('token', '[A-Za-z0-9]{64}')->name('admin.invitation.show');
    Route::post('/{token}', [AdminInvitationController::class, 'store'])->where('token', '[A-Za-z0-9]{64}')->name('admin.invitation.store');
});

Route::get('/media/{uuid}', [ManagedMediaController::class, 'show'])->whereUuid('uuid')->name('media.show');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
