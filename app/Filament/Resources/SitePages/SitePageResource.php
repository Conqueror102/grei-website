<?php

namespace App\Filament\Resources\SitePages;

use App\Filament\Resources\ContentResource;
use App\Filament\Resources\SitePages\Pages\ManageSitePages;
use App\Models\SitePage;

class SitePageResource extends ContentResource
{
    protected static ?string $model = SitePage::class;

    public static function getPages(): array
    {
        return ['index' => ManageSitePages::route('/')];
    }
}
