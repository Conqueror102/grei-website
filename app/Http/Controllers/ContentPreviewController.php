<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Property;
use App\Models\Stay;
use App\Support\ContentManager;
use App\Support\PageContent;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ContentPreviewController extends Controller
{
    public function __invoke(string $kind, int $id): View
    {
        $class = ContentManager::TYPES[$kind] ?? abort(404);
        $record = $class::findOrFail($id);
        Gate::authorize('view', $record);
        $record->forceFill($record->draft_data ?? ContentManager::snapshot($record));
        if ($kind === 'page') {
            app(PageContent::class)->preview($record);
            $view = match ($record->slug) {
                'real-estate' => 'real-estate.index','interiors' => 'interiors.index','stays' => 'stays.index',default => 'pages.'.$record->slug
            };

            return view($view, ['properties' => Property::published()->ordered()->get(), 'projects' => Project::published()->ordered()->get(), 'project' => null, 'stays' => Stay::published()->ordered()->get(), 'cities' => collect(), 'filters' => [], 'search' => [], 'sector' => null, 'mode' => 'enquiry', 'topic' => null, 'for' => 'consult', 'adminPreview' => true]);
        }

        return view(match ($kind) {
            'property' => 'real-estate.show','project' => 'interiors.show','stay' => 'stays.show'
        }, [$kind === 'project' ? 'project' : $kind => $record, 'related' => collect(), 'next' => null, 'others' => collect(), 'mode' => 'enquiry', 'adminPreview' => true]);
    }
}
