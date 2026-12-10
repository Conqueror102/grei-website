<?php

namespace App\Filament\Resources\Projects;

use App\Filament\Resources\ContentResource;
use App\Filament\Resources\Projects\Pages\ManageProjects;
use App\Models\Project;

class ProjectResource extends ContentResource
{
    protected static ?string $model = Project::class;

    public static function getPages(): array
    {
        return ['index' => ManageProjects::route('/')];
    }
}
