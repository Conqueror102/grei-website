<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Support\ContentManager;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageProjects extends ManageRecords
{
    protected static string $resource = ProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New draft')->createAnother(false)->using(fn (array $data) => app(ContentManager::class)->create(auth()->user(), ProjectResource::kind(), $data))];
    }
}
