<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        self::check($request);

        return $next($request);
    }

    public static function check(Request $request): void
    {
        abort_unless(config('admin.enabled'), 404);
        abort_if(app()->environment('production') && ! $request->isSecure(), 403);
        abort_unless($request->getHost() === parse_url(config('app.url'), PHP_URL_HOST), 400);
    }
}
