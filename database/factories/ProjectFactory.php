<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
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
            'title' => fake()->unique()->sentence(3),
            'summary' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'category' => '網站應用',
            'technologies' => ['Laravel', 'PHP'],
            'tags' => ['SaaS'],
            'completion_date' => '2026-06-01',
            'is_featured' => false,
            'is_published' => true,
            'order' => 0,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(['is_published' => false]);
    }
}
