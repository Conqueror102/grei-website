<?php

namespace App\Filament\Resources\Properties;

use App\Filament\Resources\ContentResource;
use App\Filament\Resources\Properties\Pages\ManageProperties;
use App\Models\Property;

class PropertyResource extends ContentResource
{
    protected static ?string $model = Property::class;

    public static function getPages(): array
    {
        return ['index' => ManageProperties::route('/')];
    }
}
