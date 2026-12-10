<?php

namespace Database\Factories;

use App\Models\SitePage;
use Illuminate\Database\Eloquent\Factories\Factory;

class SitePageFactory extends Factory
{
    protected $model = SitePage::class;

    public function definition(): array
    {
        return ['slug' => fake()->unique()->slug(), 'title' => fake()->sentence(), 'content' => []];
    }
}
