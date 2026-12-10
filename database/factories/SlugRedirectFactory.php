<?php

namespace Database\Factories;

use App\Models\SlugRedirect;
use Illuminate\Database\Eloquent\Factories\Factory;

class SlugRedirectFactory extends Factory
{
    protected $model = SlugRedirect::class;

    public function definition(): array
    {
        return ['content_type' => 'property', 'content_id' => 1, 'slug' => fake()->unique()->slug()];
    }
}
