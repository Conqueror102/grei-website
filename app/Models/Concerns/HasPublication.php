<?php

namespace App\Models\Concerns;

use App\Models\Property;
use Illuminate\Database\Eloquent\Builder;

trait HasPublication
{
    public function initializeHasPublication(): void
    {
        $this->mergeCasts(['draft_data' => 'array', 'is_published' => 'boolean', 'archived_at' => 'datetime', 'published_at' => 'datetime', 'lock_version' => 'integer']);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->whereNull('archived_at')->when($this instanceof Property, fn (Builder $query) => $query->where('status', '!=', 'withdrawn'));
    }

    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)->published();
    }
}
