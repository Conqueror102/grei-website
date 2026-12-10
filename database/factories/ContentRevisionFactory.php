<?php

namespace Database\Factories;

use App\Models\ContentRevision;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContentRevisionFactory extends Factory
{
    protected $model = ContentRevision::class;

    public function definition(): array
    {
        return ['content_type' => 'property', 'content_id' => 1, 'data' => [], 'event' => 'draft.saved'];
    }
}
