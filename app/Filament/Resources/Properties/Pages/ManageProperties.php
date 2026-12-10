<?php

namespace App\Filament\Resources\Properties\Pages;

use App\Filament\Resources\Properties\PropertyResource;
use App\Support\ContentManager;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageProperties extends ManageRecords
{
    protected static string $resource = PropertyResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New draft')->createAnother(false)->using(fn (array $data) => app(ContentManager::class)->create(auth()->user(), PropertyResource::kind(), $data))];
    }
}
