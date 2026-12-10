<?php

namespace App\Filament\Resources\Stays;

use App\Filament\Resources\ContentResource;
use App\Filament\Resources\Stays\Pages\ManageStays;
use App\Models\Stay;

class StayResource extends ContentResource
{
    protected static ?string $model = Stay::class;

    public static function getPages(): array
    {
        return ['index' => ManageStays::route('/')];
    }
}
