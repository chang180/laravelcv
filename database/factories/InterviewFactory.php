<?php

namespace Database\Factories;

use App\Models\Interview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Interview>
 */
class InterviewFactory extends Factory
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
            'vacancy' => [
                'fields' => ['position' => '後端工程師', 'duties' => '維護訂單系統', 'requirements' => 'PHP', 'company' => '乙公司', 'location' => '台北，可遠端', 'salary' => '年薪百萬'],
                'declined' => [],
            ],
            'entries' => [],
        ];
    }

    public function ended(): static
    {
        return $this->state(['ended_at' => now()]);
    }
}
