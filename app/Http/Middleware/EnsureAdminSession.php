<?php

namespace App\Http\Middleware;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Auth\AuthenticationException;

class EnsureAdminSession extends Authenticate
{
    protected function authenticate($request, array $guards): void
    {
        EnsureAdminEnabled::check($request);
        $user = Filament::auth()->user();
        if (! $user instanceof User) {
            parent::authenticate($request, $guards);

            return;
        }
        $user->refresh();
        $session = $request->session();
        $now = now()->timestamp;
        if (! $user->is_active || $user->adminRole() === null
            || $session->get('admin_access_version') !== $user->admin_access_version
            || $now - (int) $session->get('admin_started_at', 0) >= config('admin.session_seconds')
            || $now - (int) $session->get('admin_seen_at', 0) >= config('admin.idle_seconds')) {
            Filament::auth()->logout();
            $session->invalidate();
            $session->regenerateToken();

            throw new AuthenticationException('Unauthenticated.', ['web'], Filament::getLoginUrl());
        }
        $session->put('admin_seen_at', $now);

        parent::authenticate($request, $guards);
    }
}
