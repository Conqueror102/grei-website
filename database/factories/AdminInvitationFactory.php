<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class AdminInvitationFactory extends Factory
{
    public function definition(): array
    {
        return ['email' => fake()->unique()->safeEmail(), 'role' => 'editor', 'token_hash' => hash('sha256', Str::random(64)), 'expires_at' => now()->addHours(48)];
    }
}
