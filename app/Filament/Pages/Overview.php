<?php

namespace App\Filament\Pages;

use App\Models\Enquiry;
use App\Models\MediaAsset;
use App\Models\Project;
use App\Models\Property;
use App\Models\SitePage;
use App\Models\Stay;
use App\Support\OperationsMonitor;
use Filament\Pages\Dashboard;

class Overview extends Dashboard
{
    protected string $view = 'filament.pages.overview';

    protected static ?string $title = 'Overview';

    public function metrics(): array
    {
        $user = auth()->user();
        $cards = [];
        if ($user->hasAdminPermission('content.edit')) {
            $models = [Property::class, Project::class, Stay::class, SitePage::class];
            $drafts = 0;
            $published = 0;
            foreach ($models as $class) {
                $drafts += $class::whereNull('archived_at')->where(fn ($q) => $q->where('is_published', false)->orWhereNotNull('draft_data'))->count();
                $published += $class::published()->count();
            }$cards['Published content'] = $published;
            $cards['Drafts to review'] = $drafts;
            $cards['Library images'] = MediaAsset::count();
        }
        if ($user->hasAdminPermission('enquiries.assigned')) {
            $query = Enquiry::query()->when(! $user->hasAdminPermission('enquiries.view'), fn ($q) => $q->where('assigned_to', $user->id));
            $cards['Open enquiries'] = (clone $query)->whereIn('status', ['new', 'in_progress', 'waiting'])->count();
            $cards['Follow-ups due'] = (clone $query)->whereIn('status', ['new', 'in_progress', 'waiting'])->where('follow_up_at', '<=', now())->count();
        }

        return $cards;
    }

    public function issues(): array
    {
        return auth()->user()->hasAdminPermission('audit.view') ? app(OperationsMonitor::class)->issues() : [];
    }
}
