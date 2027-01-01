<?php

namespace Database\Factories;

use App\Models\CareerNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CareerNote>
 */
class CareerNoteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'content' => fake()->sentence(),
            'can_be_told' => false,
        ];
    }

    public function tellable(): static
    {
        return $this->state(['can_be_told' => true]);
    }
}
