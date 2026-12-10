<?php

namespace Database\Factories;

use App\Models\MediaAsset;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class MediaAssetFactory extends Factory
{
    protected $model = MediaAsset::class;

    public function definition(): array
    {
        return ['uuid' => (string) Str::uuid(), 'name' => 'Sample image.webp', 'alt' => 'A sample room', 'path' => 'managed-media/'.Str::uuid().'.webp', 'width' => 640, 'height' => 480, 'bytes' => 12000];
    }
}
