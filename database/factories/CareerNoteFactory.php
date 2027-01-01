<?php

namespace Database\Factories;

use App\Models\CareerNote;
use App\Models\User;
use App\Support\InterviewTopic;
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
        ];
    }

    public function answering(InterviewTopic $topic): static
    {
        return $this->state(['topic' => $topic]);
    }
}
