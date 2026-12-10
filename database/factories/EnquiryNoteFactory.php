<?php

namespace Database\Factories;

use App\Models\EnquiryNote;
use Illuminate\Database\Eloquent\Factories\Factory;

class EnquiryNoteFactory extends Factory
{
    protected $model = EnquiryNote::class;

    public function definition(): array
    {
        return ['enquiry_id' => 1, 'body' => fake()->paragraph()];
    }
}
