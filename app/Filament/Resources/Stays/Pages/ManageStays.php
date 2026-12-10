<?php

namespace App\Filament\Resources\Stays\Pages;

use App\Filament\Resources\Stays\StayResource;
use App\Support\ContentManager;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageStays extends ManageRecords
{
    protected static string $resource = StayResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New draft')->createAnother(false)->using(fn (array $data) => app(ContentManager::class)->create(auth()->user(), StayResource::kind(), $data))];
    }
}
