<?php

namespace App\Http\Middleware;

use App\Support\PageContent;
use App\Support\SiteSettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class ApplySiteSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Schema::hasTable('site_settings')) {
            app(SiteSettings::class)->apply();
            app(PageContent::class)->applyImages();
        }

        return $next($request);
    }
}
